<?php

declare(strict_types=1);

namespace Tests;

$baseDir = dirname(__DIR__) . DIRECTORY_SEPARATOR;
require_once $baseDir . 'app/Core/Autoloader.php';
\App\Core\Autoloader::register($baseDir);

\App\Core\Env::load($baseDir . '.env');
\App\Core\Config::init($baseDir . 'config');
\App\Core\Logger::init($baseDir . 'storage');

use App\Core\Config;
use App\Core\Database;
use App\Core\Env;
use App\Core\Logger;
use App\Core\Request;
use App\Core\Response;
use App\Core\Router;
use App\Core\Validator;
use PDO;

final class FoundationTest
{
    private int $passed = 0;
    private int $failed = 0;

    public function run(): void
    {
        echo "=== Running Foundation Tests ===\n";

        $this->testAutoloader();
        $this->testEnvAndConfig();
        $this->testDatabaseConnection();
        $this->testRouter();
        $this->testValidator();
        $this->testResponseFormatting();
        $this->testLoggerSanitization();
        $this->testViewRendering();

        echo "\nTests Completed: {$this->passed} Passed, {$this->failed} Failed.\n";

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

    private function testAutoloader(): void
    {
        $this->assert(class_exists(Router::class), 'Autoloader can load App\Core\Router');
        $this->assert(class_exists(Database::class), 'Autoloader can load App\Core\Database');
    }

    private function testEnvAndConfig(): void
    {
        $this->assert(Env::get('APP_NAME') === 'WebhookLab', 'Env loads APP_NAME correctly');
        $this->assert(Config::get('app.name') === 'WebhookLab', 'Config loads app.name via dot notation');
        $this->assert(Config::get('database.default') === 'mysql', 'Config loads database.default');
    }

    private function testDatabaseConnection(): void
    {
        try {
            $pdo = Database::getConnection();
            $result = $pdo->query('SELECT 1')->fetchColumn();
            $this->assert((int) $result === 1, 'Database connection is operational');
        } catch (\Throwable $e) {
            $this->assert(false, 'Database connection failed: ' . $e->getMessage());
        }
    }

    private function testRouter(): void
    {
        $router = new Router();
        $router->get('/test/{id}', function (Request $req) {
            return (new Response())->json(['id' => $req->param('id')]);
        });

        // Mock request environment
        $_SERVER['REQUEST_METHOD'] = 'GET';
        $_SERVER['REQUEST_URI'] = '/test/42';
        $request = new Request();

        $response = $router->dispatch($request);
        $this->assert($response->getStatusCode() === 200, 'Router dispatches GET /test/42 with 200');
    }

    private function testValidator(): void
    {
        $data = [
            'email' => 'developer@example.com',
            'name' => 'Alice',
            'payload' => '{"foo":"bar"}',
        ];

        $rules = [
            'email' => 'required|email',
            'name' => 'required|min:2|max:50',
            'payload' => 'required|json',
        ];

        $validator = Validator::make($data, $rules);
        $this->assert($validator->passes(), 'Validator passes with valid data');

        $invalidData = [
            'email' => 'not-an-email',
            'name' => 'A',
            'payload' => '{invalid_json',
        ];

        $invalidValidator = Validator::make($invalidData, $rules);
        $this->assert($invalidValidator->fails(), 'Validator fails with invalid data');
        $this->assert(count($invalidValidator->errors()) === 3, 'Validator identifies all 3 errors');

        // Numeric string regression test (e.g., 6-digit OTP POST field validated with min:6|max:10)
        $otpValidator = Validator::make(
            ['otp' => '483920', 'pin' => '999999', 'zero_padded' => '000042'],
            [
                'otp' => 'required|min:6|max:10',
                'pin' => 'required|min:6|max:6',
                'zero_padded' => 'required|min:6|max:10',
            ]
        );
        $this->assert($otpValidator->passes(), 'Validator validates numeric strings by string length rather than numeric magnitude');

        $shortOtpValidator = Validator::make(['otp' => '12345'], ['otp' => 'required|min:6|max:10']);
        $this->assert($shortOtpValidator->fails(), 'Validator rejects 5-digit numeric string under min:6');

        $longOtpValidator = Validator::make(['otp' => '12345678901'], ['otp' => 'required|min:6|max:10']);
        $this->assert($longOtpValidator->fails(), 'Validator rejects 11-digit numeric string over max:10');

        $numericBoundsOk = Validator::make(['count' => 8], ['count' => 'min:6|max:10']);
        $this->assert($numericBoundsOk->passes(), 'Validator checks numeric range for actual integer values');

        $numericBoundsFail = Validator::make(['count' => 11], ['count' => 'min:6|max:10']);
        $this->assert($numericBoundsFail->fails(), 'Validator rejects out-of-range integer values');
    }

    private function testResponseFormatting(): void
    {
        $res = new Response();
        $res->success(['key' => 'value'], 'Operation successful');
        $this->assert($res->getStatusCode() === 200, 'Success response returns HTTP 200');

        $err = new Response();
        $err->error('Invalid input', 'VALIDATION_ERROR', 422);
        $this->assert($err->getStatusCode() === 422, 'Error response returns HTTP 422');
    }

    private function testLoggerSanitization(): void
    {
        Logger::info('Testing logger', ['password' => 'secret123', 'token' => 'abc', 'safe' => 'visible']);
        $logFile = dirname(__DIR__) . '/storage/logs/app-' . gmdate('Y-m-d') . '.log';
        $this->assert(is_file($logFile), 'Log file was created');
        $content = file_get_contents($logFile);
        $this->assert(!str_contains($content, 'secret123'), 'Logger redacts passwords');
        $this->assert(!str_contains($content, 'abc'), 'Logger redacts tokens');
        $this->assert(str_contains($content, 'visible'), 'Logger preserves safe context data');
    }

    private function testViewRendering(): void
    {
        \App\Core\View::init(dirname(__DIR__) . '/app/Views');
        $html = \App\Core\View::render('home/index', ['pageTitle' => 'Home Test']);
        $this->assert(str_contains($html, 'WebhookLab'), 'View renders application name');
        $this->assert(str_contains($html, 'Outbound HTTP Tester'), 'View renders home template content');
    }
}

$test = new FoundationTest();
$test->run();
