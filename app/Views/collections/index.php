<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
    <!-- Header -->
    <div class="mb-8 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h1 class="text-2xl font-extrabold text-slate-900 tracking-tight">Saved Requests & Collections</h1>
            <p class="text-xs sm:text-sm text-slate-500 mt-0.5">Organize and replay frequently tested webhook and HTTP definitions.</p>
        </div>
        <div class="flex items-center gap-3">
            <a href="<?= \App\Core\View::escape($appUrl) ?>/requests/new" class="px-4 py-2 bg-blue-600 hover:bg-blue-700 text-white font-semibold text-xs rounded-xl shadow-xs transition">
                + Outbound Workspace
            </a>
        </div>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-8">
        <!-- 1. Collections Column (Left) -->
        <div class="space-y-6">
            <!-- Create Collection Card -->
            <div class="bg-white p-6 rounded-2xl border border-slate-200 shadow-xs">
                <h2 class="text-sm font-bold text-slate-900 mb-1">Create Collection</h2>
                <p class="text-xs text-slate-500 mb-4">Group related webhook requests together.</p>

                <form action="<?= \App\Core\View::escape($appUrl) ?>/collections" method="POST" class="space-y-3">
                    <input type="hidden" name="_csrf" value="<?= \App\Core\View::escape($csrfToken) ?>">
                    <div>
                        <label for="collectionName" class="block text-xs font-semibold text-slate-700 uppercase mb-1">Collection Name</label>
                        <input type="text" id="collectionName" name="name" required placeholder="e.g. n8n Order Workflows"
                               class="w-full text-xs px-3 py-2 border border-slate-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:outline-none">
                    </div>
                    <button type="submit" class="w-full py-2 bg-slate-900 hover:bg-black text-white text-xs font-semibold rounded-lg shadow-xs transition">
                        Add Collection
                    </button>
                </form>
            </div>

            <!-- Collections List -->
            <div class="bg-white rounded-2xl border border-slate-200 shadow-xs overflow-hidden">
                <div class="px-6 py-4 border-b border-slate-200 bg-slate-50 flex items-center justify-between">
                    <h3 class="text-xs font-bold text-slate-700 uppercase tracking-wider">Your Collections</h3>
                    <span class="text-xs text-slate-400 font-mono"><?= count($collections) ?></span>
                </div>

                <?php if (empty($collections)): ?>
                    <div class="p-6 text-center text-xs text-slate-400">
                        No collections yet. Create your first collection above.
                    </div>
                <?php else: ?>
                    <div class="divide-y divide-slate-100">
                        <?php foreach ($collections as $col): ?>
                            <div class="px-6 py-3 flex items-center justify-between hover:bg-slate-50 transition">
                                <div>
                                    <h4 class="text-xs font-bold text-slate-900"><?= \App\Core\View::escape($col['name']) ?></h4>
                                    <span class="text-[11px] text-slate-400"><?= (int) $col['request_count'] ?> requests</span>
                                </div>
                                <form action="<?= \App\Core\View::escape($appUrl) ?>/collections/<?= (int) $col['id'] ?>/delete" method="POST" onsubmit="return confirm('Delete this collection?');">
                                    <input type="hidden" name="_csrf" value="<?= \App\Core\View::escape($csrfToken) ?>">
                                    <button type="submit" class="text-red-500 hover:text-red-700 text-xs font-semibold">Delete</button>
                                </form>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <!-- 2. Saved Requests Column (Right, Spans 2 cols) -->
        <div class="lg:col-span-2">
            <div class="bg-white rounded-2xl border border-slate-200 shadow-xs overflow-hidden">
                <div class="px-6 py-4 border-b border-slate-200 bg-slate-50 flex items-center justify-between">
                    <h2 class="text-sm font-bold text-slate-900 uppercase tracking-wider">Saved Requests</h2>
                    <span class="text-xs text-slate-400 font-mono"><?= count($savedRequests) ?> saved</span>
                </div>

                <?php if (empty($savedRequests)): ?>
                    <div class="py-16 text-center text-slate-400">
                        <svg class="w-10 h-10 mx-auto mb-2 opacity-30" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7H5a2 2 0 00-2 2v9a2 2 0 002 2h14a2 2 0 002-2V9a2 2 0 00-2-2h-3m-1 4l-3 3m0 0l-3-3m3 3V4"></path>
                        </svg>
                        <h4 class="text-sm font-bold text-slate-800">No saved requests yet</h4>
                        <p class="text-xs text-slate-500 mt-1 max-w-sm mx-auto">Save reusable outbound requests to replay them whenever you need to test workflows.</p>
                        <div class="mt-4">
                            <a href="<?= \App\Core\View::escape($appUrl) ?>/requests/new" class="inline-flex items-center px-4 py-2 bg-blue-600 hover:bg-blue-700 text-white text-xs font-semibold rounded-lg shadow-xs transition">
                                Open Workspace
                            </a>
                        </div>
                    </div>
                <?php else: ?>
                    <div class="divide-y divide-slate-100">
                        <?php foreach ($savedRequests as $sr): ?>
                            <div class="p-4 sm:px-6 flex flex-col sm:flex-row sm:items-center justify-between gap-3 hover:bg-slate-50 transition">
                                <div class="min-w-0">
                                    <div class="flex items-center gap-2 mb-1">
                                        <span class="px-2 py-0.5 rounded font-mono font-bold text-xs <?= $sr['method'] === 'GET' ? 'bg-blue-100 text-blue-800' : ($sr['method'] === 'POST' ? 'bg-emerald-100 text-emerald-800' : 'bg-amber-100 text-amber-800') ?>">
                                            <?= \App\Core\View::escape($sr['method']) ?>
                                        </span>
                                        <h3 class="text-sm font-bold text-slate-900 truncate"><?= \App\Core\View::escape($sr['name']) ?></h3>
                                    </div>
                                    <p class="text-xs font-mono text-slate-500 truncate" title="<?= \App\Core\View::escape($sr['url']) ?>"><?= \App\Core\View::escape($sr['url']) ?></p>
                                </div>
                                <div class="flex items-center gap-2 shrink-0">
                                    <a href="<?= \App\Core\View::escape($appUrl) ?>/requests/new?saved_id=<?= (int) $sr['id'] ?>"
                                       class="px-3 py-1.5 text-xs font-semibold text-blue-600 bg-blue-50 hover:bg-blue-100 rounded-lg transition">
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
