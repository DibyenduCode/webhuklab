<?php

declare(strict_types=1);

namespace Tests;

$baseDir = dirname(__DIR__) . DIRECTORY_SEPARATOR;
require_once $baseDir . 'app/Core/Autoloader.php';
\App\Core\Autoloader::register($baseDir);

\App\Core\Env::load($baseDir . '.env');
\App\Core\Config::init($baseDir . 'config');
\App\Core\Logger::init($baseDir . 'storage');
\App\Core\View::init($baseDir . 'app/Views');

use App\Core\Request;
use App\Core\View;
use App\Models\CapturedEvent;
use App\Models\User;
use App\Services\AuthService;
use App\Services\CatcherService;
use App\Services\OutboundRequestService;
use Throwable;

final class N8nIntegrationTest
{
    private int $passed = 0;
    private int $failed = 0;
    private AuthService $auth;
    private OutboundRequestService $outbound;
    private CatcherService $catcher;

    public function __construct()
    {
        $this->auth = new AuthService();
        $this->outbound = new OutboundRequestService();
        $this->catcher = new CatcherService();
    }

    public function run(): void
    {
        echo "=== Running n8n Integration Experience Tests ===\n";

        $user = $this->setupTestUser();

        $this->testN8nOutboundFlowSimulation($user);
        $this->testN8nInboundCaptureSimulation($user);
        $this->testN8nMethodMismatchSimulation($user);
        $this->testN8nGuideViewRendering($user);

        echo "\nn8n Integration Tests Completed: {$this->passed} Passed, {$this->failed} Failed.\n";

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

    private function setupTestUser(): User
    {
        $email = 'n8n_builder@example.com';
        $existing = User::findByEmail($email);
        if ($existing) {
            User::deleteAccount($existing->id);
        }

        return $this->auth->register('n8n Builder', $email, 'Password123!');
    }

    private function testN8nOutboundFlowSimulation(User $user): void
    {
        // Simulate sending a test event to an n8n webhook URL
        $config = [
            'method' => 'POST',
            'url' => 'https://example.com/webhook/test-n8n-flow',
            'query' => [
                ['key' => 'env', 'value' => 'staging'],
            ],
            'headers' => [
                ['key' => 'Content-Type', 'value' => 'application/json'],
                ['key' => 'X-Workflow-ID', 'value' => 'workflow_42'],
            ],
            'body_type' => 'json',
            'body' => json_encode([
                'event' => 'lead.created',
                'lead' => [
                    'id' => 501,
                    'email' => 'newlead@example.com',
                    'company' => 'DeepMind Tech',
                ],
            ]),
        ];

        $res = $this->outbound->execute($user->id, $config);

        $this->assert(isset($res['history_id']) && $res['history_id'] > 0, 'n8n Outbound test executed and recorded in history');
        $this->assert(isset($res['duration_ms']) && $res['duration_ms'] >= 0, 'n8n Outbound test measures roundtrip latency');
    }

    private function testN8nInboundCaptureSimulation(User $user): void
    {
        // Scenario: n8n workflow uses an HTTP Request Node to POST data to a WebhookLab catcher
        $catcher = $this->catcher->createCatcher(
            $user->id,
            'n8n Outgoing HTTP Node Catcher',
            ['POST'],
            200,
            'application/json',
            '{"success":true,"ack":"n8n_processed"}'
        );
        $rawToken = $catcher['raw_token'];
        $catcherId = $catcher['id'];

        // Simulate n8n HTTP Request node calling the Catcher
        $_SERVER['REQUEST_METHOD'] = 'POST';
        $_SERVER['REQUEST_URI'] = '/catch/' . $rawToken . '?execution_id=888';
        $_SERVER['HTTP_CONTENT_TYPE'] = 'application/json';
        $_SERVER['HTTP_USER_AGENT'] = 'n8n/1.0 (Workflow Execution)';
        $_GET = ['execution_id' => '888'];

        $n8nPayload = json_encode([
            'workflow' => 'Customer Sync',
            'records' => [
                ['customer_id' => 'cust_01', 'status' => 'synced'],
                ['customer_id' => 'cust_02', 'status' => 'synced'],
            ],
            'timestamp' => '2026-12-01T02:00:00Z',
        ]);

        $req = new Request();
        $ref = new \ReflectionClass($req);
        $prop = $ref->getProperty('rawBody');
        $prop->setAccessible(true);
        $prop->setValue($req, $n8nPayload);

        $response = $this->catcher->handleInbound($rawToken, $req);

        $this->assert($response->getStatusCode() === 200, 'Catcher returns 200 OK to n8n HTTP Request node');

        // Verify captured data
        $events = CapturedEvent::listForCatcher($catcherId);
        $this->assert($events['total'] === 1, 'Event from n8n is captured in database');

        $ev = CapturedEvent::findForCatcher($events['items'][0]['id'], $catcherId);
        $this->assert(str_contains($ev['body'], 'Customer Sync'), 'Captured body contains n8n workflow payload');
        $this->assert((int) $ev['body_size_bytes'] > 0, 'Payload size is accurately recorded');
    }

    private function testN8nMethodMismatchSimulation(User $user): void
    {
        // Catcher configured only for POST
        $catcher = $this->catcher->createCatcher($user->id, 'POST Only n8n Catcher', ['POST']);
        $rawToken = $catcher['raw_token'];

        // n8n misconfigured to send GET
        $_SERVER['REQUEST_METHOD'] = 'GET';
        $req = new Request();
        $res = $this->catcher->handleInbound($rawToken, $req);

        $this->assert($res->getStatusCode() === 405, 'Method mismatch from n8n returns 405 Method Not Allowed');
    }

    private function testN8nGuideViewRendering(User $user): void
    {
        $html = View::render('integrations/n8n', [
            'pageTitle' => 'n8n Integration Guide',
            'user' => $user,
        ]);

        $this->assert(str_contains($html, 'Testing In-Progress Workflows'), 'Renders Test URL guidance');
        $this->assert(str_contains($html, 'Testing Active Workflows'), 'Renders Production URL guidance');
        $this->assert(str_contains($html, '404 Not Found'), 'Renders 404 troubleshooting section');
        $this->assert(str_contains($html, '405 Method Not Allowed'), 'Renders 405 troubleshooting section');
        $this->assert(str_contains($html, '500 Server Error'), 'Renders 500 node execution error guidance');
    }
}

$test = new N8nIntegrationTest();
$test->run();
