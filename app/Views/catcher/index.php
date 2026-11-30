<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
    <!-- Header -->
    <div class="mb-8 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <div class="flex items-center gap-2.5">
                <h1 class="text-2xl font-black text-slate-900 tracking-tight">Inbound Webhook Catchers</h1>
                <span class="inline-flex items-center px-2 py-0.5 rounded text-[10px] font-mono font-bold bg-slate-100 text-slate-700 border border-slate-200">
                    <?= count($catchers ?? []) ?> Endpoints
                </span>
            </div>
            <p class="text-xs sm:text-sm text-slate-500 mt-1 font-mono">Generate unguessable high-entropy URLs to capture, inspect, and debug webhooks from n8n or external APIs.</p>
        </div>
        <div class="flex items-center gap-3">
            <a href="<?= \App\Core\View::escape($appUrl) ?>/catchers/new"
               class="px-4 py-2.5 bg-blue-600 hover:bg-blue-700 text-white font-bold text-xs rounded-xl shadow-xs transition btn-press flex items-center gap-1.5">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"></path>
                </svg>
                <span>Create Catcher</span>
            </a>
        </div>
    </div>

    <!-- Catchers Table -->
    <div class="bg-white rounded-2xl border border-slate-200/80 shadow-xs overflow-hidden">
        <?php if (empty($catchers)): ?>
            <div class="py-16 text-center text-slate-400">
                <div class="w-12 h-12 mx-auto rounded-2xl bg-slate-100 text-slate-400 flex items-center justify-center mb-3">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z"></path>
                    </svg>
                </div>
                <h3 class="text-sm font-bold text-slate-800">No webhook catchers configured</h3>
                <p class="text-xs text-slate-500 mt-1 max-w-sm mx-auto leading-relaxed">Create a unique endpoint to receive, capture, and inspect incoming webhooks with unguessable tokens.</p>
                <div class="mt-4">
                    <a href="<?= \App\Core\View::escape($appUrl) ?>/catchers/new"
                       class="inline-flex items-center px-4 py-2 bg-blue-600 hover:bg-blue-700 text-white text-xs font-bold rounded-xl shadow-xs transition btn-press">
                        Create Inbound Catcher
                    </a>
                </div>
            </div>
        <?php else: ?>
            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs">
                    <thead class="bg-slate-50 border-b border-slate-200 text-slate-500 uppercase tracking-wider font-semibold font-mono text-[11px]">
                        <tr>
                            <th class="py-3.5 px-6">Catcher Name</th>
                            <th class="py-3.5 px-4">Status</th>
                            <th class="py-3.5 px-4">Captured Events</th>
                            <th class="py-3.5 px-4">Allowed Methods</th>
                            <th class="py-3.5 px-4">Last Activity</th>
                            <th class="py-3.5 px-6 text-right">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        <?php foreach ($catchers as $c): ?>
                            <?php $methods = json_decode((string) ($c['allowed_methods'] ?? '[]'), true) ?: ['POST']; ?>
                            <tr class="hover:bg-slate-50/80 transition">
                                <td class="py-4 px-6">
                                    <a href="<?= \App\Core\View::escape($appUrl) ?>/catchers/<?= (int) $c['id'] ?>" class="font-bold text-slate-900 hover:text-blue-600 text-sm transition">
                                        <?= \App\Core\View::escape($c['name']) ?>
                                    </a>
                                </td>
                                <td class="py-4 px-4 whitespace-nowrap">
                                    <?php if (!empty($c['is_active'])): ?>
                                        <span class="px-2 py-0.5 rounded text-[10px] font-mono font-bold bg-emerald-50 text-emerald-700 border border-emerald-200/60">Active</span>
                                    <?php else: ?>
                                        <span class="px-2 py-0.5 rounded text-[10px] font-mono font-bold bg-slate-100 text-slate-600 border border-slate-200">Disabled</span>
                                    <?php endif; ?>
                                </td>
                                <td class="py-4 px-4 whitespace-nowrap font-mono text-slate-900 font-bold">
                                    <?= number_format((int) $c['event_count']) ?> events
                                </td>
                                <td class="py-4 px-4 whitespace-nowrap">
                                    <div class="flex items-center gap-1 font-mono text-[10px]">
                                        <?php foreach ($methods as $m): ?>
                                            <?php
                                                $mBadge = match($m) {
                                                    'GET' => 'bg-emerald-50 text-emerald-700 border-emerald-200/60',
                                                    'POST' => 'bg-blue-50 text-blue-700 border-blue-200/60',
                                                    'PUT' => 'bg-amber-50 text-amber-700 border-amber-200/60',
                                                    'DELETE' => 'bg-rose-50 text-rose-700 border-rose-200/60',
                                                    default => 'bg-slate-100 text-slate-700 border-slate-200',
                                                };
                                            ?>
                                            <span class="px-1.5 py-0.5 rounded font-bold border <?= $mBadge ?>"><?= \App\Core\View::escape($m) ?></span>
                                        <?php endforeach; ?>
                                    </div>
                                </td>
                                <td class="py-4 px-4 whitespace-nowrap text-slate-400 font-mono text-[11px]">
                                    <?= $c['last_received_at'] ? date('M d, H:i', strtotime($c['last_received_at'])) : '<span class="text-slate-300">Never</span>' ?>
                                </td>
                                <td class="py-4 px-6 whitespace-nowrap text-right space-x-2">
                                    <a href="<?= \App\Core\View::escape($appUrl) ?>/catchers/<?= (int) $c['id'] ?>" class="px-2.5 py-1 text-xs font-semibold text-blue-600 hover:text-blue-800 hover:bg-blue-50 rounded-lg transition border border-transparent hover:border-blue-200">
                                        Inspect &rarr;
                                    </a>
                                    <form action="<?= \App\Core\View::escape($appUrl) ?>/catchers/<?= (int) $c['id'] ?>/delete" method="POST" class="inline" onsubmit="return confirm('Permanently delete this catcher and all captured events?');">
                                        <input type="hidden" name="_csrf" value="<?= \App\Core\View::escape($csrfToken) ?>">
                                        <button type="submit" class="px-2.5 py-1 text-xs font-semibold text-rose-500 hover:text-rose-700 hover:bg-rose-50 rounded-lg transition border border-transparent hover:border-rose-200">Delete</button>
                                    </form>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>
</div>
