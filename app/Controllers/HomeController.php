<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Config;
use App\Core\Controller;
use App\Core\Database;
use App\Core\Request;
use App\Core\Response;
use App\Models\Plan;
use App\Services\PlanService;
use Throwable;

final class HomeController extends Controller
{
    public function index(Request $request): Response
    {
        $pricingMode = 'free';
        $plans = [];
        try {
            $planService = new PlanService();
            $pricingMode = $planService->getPlatformMode();
            if ($pricingMode === PlanService::MODE_PAID) {
                $plans = Plan::all(true);
            }
        } catch (Throwable $e) {
            $pricingMode = 'free';
            $plans = [];
        }

        return $this->view('home/index', [
            'pageTitle' => 'Build, Send, Capture & Inspect Webhooks',
            'pricingMode' => $pricingMode,
            'plans' => $plans,
        ]);
    }

    public function health(Request $request): Response
    {
        $dbStatus = 'ok';
        try {
            $pdo = Database::getConnection();
            $pdo->query('SELECT 1');
        } catch (Throwable $e) {
            $dbStatus = 'unavailable';
        }

        return $this->success([
            'status' => 'operational',
            'app' => Config::get('app.name'),
            'env' => Config::get('app.env'),
            'database' => $dbStatus,
            'timestamp' => gmdate('Y-m-d\TH:i:s\Z'),
        ], 'WebhookLab Foundation Operational');
    }

    public function apiHealth(Request $request): Response
    {
        return $this->health($request);
    }
}
