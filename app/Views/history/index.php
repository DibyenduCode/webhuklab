<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
    <!-- Top Header -->
    <div class="mb-6 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h1 class="text-2xl font-extrabold text-slate-900 tracking-tight">Request History</h1>
            <p class="text-xs sm:text-sm text-slate-500 mt-0.5">Permanent outbound HTTP test history. Retained until you choose to delete.</p>
        </div>
        <div class="flex items-center gap-2">
            <a href="<?= \App\Core\View::escape($appUrl) ?>/requests/new" class="px-3.5 py-2 bg-blue-600 hover:bg-blue-700 text-white font-semibold text-xs rounded-xl shadow-xs transition">
                + New Request
            </a>
            <?php if (!empty($history)): ?>
                <form action="<?= \App\Core\View::escape($appUrl) ?>/history/clear" method="POST" onsubmit="return confirm('Are you sure you want to permanently clear all request history?');" class="inline">
                    <input type="hidden" name="_csrf" value="<?= \App\Core\View::escape($csrfToken) ?>">
                    <button type="submit" class="px-3 py-2 text-xs font-semibold text-red-600 hover:bg-red-50 border border-red-200 rounded-xl transition">
                        Clear All History
                    </button>
                </form>
            <?php endif; ?>
        </div>
    </div>

    <!-- Filter Bar -->
    <div class="bg-white p-4 rounded-2xl border border-slate-200 shadow-xs mb-6">
        <form action="<?= \App\Core\View::escape($appUrl) ?>/history" method="GET" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-3">
            <!-- Keyword Search -->
            <div class="lg:col-span-2">
                <input type="text" name="keyword" placeholder="Search host or URL..." value="<?= \App\Core\View::escape($filters['keyword'] ?? '') ?>"
                       class="w-full text-xs font-mono px-3 py-2 border border-slate-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:outline-none">
            </div>

            <!-- Method Filter -->
            <div>
                <select name="method" class="w-full text-xs px-3 py-2 border border-slate-300 rounded-lg bg-white">
                    <option value="">All Methods</option>
                    <option value="GET" <?= ($filters['method'] ?? '') === 'GET' ? 'selected' : '' ?>>GET</option>
                    <option value="POST" <?= ($filters['method'] ?? '') === 'POST' ? 'selected' : '' ?>>POST</option>
                    <option value="PUT" <?= ($filters['method'] ?? '') === 'PUT' ? 'selected' : '' ?>>PUT</option>
                    <option value="PATCH" <?= ($filters['method'] ?? '') === 'PATCH' ? 'selected' : '' ?>>PATCH</option>
                    <option value="DELETE" <?= ($filters['method'] ?? '') === 'DELETE' ? 'selected' : '' ?>>DELETE</option>
                </select>
            </div>

            <!-- Status Filter -->
            <div>
                <select name="status" class="w-full text-xs px-3 py-2 border border-slate-300 rounded-lg bg-white">
                    <option value="">All Statuses</option>
                    <option value="2xx" <?= ($filters['status'] ?? '') === '2xx' ? 'selected' : '' ?>>2xx Success</option>
                    <option value="4xx" <?= ($filters['status'] ?? '') === '4xx' ? 'selected' : '' ?>>4xx Client Error</option>
                    <option value="5xx" <?= ($filters['status'] ?? '') === '5xx' ? 'selected' : '' ?>>5xx Server Error</option>
                    <option value="err" <?= ($filters['status'] ?? '') === 'err' ? 'selected' : '' ?>>Transport Error</option>
                </select>
            </div>

            <!-- Actions -->
            <div class="flex items-center gap-2">
                <button type="submit" class="flex-1 py-2 px-3 bg-slate-900 hover:bg-black text-white text-xs font-semibold rounded-lg shadow-xs transition">
                    Filter
                </button>
                <a href="<?= \App\Core\View::escape($appUrl) ?>/history" class="py-2 px-3 text-xs text-slate-600 hover:bg-slate-100 border border-slate-200 rounded-lg transition">
                    Reset
                </a>
            </div>
        </form>
    </div>

    <!-- History Table -->
    <div class="bg-white rounded-2xl border border-slate-200 shadow-xs overflow-hidden">
        <?php if (empty($history)): ?>
            <div class="py-16 text-center text-slate-400">
                <svg class="w-10 h-10 mx-auto mb-3 opacity-30" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                </svg>
                <h3 class="text-sm font-bold text-slate-800">No request history found</h3>
                <p class="text-xs text-slate-500 mt-1 max-w-sm mx-auto">No records match the current filter. Send a test request or reset filters.</p>
                <div class="mt-4">
                    <a href="<?= \App\Core\View::escape($appUrl) ?>/requests/new" class="inline-flex items-center px-4 py-2 bg-blue-600 hover:bg-blue-700 text-white text-xs font-semibold rounded-lg shadow-xs transition">
                        Send a Request
                    </a>
                </div>
            </div>
        <?php else: ?>
            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs">
                    <thead class="bg-slate-50 border-b border-slate-200 text-slate-500 uppercase tracking-wider font-semibold">
                        <tr>
                            <th class="py-3 px-4">Method</th>
                            <th class="py-3 px-4">Target Destination</th>
                            <th class="py-3 px-4">Status</th>
                            <th class="py-3 px-4">Latency</th>
                            <th class="py-3 px-4">Size</th>
                            <th class="py-3 px-4">Timestamp (UTC)</th>
                            <th class="py-3 px-4 text-right">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 font-sans">
                        <?php foreach ($history as $item): ?>
                            <tr class="hover:bg-slate-50 transition">
                                <td class="py-3 px-4 whitespace-nowrap">
                                    <span class="px-2 py-0.5 rounded font-mono font-bold text-xs <?= $item['method'] === 'GET' ? 'bg-blue-100 text-blue-800' : ($item['method'] === 'POST' ? 'bg-emerald-100 text-emerald-800' : 'bg-amber-100 text-amber-800') ?>">
                                        <?= \App\Core\View::escape($item['method']) ?>
                                    </span>
                                </td>
                                <td class="py-3 px-4 max-w-xs sm:max-w-md truncate font-mono text-xs text-slate-800" title="<?= \App\Core\View::escape($item['request_url_redacted']) ?>">
                                    <?= \App\Core\View::escape($item['target_host']) ?>
                                    <span class="text-slate-400 block truncate text-[11px]"><?= \App\Core\View::escape($item['request_url_redacted']) ?></span>
                                </td>
                                <td class="py-3 px-4 whitespace-nowrap">
                                    <?php if ($item['response_status']): ?>
                                        <span class="px-2 py-0.5 rounded font-mono font-bold text-xs <?= $item['response_status'] < 300 ? 'bg-emerald-50 text-emerald-700' : ($item['response_status'] < 500 ? 'bg-amber-50 text-amber-700' : 'bg-red-50 text-red-700') ?>">
                                            <?= (int) $item['response_status'] ?>
                                        </span>
                                    <?php else: ?>
                                        <span class="px-2 py-0.5 rounded font-mono font-bold text-xs bg-red-50 text-red-700" title="<?= \App\Core\View::escape($item['error_message_safe'] ?? '') ?>">
                                            <?= \App\Core\View::escape($item['error_code'] ?? 'ERR') ?>
                                        </span>
                                    <?php endif; ?>
                                </td>
                                <td class="py-3 px-4 whitespace-nowrap text-slate-500 font-mono">
                                    <?= $item['response_time_ms'] !== null ? (int)$item['response_time_ms'] . ' ms' : '-' ?>
                                </td>
                                <td class="py-3 px-4 whitespace-nowrap text-slate-500 font-mono">
                                    <?= number_format((float) ($item['response_size_bytes'] / 1024), 1) ?> KB
                                </td>
                                <td class="py-3 px-4 whitespace-nowrap text-slate-400">
                                    <?= \App\Core\View::escape($item['created_at']) ?>
                                </td>
                                <td class="py-3 px-4 whitespace-nowrap text-right space-x-2">
                                    <a href="<?= \App\Core\View::escape($appUrl) ?>/history/<?= (int) $item['id'] ?>" class="text-blue-600 hover:text-blue-800 font-semibold text-xs">
                                        Inspect
                                    </a>
                                    <form action="<?= \App\Core\View::escape($appUrl) ?>/history/<?= (int) $item['id'] ?>/delete" method="POST" class="inline" onsubmit="return confirm('Delete this record?');">
                                        <input type="hidden" name="_csrf" value="<?= \App\Core\View::escape($csrfToken) ?>">
                                        <button type="submit" class="text-red-500 hover:text-red-700 text-xs">Delete</button>
                                    </form>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>

            <!-- Pagination Bar -->
            <?php if ($totalPages > 1): ?>
                <div class="px-6 py-4 border-t border-slate-200 bg-slate-50 flex items-center justify-between text-xs text-slate-500">
                    <div>
                        Showing Page <strong><?= (int) $page ?></strong> of <strong><?= (int) $totalPages ?></strong> (Total <?= (int) $total ?> records)
                    </div>
                    <div class="flex items-center gap-2">
                        <?php if ($page > 1): ?>
                            <a href="?page=<?= (int) ($page - 1) ?>&<?= http_build_query(array_filter($filters)) ?>"
                               class="px-3 py-1.5 rounded-lg border border-slate-200 bg-white hover:bg-slate-100 font-semibold transition">&larr; Prev</a>
                        <?php endif; ?>
                        <?php if ($page < $totalPages): ?>
                            <a href="?page=<?= (int) ($page + 1) ?>&<?= http_build_query(array_filter($filters)) ?>"
                               class="px-3 py-1.5 rounded-lg border border-slate-200 bg-white hover:bg-slate-100 font-semibold transition">Next &rarr;</a>
                        <?php endif; ?>
                    </div>
                </div>
            <?php endif; ?>
        <?php endif; ?>
    </div>
</div>
