<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
    <!-- Header -->
    <div class="mb-8 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h1 class="text-2xl font-extrabold text-slate-900 tracking-tight">Inbound Webhook Catchers</h1>
            <p class="text-xs sm:text-sm text-slate-500 mt-0.5">Generate unguessable URLs to capture and inspect webhooks sent by n8n or external services.</p>
        </div>
        <div class="flex items-center gap-3">
            <a href="<?= \App\Core\View::escape($appUrl) ?>/catchers/new"
               class="px-4 py-2 bg-blue-600 hover:bg-blue-700 text-white font-semibold text-xs rounded-xl shadow-xs transition flex items-center gap-1.5">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"></path>
                </svg>
                Create Catcher
            </a>
        </div>
    </div>

    <!-- Catchers Table -->
    <div class="bg-white rounded-2xl border border-slate-200 shadow-xs overflow-hidden">
        <?php if (empty($catchers)): ?>
            <div class="py-16 text-center text-slate-400">
                <div class="w-12 h-12 mx-auto rounded-full bg-slate-100 text-slate-400 flex items-center justify-center mb-3">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z"></path>
                    </svg>
                </div>
                <h3 class="text-sm font-bold text-slate-800">No webhook catchers created</h3>
                <p class="text-xs text-slate-500 mt-1 max-w-sm mx-auto">Create a unique endpoint to receive, capture, and inspect incoming webhooks in real time.</p>
                <div class="mt-4">
                    <a href="<?= \App\Core\View::escape($appUrl) ?>/catchers/new"
                       class="inline-flex items-center px-4 py-2 bg-blue-600 hover:bg-blue-700 text-white text-xs font-semibold rounded-lg shadow-xs transition">
                        Create Inbound Catcher
                    </a>
                </div>
            </div>
        <?php else: ?>
            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs">
                    <thead class="bg-slate-50 border-b border-slate-200 text-slate-500 uppercase tracking-wider font-semibold">
                        <tr>
                            <th class="py-3 px-6">Catcher Name</th>
                            <th class="py-3 px-4">Status</th>
                            <th class="py-3 px-4">Captured Events</th>
                            <th class="py-3 px-4">Allowed Methods</th>
                            <th class="py-3 px-4">Last Received</th>
                            <th class="py-3 px-6 text-right">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        <?php foreach ($catchers as $c): ?>
                            <?php $methods = json_decode((string) ($c['allowed_methods'] ?? '[]'), true) ?: ['POST']; ?>
                            <tr class="hover:bg-slate-50 transition">
                                <td class="py-4 px-6">
                                    <a href="<?= \App\Core\View::escape($appUrl) ?>/catchers/<?= (int) $c['id'] ?>" class="font-bold text-slate-900 hover:text-blue-600 text-sm">
                                        <?= \App\Core\View::escape($c['name']) ?>
                                    </a>
                                </td>
                                <td class="py-4 px-4 whitespace-nowrap">
                                    <?php if (!empty($c['is_active'])): ?>
                                        <span class="px-2 py-0.5 rounded-full text-[11px] font-semibold bg-emerald-100 text-emerald-800">Active</span>
                                    <?php else: ?>
                                        <span class="px-2 py-0.5 rounded-full text-[11px] font-semibold bg-slate-100 text-slate-600">Disabled</span>
                                    <?php endif; ?>
                                </td>
                                <td class="py-4 px-4 whitespace-nowrap font-mono text-slate-700 font-semibold">
                                    <?= (int) $c['event_count'] ?>
                                </td>
                                <td class="py-4 px-4 whitespace-nowrap">
                                    <div class="flex items-center gap-1 font-mono text-[11px]">
                                        <?php foreach ($methods as $m): ?>
                                            <span class="px-1.5 py-0.5 rounded bg-slate-100 text-slate-700 font-bold"><?= \App\Core\View::escape($m) ?></span>
                                        <?php endforeach; ?>
                                    </div>
                                </td>
                                <td class="py-4 px-4 whitespace-nowrap text-slate-400">
                                    <?= $c['last_received_at'] ? \App\Core\View::escape($c['last_received_at']) . ' UTC' : 'Never' ?>
                                </td>
                                <td class="py-4 px-6 whitespace-nowrap text-right space-x-3">
                                    <a href="<?= \App\Core\View::escape($appUrl) ?>/catchers/<?= (int) $c['id'] ?>" class="font-semibold text-blue-600 hover:text-blue-800">
                                        Inspect &rarr;
                                    </a>
                                    <form action="<?= \App\Core\View::escape($appUrl) ?>/catchers/<?= (int) $c['id'] ?>/delete" method="POST" class="inline" onsubmit="return confirm('Permanently delete this catcher and all captured events?');">
                                        <input type="hidden" name="_csrf" value="<?= \App\Core\View::escape($csrfToken) ?>">
                                        <button type="submit" class="text-red-500 hover:text-red-700 text-xs">Delete</button>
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
