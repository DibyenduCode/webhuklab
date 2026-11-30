<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-16">
    <div class="text-center max-w-3xl mx-auto">
        <div class="flex justify-center mb-8">
            <img src="<?= \App\Core\View::escape($appUrl) ?>/assets/images/logo.png" alt="WebhookLab" class="h-14 sm:h-16 w-auto object-contain">
        </div>
        <h1 class="text-4xl sm:text-5xl font-extrabold text-slate-900 tracking-tight">
            Build, Send, Capture, & Inspect <span class="text-blue-600">Webhooks</span>
        </h1>
        <p class="mt-4 text-lg text-slate-600">
            A developer-focused, 100% free utility designed for n8n automation builders and API engineers. Test outbound HTTP requests with SSRF guards and capture incoming webhooks with unguessable endpoints.
        </p>

        <div class="mt-8 flex justify-center gap-4">
            <a href="<?= \App\Core\View::escape($appUrl) ?>/register" class="px-6 py-3 rounded-lg bg-blue-600 hover:bg-blue-700 text-white font-semibold shadow-md transition">
                Create Free Account
            </a>
            <a href="<?= \App\Core\View::escape($appUrl) ?>/login" class="px-6 py-3 rounded-lg bg-white hover:bg-slate-50 text-slate-700 font-semibold border border-slate-300 shadow-sm transition">
                Sign In
            </a>
        </div>
    </div>

    <div class="mt-16 grid grid-cols-1 md:grid-cols-3 gap-8">
        <div class="bg-white p-6 rounded-xl border border-slate-200 shadow-sm">
            <div class="w-10 h-10 rounded-lg bg-blue-100 text-blue-600 flex items-center justify-center font-bold mb-4">
                &rarr;
            </div>
            <h3 class="text-lg font-bold text-slate-900 mb-2">Outbound HTTP Tester</h3>
            <p class="text-slate-600 text-sm">Send GET, POST, PUT, PATCH, DELETE requests with custom headers, query params, and JSON/Raw payloads. Inspect latency, size, status, and formatted responses.</p>
        </div>

        <div class="bg-white p-6 rounded-xl border border-slate-200 shadow-sm">
            <div class="w-10 h-10 rounded-lg bg-emerald-100 text-emerald-600 flex items-center justify-center font-bold mb-4">
                &larr;
            </div>
            <h3 class="text-lg font-bold text-slate-900 mb-2">Inbound Webhook Catcher</h3>
            <p class="text-slate-600 text-sm">Generate unique, unguessable webhook endpoints to inspect incoming calls from n8n or any third-party service in real time with complete payload isolation.</p>
        </div>

        <div class="bg-white p-6 rounded-xl border border-slate-200 shadow-sm">
            <div class="w-10 h-10 rounded-lg bg-purple-100 text-purple-600 flex items-center justify-center font-bold mb-4">
                &#x2630;
            </div>
            <h3 class="text-lg font-bold text-slate-900 mb-2">Permanent History & Replay</h3>
            <p class="text-slate-600 text-sm">Keep full historical records of your requests and events permanently until you choose to delete them. Replay requests instantly to reproduce bugs.</p>
        </div>
    </div>
</div>
