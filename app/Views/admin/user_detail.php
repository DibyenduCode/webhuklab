<div class="max-w-5xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
    <!-- Breadcrumbs -->
    <nav class="flex items-center gap-2 text-xs font-mono text-slate-500 mb-6">
        <a href="<?= \App\Core\View::escape($appUrl) ?>/admin" class="hover:text-slate-900 transition">Admin</a>
        <span>&rsaquo;</span>
        <a href="<?= \App\Core\View::escape($appUrl) ?>/admin/users" class="hover:text-slate-900 transition">Users</a>
        <span>&rsaquo;</span>
        <span class="text-slate-900 font-semibold">User #<?= (int)($targetUser['id'] ?? 0) ?></span>
    </nav>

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
                    <?php if ((int)($targetUser['id'] ?? 0) !== (int)($user->id ?? 0)): ?>
                        <form action="<?= \App\Core\View::escape($appUrl) ?>/admin/users/<?= (int)$targetUser['id'] ?>/status" method="POST" onsubmit="return confirm('Suspend this user account?');" class="inline">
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
                    <?php if ((int)($targetUser['id'] ?? 0) !== (int)($user->id ?? 0)): ?>
                        <form action="<?= \App\Core\View::escape($appUrl) ?>/admin/users/<?= (int)$targetUser['id'] ?>/status" method="POST" onsubmit="return confirm('Reactivate this user account?');" class="inline">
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
                <span class="font-bold text-slate-800 mt-0.5 block">#<?= (int)($targetUser['id'] ?? 0) ?></span>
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
                <span class="text-slate-400 font-medium block text-[11px]">Updated At</span>
                <span class="font-semibold text-slate-800 mt-0.5 block"><?= date('M d, Y', strtotime($targetUser['updated_at'])) ?></span>
            </div>
        </div>
    </div>

    <!-- Aggregate Activity Cards -->
    <h2 class="text-xs font-mono font-bold text-slate-700 uppercase tracking-wider mb-4">Aggregate Tenant Usage</h2>
    <div class="grid grid-cols-1 sm:grid-cols-3 gap-5 mb-6">
        <div class="card-lift bg-white p-5 rounded-2xl border border-slate-200/90 shadow-xs">
            <span class="text-[11px] font-mono font-bold text-slate-400 uppercase tracking-wider">Outbound Requests</span>
            <div class="text-3xl font-extrabold text-slate-900 font-mono mt-2"><?= number_format($aggregateUsage['outbound_requests'] ?? 0) ?></div>
            <p class="text-[11px] text-slate-500 mt-1">Total HTTP outbound tests executed.</p>
        </div>

        <div class="card-lift bg-white p-5 rounded-2xl border border-slate-200/90 shadow-xs">
            <span class="text-[11px] font-mono font-bold text-slate-400 uppercase tracking-wider">Inbound Catchers</span>
            <div class="text-3xl font-extrabold text-slate-900 font-mono mt-2"><?= number_format($aggregateUsage['catchers'] ?? 0) ?></div>
            <p class="text-[11px] text-slate-500 mt-1">Configured webhook endpoints.</p>
        </div>

        <div class="card-lift bg-white p-5 rounded-2xl border border-slate-200/90 shadow-xs">
            <span class="text-[11px] font-mono font-bold text-slate-400 uppercase tracking-wider">Saved Collections</span>
            <div class="text-3xl font-extrabold text-slate-900 font-mono mt-2"><?= number_format($aggregateUsage['collections'] ?? 0) ?></div>
            <p class="text-[11px] text-slate-500 mt-1">Organized request templates.</p>
        </div>
    </div>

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
                    WebhookLab guarantees user data sovereignty. Super Admins cannot view request payloads, inbound event bodies, headers, auth tokens, or catcher secrets. Only aggregate volume counters are provided for platform capacity planning and operational governance.
                </p>
            </div>
        </div>
    </div>
</div>
