<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Config;
use App\Core\Controller;
use App\Core\Request;
use App\Core\Response;
use App\Models\CapturedEvent;
use App\Models\CatcherEndpoint;
use App\Services\CatcherService;
use Throwable;

final class CatcherController extends Controller
{
    private CatcherService $catcherService;

    public function __construct(?CatcherService $catcherService = null)
    {
        $this->catcherService = $catcherService ?? new CatcherService();
    }

    public function showCatchers(Request $request): Response
    {
        $user = $request->getUser();
        $catchers = CatcherEndpoint::listForUser($user->id);

        return $this->view('catcher/index', [
            'pageTitle' => 'Webhook Catchers',
            'user' => $user,
            'catchers' => $catchers,
        ]);
    }

    public function showCreate(Request $request): Response
    {
        $user = $request->getUser();

        return $this->view('catcher/create', [
            'pageTitle' => 'Create Inbound Catcher',
            'user' => $user,
            'errors' => $_SESSION['_flash_errors'] ?? [],
        ]);
    }

    public function create(Request $request): Response
    {
        $user = $request->getUser();
        $validated = $this->validate($request, [
            'name' => 'required|min:2|max:160',
        ]);

        $allowedMethods = (array) $request->input('methods', ['POST', 'GET']);
        $status = (int) $request->input('response_status', 200);
        $contentType = (string) $request->input('content_type', 'application/json');
        $body = (string) $request->input('response_body', '{"success":true,"message":"Webhook received"}');

        try {
            $created = $this->catcherService->createCatcher($user->id, $validated['name'], $allowedMethods, $status, $contentType, $body);

            // Store raw token in flash session to show once
            $_SESSION['_new_catcher_token'] = $created['raw_token'];
            $_SESSION['_new_catcher_url'] = $created['public_url'];
            $_SESSION['_flash_success'] = 'Catcher endpoint created successfully. Copy your unique Catcher URL below!';

            return $this->redirect(Config::get('app.url') . '/catchers/' . $created['id']);
        } catch (Throwable $e) {
            $_SESSION['_flash_errors'] = ['create' => [$e->getMessage()]];
            return $this->redirect(Config::get('app.url') . '/catchers/new');
        }
    }

    public function showDetail(Request $request): Response
    {
        $user = $request->getUser();
        $id = (int) $request->param('id');

        $catcher = CatcherEndpoint::findForUser($id, $user->id);
        if (!$catcher) {
            $_SESSION['_flash_error'] = 'Catcher endpoint not found or inaccessible.';
            return $this->redirect(Config::get('app.url') . '/catchers');
        }

        $page = (int) $request->query('page', 1);
        $eventsData = CapturedEvent::listForCatcher($id, $page, 20);

        $newToken = $_SESSION['_new_catcher_token'] ?? null;
        $newUrl = $_SESSION['_new_catcher_url'] ?? null;
        unset($_SESSION['_new_catcher_token'], $_SESSION['_new_catcher_url']);

        return $this->view('catcher/detail', [
            'pageTitle' => 'Catcher: ' . $catcher['name'],
            'user' => $user,
            'catcher' => $catcher,
            'events' => $eventsData['items'],
            'totalEvents' => $eventsData['total'],
            'page' => $eventsData['page'],
            'totalPages' => $eventsData['total_pages'],
            'newToken' => $newToken,
            'newUrl' => $newUrl,
        ]);
    }

    public function showEventDetail(Request $request): Response
    {
        $user = $request->getUser();
        $catcherId = (int) $request->param('id');
        $eventId = (int) $request->param('eventId');

        $catcher = CatcherEndpoint::findForUser($catcherId, $user->id);
        if (!$catcher) {
            return $this->redirect(Config::get('app.url') . '/catchers');
        }

        $event = CapturedEvent::findForCatcher($eventId, $catcherId);
        if (!$event) {
            return $this->redirect(Config::get('app.url') . '/catchers/' . $catcherId);
        }

        $event['headers_parsed'] = json_decode((string) ($event['headers_redacted'] ?? '[]'), true) ?: [];
        $event['query_parsed'] = json_decode((string) ($event['query_params'] ?? '[]'), true) ?: [];

        return $this->view('catcher/event', [
            'pageTitle' => 'Captured Event #' . $eventId,
            'user' => $user,
            'catcher' => $catcher,
            'event' => $event,
        ]);
    }

    public function rotate(Request $request): Response
    {
        $user = $request->getUser();
        $id = (int) $request->param('id');

        try {
            $rotated = $this->catcherService->rotateToken($id, $user->id);
            $_SESSION['_new_catcher_token'] = $rotated['raw_token'];
            $_SESSION['_new_catcher_url'] = $rotated['public_url'];
            $_SESSION['_flash_success'] = 'Catcher URL rotated successfully! Old URL is now completely deactivated.';
        } catch (Throwable $e) {
            $_SESSION['_flash_error'] = $e->getMessage();
        }

        return $this->redirect(Config::get('app.url') . '/catchers/' . $id);
    }

