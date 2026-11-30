<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Config;
use App\Core\Controller;
use App\Core\Request;
use App\Core\Response;
use App\Services\HistoryService;
use Throwable;

final class HistoryController extends Controller
{
    private HistoryService $historyService;

    public function __construct(?HistoryService $historyService = null)
    {
        $this->historyService = $historyService ?? new HistoryService();
    }

    public function showHistory(Request $request): Response
    {
        $user = $request->getUser();
        $page = (int) $request->query('page', 1);
        $filters = [
            'method' => $request->query('method'),
            'status' => $request->query('status'),
            'keyword' => $request->query('keyword'),
            'date_from' => $request->query('date_from'),
            'date_to' => $request->query('date_to'),
        ];

        $data = $this->historyService->getHistory($user->id, $filters, $page, 25);

        return $this->view('history/index', [
            'pageTitle' => 'Request History',
            'user' => $user,
            'history' => $data['items'],
            'total' => $data['total'],
            'page' => $data['page'],
            'totalPages' => $data['total_pages'],
            'filters' => $filters,
        ]);
    }

    public function showDetail(Request $request): Response
    {
        $user = $request->getUser();
        $id = (int) $request->param('id');

        try {
            $record = $this->historyService->getDetail($id, $user->id);
            return $this->view('history/detail', [
                'pageTitle' => 'Request #' . $id . ' Inspection',
                'user' => $user,
                'record' => $record,
            ]);
        } catch (Throwable $e) {
            $_SESSION['_flash_error'] = 'Request record not found or inaccessible.';
            return $this->redirect(Config::get('app.url') . '/history');
        }
    }

    public function delete(Request $request): Response
    {
        $user = $request->getUser();
        $id = (int) $request->param('id');

        $this->historyService->delete($id, $user->id);
        $_SESSION['_flash_success'] = 'Request record deleted from history.';

        return $this->redirect(Config::get('app.url') . '/history');
    }

    public function clearAll(Request $request): Response
    {
        $user = $request->getUser();
        $count = $this->historyService->clearAll($user->id);

        $_SESSION['_flash_success'] = "Cleared {$count} history records.";
        return $this->redirect(Config::get('app.url') . '/history');
    }

    // --- API Endpoints ---

    public function apiList(Request $request): Response
    {
        $user = $request->getUser();
        $page = (int) $request->query('page', 1);
        $perPage = (int) $request->query('per_page', 25);
        $filters = [
            'method' => $request->query('method'),
            'status' => $request->query('status'),
            'keyword' => $request->query('keyword'),
            'date_from' => $request->query('date_from'),
            'date_to' => $request->query('date_to'),
        ];

        $data = $this->historyService->getHistory($user->id, $filters, $page, $perPage);
        return $this->success($data, 'History records retrieved');
    }

    public function apiDetail(Request $request): Response
    {
        $user = $request->getUser();
        $id = (int) $request->param('id');

        try {
            $record = $this->historyService->getDetail($id, $user->id);
            return $this->success($record, 'History record detail');
        } catch (Throwable $e) {
            return $this->error($e->getMessage(), 'NOT_FOUND', 404);
        }
    }

    public function apiDelete(Request $request): Response
    {
        $user = $request->getUser();
        $id = (int) $request->param('id');

        $deleted = $this->historyService->delete($id, $user->id);
        if ($deleted) {
            return $this->success(null, 'Record deleted successfully');
        }

        return $this->error('Record not found or not owned.', 'NOT_FOUND', 404);
    }

    public function apiReplay(Request $request): Response
    {
        $user = $request->getUser();
        $id = (int) $request->param('id');

        try {
            $replayData = $this->historyService->getReplayConfig($id, $user->id);
            return $this->success($replayData, 'Replay configuration generated');
        } catch (Throwable $e) {
            return $this->error($e->getMessage(), 'NOT_FOUND', 404);
        }
    }

    public function apiClear(Request $request): Response
    {
        $user = $request->getUser();
        $count = $this->historyService->clearAll($user->id);

        return $this->success(['cleared_count' => $count], "Cleared {$count} records");
    }
}
