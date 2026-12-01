<?php
    $methodColors = [
        'GET'     => 'bg-emerald-50 text-emerald-700 border-emerald-200',
        'POST'    => 'bg-blue-50 text-blue-700 border-blue-200',
        'PUT'     => 'bg-amber-50 text-amber-700 border-amber-200',
        'PATCH'   => 'bg-purple-50 text-purple-700 border-purple-200',
        'DELETE'  => 'bg-rose-50 text-rose-700 border-rose-200',
    ];
    $methodDist = $metrics['method_distribution'] ?? [];
    $topSenders = $metrics['top_senders'] ?? [];
?>
<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
    <!-- Header -->
    <div class="mb-8 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 border-b border-slate-200/80 pb-6">
        <div>
            <div class="flex items-center gap-2 mb-1.5">
                <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-[10px] font-mono font-bold uppercase tracking-wider bg-purple-50 text-purple-700 border border-purple-200">
                    <span class="w-1.5 h-1.5 rounded-full bg-purple-600"></span>
                    Administrator Access
                </span>
                <span class="text-xs text-slate-400 font-mono">&bull; Platform Operations &amp; Health</span>
            </div>
            <h1 class="text-2xl sm:text-3xl font-extrabold text-slate-900 tracking-tight">Super Admin Portal</h1>
            <p class="text-xs sm:text-sm text-slate-500 mt-1">Monitor user accounts, request counts, HTTP request types, SMTP setup, and platform health.</p>
        </div>
        <div class="flex items-center gap-2">
            <a href="<?= \App\Core\View::escape($appUrl) ?>/admin/users" class="btn-press inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl text-xs font-semibold bg-purple-600 hover:bg-purple-700 text-white shadow-xs transition">
                <span>Manage Users</span>
                <span class="font-mono">&rarr;</span>
            </a>
            <span class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl text-xs font-semibold bg-emerald-50 text-emerald-800 border border-emerald-200">
                <svg class="w-3.5 h-3.5 text-emerald-600" fill="currentColor" viewBox="0 0 20 20">
                    <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"></path>
                </svg>
                Zero-Payload Privacy Enforced
            </span>
        </div>
    </div>

    <!-- Navigation Tabs -->
    <?php $activeTab = 'overview'; require __DIR__ . '/_nav.php'; ?>

    <!-- Top Stats Row -->
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-5 mb-8">
        <!-- Total Users -->
        <div class="card-lift bg-white p-6 rounded-2xl border border-slate-200/90 shadow-xs">
            <div class="flex items-center justify-between">
                <span class="text-[11px] font-mono font-bold text-slate-400 uppercase tracking-wider">Registered Users</span>
                <span class="p-2 bg-blue-50 text-blue-600 rounded-xl border border-blue-100">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z"></path>
                    </svg>
                </span>
            </div>
            <div class="mt-4">
                <div class="text-3xl font-extrabold text-slate-900 font-mono tracking-tight"><?= number_format($metrics['users']['total'] ?? 0) ?></div>
                <div class="flex items-center gap-2 mt-2 text-xs text-slate-500 font-mono">
                    <span class="text-emerald-700 font-semibold"><?= number_format($metrics['users']['active'] ?? 0) ?> active</span>
                    <span>&bull;</span>
                    <span class="text-rose-600 font-semibold"><?= number_format($metrics['users']['suspended'] ?? 0) ?> suspended</span>
                </div>
            </div>
        </div>

        <!-- Total Activity Volume -->
        <div class="card-lift bg-white p-6 rounded-2xl border border-slate-200/90 shadow-xs">
            <div class="flex items-center justify-between">
                <span class="text-[11px] font-mono font-bold text-slate-400 uppercase tracking-wider">Total HTTP Activity</span>
                <span class="p-2 bg-indigo-50 text-indigo-600 rounded-xl border border-indigo-100">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z"></path>
                    </svg>
                </span>
            </div>
            <div class="mt-4">
                <div class="text-3xl font-extrabold text-slate-900 font-mono tracking-tight"><?= number_format($metrics['volume']['total_activity'] ?? 0) ?></div>
                <div class="flex items-center gap-2 mt-2 text-xs text-slate-500 font-mono">
                    <span class="font-medium text-slate-700"><?= number_format($metrics['volume']['total_outbound'] ?? 0) ?> outbound</span>
                    <span>&bull;</span>
                    <span class="font-medium text-slate-700"><?= number_format($metrics['volume']['total_inbound'] ?? 0) ?> inbound</span>
                </div>
            </div>
        </div>

        <!-- HTTP Health Success Rate -->
        <div class="card-lift bg-white p-6 rounded-2xl border border-slate-200/90 shadow-xs">
            <div class="flex items-center justify-between">
                <span class="text-[11px] font-mono font-bold text-slate-400 uppercase tracking-wider">Success (2xx)</span>
                <span class="p-2 bg-emerald-50 text-emerald-600 rounded-xl border border-emerald-100">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                    </svg>
                </span>
            </div>
            <div class="mt-4">
                <div class="text-3xl font-extrabold text-slate-900 font-mono tracking-tight"><?= number_format($metrics['status_distribution']['2xx'] ?? 0) ?></div>
                <div class="flex items-center gap-2 mt-2 text-xs text-slate-500 font-mono">
                    <span class="text-amber-700 font-semibold"><?= number_format($metrics['status_distribution']['4xx'] ?? 0) ?> 4xx</span>
                    <span>&bull;</span>
                    <span class="text-rose-600 font-semibold"><?= number_format($metrics['status_distribution']['5xx'] ?? 0) ?> 5xx</span>
                </div>
            </div>
        </div>

        <!-- Database Storage -->
        <div class="card-lift bg-white p-6 rounded-2xl border border-slate-200/90 shadow-xs">
            <div class="flex items-center justify-between">
                <span class="text-[11px] font-mono font-bold text-slate-400 uppercase tracking-wider">Database Storage</span>
                <span class="p-2 bg-purple-50 text-purple-600 rounded-xl border border-purple-100">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 7v10c0 2 1.5 3 3.5 3h9c2 0 3.5-1 3.5-3V7c0-2-1.5-3-3.5-3h-9C5.5 4 4 5 4 7zm0 5c0 2 1.5 3 3.5 3h9c2 0 3.5-1 3.5-3"></path>
                    </svg>
                </span>
            </div>
            <div class="mt-4">
                <div class="text-3xl font-extrabold text-slate-900 font-mono tracking-tight"><?= \App\Core\View::escape($metrics['storage']['formatted'] ?? '0 B') ?></div>
                <div class="mt-2 text-xs text-slate-500 font-mono">
                    <span><?= number_format($metrics['storage']['bytes'] ?? 0) ?> bytes allocated</span>
                </div>
            </div>
        </div>
    </div>

    <!-- Request Types & Top Senders Row -->
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6 mb-8">
        <!-- Global Request Types Breakdown -->
        <div class="bg-white p-6 sm:p-7 rounded-2xl border border-slate-200/90 shadow-xs">
            <div class="flex items-center justify-between mb-4">
                <h2 class="text-sm font-bold text-slate-900 uppercase tracking-wider">Request Types Breakdown (HTTP Methods)</h2>
                <span class="text-[11px] font-mono text-slate-400">Outbound Calls</span>
            </div>

            <?php if (empty($methodDist)): ?>
                <div class="py-8 text-center text-xs text-slate-400 font-mono">
                    No outbound HTTP requests recorded across the platform yet.
                </div>
            <?php else: ?>
                <div class="space-y-3.5">
                    <?php
                        $totalMethodReq = max(1, array_sum($methodDist));
                        foreach ($methodDist as $mName => $mCount):
                            $pct = min(100, round(($mCount / $totalMethodReq) * 100));
                            $badgeCls = $methodColors[$mName] ?? 'bg-slate-100 text-slate-700 border-slate-200';
                            $barCls = match ($mName) {
                                'GET' => 'bg-emerald-500',
                                'POST' => 'bg-blue-500',
                                'PUT' => 'bg-amber-500',
                                'PATCH' => 'bg-purple-500',
                                'DELETE' => 'bg-rose-500',
                                default => 'bg-slate-500',
                            };
                    ?>
                        <div>
                            <div class="flex items-center justify-between text-xs font-mono mb-1.5">
                                <span class="px-2 py-0.5 rounded font-bold text-[11px] border <?= $badgeCls ?>"><?= \App\Core\View::escape($mName) ?></span>
                                <span class="text-slate-700 font-semibold"><?= number_format($mCount) ?> <span class="text-slate-400">(<?= $pct ?>%)</span></span>
                            </div>
                            <div class="w-full bg-slate-100 rounded-full h-2">
                                <div class="<?= $barCls ?> h-2 rounded-full" style="width: <?= $pct ?>%"></div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>

        <!-- Top Active Request Senders -->
        <div class="bg-white rounded-2xl border border-slate-200/90 shadow-xs overflow-hidden">
            <div class="px-6 py-4 border-b border-slate-200/80 bg-slate-50/80 flex items-center justify-between">
                <h2 class="text-xs font-mono font-bold text-slate-800 uppercase tracking-wider">Top Request Senders</h2>
                <a href="<?= \App\Core\View::escape($appUrl) ?>/admin/users" class="text-xs font-semibold text-purple-700 hover:text-purple-900">View All Users &rarr;</a>
            </div>
            <?php if (empty($topSenders)): ?>
                <div class="p-10 text-center text-xs text-slate-400 font-mono">
                    No user outbound activity recorded yet.
                </div>
            <?php else: ?>
                <div class="divide-y divide-slate-100 text-xs">
                    <?php foreach ($topSenders as $sender): ?>
                        <div class="px-6 py-3.5 flex items-center justify-between gap-3 hover:bg-slate-50/70 transition">
                            <div class="min-w-0">
                                <a href="<?= \App\Core\View::escape($appUrl) ?>/admin/users/<?= (int) $sender['id'] ?>" class="font-bold text-slate-900 hover:text-purple-700 truncate block">
                                    <?= \App\Core\View::escape($sender['name'] ?? '') ?>
                                </a>
                                <div class="text-[11px] text-slate-500 font-mono truncate"><?= \App\Core\View::escape($sender['email'] ?? '') ?></div>
                            </div>
                            <div class="flex items-center gap-2 shrink-0 flex-wrap justify-end">
                                <?php foreach (array_slice($sender['method_breakdown'] ?? [], 0, 3, true) as $m => $cnt): ?>
                                    <span class="px-1.5 py-0.5 rounded text-[10px] font-mono font-bold border <?= $methodColors[$m] ?? 'bg-slate-100 text-slate-700 border-slate-200' ?>">
                                        <?= \App\Core\View::escape($m) ?> &times;<?= (int) $cnt ?>
                                    </span>
                                <?php endforeach; ?>
                                <span class="px-2 py-0.5 rounded-lg bg-slate-900 text-white font-mono text-[11px] font-bold">
                                    <?= number_format((int) ($sender['outbound_count'] ?? 0)) ?> reqs
                                </span>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <!-- Operational Detail Grids -->
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6 mb-8">
        <!-- Status Breakdown Card -->
        <div class="bg-white p-6 sm:p-7 rounded-2xl border border-slate-200/90 shadow-xs">
            <h2 class="text-sm font-bold text-slate-900 uppercase tracking-wider mb-5 flex items-center gap-2">
                <svg class="w-4 h-4 text-slate-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"></path>
                </svg>
                Outbound HTTP Response Distribution
            </h2>
            <div class="space-y-4">
                <div>
                    <div class="flex justify-between text-xs font-mono font-semibold mb-1.5">
                        <span class="text-emerald-700">2xx Success</span>
                        <span class="text-slate-700"><?= number_format($metrics['status_distribution']['2xx'] ?? 0) ?></span>
                    </div>
                    <div class="w-full bg-slate-100 rounded-full h-2">
                        <?php
                            $totalOut = max(1, $metrics['volume']['total_outbound'] ?? 1);
                            $pct2xx = min(100, round((($metrics['status_distribution']['2xx'] ?? 0) / $totalOut) * 100));
                        ?>
                        <div class="bg-emerald-500 h-2 rounded-full transition-all duration-500" style="width: <?= $pct2xx ?>%"></div>
                    </div>
                </div>

                <div>
                    <div class="flex justify-between text-xs font-mono font-semibold mb-1.5">
                        <span class="text-amber-700">4xx Client Errors</span>
                        <span class="text-slate-700"><?= number_format($metrics['status_distribution']['4xx'] ?? 0) ?></span>
                    </div>
                    <div class="w-full bg-slate-100 rounded-full h-2">
                        <?php
                            $pct4xx = min(100, round((($metrics['status_distribution']['4xx'] ?? 0) / $totalOut) * 100));
                        ?>
                        <div class="bg-amber-500 h-2 rounded-full transition-all duration-500" style="width: <?= $pct4xx ?>%"></div>
                    </div>
                </div>

                <div>
                    <div class="flex justify-between text-xs font-mono font-semibold mb-1.5">
                        <span class="text-rose-700">5xx Server Errors</span>
                        <span class="text-slate-700"><?= number_format($metrics['status_distribution']['5xx'] ?? 0) ?></span>
                    </div>
                    <div class="w-full bg-slate-100 rounded-full h-2">
                        <?php
                            $pct5xx = min(100, round((($metrics['status_distribution']['5xx'] ?? 0) / $totalOut) * 100));
                        ?>
                        <div class="bg-rose-500 h-2 rounded-full transition-all duration-500" style="width: <?= $pct5xx ?>%"></div>
                    </div>
                </div>

                <div>
                    <div class="flex justify-between text-xs font-mono font-semibold mb-1.5">
                        <span class="text-slate-700">Transport &amp; Timeout Errors</span>
                        <span class="text-slate-700"><?= number_format($metrics['status_distribution']['transport_errors'] ?? 0) ?></span>
                    </div>
                    <div class="w-full bg-slate-100 rounded-full h-2">
                        <?php
                            $pctErr = min(100, round((($metrics['status_distribution']['transport_errors'] ?? 0) / $totalOut) * 100));
                        ?>
                        <div class="bg-slate-400 h-2 rounded-full transition-all duration-500" style="width: <?= $pctErr ?>%"></div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Privacy & Security Architecture Summary -->
        <div class="bg-white p-6 sm:p-7 rounded-2xl border border-slate-200/90 shadow-xs">
            <h2 class="text-sm font-bold text-slate-900 uppercase tracking-wider mb-3 flex items-center gap-2">
                <svg class="w-4 h-4 text-purple-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"></path>
                </svg>
                Zero-Payload Privacy Policy
            </h2>
            <p class="text-xs text-slate-600 leading-relaxed mb-4">
                WebhookLab enforces strict tenant isolation. Super Admins manage user accounts, passwords, request counts, HTTP method types, and SMTP mail configuration without accessing private user payloads.
            </p>
            <ul class="text-xs text-slate-700 space-y-2.5 border-t border-slate-100 pt-3.5">
                <li class="flex items-start gap-2">
                    <span class="w-1.5 h-1.5 rounded-full bg-emerald-500 mt-1.5 shrink-0"></span>
                    <span><strong>Payload Isolation:</strong> Request and response bodies are never queried or rendered in admin interfaces.</span>
                </li>
                <li class="flex items-start gap-2">
                    <span class="w-1.5 h-1.5 rounded-full bg-emerald-500 mt-1.5 shrink-0"></span>
                    <span><strong>Role Separation:</strong> Super Admin accounts are strictly isolated from standard user workspace tools.</span>
                </li>
                <li class="flex items-start gap-2">
                    <span class="w-1.5 h-1.5 rounded-full bg-emerald-500 mt-1.5 shrink-0"></span>
                    <span><strong>Immutable Audit Logs:</strong> Status changes, password resets, and SMTP updates are recorded.</span>
                </li>
            </ul>
        </div>
    </div>
</div>
