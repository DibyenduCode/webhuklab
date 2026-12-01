<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Config;
use App\Core\Controller;
use App\Core\Request;
use App\Core\Response;
use App\Models\Collection;
use App\Models\SavedRequest;
use App\Services\PlanService;
use Throwable;

final class CollectionController extends Controller
{
    public function showCollections(Request $request): Response
    {
        $user = $request->getUser();
        $collections = Collection::listForUser($user->id);
        $savedRequests = SavedRequest::listForUser($user->id);

        return $this->view('collections/index', [
            'pageTitle' => 'Collections & Saved Requests',
            'user' => $user,
            'collections' => $collections,
            'savedRequests' => $savedRequests,
        ]);
    }

    public function createCollection(Request $request): Response
    {
        $user = $request->getUser();
        $validated = $this->validate($request, [
            'name' => 'required|min:2|max:160',
        ]);

        Collection::createForUser($user->id, $validated['name']);
        $_SESSION['_flash_success'] = 'Collection created successfully.';

        return $this->redirect(Config::get('app.url') . '/collections');
    }

    public function deleteCollection(Request $request): Response
    {
        $user = $request->getUser();
        $id = (int) $request->param('id');

        Collection::deleteForUser($id, $user->id);
        $_SESSION['_flash_success'] = 'Collection deleted successfully.';

        return $this->redirect(Config::get('app.url') . '/collections');
    }

    // --- API Endpoints ---

    public function apiListCollections(Request $request): Response
    {
        $user = $request->getUser();
        $collections = Collection::listForUser($user->id);
        return $this->success($collections, 'Collections retrieved');
    }

    public function apiCreateCollection(Request $request): Response
    {
        $user = $request->getUser();
        $validated = $this->validate($request, [
            'name' => 'required|min:2|max:160',
        ]);

        $col = Collection::createForUser($user->id, $validated['name']);
        return $this->success($col, 'Collection created', 201);
    }

    public function apiUpdateCollection(Request $request): Response
    {
        $user = $request->getUser();
        $id = (int) $request->param('id');
        $validated = $this->validate($request, [
            'name' => 'required|min:2|max:160',
        ]);

        $updated = Collection::updateForUser($id, $user->id, $validated['name']);
        if ($updated) {
            return $this->success(Collection::findForUser($id, $user->id), 'Collection updated');
        }

        return $this->error('Collection not found or inaccessible.', 'NOT_FOUND', 404);
    }

    public function apiDeleteCollection(Request $request): Response
    {
        $user = $request->getUser();
        $id = (int) $request->param('id');

        $deleted = Collection::deleteForUser($id, $user->id);
        if ($deleted) {
            return $this->success(null, 'Collection deleted');
        }

        return $this->error('Collection not found or inaccessible.', 'NOT_FOUND', 404);
    }

    public function apiListSavedRequests(Request $request): Response
    {
        $user = $request->getUser();
        $requests = SavedRequest::listForUser($user->id);
        return $this->success($requests, 'Saved requests retrieved');
    }

    public function apiCreateSavedRequest(Request $request): Response
    {
        $user = $request->getUser();

        try {
            (new PlanService())->assertCanCreateSavedRequest($user->id);
        } catch (Throwable $e) {
            return $this->error($e->getMessage(), 'QUOTA_EXCEEDED', 422);
        }

        $validated = $this->validate($request, [
            'name' => 'required|min:2|max:160',
            'url' => 'required|url',
            'method' => 'required|in:GET,POST,PUT,PATCH,DELETE,HEAD,OPTIONS',
        ]);

        $data = [
            'name' => $validated['name'],
            'url' => $validated['url'],
            'method' => $validated['method'],
            'query_params' => $request->input('query_params'),
            'headers' => $request->input('headers'),
            'body_type' => $request->input('body_type', 'none'),
            'body' => $request->input('body'),
            'auth_type' => $request->input('auth_type', 'none'),
        ];

        $saved = SavedRequest::createForUser($user->id, $data);

        // Optional: add to collection if collection_id provided
        $collectionId = $request->input('collection_id');
        if ($collectionId) {
            Collection::addSavedRequest((int) $collectionId, $saved['id'], $user->id);
        }

        return $this->success($saved, 'Request saved successfully', 201);
    }

    public function apiDeleteSavedRequest(Request $request): Response
    {
        $user = $request->getUser();
        $id = (int) $request->param('id');

        $deleted = SavedRequest::deleteForUser($id, $user->id);
        if ($deleted) {
            return $this->success(null, 'Saved request deleted');
        }

        return $this->error('Saved request not found or inaccessible.', 'NOT_FOUND', 404);
    }

    public function apiAddRequestToCollection(Request $request): Response
    {
        $user = $request->getUser();
        $collectionId = (int) $request->param('id');
        $savedRequestId = (int) $request->input('saved_request_id');

        $added = Collection::addSavedRequest($collectionId, $savedRequestId, $user->id);
        if ($added) {
            return $this->success(null, 'Request added to collection');
        }

        return $this->error('Failed to link request to collection. Check ownership.', 'FAILED', 422);
    }
}
