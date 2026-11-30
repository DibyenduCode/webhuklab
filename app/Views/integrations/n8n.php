<div class="max-w-6xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
    <!-- Header -->
    <div class="mb-8 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <div class="flex items-center gap-2 mb-1">
                <span class="px-2.5 py-0.5 rounded-full text-xs font-bold bg-blue-100 text-blue-800">n8n Companion</span>
                <span class="text-xs text-slate-400">&bull; Standard HTTP Integration</span>
            </div>
            <h1 class="text-3xl font-extrabold text-slate-900 tracking-tight">n8n Webhook Testing Guide</h1>
            <p class="text-sm text-slate-600 mt-1">
                A comprehensive guide to testing, inspecting, and troubleshooting n8n workflows with WebhookLab.
            </p>
        </div>
        <div class="flex items-center gap-3">
            <a href="<?= \App\Core\View::escape($appUrl) ?>/requests/new" class="px-4 py-2 bg-blue-600 hover:bg-blue-700 text-white font-semibold text-xs rounded-xl shadow-xs transition">
                Open Outbound Tester &rarr;
            </a>
            <a href="<?= \App\Core\View::escape($appUrl) ?>/catchers/new" class="px-4 py-2 bg-white hover:bg-slate-50 text-slate-700 border border-slate-300 font-semibold text-xs rounded-xl shadow-xs transition">
                Create Catcher &rarr;
            </a>
        </div>
    </div>

    <!-- 1. The Two n8n URL Types -->
    <div class="grid grid-cols-1 md:grid-cols-2 gap-6 mb-8">
        <!-- Test URL -->
        <div class="bg-white p-6 rounded-2xl border border-slate-200 shadow-xs relative overflow-hidden">
            <div class="w-2 h-full bg-amber-400 absolute left-0 top-0"></div>
            <div class="flex items-center justify-between mb-2">
                <span class="px-2 py-0.5 text-xs font-bold rounded bg-amber-100 text-amber-800 uppercase tracking-wider">Test URL</span>
                <span class="text-xs text-slate-400">Canvas Mode</span>
            </div>
            <h3 class="text-base font-bold text-slate-900 mb-2">Testing In-Progress Workflows</h3>
            <p class="text-xs text-slate-600 leading-relaxed mb-4">
                Used while building workflows in the n8n editor. In n8n, you must click <strong class="text-slate-800">"Listen for test event"</strong> or execute the step before sending a request from WebhookLab.
            </p>
            <div class="p-3 bg-amber-50/70 border border-amber-200 rounded-xl text-xs text-amber-900">
                <strong>Why 404 happens:</strong> If n8n is not actively listening on the canvas, its internal router has not registered the temporary test webhook, returning HTTP 404.
            </div>
        </div>

        <!-- Production URL -->
        <div class="bg-white p-6 rounded-2xl border border-slate-200 shadow-xs relative overflow-hidden">
            <div class="w-2 h-full bg-emerald-500 absolute left-0 top-0"></div>
            <div class="flex items-center justify-between mb-2">
                <span class="px-2 py-0.5 text-xs font-bold rounded bg-emerald-100 text-emerald-800 uppercase tracking-wider">Production URL</span>
                <span class="text-xs text-slate-400">Published Mode</span>
            </div>
            <h3 class="text-base font-bold text-slate-900 mb-2">Testing Active Workflows</h3>
            <p class="text-xs text-slate-600 leading-relaxed mb-4">
                Used once your workflow is published and switched to <strong class="text-slate-800">Active</strong>. Production URLs accept webhooks 24/7 without needing the editor tab open.
            </p>
            <div class="p-3 bg-emerald-50/70 border border-emerald-200 rounded-xl text-xs text-emerald-900">
                <strong>Best Practice:</strong> Always test with the Test URL first to inspect execution data, then perform final end-to-end verification against the Production URL.
            </div>
        </div>
    </div>

    <!-- 2. Two-Way Testing Architecture -->
    <div class="bg-white p-6 sm:p-8 rounded-2xl border border-slate-200 shadow-xs mb-8">
        <h2 class="text-lg font-bold text-slate-900 mb-2">Two-Way Integration Patterns</h2>
        <p class="text-xs text-slate-500 mb-6">WebhookLab supports both sending to n8n and receiving from n8n.</p>

        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
            <!-- Pattern 1 -->
            <div class="p-5 rounded-xl border border-slate-200 bg-slate-50/50 space-y-3">
                <div class="flex items-center gap-2">
                    <span class="w-6 h-6 rounded-full bg-blue-600 text-white font-bold text-xs flex items-center justify-center">1</span>
                    <h3 class="text-sm font-bold text-slate-900">WebhookLab &rarr; n8n Webhook Node</h3>
                </div>
                <p class="text-xs text-slate-600">Simulate incoming webhook events from Stripe, Shopify, GitHub, or any CRM by sending POST JSON to your n8n workflow.</p>
                <ol class="text-xs text-slate-600 list-decimal list-inside space-y-1 pt-1 font-sans">
                    <li>Copy n8n Webhook node URL (Test or Production).</li>
                    <li>Paste into WebhookLab <a href="<?= \App\Core\View::escape($appUrl) ?>/requests/new" class="text-blue-600 underline">Outbound Workspace</a>.</li>
                    <li>Add mock payload (e.g. order, customer data).</li>
                    <li>Click <strong>Send</strong> and inspect n8n execution canvas.</li>
                </ol>
            </div>

            <!-- Pattern 2 -->
            <div class="p-5 rounded-xl border border-slate-200 bg-slate-50/50 space-y-3">
                <div class="flex items-center gap-2">
                    <span class="w-6 h-6 rounded-full bg-emerald-600 text-white font-bold text-xs flex items-center justify-center">2</span>
                    <h3 class="text-sm font-bold text-slate-900">n8n HTTP Request Node &rarr; WebhookLab Catcher</h3>
                </div>
                <p class="text-xs text-slate-600">Inspect the exact payloads, headers, and formatting that your n8n workflows emit to third-party APIs.</p>
                <ol class="text-xs text-slate-600 list-decimal list-inside space-y-1 pt-1 font-sans">
                    <li>Create a <a href="<?= \App\Core\View::escape($appUrl) ?>/catchers/new" class="text-blue-600 underline">Catcher Endpoint</a> in WebhookLab.</li>
                    <li>Copy the unique Catcher URL.</li>
                    <li>In n8n, add an <strong>HTTP Request</strong> node and paste the URL.</li>
                    <li>Execute the node; view captured headers & body in WebhookLab.</li>
                </ol>
            </div>
        </div>
    </div>

    <!-- 3. Troubleshooting Matrix -->
    <div class="bg-white rounded-2xl border border-slate-200 shadow-xs overflow-hidden mb-8">
        <div class="px-6 py-4 border-b border-slate-200 bg-slate-50">
            <h2 class="text-base font-bold text-slate-900">n8n HTTP Troubleshooting Matrix</h2>
            <p class="text-xs text-slate-500 mt-0.5">Diagnose common HTTP responses returned by n8n Webhook nodes.</p>
        </div>

        <div class="divide-y divide-slate-100 text-xs">
            <div class="p-6 grid grid-cols-1 md:grid-cols-4 gap-4 items-start">
                <div class="font-mono font-bold text-amber-700 bg-amber-50 px-2.5 py-1 rounded inline-block w-fit">
                    404 Not Found
                </div>
                <div class="md:col-span-3 text-slate-700 space-y-1">
                    <p class="font-bold">Most Common Cause: Test URL is not actively listening.</p>
                    <p class="text-slate-500">
                        1. In n8n editor, open the Webhook node and click <strong>"Listen for test event"</strong>.<br>
                        2. Verify the HTTP Method matches (e.g. GET vs POST).<br>
                        3. If using Production URL, verify the workflow toggle switch is set to <strong>Active</strong>.
                    </p>
                </div>
            </div>

            <div class="p-6 grid grid-cols-1 md:grid-cols-4 gap-4 items-start">
                <div class="font-mono font-bold text-purple-700 bg-purple-50 px-2.5 py-1 rounded inline-block w-fit">
                    405 Method Not Allowed
                </div>
                <div class="md:col-span-3 text-slate-700 space-y-1">
                    <p class="font-bold">HTTP Method Mismatch</p>
                    <p class="text-slate-500">
                        The n8n Webhook node is configured for a specific method (e.g. POST), but WebhookLab sent a different method (e.g. GET). Adjust the method selector in WebhookLab.
                    </p>
                </div>
            </div>

            <div class="p-6 grid grid-cols-1 md:grid-cols-4 gap-4 items-start">
                <div class="font-mono font-bold text-red-700 bg-red-50 px-2.5 py-1 rounded inline-block w-fit">
                    401 / 403 Unauthorized
                </div>
                <div class="md:col-span-3 text-slate-700 space-y-1">
                    <p class="font-bold">Authentication Credentials Required</p>
                    <p class="text-slate-500">
                        Your n8n node has authentication enabled (Basic Auth, Header Auth, or JWT). In WebhookLab, switch to the <strong>Auth</strong> or <strong>Headers</strong> tab and enter the required credentials.
                    </p>
                </div>
            </div>

            <div class="p-6 grid grid-cols-1 md:grid-cols-4 gap-4 items-start">
                <div class="font-mono font-bold text-red-700 bg-red-50 px-2.5 py-1 rounded inline-block w-fit">
                    500 Server Error
                </div>
                <div class="md:col-span-3 text-slate-700 space-y-1">
                    <p class="font-bold">Workflow Execution Failure</p>
                    <p class="text-slate-500">
                        When n8n is set to "When Last Node Finishes" or using a "Respond to Webhook" node, an unhandled exception or crash in a downstream node will cause n8n to return HTTP 500. Open the n8n Executions log to see which node failed.
                    </p>
                </div>
            </div>

            <div class="p-6 grid grid-cols-1 md:grid-cols-4 gap-4 items-start">
                <div class="font-mono font-bold text-slate-700 bg-slate-100 px-2.5 py-1 rounded inline-block w-fit">
                    Timeout (20s)
                </div>
                <div class="md:col-span-3 text-slate-700 space-y-1">
                    <p class="font-bold">Workflow Exceeded Maximum Timeout</p>
                    <p class="text-slate-500">
                        If your workflow takes longer than 20 seconds, configure the Webhook node to <strong>"Respond Immediately"</strong> and run the heavier processing asynchronously, or verify your reverse proxy does not terminate the connection.
                    </p>
                </div>
            </div>
        </div>
    </div>
</div>
