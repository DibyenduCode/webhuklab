<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-6">
    <!-- Header -->
    <div class="mb-6 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
        <div>
            <h1 class="text-2xl font-extrabold text-slate-900 tracking-tight">Outbound HTTP Tester</h1>
            <p class="text-xs sm:text-sm text-slate-500 mt-0.5">Send HTTP requests to n8n webhook nodes or external endpoints with SSRF protection.</p>
        </div>
        <div class="flex items-center gap-2">
            <a href="<?= \App\Core\View::escape($appUrl) ?>/integrations/n8n" class="text-xs font-semibold text-blue-600 hover:text-blue-800 px-3 py-1.5 rounded-lg border border-blue-200 bg-blue-50/50 hover:bg-blue-50 transition flex items-center gap-1.5">
                <span class="w-2 h-2 rounded-full bg-blue-600"></span>
                n8n Testing Guide &rarr;
            </a>
            <a href="<?= \App\Core\View::escape($appUrl) ?>/history" class="text-xs font-semibold text-slate-600 hover:text-slate-900 px-3 py-1.5 rounded-lg border border-slate-300 bg-white hover:bg-slate-50 transition">
                &larr; View Request History
            </a>
        </div>
    </div>

    <!-- Main Workspace Container -->
    <div class="space-y-6">
        <!-- Top Bar: Method + URL + Send Button -->
        <div class="bg-white p-4 rounded-2xl border border-slate-200 shadow-xs">
            <form id="requestForm" onsubmit="executeRequest(event)" class="flex flex-col sm:flex-row items-stretch sm:items-center gap-2">
                <input type="hidden" name="_csrf" id="csrfToken" value="<?= \App\Core\View::escape($csrfToken) ?>">

                <!-- Method Selector -->
                <select id="requestMethod" class="font-mono text-sm font-bold bg-slate-100 border border-slate-300 rounded-xl px-3 py-2.5 focus:ring-2 focus:ring-blue-500 focus:outline-none">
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
                           class="w-full font-mono text-sm px-4 py-2.5 border border-slate-300 rounded-xl focus:ring-2 focus:ring-blue-500 focus:outline-none shadow-xs">
                </div>

                <!-- Send Action Button -->
                <button type="submit" id="sendBtn"
                        class="px-6 py-2.5 bg-blue-600 hover:bg-blue-700 text-white font-semibold text-sm rounded-xl shadow-xs transition flex items-center justify-center gap-2 min-w-[120px]">
                    <span id="btnText">Send</span>
                    <svg id="btnSpinner" class="w-4 h-4 animate-spin hidden" fill="none" viewBox="0 0 24 24">
                        <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                        <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8H4z"></path>
                    </svg>
                </button>
            </form>
        </div>

        <!-- Request Configuration Workspace -->
        <div class="bg-white rounded-2xl border border-slate-200 shadow-xs overflow-hidden">
            <!-- Tabs -->
            <div class="border-b border-slate-200 bg-slate-50 px-4 flex gap-6 text-xs font-semibold">
                <button type="button" onclick="switchReqTab('params')" id="tab-btn-params" class="py-3 border-b-2 border-transparent text-slate-500 hover:text-slate-800 transition">
                    Params
                </button>
                <button type="button" onclick="switchReqTab('headers')" id="tab-btn-headers" class="py-3 border-b-2 border-transparent text-slate-500 hover:text-slate-800 transition">
                    Headers
                </button>
                <button type="button" onclick="switchReqTab('body')" id="tab-btn-body" class="py-3 border-b-2 border-blue-600 text-blue-600 font-bold transition">
                    Body
                </button>
                <button type="button" onclick="switchReqTab('auth')" id="tab-btn-auth" class="py-3 border-b-2 border-transparent text-slate-500 hover:text-slate-800 transition">
                    Auth
                </button>
            </div>

            <!-- Tab 1: Params -->
            <div id="tab-content-params" class="p-4 hidden space-y-3">
                <div class="flex justify-between items-center mb-2">
                    <span class="text-xs font-semibold text-slate-600 uppercase">Query Parameters</span>
                    <button type="button" onclick="addParamRow()" class="text-xs text-blue-600 font-semibold hover:underline">+ Add Param</button>
                </div>
                <div id="paramRows" class="space-y-2">
                    <div class="flex items-center gap-2 param-row">
                        <input type="text" placeholder="Key" class="param-key text-xs font-mono px-3 py-1.5 border border-slate-300 rounded-lg w-1/3">
                        <input type="text" placeholder="Value" class="param-val text-xs font-mono px-3 py-1.5 border border-slate-300 rounded-lg flex-1">
                        <button type="button" onclick="this.closest('.param-row').remove()" class="text-slate-400 hover:text-red-500 text-sm px-2">&times;</button>
                    </div>
                </div>
            </div>

            <!-- Tab 2: Headers -->
            <div id="tab-content-headers" class="p-4 hidden space-y-3">
                <div class="flex justify-between items-center mb-2">
                    <span class="text-xs font-semibold text-slate-600 uppercase">Custom Headers</span>
                    <button type="button" onclick="addHeaderRow()" class="text-xs text-blue-600 font-semibold hover:underline">+ Add Header</button>
                </div>
                <div id="headerRows" class="space-y-2">
                    <div class="flex items-center gap-2 header-row">
                        <input type="text" placeholder="Header Name" value="Content-Type" class="header-key text-xs font-mono px-3 py-1.5 border border-slate-300 rounded-lg w-1/3">
                        <input type="text" placeholder="Header Value" value="application/json" class="header-val text-xs font-mono px-3 py-1.5 border border-slate-300 rounded-lg flex-1">
                        <button type="button" onclick="this.closest('.header-row').remove()" class="text-slate-400 hover:text-red-500 text-sm px-2">&times;</button>
                    </div>
                </div>
            </div>

            <!-- Tab 3: Body -->
            <div id="tab-content-body" class="p-4 space-y-3">
                <div class="flex items-center gap-4 text-xs font-medium text-slate-700">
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
                    <textarea id="requestBodyText" rows="6" placeholder='{"event": "test", "source": "WebhookLab"}'
                              class="w-full font-mono text-xs p-3 border border-slate-300 rounded-xl focus:ring-2 focus:ring-blue-500 focus:outline-none">{
  "event": "user.signup",
  "data": {
    "user_id": 101,
    "email": "test@webhooklab.dev"
  }
}</textarea>
                </div>
            </div>

            <!-- Tab 4: Auth -->
            <div id="tab-content-auth" class="p-4 hidden space-y-4 max-w-lg">
                <div>
                    <label class="block text-xs font-semibold text-slate-700 uppercase mb-1">Authorization Mode</label>
                    <select id="authType" onchange="toggleAuthFields(this.value)" class="text-xs px-3 py-2 border border-slate-300 rounded-lg w-full">
                        <option value="none">No Auth</option>
                        <option value="bearer">Bearer Token</option>
                        <option value="basic">Basic Auth (Username / Password)</option>
                    </select>
                </div>

                <div id="bearerAuthFields" class="hidden">
                    <label class="block text-xs font-semibold text-slate-700 uppercase mb-1">Bearer Token</label>
                    <input type="password" id="bearerToken" placeholder="Paste bearer token"
                           class="w-full text-xs font-mono px-3 py-2 border border-slate-300 rounded-lg">
                </div>

                <div id="basicAuthFields" class="hidden space-y-2">
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 uppercase mb-1">Username</label>
                        <input type="text" id="basicUser" placeholder="Username" class="w-full text-xs font-mono px-3 py-2 border border-slate-300 rounded-lg">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 uppercase mb-1">Password</label>
                        <input type="password" id="basicPass" placeholder="Password" class="w-full text-xs font-mono px-3 py-2 border border-slate-300 rounded-lg">
                    </div>
                </div>
            </div>
        </div>

        <!-- Response Inspector Panel -->
        <div class="bg-white rounded-2xl border border-slate-200 shadow-xs overflow-hidden">
            <div class="border-b border-slate-200 bg-slate-50 px-6 py-3 flex flex-wrap items-center justify-between gap-3">
                <div class="flex items-center gap-3">
                    <h3 class="text-sm font-bold text-slate-900">Response Inspector</h3>
                    <!-- Status Badge -->
                    <span id="resStatusBadge" class="hidden px-2.5 py-0.5 rounded-full text-xs font-mono font-bold"></span>
                    <!-- Duration Badge -->
                    <span id="resDurationBadge" class="hidden text-xs text-slate-500 font-mono"></span>
                    <!-- Size Badge -->
                    <span id="resSizeBadge" class="hidden text-xs text-slate-500 font-mono"></span>
                </div>

                <!-- Response Tabs & Copy -->
                <div class="flex items-center gap-3">
                    <div id="resTabs" class="hidden flex gap-2 text-xs font-semibold">
                        <button type="button" onclick="switchResTab('pretty')" id="res-tab-pretty" class="px-2.5 py-1 rounded bg-blue-100 text-blue-800">Pretty</button>
                        <button type="button" onclick="switchResTab('raw')" id="res-tab-raw" class="px-2.5 py-1 rounded text-slate-600 hover:bg-slate-200">Raw</button>
                        <button type="button" onclick="switchResTab('headers')" id="res-tab-headers" class="px-2.5 py-1 rounded text-slate-600 hover:bg-slate-200">Headers</button>
                    </div>
                    <button type="button" id="copyBtn" onclick="copyResponseBody()" class="hidden text-xs text-slate-600 hover:text-slate-900 px-2 py-1 border border-slate-200 rounded bg-white">
                        Copy Body
                    </button>
                </div>
            </div>

            <!-- Response Content Container -->
            <div class="p-6">
                <!-- Idle / Empty State -->
                <div id="resEmptyState" class="py-12 text-center text-slate-400 text-sm">
                    <svg class="w-8 h-8 mx-auto mb-2 opacity-40" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z"></path>
                    </svg>
                    Enter a target URL above and click <strong>Send</strong> to inspect the real-time response.
                </div>

                <!-- Error Alert Box -->
                <div id="resErrorBox" class="hidden mb-4 p-4 rounded-xl bg-red-50 border border-red-200 text-red-800 text-xs">
                    <div class="flex items-center gap-2 font-bold mb-1">
                        <span id="resErrorCode">TRANSPORT_ERROR</span>
                    </div>
                    <p id="resErrorMessage"></p>
                </div>

                <!-- n8n Contextual Tip Box -->
                <div id="n8nTipBox" class="hidden mb-4 p-3 rounded-xl bg-blue-50 border border-blue-200 text-blue-900 text-xs flex items-center justify-between gap-2">
                    <div class="flex items-center gap-2">
                        <span class="w-5 h-5 rounded-full bg-blue-600 text-white font-bold flex items-center justify-center text-[10px]">i</span>
                        <span id="n8nTipText">Testing an n8n webhook? Click <strong>"Listen for test event"</strong> in your n8n editor before sending.</span>
                    </div>
                    <a href="<?= \App\Core\View::escape($appUrl) ?>/integrations/n8n" class="underline font-bold text-blue-700 hover:text-blue-900 shrink-0">
                        Troubleshooting Matrix &rarr;
                    </a>
                </div>

                <!-- View: Pretty JSON -->
                <div id="resViewPretty" class="hidden">
                    <pre id="resPrettyCode" class="font-mono text-xs bg-slate-900 text-slate-100 p-4 rounded-xl overflow-x-auto max-h-[500px]"></pre>
                </div>

                <!-- View: Raw Text -->
                <div id="resViewRaw" class="hidden">
                    <pre id="resRawCode" class="font-mono text-xs bg-slate-50 text-slate-800 p-4 border border-slate-200 rounded-xl overflow-x-auto max-h-[500px] whitespace-pre-wrap"></pre>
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
            btn.className = 'px-2.5 py-1 rounded text-slate-600 hover:bg-slate-200';
        });
        document.getElementById('resView' + capitalize(tab)).classList.remove('hidden');
        document.getElementById('res-tab-' + tab).className = 'px-2.5 py-1 rounded bg-blue-100 text-blue-800 font-bold';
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
            <input type="text" placeholder="Key" class="param-key text-xs font-mono px-3 py-1.5 border border-slate-300 rounded-lg w-1/3">
            <input type="text" placeholder="Value" class="param-val text-xs font-mono px-3 py-1.5 border border-slate-300 rounded-lg flex-1">
            <button type="button" onclick="this.closest('.param-row').remove()" class="text-slate-400 hover:text-red-500 text-sm px-2">&times;</button>
        `;
        document.getElementById('paramRows').appendChild(div);
    }

    function addHeaderRow() {
        const div = document.createElement('div');
        div.className = 'flex items-center gap-2 header-row';
        div.innerHTML = `
            <input type="text" placeholder="Header Name" class="header-key text-xs font-mono px-3 py-1.5 border border-slate-300 rounded-lg w-1/3">
            <input type="text" placeholder="Header Value" class="header-val text-xs font-mono px-3 py-1.5 border border-slate-300 rounded-lg flex-1">
            <button type="button" onclick="this.closest('.header-row').remove()" class="text-slate-400 hover:text-red-500 text-sm px-2">&times;</button>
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
        btnText.textContent = 'Sending...';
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
            btnText.textContent = 'Send';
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
            statusBadge.className = 'px-2.5 py-0.5 rounded-full text-xs font-mono font-bold bg-red-100 text-red-800';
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
            statusBadge.className = 'px-2.5 py-0.5 rounded-full text-xs font-mono font-bold bg-red-100 text-red-800';
            statusBadge.textContent = data.transport_error_code;

            durationBadge.classList.remove('hidden');
            durationBadge.textContent = data.duration_ms + ' ms';
            resTabs.classList.add('hidden');
            copyBtn.classList.add('hidden');
            return;
        }

        // Target HTTP Response (2xx, 4xx, 5xx)
        errorBox.classList.add('hidden');
        const tipBox = document.getElementById('n8nTipBox');
        if (st === 404 || st === 405) {
            tipBox.classList.remove('hidden');
        } else {
            tipBox.classList.add('hidden');
        }

        statusBadge.classList.remove('hidden');
        const st = data.http_status;
        if (st < 300) {
            statusBadge.className = 'px-2.5 py-0.5 rounded-full text-xs font-mono font-bold bg-emerald-100 text-emerald-800';
        } else if (st < 500) {
            statusBadge.className = 'px-2.5 py-0.5 rounded-full text-xs font-mono font-bold bg-amber-100 text-amber-800';
        } else {
            statusBadge.className = 'px-2.5 py-0.5 rounded-full text-xs font-mono font-bold bg-red-100 text-red-800';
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
            tdK.className = 'py-1.5 px-3 font-semibold text-slate-700 w-1/3';
            tdK.textContent = k;
            const tdV = document.createElement('td');
            tdV.className = 'py-1.5 px-3 text-slate-600 break-all';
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
</script>
