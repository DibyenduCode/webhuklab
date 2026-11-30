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

use App\Core\Database;
use App\Core\Request;
use App\Core\Response;
use App\Core\View;
use App\Middleware\CsrfMiddleware;
use App\Models\User;
use App\Services\AdminService;
use App\Services\AuthService;
use App\Services\CatcherService;
use App\Services\HistoryService;
use App\Services\OutboundRequestService;
use App\Services\UrlSafetyService;
use PDO;
use Throwable;

final class SecurityAndProductionTest
{
    private int $passed = 0;
    private int $failed = 0;

    public function run(): void
    {
        echo "=== Running Security & Production Hardening Tests ===\n";

        $this->testXssSanitization();
        $this->testSqlInjectionResilience();
        $this->testCsrfTokenProtection();
        $this->testPasswordHashSecurity();
        $this->testSsrfAdvancedEdgeCases();
        $this->testSecretRedactionIntegrity();
        $this->testCatcherRateLimiter();
        $this->testBackupAndRestoreIntegrity();

        echo "\nSecurity Tests Complete: {$this->passed} Passed, {$this->failed} Failed\n";
        if ($this->failed > 0) {
            exit(1);
        }
    }

    private function testXssSanitization(): void
    {
        $payloads = [
            '<script>alert("XSS")</script>',
            '"><img src=x onerror=alert(1)>',
            "javascript:alert('xss')",
            '<svg/onload=alert(1)>',
            '\' onmouseover=\'alert(1)',
        ];

        foreach ($payloads as $p) {
            $escaped = View::escape($p);
            $this->assert(!str_contains($escaped, '<script>'), "View::escape sanitizes <script>");
            $this->assert(!str_contains($escaped, '<img'), "View::escape sanitizes <img");
            $this->assert(!str_contains($escaped, '<svg'), "View::escape sanitizes <svg");
            $this->assert(!str_contains($escaped, 'alert(1)>'), "View::escape neutralizes executable tag boundary");
        }
    }

    private function testSqlInjectionResilience(): void
    {
        $sqlPayloads = [
            "' OR '1'='1",
            "1; DROP TABLE users; --",
            "' UNION SELECT id, password_hash, 3, 4, 5, 6, 7, 8, 9, 10 FROM users --",
            "admin'--",
            "1' AND SLEEP(5) --",
        ];

        $historyService = new HistoryService();
        $adminService = new AdminService();

        foreach ($sqlPayloads as $payload) {
            // Test 1: User::findByEmail SQL injection safety
            $user = User::findByEmail($payload);
            $this->assert($user === null, "User::findByEmail safely handles SQL injection payload: {$payload}");

            // Test 2: HistoryService keyword filtering SQL injection safety
            $history = $historyService->getHistory(1, ['keyword' => $payload]);
            $this->assert(is_array($history['items']), "HistoryService safely handles SQL injection in keyword filter");

            // Test 3: AdminService user keyword search SQL injection safety
            $adminUsers = $adminService->getUsers(['keyword' => $payload]);
            $this->assert(is_array($adminUsers['items']), "AdminService safely handles SQL injection in user keyword search");
        }
    }

