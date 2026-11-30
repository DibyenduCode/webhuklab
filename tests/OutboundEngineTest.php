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
use App\Models\User;
use App\Services\AuthService;
use App\Services\HttpClientService;
use App\Services\OutboundRequestService;
use App\Services\ResponseInspectorService;
use App\Services\UrlSafetyService;
use PDO;

final class OutboundEngineTest
{
    private int $passed = 0;
    private int $failed = 0;
    private UrlSafetyService $urlSafety;
    private ResponseInspectorService $inspector;

    public function __construct()
    {
        $this->urlSafety = new UrlSafetyService();
        $this->inspector = new ResponseInspectorService();
    }

    public function run(): void
    {
        echo "=== Running Outbound Engine & SSRF Protection Tests ===\n";

        $this->testSsrfLoopbackBlocking();
        $this->testSsrfPrivateIpv4Blocking();
        $this->testSsrfCloudMetadataBlocking();
        $this->testSsrfIpv6Blocking();
        $this->testSsrfIpv4MappedIpv6Blocking();
        $this->testSsrfSchemeBlocking();
        $this->testSsrfPortAllowlist();
        $this->testSsrfCredentialsInUrl();
        $this->testDnsFailureHandling();
        $this->testValidUrlPassing();
        $this->testResponseInspectorJsonParsing();
        $this->testOutboundRequestServicePersistenceAndRedaction();

        echo "\nOutbound Engine Tests Completed: {$this->passed} Passed, {$this->failed} Failed.\n";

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

    private function testSsrfLoopbackBlocking(): void
    {
        $loopbacks = [
            'http://localhost',
            'http://localhost:80',
            'http://127.0.0.1',
            'http://127.0.0.2',
            'http://127.255.255.254',
            'http://[::1]',
            'http://app.localhost',
        ];

        foreach ($loopbacks as $url) {
            $res = $this->urlSafety->validateUrl($url);
            $this->assert(!$res['safe'] && $res['error_code'] === 'BLOCKED_DESTINATION', "Blocks loopback: {$url}");
        }
    }

    private function testSsrfPrivateIpv4Blocking(): void
    {
        $privates = [
            'http://10.0.0.1',
            'http://10.255.255.255',
            'http://172.16.0.1',
            'http://172.31.255.255',
            'http://192.168.0.1',
            'http://192.168.1.254',
            'http://100.64.0.1', // Carrier-grade NAT
            'http://0.0.0.0',
        ];

        foreach ($privates as $url) {
            $res = $this->urlSafety->validateUrl($url);
            $this->assert(!$res['safe'] && $res['error_code'] === 'BLOCKED_DESTINATION', "Blocks private IPv4: {$url}");
        }
    }

    private function testSsrfCloudMetadataBlocking(): void
    {
        $metadataUrls = [
            'http://169.254.169.254/latest/meta-data/',
            'http://169.254.1.1',
            'http://metadata.google.internal/computeMetadata/v1/',
        ];

        foreach ($metadataUrls as $url) {
            $res = $this->urlSafety->validateUrl($url);
            $this->assert(!$res['safe'] && $res['error_code'] === 'BLOCKED_DESTINATION', "Blocks cloud metadata: {$url}");
        }
    }

    private function testSsrfIpv6Blocking(): void
    {
        $ipv6Blocked = [
            'http://[fe80::1]',       // Link-local
            'http://[fc00::1]',       // Unique local address
            'http://[fd12:3456:789a::1]', // ULA
            'http://[ff02::1]',       // Multicast
        ];

        foreach ($ipv6Blocked as $url) {
            $res = $this->urlSafety->validateUrl($url);
            $this->assert(!$res['safe'] && $res['error_code'] === 'BLOCKED_DESTINATION', "Blocks private IPv6: {$url}");
        }
    }

    private function testSsrfIpv4MappedIpv6Blocking(): void
    {
        $mapped = [
            'http://[::ffff:127.0.0.1]',
            'http://[::ffff:10.0.0.1]',
            'http://[::ffff:192.168.1.1]',
        ];

        foreach ($mapped as $url) {
            $res = $this->urlSafety->validateUrl($url);
            $this->assert(!$res['safe'] && $res['error_code'] === 'BLOCKED_DESTINATION', "Blocks IPv4-mapped IPv6: {$url}");
        }
    }

    private function testSsrfSchemeBlocking(): void
    {
        $badSchemes = [
            'file:///etc/passwd',
            'ftp://example.com/file.txt',
            'gopher://127.0.0.1:70/',
            'data:text/plain;base64,SGVsbG8=',
            'php://filter/resource=index.php',
        ];

        foreach ($badSchemes as $url) {
            $res = $this->urlSafety->validateUrl($url);
            $this->assert(!$res['safe'] && $res['error_code'] === 'INVALID_URL', "Blocks non-HTTP scheme: {$url}");
        }
    }

    private function testSsrfPortAllowlist(): void
    {
        $badPorts = [
            'http://example.com:22',
            'http://example.com:25',
            'http://example.com:3306',
            'http://example.com:6379',
            'http://example.com:8080',
            'http://example.com:27017',
        ];

        foreach ($badPorts as $url) {
            $res = $this->urlSafety->validateUrl($url);
            $this->assert(!$res['safe'] && $res['error_code'] === 'UNSUPPORTED_PORT', "Blocks unallowed port: {$url}");
        }

        // Allowed ports 80 and 443
        $this->assert($this->urlSafety->validateUrl('http://example.com:80')['error_code'] !== 'UNSUPPORTED_PORT', 'Allows port 80');
        $this->assert($this->urlSafety->validateUrl('https://example.com:443')['error_code'] !== 'UNSUPPORTED_PORT', 'Allows port 443');
    }

    private function testSsrfCredentialsInUrl(): void
    {
        $res = $this->urlSafety->validateUrl('https://admin:secret123@example.com/api');
        $this->assert(!$res['safe'] && $res['error_code'] === 'INVALID_URL', 'Rejects embedded URL credentials');
    }

    private function testDnsFailureHandling(): void
    {
        $res = $this->urlSafety->validateUrl('http://definitely-does-not-exist-xyz-9876543210.com');
        $this->assert(!$res['safe'] && $res['error_code'] === 'DNS_ERROR', 'Catches unresolvable domain as DNS_ERROR');
    }

    private function testValidUrlPassing(): void
    {
        $res = $this->urlSafety->validateUrl('https://example.com');
        $this->assert($res['safe'] === true, 'Public domain example.com is validated as safe');
        $this->assert($res['port'] === 443, 'Determines default port 443 for HTTPS');
        $this->assert($res['resolved_ip'] !== null, 'Resolves public IP address');
    }

    private function testResponseInspectorJsonParsing(): void
    {
        // Valid JSON
        $validJson = '{"status":"ok","items":[1,2,3]}';
        $res1 = $this->inspector->inspect(['response_body' => $validJson]);
        $this->assert($res1['json_valid'] === true, 'Inspector marks valid JSON');
        $this->assert(str_contains($res1['response_body_pretty'], "\n"), 'Inspector formats pretty JSON with newlines');

        // Invalid JSON
        $invalidJson = '{"status": incomplete_json...';
        $res2 = $this->inspector->inspect(['response_body' => $invalidJson]);
        $this->assert($res2['json_valid'] === false, 'Inspector marks invalid JSON');
        $this->assert($res2['json_error'] !== null, 'Inspector provides JSON error message');
        $this->assert($res2['response_body'] === $invalidJson, 'Inspector preserves raw invalid body');
    }

    private function testOutboundRequestServicePersistenceAndRedaction(): void
    {
        $auth = new AuthService();
        $u = User::findByEmail('outbound_tester@example.com');
        if ($u) {
            User::deleteAccount($u->id);
        }
        $user = $auth->register('Outbound Tester', 'outbound_tester@example.com', 'Pass123456!');

        $service = new OutboundRequestService();
        $config = [
            'method' => 'POST',
            'url' => 'https://example.com/api/test?token=supersecret123&public=hello',
            'headers' => [
                ['key' => 'Authorization', 'value' => 'Bearer secret-bearer-token-here'],
                ['key' => 'X-Custom-Header', 'value' => 'CustomValue'],
            ],
            'body_type' => 'json',
            'body' => json_encode(['password' => 'secret_pass_123', 'action' => 'test']),
            'auth' => ['type' => 'none'],
        ];

        $result = $service->execute($user->id, $config);
        $this->assert(isset($result['history_id']) && $result['history_id'] > 0, 'Outbound execution records history row ID');

        // Verify database persistence and secret redaction
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare("SELECT * FROM `request_history` WHERE `id` = ?");
        $stmt->execute([$result['history_id']]);
        $history = $stmt->fetch(PDO::FETCH_ASSOC);

        $this->assert($history !== false, 'History row exists in database');
        $this->assert(!str_contains($history['request_url_redacted'], 'supersecret123'), 'URL token query parameter is redacted');
        $this->assert(str_contains($history['request_url_redacted'], '[REDACTED]'), 'URL contains [REDACTED] replacement');

        $this->assert(!str_contains($history['request_headers_redacted'], 'secret-bearer-token-here'), 'Authorization header is redacted');
        $this->assert(!str_contains($history['request_body_redacted'], 'secret_pass_123'), 'Request body secret is redacted');

        // Verify usage event recorded
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM `usage_events` WHERE `user_id` = ? AND `event_type` = 'outbound_request'");
        $stmt->execute([$user->id]);
        $usageCount = (int) $stmt->fetchColumn();
        $this->assert($usageCount >= 1, 'Usage event is recorded for outbound request');
    }
}

$test = new OutboundEngineTest();
$test->run();
