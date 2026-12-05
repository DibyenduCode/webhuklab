<?php
    $isEnabled = !empty($smtp['enabled']);
    $isReady = $isEnabled && !empty($smtp['host']) && !empty($smtp['from_email']);
?>
<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
    <!-- Header -->
    <div class="mb-6 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 border-b border-slate-200/80 pb-6">
        <div>
            <div class="flex items-center gap-2 mb-1.5">
                <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-[10px] font-mono font-bold uppercase tracking-wider bg-purple-50 text-purple-700 border border-purple-200">
                    <span class="w-1.5 h-1.5 rounded-full bg-purple-600"></span>
                    Mail Transport
                </span>
                <span class="text-xs text-slate-400 font-mono">&bull; Welcome, OTP &amp; Password Reset</span>
            </div>
            <h1 class="text-2xl sm:text-3xl font-extrabold text-slate-900 tracking-tight">SMTP &amp; Email Configuration</h1>
            <p class="text-xs sm:text-sm text-slate-500 mt-1">Configure outbound SMTP credentials used for Welcome emails, 6-digit OTPs, and Forgot Password recovery.</p>
        </div>
        <div class="flex items-center gap-2">
            <?php if ($isReady): ?>
                <span class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl text-xs font-mono font-bold bg-emerald-50 text-emerald-800 border border-emerald-200">
                    <span class="w-2 h-2 rounded-full bg-emerald-500 animate-pulse"></span>
                    SMTP Active
                </span>
            <?php else: ?>
                <span class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl text-xs font-mono font-bold bg-slate-100 text-slate-700 border border-slate-200">
                    <span class="w-2 h-2 rounded-full bg-slate-400"></span>
                    SMTP Disabled
                </span>
            <?php endif; ?>
        </div>
    </div>

    <!-- Navigation Tabs -->
    <?php $activeTab = 'smtp'; require __DIR__ . '/_nav.php'; ?>

    <?php if (!empty($successMsg)): ?>
        <div class="mb-6 p-4 bg-emerald-50 border border-emerald-200 text-emerald-800 text-xs sm:text-sm rounded-xl flex items-center gap-2.5">
            <svg class="w-4 h-4 text-emerald-600 shrink-0" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"></path></svg>
            <span><?= \App\Core\View::escape($successMsg) ?></span>
        </div>
    <?php endif; ?>

    <?php if (!empty($errorMsg) || !empty($errors['smtp'])): ?>
        <div class="mb-6 p-4 bg-rose-50 border border-rose-200 text-rose-800 text-xs sm:text-sm rounded-xl flex items-center gap-2.5">
            <svg class="w-4 h-4 text-rose-600 shrink-0" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zM8.707 7.293a1 1 0 00-1.414 1.414L8.586 10l-1.293 1.293a1 1 0 101.414 1.414L10 11.414l1.293 1.293a1 1 0 001.414-1.414L11.414 10l1.293-1.293a1 1 0 00-1.414-1.414L10 8.586 8.707 7.293z" clip-rule="evenodd"></path></svg>
            <span><?= \App\Core\View::escape($errorMsg ?: ($errors['smtp'][0] ?? 'Configuration error')) ?></span>
        </div>
    <?php endif; ?>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-8 items-start">
        <!-- Left: SMTP Setup Form (2 columns) -->
        <div class="lg:col-span-2 space-y-6">
            <!-- Provider Quick Presets -->
            <div class="bg-white p-5 rounded-2xl border border-slate-200/90 shadow-xs">
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 mb-3">
                    <span class="text-[11px] font-mono font-bold text-slate-700 uppercase tracking-wider">Quick Provider Presets</span>
                    <span class="text-[11px] text-slate-400">Auto-fills Host, Port &amp; Encryption</span>
                </div>
                <div class="flex flex-wrap gap-2">
                    <button type="button" data-preset="gmail" class="smtp-preset btn-press px-3 py-1.5 rounded-lg border border-slate-200 bg-slate-50 hover:bg-slate-100 text-xs font-mono font-semibold text-slate-700 transition">Gmail (587 TLS)</button>
                    <button type="button" data-preset="brevo" class="smtp-preset btn-press px-3 py-1.5 rounded-lg border border-slate-200 bg-slate-50 hover:bg-slate-100 text-xs font-mono font-semibold text-slate-700 transition">Brevo (587 TLS)</button>
                    <button type="button" data-preset="resend" class="smtp-preset btn-press px-3 py-1.5 rounded-lg border border-slate-200 bg-slate-50 hover:bg-slate-100 text-xs font-mono font-semibold text-slate-700 transition">Resend (465 SSL)</button>
                    <button type="button" data-preset="mailgun" class="smtp-preset btn-press px-3 py-1.5 rounded-lg border border-slate-200 bg-slate-50 hover:bg-slate-100 text-xs font-mono font-semibold text-slate-700 transition">Mailgun (587 TLS)</button>
                    <button type="button" data-preset="sendgrid" class="smtp-preset btn-press px-3 py-1.5 rounded-lg border border-slate-200 bg-slate-50 hover:bg-slate-100 text-xs font-mono font-semibold text-slate-700 transition">SendGrid (587 TLS)</button>
                    <button type="button" data-preset="mailtrap" class="smtp-preset btn-press px-3 py-1.5 rounded-lg border border-slate-200 bg-slate-50 hover:bg-slate-100 text-xs font-mono font-semibold text-slate-700 transition">Mailtrap (2525 TLS)</button>
                    <button type="button" data-preset="mailpit" class="smtp-preset btn-press px-3 py-1.5 rounded-lg border border-slate-200 bg-slate-50 hover:bg-slate-100 text-xs font-mono font-semibold text-slate-700 transition">Local Mailpit (1025)</button>
                </div>
            </div>

            <!-- Main SMTP Form -->
            <form id="smtpConfigForm" action="<?= \App\Core\View::escape($appUrl) ?>/admin/smtp" method="POST" class="card-lift bg-white p-6 sm:p-8 rounded-2xl border border-slate-200/90 shadow-xs space-y-6">
                <input type="hidden" name="_csrf" value="<?= \App\Core\View::escape($csrfToken) ?>">

                <!-- Master Enable Switch -->
                <div class="flex items-center justify-between p-4 rounded-xl bg-slate-50 border border-slate-200/80">
                    <div>
                        <label for="smtp_enabled" class="text-sm font-bold text-slate-900 cursor-pointer">Enable Outbound SMTP Mailer</label>
                        <p class="text-xs text-slate-500 mt-0.5">When active, WebhookLab sends live Welcome, OTP, and Password Reset emails via this SMTP server.</p>
                    </div>
                    <label class="inline-flex items-center cursor-pointer shrink-0 ml-4">
                        <input type="checkbox" id="smtp_enabled" name="enabled" value="1" <?= !empty($smtp['enabled']) ? 'checked' : '' ?>
                               class="w-5 h-5 rounded border-slate-300 text-purple-600 focus:ring-purple-500">
                    </label>
                </div>

                <!-- Server Connection -->
                <div class="grid grid-cols-1 sm:grid-cols-12 gap-4">
                    <div class="sm:col-span-6">
                        <label for="smtp_host" class="block text-[11px] font-mono font-bold text-slate-700 uppercase tracking-wider mb-1.5">SMTP Host</label>
                        <input type="text" id="smtp_host" name="host" value="<?= \App\Core\View::escape($smtp['host'] ?? '') ?>" placeholder="smtp.gmail.com"
                               class="w-full px-3.5 py-2.5 border border-slate-300 rounded-xl font-mono text-xs sm:text-sm focus:ring-2 focus:ring-purple-500 focus:outline-none transition">
                    </div>

                    <div class="sm:col-span-3">
                        <label for="smtp_port" class="block text-[11px] font-mono font-bold text-slate-700 uppercase tracking-wider mb-1.5">Port</label>
                        <input type="number" id="smtp_port" name="port" min="1" max="65535" value="<?= (int) ($smtp['port'] ?? 587) ?>"
                               class="w-full px-3.5 py-2.5 border border-slate-300 rounded-xl font-mono text-xs sm:text-sm focus:ring-2 focus:ring-purple-500 focus:outline-none transition">
                    </div>

                    <div class="sm:col-span-3">
                        <label for="smtp_encryption" class="block text-[11px] font-mono font-bold text-slate-700 uppercase tracking-wider mb-1.5">Encryption</label>
                        <select id="smtp_encryption" name="encryption" class="w-full px-3.5 py-2.5 border border-slate-300 rounded-xl font-mono text-xs sm:text-sm bg-white focus:ring-2 focus:ring-purple-500 focus:outline-none transition">
                            <option value="tls" <?= ($smtp['encryption'] ?? 'tls') === 'tls' ? 'selected' : '' ?>>TLS (STARTTLS)</option>
                            <option value="ssl" <?= ($smtp['encryption'] ?? '') === 'ssl' ? 'selected' : '' ?>>SSL (SMTPS)</option>
                            <option value="none" <?= ($smtp['encryption'] ?? '') === 'none' ? 'selected' : '' ?>>None (Plain)</option>
                        </select>
                    </div>
                </div>

                <!-- Authentication Credentials -->
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label for="smtp_username" class="block text-[11px] font-mono font-bold text-slate-700 uppercase tracking-wider mb-1.5">SMTP Username</label>
                        <input type="text" id="smtp_username" name="username" autocomplete="off" value="<?= \App\Core\View::escape($smtp['username'] ?? '') ?>" placeholder="you@gmail.com"
                               class="w-full px-3.5 py-2.5 border border-slate-300 rounded-xl font-mono text-xs sm:text-sm focus:ring-2 focus:ring-purple-500 focus:outline-none transition">
                    </div>

                    <div>
                        <div class="flex items-center justify-between mb-1.5">
                            <label for="smtp_password" class="block text-[11px] font-mono font-bold text-slate-700 uppercase tracking-wider">SMTP Password / App Password</label>
                            <?php if (!empty($smtp['has_password'])): ?>
                                <span class="text-[10px] font-mono font-bold text-emerald-700 bg-emerald-50 px-1.5 py-0.5 rounded border border-emerald-200">AES-256 Saved</span>
                            <?php endif; ?>
                        </div>
                        <div class="relative">
                            <input type="password" id="smtp_password" name="password" autocomplete="new-password"
                                   placeholder="<?= !empty($smtp['has_password']) ? '•••••••• (leave blank to keep existing)' : 'Enter SMTP / App Password' ?>"
                                   class="w-full pl-3.5 pr-10 py-2.5 border border-slate-300 rounded-xl font-mono text-xs sm:text-sm focus:ring-2 focus:ring-purple-500 focus:outline-none transition">
                            <?= \App\Core\View::passwordToggleButton('Show SMTP password') ?>
                        </div>
                        <?php if (!empty($smtp['has_password'])): ?>
                            <label class="inline-flex items-center gap-1.5 mt-1.5 text-[11px] text-slate-500 cursor-pointer">
                                <input type="checkbox" name="clear_password" value="1" class="rounded border-slate-300 text-rose-600">
                                <span>Clear saved password</span>
                            </label>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- Sender Identity (Used for Welcome, OTP & Password Reset) -->
                <div class="pt-4 border-t border-slate-100">
                    <h3 class="text-xs font-mono font-bold text-slate-700 uppercase tracking-wider mb-3">Sender Identity (Used for All System Emails)</h3>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label for="smtp_from_email" class="block text-[11px] font-mono font-bold text-slate-700 uppercase tracking-wider mb-1.5">From Email Address</label>
                            <input type="email" id="smtp_from_email" name="from_email" value="<?= \App\Core\View::escape($smtp['from_email'] ?? '') ?>" placeholder="noreply@yourdomain.com"
                                   class="w-full px-3.5 py-2.5 border border-slate-300 rounded-xl font-mono text-xs sm:text-sm focus:ring-2 focus:ring-purple-500 focus:outline-none transition">
                        </div>

                        <div>
                            <label for="smtp_from_name" class="block text-[11px] font-mono font-bold text-slate-700 uppercase tracking-wider mb-1.5">From Display Name</label>
                            <input type="text" id="smtp_from_name" name="from_name" value="<?= \App\Core\View::escape($smtp['from_name'] ?? 'WebhookLab') ?>" placeholder="WebhookLab"
                                   class="w-full px-3.5 py-2.5 border border-slate-300 rounded-xl text-xs sm:text-sm focus:ring-2 focus:ring-purple-500 focus:outline-none transition">
                        </div>
                    </div>
                </div>

                <!-- Automation & Security Toggles -->
                <div class="pt-4 border-t border-slate-100 space-y-3">
                    <h3 class="text-xs font-mono font-bold text-slate-700 uppercase tracking-wider mb-2">Automated Email &amp; OTP Policies</h3>

                    <label class="flex items-start gap-3 p-3 rounded-xl border border-slate-200/80 hover:bg-slate-50/70 cursor-pointer transition">
                        <input type="checkbox" name="send_welcome" value="1" <?= !empty($smtp['send_welcome']) ? 'checked' : '' ?>
                               class="mt-0.5 rounded border-slate-300 text-purple-600 focus:ring-purple-500">
                        <div>
                            <div class="text-xs font-bold text-slate-900">Send Welcome Mail + Verification OTP on Registration</div>
                            <div class="text-[11px] text-slate-500">Automatically welcomes newly registered users and attaches a 6-digit email verification OTP.</div>
                        </div>
                    </label>

                    <label class="flex items-start gap-3 p-3 rounded-xl border border-slate-200/80 hover:bg-slate-50/70 cursor-pointer transition">
                        <input type="checkbox" name="require_verification" value="1" <?= !empty($smtp['require_verification']) ? 'checked' : '' ?>
                               class="mt-0.5 rounded border-slate-300 text-purple-600 focus:ring-purple-500">
                        <div>
                            <div class="text-xs font-bold text-slate-900">Require Email OTP Verification Before Workspace Access</div>
                            <div class="text-[11px] text-slate-500">New non-admin users must enter their 6-digit email OTP before accessing the dashboard.</div>
                        </div>
                    </label>

                    <label class="flex items-start gap-3 p-3 rounded-xl border border-slate-200/80 hover:bg-slate-50/70 cursor-pointer transition">
                        <input type="checkbox" id="smtp_allow_self_signed" name="allow_self_signed" value="1" <?= !empty($smtp['allow_self_signed']) ? 'checked' : '' ?>
                               class="mt-0.5 rounded border-slate-300 text-purple-600 focus:ring-purple-500">
                        <div>
                            <div class="text-xs font-bold text-slate-900">Allow Self-Signed TLS Certificates (Local Dev Only)</div>
                            <div class="text-[11px] text-slate-500">Disable strict peer certificate checks when testing against a local/self-signed relay.</div>
                        </div>
                    </label>
                </div>

                <div class="pt-4 border-t border-slate-100 flex items-center justify-end gap-3">
                    <button type="submit" class="btn-press px-6 py-2.5 bg-purple-600 hover:bg-purple-700 text-white text-xs sm:text-sm font-semibold rounded-xl shadow-xs transition">
                        Save SMTP Configuration
                    </button>
                </div>
            </form>
        </div>

        <!-- Right: Test Dispatch & Active Flows -->
        <div class="space-y-6">
            <!-- Send Test Email Card -->
            <div class="card-lift bg-white p-6 rounded-2xl border border-slate-200/90 shadow-xs">
                <div class="flex items-center justify-between mb-1">
                    <h2 class="text-sm font-bold text-slate-900">Test SMTP Delivery</h2>
                    <span class="text-[10px] font-mono font-bold text-purple-700 bg-purple-50 px-2 py-0.5 rounded border border-purple-200">LIVE PING</span>
                </div>
                <p class="text-xs text-slate-500 mb-4 leading-relaxed">Tests the current form values (even before saving) by sending a verification test email.</p>

                <div class="space-y-3">
                    <div>
                        <label for="test_email" class="block text-[11px] font-mono font-bold text-slate-700 uppercase tracking-wider mb-1">Recipient Email</label>
                        <input type="email" id="test_email" value="<?= \App\Core\View::escape($adminEmail ?? '') ?>" placeholder="you@domain.com"
                               class="w-full px-3.5 py-2 border border-slate-300 rounded-xl font-mono text-xs focus:ring-2 focus:ring-purple-500 focus:outline-none transition">
                    </div>

                    <button type="button" id="runSmtpTestBtn"
                            class="btn-press w-full py-2.5 px-4 bg-slate-900 hover:bg-black text-white text-xs font-semibold rounded-xl shadow-xs transition flex items-center justify-center gap-2">
                        <span>Send Test Email</span>
                        <span class="font-mono">&rarr;</span>
                    </button>

                    <div id="smtpTestResult" class="hidden p-3.5 rounded-xl text-xs font-mono leading-relaxed break-words"></div>
                </div>
            </div>

            <!-- Powered Mail Workflows Card -->
            <div class="bg-slate-900 text-slate-100 p-6 rounded-2xl border border-slate-800 shadow-sm space-y-4">
                <div class="flex items-center justify-between">
                    <h3 class="text-xs font-mono font-bold uppercase tracking-wider text-slate-300">Automated Mail Flows</h3>
                    <span class="w-2 h-2 rounded-full <?= $isReady ? 'bg-emerald-400' : 'bg-slate-600' ?>"></span>
                </div>
                <p class="text-xs text-slate-400 leading-relaxed">
                    All emails below use <span class="font-mono text-slate-200"><?= !empty($smtp['from_email']) ? \App\Core\View::escape($smtp['from_email']) : 'configured From Email' ?></span>:
                </p>

                <ul class="space-y-3 text-xs border-t border-slate-800 pt-3">
                    <li class="flex items-start gap-2.5">
                        <span class="px-1.5 py-0.5 rounded bg-emerald-500/20 text-emerald-300 font-mono text-[10px] font-bold mt-0.5">01</span>
                        <div>
                            <div class="font-bold text-white">Welcome Mail + Verify OTP</div>
                            <div class="text-[11px] text-slate-400">Sent on new user registration with 6-digit verification code.</div>
                        </div>
                    </li>
                    <li class="flex items-start gap-2.5">
                        <span class="px-1.5 py-0.5 rounded bg-blue-500/20 text-blue-300 font-mono text-[10px] font-bold mt-0.5">02</span>
                        <div>
                            <div class="font-bold text-white">6-Digit Sign-In &amp; Verify OTP</div>
                            <div class="text-[11px] text-slate-400">Supports passwordless OTP sign-in (<span class="font-mono text-slate-300">/login/otp</span>) &amp; profile verification.</div>
                        </div>
                    </li>
                    <li class="flex items-start gap-2.5">
                        <span class="px-1.5 py-0.5 rounded bg-amber-500/20 text-amber-300 font-mono text-[10px] font-bold mt-0.5">03</span>
                        <div>
                            <div class="font-bold text-white">Forgot Password Recovery</div>
                            <div class="text-[11px] text-slate-400">Dispatches both a 6-digit reset OTP and a 1-hour secure reset link.</div>
                        </div>
                    </li>
                </ul>
            </div>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', () => {
    const presets = {
        gmail:    { host: 'smtp.gmail.com',          port: 587,  encryption: 'tls' },
        brevo:    { host: 'smtp-relay.brevo.com',    port: 587,  encryption: 'tls' },
        resend:   { host: 'smtp.resend.com',         port: 465,  encryption: 'ssl' },
        mailgun:  { host: 'smtp.mailgun.org',        port: 587,  encryption: 'tls' },
        sendgrid: { host: 'smtp.sendgrid.net',       port: 587,  encryption: 'tls' },
        mailtrap: { host: 'sandbox.smtp.mailtrap.io', port: 2525, encryption: 'tls' },
        mailpit:  { host: '127.0.0.1',               port: 1025, encryption: 'none' }
    };

    const hostEl = document.getElementById('smtp_host');
    const portEl = document.getElementById('smtp_port');
    const encEl  = document.getElementById('smtp_encryption');

    document.querySelectorAll('.smtp-preset').forEach((btn) => {
        btn.addEventListener('click', () => {
            const p = presets[btn.dataset.preset];
            if (!p) return;
            hostEl.value = p.host;
            portEl.value = p.port;
            encEl.value  = p.encryption;
        });
    });

    const testBtn = document.getElementById('runSmtpTestBtn');
    const resultBox = document.getElementById('smtpTestResult');

    testBtn.addEventListener('click', async () => {
        const recipient = document.getElementById('test_email').value.trim();
        const csrfToken = document.querySelector('#smtpConfigForm input[name="_csrf"]').value;

        resultBox.className = 'p-3.5 rounded-xl text-xs font-mono leading-relaxed break-words bg-slate-100 text-slate-700 border border-slate-200';
        resultBox.textContent = 'Connecting to SMTP server...';
        resultBox.classList.remove('hidden');
        testBtn.disabled = true;
        testBtn.classList.add('opacity-60');

        const payload = {
            _csrf: csrfToken,
            test_email: recipient,
            host: hostEl.value.trim(),
            port: Number(portEl.value) || 587,
            encryption: encEl.value,
            username: document.getElementById('smtp_username').value.trim(),
            password: document.getElementById('smtp_password').value,
            from_email: document.getElementById('smtp_from_email').value.trim(),
            from_name: document.getElementById('smtp_from_name').value.trim(),
            allow_self_signed: document.getElementById('smtp_allow_self_signed').checked ? 1 : 0
        };

        try {
            const res = await fetch('<?= \App\Core\View::escape($appUrl) ?>/admin/smtp/test', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest',
                    'X-CSRF-Token': csrfToken
                },
                body: JSON.stringify(payload)
            });

            const json = await res.json();
            if (res.ok && json.success) {
                resultBox.className = 'p-3.5 rounded-xl text-xs font-mono leading-relaxed break-words bg-emerald-50 text-emerald-800 border border-emerald-200';
                resultBox.textContent = json.message || 'Test email delivered!';
            } else {
                resultBox.className = 'p-3.5 rounded-xl text-xs font-mono leading-relaxed break-words bg-rose-50 text-rose-800 border border-rose-200';
                resultBox.textContent = (json.error && json.error.message) || json.message || 'SMTP test failed.';
            }
        } catch (err) {
            resultBox.className = 'p-3.5 rounded-xl text-xs font-mono leading-relaxed break-words bg-rose-50 text-rose-800 border border-rose-200';
            resultBox.textContent = 'Request failed: ' + err.message;
        } finally {
            testBtn.disabled = false;
            testBtn.classList.remove('opacity-60');
        }
    });
});
</script>