    private function testCsrfTokenProtection(): void
    {
        $csrfMiddleware = new CsrfMiddleware();

        // 1. Safe GET request bypasses CSRF
        $_SERVER['REQUEST_METHOD'] = 'GET';
        $_SESSION = [];
        $getRequest = new Request();
        $resp = $csrfMiddleware->handle($getRequest, fn() => (new Response())->text('SAFE'));
        $this->assert($resp->getStatusCode() === 200, "CSRF middleware permits safe GET requests");

        // 2. POST request with missing token is blocked
        $_SERVER['REQUEST_METHOD'] = 'POST';
        unset($_POST['_csrf']);
        $postRequest = new Request();
        $resp = $csrfMiddleware->handle($postRequest, fn() => (new Response())->text('OK'));
        $this->assert($resp->getStatusCode() === 403, "CSRF middleware blocks POST with missing token (403)");

        // 3. POST request with invalid token is blocked
        $_SESSION['_csrf_token'] = 'valid_session_token_12345';
        $_POST['_csrf'] = 'tampered_token_99999';
        $tamperedRequest = new Request();
        $resp = $csrfMiddleware->handle($tamperedRequest, fn() => (new Response())->text('OK'));
        $this->assert($resp->getStatusCode() === 403, "CSRF middleware blocks POST with invalid token (403)");

        // 4. POST request with valid token in body passes
        $_POST['_csrf'] = 'valid_session_token_12345';
        $validRequest = new Request();
        $resp = $csrfMiddleware->handle($validRequest, fn() => (new Response())->text('PASSED'));
        $this->assert($resp->getStatusCode() === 200 && $resp->getBody() === 'PASSED', "CSRF middleware allows POST with valid token");

        // 5. POST request with valid token in X-CSRF-Token header passes
        unset($_POST['_csrf']);
        $_SERVER['HTTP_X_CSRF_TOKEN'] = 'valid_session_token_12345';
        $headerRequest = new Request();
        $resp = $csrfMiddleware->handle($headerRequest, fn() => (new Response())->text('PASSED_HEADER'));
        unset($_SERVER['HTTP_X_CSRF_TOKEN']);
        $this->assert($resp->getStatusCode() === 200 && $resp->getBody() === 'PASSED_HEADER', "CSRF middleware allows valid X-CSRF-Token header");
    }

    private function testPasswordHashSecurity(): void
    {
        $password = 'TestPassword123!@#';
        $hash = password_hash($password, PASSWORD_BCRYPT, ['cost' => 12]);

        $info = password_get_info($hash);
        $this->assert($info['algoName'] === 'bcrypt', 'Password hash uses modern Bcrypt algorithm');
        $this->assert($info['options']['cost'] === 12, 'Password hash uses robust work factor 12');
        $this->assert(password_verify($password, $hash), 'password_verify succeeds with correct password');
        $this->assert(!password_verify('WrongPassword', $hash), 'password_verify rejects wrong password');
    }

    private function testSsrfAdvancedEdgeCases(): void
    {
        $urlSafety = new UrlSafetyService();

        $dangerousTargets = [
            'http://127.0.0.1:80' => 'IPv4 loopback',
            'http://localhost:80' => 'localhost name',
            'http://169.254.169.254/latest/meta-data/' => 'AWS metadata',
            'http://metadata.google.internal/' => 'GCP metadata',
            'http://10.0.0.1:8080' => 'RFC1918 10.x.x.x',
            'http://172.16.0.1:443' => 'RFC1918 172.16.x.x',
            'http://192.168.1.1:80' => 'RFC1918 192.168.x.x',
            'http://[::1]:80' => 'IPv6 loopback',
            'http://[fe80::1]:80' => 'IPv6 link-local',
            'http://[::ffff:127.0.0.1]:80' => 'IPv4-mapped IPv6 loopback',
            'http://[::ffff:169.254.169.254]:80' => 'IPv4-mapped IPv6 metadata',
            'file:///etc/passwd' => 'file:// protocol',
            'gopher://127.0.0.1:25' => 'gopher:// protocol',
            'dict://127.0.0.1:11211' => 'dict:// protocol',
            'http://example.com:22' => 'Blocked port 22 SSH',
            'http://example.com:3306' => 'Blocked port 3306 MySQL',
        ];

        foreach ($dangerousTargets as $url => $desc) {
            $result = $urlSafety->validateUrl($url);
            $this->assert(!$result['safe'], "SSRF Guard blocks {$desc} ({$url})");
        }

        // Verify allowed public targets pass
        $safeTargets = [
            'https://httpbin.org/get',
            'https://api.github.com/zen',
            'https://example.com:443/test',
        ];

        foreach ($safeTargets as $url) {
            $result = $urlSafety->validateUrl($url);
            $this->assert($result['safe'], "SSRF Guard permits public internet URL: {$url}");
        }
    }

