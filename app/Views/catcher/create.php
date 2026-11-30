<div class="max-w-2xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
    <div class="mb-6">
        <h1 class="text-2xl font-extrabold text-slate-900 tracking-tight">Create Webhook Catcher</h1>
        <p class="text-xs sm:text-sm text-slate-500 mt-1">Configure your new unguessable webhook listener endpoint.</p>
    </div>

    <?php if (!empty($errors['create'])): ?>
        <div class="mb-4 p-3 bg-red-50 border border-red-200 text-red-700 text-xs rounded-xl">
            <?= \App\Core\View::escape($errors['create'][0]) ?>
        </div>
    <?php endif; ?>

    <div class="bg-white p-6 sm:p-8 rounded-2xl border border-slate-200 shadow-xs">
        <form action="<?= \App\Core\View::escape($appUrl) ?>/catchers" method="POST" class="space-y-6">
            <input type="hidden" name="_csrf" value="<?= \App\Core\View::escape($csrfToken) ?>">

            <!-- Catcher Name -->
            <div>
                <label for="name" class="block text-xs font-semibold text-slate-700 uppercase mb-1">Catcher Name</label>
                <input type="text" id="name" name="name" required placeholder="e.g. n8n Order Webhook Listener"
                       class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm focus:ring-2 focus:ring-blue-500 focus:outline-none">
            </div>

            <!-- Allowed HTTP Methods -->
            <div>
                <label class="block text-xs font-semibold text-slate-700 uppercase mb-2">Allowed HTTP Methods</label>
                <div class="flex flex-wrap gap-4 text-xs font-mono">
                    <label class="flex items-center gap-1.5 cursor-pointer">
                        <input type="checkbox" name="methods[]" value="POST" checked class="rounded border-slate-300 text-blue-600"> POST
                    </label>
                    <label class="flex items-center gap-1.5 cursor-pointer">
                        <input type="checkbox" name="methods[]" value="GET" checked class="rounded border-slate-300 text-blue-600"> GET
                    </label>
                    <label class="flex items-center gap-1.5 cursor-pointer">
                        <input type="checkbox" name="methods[]" value="PUT" class="rounded border-slate-300 text-blue-600"> PUT
                    </label>
                    <label class="flex items-center gap-1.5 cursor-pointer">
                        <input type="checkbox" name="methods[]" value="PATCH" class="rounded border-slate-300 text-blue-600"> PATCH
                    </label>
                    <label class="flex items-center gap-1.5 cursor-pointer">
                        <input type="checkbox" name="methods[]" value="DELETE" class="rounded border-slate-300 text-blue-600"> DELETE
                    </label>
                </div>
            </div>

            <!-- Configured Response Status -->
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label for="response_status" class="block text-xs font-semibold text-slate-700 uppercase mb-1">Response HTTP Status</label>
                    <select id="response_status" name="response_status" class="w-full px-3 py-2 border border-slate-300 rounded-lg text-xs bg-white">
                        <option value="200" selected>200 OK</option>
                        <option value="201">201 Created</option>
                        <option value="202">202 Accepted</option>
                        <option value="204">204 No Content</option>
                    </select>
                </div>

                <div>
                    <label for="content_type" class="block text-xs font-semibold text-slate-700 uppercase mb-1">Content-Type</label>
                    <input type="text" id="content_type" name="content_type" value="application/json"
                           class="w-full px-3 py-2 border border-slate-300 rounded-lg text-xs font-mono">
                </div>
            </div>

            <!-- Configured Response Body -->
            <div>
                <label for="response_body" class="block text-xs font-semibold text-slate-700 uppercase mb-1">Response Body Returned to Sender</label>
                <textarea id="response_body" name="response_body" rows="3"
                          class="w-full font-mono text-xs p-3 border border-slate-300 rounded-xl focus:ring-2 focus:ring-blue-500 focus:outline-none">{"success":true,"message":"Webhook received"}</textarea>
            </div>

            <div class="flex items-center justify-end gap-3 pt-2">
                <a href="<?= \App\Core\View::escape($appUrl) ?>/catchers" class="px-4 py-2 border border-slate-300 text-slate-700 text-xs font-semibold rounded-lg hover:bg-slate-50 transition">
                    Cancel
                </a>
                <button type="submit" class="px-5 py-2 bg-blue-600 hover:bg-blue-700 text-white text-xs font-semibold rounded-lg shadow-xs transition">
                    Generate Catcher URL &rarr;
                </button>
            </div>
        </form>
    </div>
</div>
