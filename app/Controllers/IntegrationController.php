<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Core\Request;
use App\Core\Response;

final class IntegrationController extends Controller
{
    public function showN8nGuide(Request $request): Response
    {
        $user = $request->getUser();

        return $this->view('integrations/n8n', [
            'pageTitle' => 'n8n Webhook Integration & Troubleshooting Guide',
            'user' => $user,
        ]);
    }
}
