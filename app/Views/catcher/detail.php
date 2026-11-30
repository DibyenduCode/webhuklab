<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
    <!-- Header -->
    <div class="mb-6 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <div class="flex items-center gap-3">
                <h1 class="text-2xl font-black text-slate-900 tracking-tight"><?= \App\Core\View::escape($catcher['name']) ?></h1>
                <?php if (!empty($catcher['is_active'])): ?>
                    <span class="px-2.5 py-0.5 rounded text-[10px] font-mono font-bold bg-emerald-50 text-emerald-700 border border-emerald-200/60">Active</span>
                <?php else: ?>
                    <span class="px-2.5 py-0.5 rounded text-[10px] font-mono font-bold bg-slate-100 text-slate-600 border border-slate-200">Disabled</span>
                <?php endif; ?>
            </div>
            <p class="text-xs sm:text-sm text-slate-500 mt-1 font-mono">
                Created on <?= \App\Core\View::escape($catcher['created_at']) ?> UTC &bull; Total Captured Events: <strong><?= number_format((int) $totalEvents) ?></strong>
            </p>
        </div>

        <div class="flex items-center gap-2">
            <!-- Rotate Token Action -->
            <form action="<?= \App\Core\View::escape($appUrl) ?>/catchers/<?= (int) $catcher['id'] ?>/rotate" method="POST" class="inline" onsubmit="return confirm('Rotate catcher token? This will permanently deactivate the old URL.');">
                <input type="hidden" name="_csrf" value="<?= \App\Core\View::escape($csrfToken) ?>">
                <button type="submit" class="px-3.5 py-2 text-xs font-semibold text-amber-800 bg-amber-50 hover:bg-amber-100 border border-amber-200/80 rounded-xl transition btn-press">
                    Rotate Token
                </button>
            </form>

            <!-- Toggle Active/Disabled Action -->
            <form action="<?= \App\Core\View::escape($appUrl) ?>/catchers/<?= (int) $catcher['id'] ?>/toggle" method="POST" class="inline">
                <input type="hidden" name="_csrf" value="<?= \App\Core\View::escape($csrfToken) ?>">
                <button type="submit" class="px-3.5 py-2 text-xs font-semibold text-slate-700 bg-white hover:bg-slate-50 border border-slate-300 rounded-xl transition btn-press">
                    <?= !empty($catcher['is_active']) ? 'Disable Catcher' : 'Activate Catcher' ?>
                </button>
            </form>

            <!-- Delete Action -->
            <form action="<?= \App\Core\View::escape($appUrl) ?>/catchers/<?= (int) $catcher['id'] ?>/delete" method="POST" class="inline" onsubmit="return confirm('Permanently delete this catcher and all captured events?');">
                <input type="hidden" name="_csrf" value="<?= \App\Core\View::escape($csrfToken) ?>">
                <button type="submit" class="px-3.5 py-2 text-xs font-semibold text-rose-600 bg-rose-50 hover:bg-rose-100 border border-rose-200 rounded-xl transition btn-press">
                    Delete
                </button>
            </form>
        </div>
    </div>

    <!-- Fresh Generated Token Banner (Only shown once upon creation or rotation) -->
    <?php if (!empty($newUrl)): ?>
        <div class="mb-8 p-6 bg-gradient-to-r from-slate-900 via-blue-950 to-slate-900 text-white rounded-2xl shadow-md border border-slate-800">
            <div class="flex items-center justify-between mb-2">
                <span class="text-xs uppercase font-bold tracking-wider text-blue-300 font-mono">Your Unguessable Webhook URL</span>
                <span class="text-[10px] px-2 py-0.5 rounded font-mono font-bold bg-amber-400 text-slate-900">Copy Now (Shown Once)</span>
            </div>
            <div class="flex flex-col sm:flex-row items-stretch sm:items-center gap-3 mt-3">
                <input type="text" readonly id="newCatcherUrlInput" value="<?= \App\Core\View::escape($newUrl) ?>"
                       class="flex-1 bg-black/50 border border-white/20 text-blue-200 font-mono text-xs px-4 py-2.5 rounded-xl select-all focus:outline-none">
                <button type="button" onclick="copyNewCatcherUrl()" id="copyUrlBtn"
                        class="px-5 py-2.5 bg-blue-600 hover:bg-blue-500 text-white font-bold text-xs rounded-xl shadow-xs transition shrink-0 btn-press">
                    Copy URL
                </button>
            </div>
            <p class="text-xs text-slate-300 mt-2.5 leading-relaxed font-mono">
                Point n8n Webhook nodes, GitHub webhooks, or Stripe test hooks to this URL. Token is stored via SHA-256 hash at rest.
            </p>
        </div>
    <?php endif; ?>

    <!-- Captured Events Container -->
    <div class="bg-white rounded-2xl border border-slate-200/80 shadow-xs overflow-hidden">
        <div class="px-6 py-4 border-b border-slate-200 bg-slate-50 flex items-center justify-between">
            <div class="flex items-center gap-2">
                <span class="w-2 h-2 rounded-full bg-emerald-600"></span>
                <h2 class="text-xs font-bold text-slate-900 uppercase tracking-wider font-mono">Captured Webhook Events</h2>
            </div>
            <span class="text-xs text-slate-400 font-mono"><?= number_format((int) $totalEvents) ?> total</span>
        </div>

        <?php if (empty($events)): ?>
            <div class="py-16 text-center text-slate-400">
                <svg class="w-10 h-10 mx-auto mb-2 opacity-30 text-slate-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10"></path>
                </svg>
                <h3 class="text-sm font-bold text-slate-800">No events captured yet</h3>
                <p class="text-xs text-slate-500 mt-1 max-w-sm mx-auto leading-relaxed">Send an HTTP POST or GET request to your catcher URL to inspect the payload, headers, and metadata in real time.</p>
            </div>
        <?php else: ?>
            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs">
                    <thead class="bg-slate-50 border-b border-slate-200 text-slate-500 uppercase tracking-wider font-semibold font-mono text-[11px]">
                        <tr>
                            <th class="py-3.5 px-6">Method</th>
                            <th class="py-3.5 px-4">Content-Type</th>
                            <th class="py-3.5 px-4">Payload Size</th>
                            <th class="py-3.5 px-4">Received Timestamp (UTC)</th>
                            <th class="py-3.5 px-6 text-right">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        <?php foreach ($events as $ev): ?>
                            <tr class="hover:bg-slate-50/80 transition">
                                <td class="py-3.5 px-6 whitespace-nowrap">
                                    <?php
                                        $mClass = match($ev['method'] ?? 'POST') {
                                            'POST' => 'bg-blue-50 text-blue-700 border-blue-200/60',
                                            'GET' => 'bg-emerald-50 text-emerald-700 border-emerald-200/60',
                                            'PUT' => 'bg-amber-50 text-amber-700 border-amber-200/60',
                                            'DELETE' => 'bg-rose-50 text-rose-700 border-rose-200/60',
                                            default => 'bg-slate-100 text-slate-700 border-slate-200',
                                        };
                                    ?>
                                    <span class="px-2 py-0.5 rounded font-mono font-bold text-[10px] border <?= $mClass ?>">
                                        <?= \App\Core\View::escape($ev['method']) ?>
                                    </span>
                                </td>
                                <td class="py-3.5 px-4 whitespace-nowrap font-mono text-slate-700 text-xs">
                                    <?= \App\Core\View::escape($ev['content_type'] ?? 'application/json') ?>
                                </td>
                                <td class="py-3.5 px-4 whitespace-nowrap font-mono text-slate-500 text-xs">
                                    <?= number_format((float) ($ev['body_size_bytes'] / 1024), 2) ?> KB
                                </td>
                                <td class="py-3.5 px-4 whitespace-nowrap text-slate-400 font-mono text-[11px]">
                                    <?= date('M d, H:i:s', strtotime($ev['received_at'])) ?>
                                </td>
                                <td class="py-3.5 px-6 whitespace-nowrap text-right space-x-2">
                                    <a href="<?= \App\Core\View::escape($appUrl) ?>/catchers/<?= (int) $catcher['id'] ?>/events/<?= (int) $ev['id'] ?>" class="px-2.5 py-1 text-xs font-semibold text-blue-600 hover:text-blue-800 hover:bg-blue-50 rounded-lg transition border border-transparent hover:border-blue-200">
                                        Inspect &rarr;
                                    </a>
                                    <form action="<?= \App\Core\View::escape($appUrl) ?>/catchers/<?= (int) $catcher['id'] ?>/events/<?= (int) $ev['id'] ?>/delete" method="POST" class="inline" onsubmit="return confirm('Delete this captured event?');">
                                        <input type="hidden" name="_csrf" value="<?= \App\Core\View::escape($csrfToken) ?>">
                                        <button type="submit" class="px-2.5 py-1 text-xs font-semibold text-rose-500 hover:text-rose-700 hover:bg-rose-50 rounded-lg transition border border-transparent hover:border-rose-200">Delete</button>
                                    </form>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>

            <?php if ($totalPages > 1): ?>
                <div class="px-6 py-4 border-t border-slate-200 bg-slate-50 flex items-center justify-between text-xs text-slate-500">
                    <div>Page <?= (int) $page ?> of <?= (int) $totalPages ?></div>
                    <div class="flex items-center gap-2">
                        <?php if ($page > 1): ?>
                            <a href="?page=<?= (int) ($page - 1) ?>" class="px-3.5 py-1.5 rounded-lg bg-white border border-slate-300 hover:bg-slate-50 font-semibold transition btn-press">&larr; Prev</a>
                        <?php endif; ?>
                        <?php if ($page < $totalPages): ?>
                            <a href="?page=<?= (int) ($page + 1) ?>" class="px-3.5 py-1.5 rounded-lg bg-white border border-slate-300 hover:bg-slate-50 font-semibold transition btn-press">Next &rarr;</a>
                        <?php endif; ?>
                    </div>
                </div>
            <?php endif; ?>
        <?php endif; ?>
    </div>
</div>

<script>
    function copyNewCatcherUrl() {
        const input = document.getElementById('newCatcherUrlInput');
        navigator.clipboard.writeText(input.value).then(() => {
            const btn = document.getElementById('copyUrlBtn');
            btn.textContent = 'Copied to Clipboard!';
            setTimeout(() => { btn.textContent = 'Copy URL'; }, 2500);
        });
    }
</script>
