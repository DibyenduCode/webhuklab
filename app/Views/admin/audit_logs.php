<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
    <!-- Header -->
    <div class="mb-6 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 border-b border-slate-200/80 pb-6">
        <div>
            <div class="flex items-center gap-2 mb-1.5">
                <span class="inline-flex items-center px-2 py-0.5 rounded text-[10px] font-mono font-bold uppercase tracking-wider bg-purple-50 text-purple-700 border border-purple-200">
                    Audit Trail
                </span>
                <span class="text-xs text-slate-400 font-mono">&bull; Compliance &amp; Security</span>
            </div>
            <h1 class="text-2xl sm:text-3xl font-extrabold text-slate-900 tracking-tight">Security Audit Logs</h1>
            <p class="text-xs sm:text-sm text-slate-500 mt-1">Immutable trail of all privileged administrator actions and state modifications.</p>
        </div>
        <div>
            <span class="inline-flex items-center px-3 py-1.5 rounded-xl text-xs font-mono font-bold bg-white text-purple-700 border border-purple-200 shadow-xs">
                <?= number_format($total ?? 0) ?> Total Audit Records
            </span>
        </div>
    </div>

    <!-- Navigation Tabs -->
    <div class="border-b border-slate-200 mb-6">
        <nav class="-mb-px flex space-x-6 text-xs sm:text-sm">
            <a href="<?= \App\Core\View::escape($appUrl) ?>/admin" class="border-b-2 border-transparent pb-3 px-1 font-medium text-slate-500 hover:text-slate-800 hover:border-slate-300 transition">
                Overview &amp; Metrics
            </a>
            <a href="<?= \App\Core\View::escape($appUrl) ?>/admin/users" class="border-b-2 border-transparent pb-3 px-1 font-medium text-slate-500 hover:text-slate-800 hover:border-slate-300 transition">
                Users &amp; Accounts
            </a>
            <a href="<?= \App\Core\View::escape($appUrl) ?>/admin/audit-logs" class="border-b-2 border-purple-600 pb-3 px-1 font-bold text-purple-700">
                Security Audit Logs
            </a>
        </nav>
    </div>

    <!-- Audit Logs Table -->
    <div class="bg-white rounded-2xl border border-slate-200/90 shadow-xs overflow-hidden">
        <?php if (empty($logs)): ?>
            <div class="p-12 text-center">
                <p class="text-sm text-slate-500 font-medium">No audit logs recorded yet.</p>
            </div>
        <?php else: ?>
            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs text-slate-600">
                    <thead class="bg-slate-50/80 border-b border-slate-200/80 text-slate-500 font-mono text-[11px] uppercase tracking-wider">
                        <tr>
                            <th class="px-5 py-3.5">ID</th>
                            <th class="px-5 py-3.5">Admin Actor</th>
                            <th class="px-5 py-3.5">Action</th>
                            <th class="px-5 py-3.5">Target User</th>
                            <th class="px-5 py-3.5">Safe Metadata</th>
                            <th class="px-5 py-3.5 text-right">Timestamp</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 font-mono">
                        <?php foreach ($logs as $log): ?>
                            <tr class="hover:bg-slate-50/80 transition-colors">
                                <td class="px-5 py-3.5 text-slate-400">
                                    #<?= (int)$log['id'] ?>
                                </td>
                                <td class="px-5 py-3.5 font-sans">
                                    <div class="font-bold text-slate-900">User #<?= (int)$log['admin_user_id'] ?></div>
                                    <div class="text-[11px] text-slate-500 font-mono"><?= \App\Core\View::escape($log['admin_email'] ?? '') ?></div>
                                </td>
                                <td class="px-5 py-3.5">
                                    <?php
                                        $actionBadgeClass = match($log['action'] ?? '') {
                                            'user_suspended' => 'bg-rose-50 text-rose-700 border-rose-200',
                                            'user_reactivated' => 'bg-emerald-50 text-emerald-700 border-emerald-200',
                                            default => 'bg-slate-100 text-slate-700 border-slate-200',
                                        };
                                    ?>
                                    <span class="inline-flex items-center px-2 py-0.5 rounded text-[11px] font-semibold border <?= $actionBadgeClass ?>">
                                        <?= \App\Core\View::escape($log['action'] ?? '') ?>
                                    </span>
                                </td>
                                <td class="px-5 py-3.5 font-sans">
                                    <?php if (!empty($log['target_user_id'])): ?>
                                        <div class="font-bold text-slate-900">User #<?= (int)$log['target_user_id'] ?></div>
                                        <div class="text-[11px] text-slate-500 font-mono"><?= \App\Core\View::escape($log['target_email'] ?? '') ?></div>
                                    <?php else: ?>
                                        <span class="text-slate-400">&mdash;</span>
                                    <?php endif; ?>
                                </td>
                                <td class="px-5 py-3.5 font-mono text-[11px] text-slate-700 max-w-xs truncate">
                                    <?php
                                        $meta = json_decode((string)($log['metadata'] ?? '{}'), true);
                                        if (empty($meta)) {
                                            echo '<span class="text-slate-400">&mdash;</span>';
                                        } else {
                                            echo '<span class="bg-slate-100 px-1.5 py-0.5 rounded text-slate-800">' . \App\Core\View::escape(json_encode($meta, JSON_UNESCAPED_SLASHES)) . '</span>';
                                        }
                                    ?>
                                </td>
                                <td class="px-5 py-3.5 text-right font-sans text-slate-500 text-[11px] font-mono">
                                    <?= date('M d, Y H:i:s', strtotime($log['created_at'])) ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>

            <!-- Pagination -->
            <?php if ($totalPages > 1): ?>
                <div class="px-5 py-3.5 bg-slate-50/80 border-t border-slate-200/80 flex items-center justify-between text-xs text-slate-500 font-mono">
                    <div>Page <?= (int)$page ?> of <?= (int)$totalPages ?></div>
                    <div class="flex items-center gap-1.5">
                        <?php if ($page > 1): ?>
                            <a href="?page=<?= $page - 1 ?>" class="btn-press px-3 py-1.5 border border-slate-300 rounded-xl bg-white hover:bg-slate-100 transition">Previous</a>
                        <?php endif; ?>
                        <?php if ($page < $totalPages): ?>
                            <a href="?page=<?= $page + 1 ?>" class="btn-press px-3 py-1.5 border border-slate-300 rounded-xl bg-white hover:bg-slate-100 transition">Next</a>
                        <?php endif; ?>
                    </div>
                </div>
            <?php endif; ?>
        <?php endif; ?>
    </div>
</div>
