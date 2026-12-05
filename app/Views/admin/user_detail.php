<?php
    $methodColors = [
        'GET'     => 'bg-emerald-50 text-emerald-700 border-emerald-200',
        'POST'    => 'bg-blue-50 text-blue-700 border-blue-200',
        'PUT'     => 'bg-amber-50 text-amber-700 border-amber-200',
        'PATCH'   => 'bg-purple-50 text-purple-700 border-purple-200',
        'DELETE'  => 'bg-rose-50 text-rose-700 border-rose-200',
    ];
    $outboundMethods = $requestTypes['outbound'] ?? [];
    $inboundMethods = $requestTypes['inbound'] ?? [];
    $statusCounts = $statusBreakdown ?? ['2xx' => 0, '4xx' => 0, '5xx' => 0, 'errors' => 0];
?>
<div class="max-w-6xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
    <!-- Breadcrumbs -->
    <nav class="flex items-center gap-2 text-xs font-mono text-slate-500 mb-6">
        <a href="<?= \App\Core\View::escape($appUrl) ?>/admin" class="hover:text-slate-900 transition">Admin</a>
        <span>&rsaquo;</span>
        <a href="<?= \App\Core\View::escape($appUrl) ?>/admin/users" class="hover:text-slate-900 transition">Users</a>
        <span>&rsaquo;</span>
        <span class="text-slate-900 font-semibold">User #<?= (int) ($targetUser['id'] ?? 0) ?></span>
    </nav>

    <?php if (!empty($successMsg)): ?>
        <div class="mb-6 p-4 bg-emerald-50 border border-emerald-200 text-emerald-800 text-xs sm:text-sm rounded-xl flex items-center gap-2.5">
            <svg class="w-4 h-4 text-emerald-600 shrink-0" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"></path></svg>
            <span><?= \App\Core\View::escape($successMsg) ?></span>
        </div>
    <?php endif; ?>

    <?php if (!empty($errorMsg) || !empty($errors['password'])): ?>
        <div class="mb-6 p-4 bg-rose-50 border border-rose-200 text-rose-800 text-xs sm:text-sm rounded-xl flex items-center gap-2.5">
            <svg class="w-4 h-4 text-rose-600 shrink-0" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zM8.707 7.293a1 1 0 00-1.414 1.414L8.586 10l-1.293 1.293a1 1 0 101.414 1.414L10 11.414l1.293 1.293a1 1 0 001.414-1.414L11.414 10l1.293-1.293a1 1 0 00-1.414-1.414L10 8.586 8.707 7.293z" clip-rule="evenodd"></path></svg>
            <span><?= \App\Core\View::escape($errorMsg ?: ($errors['password'][0] ?? '')) ?></span>
        </div>
    <?php endif; ?>

    <!-- Top Profile Banner -->
    <div class="card-lift bg-white rounded-2xl border border-slate-200/90 shadow-xs p-6 sm:p-8 mb-6">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
            <div class="flex items-center gap-4">
                <div class="w-14 h-14 rounded-2xl bg-purple-100 text-purple-700 font-black text-xl flex items-center justify-center uppercase font-mono shadow-xs border border-purple-200/50">
                    <?= substr($targetUser['name'] ?? 'U', 0, 1) ?>
                </div>
                <div>
                    <div class="flex items-center gap-2.5">
                        <h1 class="text-xl sm:text-2xl font-bold text-slate-900"><?= \App\Core\View::escape($targetUser['name'] ?? '') ?></h1>
                        <?php if (($targetUser['role'] ?? '') === 'super_admin'): ?>
                            <span class="px-2.5 py-0.5 rounded text-[11px] font-mono font-bold bg-purple-50 text-purple-700 border border-purple-200">Super Admin</span>
                        <?php else: ?>
                            <span class="px-2.5 py-0.5 rounded text-[11px] font-mono font-medium bg-slate-100 text-slate-700 border border-slate-200">Standard User</span>
                        <?php endif; ?>
                    </div>
                    <div class="text-xs text-slate-500 font-mono mt-1"><?= \App\Core\View::escape($targetUser['email'] ?? '') ?></div>
                </div>
            </div>

            <!-- Status & Actions -->
            <div class="flex items-center gap-3">
                <?php if (($targetUser['status'] ?? '') === 'active'): ?>
                    <span class="px-3 py-1 rounded-full text-xs font-mono font-semibold bg-emerald-50 text-emerald-700 border border-emerald-200">
                        Active Account
                    </span>
                    <?php if ((int) ($targetUser['id'] ?? 0) !== (int) ($user->id ?? 0)): ?>
                        <form action="<?= \App\Core\View::escape($appUrl) ?>/admin/users/<?= (int) $targetUser['id'] ?>/status" method="POST" onsubmit="return confirm('Suspend this user account?');" class="inline">
                            <input type="hidden" name="_csrf" value="<?= \App\Core\View::escape($csrfToken) ?>">
                            <input type="hidden" name="status" value="suspended">
                            <button type="submit" class="btn-press px-3.5 py-1.5 text-xs font-semibold text-rose-700 hover:bg-rose-50 rounded-xl transition border border-rose-300">
                                Suspend Account
                            </button>
                        </form>
                    <?php endif; ?>
                <?php else: ?>
                    <span class="px-3 py-1 rounded-full text-xs font-mono font-semibold bg-rose-50 text-rose-700 border border-rose-200">
                        Suspended
                    </span>
                    <?php if ((int) ($targetUser['id'] ?? 0) !== (int) ($user->id ?? 0)): ?>
                        <form action="<?= \App\Core\View::escape($appUrl) ?>/admin/users/<?= (int) $targetUser['id'] ?>/status" method="POST" onsubmit="return confirm('Reactivate this user account?');" class="inline">
                            <input type="hidden" name="_csrf" value="<?= \App\Core\View::escape($csrfToken) ?>">
                            <input type="hidden" name="status" value="active">
                            <button type="submit" class="btn-press px-3.5 py-1.5 text-xs font-semibold text-emerald-700 hover:bg-emerald-50 rounded-xl transition border border-emerald-300">
                                Reactivate Account
                            </button>
                        </form>
                    <?php endif; ?>
                <?php endif; ?>
            </div>
        </div>

        <div class="grid grid-cols-2 sm:grid-cols-4 gap-4 mt-6 pt-6 border-t border-slate-100 text-xs font-mono">
            <div>
                <span class="text-slate-400 font-medium block text-[11px]">User ID</span>
                <span class="font-bold text-slate-800 mt-0.5 block">#<?= (int) ($targetUser['id'] ?? 0) ?></span>
            </div>
            <div>
                <span class="text-slate-400 font-medium block text-[11px]">Joined Date</span>
                <span class="font-semibold text-slate-800 mt-0.5 block"><?= date('M d, Y', strtotime($targetUser['created_at'])) ?></span>
            </div>
            <div>
                <span class="text-slate-400 font-medium block text-[11px]">Last Login</span>
                <span class="font-semibold text-slate-800 mt-0.5 block">
                    <?= !empty($targetUser['last_login_at']) ? date('M d, Y H:i', strtotime($targetUser['last_login_at'])) : '<span class="text-slate-400 font-sans">Never</span>' ?>
                </span>
            </div>
            <div>
                <span class="text-slate-400 font-medium block text-[11px]">Email Verification</span>
                <span class="font-semibold mt-0.5 block <?= !empty($targetUser['email_verified_at']) ? 'text-emerald-700' : 'text-amber-700' ?>">
                    <?= !empty($targetUser['email_verified_at']) ? 'Verified' : 'Unverified' ?>
                </span>
            </div>
        </div>
    </div>

    <!-- Aggregate Activity Cards -->
    <h2 class="text-xs font-mono font-bold text-slate-700 uppercase tracking-wider mb-4">Request Volume &amp; Resource Counts</h2>
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-5 mb-6">
        <div class="card-lift bg-white p-5 rounded-2xl border border-slate-200/90 shadow-xs">
            <span class="text-[11px] font-mono font-bold text-slate-400 uppercase tracking-wider">Outbound Requests Sent</span>
            <div class="text-3xl font-extrabold text-slate-900 font-mono mt-2"><?= number_format($aggregateUsage['outbound_requests'] ?? 0) ?></div>
            <p class="text-[11px] text-slate-500 mt-1">Total HTTP requests dispatched.</p>
        </div>

        <div class="card-lift bg-white p-5 rounded-2xl border border-slate-200/90 shadow-xs">
            <span class="text-[11px] font-mono font-bold text-slate-400 uppercase tracking-wider">Inbound Events Captured</span>
            <div class="text-3xl font-extrabold text-slate-900 font-mono mt-2"><?= number_format($aggregateUsage['inbound_events'] ?? 0) ?></div>
            <p class="text-[11px] text-slate-500 mt-1">Webhooks received on catchers.</p>
        </div>

        <div class="card-lift bg-white p-5 rounded-2xl border border-slate-200/90 shadow-xs">
            <span class="text-[11px] font-mono font-bold text-slate-400 uppercase tracking-wider">Inbound Catchers</span>
            <div class="text-3xl font-extrabold text-slate-900 font-mono mt-2"><?= number_format($aggregateUsage['catchers'] ?? 0) ?></div>
            <p class="text-[11px] text-slate-500 mt-1">Configured listener endpoints.</p>
        </div>

        <div class="card-lift bg-white p-5 rounded-2xl border border-slate-200/90 shadow-xs">
            <span class="text-[11px] font-mono font-bold text-slate-400 uppercase tracking-wider">Saved Collections</span>
            <div class="text-3xl font-extrabold text-slate-900 font-mono mt-2"><?= number_format($aggregateUsage['collections'] ?? 0) ?></div>
            <p class="text-[11px] text-slate-500 mt-1">Organized request templates.</p>
        </div>
    </div>

    <!-- Request Types Breakdown + Admin Password Control -->
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6 mb-6">
        <!-- Request Types Card -->
        <div class="bg-white p-6 rounded-2xl border border-slate-200/90 shadow-xs space-y-5">
            <div>
                <h3 class="text-sm font-bold text-slate-900 uppercase tracking-wider">Which Type of Requests Sent</h3>
                <p class="text-xs text-slate-500 mt-0.5">Aggregated HTTP method counts &amp; response health (no payload bodies accessed).</p>
            </div>

            <div>
                <div class="text-[11px] font-mono font-bold text-slate-500 uppercase mb-2">Outbound Request Methods</div>
                <?php if (empty($outboundMethods)): ?>
                    <p class="text-xs text-slate-400 font-mono">No outbound requests sent by this user yet.</p>
                <?php else: ?>
                    <div class="flex flex-wrap gap-2">
                        <?php foreach ($outboundMethods as $m => $cnt): ?>
                            <span class="px-2.5 py-1 rounded-lg font-mono text-xs font-bold border <?= $methodColors[$m] ?? 'bg-slate-100 text-slate-700 border-slate-200' ?>">
                                <?= \App\Core\View::escape($m) ?>: <?= number_format((int) $cnt) ?>
                            </span>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>

            <div class="pt-4 border-t border-slate-100">
                <div class="text-[11px] font-mono font-bold text-slate-500 uppercase mb-2">Inbound Captured Methods</div>
                <?php if (empty($inboundMethods)): ?>
                    <p class="text-xs text-slate-400 font-mono">No inbound catcher events recorded yet.</p>
                <?php else: ?>
                    <div class="flex flex-wrap gap-2">
                        <?php foreach ($inboundMethods as $m => $cnt): ?>
                            <span class="px-2.5 py-1 rounded-lg font-mono text-xs font-bold border <?= $methodColors[$m] ?? 'bg-slate-100 text-slate-700 border-slate-200' ?>">
                                <?= \App\Core\View::escape($m) ?>: <?= number_format((int) $cnt) ?>
                            </span>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>

            <div class="pt-4 border-t border-slate-100 grid grid-cols-4 gap-2 text-center font-mono text-xs">
                <div class="p-2.5 rounded-xl bg-emerald-50/70 border border-emerald-200">
                    <div class="font-bold text-emerald-700"><?= number_format((int) $statusCounts['2xx']) ?></div>
                    <div class="text-[10px] text-emerald-600">2xx OK</div>
                </div>
                <div class="p-2.5 rounded-xl bg-amber-50/70 border border-amber-200">
                    <div class="font-bold text-amber-700"><?= number_format((int) $statusCounts['4xx']) ?></div>
                    <div class="text-[10px] text-amber-600">4xx</div>
                </div>
                <div class="p-2.5 rounded-xl bg-rose-50/70 border border-rose-200">
                    <div class="font-bold text-rose-700"><?= number_format((int) $statusCounts['5xx']) ?></div>
                    <div class="text-[10px] text-rose-600">5xx</div>
                </div>
                <div class="p-2.5 rounded-xl bg-slate-100 border border-slate-200">
                    <div class="font-bold text-slate-700"><?= number_format((int) $statusCounts['errors']) ?></div>
                    <div class="text-[10px] text-slate-500">Errors</div>
                </div>
            </div>
        </div>

        <!-- Super Admin Change User Password Card -->
        <div class="card-lift bg-white p-6 rounded-2xl border border-slate-200/90 shadow-xs">
            <div class="flex items-center justify-between mb-1">
                <h3 class="text-sm font-bold text-slate-900 uppercase tracking-wider">Change User Password</h3>
                <span class="px-2 py-0.5 rounded text-[10px] font-mono font-bold bg-purple-50 text-purple-700 border border-purple-200">ADMIN OVERRIDE</span>
            </div>
            <p class="text-xs text-slate-500 mb-5">Set a new password directly for this user account. This action is recorded in Security Audit Logs.</p>

            <form action="<?= \App\Core\View::escape($appUrl) ?>/admin/users/<?= (int) ($targetUser['id'] ?? 0) ?>/password" method="POST"
                  onsubmit="return confirm('Change password for <?= \App\Core\View::escape(addslashes($targetUser['email'] ?? '')) ?>?');"
                  class="space-y-4">
                <input type="hidden" name="_csrf" value="<?= \App\Core\View::escape($csrfToken) ?>">

                <div>
                    <label for="admin_new_password" class="block text-[11px] font-mono font-bold text-slate-700 uppercase tracking-wider mb-1.5">New Password (min 8 chars)</label>
                    <div class="relative">
                        <input type="password" id="admin_new_password" name="password" required minlength="8" maxlength="100"
                               placeholder="Enter new strong password"
                               class="w-full pl-3.5 pr-10 py-2.5 border border-slate-300 rounded-xl text-xs sm:text-sm focus:ring-2 focus:ring-purple-500 focus:outline-none transition">
                        <?= \App\Core\View::passwordToggleButton('Show new password') ?>
                    </div>
                </div>

                <div>
                    <label for="admin_confirm_password" class="block text-[11px] font-mono font-bold text-slate-700 uppercase tracking-wider mb-1.5">Confirm New Password</label>
                    <div class="relative">
                        <input type="password" id="admin_confirm_password" name="password_confirmation" required minlength="8" maxlength="100"
                               placeholder="Repeat new password"
                               class="w-full pl-3.5 pr-10 py-2.5 border border-slate-300 rounded-xl text-xs sm:text-sm focus:ring-2 focus:ring-purple-500 focus:outline-none transition">
                        <?= \App\Core\View::passwordToggleButton('Show confirm password') ?>
                    </div>
                </div>

                <div class="pt-1">
                    <button type="submit" class="btn-press w-full py-2.5 px-4 bg-purple-600 hover:bg-purple-700 text-white text-xs sm:text-sm font-semibold rounded-xl shadow-xs transition">
                        Update User Password
                    </button>
                </div>
            </form>
        </div>
    </div>

    <?php if (($targetUser['role'] ?? '') !== 'super_admin'): ?>
    <!-- Subscription Plan Assignment Card -->
    <div class="card-lift bg-white p-6 rounded-2xl border border-slate-200/90 shadow-xs mb-6">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 mb-4">
            <div>
                <div class="flex items-center gap-2">
                    <h3 class="text-sm font-bold text-slate-900 uppercase tracking-wider">Subscription Plan Assignment</h3>
                    <span class="px-2 py-0.5 rounded text-[10px] font-mono font-bold <?= ($platformMode ?? 'free') === 'paid' ? 'bg-indigo-50 text-indigo-700 border border-indigo-200' : 'bg-emerald-50 text-emerald-700 border border-emerald-200' ?>">
                        <?= ($platformMode ?? 'free') === 'paid' ? 'PAID PLANS ACTIVE' : 'FREE MODE (QUOTAS PAUSED)' ?>
                    </span>
                </div>
                <p class="text-xs text-slate-500 mt-0.5">Assign a specific plan tier to this user. Limits are automatically enforced when Paid with Plans mode is enabled.</p>
            </div>
        </div>

        <form action="<?= \App\Core\View::escape($appUrl) ?>/admin/users/<?= (int) ($targetUser['id'] ?? 0) ?>/plan" method="POST" class="flex flex-col sm:flex-row items-stretch sm:items-center gap-3 max-w-xl">
            <input type="hidden" name="_csrf" value="<?= \App\Core\View::escape($csrfToken) ?>">
            <select name="plan_id" class="flex-1 px-3.5 py-2.5 border border-slate-300 rounded-xl text-xs sm:text-sm font-mono bg-white focus:ring-2 focus:ring-indigo-500 focus:outline-none">
                <option value="">Default Starter Plan (Auto)</option>
                <?php foreach ($allPlans ?? [] as $p): ?>
                    <option value="<?= (int) $p['id'] ?>" <?= ((int) ($targetUser['plan_id'] ?? 0) === (int) $p['id']) ? 'selected' : '' ?>>
                        <?= \App\Core\View::escape($p['name']) ?> ($<?= number_format((float) $p['price_monthly'], 2) ?>/mo &bull; <?= (int) $p['monthly_outbound_limit'] < 0 ? 'Unlimited' : number_format((int) $p['monthly_outbound_limit']) . ' reqs/mo' ?>)
                    </option>
                <?php endforeach; ?>
            </select>
            <button type="submit" class="btn-press px-5 py-2.5 bg-indigo-600 hover:bg-indigo-700 text-white text-xs sm:text-sm font-semibold rounded-xl shadow-xs transition shrink-0">
                Assign Plan
            </button>
        </form>
    </div>
    <?php endif; ?>

    <!-- Strict Payload Privacy Guarantee -->
    <div class="bg-purple-50/60 border border-purple-200/80 rounded-2xl p-6 sm:p-7 shadow-xs">
        <div class="flex items-start gap-3.5">
            <div class="p-2 bg-purple-600 text-white rounded-xl shrink-0 shadow-xs">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"></path>
                </svg>
            </div>
            <div>
                <h3 class="text-sm font-bold text-purple-950">Zero-Payload Architectural Protection</h3>
                <p class="text-xs text-purple-900/90 mt-1.5 leading-relaxed">
                    WebhookLab guarantees user data sovereignty. Super Admins can see aggregate request counts and HTTP method types, and manage user status or passwords, while never exposing private request bodies, headers, auth tokens, or catcher secrets.
                </p>
            </div>
        </div>
    </div>
</div>
