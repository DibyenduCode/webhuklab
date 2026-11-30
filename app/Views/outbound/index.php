<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
    <!-- Header -->
    <div class="mb-6 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <div class="flex items-center gap-2.5">
                <h1 class="text-2xl font-black text-slate-900 tracking-tight">Outbound HTTP Tester</h1>
                <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded text-[10px] font-mono font-bold bg-emerald-50 text-emerald-700 border border-emerald-200">
                    <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span>
                    SSRF SHIELD ACTIVE
                </span>
            </div>
            <p class="text-xs sm:text-sm text-slate-500 mt-1 font-mono">
                Execute authenticated HTTP calls with strict DNS pinning, SSRF guards, and secret redaction.
            </p>
        </div>
        <div class="flex items-center gap-2">
            <a href="<?= \App\Core\View::escape($appUrl) ?>/integrations/n8n" class="text-xs font-semibold text-blue-700 hover:text-blue-900 px-3.5 py-2 rounded-xl border border-blue-200 bg-blue-50/70 hover:bg-blue-100/70 transition flex items-center gap-1.5 btn-press">
                <span class="w-2 h-2 rounded-full bg-blue-600"></span>
                n8n Testing Guide &rarr;
            </a>
            <a href="<?= \App\Core\View::escape($appUrl) ?>/history" class="text-xs font-semibold text-slate-600 hover:text-slate-900 px-3.5 py-2 rounded-xl border border-slate-200 bg-white hover:bg-slate-50 transition btn-press">
                &larr; View History
            </a>
        </div>
    </div>

    <!-- Quick Presets -->
    <div class="mb-4 flex items-center gap-2 overflow-x-auto pb-1 text-xs">
        <span class="text-slate-400 font-mono text-[11px] uppercase tracking-wider shrink-0 font-bold">Presets:</span>
        <button type="button" onclick="loadPreset('httpbin-post')" class="px-2.5 py-1 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-700 font-mono transition text-[11px] shrink-0 btn-press">
            httpbin POST
        </button>
        <button type="button" onclick="loadPreset('httpbin-get')" class="px-2.5 py-1 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-700 font-mono transition text-[11px] shrink-0 btn-press">
            httpbin GET
        </button>
        <button type="button" onclick="loadPreset('stripe-refund')" class="px-2.5 py-1 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-700 font-mono transition text-[11px] shrink-0 btn-press">
            Stripe API Mock
        </button>
        <button type="button" onclick="loadPreset('n8n-target')" class="px-2.5 py-1 rounded-lg bg-blue-50 hover:bg-blue-100 text-blue-700 border border-blue-200/60 font-mono transition text-[11px] shrink-0 btn-press">
            n8n Webhook Node
        </button>
    </div>

    <!-- Main Workspace Container -->
    <div class="space-y-6">
        <!-- Top Bar: Method + URL + Send Button -->
        <div class="bg-white p-3 sm:p-4 rounded-2xl border border-slate-200/80 shadow-xs">
            <form id="requestForm" onsubmit="executeRequest(event)" class="flex flex-col sm:flex-row items-stretch sm:items-center gap-2.5">
                <input type="hidden" name="_csrf" id="csrfToken" value="<?= \App\Core\View::escape($csrfToken) ?>">

                <!-- Method Selector -->
                <select id="requestMethod" onchange="updateMethodColor(this.value)" class="font-mono text-xs sm:text-sm font-bold bg-blue-50 text-blue-700 border border-blue-200 rounded-xl px-3.5 py-2.5 focus:ring-2 focus:ring-blue-500 focus:outline-none transition">
                    <option value="GET">GET</option>
                    <option value="POST" selected>POST</option>
                    <option value="PUT">PUT</option>
                    <option value="PATCH">PATCH</option>
                    <option value="DELETE">DELETE</option>
                    <option value="HEAD">HEAD</option>
                    <option value="OPTIONS">OPTIONS</option>
                </select>

                <!-- URL Input -->
                <div class="flex-1 relative">
                    <input type="url" id="requestUrl" required placeholder="https://webhook.site/test or n8n webhook URL"
                           value="https://httpbin.org/post"
                           class="w-full font-mono text-xs sm:text-sm px-4 py-2.5 border border-slate-300 rounded-xl focus:ring-2 focus:ring-blue-500 focus:outline-none shadow-xs text-slate-900">
                </div>

                <!-- Send Action Button -->
                <button type="submit" id="sendBtn"
                        class="px-7 py-2.5 bg-blue-600 hover:bg-blue-700 text-white font-bold text-xs sm:text-sm rounded-xl shadow-xs transition flex items-center justify-center gap-2 min-w-[130px] btn-press">
                    <span id="btnText">Execute Request</span>
                    <svg id="btnSpinner" class="w-4 h-4 animate-spin hidden" fill="none" viewBox="0 0 24 24">
                        <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                        <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8H4z"></path>
                    </svg>
                </button>
            </form>
        </div>

        <!-- Request Configuration Workspace -->
        <div class="bg-white rounded-2xl border border-slate-200/80 shadow-xs overflow-hidden">
            <!-- Tabs -->
            <div class="border-b border-slate-200 bg-slate-50/80 px-4 flex gap-6 text-xs font-semibold">
                <button type="button" onclick="switchReqTab('params')" id="tab-btn-params" class="py-3.5 border-b-2 border-transparent text-slate-500 hover:text-slate-800 transition">
                    Query Params
                </button>
                <button type="button" onclick="switchReqTab('headers')" id="tab-btn-headers" class="py-3.5 border-b-2 border-transparent text-slate-500 hover:text-slate-800 transition">
                    Headers
                </button>
                <button type="button" onclick="switchReqTab('body')" id="tab-btn-body" class="py-3.5 border-b-2 border-blue-600 text-blue-600 font-bold transition">
                    Request Body
                </button>
                <button type="button" onclick="switchReqTab('auth')" id="tab-btn-auth" class="py-3.5 border-b-2 border-transparent text-slate-500 hover:text-slate-800 transition">
                    Authentication
                </button>
            </div>

            <!-- Tab 1: Params -->
            <div id="tab-content-params" class="p-5 hidden space-y-3">
                <div class="flex justify-between items-center mb-2">
                    <span class="text-xs font-bold text-slate-400 uppercase tracking-wider font-mono">Query Parameters</span>
                    <button type="button" onclick="addParamRow()" class="text-xs text-blue-600 font-bold hover:underline transition">+ Add Parameter</button>
                </div>
                <div id="paramRows" class="space-y-2">
                    <div class="flex items-center gap-2 param-row">
                        <input type="text" placeholder="Key" class="param-key text-xs font-mono px-3.5 py-2 border border-slate-300 rounded-lg w-1/3 focus:ring-2 focus:ring-blue-500">
                        <input type="text" placeholder="Value" class="param-val text-xs font-mono px-3.5 py-2 border border-slate-300 rounded-lg flex-1 focus:ring-2 focus:ring-blue-500">
                        <button type="button" onclick="this.closest('.param-row').remove()" class="text-slate-400 hover:text-red-500 text-base px-2">&times;</button>
                    </div>
                </div>
            </div>

            <!-- Tab 2: Headers -->
            <div id="tab-content-headers" class="p-5 hidden space-y-3">
                <div class="flex justify-between items-center mb-2">
                    <span class="text-xs font-bold text-slate-400 uppercase tracking-wider font-mono">Custom Headers</span>
                    <button type="button" onclick="addHeaderRow()" class="text-xs text-blue-600 font-bold hover:underline transition">+ Add Header</button>
                </div>
                <div id="headerRows" class="space-y-2">
                    <div class="flex items-center gap-2 header-row">
                        <input type="text" placeholder="Header Name" value="Content-Type" class="header-key text-xs font-mono px-3.5 py-2 border border-slate-300 rounded-lg w-1/3 focus:ring-2 focus:ring-blue-500">
                        <input type="text" placeholder="Header Value" value="application/json" class="header-val text-xs font-mono px-3.5 py-2 border border-slate-300 rounded-lg flex-1 focus:ring-2 focus:ring-blue-500">
                        <button type="button" onclick="this.closest('.header-row').remove()" class="text-slate-400 hover:text-red-500 text-base px-2">&times;</button>
                    </div>
                </div>
            </div>

            <!-- Tab 3: Body -->
            <div id="tab-content-body" class="p-5 space-y-4">
                <div class="flex items-center gap-4 text-xs font-semibold text-slate-700 border-b border-slate-100 pb-3">
                    <label class="flex items-center gap-1.5 cursor-pointer">
                        <input type="radio" name="body_type" value="none" onchange="toggleBodyInput(this.value)"> None
                    </label>
                    <label class="flex items-center gap-1.5 cursor-pointer">
                        <input type="radio" name="body_type" value="json" checked onchange="toggleBodyInput(this.value)"> JSON
                    </label>
                    <label class="flex items-center gap-1.5 cursor-pointer">
                        <input type="radio" name="body_type" value="raw" onchange="toggleBodyInput(this.value)"> Raw Text
                    </label>
                    <label class="flex items-center gap-1.5 cursor-pointer">
                        <input type="radio" name="body_type" value="x-www-form-urlencoded" onchange="toggleBodyInput(this.value)"> URL Encoded
                    </label>
                </div>

                <div id="bodyInputContainer">
                    <textarea id="requestBodyText" rows="7" placeholder='{"event": "test", "source": "WebhookLab"}'
                              class="w-full font-mono text-xs p-4 bg-slate-900 text-slate-100 border border-slate-800 rounded-xl focus:ring-2 focus:ring-blue-500 focus:outline-none">{
  "event": "user.signup",
  "data": {
    "user_id": 101,
    "email": "test@webhooklab.dev",
    "tier": "developer"
  }
}</textarea>
                </div>
            </div>

            <!-- Tab 4: Auth -->
            <div id="tab-content-auth" class="p-5 hidden space-y-4 max-w-lg">
                <div>
                    <label class="block text-xs font-bold text-slate-400 uppercase tracking-wider font-mono mb-1">Authorization Mode</label>
                    <select id="authType" onchange="toggleAuthFields(this.value)" class="text-xs px-3.5 py-2.5 border border-slate-300 rounded-xl w-full bg-white font-mono">
                        <option value="none">No Auth</option>
                        <option value="bearer">Bearer Token</option>
                        <option value="basic">Basic Auth (Username / Password)</option>
                    </select>
                </div>

                <div id="bearerAuthFields" class="hidden">
                    <label class="block text-xs font-bold text-slate-400 uppercase tracking-wider font-mono mb-1">Bearer Token (Masked on Save)</label>
                    <input type="password" id="bearerToken" placeholder="Paste bearer token"
                           class="w-full text-xs font-mono px-3.5 py-2 border border-slate-300 rounded-xl">
                </div>

                <div id="basicAuthFields" class="hidden space-y-3">
                    <div>
                        <label class="block text-xs font-bold text-slate-400 uppercase tracking-wider font-mono mb-1">Username</label>
                        <input type="text" id="basicUser" placeholder="Username" class="w-full text-xs font-mono px-3.5 py-2 border border-slate-300 rounded-xl">
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-slate-400 uppercase tracking-wider font-mono mb-1">Password</label>
                        <input type="password" id="basicPass" placeholder="Password" class="w-full text-xs font-mono px-3.5 py-2 border border-slate-300 rounded-xl">
                    </div>
                </div>
            </div>
        </div>

        <!-- Response Inspector Panel -->
        <div class="bg-white rounded-2xl border border-slate-200/80 shadow-xs overflow-hidden">
            <div class="border-b border-slate-200 bg-slate-50 px-6 py-3.5 flex flex-wrap items-center justify-between gap-3">
                <div class="flex items-center gap-3">
                    <h3 class="text-xs font-bold text-slate-900 uppercase tracking-wider font-mono">Response Inspector</h3>
                    <!-- Status Badge -->
                    <span id="resStatusBadge" class="hidden px-2.5 py-0.5 rounded text-[11px] font-mono font-bold"></span>
                    <!-- Duration Badge -->
                    <span id="resDurationBadge" class="hidden px-2 py-0.5 rounded text-[11px] font-mono bg-slate-100 text-slate-700 border border-slate-200"></span>
                    <!-- Size Badge -->
                    <span id="resSizeBadge" class="hidden px-2 py-0.5 rounded text-[11px] font-mono bg-slate-100 text-slate-700 border border-slate-200"></span>
                </div>

                <!-- Response Tabs & Copy -->
                <div class="flex items-center gap-2">
                    <div id="resTabs" class="hidden flex gap-1 text-xs font-semibold font-mono">
                        <button type="button" onclick="switchResTab('pretty')" id="res-tab-pretty" class="px-2.5 py-1 rounded-lg bg-blue-100 text-blue-800 font-bold">Pretty</button>
                        <button type="button" onclick="switchResTab('raw')" id="res-tab-raw" class="px-2.5 py-1 rounded-lg text-slate-600 hover:bg-slate-200">Raw</button>
                        <button type="button" onclick="switchResTab('headers')" id="res-tab-headers" class="px-2.5 py-1 rounded-lg text-slate-600 hover:bg-slate-200">Headers</button>
                    </div>
                    <button type="button" id="copyBtn" onclick="copyResponseBody()" class="hidden text-xs text-slate-700 hover:text-slate-900 px-3 py-1 border border-slate-200 rounded-lg bg-white shadow-xs font-mono transition btn-press">
                        Copy Body
                    </button>
                </div>
            </div>

            <!-- Response Content Container -->
            <div class="p-6">
                <!-- Idle / Empty State -->
                <div id="resEmptyState" class="py-14 text-center text-slate-400 text-xs">
                    <svg class="w-10 h-10 mx-auto mb-3 opacity-30 text-slate-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z"></path>
                    </svg>
                    <p class="font-bold text-slate-600 text-sm">Waiting for execution</p>
                    <p class="mt-1 text-slate-400">Configure your target endpoint above and click <strong>Execute Request</strong>.</p>
                </div>

                <!-- Error Alert Box -->
                <div id="resErrorBox" class="hidden mb-4 p-4 rounded-xl bg-red-50 border border-red-200 text-red-800 text-xs">
                    <div class="flex items-center gap-2 font-bold mb-1 font-mono">
                        <span id="resErrorCode">TRANSPORT_ERROR</span>
                    </div>
                    <p id="resErrorMessage" class="font-sans"></p>
                </div>

                <!-- n8n Contextual Tip Box -->
                <div id="n8nTipBox" class="hidden mb-4 p-3.5 rounded-xl bg-blue-50 border border-blue-200 text-blue-900 text-xs flex items-center justify-between gap-2">
                    <div class="flex items-center gap-2.5">
                        <span class="w-5 h-5 rounded-full bg-blue-600 text-white font-bold flex items-center justify-center text-[10px]">i</span>
                        <span id="n8nTipText">Testing an n8n webhook node? Click <strong>"Listen for test event"</strong> on canvas before sending.</span>
                    </div>
                    <a href="<?= \App\Core\View::escape($appUrl) ?>/integrations/n8n" class="underline font-bold text-blue-700 hover:text-blue-900 shrink-0">
                        Troubleshooting Matrix &rarr;
                    </a>
                </div>

                <!-- View: Pretty JSON -->
                <div id="resViewPretty" class="hidden">
                    <pre id="resPrettyCode" class="font-mono text-xs bg-slate-950 text-emerald-400 p-5 rounded-xl overflow-x-auto max-h-[500px] border border-slate-800 leading-relaxed"></pre>
                </div>

                <!-- View: Raw Text -->
                <div id="resViewRaw" class="hidden">
                    <pre id="resRawCode" class="font-mono text-xs bg-slate-900 text-slate-200 p-5 rounded-xl overflow-x-auto max-h-[500px] border border-slate-800 whitespace-pre-wrap leading-relaxed"></pre>
                </div>

                <!-- View: Response Headers -->
                <div id="resViewHeaders" class="hidden">
                    <table class="w-full text-xs font-mono border border-slate-200 rounded-xl overflow-hidden">
                        <tbody id="resHeadersTbody" class="divide-y divide-slate-200"></tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
    let activeRawBody = '';
    let activePrettyBody = '';

    function updateMethodColor(method) {
        const sel = document.getElementById('requestMethod');
        sel.className = 'font-mono text-xs sm:text-sm font-bold border rounded-xl px-3.5 py-2.5 focus:ring-2 focus:ring-blue-500 focus:outline-none transition ';
        switch(method) {
            case 'GET': sel.className += 'bg-emerald-50 text-emerald-700 border-emerald-200'; break;
            case 'POST': sel.className += 'bg-blue-50 text-blue-700 border-blue-200'; break;
            case 'PUT': sel.className += 'bg-amber-50 text-amber-700 border-amber-200'; break;
            case 'DELETE': sel.className += 'bg-rose-50 text-rose-700 border-rose-200'; break;
            case 'PATCH': sel.className += 'bg-purple-50 text-purple-700 border-purple-200'; break;
            default: sel.className += 'bg-slate-100 text-slate-700 border-slate-300';
        }
    }

    function loadPreset(preset) {
        const method = document.getElementById('requestMethod');
        const url = document.getElementById('requestUrl');
        const body = document.getElementById('requestBodyText');

        if (preset === 'httpbin-post') {
            method.value = 'POST';
            url.value = 'https://httpbin.org/post';
            body.value = JSON.stringify({ event: 'test.event', tool: 'WebhookLab', timestamp: new Date().toISOString() }, null, 2);
        } else if (preset === 'httpbin-get') {
            method.value = 'GET';
            url.value = 'https://httpbin.org/get';
            switchReqTab('params');
        } else if (preset === 'stripe-refund') {
            method.value = 'POST';
            url.value = 'https://httpbin.org/post?ref=stripe_refund_mock';
            body.value = JSON.stringify({ charge: 'ch_3N9rK...', amount: 2500, reason: 'requested_by_customer' }, null, 2);
        } else if (preset === 'n8n-target') {
            method.value = 'POST';
            url.value = 'https://your-n8n-instance.com/webhook-test/unique-id';
            body.value = JSON.stringify({ lead_id: 402, email: 'alex@example.com', status: 'verified' }, null, 2);
        }
        updateMethodColor(method.value);
    }

    function switchReqTab(tab) {
        ['params', 'headers', 'body', 'auth'].forEach(t => {
            document.getElementById('tab-content-' + t).classList.add('hidden');
            const btn = document.getElementById('tab-btn-' + t);
            btn.classList.remove('border-blue-600', 'text-blue-600', 'font-bold');
            btn.classList.add('border-transparent', 'text-slate-500');
        });
        document.getElementById('tab-content-' + tab).classList.remove('hidden');
        const activeBtn = document.getElementById('tab-btn-' + tab);
        activeBtn.classList.add('border-blue-600', 'text-blue-600', 'font-bold');
        activeBtn.classList.remove('border-transparent', 'text-slate-500');
    }

    function switchResTab(tab) {
        ['pretty', 'raw', 'headers'].forEach(t => {
            document.getElementById('resView' + capitalize(t)).classList.add('hidden');
            const btn = document.getElementById('res-tab-' + t);
            btn.className = 'px-2.5 py-1 rounded-lg text-slate-600 hover:bg-slate-200 transition';
        });
        document.getElementById('resView' + capitalize(tab)).classList.remove('hidden');
        document.getElementById('res-tab-' + tab).className = 'px-2.5 py-1 rounded-lg bg-blue-100 text-blue-800 font-bold transition';
    }

    function capitalize(s) {
        return s.charAt(0).toUpperCase() + s.slice(1);
    }

    function toggleBodyInput(val) {
        const container = document.getElementById('bodyInputContainer');
        if (val === 'none') {
            container.classList.add('hidden');
        } else {
            container.classList.remove('hidden');
        }
    }

    function toggleAuthFields(val) {
        document.getElementById('bearerAuthFields').classList.toggle('hidden', val !== 'bearer');
        document.getElementById('basicAuthFields').classList.toggle('hidden', val !== 'basic');
    }

    function addParamRow() {
        const div = document.createElement('div');
        div.className = 'flex items-center gap-2 param-row';
        div.innerHTML = `
            <input type="text" placeholder="Key" class="param-key text-xs font-mono px-3.5 py-2 border border-slate-300 rounded-lg w-1/3 focus:ring-2 focus:ring-blue-500">
            <input type="text" placeholder="Value" class="param-val text-xs font-mono px-3.5 py-2 border border-slate-300 rounded-lg flex-1 focus:ring-2 focus:ring-blue-500">
            <button type="button" onclick="this.closest('.param-row').remove()" class="text-slate-400 hover:text-red-500 text-base px-2">&times;</button>
        `;
        document.getElementById('paramRows').appendChild(div);
    }

    function addHeaderRow() {
        const div = document.createElement('div');
        div.className = 'flex items-center gap-2 header-row';
        div.innerHTML = `
            <input type="text" placeholder="Header Name" class="header-key text-xs font-mono px-3.5 py-2 border border-slate-300 rounded-lg w-1/3 focus:ring-2 focus:ring-blue-500">
            <input type="text" placeholder="Header Value" class="header-val text-xs font-mono px-3.5 py-2 border border-slate-300 rounded-lg flex-1 focus:ring-2 focus:ring-blue-500">
            <button type="button" onclick="this.closest('.header-row').remove()" class="text-slate-400 hover:text-red-500 text-base px-2">&times;</button>
        `;
        document.getElementById('headerRows').appendChild(div);
    }

    function copyResponseBody() {
        if (!activeRawBody) return;
        navigator.clipboard.writeText(activeRawBody).then(() => {
            const btn = document.getElementById('copyBtn');
            const original = btn.textContent;
            btn.textContent = 'Copied!';
            setTimeout(() => { btn.textContent = original; }, 2000);
        });
    }

    async function executeRequest(e) {
        e.preventDefault();

        const sendBtn = document.getElementById('sendBtn');
        const btnText = document.getElementById('btnText');
        const btnSpinner = document.getElementById('btnSpinner');

        // Loading state
        sendBtn.disabled = true;
        btnText.textContent = 'Executing...';
        btnSpinner.classList.remove('hidden');

        // Gather Query Params
        const query = [];
        document.querySelectorAll('.param-row').forEach(row => {
            const k = row.querySelector('.param-key').value.trim();
            const v = row.querySelector('.param-val').value.trim();
            if (k) query.push({ key: k, value: v });
        });

        // Gather Headers
        const headers = [];
        document.querySelectorAll('.header-row').forEach(row => {
            const k = row.querySelector('.header-key').value.trim();
            const v = row.querySelector('.header-val').value.trim();
            if (k) headers.push({ key: k, value: v });
        });

        // Gather Body & Auth
        const bodyType = document.querySelector('input[name="body_type"]:checked').value;
        const body = bodyType === 'none' ? null : document.getElementById('requestBodyText').value;

        const authType = document.getElementById('authType').value;
        const auth = { type: authType };
        if (authType === 'bearer') {
            auth.token = document.getElementById('bearerToken').value;
        } else if (authType === 'basic') {
            auth.username = document.getElementById('basicUser').value;
            auth.password = document.getElementById('basicPass').value;
        }

        const payload = {
            url: document.getElementById('requestUrl').value.trim(),
            method: document.getElementById('requestMethod').value,
            query: query,
            headers: headers,
            body_type: bodyType,
            body: body,
            auth: auth,
            _csrf: document.getElementById('csrfToken').value
        };

        try {
            const res = await fetch('<?= \App\Core\View::escape($appUrl) ?>/api/requests/execute', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': document.getElementById('csrfToken').value,
                    'X-Requested-With': 'XMLHttpRequest'
                },
                body: JSON.stringify(payload)
            });

            const data = await res.json();
            renderResponse(data);
        } catch (err) {
            renderResponse({
                success: false,
                error: {
                    code: 'NETWORK_ERROR',
                    message: 'Could not contact WebhookLab API: ' + err.message
                }
            });
        } finally {
            sendBtn.disabled = false;
            btnText.textContent = 'Execute Request';
            btnSpinner.classList.add('hidden');
        }
    }

    function renderResponse(res) {
        document.getElementById('resEmptyState').classList.add('hidden');
        const errorBox = document.getElementById('resErrorBox');
        const statusBadge = document.getElementById('resStatusBadge');
        const durationBadge = document.getElementById('resDurationBadge');
        const sizeBadge = document.getElementById('resSizeBadge');
        const resTabs = document.getElementById('resTabs');
        const copyBtn = document.getElementById('copyBtn');

        if (!res.success) {
            errorBox.classList.remove('hidden');
            document.getElementById('resErrorCode').textContent = res.error?.code || 'ERROR';
            document.getElementById('resErrorMessage').textContent = res.error?.message || 'Execution failed.';

            statusBadge.classList.remove('hidden');
            statusBadge.className = 'px-2.5 py-0.5 rounded text-[11px] font-mono font-bold bg-rose-50 text-rose-700 border border-rose-200';
            statusBadge.textContent = 'FAILED';

            resTabs.classList.add('hidden');
            copyBtn.classList.add('hidden');
            return;
        }

        const data = res.data;

        // Transport Error (e.g. BLOCKED_DESTINATION or DNS_ERROR)
        if (data.transport_error_code) {
            errorBox.classList.remove('hidden');
            document.getElementById('resErrorCode').textContent = data.transport_error_code;
            document.getElementById('resErrorMessage').textContent = data.transport_error_message_safe;

            statusBadge.classList.remove('hidden');
            statusBadge.className = 'px-2.5 py-0.5 rounded text-[11px] font-mono font-bold bg-rose-50 text-rose-700 border border-rose-200';
            statusBadge.textContent = data.transport_error_code;

            durationBadge.classList.remove('hidden');
            durationBadge.textContent = data.duration_ms + ' ms';
            resTabs.classList.add('hidden');
            copyBtn.classList.add('hidden');
            return;
        }

        // Target HTTP Response (2xx, 4xx, 5xx)
        errorBox.classList.add('hidden');
        const st = Number(data.http_status);
        const tipBox = document.getElementById('n8nTipBox');
        if (st === 404 || st === 405) {
            tipBox.classList.remove('hidden');
        } else {
            tipBox.classList.add('hidden');
        }

        statusBadge.classList.remove('hidden');
        if (st < 300) {
            statusBadge.className = 'px-2.5 py-0.5 rounded text-[11px] font-mono font-bold bg-emerald-50 text-emerald-700 border border-emerald-200';
        } else if (st < 500) {
            statusBadge.className = 'px-2.5 py-0.5 rounded text-[11px] font-mono font-bold bg-amber-50 text-amber-700 border border-amber-200';
        } else {
            statusBadge.className = 'px-2.5 py-0.5 rounded text-[11px] font-mono font-bold bg-rose-50 text-rose-700 border border-rose-200';
        }
        statusBadge.textContent = st + ' ' + (data.status_text || '');

        durationBadge.classList.remove('hidden');
        durationBadge.textContent = data.duration_ms + ' ms';

        sizeBadge.classList.remove('hidden');
        sizeBadge.textContent = data.response_size_formatted;

        activeRawBody = data.response_body;
        activePrettyBody = data.response_body_pretty;

        // Render code blocks using safe textContent (prevents XSS)
        document.getElementById('resPrettyCode').textContent = activePrettyBody || '(Empty body)';
        document.getElementById('resRawCode').textContent = activeRawBody || '(Empty body)';

        // Render Headers Table
        const tbody = document.getElementById('resHeadersTbody');
        tbody.innerHTML = '';
        for (const [k, v] of Object.entries(data.response_headers || {})) {
            const tr = document.createElement('tr');
            tr.className = 'hover:bg-slate-50';
            const tdK = document.createElement('td');
            tdK.className = 'py-2 px-3.5 font-bold text-slate-700 w-1/3';
            tdK.textContent = k;
            const tdV = document.createElement('td');
            tdV.className = 'py-2 px-3.5 text-slate-600 break-all';
            tdV.textContent = v;
            tr.appendChild(tdK);
            tr.appendChild(tdV);
            tbody.appendChild(tr);
        }

        resTabs.classList.remove('hidden');
        copyBtn.classList.remove('hidden');

        if (data.json_valid) {
            switchResTab('pretty');
        } else {
            switchResTab('raw');
        }
    }

    // Set initial method color on load
    updateMethodColor(document.getElementById('requestMethod').value);
</script>
