<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
    <!-- Header Row -->
    <?php
        $uName = is_object($user) ? ($user->name ?? '') : ($user['name'] ?? '');
        $uEmail = is_object($user) ? ($user->email ?? '') : ($user['email'] ?? '');
    ?>
    <div class="mb-8 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h1 class="text-2xl font-extrabold text-slate-900 tracking-tight">Developer Workspace</h1>
            <p class="text-sm text-slate-500 mt-1">
                Signed in as <span class="font-medium text-slate-800"><?= \App\Core\View::escape($uName) ?></span> (<?= \App\Core\View::escape($uEmail) ?>)
            </p>
        </div>
        <div class="flex items-center gap-3">
            <a href="<?= \App\Core\View::escape($appUrl) ?>/requests/new"
               class="inline-flex items-center gap-2 px-4 py-2 bg-blue-600 hover:bg-blue-700 text-white text-sm font-semibold rounded-lg shadow-sm transition">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"></path>
                </svg>
                New Outbound Request
            </a>
            <a href="<?= \App\Core\View::escape($appUrl) ?>/catchers/new"
               class="inline-flex items-center gap-2 px-4 py-2 bg-white hover:bg-slate-50 text-slate-700 border border-slate-300 text-sm font-semibold rounded-lg shadow-xs transition">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z"></path>
                </svg>
                Create Inbound Catcher
            </a>
        </div>
    </div>

    <!-- Metric Overview Cards -->
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 mb-8">
        <div class="bg-white p-5 rounded-xl border border-slate-200 shadow-xs flex items-center justify-between">
            <div>
                <span class="text-xs font-semibold text-slate-500 uppercase tracking-wider">Outbound Requests</span>
                <p class="text-2xl font-extrabold text-slate-900 mt-1"><?= (int) $stats['outbound_count'] ?></p>
            </div>
            <div class="w-10 h-10 rounded-lg bg-blue-50 text-blue-600 flex items-center justify-center font-bold text-lg">
                &rarr;
            </div>
        </div>

        <div class="bg-white p-5 rounded-xl border border-slate-200 shadow-xs flex items-center justify-between">
            <div>
                <span class="text-xs font-semibold text-slate-500 uppercase tracking-wider">Active Catchers</span>
                <p class="text-2xl font-extrabold text-slate-900 mt-1"><?= (int) $stats['catcher_count'] ?></p>
            </div>
            <div class="w-10 h-10 rounded-lg bg-emerald-50 text-emerald-600 flex items-center justify-center font-bold text-lg">
                &larr;
            </div>
        </div>

        <div class="bg-white p-5 rounded-xl border border-slate-200 shadow-xs flex items-center justify-between">
            <div>
                <span class="text-xs font-semibold text-slate-500 uppercase tracking-wider">Captured Events</span>
                <p class="text-2xl font-extrabold text-slate-900 mt-1"><?= (int) $stats['captured_events_count'] ?></p>
            </div>
            <div class="w-10 h-10 rounded-lg bg-amber-50 text-amber-600 flex items-center justify-center font-bold text-lg">
                &darr;
            </div>
        </div>

        <div class="bg-white p-5 rounded-xl border border-slate-200 shadow-xs flex items-center justify-between">
            <div>
                <span class="text-xs font-semibold text-slate-500 uppercase tracking-wider">Saved Collections</span>
                <p class="text-2xl font-extrabold text-slate-900 mt-1"><?= (int) $stats['collections_count'] ?></p>
            </div>
            <div class="w-10 h-10 rounded-lg bg-purple-50 text-purple-600 flex items-center justify-center font-bold text-lg">
                &#9776;
            </div>
        </div>
    </div>

    <!-- n8n Quick-Start Banner -->
    <div class="mb-8 p-5 rounded-xl bg-gradient-to-r from-blue-900 to-indigo-900 text-white shadow-sm flex flex-col md:flex-row items-start md:items-center justify-between gap-4">
        <div>
            <div class="flex items-center gap-2 mb-1">
                <span class="px-2 py-0.5 rounded bg-blue-500/30 text-blue-200 font-semibold text-xs border border-blue-400/30">n8n Integration Guide</span>
                <h3 class="text-base font-bold text-white">Testing n8n Webhook Nodes</h3>
            </div>
            <p class="text-sm text-blue-100 max-w-2xl">
                Testing an active n8n workflow? Remember to click <strong>"Listen for test event"</strong> in your n8n canvas before sending requests to a Test URL. For published workflows, use the Production URL.
            </p>
        </div>
        <a href="<?= \App\Core\View::escape($appUrl) ?>/requests/new" class="whitespace-nowrap px-4 py-2 bg-white hover:bg-blue-50 text-blue-900 font-semibold text-xs rounded-lg shadow transition">
            Test n8n Webhook &rarr;
        </a>
    </div>

    <!-- Two-Column Recent Activity Grid -->
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-8">
        <!-- Recent Outbound Requests -->
        <div class="bg-white rounded-xl border border-slate-200 shadow-xs overflow-hidden">
            <div class="px-6 py-4 border-b border-slate-200 flex items-center justify-between">
                <h2 class="text-base font-bold text-slate-900">Recent Outbound Requests</h2>
                <a href="<?= \App\Core\View::escape($appUrl) ?>/history" class="text-xs font-semibold text-blue-600 hover:text-blue-700">View All</a>
            </div>

            <?php if (empty($recentRequests)): ?>
                <!-- Empty State -->
                <div class="p-8 text-center">
                    <div class="w-12 h-12 mx-auto rounded-full bg-slate-100 text-slate-400 flex items-center justify-center mb-3">
                        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6v6m0 0v6m0-6h6m-6 0H6"></path>
                        </svg>
                    </div>
                    <h4 class="text-sm font-semibold text-slate-900">No outbound requests yet</h4>
                    <p class="text-xs text-slate-500 mt-1 max-w-xs mx-auto">Build and send your first HTTP request with custom headers, query params, and JSON body.</p>
                    <div class="mt-4">
                        <a href="<?= \App\Core\View::escape($appUrl) ?>/requests/new" class="inline-flex items-center px-3 py-1.5 text-xs font-semibold text-white bg-blue-600 hover:bg-blue-700 rounded-lg shadow-xs transition">
                            Send Request
                        </a>
                    </div>
                </div>
            <?php else: ?>
                <div class="divide-y divide-slate-100">
                    <?php foreach ($recentRequests as $req): ?>
                        <div class="px-6 py-3 flex items-center justify-between hover:bg-slate-50 transition text-sm">
                            <div class="flex items-center gap-3 min-w-0">
                                <span class="px-2 py-0.5 rounded text-xs font-mono font-bold <?= $req['method'] === 'GET' ? 'bg-blue-100 text-blue-800' : ($req['method'] === 'POST' ? 'bg-emerald-100 text-emerald-800' : 'bg-amber-100 text-amber-800') ?>">
                                    <?= \App\Core\View::escape($req['method']) ?>
                                </span>
                                <span class="font-mono text-xs text-slate-800 truncate max-w-xs" title="<?= \App\Core\View::escape($req['request_url_redacted']) ?>">
                                    <?= \App\Core\View::escape($req['target_host']) ?>
                                </span>
                            </div>
                            <div class="flex items-center gap-3">
                                <?php if ($req['response_status']): ?>
                                    <span class="px-2 py-0.5 rounded text-xs font-semibold <?= $req['response_status'] < 300 ? 'bg-emerald-50 text-emerald-700' : ($req['response_status'] < 500 ? 'bg-amber-50 text-amber-700' : 'bg-red-50 text-red-700') ?>">
                                        <?= (int) $req['response_status'] ?>
                                    </span>
                                <?php else: ?>
                                    <span class="px-2 py-0.5 rounded text-xs font-semibold bg-red-50 text-red-700">ERR</span>
                                <?php endif; ?>
                                <span class="text-xs text-slate-400"><?= $req['response_time_ms'] !== null ? (int)$req['response_time_ms'] . 'ms' : '-' ?></span>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>

        <!-- Recent Inbound Events -->
        <div class="bg-white rounded-xl border border-slate-200 shadow-xs overflow-hidden">
            <div class="px-6 py-4 border-b border-slate-200 flex items-center justify-between">
                <h2 class="text-base font-bold text-slate-900">Recent Captured Events</h2>
                <a href="<?= \App\Core\View::escape($appUrl) ?>/catchers" class="text-xs font-semibold text-blue-600 hover:text-blue-700">View Catchers</a>
            </div>

            <?php if (empty($recentEvents)): ?>
                <!-- Empty State -->
                <div class="p-8 text-center">
                    <div class="w-12 h-12 mx-auto rounded-full bg-slate-100 text-slate-400 flex items-center justify-center mb-3">
                        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10"></path>
                        </svg>
                    </div>
                    <h4 class="text-sm font-semibold text-slate-900">No captured events yet</h4>
                    <p class="text-xs text-slate-500 mt-1 max-w-xs mx-auto">Create a unique webhook catcher URL and point an external service or n8n workflow at it.</p>
                    <div class="mt-4">
                        <a href="<?= \App\Core\View::escape($appUrl) ?>/catchers/new" class="inline-flex items-center px-3 py-1.5 text-xs font-semibold text-slate-700 bg-white hover:bg-slate-50 border border-slate-300 rounded-lg shadow-xs transition">
                            Create Catcher
                        </a>
                    </div>
                </div>
            <?php else: ?>
                <div class="divide-y divide-slate-100">
                    <?php foreach ($recentEvents as $ev): ?>
                        <div class="px-6 py-3 flex items-center justify-between hover:bg-slate-50 transition text-sm">
                            <div class="flex items-center gap-3 min-w-0">
                                <span class="px-2 py-0.5 rounded text-xs font-mono font-bold bg-slate-100 text-slate-800">
                                    <?= \App\Core\View::escape($ev['method']) ?>
                                </span>
                                <span class="text-xs font-medium text-slate-800 truncate" title="<?= \App\Core\View::escape($ev['catcher_name']) ?>">
                                    <?= \App\Core\View::escape($ev['catcher_name']) ?>
                                </span>
                            </div>
                            <div class="flex items-center gap-3">
                                <span class="text-xs text-slate-500 font-mono"><?= number_format((float) ($ev['body_size_bytes'] / 1024), 1) ?> KB</span>
                                <span class="text-xs text-slate-400"><?= \App\Core\View::escape($ev['received_at']) ?></span>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>
