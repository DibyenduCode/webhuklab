<?php
    $isPaidMode = ($platformMode ?? 'free') === 'paid';
    $plans = $plans ?? [];
?>
<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
    <!-- Header -->
    <div class="mb-6 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 border-b border-slate-200/80 pb-6">
        <div>
            <div class="flex items-center gap-2 mb-1.5">
                <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-[10px] font-mono font-bold uppercase tracking-wider bg-purple-50 text-purple-700 border border-purple-200">
                    <span class="w-1.5 h-1.5 rounded-full bg-purple-600"></span>
                    Platform Monetization
                </span>
                <span class="text-xs text-slate-400 font-mono">&bull; Internal Free vs Paid Plans Switch</span>
            </div>
            <h1 class="text-2xl sm:text-3xl font-extrabold text-slate-900 tracking-tight">Platform Mode &amp; Plans</h1>
            <p class="text-xs sm:text-sm text-slate-500 mt-1">Choose whether WebhookLab operates 100% Free for everyone or enforces Paid subscription plans with request quotas.</p>
        </div>
        <div>
            <?php if ($isPaidMode): ?>
                <span class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl text-xs font-mono font-bold bg-indigo-50 text-indigo-800 border border-indigo-200">
                    <span class="w-2 h-2 rounded-full bg-indigo-500 animate-pulse"></span>
                    Paid with Plans Active
                </span>
            <?php else: ?>
                <span class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl text-xs font-mono font-bold bg-emerald-50 text-emerald-800 border border-emerald-200">
                    <span class="w-2 h-2 rounded-full bg-emerald-500 animate-pulse"></span>
                    Fully Free Active
                </span>
            <?php endif; ?>
        </div>
    </div>

    <?php if (!empty($successMsg)): ?>
        <div class="mb-6 p-4 bg-emerald-50 border border-emerald-200 text-emerald-800 text-xs sm:text-sm rounded-xl flex items-center gap-2.5">
            <svg class="w-4 h-4 text-emerald-600 shrink-0" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"></path></svg>
            <span><?= \App\Core\View::escape($successMsg) ?></span>
        </div>
    <?php endif; ?>

    <?php if (!empty($errorMsg)): ?>
        <div class="mb-6 p-4 bg-rose-50 border border-rose-200 text-rose-800 text-xs sm:text-sm rounded-xl flex items-center gap-2.5">
            <svg class="w-4 h-4 text-rose-600 shrink-0" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zM8.707 7.293a1 1 0 00-1.414 1.414L8.586 10l-1.293 1.293a1 1 0 101.414 1.414L10 11.414l1.293 1.293a1 1 0 001.414-1.414L11.414 10l1.293-1.293a1 1 0 00-1.414-1.414L10 8.586 8.707 7.293z" clip-rule="evenodd"></path></svg>
            <span><?= \App\Core\View::escape($errorMsg) ?></span>
        </div>
    <?php endif; ?>

    <!-- Part 1 & Part 2: Platform Mode Selector -->
    <div class="grid grid-cols-1 md:grid-cols-2 gap-6 mb-10">
        <!-- Option 1: Fully Free -->
        <div class="card-lift bg-white p-6 rounded-2xl border-2 transition <?= !$isPaidMode ? 'border-emerald-500 ring-2 ring-emerald-500/15 shadow-sm' : 'border-slate-200 opacity-85 hover:opacity-100' ?>">
            <div class="flex items-center justify-between mb-3">
                <span class="px-2.5 py-0.5 rounded-full text-[10px] font-mono font-bold uppercase tracking-wider bg-emerald-50 text-emerald-700 border border-emerald-200">
                    Mode 01 &bull; Open Access
                </span>
                <?php if (!$isPaidMode): ?>
                    <span class="px-2.5 py-0.5 rounded-full text-[10px] font-mono font-bold bg-emerald-600 text-white">ACTIVE MODE</span>
                <?php endif; ?>
            </div>
            <h2 class="text-lg font-extrabold text-slate-900 mb-1.5">Platform is Fully Free</h2>
            <p class="text-xs text-slate-600 leading-relaxed mb-5">
                No subscription limits or quotas are enforced. Every user gets unlimited outbound HTTP requests, unlimited catchers, and unlimited saved collections. Landing page displays <strong>100% Free Forever</strong>.
            </p>
            <form action="<?= \App\Core\View::escape($appUrl) ?>/admin/plans/mode" method="POST">
                <input type="hidden" name="_csrf" value="<?= \App\Core\View::escape($csrfToken) ?>">
                <input type="hidden" name="mode" value="free">
                <button type="submit" <?= !$isPaidMode ? 'disabled' : '' ?>
                        class="btn-press w-full py-2.5 px-4 rounded-xl text-xs font-semibold transition <?= !$isPaidMode ? 'bg-emerald-50 text-emerald-800 border border-emerald-200 cursor-default' : 'bg-emerald-600 hover:bg-emerald-700 text-white shadow-xs' ?>">
                    <?= !$isPaidMode ? 'Currently Running as Fully Free' : 'Switch Platform to Fully Free' ?>
                </button>
            </form>
        </div>

        <!-- Option 2: Paid with Plans -->
        <div class="card-lift bg-white p-6 rounded-2xl border-2 transition <?= $isPaidMode ? 'border-indigo-500 ring-2 ring-indigo-500/15 shadow-sm' : 'border-slate-200 opacity-85 hover:opacity-100' ?>">
            <div class="flex items-center justify-between mb-3">
                <span class="px-2.5 py-0.5 rounded-full text-[10px] font-mono font-bold uppercase tracking-wider bg-indigo-50 text-indigo-700 border border-indigo-200">
                    Mode 02 &bull; SaaS Tiers
                </span>
                <?php if ($isPaidMode): ?>
                    <span class="px-2.5 py-0.5 rounded-full text-[10px] font-mono font-bold bg-indigo-600 text-white">ACTIVE MODE</span>
                <?php endif; ?>
            </div>
            <h2 class="text-lg font-extrabold text-slate-900 mb-1.5">Paid with Plans</h2>
            <p class="text-xs text-slate-600 leading-relaxed mb-5">
                Enforces plan-based monthly outbound request quotas, catcher endpoint limits, and saved request caps. Displays pricing tiers on the landing page and active plan usage bars on user dashboards.
            </p>
            <form action="<?= \App\Core\View::escape($appUrl) ?>/admin/plans/mode" method="POST">
                <input type="hidden" name="_csrf" value="<?= \App\Core\View::escape($csrfToken) ?>">
                <input type="hidden" name="mode" value="paid">
                <button type="submit" <?= $isPaidMode ? 'disabled' : '' ?>
                        class="btn-press w-full py-2.5 px-4 rounded-xl text-xs font-semibold transition <?= $isPaidMode ? 'bg-indigo-50 text-indigo-800 border border-indigo-200 cursor-default' : 'bg-indigo-600 hover:bg-indigo-700 text-white shadow-xs' ?>">
                    <?= $isPaidMode ? 'Currently Running Paid with Plans' : 'Enable Paid with Plans Mode' ?>
                </button>
            </form>
        </div>
    </div>

    <!-- Configured Plans Section -->
    <div class="mb-10">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 mb-4">
            <div>
                <h2 class="text-base font-bold text-slate-900">Configured Subscription Plans</h2>
                <p class="text-xs text-slate-500">Use <span class="font-mono bg-slate-100 px-1 rounded">-1</span> in any quota field for Unlimited.</p>
            </div>
            <span class="text-xs font-mono text-slate-500 bg-white px-3 py-1 rounded-xl border border-slate-200"><?= count($plans) ?> Plans Configured</span>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
            <?php foreach ($plans as $plan): ?>
                <div class="card-lift bg-white p-6 rounded-2xl border border-slate-200/90 shadow-xs flex flex-col justify-between">
                    <form action="<?= \App\Core\View::escape($appUrl) ?>/admin/plans/<?= (int) $plan['id'] ?>/update" method="POST" class="space-y-4">
                        <input type="hidden" name="_csrf" value="<?= \App\Core\View::escape($csrfToken) ?>">

                        <div class="flex items-start justify-between gap-2">
                            <div>
                                <div class="flex items-center gap-2">
                                    <span class="text-xs font-mono font-bold text-slate-400 uppercase"><?= \App\Core\View::escape($plan['slug']) ?></span>
                                    <?php if (!empty($plan['is_default'])): ?>
                                        <span class="px-1.5 py-0.5 rounded text-[10px] font-mono font-bold bg-blue-50 text-blue-700 border border-blue-200">DEFAULT</span>
                                    <?php endif; ?>
                                </div>
                                <div class="text-[11px] font-mono text-slate-500 mt-0.5"><?= (int) ($plan['subscriber_count'] ?? 0) ?> assigned users</div>
                            </div>
                            <span class="font-mono text-sm font-black text-slate-900">$<?= number_format((float) $plan['price_monthly'], 2) ?>/mo</span>
                        </div>

                        <div>
                            <label class="block text-[10px] font-mono font-bold text-slate-600 uppercase mb-1">Plan Name</label>
                            <input type="text" name="name" required value="<?= \App\Core\View::escape($plan['name']) ?>"
                                   class="w-full px-3 py-2 border border-slate-300 rounded-xl text-xs font-semibold focus:ring-2 focus:ring-purple-500 focus:outline-none">
                        </div>

                        <div>
                            <label class="block text-[10px] font-mono font-bold text-slate-600 uppercase mb-1">Description</label>
                            <input type="text" name="description" value="<?= \App\Core\View::escape($plan['description'] ?? '') ?>"
                                   class="w-full px-3 py-2 border border-slate-300 rounded-xl text-xs focus:ring-2 focus:ring-purple-500 focus:outline-none">
                        </div>

                        <div class="grid grid-cols-2 gap-3">
                            <div>
                                <label class="block text-[10px] font-mono font-bold text-slate-600 uppercase mb-1">Price ($/mo)</label>
                                <input type="number" step="0.01" min="0" name="price_monthly" value="<?= number_format((float) $plan['price_monthly'], 2, '.', '') ?>"
                                       class="w-full px-3 py-2 border border-slate-300 rounded-xl font-mono text-xs focus:ring-2 focus:ring-purple-500 focus:outline-none">
                            </div>
                            <div>
                                <label class="block text-[10px] font-mono font-bold text-slate-600 uppercase mb-1">Outbound / mo</label>
                                <input type="number" min="-1" name="monthly_outbound_limit" value="<?= (int) $plan['monthly_outbound_limit'] ?>"
                                       class="w-full px-3 py-2 border border-slate-300 rounded-xl font-mono text-xs focus:ring-2 focus:ring-purple-500 focus:outline-none">
                            </div>
                            <div>
                                <label class="block text-[10px] font-mono font-bold text-slate-600 uppercase mb-1">Max Catchers</label>
                                <input type="number" min="-1" name="max_catchers" value="<?= (int) $plan['max_catchers'] ?>"
                                       class="w-full px-3 py-2 border border-slate-300 rounded-xl font-mono text-xs focus:ring-2 focus:ring-purple-500 focus:outline-none">
                            </div>
                            <div>
                                <label class="block text-[10px] font-mono font-bold text-slate-600 uppercase mb-1">Max Saved</label>
                                <input type="number" min="-1" name="max_saved_requests" value="<?= (int) $plan['max_saved_requests'] ?>"
                                       class="w-full px-3 py-2 border border-slate-300 rounded-xl font-mono text-xs focus:ring-2 focus:ring-purple-500 focus:outline-none">
                            </div>
                        </div>

                        <div class="flex items-center gap-4 text-xs pt-1">
                            <label class="inline-flex items-center gap-1.5 cursor-pointer">
                                <input type="checkbox" name="is_default" value="1" <?= !empty($plan['is_default']) ? 'checked' : '' ?> class="rounded border-slate-300 text-purple-600">
                                <span>Default Plan</span>
                            </label>
                            <label class="inline-flex items-center gap-1.5 cursor-pointer">
                                <input type="checkbox" name="is_active" value="1" <?= !empty($plan['is_active']) ? 'checked' : '' ?> class="rounded border-slate-300 text-purple-600">
                                <span>Active</span>
                            </label>
                        </div>

                        <div class="pt-2 flex items-center gap-2">
                            <button type="submit" class="btn-press flex-1 py-2 px-3 bg-slate-900 hover:bg-black text-white text-xs font-semibold rounded-xl transition">
                                Save Plan
                            </button>
                        </div>
                    </form>

                    <?php if (empty($plan['is_default'])): ?>
                        <form action="<?= \App\Core\View::escape($appUrl) ?>/admin/plans/<?= (int) $plan['id'] ?>/delete" method="POST"
                              onsubmit="return confirm('Delete plan <?= \App\Core\View::escape(addslashes($plan['name'])) ?>?');" class="mt-2">
                            <input type="hidden" name="_csrf" value="<?= \App\Core\View::escape($csrfToken) ?>">
                            <button type="submit" class="w-full py-1.5 text-rose-600 hover:bg-rose-50 rounded-xl text-[11px] font-semibold transition">
                                Delete Plan
                            </button>
                        </form>
                    <?php endif; ?>
                </div>
            <?php endforeach; ?>
        </div>
    </div>

    <!-- Create New Plan Card -->
    <div class="bg-white p-6 sm:p-8 rounded-2xl border border-slate-200/90 shadow-xs">
        <div class="mb-4">
            <h2 class="text-base font-bold text-slate-900">Create New Subscription Plan</h2>
            <p class="text-xs text-slate-500">Add a custom tier for Paid with Plans mode. Enter <span class="font-mono bg-slate-100 px-1 rounded">-1</span> for unlimited quotas.</p>
        </div>

        <form action="<?= \App\Core\View::escape($appUrl) ?>/admin/plans/create" method="POST" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
            <input type="hidden" name="_csrf" value="<?= \App\Core\View::escape($csrfToken) ?>">

            <div>
                <label class="block text-[10px] font-mono font-bold text-slate-600 uppercase mb-1">Plan Name</label>
                <input type="text" name="name" required placeholder="e.g. Agency Pro"
                       class="w-full px-3 py-2 border border-slate-300 rounded-xl text-xs focus:ring-2 focus:ring-purple-500 focus:outline-none">
            </div>

            <div>
                <label class="block text-[10px] font-mono font-bold text-slate-600 uppercase mb-1">Slug</label>
                <input type="text" name="slug" required placeholder="e.g. agency-pro"
                       class="w-full px-3 py-2 border border-slate-300 rounded-xl font-mono text-xs focus:ring-2 focus:ring-purple-500 focus:outline-none">
            </div>

            <div>
                <label class="block text-[10px] font-mono font-bold text-slate-600 uppercase mb-1">Monthly Price (USD)</label>
                <input type="number" step="0.01" min="0" name="price_monthly" value="29.00" required
                       class="w-full px-3 py-2 border border-slate-300 rounded-xl font-mono text-xs focus:ring-2 focus:ring-purple-500 focus:outline-none">
            </div>

            <div>
                <label class="block text-[10px] font-mono font-bold text-slate-600 uppercase mb-1">Monthly Outbound Limit</label>
                <input type="number" min="-1" name="monthly_outbound_limit" value="10000" required
                       class="w-full px-3 py-2 border border-slate-300 rounded-xl font-mono text-xs focus:ring-2 focus:ring-purple-500 focus:outline-none">
            </div>

            <div>
                <label class="block text-[10px] font-mono font-bold text-slate-600 uppercase mb-1">Max Catchers</label>
                <input type="number" min="-1" name="max_catchers" value="25" required
                       class="w-full px-3 py-2 border border-slate-300 rounded-xl font-mono text-xs focus:ring-2 focus:ring-purple-500 focus:outline-none">
            </div>

            <div>
                <label class="block text-[10px] font-mono font-bold text-slate-600 uppercase mb-1">Max Saved Requests</label>
                <input type="number" min="-1" name="max_saved_requests" value="250" required
                       class="w-full px-3 py-2 border border-slate-300 rounded-xl font-mono text-xs focus:ring-2 focus:ring-purple-500 focus:outline-none">
            </div>

            <div class="sm:col-span-2">
                <label class="block text-[10px] font-mono font-bold text-slate-600 uppercase mb-1">Description</label>
                <div class="flex items-center gap-3">
                    <input type="text" name="description" placeholder="Short description of who this tier is for"
                           class="w-full px-3 py-2 border border-slate-300 rounded-xl text-xs focus:ring-2 focus:ring-purple-500 focus:outline-none">
                    <button type="submit" class="btn-press shrink-0 px-5 py-2 bg-purple-600 hover:bg-purple-700 text-white text-xs font-semibold rounded-xl shadow-xs transition">
                        + Create Plan
                    </button>
                </div>
            </div>
        </form>
    </div>
</div>
