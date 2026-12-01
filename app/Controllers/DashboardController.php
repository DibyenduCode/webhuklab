<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Core\Database;
use App\Core\Request;
use App\Core\Response;
use App\Services\PlanService;
use PDO;
use Throwable;

final class DashboardController extends Controller
{
    public function index(Request $request): Response
    {
        $user = $request->getUser();
        $userId = $user->id;

        $stats = [
            'outbound_count' => 0,
            'catcher_count' => 0,
            'captured_events_count' => 0,
            'collections_count' => 0,
        ];
        $recentRequests = [];
        $recentEvents = [];

        try {
            $pdo = Database::getConnection();

            // Outbound count
            $stmt = $pdo->prepare("SELECT COUNT(*) FROM `request_history` WHERE `user_id` = ?");
            $stmt->execute([$userId]);
            $stats['outbound_count'] = (int) $stmt->fetchColumn();

            // Catcher count
            $stmt = $pdo->prepare("SELECT COUNT(*) FROM `catcher_endpoints` WHERE `user_id` = ?");
            $stmt->execute([$userId]);
            $stats['catcher_count'] = (int) $stmt->fetchColumn();

            // Captured events count
            $stmt = $pdo->prepare(
                "SELECT COUNT(ce.id) FROM `captured_events` ce
                 JOIN `catcher_endpoints` ep ON ce.catcher_endpoint_id = ep.id
                 WHERE ep.user_id = ?"
            );
            $stmt->execute([$userId]);
            $stats['captured_events_count'] = (int) $stmt->fetchColumn();

            // Collections count
            $stmt = $pdo->prepare("SELECT COUNT(*) FROM `collections` WHERE `user_id` = ?");
            $stmt->execute([$userId]);
            $stats['collections_count'] = (int) $stmt->fetchColumn();

            // Recent outbound requests
            $stmt = $pdo->prepare(
                "SELECT `id`, `method`, `target_host`, `request_url_redacted`, `response_status`, `response_time_ms`, `created_at`
                 FROM `request_history`
                 WHERE `user_id` = ?
                 ORDER BY `created_at` DESC
                 LIMIT 5"
            );
            $stmt->execute([$userId]);
            $recentRequests = $stmt->fetchAll(PDO::FETCH_ASSOC);

            // Recent inbound events
            $stmt = $pdo->prepare(
                "SELECT ce.id, ce.method, ce.content_type, ce.body_size_bytes, ce.received_at, ep.name AS catcher_name
                 FROM `captured_events` ce
                 JOIN `catcher_endpoints` ep ON ce.catcher_endpoint_id = ep.id
                 WHERE ep.user_id = ?
                 ORDER BY ce.received_at DESC
                 LIMIT 5"
            );
            $stmt->execute([$userId]);
            $recentEvents = $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (Throwable $e) {
            // Log internally; do not expose internal PDO details
            \App\Core\Logger::error('Error loading dashboard stats', ['user_id' => $userId, 'error' => $e->getMessage()]);
        }

        return $this->view('dashboard/index', [
            'pageTitle' => 'Dashboard',
            'user' => $user,
            'stats' => $stats,
            'recentRequests' => $recentRequests,
            'recentEvents' => $recentEvents,
            'quotaSummary' => (new PlanService())->getUserQuotaSummary($userId),
        ]);
    }
}
