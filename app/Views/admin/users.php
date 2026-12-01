<?php
    $methodColors = [
        'GET'     => 'bg-emerald-50 text-emerald-700 border-emerald-200',
        'POST'    => 'bg-blue-50 text-blue-700 border-blue-200',
        'PUT'     => 'bg-amber-50 text-amber-700 border-amber-200',
        'PATCH'   => 'bg-purple-50 text-purple-700 border-purple-200',
        'DELETE'  => 'bg-rose-50 text-rose-700 border-rose-200',
    ];
?>
<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
    <!-- Header -->
    <div class="mb-6 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 border-b border-slate-200/80 pb-6">
        <div>
            <div class="flex items-center gap-2 mb-1.5">
                <span class="inline-flex items-center px-2 py-0.5 rounded text-[10px] font-mono font-bold uppercase tracking-wider bg-purple-50 text-purple-700 border border-purple-200">
                    Accounts Registry
                </span>
                <span class="text-xs text-slate-400 font-mono">&bull; Requests, Methods &amp; Password Control</span>
            </div>
            <h1 class="text-2xl sm:text-3xl font-extrabold text-slate-900 tracking-tight">User Management</h1>
            <p class="text-xs sm:text-sm text-slate-500 mt-1">Inspect users, total requests sent, HTTP request types, account status, and reset user passwords.</p>
        </div>
        <div>
            <span class="inline-flex items-center px-3 py-1.5 rounded-xl text-xs font-mono font-bold bg-white text-slate-700 border border-slate-200 shadow-xs">
                <?= number_format($total ?? 0) ?> Total Users
            </span>
        </div>
    </div>

    <!-- Navigation Tabs -->
    <?php $activeTab = 'users'; require __DIR__ . '/_nav.php'; ?>

    <!-- Filters -->
    <div class="card-lift bg-white p-4 rounded-2xl border border-slate-200/90 shadow-xs mb-6">
        <form action="<?= \App\Core\View::escape($appUrl) ?>/admin/users" method="GET" class="grid grid-cols-1 sm:grid-cols-3 gap-3">
            <div class="sm:col-span-2">
                <input type="text" name="keyword" placeholder="Search by user name or email..." value="<?= \App\Core\View::escape($filters['keyword'] ?? '') ?>"
                       class="w-full text-xs px-3.5 py-2.5 border border-slate-300 rounded-xl focus:ring-2 focus:ring-purple-500 focus:outline-none transition">
            </div>
            <div class="flex items-center gap-2">
                <select name="status" class="w-full text-xs px-3.5 py-2.5 border border-slate-300 rounded-xl bg-white focus:ring-2 focus:ring-purple-500 focus:outline-none transition">
                    <option value="">All Statuses</option>
                    <option value="active" <?= ($filters['status'] ?? '') === 'active' ? 'selected' : '' ?>>Active</option>
                    <option value="suspended" <?= ($filters['status'] ?? '') === 'suspended' ? 'selected' : '' ?>>Suspended</option>
                </select>
                <button type="submit" class="btn-press px-4 py-2.5 bg-purple-600 hover:bg-purple-700 text-white text-xs font-semibold rounded-xl shadow-xs transition shrink-0">
                    Filter
                </button>
                <a href="<?= \App\Core\View::escape($appUrl) ?>/admin/users" class="btn-press px-3 py-2.5 text-xs text-slate-600 hover:bg-slate-100 border border-slate-200 rounded-xl transition shrink-0">
                    Reset
                </a>
            </div>
        </form>
    </div>

    <!-- Users Table -->
    <div class="bg-white rounded-2xl border border-slate-200/90 shadow-xs overflow-hidden">
        <?php if (empty($users)): ?>
            <div class="p-12 text-center">
                <p class="text-sm text-slate-500 font-medium">No users matched the criteria.</p>
            </div>
        <?php else: ?>
            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs text-slate-600">
                    <thead class="bg-slate-50/80 border-b border-slate-200/80 text-slate-500 font-mono text-[11px] uppercase tracking-wider">
                        <tr>
                            <th class="px-5 py-3.5">User</th>
                            <th class="px-5 py-3.5">Role &amp; Status</th>
                            <th class="px-5 py-3.5">Requests Sent</th>
                            <th class="px-5 py-3.5">Request Types</th>
                            <th class="px-5 py-3.5">Last Login</th>
                            <th class="px-5 py-3.5 text-right">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        <?php foreach ($users as $u): ?>
                            <tr class="hover:bg-slate-50/80 transition-colors">
                                <td class="px-5 py-3.5 font-medium text-slate-900">
                                    <div class="flex items-center gap-3">
                                        <div class="w-8 h-8 rounded-xl bg-purple-100 text-purple-700 font-bold flex items-center justify-center uppercase text-xs font-mono shadow-xs shrink-0">
                                            <?= substr($u['name'] ?? 'U', 0, 1) ?>
                                        </div>
                                        <div class="min-w-0">
                                            <div class="font-bold text-slate-900 truncate"><?= \App\Core\View::escape($u['name'] ?? '') ?></div>
                                            <div class="text-[11px] text-slate-500 font-mono truncate"><?= \App\Core\View::escape($u['email'] ?? '') ?></div>
                                        </div>
                                    </div>
                                </td>
                                <td class="px-5 py-3.5">
                                    <div class="flex flex-wrap items-center gap-1.5">
                                        <?php if (($u['role'] ?? '') === 'super_admin'): ?>
                                            <span class="inline-flex items-center px-2 py-0.5 rounded text-[10px] font-mono font-bold bg-purple-50 text-purple-700 border border-purple-200">
                                                Super Admin
                                            </span>
                                        <?php else: ?>
                                            <span class="inline-flex items-center px-2 py-0.5 rounded text-[10px] font-mono font-medium bg-slate-100 text-slate-700 border border-slate-200">
                                                User
                                            </span>
                                        <?php endif; ?>

                                        <?php if (($u['status'] ?? '') === 'active'): ?>
                                            <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-mono font-semibold bg-emerald-50 text-emerald-700 border border-emerald-200">
                                                Active
                                            </span>
                                        <?php elseif (($u['status'] ?? '') === 'suspended'): ?>
                                            <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-mono font-semibold bg-rose-50 text-rose-700 border border-rose-200">
                                                Suspended
                                            </span>
                                        <?php else: ?>
                                            <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-mono font-semibold bg-amber-50 text-amber-700 border border-amber-200">
                                                <?= \App\Core\View::escape($u['status'] ?? 'pending') ?>
                                            </span>
                                        <?php endif; ?>

                                        <?php if (($platformMode ?? 'free') === 'paid' && ($u['role'] ?? '') !== 'super_admin'): ?>
                                            <span class="inline-flex items-center px-2 py-0.5 rounded text-[10px] font-mono font-semibold bg-indigo-50 text-indigo-700 border border-indigo-200">
                                                <?= \App\Core\View::escape($u['plan_name'] ?? 'Free Starter') ?>
                                            </span>
                                        <?php endif; ?>
                                    </div>
                                </td>
                                <td class="px-5 py-3.5 text-slate-600 font-mono">
                                    <div class="font-bold text-slate-900 text-xs"><?= number_format((int) ($u['outbound_count'] ?? 0)) ?> outbound</div>
                                    <div class="text-[11px] text-slate-400">
                                        <?= number_format((int) ($u['inbound_count'] ?? 0)) ?> inbound &bull; <?= number_format((int) ($u['catcher_count'] ?? 0)) ?> catchers
                                    </div>
                                </td>
                                <td class="px-5 py-3.5">
                                    <?php $methods = $u['method_breakdown'] ?? []; ?>
                                    <?php if (empty($methods)): ?>
                                        <span class="text-[11px] text-slate-400 font-mono">No requests</span>
                                    <?php else: ?>
                                        <div class="flex flex-wrap gap-1">
                                            <?php foreach ($methods as $m => $cnt): ?>
                                                <span class="px-1.5 py-0.5 rounded text-[10px] font-mono font-bold border <?= $methodColors[$m] ?? 'bg-slate-100 text-slate-700 border-slate-200' ?>">
                                                    <?= \App\Core\View::escape($m) ?> &times;<?= (int) $cnt ?>
                                                </span>
                                            <?php endforeach; ?>
                                        </div>
                                    <?php endif; ?>
                                </td>
                                <td class="px-5 py-3.5 text-slate-500 text-[11px] font-mono">
                                    <div><?= !empty($u['last_login_at']) ? date('M d, Y H:i', strtotime($u['last_login_at'])) : '<span class="text-slate-400">Never</span>' ?></div>
                                    <div class="text-[10px] text-slate-400">Joined <?= date('M d, Y', strtotime($u['created_at'])) ?></div>
                                </td>
                                <td class="px-5 py-3.5 text-right">
                                    <div class="flex items-center justify-end gap-2">
                                        <a href="<?= \App\Core\View::escape($appUrl) ?>/admin/users/<?= (int) $u['id'] ?>" class="btn-press px-3 py-1.5 text-xs font-semibold text-slate-700 hover:text-slate-900 hover:bg-slate-100 rounded-xl transition border border-slate-300">
                                            Manage &amp; Password
                                        </a>

                                        <?php if ((int) $u['id'] !== (int) ($user->id ?? 0)): ?>
                                            <?php if (($u['status'] ?? '') === 'active'): ?>
                                                <form action="<?= \App\Core\View::escape($appUrl) ?>/admin/users/<?= (int) $u['id'] ?>/status" method="POST" onsubmit="return confirm('Suspend user <?= \App\Core\View::escape(addslashes($u['email'])) ?>? They will be locked out from executing requests and accessing the platform.');" class="inline">
                                                    <input type="hidden" name="_csrf" value="<?= \App\Core\View::escape($csrfToken) ?>">
                                                    <input type="hidden" name="status" value="suspended">
                                                    <button type="submit" class="btn-press px-3 py-1.5 text-xs font-semibold text-rose-700 hover:bg-rose-50 rounded-xl transition border border-rose-300">
                                                        Suspend
                                                    </button>
                                                </form>
                                            <?php else: ?>
                                                <form action="<?= \App\Core\View::escape($appUrl) ?>/admin/users/<?= (int) $u['id'] ?>/status" method="POST" onsubmit="return confirm('Reactivate user <?= \App\Core\View::escape(addslashes($u['email'])) ?>?');" class="inline">
                                                    <input type="hidden" name="_csrf" value="<?= \App\Core\View::escape($csrfToken) ?>">
                                                    <input type="hidden" name="status" value="active">
                                                    <button type="submit" class="btn-press px-3 py-1.5 text-xs font-semibold text-emerald-700 hover:bg-emerald-50 rounded-xl transition border border-emerald-300">
                                                        Reactivate
                                                    </button>
                                                </form>
                                            <?php endif; ?>
                                        <?php else: ?>
                                            <span class="text-[11px] text-slate-400 italic px-2 py-1 font-mono">You</span>
                                        <?php endif; ?>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>

            <!-- Pagination -->
            <?php if ($totalPages > 1): ?>
                <div class="px-5 py-3.5 bg-slate-50/80 border-t border-slate-200/80 flex items-center justify-between text-xs text-slate-500 font-mono">
                    <div>Page <?= (int) $page ?> of <?= (int) $totalPages ?></div>
                    <div class="flex items-center gap-1.5">
                        <?php if ($page > 1): ?>
                            <a href="?page=<?= $page - 1 ?>&status=<?= urlencode($filters['status'] ?? '') ?>&keyword=<?= urlencode($filters['keyword'] ?? '') ?>"
                               class="btn-press px-3 py-1.5 border border-slate-300 rounded-xl bg-white hover:bg-slate-100 transition">Previous</a>
                        <?php endif; ?>
                        <?php if ($page < $totalPages): ?>
                            <a href="?page=<?= $page + 1 ?>&status=<?= urlencode($filters['status'] ?? '') ?>&keyword=<?= urlencode($filters['keyword'] ?? '') ?>"
                               class="btn-press px-3 py-1.5 border border-slate-300 rounded-xl bg-white hover:bg-slate-100 transition">Next</a>
                        <?php endif; ?>
                    </div>
                </div>
            <?php endif; ?>
        <?php endif; ?>
    </div>
</div>
