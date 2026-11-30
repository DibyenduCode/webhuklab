<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
    <!-- Breadcrumb & Header -->
    <div class="mb-6 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <div class="flex items-center gap-3">
                <?php
                    $mClass = match($record['method'] ?? 'GET') {
                        'GET' => 'bg-emerald-50 text-emerald-700 border-emerald-200/60',
                        'POST' => 'bg-blue-50 text-blue-700 border-blue-200/60',
                        'PUT' => 'bg-amber-50 text-amber-700 border-amber-200/60',
                        'DELETE' => 'bg-rose-50 text-rose-700 border-rose-200/60',
                        'PATCH' => 'bg-purple-50 text-purple-700 border-purple-200/60',
                        default => 'bg-slate-100 text-slate-700 border-slate-200',
                    };
                ?>
                <span class="px-2.5 py-1 rounded font-mono font-bold text-xs border <?= $mClass ?>">
                    <?= \App\Core\View::escape($record['method']) ?>
                </span>
                <h1 class="text-lg sm:text-xl font-bold text-slate-900 tracking-tight font-mono truncate max-w-xl">
                    <?= \App\Core\View::escape($record['request_url_redacted']) ?>
                </h1>
            </div>
            <p class="text-xs text-slate-500 mt-1 font-mono">Recorded at <?= \App\Core\View::escape($record['created_at']) ?> UTC &bull; History ID #<?= (int) $record['id'] ?></p>
        </div>
        <div class="flex items-center gap-2">
            <a href="<?= \App\Core\View::escape($appUrl) ?>/history" class="px-3.5 py-2 text-xs font-semibold text-slate-700 bg-white border border-slate-300 rounded-xl hover:bg-slate-50 transition btn-press">
                &larr; Back to History
            </a>
            <form action="<?= \App\Core\View::escape($appUrl) ?>/history/<?= (int) $record['id'] ?>/delete" method="POST" class="inline" onsubmit="return confirm('Permanently delete this record?');">
                <input type="hidden" name="_csrf" value="<?= \App\Core\View::escape($csrfToken) ?>">
                <button type="submit" class="px-3.5 py-2 text-xs font-semibold text-rose-600 bg-rose-50 border border-rose-200 rounded-xl hover:bg-rose-100 transition btn-press">
                    Delete
                </button>
            </form>
        </div>
    </div>

    <!-- Two-Column Inspector Grid -->
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-8">
        <!-- 1. Request Column -->
        <div class="bg-white rounded-2xl border border-slate-200/80 shadow-xs overflow-hidden flex flex-col">
            <div class="bg-slate-50/80 px-6 py-4 border-b border-slate-200 flex items-center justify-between">
                <div class="flex items-center gap-2">
                    <span class="w-2 h-2 rounded-full bg-blue-600"></span>
                    <h2 class="text-xs font-bold text-slate-900 uppercase tracking-wider font-mono">Outbound Request</h2>
                </div>
                <span class="text-xs text-slate-500 font-mono"><?= \App\Core\View::escape($record['target_host']) ?></span>
            </div>

            <div class="p-6 space-y-6 flex-1">
                <!-- Request Headers -->
                <div>
                    <h3 class="text-[11px] font-bold text-slate-400 uppercase tracking-wider font-mono mb-2">Request Headers</h3>
                    <?php if (empty($record['request_headers_parsed'])): ?>
                        <p class="text-xs text-slate-400 italic">No custom request headers sent.</p>
                    <?php else: ?>
                        <table class="w-full text-xs font-mono border border-slate-200 rounded-xl overflow-hidden">
                            <tbody class="divide-y divide-slate-100">
                                <?php foreach ($record['request_headers_parsed'] as $h): ?>
                                    <tr class="hover:bg-slate-50">
                                        <td class="py-2 px-3.5 font-bold text-slate-700 w-1/3"><?= \App\Core\View::escape($h['key'] ?? '') ?></td>
                                        <td class="py-2 px-3.5 text-slate-600 break-all"><?= \App\Core\View::escape($h['value'] ?? '') ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    <?php endif; ?>
                </div>

                <!-- Request Body -->
                <div>
                    <h3 class="text-[11px] font-bold text-slate-400 uppercase tracking-wider font-mono mb-2">Request Body</h3>
                    <?php if (empty($record['request_body_redacted'])): ?>
                        <p class="text-xs text-slate-400 italic">No request payload sent.</p>
                    <?php else: ?>
                        <pre class="font-mono text-xs bg-slate-900 text-slate-200 p-4 rounded-xl overflow-x-auto max-h-80 whitespace-pre-wrap border border-slate-800 leading-relaxed"><?= \App\Core\View::escape($record['request_body_redacted']) ?></pre>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <!-- 2. Response Column -->
        <div class="bg-white rounded-2xl border border-slate-200/80 shadow-xs overflow-hidden flex flex-col">
            <div class="bg-slate-50/80 px-6 py-4 border-b border-slate-200 flex items-center justify-between">
                <div class="flex items-center gap-2">
                    <span class="w-2 h-2 rounded-full bg-emerald-600"></span>
                    <h2 class="text-xs font-bold text-slate-900 uppercase tracking-wider font-mono">Target Response</h2>
                </div>
                <div class="flex items-center gap-2 font-mono">
                    <?php if ($record['response_status']): ?>
                        <?php
                            $stClass = match(true) {
                                $record['response_status'] < 300 => 'bg-emerald-50 text-emerald-700 border-emerald-200/60',
                                $record['response_status'] < 500 => 'bg-amber-50 text-amber-700 border-amber-200/60',
                                default => 'bg-rose-50 text-rose-700 border-rose-200/60',
                            };
                        ?>
                        <span class="px-2 py-0.5 rounded text-[11px] font-bold border <?= $stClass ?>">
                            HTTP <?= (int) $record['response_status'] ?>
                        </span>
                    <?php else: ?>
                        <span class="px-2 py-0.5 rounded text-[11px] font-bold bg-rose-50 text-rose-700 border border-rose-200/60">
                            <?= \App\Core\View::escape($record['error_code'] ?? 'TRANSPORT_ERROR') ?>
                        </span>
                    <?php endif; ?>
                    <span class="text-xs text-slate-500 font-mono"><?= $record['response_time_ms'] !== null ? (int)$record['response_time_ms'] . ' ms' : '' ?></span>
                </div>
            </div>

            <div class="p-6 space-y-6 flex-1">
                <?php if ($record['error_message_safe']): ?>
                    <div class="p-4 bg-rose-50 border border-rose-200 rounded-xl text-xs text-rose-800 font-mono">
                        <strong>Transport Error:</strong> <?= \App\Core\View::escape($record['error_message_safe']) ?>
                    </div>
                <?php endif; ?>

                <!-- Response Headers -->
                <div>
                    <h3 class="text-[11px] font-bold text-slate-400 uppercase tracking-wider font-mono mb-2">Response Headers</h3>
                    <?php if (empty($record['response_headers_parsed'])): ?>
                        <p class="text-xs text-slate-400 italic">No response headers captured.</p>
                    <?php else: ?>
                        <table class="w-full text-xs font-mono border border-slate-200 rounded-xl overflow-hidden max-h-48 overflow-y-auto block">
                            <tbody class="divide-y divide-slate-100 w-full table">
                                <?php foreach ($record['response_headers_parsed'] as $k => $v): ?>
                                    <tr class="hover:bg-slate-50">
                                        <td class="py-1.5 px-3.5 font-bold text-slate-700 w-1/3"><?= \App\Core\View::escape($k) ?></td>
                                        <td class="py-1.5 px-3.5 text-slate-600 break-all"><?= \App\Core\View::escape($v) ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    <?php endif; ?>
                </div>

                <!-- Response Body -->
                <div>
                    <h3 class="text-[11px] font-bold text-slate-400 uppercase tracking-wider font-mono mb-2">Response Body</h3>
                    <?php if (empty($record['response_body'])): ?>
                        <p class="text-xs text-slate-400 italic">Empty response body returned.</p>
                    <?php else: ?>
                        <pre class="font-mono text-xs bg-slate-950 text-emerald-400 p-4 rounded-xl overflow-x-auto max-h-80 whitespace-pre-wrap border border-slate-800 leading-relaxed"><?= \App\Core\View::escape($record['response_body']) ?></pre>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>
