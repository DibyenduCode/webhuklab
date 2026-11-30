<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Core\Request;
use App\Core\Response;
use App\Services\OutboundRequestService;
use Throwable;

final class OutboundController extends Controller
{
    private OutboundRequestService $outboundService;

    public function __construct(?OutboundRequestService $outboundService = null)
    {
        $this->outboundService = $outboundService ?? new OutboundRequestService();
    }

    public function showWorkspace(Request $request): Response
    {
        $user = $request->getUser();

        return $this->view('outbound/index', [
            'pageTitle' => 'Outbound Request Workspace',
            'user' => $user,
        ]);
    }

    public function execute(Request $request): Response
    {
        $user = $request->getUser();

        $validated = $this->validate($request, [
            'url' => 'required|url',
            'method' => 'required|in:GET,POST,PUT,PATCH,DELETE,HEAD,OPTIONS',
        ]);

        $config = [
            'url' => $validated['url'],
            'method' => $validated['method'],
            'query' => (array) $request->input('query', []),
            'headers' => (array) $request->input('headers', []),
            'body_type' => (string) $request->input('body_type', 'none'),
            'body' => $request->input('body'),
            'auth' => (array) $request->input('auth', ['type' => 'none']),
            'saved_request_id' => $request->input('saved_request_id'),
        ];

        try {
            $result = $this->outboundService->execute($user->id, $config);
            return $this->success($result, 'Request processed');
        } catch (Throwable $e) {
            return $this->error($e->getMessage(), 'EXECUTION_FAILED', 422);
        }
    }
}
