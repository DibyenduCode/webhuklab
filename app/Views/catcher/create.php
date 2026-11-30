<div class="max-w-2xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
    <div class="mb-6 border-b border-slate-200/80 pb-4">
        <div class="flex items-center gap-2 mb-1">
            <span class="inline-flex items-center px-2 py-0.5 rounded text-[10px] font-mono font-bold uppercase tracking-wider bg-purple-50 text-purple-700 border border-purple-200">
                Inbound Listener
            </span>
        </div>
        <h1 class="text-2xl font-black text-slate-900 tracking-tight">Create Webhook Catcher</h1>
        <p class="text-xs sm:text-sm text-slate-500 mt-1">Configure your new unguessable webhook listener endpoint.</p>
    </div>

    <?php if (!empty($errors['create'])): ?>
        <div class="mb-6 p-4 bg-rose-50 border border-rose-200 text-rose-800 text-xs rounded-xl flex items-center gap-2">
            <svg class="w-4 h-4 text-rose-600 shrink-0" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zM8.707 7.293a1 1 0 00-1.414 1.414L8.586 10l-1.293 1.293a1 1 0 101.414 1.414L10 11.414l1.293 1.293a1 1 0 001.414-1.414L11.414 10l1.293-1.293a1 1 0 00-1.414-1.414L10 8.586 8.707 7.293z" clip-rule="evenodd"></path></svg>
            <span><?= \App\Core\View::escape($errors['create'][0]) ?></span>
        </div>
    <?php endif; ?>

    <div class="card-lift bg-white p-6 sm:p-8 rounded-2xl border border-slate-200/90 shadow-xs">
        <form action="<?= \App\Core\View::escape($appUrl) ?>/catchers" method="POST" class="space-y-6">
            <input type="hidden" name="_csrf" value="<?= \App\Core\View::escape($csrfToken) ?>">

            <!-- Catcher Name -->
            <div>
                <label for="name" class="block text-[11px] font-mono font-bold text-slate-700 uppercase tracking-wider mb-1.5">Catcher Name</label>
                <input type="text" id="name" name="name" required placeholder="e.g. n8n Order Webhook Listener"
                       class="w-full px-3.5 py-2.5 border border-slate-300 rounded-xl text-sm focus:ring-2 focus:ring-blue-500 focus:border-blue-500 focus:outline-none transition-all placeholder:text-slate-400">
                <p class="text-[11px] text-slate-400 mt-1">A human-readable label to identify this listener endpoint in your dashboard.</p>
            </div>

            <!-- Allowed HTTP Methods -->
            <div>
                <label class="block text-[11px] font-mono font-bold text-slate-700 uppercase tracking-wider mb-2">Allowed HTTP Methods</label>
                <div class="flex flex-wrap gap-2.5 text-xs font-mono">
                    <label class="inline-flex items-center gap-2 px-3 py-1.5 rounded-lg border border-slate-200 bg-slate-50 hover:bg-slate-100 cursor-pointer transition select-none">
                        <input type="checkbox" name="methods[]" value="POST" checked class="rounded border-slate-300 text-blue-600 focus:ring-0">
                        <span class="font-bold text-emerald-700">POST</span>
                    </label>
                    <label class="inline-flex items-center gap-2 px-3 py-1.5 rounded-lg border border-slate-200 bg-slate-50 hover:bg-slate-100 cursor-pointer transition select-none">
                        <input type="checkbox" name="methods[]" value="GET" checked class="rounded border-slate-300 text-blue-600 focus:ring-0">
                        <span class="font-bold text-blue-700">GET</span>
                    </label>
                    <label class="inline-flex items-center gap-2 px-3 py-1.5 rounded-lg border border-slate-200 bg-slate-50 hover:bg-slate-100 cursor-pointer transition select-none">
                        <input type="checkbox" name="methods[]" value="PUT" class="rounded border-slate-300 text-blue-600 focus:ring-0">
                        <span class="font-bold text-amber-700">PUT</span>
                    </label>
                    <label class="inline-flex items-center gap-2 px-3 py-1.5 rounded-lg border border-slate-200 bg-slate-50 hover:bg-slate-100 cursor-pointer transition select-none">
                        <input type="checkbox" name="methods[]" value="PATCH" class="rounded border-slate-300 text-blue-600 focus:ring-0">
                        <span class="font-bold text-indigo-700">PATCH</span>
                    </label>
                    <label class="inline-flex items-center gap-2 px-3 py-1.5 rounded-lg border border-slate-200 bg-slate-50 hover:bg-slate-100 cursor-pointer transition select-none">
                        <input type="checkbox" name="methods[]" value="DELETE" class="rounded border-slate-300 text-blue-600 focus:ring-0">
                        <span class="font-bold text-rose-700">DELETE</span>
                    </label>
                </div>
            </div>

            <!-- Configured Response Status -->
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label for="response_status" class="block text-[11px] font-mono font-bold text-slate-700 uppercase tracking-wider mb-1.5">Response HTTP Status</label>
                    <select id="response_status" name="response_status" class="w-full px-3.5 py-2.5 border border-slate-300 rounded-xl text-xs font-mono bg-white focus:ring-2 focus:ring-blue-500 focus:outline-none transition">
                        <option value="200" selected>200 OK</option>
                        <option value="201">201 Created</option>
                        <option value="202">202 Accepted</option>
                        <option value="204">204 No Content</option>
                    </select>
                </div>

                <div>
                    <label for="content_type" class="block text-[11px] font-mono font-bold text-slate-700 uppercase tracking-wider mb-1.5">Content-Type</label>
                    <input type="text" id="content_type" name="content_type" value="application/json"
                           class="w-full px-3.5 py-2.5 border border-slate-300 rounded-xl text-xs font-mono focus:ring-2 focus:ring-blue-500 focus:outline-none transition">
                </div>
            </div>

            <!-- Configured Response Body -->
            <div>
                <label for="response_body" class="block text-[11px] font-mono font-bold text-slate-700 uppercase tracking-wider mb-1.5">Response Body Returned to Sender</label>
                <div class="relative rounded-xl overflow-hidden border border-slate-800/20 bg-slate-900 shadow-inner">
                    <div class="px-4 py-1.5 bg-slate-950/80 border-b border-slate-800 flex items-center justify-between text-[11px] font-mono text-slate-400">
                        <div class="flex items-center gap-1.5">
                            <span class="w-2 h-2 rounded-full bg-emerald-500"></span>
                            <span>mock-response.json</span>
                        </div>
                        <span class="text-[10px] text-slate-500">RAW PAYLOAD</span>
                    </div>
                    <textarea id="response_body" name="response_body" rows="3"
                              class="w-full font-mono text-xs p-3.5 bg-slate-900 text-emerald-400 border-0 focus:ring-0 focus:outline-none resize-y">{"success":true,"message":"Webhook received"}</textarea>
                </div>
            </div>

            <div class="flex items-center justify-end gap-3 pt-4 border-t border-slate-100">
                <a href="<?= \App\Core\View::escape($appUrl) ?>/catchers" class="btn-press px-4 py-2 border border-slate-300 text-slate-700 text-xs font-semibold rounded-xl hover:bg-slate-50 transition">
                    Cancel
                </a>
                <button type="submit" class="btn-press px-5 py-2 bg-blue-600 hover:bg-blue-700 text-white text-xs font-semibold rounded-xl shadow-xs transition">
                    Generate Catcher URL &rarr;
                </button>
            </div>
        </form>
    </div>
</div>
