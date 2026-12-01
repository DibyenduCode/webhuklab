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

use App\Controllers\AdminController;
use App\Controllers\HomeController;
use App\Core\Database;
use App\Core\Request;
use App\Models\CatcherEndpoint;
use App\Models\Plan;
use App\Models\SavedRequest;
use App\Models\SystemSetting;
use App\Models\User;
use App\Services\CatcherService;
use App\Services\PlanService;
use Throwable;

final class PlansAndSidebarTest
{
    private int $passed = 0;
    private int $failed = 0;
    private string $originalMode = 'free';

    public function run(): void
    {
        echo "=== Running Platform Mode (Free vs Paid Plans) & Sidebar Tests ===\n";

        $planService = new PlanService();
        $this->originalMode = $planService->getPlatformMode();
        $this->cleanUp();

        try {
            $this->testSeededPlansAndCrud();
            $this->testPlatformModeSwitchingAndQuotaEnforcement();
            $this->testAdminSidebarAndPlansViews();
            $this->testLandingPageDynamicPricingMode();
        } finally {
            SystemSetting::set(PlanService::SETTING_MODE_KEY, $this->originalMode, false, null);
            $this->cleanUp();
        }

        echo "\nPlatform Plans & Sidebar Tests Completed: {$this->passed} Passed, {$this->failed} Failed.\n";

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

    private function cleanUp(): void
    {
        foreach (['plan_admin_test@example.com', 'plan_user_test@example.com'] as $email) {
            $u = User::findByEmail($email);
            if ($u) {
                User::deleteAccount($u->id);
            }
        }

        $custom = Plan::findBySlug('test-enterprise-tier');
        if ($custom && empty($custom['is_default'])) {
            Plan::delete($custom['id']);
        }
    }

    private function testSeededPlansAndCrud(): void
    {
        $plans = Plan::all(false);
        $this->assert(count($plans) >= 3, 'Default starter plans seeded cleanly');

        $freePlan = Plan::findBySlug('free');
        $this->assert($freePlan !== null && $freePlan['is_default'] === true, 'Free Starter is default starter plan');

        // Reject deleting default plan
        $blockedDefaultDelete = false;
        try {
            Plan::delete($freePlan['id']);
        } catch (Throwable $e) {
            $blockedDefaultDelete = true;
        }
        $this->assert($blockedDefaultDelete, 'Default plan cannot be deleted');

        // Create & Update custom plan
        $created = Plan::create([
            'name' => 'Test Enterprise',
            'slug' => 'test-enterprise-tier',
            'description' => 'Custom test plan',
            'price_monthly' => 99.00,
            'monthly_outbound_limit' => 25000,
            'max_catchers' => 50,
            'max_saved_requests' => 500,
            'is_default' => false,
            'is_active' => true,
        ]);
        $this->assert($created['id'] > 0 && $created['slug'] === 'test-enterprise-tier', 'Custom plan created');

        Plan::update($created['id'], [
            'name' => 'Test Enterprise Updated',
            'price_monthly' => 119.00,
            'monthly_outbound_limit' => -1,
            'max_catchers' => -1,
            'max_saved_requests' => -1,
            'is_default' => false,
            'is_active' => true,
        ]);
        $reloaded = Plan::findById($created['id']);
        $this->assert($reloaded['name'] === 'Test Enterprise Updated' && $reloaded['monthly_outbound_limit'] === -1, 'Custom plan updated with unlimited quota');

        Plan::delete($created['id']);
        $this->assert(Plan::findById($created['id']) === null, 'Custom non-default plan deleted cleanly');
    }

    private function testPlatformModeSwitchingAndQuotaEnforcement(): void
    {
        $admin = User::create([
            'name' => 'Plan Admin',
            'email' => 'plan_admin_test@example.com',
            'password_hash' => password_hash('AdminPass123!', PASSWORD_DEFAULT),
            'role' => 'super_admin',
            'status' => 'active',
        ]);

        $user = User::create([
            'name' => 'Plan Tester',
            'email' => 'plan_user_test@example.com',
            'password_hash' => password_hash('UserPass123!', PASSWORD_DEFAULT),
            'role' => 'user',
            'status' => 'active',
        ]);

        $planService = new PlanService();
        $catcherService = new CatcherService();

        // 1. Free Mode -> allows creating > 2 catchers without blocking
        $planService->setPlatformMode($admin->id, PlanService::MODE_FREE);
        $this->assert($planService->getPlatformMode() === 'free', 'Platform switched to Fully Free mode');

        $catcherService->createCatcher($user->id, 'C1');
        $catcherService->createCatcher($user->id, 'C2');
        $c3 = $catcherService->createCatcher($user->id, 'C3');
        $this->assert($c3['id'] > 0, 'Free mode permits unlimited catchers beyond starter quota');

        // 2. Paid with Plans Mode -> blocks exceeding Free Starter max_catchers (2)
        $planService->setPlatformMode($admin->id, PlanService::MODE_PAID);
        $this->assert($planService->isPaidMode() === true, 'Platform switched to Paid with Plans mode');

        $blockedCatcher = false;
        try {
            $catcherService->createCatcher($user->id, 'C4 Blocked');
        } catch (Throwable $e) {
            $blockedCatcher = str_contains($e->getMessage(), 'Maximum catcher endpoint limit');
        }
        $this->assert($blockedCatcher, 'Paid mode enforces catcher limit on Free Starter plan');

        // Check outbound quota enforcement
        $pdo = Database::getConnection();
        $freePlan = Plan::findBySlug('free');
        $limit = (int) $freePlan['monthly_outbound_limit'];
        $ins = $pdo->prepare(
            "INSERT INTO `request_history` (`user_id`, `method`, `target_host`, `request_url_redacted`, `created_at`)
             VALUES (?, 'GET', 'example.com', 'https://example.com', UTC_TIMESTAMP())"
        );
        for ($i = 0; $i < $limit; $i++) {
            $ins->execute([$user->id]);
        }

        $blockedOutbound = false;
        try {
            $planService->assertCanExecuteOutbound($user->id);
        } catch (Throwable $e) {
            $blockedOutbound = str_contains($e->getMessage(), 'Monthly outbound request limit');
        }
        $this->assert($blockedOutbound, 'Paid mode enforces monthly outbound request limit');

        // Check saved request limit enforcement
        $savLimit = (int) $freePlan['max_saved_requests'];
        for ($i = 0; $i < $savLimit; $i++) {
            SavedRequest::createForUser($user->id, [
                'name' => 'Saved ' . $i,
                'url' => 'https://example.com/hook',
                'method' => 'POST',
            ]);
        }
        $blockedSaved = false;
        try {
            $planService->assertCanCreateSavedRequest($user->id);
        } catch (Throwable $e) {
            $blockedSaved = str_contains($e->getMessage(), 'Maximum saved requests limit');
        }
        $this->assert($blockedSaved, 'Paid mode enforces saved request limit');

        // 3. Upgrade user to Team Scale (unlimited -1) -> lifts limits immediately
        $scalePlan = Plan::findBySlug('scale');
        $planService->assignUserPlan($admin->id, $user->id, $scalePlan['id']);

        $planService->assertCanExecuteOutbound($user->id);
        $planService->assertCanCreateSavedRequest($user->id);
        $c4 = $catcherService->createCatcher($user->id, 'C4 After Upgrade');
        $this->assert($c4['id'] > 0, 'Upgrading user to Team Scale plan lifts quotas cleanly');

        // 4. Switch back to Free mode
        $planService->setPlatformMode($admin->id, PlanService::MODE_FREE);
        $this->assert($planService->isPaidMode() === false, 'Platform cleanly reverts to Fully Free mode');
    }

    private function testAdminSidebarAndPlansViews(): void
    {
        $admin = User::findByEmail('plan_admin_test@example.com');
        $controller = new AdminController();

        $_SESSION['user_id'] = $admin->id;
        $_SESSION['user_role'] = 'super_admin';
        $_SESSION['user'] = $admin->toSafeArray();
        $_SESSION['_csrf_token'] = 'test_csrf';

        $_SERVER['REQUEST_METHOD'] = 'GET';
        $_SERVER['REQUEST_URI'] = '/admin/plans';

        $req = new Request();
        $req->setUser($admin);

        $resp = $controller->showPlans($req);
        $body = $resp->getBody();

        $this->assert($resp->getStatusCode() === 200, 'AdminController::showPlans returns 200 OK');
        $this->assert(str_contains($body, 'Super Admin Sidebar'), 'Admin layout renders left sidebar navigation');
        $this->assert(str_contains($body, 'Platform is Fully Free'), 'Admin plans page renders Fully Free option');
        $this->assert(str_contains($body, 'Paid with Plans'), 'Admin plans page renders Paid with Plans option');
        $this->assert(str_contains($body, 'Create New Subscription Plan'), 'Admin plans page renders custom plan creator');
    }

    private function testLandingPageDynamicPricingMode(): void
    {
        $admin = User::findByEmail('plan_admin_test@example.com');
        $planService = new PlanService();
        $homeController = new HomeController();

        $_SESSION = [];
        $_SERVER['REQUEST_METHOD'] = 'GET';
        $_SERVER['REQUEST_URI'] = '/';

        // Free mode
        $planService->setPlatformMode($admin->id, PlanService::MODE_FREE);
        $freeHtml = $homeController->index(new Request())->getBody();
        $this->assert(str_contains($freeHtml, '100% Free Forever'), 'Landing page shows 100% Free Forever in Free mode');
        $this->assert(!str_contains($freeHtml, 'Plans built for your request volume'), 'Landing page hides paid pricing section in Free mode');

        // Paid mode
        $planService->setPlatformMode($admin->id, PlanService::MODE_PAID);
        $paidHtml = $homeController->index(new Request())->getBody();
        $this->assert(str_contains($paidHtml, 'Flexible Developer Plans'), 'Landing page shows Flexible Developer Plans in Paid mode');
        $this->assert(str_contains($paidHtml, 'Plans built for your request volume'), 'Landing page displays subscription plans section in Paid mode');
    }
}

(new PlansAndSidebarTest())->run();