    public function toggle(Request $request): Response
    {
        $user = $request->getUser();
        $id = (int) $request->param('id');
        $catcher = CatcherEndpoint::findForUser($id, $user->id);

        if ($catcher) {
            $newStatus = empty($catcher['is_active']);
            CatcherEndpoint::toggleActive($id, $user->id, $newStatus);
            $_SESSION['_flash_success'] = 'Catcher status updated to ' . ($newStatus ? 'Active' : 'Disabled') . '.';
        }

        return $this->redirect(Config::get('app.url') . '/catchers/' . $id);
    }

    public function delete(Request $request): Response
    {
        $user = $request->getUser();
        $id = (int) $request->param('id');

        CatcherEndpoint::deleteForUser($id, $user->id);
        $_SESSION['_flash_success'] = 'Catcher endpoint deleted.';

        return $this->redirect(Config::get('app.url') . '/catchers');
    }

    public function deleteEvent(Request $request): Response
    {
        $user = $request->getUser();
        $catcherId = (int) $request->param('id');
        $eventId = (int) $request->param('eventId');

        $catcher = CatcherEndpoint::findForUser($catcherId, $user->id);
        if ($catcher) {
            CapturedEvent::deleteForCatcher($eventId, $catcherId);
            $_SESSION['_flash_success'] = 'Captured event deleted.';
        }

        return $this->redirect(Config::get('app.url') . '/catchers/' . $catcherId);
    }

    // --- Public Inbound Catch Handler ---

    public function catch(Request $request): Response
    {
        $token = (string) $request->param('token');
        return $this->catcherService->handleInbound($token, $request);
    }

    // --- API Endpoints ---

    public function apiList(Request $request): Response
    {
        $user = $request->getUser();
        $catchers = CatcherEndpoint::listForUser($user->id);
        return $this->success($catchers, 'Catchers retrieved');
    }

    public function apiCreate(Request $request): Response
    {
        $user = $request->getUser();
        $validated = $this->validate($request, [
            'name' => 'required|min:2|max:160',
        ]);

        $methods = (array) $request->input('methods', ['POST', 'GET']);
        $status = (int) $request->input('response_status', 200);
        $contentType = (string) $request->input('content_type', 'application/json');
        $body = $request->input('response_body');

        $created = $this->catcherService->createCatcher($user->id, $validated['name'], $methods, $status, $contentType, $body);
        return $this->success($created, 'Catcher created successfully', 201);
    }

    public function apiRotate(Request $request): Response
    {
        $user = $request->getUser();
        $id = (int) $request->param('id');

        try {
            $res = $this->catcherService->rotateToken($id, $user->id);
            return $this->success($res, 'Catcher token rotated');
        } catch (Throwable $e) {
            return $this->error($e->getMessage(), 'NOT_FOUND', 404);
        }
    }

    public function apiDelete(Request $request): Response
    {
        $user = $request->getUser();
        $id = (int) $request->param('id');

        $deleted = CatcherEndpoint::deleteForUser($id, $user->id);
        if ($deleted) {
            return $this->success(null, 'Catcher deleted');
        }

        return $this->error('Catcher not found or inaccessible.', 'NOT_FOUND', 404);
    }

    public function apiEvents(Request $request): Response
    {
        $user = $request->getUser();
        $id = (int) $request->param('id');
        $catcher = CatcherEndpoint::findForUser($id, $user->id);

        if (!$catcher) {
            return $this->error('Catcher not found or inaccessible.', 'NOT_FOUND', 404);
        }

        $page = (int) $request->query('page', 1);
        $perPage = (int) $request->query('per_page', 25);
        $data = CapturedEvent::listForCatcher($id, $page, $perPage);

        return $this->success($data, 'Events retrieved');
    }

    public function apiEventDetail(Request $request): Response
    {
        $user = $request->getUser();
        $id = (int) $request->param('id');
        $eventId = (int) $request->param('eventId');

        $catcher = CatcherEndpoint::findForUser($id, $user->id);
        if (!$catcher) {
            return $this->error('Catcher not found or inaccessible.', 'NOT_FOUND', 404);
        }

        $event = CapturedEvent::findForCatcher($eventId, $id);
        if (!$event) {
            return $this->error('Event not found.', 'NOT_FOUND', 404);
        }

        return $this->success($event, 'Event details');
    }

    public function apiDeleteEvent(Request $request): Response
    {
        $user = $request->getUser();
        $id = (int) $request->param('id');
        $eventId = (int) $request->param('eventId');

        $catcher = CatcherEndpoint::findForUser($id, $user->id);
        if (!$catcher) {
            return $this->error('Catcher not found.', 'NOT_FOUND', 404);
        }

        $deleted = CapturedEvent::deleteForCatcher($eventId, $id);
        if ($deleted) {
            return $this->success(null, 'Captured event deleted');
        }

        return $this->error('Event not found.', 'NOT_FOUND', 404);
    }
}
