<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
    <!-- Header -->
    <div class="mb-6 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h1 class="text-2xl font-black text-slate-900 tracking-tight">User Management</h1>
            <p class="text-xs sm:text-sm text-slate-500 mt-1">Manage tenant accounts, statuses, and observe aggregate usage metrics.</p>
        </div>
        <div>
            <span class="inline-flex items-center px-3 py-1.5 rounded-xl text-xs font-semibold bg-slate-100 text-slate-700 border border-slate-200">
                <?= number_format($total ?? 0) ?> Total Users
            </span>
        </div>
    </div>

    <!-- Navigation Tabs -->
    <div class="border-b border-slate-200 mb-6">
        <nav class="-mb-px flex space-x-6">
            <a href="<?= \App\Core\View::escape($appUrl) ?>/admin" class="border-b-2 border-transparent pb-3 px-1 text-sm font-medium text-slate-500 hover:text-slate-700 hover:border-slate-300 transition">
                Overview &amp; Metrics
            </a>
            <a href="<?= \App\Core\View::escape($appUrl) ?>/admin/users" class="border-b-2 border-purple-600 pb-3 px-1 text-sm font-semibold text-purple-600">
                Users &amp; Accounts
            </a>
            <a href="<?= \App\Core\View::escape($appUrl) ?>/admin/audit-logs" class="border-b-2 border-transparent pb-3 px-1 text-sm font-medium text-slate-500 hover:text-slate-700 hover:border-slate-300 transition">
                Security Audit Logs
            </a>
        </nav>
    </div>

    <!-- Filters -->
    <div class="bg-white p-4 rounded-2xl border border-slate-200 shadow-xs mb-6">
        <form action="<?= \App\Core\View::escape($appUrl) ?>/admin/users" method="GET" class="grid grid-cols-1 sm:grid-cols-3 gap-3">
            <div class="sm:col-span-2">
                <input type="text" name="keyword" placeholder="Search by user name or email..." value="<?= \App\Core\View::escape($filters['keyword'] ?? '') ?>"
                       class="w-full text-xs px-3.5 py-2.5 border border-slate-300 rounded-xl focus:ring-2 focus:ring-purple-500 focus:outline-none">
            </div>
            <div class="flex items-center gap-2">
                <select name="status" class="w-full text-xs px-3.5 py-2.5 border border-slate-300 rounded-xl bg-white focus:ring-2 focus:ring-purple-500">
                    <option value="">All Statuses</option>
                    <option value="active" <?= ($filters['status'] ?? '') === 'active' ? 'selected' : '' ?>>Active</option>
                    <option value="suspended" <?= ($filters['status'] ?? '') === 'suspended' ? 'selected' : '' ?>>Suspended</option>
                </select>
                <button type="submit" class="px-4 py-2.5 bg-purple-600 hover:bg-purple-700 text-white text-xs font-semibold rounded-xl shadow-xs transition">
                    Filter
                </button>
                <a href="<?= \App\Core\View::escape($appUrl) ?>/admin/users" class="px-3 py-2.5 text-xs text-slate-600 hover:bg-slate-100 border border-slate-200 rounded-xl transition">
                    Reset
                </a>
            </div>
        </form>
    </div>

    <!-- Users Table -->
    <div class="bg-white rounded-2xl border border-slate-200 shadow-xs overflow-hidden">
        <?php if (empty($users)): ?>
            <div class="p-12 text-center">
                <p class="text-sm text-slate-500 font-medium">No users matched the criteria.</p>
            </div>
        <?php else: ?>
            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs text-slate-600">
                    <thead class="bg-slate-50 border-b border-slate-200 text-slate-500 font-semibold uppercase tracking-wider">
                        <tr>
                            <th class="px-4 py-3">User</th>
                            <th class="px-4 py-3">Role</th>
                            <th class="px-4 py-3">Status</th>
                            <th class="px-4 py-3">Usage</th>
                            <th class="px-4 py-3">Joined</th>
                            <th class="px-4 py-3">Last Login</th>
                            <th class="px-4 py-3 text-right">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        <?php foreach ($users as $u): ?>
                            <tr class="hover:bg-slate-50 transition">
                                <td class="px-4 py-3 font-medium text-slate-900">
                                    <div class="flex items-center gap-2.5">
                                        <div class="w-8 h-8 rounded-full bg-slate-200 text-slate-700 font-bold flex items-center justify-center uppercase text-xs">
                                            <?= substr($u['name'] ?? 'U', 0, 1) ?>
                                        </div>
                                        <div>
                                            <div class="font-semibold text-slate-900"><?= \App\Core\View::escape($u['name'] ?? '') ?></div>
                                            <div class="text-[11px] text-slate-500 font-mono"><?= \App\Core\View::escape($u['email'] ?? '') ?></div>
                                        </div>
                                    </div>
                                </td>
                                <td class="px-4 py-3">
                                    <?php if (($u['role'] ?? '') === 'super_admin'): ?>
                                        <span class="inline-flex items-center px-2 py-0.5 rounded text-[11px] font-semibold bg-purple-100 text-purple-800">
                                            Super Admin
                                        </span>
                                    <?php else: ?>
                                        <span class="inline-flex items-center px-2 py-0.5 rounded text-[11px] font-medium bg-slate-100 text-slate-700">
                                            User
                                        </span>
                                    <?php endif; ?>
                                </td>
                                <td class="px-4 py-3">
                                    <?php if (($u['status'] ?? '') === 'active'): ?>
                                        <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[11px] font-semibold bg-emerald-50 text-emerald-700 border border-emerald-200">
                                            Active
                                        </span>
                                    <?php elseif (($u['status'] ?? '') === 'suspended'): ?>
                                        <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[11px] font-semibold bg-rose-50 text-rose-700 border border-rose-200">
                                            Suspended
                                        </span>
                                    <?php else: ?>
                                        <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[11px] font-semibold bg-amber-50 text-amber-700 border border-amber-200">
                                            <?= \App\Core\View::escape($u['status'] ?? 'pending') ?>
                                        </span>
                                    <?php endif; ?>
                                </td>
                                <td class="px-4 py-3 text-slate-600">
                                    <div class="text-[11px]">
                                        <span><?= number_format((int)($u['outbound_count'] ?? 0)) ?> reqs</span> &bull; 
                                        <span><?= number_format((int)($u['catcher_count'] ?? 0)) ?> catchers</span>
                                    </div>
                                </td>
                                <td class="px-4 py-3 text-slate-500 text-[11px]">
                                    <?= date('M d, Y', strtotime($u['created_at'])) ?>
                                </td>
                                <td class="px-4 py-3 text-slate-500 text-[11px]">
                                    <?= !empty($u['last_login_at']) ? date('M d, Y H:i', strtotime($u['last_login_at'])) : '<span class="text-slate-400">Never</span>' ?>
                                </td>
                                <td class="px-4 py-3 text-right">
                                    <div class="flex items-center justify-end gap-2">
                                        <a href="<?= \App\Core\View::escape($appUrl) ?>/admin/users/<?= (int)$u['id'] ?>" class="px-2.5 py-1 text-xs font-medium text-slate-600 hover:text-slate-900 hover:bg-slate-100 rounded-lg transition border border-slate-200">
                                            Details
                                        </a>

                                        <?php if ((int)$u['id'] !== (int)($user->id ?? 0)): ?>
                                            <?php if (($u['status'] ?? '') === 'active'): ?>
                                                <form action="<?= \App\Core\View::escape($appUrl) ?>/admin/users/<?= (int)$u['id'] ?>/status" method="POST" onsubmit="return confirm('Suspend user <?= \App\Core\View::escape(addslashes($u['email'])) ?>? They will be locked out from executing requests and accessing the platform.');" class="inline">
                                                    <input type="hidden" name="_csrf" value="<?= \App\Core\View::escape($csrfToken) ?>">
                                                    <input type="hidden" name="status" value="suspended">
                                                    <button type="submit" class="px-2.5 py-1 text-xs font-semibold text-rose-600 hover:bg-rose-50 rounded-lg transition border border-rose-200">
                                                        Suspend
                                                    </button>
                                                </form>
                                            <?php else: ?>
                                                <form action="<?= \App\Core\View::escape($appUrl) ?>/admin/users/<?= (int)$u['id'] ?>/status" method="POST" onsubmit="return confirm('Reactivate user <?= \App\Core\View::escape(addslashes($u['email'])) ?>?');" class="inline">
                                                    <input type="hidden" name="_csrf" value="<?= \App\Core\View::escape($csrfToken) ?>">
                                                    <input type="hidden" name="status" value="active">
                                                    <button type="submit" class="px-2.5 py-1 text-xs font-semibold text-emerald-600 hover:bg-emerald-50 rounded-lg transition border border-emerald-200">
                                                        Reactivate
                                                    </button>
                                                </form>
                                            <?php endif; ?>
                                        <?php else: ?>
                                            <span class="text-[11px] text-slate-400 italic px-2 py-1">Current User</span>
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
                <div class="px-4 py-3 bg-slate-50 border-t border-slate-200 flex items-center justify-between text-xs text-slate-500">
                    <div>Page <?= (int)$page ?> of <?= (int)$totalPages ?></div>
                    <div class="flex items-center gap-1">
                        <?php if ($page > 1): ?>
                            <a href="?page=<?= $page - 1 ?>&status=<?= urlencode($filters['status'] ?? '') ?>&keyword=<?= urlencode($filters['keyword'] ?? '') ?>"
                               class="px-2.5 py-1.5 border border-slate-300 rounded-md bg-white hover:bg-slate-100 transition">Previous</a>
                        <?php endif; ?>
                        <?php if ($page < $totalPages): ?>
                            <a href="?page=<?= $page + 1 ?>&status=<?= urlencode($filters['status'] ?? '') ?>&keyword=<?= urlencode($filters['keyword'] ?? '') ?>"
                               class="px-2.5 py-1.5 border border-slate-300 rounded-md bg-white hover:bg-slate-100 transition">Next</a>
                        <?php endif; ?>
                    </div>
                </div>
            <?php endif; ?>
        <?php endif; ?>
    </div>
</div>
