<div class="max-w-6xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
    <!-- Header -->
    <div class="mb-8 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 border-b border-slate-200/80 pb-6">
        <div>
            <div class="flex items-center gap-2 mb-1.5">
                <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-[10px] font-mono font-bold uppercase tracking-wider bg-blue-50 text-blue-700 border border-blue-200">
                    <span class="w-1.5 h-1.5 rounded-full bg-blue-500 animate-pulse"></span>
                    n8n Companion
                </span>
                <span class="text-xs text-slate-400 font-mono">&bull; Standard HTTP Integration</span>
            </div>
            <h1 class="text-2xl sm:text-3xl font-extrabold text-slate-900 tracking-tight">n8n Webhook Testing Guide</h1>
            <p class="text-xs sm:text-sm text-slate-600 mt-1">
                A comprehensive guide to testing, inspecting, and troubleshooting n8n workflows with WebhookLab.
            </p>
        </div>
        <div class="flex items-center gap-2.5">
            <a href="<?= \App\Core\View::escape($appUrl) ?>/requests/new" class="btn-press inline-flex items-center gap-1.5 px-4 py-2 bg-blue-600 hover:bg-blue-700 text-white font-semibold text-xs rounded-xl shadow-xs transition">
                <span>Open Outbound Tester</span>
                <span class="font-mono">&rarr;</span>
            </a>
            <a href="<?= \App\Core\View::escape($appUrl) ?>/catchers/new" class="btn-press inline-flex items-center gap-1.5 px-4 py-2 bg-white hover:bg-slate-50 text-slate-700 border border-slate-300 font-semibold text-xs rounded-xl shadow-xs transition">
                <span>Create Catcher</span>
                <span class="font-mono">&rarr;</span>
            </a>
        </div>
    </div>

    <!-- 1. The Two n8n URL Types -->
    <div class="grid grid-cols-1 md:grid-cols-2 gap-6 mb-8">
        <!-- Test URL -->
        <div class="card-lift bg-white p-6 rounded-2xl border border-slate-200/90 shadow-xs relative overflow-hidden">
            <div class="w-1.5 h-full bg-amber-400 absolute left-0 top-0"></div>
            <div class="pl-2">
                <div class="flex items-center justify-between mb-3">
                    <span class="px-2.5 py-0.5 text-[11px] font-mono font-bold rounded-md bg-amber-50 text-amber-800 border border-amber-200 uppercase tracking-wider">Test URL</span>
                    <span class="text-[11px] text-slate-400 font-mono">Canvas Mode</span>
                </div>
                <h3 class="text-base font-bold text-slate-900 mb-1.5">Testing In-Progress Workflows</h3>
                <p class="text-xs text-slate-600 leading-relaxed mb-4">
                    Used while building workflows in the n8n editor. In n8n, you must click <strong class="text-slate-900 font-semibold">"Listen for test event"</strong> or execute the step before sending a request from WebhookLab.
                </p>
                <div class="p-3.5 bg-amber-50/70 border border-amber-200/80 rounded-xl text-xs text-amber-900 leading-relaxed">
                    <div class="font-bold mb-0.5 flex items-center gap-1.5 text-amber-950">
                        <svg class="w-3.5 h-3.5 text-amber-600" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M8.257 3.099c.765-1.36 2.722-1.36 3.486 0l5.58 9.92c.75 1.334-.213 2.98-1.742 2.98H4.42c-1.53 0-2.493-1.646-1.743-2.98l5.58-9.92zM11 13a1 1 0 11-2 0 1 1 0 012 0zm-1-8a1 1 0 00-1 1v3a1 1 0 002 0V6a1 1 0 00-1-1z" clip-rule="evenodd"></path></svg>
                        Why 404 happens:
                    </div>
                    If n8n is not actively listening on the canvas, its internal router has not registered the temporary test webhook, returning HTTP 404.
                </div>
            </div>
        </div>

        <!-- Production URL -->
        <div class="card-lift bg-white p-6 rounded-2xl border border-slate-200/90 shadow-xs relative overflow-hidden">
            <div class="w-1.5 h-full bg-emerald-500 absolute left-0 top-0"></div>
            <div class="pl-2">
                <div class="flex items-center justify-between mb-3">
                    <span class="px-2.5 py-0.5 text-[11px] font-mono font-bold rounded-md bg-emerald-50 text-emerald-800 border border-emerald-200 uppercase tracking-wider">Production URL</span>
                    <span class="text-[11px] text-slate-400 font-mono">Published Mode</span>
                </div>
                <h3 class="text-base font-bold text-slate-900 mb-1.5">Testing Active Workflows</h3>
                <p class="text-xs text-slate-600 leading-relaxed mb-4">
                    Used once your workflow is published and switched to <strong class="text-slate-900 font-semibold">Active</strong>. Production URLs accept webhooks 24/7 without needing the editor tab open.
                </p>
                <div class="p-3.5 bg-emerald-50/70 border border-emerald-200/80 rounded-xl text-xs text-emerald-900 leading-relaxed">
                    <div class="font-bold mb-0.5 flex items-center gap-1.5 text-emerald-950">
                        <svg class="w-3.5 h-3.5 text-emerald-600" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"></path></svg>
                        Best Practice:
                    </div>
                    Always test with the Test URL first to inspect execution data, then perform final end-to-end verification against the Production URL.
                </div>
            </div>
        </div>
    </div>

    <!-- 2. Two-Way Testing Architecture -->
    <div class="bg-white p-6 sm:p-8 rounded-2xl border border-slate-200/90 shadow-xs mb-8">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 mb-6 border-b border-slate-100 pb-4">
            <div>
                <h2 class="text-lg font-bold text-slate-900">Two-Way Integration Patterns</h2>
                <p class="text-xs text-slate-500 mt-0.5">WebhookLab supports both sending to n8n and receiving from n8n.</p>
            </div>
            <span class="text-[11px] font-mono font-semibold text-slate-400 bg-slate-50 px-2.5 py-1 rounded-lg border border-slate-200">Bidirectional Testing</span>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
            <!-- Pattern 1 -->
            <div class="p-5 rounded-xl border border-slate-200/80 bg-slate-50/60 space-y-3.5">
                <div class="flex items-center gap-2.5">
                    <span class="w-6 h-6 rounded-lg bg-blue-600 text-white font-mono font-bold text-xs flex items-center justify-center shadow-xs">1</span>
                    <h3 class="text-sm font-bold text-slate-900">WebhookLab &rarr; n8n Webhook Node</h3>
                </div>
                <p class="text-xs text-slate-600 leading-relaxed">
                    Simulate incoming webhook events from Stripe, Shopify, GitHub, or any CRM by sending POST JSON to your n8n workflow.
                </p>
                <ol class="text-xs text-slate-600 list-decimal list-inside space-y-1.5 pt-2 border-t border-slate-200/70 font-sans">
                    <li>Copy n8n Webhook node URL (Test or Production).</li>
                    <li>Paste into WebhookLab <a href="<?= \App\Core\View::escape($appUrl) ?>/requests/new" class="text-blue-600 hover:text-blue-800 font-semibold underline underline-offset-2">Outbound Workspace</a>.</li>
                    <li>Add mock payload (e.g. order, customer data).</li>
                    <li>Click <strong>Send</strong> and inspect n8n execution canvas.</li>
                </ol>
            </div>

            <!-- Pattern 2 -->
            <div class="p-5 rounded-xl border border-slate-200/80 bg-slate-50/60 space-y-3.5">
                <div class="flex items-center gap-2.5">
                    <span class="w-6 h-6 rounded-lg bg-emerald-600 text-white font-mono font-bold text-xs flex items-center justify-center shadow-xs">2</span>
                    <h3 class="text-sm font-bold text-slate-900">n8n HTTP Request Node &rarr; WebhookLab Catcher</h3>
                </div>
                <p class="text-xs text-slate-600 leading-relaxed">
                    Inspect the exact payloads, headers, and formatting that your n8n workflows emit to third-party APIs.
                </p>
                <ol class="text-xs text-slate-600 list-decimal list-inside space-y-1.5 pt-2 border-t border-slate-200/70 font-sans">
                    <li>Create a <a href="<?= \App\Core\View::escape($appUrl) ?>/catchers/new" class="text-blue-600 hover:text-blue-800 font-semibold underline underline-offset-2">Catcher Endpoint</a> in WebhookLab.</li>
                    <li>Copy the unique Catcher URL.</li>
                    <li>In n8n, add an <strong>HTTP Request</strong> node and paste the URL.</li>
                    <li>Execute the node; view captured headers & body in WebhookLab.</li>
                </ol>
            </div>
        </div>
    </div>

    <!-- 3. Troubleshooting Matrix -->
    <div class="bg-white rounded-2xl border border-slate-200/90 shadow-xs overflow-hidden mb-8">
        <div class="px-6 py-4 border-b border-slate-200/80 bg-slate-50/80 flex items-center justify-between">
            <div>
                <h2 class="text-sm font-bold text-slate-900 uppercase tracking-wider">n8n HTTP Troubleshooting Matrix</h2>
                <p class="text-xs text-slate-500 mt-0.5">Diagnose common HTTP responses returned by n8n Webhook nodes.</p>
            </div>
            <span class="text-[10px] font-mono font-bold text-slate-400 uppercase tracking-wider bg-white px-2 py-1 rounded border border-slate-200">Status Guide</span>
        </div>

        <div class="divide-y divide-slate-100 text-xs">
            <div class="p-6 grid grid-cols-1 md:grid-cols-4 gap-4 items-start hover:bg-slate-50/50 transition-colors">
                <div>
                    <span class="font-mono font-bold text-amber-800 bg-amber-50 px-2.5 py-1 rounded-lg border border-amber-200 inline-block">
                        404 Not Found
                    </span>
                </div>
                <div class="md:col-span-3 text-slate-700 space-y-1.5 leading-relaxed">
                    <p class="font-bold text-slate-900">Most Common Cause: Test URL is not actively listening.</p>
                    <p class="text-slate-600">
                        1. In n8n editor, open the Webhook node and click <strong class="text-slate-900">"Listen for test event"</strong>.<br>
                        2. Verify the HTTP Method matches (e.g. GET vs POST).<br>
                        3. If using Production URL, verify the workflow toggle switch is set to <strong class="text-slate-900">Active</strong>.
                    </p>
                </div>
            </div>

            <div class="p-6 grid grid-cols-1 md:grid-cols-4 gap-4 items-start hover:bg-slate-50/50 transition-colors">
                <div>
                    <span class="font-mono font-bold text-purple-800 bg-purple-50 px-2.5 py-1 rounded-lg border border-purple-200 inline-block">
                        405 Method Not Allowed
                    </span>
                </div>
                <div class="md:col-span-3 text-slate-700 space-y-1.5 leading-relaxed">
                    <p class="font-bold text-slate-900">HTTP Method Mismatch</p>
                    <p class="text-slate-600">
                        The n8n Webhook node is configured for a specific method (e.g. POST), but WebhookLab sent a different method (e.g. GET). Adjust the method selector in WebhookLab.
                    </p>
                </div>
            </div>

            <div class="p-6 grid grid-cols-1 md:grid-cols-4 gap-4 items-start hover:bg-slate-50/50 transition-colors">
                <div>
                    <span class="font-mono font-bold text-rose-800 bg-rose-50 px-2.5 py-1 rounded-lg border border-rose-200 inline-block">
                        401 / 403 Unauthorized
                    </span>
                </div>
                <div class="md:col-span-3 text-slate-700 space-y-1.5 leading-relaxed">
                    <p class="font-bold text-slate-900">Authentication Credentials Required</p>
                    <p class="text-slate-600">
                        Your n8n node has authentication enabled (Basic Auth, Header Auth, or JWT). In WebhookLab, switch to the <strong class="text-slate-900">Auth</strong> or <strong class="text-slate-900">Headers</strong> tab and enter the required credentials.
                    </p>
                </div>
            </div>

            <div class="p-6 grid grid-cols-1 md:grid-cols-4 gap-4 items-start hover:bg-slate-50/50 transition-colors">
                <div>
                    <span class="font-mono font-bold text-rose-800 bg-rose-50 px-2.5 py-1 rounded-lg border border-rose-200 inline-block">
                        500 Server Error
                    </span>
                </div>
                <div class="md:col-span-3 text-slate-700 space-y-1.5 leading-relaxed">
                    <p class="font-bold text-slate-900">Workflow Execution Failure</p>
                    <p class="text-slate-600">
                        When n8n is set to "When Last Node Finishes" or using a "Respond to Webhook" node, an unhandled exception or crash in a downstream node will cause n8n to return HTTP 500. Open the n8n Executions log to see which node failed.
                    </p>
                </div>
            </div>

            <div class="p-6 grid grid-cols-1 md:grid-cols-4 gap-4 items-start hover:bg-slate-50/50 transition-colors">
                <div>
                    <span class="font-mono font-bold text-slate-700 bg-slate-100 px-2.5 py-1 rounded-lg border border-slate-200 inline-block">
                        Timeout (20s)
                    </span>
                </div>
                <div class="md:col-span-3 text-slate-700 space-y-1.5 leading-relaxed">
                    <p class="font-bold text-slate-900">Workflow Exceeded Maximum Timeout</p>
                    <p class="text-slate-600">
                        If your workflow takes longer than 20 seconds, configure the Webhook node to <strong class="text-slate-900">"Respond Immediately"</strong> and run the heavier processing asynchronously, or verify your reverse proxy does not terminate the connection.
                    </p>
                </div>
            </div>
        </div>
    </div>
</div>
