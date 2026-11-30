<?php

declare(strict_types=1);

namespace Tests;

$baseDir = dirname(__DIR__) . DIRECTORY_SEPARATOR;
require_once $baseDir . 'app/Core/Autoloader.php';
\App\Core\Autoloader::register($baseDir);

\App\Core\Env::load($baseDir . '.env');
\App\Core\Config::init($baseDir . 'config');
\App\Core\Logger::init($baseDir . 'storage');

use App\Models\Collection;
use App\Models\RequestHistory;
use App\Models\SavedRequest;
use App\Models\User;
use App\Services\AuthService;
use App\Services\HistoryService;
use App\Services\OutboundRequestService;
use Throwable;

final class HistoryAndCollectionsTest
{
    private int $passed = 0;
    private int $failed = 0;
    private AuthService $auth;
    private HistoryService $historyService;
    private OutboundRequestService $outboundService;

    public function __construct()
    {
        $this->auth = new AuthService();
        $this->historyService = new HistoryService();
        $this->outboundService = new OutboundRequestService();
    }

    public function run(): void
    {
        echo "=== Running History & Collections Tests ===\n";

        $users = $this->setupTestUsers();
        $user1 = $users['user1'];
        $user2 = $users['user2'];

        $this->testHistoryCreationAndListing($user1);
        $this->testHistoryFilteringAndPagination($user1);
        $this->testTenantIsolation($user1, $user2);
        $this->testReplayConfigGeneration($user1);
        $this->testHistoryDeletion($user1);
        $this->testCollectionsAndSavedRequests($user1, $user2);

        echo "\nHistory & Collections Tests Completed: {$this->passed} Passed, {$this->failed} Failed.\n";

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
        foreach (['u1_hist@example.com', 'u2_hist@example.com'] as $email) {
            $existing = User::findByEmail($email);
            if ($existing) {
                User::deleteAccount($existing->id);
            }
        }

        $user1 = $this->auth->register('User One', 'u1_hist@example.com', 'Password123!');
        $user2 = $this->auth->register('User Two', 'u2_hist@example.com', 'Password123!');

        return ['user1' => $user1, 'user2' => $user2];
    }

    private function testHistoryCreationAndListing(User $user): void
    {
        // Execute sample request to generate history record
        $config = [
            'method' => 'GET',
            'url' => 'https://example.com/api/v1/users',
            'query' => [['key' => 'page', 'value' => '1']],
        ];
        $res = $this->outboundService->execute($user->id, $config);
        $this->assert(isset($res['history_id']) && $res['history_id'] > 0, 'Executes and generates history ID');

        $list = $this->historyService->getHistory($user->id);
        $this->assert($list['total'] >= 1, 'History list returns at least 1 record');
        $this->assert(!empty($list['items']), 'History items array is populated');
        $this->assert($list['items'][0]['target_host'] === 'example.com', 'Target host matches record');
    }

    private function testHistoryFilteringAndPagination(User $user): void
    {
        // Create POST request with secret
        $this->outboundService->execute($user->id, [
            'method' => 'POST',
            'url' => 'https://example.com/webhook?token=secret99',
            'body_type' => 'json',
            'body' => '{"action":"ping"}',
        ]);

        // Filter by POST method
        $postList = $this->historyService->getHistory($user->id, ['method' => 'POST']);
        $this->assert(count($postList['items']) >= 1, 'Filter by method POST returns matching items');
        $this->assert($postList['items'][0]['method'] === 'POST', 'All returned items are POST');

        // Filter by keyword
        $kwList = $this->historyService->getHistory($user->id, ['keyword' => 'webhook']);
        $this->assert(count($kwList['items']) >= 1, 'Filter by keyword "webhook" finds records');

        // Filter by non-existent keyword
        $emptyKw = $this->historyService->getHistory($user->id, ['keyword' => 'nonexistent_xyz_query']);
        $this->assert(count($emptyKw['items']) === 0, 'Filter by non-existent keyword returns 0 items');
    }

