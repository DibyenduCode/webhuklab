<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
    <!-- Header -->
    <div class="mb-8 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 border-b border-slate-200/80 pb-6">
        <div>
            <div class="flex items-center gap-2 mb-1.5">
                <span class="inline-flex items-center px-2 py-0.5 rounded text-[10px] font-mono font-bold uppercase tracking-wider bg-slate-100 text-slate-700 border border-slate-200">
                    Repository
                </span>
                <span class="text-xs text-slate-400 font-mono">&bull; Reusable Outbound Templates</span>
            </div>
            <h1 class="text-2xl sm:text-3xl font-extrabold text-slate-900 tracking-tight">Saved Requests & Collections</h1>
            <p class="text-xs sm:text-sm text-slate-500 mt-0.5">Organize and replay frequently tested webhook and HTTP definitions.</p>
        </div>
        <div class="flex items-center gap-3">
            <a href="<?= \App\Core\View::escape($appUrl) ?>/requests/new" class="btn-press inline-flex items-center gap-1.5 px-4 py-2 bg-blue-600 hover:bg-blue-700 text-white font-semibold text-xs rounded-xl shadow-xs transition">
                <span>+ Outbound Workspace</span>
                <span class="font-mono">&rarr;</span>
            </a>
        </div>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-8">
        <!-- 1. Collections Column (Left) -->
        <div class="space-y-6">
            <!-- Create Collection Card -->
            <div class="card-lift bg-white p-6 rounded-2xl border border-slate-200/90 shadow-xs">
                <div class="flex items-center justify-between mb-1">
                    <h2 class="text-sm font-bold text-slate-900">Create Collection</h2>
                    <span class="text-[10px] font-mono font-semibold text-slate-400 uppercase tracking-wider">Folder</span>
                </div>
                <p class="text-xs text-slate-500 mb-4">Group related webhook requests together.</p>

                <form action="<?= \App\Core\View::escape($appUrl) ?>/collections" method="POST" class="space-y-3">
                    <input type="hidden" name="_csrf" value="<?= \App\Core\View::escape($csrfToken) ?>">
                    <div>
                        <label for="collectionName" class="block text-[11px] font-mono font-bold text-slate-700 uppercase tracking-wider mb-1">Collection Name</label>
                        <input type="text" id="collectionName" name="name" required placeholder="e.g. n8n Order Workflows"
                               class="w-full text-xs px-3.5 py-2 border border-slate-300 rounded-xl focus:ring-2 focus:ring-blue-500 focus:outline-none transition placeholder:text-slate-400">
                    </div>
                    <button type="submit" class="btn-press w-full py-2.5 bg-slate-900 hover:bg-black text-white text-xs font-semibold rounded-xl shadow-xs transition">
                        Add Collection
                    </button>
                </form>
            </div>

            <!-- Collections List -->
            <div class="bg-white rounded-2xl border border-slate-200/90 shadow-xs overflow-hidden">
                <div class="px-6 py-4 border-b border-slate-200/80 bg-slate-50/80 flex items-center justify-between">
                    <h3 class="text-xs font-mono font-bold text-slate-700 uppercase tracking-wider">Your Collections</h3>
                    <span class="text-xs text-slate-500 font-mono bg-white px-2 py-0.5 rounded border border-slate-200"><?= count($collections) ?></span>
                </div>

                <?php if (empty($collections)): ?>
                    <div class="p-6 text-center text-xs text-slate-400 font-sans">
                        No collections yet. Create your first collection above.
                    </div>
                <?php else: ?>
                    <div class="divide-y divide-slate-100">
                        <?php foreach ($collections as $col): ?>
                            <div class="px-6 py-3.5 flex items-center justify-between hover:bg-slate-50/80 transition-colors">
                                <div>
                                    <h4 class="text-xs font-bold text-slate-900"><?= \App\Core\View::escape($col['name']) ?></h4>
                                    <span class="text-[11px] text-slate-400 font-mono"><?= (int) $col['request_count'] ?> requests</span>
                                </div>
                                <form action="<?= \App\Core\View::escape($appUrl) ?>/collections/<?= (int) $col['id'] ?>/delete" method="POST" onsubmit="return confirm('Delete this collection?');">
                                    <input type="hidden" name="_csrf" value="<?= \App\Core\View::escape($csrfToken) ?>">
                                    <button type="submit" class="text-rose-600 hover:text-rose-800 text-xs font-semibold px-2 py-1 rounded hover:bg-rose-50 transition">Delete</button>
                                </form>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <!-- 2. Saved Requests Column (Right, Spans 2 cols) -->
        <div class="lg:col-span-2">
            <div class="bg-white rounded-2xl border border-slate-200/90 shadow-xs overflow-hidden">
                <div class="px-6 py-4 border-b border-slate-200/80 bg-slate-50/80 flex items-center justify-between">
                    <div>
                        <h2 class="text-xs font-mono font-bold text-slate-700 uppercase tracking-wider">Saved Requests</h2>
                        <p class="text-[11px] text-slate-400 mt-0.5">Presets ready for instant testing and replaying</p>
                    </div>
                    <span class="text-xs text-slate-500 font-mono bg-white px-2 py-0.5 rounded border border-slate-200"><?= count($savedRequests) ?> saved</span>
                </div>

                <?php if (empty($savedRequests)): ?>
                    <div class="py-16 text-center text-slate-400">
                        <div class="w-12 h-12 mx-auto mb-3 rounded-2xl bg-slate-100 flex items-center justify-center text-slate-400">
                            <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M8 7H5a2 2 0 00-2 2v9a2 2 0 002 2h14a2 2 0 002-2V9a2 2 0 00-2-2h-3m-1 4l-3 3m0 0l-3-3m3 3V4"></path>
                            </svg>
                        </div>
                        <h4 class="text-sm font-bold text-slate-800">No saved requests yet</h4>
                        <p class="text-xs text-slate-500 mt-1 max-w-sm mx-auto leading-relaxed">Save reusable outbound requests to replay them whenever you need to test workflows.</p>
                        <div class="mt-4">
                            <a href="<?= \App\Core\View::escape($appUrl) ?>/requests/new" class="btn-press inline-flex items-center gap-1.5 px-4 py-2 bg-blue-600 hover:bg-blue-700 text-white text-xs font-semibold rounded-xl shadow-xs transition">
                                <span>Open Workspace</span>
                                <span class="font-mono">&rarr;</span>
                            </a>
                        </div>
                    </div>
                <?php else: ?>
                    <div class="divide-y divide-slate-100">
                        <?php foreach ($savedRequests as $sr): ?>
                            <?php
                                $m = strtoupper($sr['method'] ?? 'GET');
                                $mBadge = match($m) {
                                    'GET' => 'bg-blue-50 text-blue-700 border-blue-200',
                                    'POST' => 'bg-emerald-50 text-emerald-700 border-emerald-200',
                                    'PUT' => 'bg-amber-50 text-amber-700 border-amber-200',
                                    'DELETE' => 'bg-rose-50 text-rose-700 border-rose-200',
                                    default => 'bg-slate-100 text-slate-700 border-slate-200',
                                };
                            ?>
                            <div class="p-4 sm:px-6 flex flex-col sm:flex-row sm:items-center justify-between gap-3 hover:bg-slate-50/70 transition-colors">
                                <div class="min-w-0">
                                    <div class="flex items-center gap-2 mb-1">
                                        <span class="px-2 py-0.5 rounded font-mono font-bold text-[11px] border <?= $mBadge ?>">
                                            <?= \App\Core\View::escape($m) ?>
                                        </span>
                                        <h3 class="text-sm font-bold text-slate-900 truncate"><?= \App\Core\View::escape($sr['name']) ?></h3>
                                    </div>
                                    <p class="text-xs font-mono text-slate-500 truncate" title="<?= \App\Core\View::escape($sr['url']) ?>"><?= \App\Core\View::escape($sr['url']) ?></p>
                                </div>
                                <div class="flex items-center gap-2 shrink-0">
                                    <a href="<?= \App\Core\View::escape($appUrl) ?>/requests/new?saved_id=<?= (int) $sr['id'] ?>"
                                       class="btn-press px-3.5 py-1.5 text-xs font-semibold text-blue-700 bg-blue-50 hover:bg-blue-100 border border-blue-200 rounded-xl transition">
                                        Load in Workspace &rarr;
                                    </a>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>