    private function testSecretRedactionIntegrity(): void
    {
        $outbound = new OutboundRequestService();

        $urlWithSecrets = 'https://api.stripe.com/v1/charges?api_key=sk_live_SECRET999&token=tok_SECRET888&normal_param=hello&secret=MY_PASSWORD_KEY';
        $redactedUrl = $outbound->redactUrl($urlWithSecrets);

        $this->assert(!str_contains($redactedUrl, 'sk_live_SECRET999'), 'Redacted URL removes secret api_key');
        $this->assert(!str_contains($redactedUrl, 'tok_SECRET888'), 'Redacted URL removes secret token');
        $this->assert(!str_contains($redactedUrl, 'MY_PASSWORD_KEY'), 'Redacted URL removes secret password');
        $this->assert(str_contains($redactedUrl, 'normal_param=hello'), 'Redacted URL preserves harmless parameters');

        $headersWithSecrets = [
            ['key' => 'Authorization', 'value' => 'Bearer secret_access_token_XYZ'],
            ['key' => 'X-Api-Key', 'value' => 'secret_header_key_123'],
            ['key' => 'Cookie', 'value' => 'session_id=SECRET_COOKIE; auth=true'],
            ['key' => 'Content-Type', 'value' => 'application/json'],
        ];
        $redactedHeaders = $outbound->redactHeaders($headersWithSecrets);

        $headerMap = [];
        foreach ($redactedHeaders as $h) {
            $headerMap[$h['key']] = $h['value'];
        }

        $this->assert($headerMap['Authorization'] === '[REDACTED]', 'Redacted headers masks Authorization');
        $this->assert($headerMap['X-Api-Key'] === '[REDACTED]', 'Redacted headers masks X-Api-Key');
        $this->assert($headerMap['Cookie'] === '[REDACTED]', 'Redacted headers masks Cookie');
        $this->assert($headerMap['Content-Type'] === 'application/json', 'Redacted headers preserves safe Content-Type');
    }

    private function testCatcherRateLimiter(): void
    {
        $catcherService = new CatcherService();
        $auth = new AuthService();
        $user = $auth->register('RateLimit Tester', 'ratelimit_' . time() . '@example.com', 'Pass1234!', 'Pass1234!');
        $catcherData = $catcherService->createCatcher($user->id, 'Rate Limit Test');
        $catcherId = (int) $catcherData['id'];

        // With 0 events, not rate limited
        $this->assert(!$catcherService->isRateLimited($catcherId, 60, 2), "Catcher is not rate limited with 0 events");

        // Insert 2 events
        for ($i = 0; $i < 2; $i++) {
            \App\Models\CapturedEvent::record(
                $catcherId,
                'POST',
                '/catch/test',
                [],
                [],
                '{}',
                'application/json',
                2,
                'hash123'
            );
        }

        // Now with threshold of 2, isRateLimited returns true
        $this->assert($catcherService->isRateLimited($catcherId, 60, 2), "Catcher is rate limited when event count reaches threshold");
    }

    private function testBackupAndRestoreIntegrity(): void
    {
        $baseDir = dirname(__DIR__) . DIRECTORY_SEPARATOR;

        // Run backup script
        $backupOutput = shell_exec("php " . escapeshellarg($baseDir . 'bin/backup.php'));
        $this->assert(str_contains((string) $backupOutput, 'Backup completed successfully'), "Backup CLI tool executes cleanly");

        // Run restore script
        $restoreOutput = shell_exec("php " . escapeshellarg($baseDir . 'bin/restore.php'));
        $this->assert(str_contains((string) $restoreOutput, 'Database restored successfully'), "Restore CLI tool executes and verifies tables");
    }

    private function assert(bool $condition, string $message): void
    {
        if ($condition) {
            $this->passed++;
            echo "  [PASS] {$message}\n";
        } else {
            $this->failed++;
            echo "  [FAIL] {$message}\n";
        }
    }
}

(new SecurityAndProductionTest())->run();