    private function testTenantIsolation(User $user1, User $user2): void
    {
        // User 2 creates request
        $u2Res = $this->outboundService->execute($user2->id, [
            'method' => 'GET',
            'url' => 'https://example.com/private/user2',
        ]);
        $u2HistoryId = $u2Res['history_id'];

        // 1. User 1 cannot see User 2's record in their list
        $u1List = $this->historyService->getHistory($user1->id);
        $found = false;
        foreach ($u1List['items'] as $item) {
            if ($item['id'] === $u2HistoryId) {
                $found = true;
            }
        }
        $this->assert(!$found, 'Tenant Isolation: User 1 history list does not contain User 2 records');

        // 2. User 1 cannot inspect User 2's record
        try {
            $this->historyService->getDetail($u2HistoryId, $user1->id);
            $this->assert(false, 'Tenant Isolation: User 1 should not inspect User 2 record');
        } catch (Throwable $e) {
            $this->assert(true, 'Tenant Isolation: Inspecting foreign record throws access denied');
        }

        // 3. User 1 cannot delete User 2's record
        $deleted = $this->historyService->delete($u2HistoryId, $user1->id);
        $this->assert($deleted === false, 'Tenant Isolation: User 1 cannot delete User 2 record');

        // Verify User 2 can still access their own record
        $u2Record = $this->historyService->getDetail($u2HistoryId, $user2->id);
        $this->assert($u2Record !== null, 'User 2 can access their own record');
    }

    private function testReplayConfigGeneration(User $user): void
    {
        // Create request with redacted token
        $res = $this->outboundService->execute($user->id, [
            'method' => 'POST',
            'url' => 'https://example.com/order?token=mysecrettoken',
            'headers' => [
                ['key' => 'Authorization', 'value' => 'Bearer secret-jwt-token'],
            ],
            'body_type' => 'json',
            'body' => '{"order_id":123}',
        ]);

        $replay = $this->historyService->getReplayConfig($res['history_id'], $user->id);
        $this->assert($replay['method'] === 'POST', 'Replay retains HTTP method');
        $this->assert($replay['secrets_redacted'] === true, 'Replay correctly flags secrets_redacted');
        $this->assert($replay['warning'] !== null, 'Replay provides security warning for redacted secrets');
    }

    private function testHistoryDeletion(User $user): void
    {
        $res = $this->outboundService->execute($user->id, [
            'method' => 'DELETE',
            'url' => 'https://example.com/delete-test',
        ]);
        $id = $res['history_id'];

        $deleted = $this->historyService->delete($id, $user->id);
        $this->assert($deleted === true, 'History record is deleted');

        $record = RequestHistory::findForUser($id, $user->id);
        $this->assert($record === null, 'Deleted history record cannot be found');
    }

    private function testCollectionsAndSavedRequests(User $user1, User $user2): void
    {
        // 1. Create Collection
        $col = Collection::createForUser($user1->id, 'Order Processing API');
        $this->assert(isset($col['id']) && $col['id'] > 0, 'Collection created with valid ID');
        $this->assert($col['name'] === 'Order Processing API', 'Collection name stored correctly');

        // 2. Create Saved Request
        $saved = SavedRequest::createForUser($user1->id, [
            'name' => 'Create Order',
            'method' => 'POST',
            'url' => 'https://example.com/api/orders',
            'body_type' => 'json',
            'body' => '{"item_id": 42}',
        ]);
        $this->assert(isset($saved['id']) && $saved['id'] > 0, 'Saved request created with valid ID');

        // 3. Link Saved Request to Collection
        $linked = Collection::addSavedRequest($col['id'], $saved['id'], $user1->id);
        $this->assert($linked === true, 'Saved request linked to collection');

        $items = Collection::getRequestsInCollection($col['id'], $user1->id);
        $this->assert(count($items) === 1, 'Collection contains 1 saved request');
        $this->assert($items[0]['id'] === $saved['id'], 'Linked request matches created request');

        // 4. Tenant isolation for Collections
        $u2Attempt = Collection::addSavedRequest($col['id'], $saved['id'], $user2->id);
        $this->assert($u2Attempt === false, 'Tenant Isolation: User 2 cannot modify User 1 collection');

        $u2ColFind = Collection::findForUser($col['id'], $user2->id);
        $this->assert($u2ColFind === null, 'Tenant Isolation: User 2 cannot query User 1 collection');

        // 5. Update collection
        $updated = Collection::updateForUser($col['id'], $user1->id, 'Order Processing API v2');
        $this->assert($updated === true, 'Collection name updated successfully');

        // 6. Delete collection
        $colDeleted = Collection::deleteForUser($col['id'], $user1->id);
        $this->assert($colDeleted === true, 'Collection deleted successfully');
    }
}

$test = new HistoryAndCollectionsTest();
$test->run();
