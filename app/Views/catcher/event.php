<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
    <!-- Header -->
    <div class="mb-6 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <div class="flex items-center gap-3">
                <span class="px-2.5 py-1 rounded font-mono font-bold text-xs <?= $event['method'] === 'POST' ? 'bg-emerald-100 text-emerald-800' : 'bg-blue-100 text-blue-800' ?>">
                    <?= \App\Core\View::escape($event['method']) ?>
                </span>
                <h1 class="text-xl font-extrabold text-slate-900 tracking-tight font-mono">
                    Captured Event #<?= (int) $event['id'] ?>
                </h1>
            </div>
            <p class="text-xs text-slate-500 mt-1">
                From Catcher: <a href="<?= \App\Core\View::escape($appUrl) ?>/catchers/<?= (int) $catcher['id'] ?>" class="text-blue-600 hover:underline font-semibold"><?= \App\Core\View::escape($catcher['name']) ?></a>
                &bull; Received at <?= \App\Core\View::escape($event['received_at']) ?> UTC
            </p>
        </div>

        <div class="flex items-center gap-2">
            <a href="<?= \App\Core\View::escape($appUrl) ?>/catchers/<?= (int) $catcher['id'] ?>" class="px-3.5 py-2 text-xs font-semibold text-slate-700 bg-white border border-slate-300 rounded-xl hover:bg-slate-50 transition">
                &larr; Back to Catcher
            </a>
            <form action="<?= \App\Core\View::escape($appUrl) ?>/catchers/<?= (int) $catcher['id'] ?>/events/<?= (int) $event['id'] ?>/delete" method="POST" class="inline" onsubmit="return confirm('Delete this captured event?');">
                <input type="hidden" name="_csrf" value="<?= \App\Core\View::escape($csrfToken) ?>">
                <button type="submit" class="px-3.5 py-2 text-xs font-semibold text-red-600 bg-red-50 border border-red-200 rounded-xl hover:bg-red-100 transition">
                    Delete Event
                </button>
            </form>
        </div>
    </div>

    <!-- Metadata Card -->
    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 mb-8">
        <div class="bg-white p-4 rounded-xl border border-slate-200 shadow-xs">
            <span class="text-xs font-semibold text-slate-400 uppercase">Content-Type</span>
            <p class="font-mono text-xs font-bold text-slate-800 mt-1"><?= \App\Core\View::escape($event['content_type'] ?? 'none') ?></p>
        </div>
        <div class="bg-white p-4 rounded-xl border border-slate-200 shadow-xs">
            <span class="text-xs font-semibold text-slate-400 uppercase">Payload Size</span>
            <p class="font-mono text-xs font-bold text-slate-800 mt-1"><?= number_format((float) ($event['body_size_bytes'] / 1024), 2) ?> KB</p>
        </div>
        <div class="bg-white p-4 rounded-xl border border-slate-200 shadow-xs">
            <span class="text-xs font-semibold text-slate-400 uppercase">Source Identifier (Hash)</span>
            <p class="font-mono text-xs text-slate-600 truncate mt-1" title="<?= \App\Core\View::escape($event['source_ip_hash'] ?? '') ?>">
                <?= \App\Core\View::escape(substr((string) ($event['source_ip_hash'] ?? ''), 0, 16)) ?>...
            </p>
        </div>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-2 gap-8">
        <!-- 1. Headers & Query Parameters -->
        <div class="space-y-6">
            <!-- Headers Card -->
            <div class="bg-white rounded-2xl border border-slate-200 shadow-xs overflow-hidden">
                <div class="px-6 py-4 border-b border-slate-200 bg-slate-50">
                    <h3 class="text-xs font-bold text-slate-700 uppercase tracking-wider">Inbound Headers</h3>
                </div>
                <div class="p-6">
                    <?php if (empty($event['headers_parsed'])): ?>
                        <p class="text-xs text-slate-400 italic">No headers recorded.</p>
                    <?php else: ?>
                        <table class="w-full text-xs font-mono border border-slate-200 rounded-xl overflow-hidden">
                            <tbody class="divide-y divide-slate-100">
                                <?php foreach ($event['headers_parsed'] as $k => $v): ?>
                                    <tr>
                                        <td class="py-1.5 px-3 font-semibold text-slate-700 w-1/3"><?= \App\Core\View::escape($k) ?></td>
                                        <td class="py-1.5 px-3 text-slate-600 break-all"><?= \App\Core\View::escape($v) ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Query Parameters Card -->
            <div class="bg-white rounded-2xl border border-slate-200 shadow-xs overflow-hidden">
                <div class="px-6 py-4 border-b border-slate-200 bg-slate-50">
                    <h3 class="text-xs font-bold text-slate-700 uppercase tracking-wider">Query Parameters</h3>
                </div>
                <div class="p-6">
                    <?php if (empty($event['query_parsed'])): ?>
                        <p class="text-xs text-slate-400 italic">No query parameters sent in URL.</p>
                    <?php else: ?>
                        <table class="w-full text-xs font-mono border border-slate-200 rounded-xl overflow-hidden">
                            <tbody class="divide-y divide-slate-100">
                                <?php foreach ($event['query_parsed'] as $k => $v): ?>
                                    <tr>
                                        <td class="py-1.5 px-3 font-semibold text-slate-700 w-1/3"><?= \App\Core\View::escape($k) ?></td>
                                        <td class="py-1.5 px-3 text-slate-600 break-all"><?= \App\Core\View::escape(is_array($v) ? json_encode($v) : $v) ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <!-- 2. Payload Body Column -->
        <div class="bg-white rounded-2xl border border-slate-200 shadow-xs overflow-hidden flex flex-col">
            <div class="px-6 py-4 border-b border-slate-200 bg-slate-50 flex items-center justify-between">
                <h3 class="text-xs font-bold text-slate-700 uppercase tracking-wider">Payload Body</h3>
                <button type="button" onclick="copyEventBody()" id="copyEventBodyBtn" class="text-xs text-slate-600 hover:text-slate-900 px-2.5 py-1 bg-white border border-slate-200 rounded-lg">
                    Copy Body
                </button>
            </div>
            <div class="p-6 flex-1 flex flex-col">
                <?php
                    $rawBody = (string) ($event['body'] ?? '');
                    $decoded = json_decode($rawBody, true);
                    $isJson = (json_last_error() === JSON_ERROR_NONE && (is_array($decoded) || is_object($decoded)));
                    $formattedBody = $isJson ? json_encode($decoded, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) : $rawBody;
                ?>

                <?php if ($rawBody === ''): ?>
                    <p class="text-xs text-slate-400 italic">Empty payload body received.</p>
                <?php else: ?>
                    <pre id="eventRawBody" class="font-mono text-xs bg-slate-900 text-slate-100 p-4 rounded-xl overflow-x-auto flex-1 max-h-[500px] whitespace-pre-wrap"><?= \App\Core\View::escape($formattedBody) ?></pre>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<script>
    function copyEventBody() {
        const bodyText = <?= json_encode($rawBody) ?>;
        navigator.clipboard.writeText(bodyText).then(() => {
            const btn = document.getElementById('copyEventBodyBtn');
            btn.textContent = 'Copied!';
            setTimeout(() => { btn.textContent = 'Copy Body'; }, 2000);
        });
    }
</script>
