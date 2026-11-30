<?php

declare(strict_types=1);

namespace Tests;

$baseDir = dirname(__DIR__) . DIRECTORY_SEPARATOR;
require_once $baseDir . 'app/Core/Autoloader.php';
\App\Core\Autoloader::register($baseDir);

\App\Core\Env::load($baseDir . '.env');
\App\Core\Config::init($baseDir . 'config');
\App\Core\Logger::init($baseDir . 'storage');

use App\Core\Database;
use App\Core\Request;
use App\Models\CapturedEvent;
use App\Models\CatcherEndpoint;
use App\Models\User;
use App\Services\AuthService;
use App\Services\CatcherService;
use PDO;
use Throwable;

final class InboundCatcherTest
{
    private int $passed = 0;
    private int $failed = 0;
    private AuthService $auth;
    private CatcherService $catcherService;

    public function __construct()
    {
        $this->auth = new AuthService();
        $this->catcherService = new CatcherService();
    }

    public function run(): void
    {
        echo "=== Running Inbound Webhook Catcher Tests ===\n";

        $users = $this->setupTestUsers();
        $user1 = $users['user1'];
        $user2 = $users['user2'];

        $this->testCatcherCreationWithHighEntropyToken($user1);
        $this->testInboundEventCaptureAndRedaction($user1);
        $this->testTenantIsolation($user1, $user2);
        $this->testTokenRotation($user1);
        $this->testDeactivationHandling($user1);
        $this->testMethodRestrictions($user1);
        $this->testPayloadSizeLimits($user1);

        echo "\nInbound Catcher Tests Completed: {$this->passed} Passed, {$this->failed} Failed.\n";

        if ($this->failed > 0) {
            exit(1);
        }
    }

    private function assert(bool $condition, string $message): void
    {
        if ($condition) {
            $this->passed++;
            echo " [PASS] {$message}\n";
        } else {
            $this->failed++;
            echo " [FAIL] {$message}\n";
        }
    }

    private function setupTestUsers(): array
    {
        foreach (['c1_user@example.com', 'c2_user@example.com'] as $email) {
            $existing = User::findByEmail($email);
            if ($existing) {
                User::deleteAccount($existing->id);
            }
        }

        $user1 = $this->auth->register('Catcher User 1', 'c1_user@example.com', 'Password123!');
        $user2 = $this->auth->register('Catcher User 2', 'c2_user@example.com', 'Password123!');

        return ['user1' => $user1, 'user2' => $user2];
    }

