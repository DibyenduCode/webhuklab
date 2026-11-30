<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
    <!-- Header -->
    <div class="mb-6 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <div class="flex items-center gap-3">
                <span class="px-2.5 py-1 rounded font-mono font-bold text-xs <?= $record['method'] === 'GET' ? 'bg-blue-100 text-blue-800' : ($record['method'] === 'POST' ? 'bg-emerald-100 text-emerald-800' : 'bg-amber-100 text-amber-800') ?>">
                    <?= \App\Core\View::escape($record['method']) ?>
                </span>
                <h1 class="text-xl font-extrabold text-slate-900 tracking-tight font-mono truncate max-w-xl">
                    <?= \App\Core\View::escape($record['request_url_redacted']) ?>
                </h1>
            </div>
            <p class="text-xs text-slate-500 mt-1">Recorded on <?= \App\Core\View::escape($record['created_at']) ?> UTC &bull; Record ID #<?= (int) $record['id'] ?></p>
        </div>
        <div class="flex items-center gap-2">
            <a href="<?= \App\Core\View::escape($appUrl) ?>/history" class="px-3.5 py-2 text-xs font-semibold text-slate-700 bg-white border border-slate-300 rounded-xl hover:bg-slate-50 transition">
                &larr; Back to History
            </a>
            <form action="<?= \App\Core\View::escape($appUrl) ?>/history/<?= (int) $record['id'] ?>/delete" method="POST" class="inline" onsubmit="return confirm('Permanently delete this record?');">
                <input type="hidden" name="_csrf" value="<?= \App\Core\View::escape($csrfToken) ?>">
                <button type="submit" class="px-3.5 py-2 text-xs font-semibold text-red-600 bg-red-50 border border-red-200 rounded-xl hover:bg-red-100 transition">
                    Delete
                </button>
            </form>
        </div>
    </div>

    <!-- Two-Column Inspector Grid -->
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-8">
        <!-- 1. Request Column -->
        <div class="bg-white rounded-2xl border border-slate-200 shadow-xs overflow-hidden flex flex-col">
            <div class="bg-slate-50 px-6 py-4 border-b border-slate-200 flex items-center justify-between">
                <h2 class="text-sm font-bold text-slate-900 uppercase tracking-wider">Outbound Request</h2>
                <span class="text-xs text-slate-400 font-mono"><?= \App\Core\View::escape($record['target_host']) ?></span>
            </div>

            <div class="p-6 space-y-6 flex-1">
                <!-- Request Headers -->
                <div>
                    <h3 class="text-xs font-bold text-slate-500 uppercase tracking-wider mb-2">Request Headers</h3>
                    <?php if (empty($record['request_headers_parsed'])): ?>
                        <p class="text-xs text-slate-400 italic">No custom request headers sent.</p>
                    <?php else: ?>
                        <table class="w-full text-xs font-mono border border-slate-200 rounded-xl overflow-hidden">
                            <tbody class="divide-y divide-slate-100">
                                <?php foreach ($record['request_headers_parsed'] as $h): ?>
                                    <tr>
                                        <td class="py-1.5 px-3 font-semibold text-slate-700 w-1/3"><?= \App\Core\View::escape($h['key'] ?? '') ?></td>
                                        <td class="py-1.5 px-3 text-slate-600 break-all"><?= \App\Core\View::escape($h['value'] ?? '') ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    <?php endif; ?>
                </div>

                <!-- Request Body -->
                <div>
                    <h3 class="text-xs font-bold text-slate-500 uppercase tracking-wider mb-2">Request Body</h3>
                    <?php if (empty($record['request_body_redacted'])): ?>
                        <p class="text-xs text-slate-400 italic">No request payload sent.</p>
                    <?php else: ?>
                        <pre class="font-mono text-xs bg-slate-50 border border-slate-200 p-4 rounded-xl overflow-x-auto max-h-80 whitespace-pre-wrap"><?= \App\Core\View::escape($record['request_body_redacted']) ?></pre>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <!-- 2. Response Column -->
        <div class="bg-white rounded-2xl border border-slate-200 shadow-xs overflow-hidden flex flex-col">
            <div class="bg-slate-50 px-6 py-4 border-b border-slate-200 flex items-center justify-between">
                <h2 class="text-sm font-bold text-slate-900 uppercase tracking-wider">Target Response</h2>
                <div class="flex items-center gap-2">
                    <?php if ($record['response_status']): ?>
                        <span class="px-2.5 py-0.5 rounded-full text-xs font-mono font-bold <?= $record['response_status'] < 300 ? 'bg-emerald-100 text-emerald-800' : ($record['response_status'] < 500 ? 'bg-amber-100 text-amber-800' : 'bg-red-100 text-red-800') ?>">
                            HTTP <?= (int) $record['response_status'] ?>
                        </span>
                    <?php else: ?>
                        <span class="px-2.5 py-0.5 rounded-full text-xs font-mono font-bold bg-red-100 text-red-800">
                            <?= \App\Core\View::escape($record['error_code'] ?? 'TRANSPORT_ERROR') ?>
                        </span>
                    <?php endif; ?>
                    <span class="text-xs text-slate-500 font-mono"><?= $record['response_time_ms'] !== null ? (int)$record['response_time_ms'] . ' ms' : '' ?></span>
                </div>
            </div>

            <div class="p-6 space-y-6 flex-1">
                <?php if ($record['error_message_safe']): ?>
                    <div class="p-4 bg-red-50 border border-red-200 rounded-xl text-xs text-red-800">
                        <strong>Transport Error:</strong> <?= \App\Core\View::escape($record['error_message_safe']) ?>
                    </div>
                <?php endif; ?>

                <!-- Response Headers -->
                <div>
                    <h3 class="text-xs font-bold text-slate-500 uppercase tracking-wider mb-2">Response Headers</h3>
                    <?php if (empty($record['response_headers_parsed'])): ?>
                        <p class="text-xs text-slate-400 italic">No response headers captured.</p>
                    <?php else: ?>
                        <table class="w-full text-xs font-mono border border-slate-200 rounded-xl overflow-hidden max-h-48 overflow-y-auto block">
                            <tbody class="divide-y divide-slate-100 w-full table">
                                <?php foreach ($record['response_headers_parsed'] as $k => $v): ?>
                                    <tr>
                                        <td class="py-1 px-3 font-semibold text-slate-700 w-1/3"><?= \App\Core\View::escape($k) ?></td>
                                        <td class="py-1 px-3 text-slate-600 break-all"><?= \App\Core\View::escape($v) ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    <?php endif; ?>
                </div>

                <!-- Response Body -->
                <div>
                    <h3 class="text-xs font-bold text-slate-500 uppercase tracking-wider mb-2">Response Body</h3>
                    <?php if (empty($record['response_body'])): ?>
                        <p class="text-xs text-slate-400 italic">Empty response body returned.</p>
                    <?php else: ?>
                        <pre class="font-mono text-xs bg-slate-900 text-slate-100 p-4 rounded-xl overflow-x-auto max-h-80 whitespace-pre-wrap"><?= \App\Core\View::escape($record['response_body']) ?></pre>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>
