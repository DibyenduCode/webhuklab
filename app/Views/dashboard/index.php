<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
    <!-- Header Row -->
    <?php
        $uName = is_object($user) ? ($user->name ?? '') : ($user['name'] ?? '');
        $uEmail = is_object($user) ? ($user->email ?? '') : ($user['email'] ?? '');
    ?>
    <div class="mb-8 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <div class="flex items-center gap-2.5">
                <h1 class="text-2xl font-black text-slate-900 tracking-tight">Developer Workspace</h1>
                <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-mono font-bold bg-blue-50 text-blue-700 border border-blue-200/60">LIVE</span>
            </div>
            <p class="text-xs sm:text-sm text-slate-500 mt-1 font-mono">
                Authenticated as <span class="font-semibold text-slate-800"><?= \App\Core\View::escape($uName) ?></span> <span class="text-slate-400">&lt;<?= \App\Core\View::escape($uEmail) ?>&gt;</span>
            </p>
        </div>
        <div class="flex items-center gap-3">
            <a href="<?= \App\Core\View::escape($appUrl) ?>/requests/new"
               class="inline-flex items-center gap-2 px-4 py-2.5 bg-blue-600 hover:bg-blue-700 text-white text-xs font-semibold rounded-xl shadow-xs transition btn-press">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"></path>
                </svg>
                <span>New Outbound Request</span>
            </a>
            <a href="<?= \App\Core\View::escape($appUrl) ?>/catchers/new"
               class="inline-flex items-center gap-2 px-4 py-2.5 bg-white hover:bg-slate-50 text-slate-700 border border-slate-300 text-xs font-semibold rounded-xl shadow-xs transition btn-press">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z"></path>
                </svg>
                <span>Create Inbound Catcher</span>
            </a>
        </div>
    </div>

    <!-- Metric Overview Cards -->
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 mb-8">
        <div class="bg-white p-5 rounded-2xl border border-slate-200/80 shadow-xs card-lift flex items-center justify-between">
            <div>
                <span class="text-[11px] font-bold text-slate-400 uppercase tracking-wider font-mono">Outbound Requests</span>
                <p class="text-2xl font-black text-slate-900 mt-1.5 font-mono"><?= number_format((int) $stats['outbound_count']) ?></p>
            </div>
            <div class="w-10 h-10 rounded-xl bg-blue-50 text-blue-600 flex items-center justify-center font-bold">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M14 5l7 7m0 0l-7 7m7-7H3"></path></svg>
            </div>
        </div>

        <div class="bg-white p-5 rounded-2xl border border-slate-200/80 shadow-xs card-lift flex items-center justify-between">
            <div>
                <span class="text-[11px] font-bold text-slate-400 uppercase tracking-wider font-mono">Active Catchers</span>
                <p class="text-2xl font-black text-slate-900 mt-1.5 font-mono"><?= number_format((int) $stats['catcher_count']) ?></p>
            </div>
            <div class="w-10 h-10 rounded-xl bg-emerald-50 text-emerald-600 flex items-center justify-center font-bold">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"></path></svg>
            </div>
        </div>

        <div class="bg-white p-5 rounded-2xl border border-slate-200/80 shadow-xs card-lift flex items-center justify-between">
            <div>
                <span class="text-[11px] font-bold text-slate-400 uppercase tracking-wider font-mono">Captured Events</span>
                <p class="text-2xl font-black text-slate-900 mt-1.5 font-mono"><?= number_format((int) $stats['captured_events_count']) ?></p>
            </div>
            <div class="w-10 h-10 rounded-xl bg-amber-50 text-amber-600 flex items-center justify-center font-bold">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 14l-7 7m0 0l-7-7m7 7V3"></path></svg>
            </div>
        </div>

        <div class="bg-white p-5 rounded-2xl border border-slate-200/80 shadow-xs card-lift flex items-center justify-between">
            <div>
                <span class="text-[11px] font-bold text-slate-400 uppercase tracking-wider font-mono">Saved Collections</span>
                <p class="text-2xl font-black text-slate-900 mt-1.5 font-mono"><?= number_format((int) $stats['collections_count']) ?></p>
            </div>
            <div class="w-10 h-10 rounded-xl bg-purple-50 text-purple-600 flex items-center justify-center font-bold">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 10h16M4 14h16M4 18h16"></path></svg>
            </div>
        </div>
    </div>

    <?php if (!empty($quotaSummary['is_paid']) && !empty($quotaSummary['plan'])): ?>
        <?php
            $qPlan = $quotaSummary['plan'];
            $qUsage = $quotaSummary['usage'];
            $outLimit = (int) ($qPlan['monthly_outbound_limit'] ?? -1);
            $catLimit = (int) ($qPlan['max_catchers'] ?? -1);
            $savLimit = (int) ($qPlan['max_saved_requests'] ?? -1);
        ?>
        <div class="mb-8 bg-white p-5 sm:p-6 rounded-2xl border border-indigo-200/80 shadow-xs">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 mb-4 pb-3 border-b border-slate-100">
                <div class="flex items-center gap-2.5">
                    <span class="px-2.5 py-0.5 rounded-full text-[10px] font-mono font-bold uppercase tracking-wider bg-indigo-50 text-indigo-700 border border-indigo-200">Active Plan</span>
                    <h3 class="text-sm font-bold text-slate-900"><?= \App\Core\View::escape($qPlan['name']) ?></h3>
                </div>
                <span class="text-xs font-mono text-slate-500">$<?= number_format((float) $qPlan['price_monthly'], 2) ?>/mo</span>
            </div>
            <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 text-xs font-mono">
                <div class="p-3 rounded-xl bg-slate-50 border border-slate-200/80">
                    <div class="text-slate-500 text-[11px] font-sans mb-1">Monthly Outbound Requests</div>
                    <div class="font-bold text-slate-900">
                        <?= number_format((int) $qUsage['monthly_outbound']) ?> / <?= $outLimit < 0 ? 'Unlimited' : number_format($outLimit) ?>
                    </div>
                </div>
                <div class="p-3 rounded-xl bg-slate-50 border border-slate-200/80">
                    <div class="text-slate-500 text-[11px] font-sans mb-1">Active Catcher Endpoints</div>
                    <div class="font-bold text-slate-900">
                        <?= number_format((int) $qUsage['catchers']) ?> / <?= $catLimit < 0 ? 'Unlimited' : number_format($catLimit) ?>
                    </div>
                </div>
                <div class="p-3 rounded-xl bg-slate-50 border border-slate-200/80">
                    <div class="text-slate-500 text-[11px] font-sans mb-1">Saved Requests</div>
                    <div class="font-bold text-slate-900">
                        <?= number_format((int) $qUsage['saved_requests']) ?> / <?= $savLimit < 0 ? 'Unlimited' : number_format($savLimit) ?>
                    </div>
                </div>
            </div>
        </div>
    <?php endif; ?>

    <!-- n8n Quick-Start Banner -->
    <div class="mb-8 p-6 rounded-2xl bg-gradient-to-r from-slate-900 via-blue-950 to-slate-900 text-white shadow-md flex flex-col md:flex-row items-start md:items-center justify-between gap-5 border border-slate-800">
        <div>
            <div class="flex items-center gap-2 mb-1.5">
                <span class="px-2 py-0.5 rounded text-[10px] font-mono font-bold bg-blue-500/20 text-blue-300 border border-blue-400/30">n8n Integration Guide</span>
                <h3 class="text-sm font-bold text-white">Testing n8n Webhook Nodes?</h3>
            </div>
            <p class="text-xs text-slate-300 max-w-2xl leading-relaxed">
                Remember to click <strong class="text-white">"Listen for test event"</strong> on your canvas before dispatching to a Test URL. Published production workflows listen on Production URLs with always-on background response.
            </p>
        </div>
        <a href="<?= \App\Core\View::escape($appUrl) ?>/integrations/n8n" class="whitespace-nowrap px-4 py-2.5 bg-blue-600 hover:bg-blue-500 text-white font-semibold text-xs rounded-xl shadow-xs transition btn-press flex items-center gap-1.5">
            <span>Diagnostic Guide</span>
            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"></path></svg>
        </a>
    </div>

    <!-- Two-Column Recent Activity Grid -->
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-8">
        <!-- Recent Outbound Requests -->
        <div class="bg-white rounded-2xl border border-slate-200/80 shadow-xs overflow-hidden">
            <div class="px-6 py-4 border-b border-slate-200/80 flex items-center justify-between">
                <div class="flex items-center gap-2">
                    <span class="w-2 h-2 rounded-full bg-blue-600"></span>
                    <h2 class="text-sm font-bold text-slate-900">Recent Outbound Requests</h2>
                </div>
                <a href="<?= \App\Core\View::escape($appUrl) ?>/history" class="text-xs font-semibold text-blue-600 hover:text-blue-700 transition">View All &rarr;</a>
            </div>

            <?php if (empty($recentRequests)): ?>
                <!-- Empty State -->
                <div class="p-10 text-center">
                    <div class="w-12 h-12 mx-auto rounded-2xl bg-slate-100 text-slate-400 flex items-center justify-center mb-3">
                        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6v6m0 0v6m0-6h6m-6 0H6"></path>
                        </svg>
                    </div>
                    <h4 class="text-sm font-bold text-slate-900">No outbound requests yet</h4>
                    <p class="text-xs text-slate-500 mt-1 max-w-xs mx-auto leading-relaxed">Execute your first HTTP test with custom headers, query params, and JSON body.</p>
                    <div class="mt-4">
                        <a href="<?= \App\Core\View::escape($appUrl) ?>/requests/new" class="inline-flex items-center px-3.5 py-2 text-xs font-semibold text-white bg-blue-600 hover:bg-blue-700 rounded-xl shadow-xs transition btn-press">
                            Send Request
                        </a>
                    </div>
                </div>
            <?php else: ?>
                <div class="divide-y divide-slate-100 text-xs">
                    <?php foreach ($recentRequests as $req): ?>
                        <div class="px-6 py-3.5 flex items-center justify-between hover:bg-slate-50/80 transition">
                            <div class="flex items-center gap-3 min-w-0">
                                <?php
                                    $mBadge = match($req['method'] ?? 'GET') {
                                        'GET' => 'bg-emerald-50 text-emerald-700 border-emerald-200/60',
                                        'POST' => 'bg-blue-50 text-blue-700 border-blue-200/60',
                                        'PUT' => 'bg-amber-50 text-amber-700 border-amber-200/60',
                                        'DELETE' => 'bg-rose-50 text-rose-700 border-rose-200/60',
                                        'PATCH' => 'bg-purple-50 text-purple-700 border-purple-200/60',
                                        default => 'bg-slate-100 text-slate-700 border-slate-200',
                                    };
                                ?>
                                <span class="px-2 py-0.5 rounded text-[10px] font-mono font-bold border <?= $mBadge ?>">
                                    <?= \App\Core\View::escape($req['method']) ?>
                                </span>
                                <span class="font-mono text-xs text-slate-800 truncate max-w-xs" title="<?= \App\Core\View::escape($req['request_url_redacted']) ?>">
                                    <?= \App\Core\View::escape($req['target_host']) ?>
                                </span>
                            </div>
                            <div class="flex items-center gap-3 font-mono">
                                <?php if ($req['response_status']): ?>
                                    <?php
                                        $statusClass = match(true) {
                                            $req['response_status'] < 300 => 'bg-emerald-50 text-emerald-700 border-emerald-200/60',
                                            $req['response_status'] < 500 => 'bg-amber-50 text-amber-700 border-amber-200/60',
                                            default => 'bg-rose-50 text-rose-700 border-rose-200/60',
                                        };
                                    ?>
                                    <span class="px-2 py-0.5 rounded text-[10px] font-bold border <?= $statusClass ?>">
                                        <?= (int) $req['response_status'] ?>
                                    </span>
                                <?php else: ?>
                                    <span class="px-2 py-0.5 rounded text-[10px] font-bold bg-rose-50 text-rose-700 border border-rose-200/60">ERR</span>
                                <?php endif; ?>
                                <span class="text-[11px] text-slate-400"><?= $req['response_time_ms'] !== null ? (int)$req['response_time_ms'] . 'ms' : '-' ?></span>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>

        <!-- Recent Inbound Events -->
        <div class="bg-white rounded-2xl border border-slate-200/80 shadow-xs overflow-hidden">
            <div class="px-6 py-4 border-b border-slate-200/80 flex items-center justify-between">
                <div class="flex items-center gap-2">
                    <span class="w-2 h-2 rounded-full bg-emerald-600"></span>
                    <h2 class="text-sm font-bold text-slate-900">Recent Captured Events</h2>
                </div>
                <a href="<?= \App\Core\View::escape($appUrl) ?>/catchers" class="text-xs font-semibold text-blue-600 hover:text-blue-700 transition">View Catchers &rarr;</a>
            </div>

            <?php if (empty($recentEvents)): ?>
                <!-- Empty State -->
                <div class="p-10 text-center">
                    <div class="w-12 h-12 mx-auto rounded-2xl bg-slate-100 text-slate-400 flex items-center justify-center mb-3">
                        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10"></path>
                        </svg>
                    </div>
                    <h4 class="text-sm font-bold text-slate-900">No captured events yet</h4>
                    <p class="text-xs text-slate-500 mt-1 max-w-xs mx-auto leading-relaxed">Create a unique webhook catcher URL to inspect incoming calls from n8n or external webhooks.</p>
                    <div class="mt-4">
                        <a href="<?= \App\Core\View::escape($appUrl) ?>/catchers/new" class="inline-flex items-center px-3.5 py-2 text-xs font-semibold text-slate-700 bg-white hover:bg-slate-50 border border-slate-300 rounded-xl shadow-xs transition btn-press">
                            Create Catcher
                        </a>
                    </div>
                </div>
            <?php else: ?>
                <div class="divide-y divide-slate-100 text-xs">
                    <?php foreach ($recentEvents as $ev): ?>
                        <div class="px-6 py-3.5 flex items-center justify-between hover:bg-slate-50/80 transition">
                            <div class="flex items-center gap-3 min-w-0">
                                <span class="px-2 py-0.5 rounded text-[10px] font-mono font-bold bg-slate-100 text-slate-800 border border-slate-200">
                                    <?= \App\Core\View::escape($ev['method']) ?>
                                </span>
                                <span class="text-xs font-medium text-slate-800 truncate" title="<?= \App\Core\View::escape($ev['catcher_name']) ?>">
                                    <?= \App\Core\View::escape($ev['catcher_name']) ?>
                                </span>
                            </div>
                            <div class="flex items-center gap-3 font-mono">
                                <span class="text-[11px] text-slate-500"><?= number_format((float) ($ev['body_size_bytes'] / 1024), 1) ?> KB</span>
                                <span class="text-[11px] text-slate-400"><?= date('H:i:s', strtotime($ev['received_at'])) ?></span>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>