    private function testCatcherCreationWithHighEntropyToken(User $user): void
    {
        $created = $this->catcherService->createCatcher(
            $user->id,
            'GitHub Webhook Catcher',
            ['POST'],
            201,
            'application/json',
            '{"status":"ok"}'
        );

        $this->assert(isset($created['raw_token']) && strlen($created['raw_token']) === 64, 'Raw token is 64 hex characters (32 random bytes)');
        $this->assert(str_contains($created['public_url'], $created['raw_token']), 'Public URL contains the raw token');

        // Verify database stores only the hash
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare("SELECT * FROM `catcher_endpoints` WHERE `id` = ?");
        $stmt->execute([$created['id']]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        $this->assert($row['token_hash'] === hash('sha256', $created['raw_token']), 'Token is stored as SHA-256 hash in database');
        $this->assert(!str_contains(json_encode($row), $created['raw_token']), 'Raw token does not appear in database row');
    }

    private function testInboundEventCaptureAndRedaction(User $user): void
    {
        $created = $this->catcherService->createCatcher($user->id, 'Test Inbound Event Catcher', ['POST']);
        $rawToken = $created['raw_token'];
        $catcherId = $created['id'];

        // Simulate incoming external HTTP request
        $_SERVER['REQUEST_METHOD'] = 'POST';
        $_SERVER['REQUEST_URI'] = '/catch/' . $rawToken . '?source=n8n_test';
        $_SERVER['REMOTE_ADDR'] = '203.0.113.195';
        $_SERVER['HTTP_AUTHORIZATION'] = 'Bearer external-secret-token';
        $_SERVER['HTTP_COOKIE'] = 'session_id=secret_cookie_val';
        $_SERVER['HTTP_CONTENT_TYPE'] = 'application/json';
        $_GET = ['source' => 'n8n_test'];

        $testPayload = json_encode(['event' => 'order.created', 'order_id' => 9999]);

        // Mock request object with payload
        $req = new Request();
        // Set raw body via reflection
        $ref = new \ReflectionClass($req);
        $prop = $ref->getProperty('rawBody');
        $prop->setAccessible(true);
        $prop->setValue($req, $testPayload);

        $response = $this->catcherService->handleInbound($rawToken, $req);
        $this->assert($response->getStatusCode() === 200, 'Public catcher returns HTTP 200 to sender');

        // Verify event recorded in database
        $eventsData = CapturedEvent::listForCatcher($catcherId);
        $this->assert($eventsData['total'] === 1, 'Captured events count is 1');

        $event = CapturedEvent::findForCatcher($eventsData['items'][0]['id'], $catcherId);
        $this->assert($event['method'] === 'POST', 'Event records HTTP POST method');
        $this->assert(str_contains($event['body'], 'order.created'), 'Event body contains payload');

        // Check header redaction
        $headersRedacted = json_decode((string) $event['headers_redacted'], true);
        $this->assert($headersRedacted['authorization'] === '[REDACTED]', 'Sensitive Authorization header is redacted');
        $this->assert($headersRedacted['cookie'] === '[REDACTED]', 'Cookie header is redacted');

        // Check source IP hashing
        $this->assert($event['source_ip_hash'] !== '203.0.113.195', 'Plaintext IP address is not stored');
        $this->assert(strlen($event['source_ip_hash']) === 64, 'Source IP is hashed as SHA-256');
    }

    private function testTenantIsolation(User $user1, User $user2): void
    {
        $u1Catcher = $this->catcherService->createCatcher($user1->id, 'User 1 Private Catcher');
        $u2Catcher = $this->catcherService->createCatcher($user2->id, 'User 2 Private Catcher');

        // 1. User 1 cannot see User 2's catcher
        $u1List = CatcherEndpoint::listForUser($user1->id);
        $found = false;
        foreach ($u1List as $c) {
            if ($c['id'] === $u2Catcher['id']) {
                $found = true;
            }
        }
        $this->assert(!$found, 'Tenant Isolation: User 1 cannot see User 2 catchers');

        // 2. User 1 cannot query User 2's catcher
        $u2LookupByUser1 = CatcherEndpoint::findForUser($u2Catcher['id'], $user1->id);
        $this->assert($u2LookupByUser1 === null, 'Tenant Isolation: Querying foreign catcher returns null');

        // 3. User 1 cannot rotate User 2's token
        try {
            $this->catcherService->rotateToken($u2Catcher['id'], $user1->id);
            $this->assert(false, 'Tenant Isolation: User 1 should not rotate User 2 token');
        } catch (Throwable $e) {
            $this->assert(true, 'Tenant Isolation: Foreign token rotation is rejected');
        }
    }

    private function testTokenRotation(User $user): void
    {
        $catcher = $this->catcherService->createCatcher($user->id, 'Rotation Catcher Test');
        $oldToken = $catcher['raw_token'];
        $catcherId = $catcher['id'];

        // Rotate token
        $rotated = $this->catcherService->rotateToken($catcherId, $user->id);
        $newToken = $rotated['raw_token'];
        $this->assert($newToken !== $oldToken, 'New token differs from old token');

        // Old token must fail (404)
        $_SERVER['REQUEST_METHOD'] = 'POST';
        $oldReq = new Request();
        $oldRes = $this->catcherService->handleInbound($oldToken, $oldReq);
        $this->assert($oldRes->getStatusCode() === 404, 'Calling endpoint with old rotated token returns 404');

        // New token must succeed (200)
        $newReq = new Request();
        $newRes = $this->catcherService->handleInbound($newToken, $newReq);
        $this->assert($newRes->getStatusCode() === 200, 'Calling endpoint with newly rotated token returns 200');
    }

    private function testDeactivationHandling(User $user): void
    {
        $catcher = $this->catcherService->createCatcher($user->id, 'Deactivation Test');
        $rawToken = $catcher['raw_token'];
        $catcherId = $catcher['id'];

        // Deactivate catcher
        CatcherEndpoint::toggleActive($catcherId, $user->id, false);

        // Inbound request must return 410 Gone
        $_SERVER['REQUEST_METHOD'] = 'POST';
        $req = new Request();
        $res = $this->catcherService->handleInbound($rawToken, $req);
        $this->assert($res->getStatusCode() === 410, 'Deactivated catcher returns HTTP 410 Gone');

        // Reactivate catcher
        CatcherEndpoint::toggleActive($catcherId, $user->id, true);
        $resReactivated = $this->catcherService->handleInbound($rawToken, $req);
        $this->assert($resReactivated->getStatusCode() === 200, 'Reactivated catcher returns HTTP 200');
    }

    private function testMethodRestrictions(User $user): void
    {
        // Catcher allows only POST
        $catcher = $this->catcherService->createCatcher($user->id, 'POST Only Catcher', ['POST']);
        $rawToken = $catcher['raw_token'];

        // Send GET request -> should return 405 Method Not Allowed
        $_SERVER['REQUEST_METHOD'] = 'GET';
        $req = new Request();
        $res = $this->catcherService->handleInbound($rawToken, $req);

        $this->assert($res->getStatusCode() === 405, 'Disallowed HTTP method returns 405 Method Not Allowed');
    }

    private function testPayloadSizeLimits(User $user): void
    {
        $catcher = $this->catcherService->createCatcher($user->id, 'Size Limit Catcher', ['POST']);
        $rawToken = $catcher['raw_token'];

        // Create oversized payload (> 1 MB)
        $oversizedPayload = str_repeat('A', 1048576 + 50);

        $_SERVER['REQUEST_METHOD'] = 'POST';
        $req = new Request();
        $ref = new \ReflectionClass($req);
        $prop = $ref->getProperty('rawBody');
        $prop->setAccessible(true);
        $prop->setValue($req, $oversizedPayload);

        $res = $this->catcherService->handleInbound($rawToken, $req);
        $this->assert($res->getStatusCode() === 413, 'Oversized payload (> 1MB) returns HTTP 413 Payload Too Large');
    }
}

$test = new InboundCatcherTest();
$test->run();
