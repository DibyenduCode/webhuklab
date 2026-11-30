<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
    <!-- Header -->
    <div class="mb-6 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h1 class="text-2xl font-black text-slate-900 tracking-tight">Security Audit Logs</h1>
            <p class="text-xs sm:text-sm text-slate-500 mt-1">Immutable trail of all privileged administrator actions and state modifications.</p>
        </div>
        <div>
            <span class="inline-flex items-center px-3 py-1.5 rounded-xl text-xs font-semibold bg-purple-50 text-purple-700 border border-purple-200">
                <?= number_format($total ?? 0) ?> Total Audit Records
            </span>
        </div>
    </div>

    <!-- Navigation Tabs -->
    <div class="border-b border-slate-200 mb-6">
        <nav class="-mb-px flex space-x-6">
            <a href="<?= \App\Core\View::escape($appUrl) ?>/admin" class="border-b-2 border-transparent pb-3 px-1 text-sm font-medium text-slate-500 hover:text-slate-700 hover:border-slate-300 transition">
                Overview &amp; Metrics
            </a>
            <a href="<?= \App\Core\View::escape($appUrl) ?>/admin/users" class="border-b-2 border-transparent pb-3 px-1 text-sm font-medium text-slate-500 hover:text-slate-700 hover:border-slate-300 transition">
                Users &amp; Accounts
            </a>
            <a href="<?= \App\Core\View::escape($appUrl) ?>/admin/audit-logs" class="border-b-2 border-purple-600 pb-3 px-1 text-sm font-semibold text-purple-600">
                Security Audit Logs
            </a>
        </nav>
    </div>

    <!-- Audit Logs Table -->
    <div class="bg-white rounded-2xl border border-slate-200 shadow-xs overflow-hidden">
        <?php if (empty($logs)): ?>
            <div class="p-12 text-center">
                <p class="text-sm text-slate-500 font-medium">No audit logs recorded yet.</p>
            </div>
        <?php else: ?>
            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs text-slate-600">
                    <thead class="bg-slate-50 border-b border-slate-200 text-slate-500 font-semibold uppercase tracking-wider">
                        <tr>
                            <th class="px-4 py-3">ID</th>
                            <th class="px-4 py-3">Admin Actor</th>
                            <th class="px-4 py-3">Action</th>
                            <th class="px-4 py-3">Target User</th>
                            <th class="px-4 py-3">Safe Metadata</th>
                            <th class="px-4 py-3 text-right">Timestamp</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 font-mono">
                        <?php foreach ($logs as $log): ?>
                            <tr class="hover:bg-slate-50 transition">
                                <td class="px-4 py-3 text-slate-400">
                                    #<?= (int)$log['id'] ?>
                                </td>
                                <td class="px-4 py-3 font-sans">
                                    <div class="font-semibold text-slate-900">User #<?= (int)$log['admin_user_id'] ?></div>
                                    <div class="text-[11px] text-slate-500 font-mono"><?= \App\Core\View::escape($log['admin_email'] ?? '') ?></div>
                                </td>
                                <td class="px-4 py-3">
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
                                <td class="px-4 py-3 font-sans">
                                    <?php if (!empty($log['target_user_id'])): ?>
                                        <div class="font-semibold text-slate-900">User #<?= (int)$log['target_user_id'] ?></div>
                                        <div class="text-[11px] text-slate-500 font-mono"><?= \App\Core\View::escape($log['target_email'] ?? '') ?></div>
                                    <?php else: ?>
                                        <span class="text-slate-400">&mdash;</span>
                                    <?php endif; ?>
                                </td>
                                <td class="px-4 py-3 font-mono text-[11px] text-slate-700 max-w-xs truncate">
                                    <?php
                                        $meta = json_decode((string)($log['metadata'] ?? '{}'), true);
                                        if (empty($meta)) {
                                            echo '<span class="text-slate-400">&mdash;</span>';
                                        } else {
                                            echo \App\Core\View::escape(json_encode($meta, JSON_UNESCAPED_SLASHES));
                                        }
                                    ?>
                                </td>
                                <td class="px-4 py-3 text-right font-sans text-slate-500 text-[11px]">
                                    <?= date('M d, Y H:i:s', strtotime($log['created_at'])) ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>

            <!-- Pagination -->
            <?php if ($totalPages > 1): ?>
                <div class="px-4 py-3 bg-slate-50 border-t border-slate-200 flex items-center justify-between text-xs text-slate-500">
                    <div>Page <?= (int)$page ?> of <?= (int)$totalPages ?></div>
                    <div class="flex items-center gap-1">
                        <?php if ($page > 1): ?>
                            <a href="?page=<?= $page - 1 ?>" class="px-2.5 py-1.5 border border-slate-300 rounded-md bg-white hover:bg-slate-100 transition">Previous</a>
                        <?php endif; ?>
                        <?php if ($page < $totalPages): ?>
                            <a href="?page=<?= $page + 1 ?>" class="px-2.5 py-1.5 border border-slate-300 rounded-md bg-white hover:bg-slate-100 transition">Next</a>
                        <?php endif; ?>
                    </div>
                </div>
            <?php endif; ?>
        <?php endif; ?>
    </div>
</div>
