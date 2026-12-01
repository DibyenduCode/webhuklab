<?php
    $pricingMode = $pricingMode ?? 'free';
    $plansList = $plans ?? [];
    $isPaidMode = $pricingMode === 'paid';
?>
<div class="relative overflow-hidden">
    <!-- Subtle Background Grid -->
    <div class="absolute inset-0 bg-[radial-gradient(#e2e8f0_1px,transparent_1px)] [background-size:24px_24px] [mask-image:radial-gradient(ellipse_60%_50%_at_50%_0%,#000_70%,transparent_100%)] opacity-70 pointer-events-none"></div>

    <!-- Hero Section -->
    <section class="relative max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 pt-16 pb-20 sm:pt-24 sm:pb-28">
        <div class="text-center max-w-4xl mx-auto">
            <!-- Eyebrow Badge -->
            <div class="inline-flex items-center gap-2 px-3.5 py-1.5 rounded-full text-xs font-semibold bg-blue-50 text-blue-700 border border-blue-200/80 mb-8 shadow-xs">
                <span class="w-2 h-2 rounded-full bg-blue-600 animate-pulse"></span>
                <span>Developer-first HTTP testbed &amp; unguessable webhook catcher</span>
                <span class="text-blue-300">&bull;</span>
                <span class="text-blue-900 font-bold"><?= $isPaidMode ? 'Flexible Developer Plans' : '100% Free Forever' ?></span>
            </div>

            <!-- Headline -->
            <h1 class="text-4xl sm:text-6xl font-black text-slate-900 tracking-tight leading-[1.08]">
                Test outbound HTTP with SSRF guards.<br class="hidden sm:inline">
                Capture webhooks in <span class="text-blue-600 underline decoration-blue-200 underline-offset-8">real time</span>.
            </h1>

            <!-- Plain, Anti-Slop Copy -->
            <p class="mt-6 text-base sm:text-xl text-slate-600 max-w-2xl mx-auto leading-relaxed font-normal">
                A high-security, zero-paywall utility engineered specifically for n8n builders and backend developers. Safe cURL execution, DNS-pinned requests, unguessable high-entropy capture tokens, and permanent user history.
            </p>

            <!-- Actions -->
            <div class="mt-10 flex flex-col sm:flex-row items-center justify-center gap-3 sm:gap-4">
                <a href="<?= \App\Core\View::escape($appUrl) ?>/register" class="w-full sm:w-auto px-7 py-3.5 rounded-xl bg-blue-600 hover:bg-blue-700 text-white font-semibold text-sm shadow-md hover:shadow-lg transition btn-press flex items-center justify-center gap-2">
                    <span>Create Free Account</span>
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M14 5l7 7m0 0l-7 7m7-7H3"></path>
                    </svg>
                </a>
                <a href="<?= \App\Core\View::escape($appUrl) ?>/login" class="w-full sm:w-auto px-7 py-3.5 rounded-xl bg-white hover:bg-slate-50 text-slate-800 font-semibold text-sm border border-slate-300 shadow-xs transition btn-press">
                    Sign In to Workspace
                </a>
            </div>

            <!-- Trust Bar / Key Guarantees -->
            <div class="mt-10 pt-8 border-t border-slate-200/60 flex flex-wrap items-center justify-center gap-x-8 gap-y-3 text-xs text-slate-500 font-mono">
                <span class="flex items-center gap-1.5">
                    <svg class="w-4 h-4 text-emerald-500" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M16.707 5.293a1 1 0 010 1.414l-8 8a1 1 0 01-1.414 0l-4-4a1 1 0 011.414-1.414L8 12.586l7.293-7.293a1 1 0 011.414 0z" clip-rule="evenodd"></path></svg>
                    SSRF &amp; Rebinding Guard
                </span>
                <span class="flex items-center gap-1.5">
                    <svg class="w-4 h-4 text-emerald-500" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M16.707 5.293a1 1 0 010 1.414l-8 8a1 1 0 01-1.414 0l-4-4a1 1 0 011.414-1.414L8 12.586l7.293-7.293a1 1 0 011.414 0z" clip-rule="evenodd"></path></svg>
                    Permanent Request History
                </span>
                <span class="flex items-center gap-1.5">
                    <svg class="w-4 h-4 text-emerald-500" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M16.707 5.293a1 1 0 010 1.414l-8 8a1 1 0 01-1.414 0l-4-4a1 1 0 011.414-1.414L8 12.586l7.293-7.293a1 1 0 011.414 0z" clip-rule="evenodd"></path></svg>
                    Zero-Payload Admin Privacy
                </span>
                <span class="flex items-center gap-1.5">
                    <svg class="w-4 h-4 text-emerald-500" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M16.707 5.293a1 1 0 010 1.414l-8 8a1 1 0 01-1.414 0l-4-4a1 1 0 011.414-1.414L8 12.586l7.293-7.293a1 1 0 011.414 0z" clip-rule="evenodd"></path></svg>
                    Built For n8n
                </span>
            </div>
        </div>

        <!-- Real Product UI Preview (Dual-Engine Live Mock) -->
        <div class="mt-14 max-w-5xl mx-auto">
            <div class="bg-slate-900 rounded-2xl shadow-2xl border border-slate-800 overflow-hidden">
                <!-- Window Chrome Header -->
                <div class="bg-slate-950/80 px-4 py-3 border-b border-slate-800/80 flex items-center justify-between">
                    <div class="flex items-center gap-2">
                        <span class="w-3 h-3 rounded-full bg-rose-500/80 inline-block"></span>
                        <span class="w-3 h-3 rounded-full bg-amber-500/80 inline-block"></span>
                        <span class="w-3 h-3 rounded-full bg-emerald-500/80 inline-block"></span>
                        <span class="ml-2 text-xs font-mono text-slate-400">WebhookLab Console &mdash; Active Inspection Session</span>
                    </div>
                    <div class="flex items-center gap-2">
                        <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded text-[10px] font-mono bg-emerald-950/80 text-emerald-400 border border-emerald-800/60">
                            <span class="w-1.5 h-1.5 rounded-full bg-emerald-400"></span>
                            SSRF GUARD ACTIVE
                        </span>
                        <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded text-[10px] font-mono bg-blue-950/80 text-blue-400 border border-blue-800/60">
                            DNS PINNED
                        </span>
                    </div>
                </div>

                <!-- Dual Pane Mockup -->
                <div class="grid grid-cols-1 lg:grid-cols-2 divide-y lg:divide-y-0 lg:divide-x divide-slate-800 font-mono text-xs">
                    <!-- Left Pane: Outbound Execution -->
                    <div class="p-5 space-y-4">
                        <div class="flex items-center justify-between pb-3 border-b border-slate-800">
                            <span class="text-slate-400 uppercase tracking-wider text-[11px] font-bold">Outbound Request</span>
                            <span class="px-2 py-0.5 rounded bg-blue-500/10 text-blue-400 font-semibold text-[11px]">POST 200 OK</span>
                        </div>
                        <div class="flex items-center gap-2 bg-slate-950 p-2 rounded-lg border border-slate-800 text-slate-200 text-[11px]">
                            <span class="text-amber-400 font-bold">POST</span>
                            <span class="text-slate-400 truncate">https://api.stripe.com/v1/payment_intents</span>
                        </div>
                        <div class="text-[11px] space-y-1">
                            <div class="text-slate-500">// Secret parameters masked before storage</div>
                            <div class="text-slate-300"><span class="text-purple-400">Authorization:</span> Bearer [REDACTED]</div>
                            <div class="text-slate-300"><span class="text-purple-400">Content-Type:</span> application/json</div>
                        </div>
                        <div class="bg-slate-950/60 p-3 rounded-lg border border-slate-800 text-[11px] text-slate-300 space-y-1">
                            <div class="text-slate-500">// Request Payload</div>
                            <div>{</div>
                            <div class="pl-4"><span class="text-blue-400">"amount"</span>: <span class="text-amber-300">4900</span>,</div>
                            <div class="pl-4"><span class="text-blue-400">"currency"</span>: <span class="text-emerald-400">"usd"</span>,</div>
                            <div class="pl-4"><span class="text-blue-400">"customer"</span>: <span class="text-emerald-400">"cus_993817"</span></div>
                            <div>}</div>
                        </div>
                    </div>

                    <!-- Right Pane: Inbound Capture & Latency Metrics -->
                    <div class="p-5 space-y-4 bg-slate-900/60">
                        <div class="flex items-center justify-between pb-3 border-b border-slate-800">
                            <span class="text-slate-400 uppercase tracking-wider text-[11px] font-bold">Inbound Catcher Stream</span>
                            <span class="px-2 py-0.5 rounded bg-emerald-500/10 text-emerald-400 font-semibold text-[11px]">Captured Event #104</span>
                        </div>
                        <div class="flex items-center gap-2 bg-slate-950 p-2 rounded-lg border border-slate-800 text-slate-200 text-[11px]">
                            <span class="text-emerald-400 font-bold">HOOK</span>
                            <span class="text-slate-400 truncate">/catch/e84b2c89f0...92b</span>
                        </div>
                        <div class="grid grid-cols-3 gap-2 text-center text-[10px]">
                            <div class="p-2 bg-slate-950 rounded border border-slate-800">
                                <div class="text-slate-500">DNS Time</div>
                                <div class="text-slate-200 font-bold mt-0.5">3.4 ms</div>
                            </div>
                            <div class="p-2 bg-slate-950 rounded border border-slate-800">
                                <div class="text-slate-500">TLS Handshake</div>
                                <div class="text-slate-200 font-bold mt-0.5">24.1 ms</div>
                            </div>
                            <div class="p-2 bg-slate-950 rounded border border-slate-800">
                                <div class="text-slate-500">Total Latency</div>
                                <div class="text-emerald-400 font-bold mt-0.5">48.2 ms</div>
                            </div>
                        </div>
                        <div class="bg-slate-950/60 p-3 rounded-lg border border-slate-800 text-[11px] text-slate-300 space-y-1">
                            <div class="text-slate-500">// Response Body (200 OK)</div>
                            <div>{</div>
                            <div class="pl-4"><span class="text-blue-400">"status"</span>: <span class="text-emerald-400">"succeeded"</span>,</div>
                            <div class="pl-4"><span class="text-blue-400">"client_secret"</span>: <span class="text-slate-500">"[REDACTED]"</span>,</div>
                            <div class="pl-4"><span class="text-blue-400">"captured_at"</span>: <span class="text-amber-300">"2026-12-01T02:40:00Z"</span></div>
                            <div>}</div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Three Architectural Pillars Section -->
    <section class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-20 border-t border-slate-200">
        <div class="text-center max-w-3xl mx-auto mb-16">
            <h2 class="text-2xl sm:text-4xl font-black text-slate-900 tracking-tight">
                Engineered for serious API builders.
            </h2>
            <p class="mt-3 text-sm sm:text-base text-slate-600">
                Most webhook testing tools are either bloated paid SaaS or fragile unmaintained toys. WebhookLab is focused, hardened, and free.
            </p>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-3 gap-8">
            <!-- Pillar 1 -->
            <div class="bg-white p-7 rounded-2xl border border-slate-200/90 shadow-xs card-lift">
                <div class="w-12 h-12 rounded-xl bg-blue-50 text-blue-600 flex items-center justify-center mb-6">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"></path>
                    </svg>
                </div>
                <h3 class="text-lg font-bold text-slate-900 mb-2">Outbound HTTP Tester &amp; SSRF Guard</h3>
                <p class="text-slate-600 text-xs sm:text-sm leading-relaxed mb-4">
                    Strict egress policy actively blocks localhost, RFC1918 private subnets, cloud metadata endpoints (<code class="font-mono text-xs text-blue-700 bg-blue-50 px-1 py-0.5 rounded">169.254.169.254</code>), IPv6 mapped addresses, and non-standard ports.
                </p>
                <div class="text-xs text-slate-500 font-mono space-y-1 border-t border-slate-100 pt-3">
                    <div>&bull; CURLOPT_RESOLVE DNS Pinning</div>
                    <div>&bull; 2MB Response Size Cap Abort</div>
                    <div>&bull; Redirects Disabled by Default</div>
                </div>
            </div>

            <!-- Pillar 2 -->
            <div class="bg-white p-7 rounded-2xl border border-slate-200/90 shadow-xs card-lift">
                <div class="w-12 h-12 rounded-xl bg-indigo-50 text-indigo-600 flex items-center justify-center mb-6">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z"></path>
                    </svg>
                </div>
                <h3 class="text-lg font-bold text-slate-900 mb-2">n8n Workflow Native Bridge</h3>
                <p class="text-slate-600 text-xs sm:text-sm leading-relaxed mb-4">
                    Designed explicitly for n8n automations. Seamlessly diagnose the critical difference between n8n <strong>Test URLs</strong> (single-execution listener) and <strong>Production URLs</strong> (always active), with an embedded troubleshooting matrix.
                </p>
                <div class="text-xs text-slate-500 font-mono space-y-1 border-t border-slate-100 pt-3">
                    <div>&bull; One-Click cURL Replay</div>
                    <div>&bull; Test vs Prod Diagnostic Guide</div>
                    <div>&bull; Raw &amp; Formatted JSON Tree</div>
                </div>
            </div>

            <!-- Pillar 3 -->
            <div class="bg-white p-7 rounded-2xl border border-slate-200/90 shadow-xs card-lift">
                <div class="w-12 h-12 rounded-xl bg-purple-50 text-purple-600 flex items-center justify-center mb-6">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"></path>
                    </svg>
                </div>
                <h3 class="text-lg font-bold text-slate-900 mb-2">Permanent History &amp; Privacy</h3>
                <p class="text-slate-600 text-xs sm:text-sm leading-relaxed mb-4">
                    Unlike ephemeral test tools that wipe your logs after 7 days, your request records remain permanently until you choose to delete them. Super Admins cannot inspect your private payloads or tokens.
                </p>
                <div class="text-xs text-slate-500 font-mono space-y-1 border-t border-slate-100 pt-3">
                    <div>&bull; Zero-Payload Admin Policy</div>
                    <div>&bull; 32-Byte Cryptographic Tokens</div>
                    <div>&bull; User-Controlled Deletion</div>
                </div>
            </div>
        </div>
    </section>

    <!-- Comparison Table Section -->
    <section class="max-w-5xl mx-auto px-4 sm:px-6 lg:px-8 py-16 border-t border-slate-200">
        <div class="text-center mb-12">
            <h2 class="text-2xl font-black text-slate-900 tracking-tight">How WebhookLab Compares</h2>
            <p class="text-xs sm:text-sm text-slate-500 mt-1">Built to eliminate the frustrations of subscription paywalls and leaky test tools.</p>
        </div>

        <div class="bg-white rounded-2xl border border-slate-200 overflow-hidden shadow-xs">
            <table class="w-full text-left text-xs sm:text-sm">
                <thead class="bg-slate-50 border-b border-slate-200 text-slate-600 uppercase text-[11px] font-semibold tracking-wider">
                    <tr>
                        <th class="px-5 py-4">Capability</th>
                        <th class="px-5 py-4 text-blue-700 bg-blue-50/50">WebhookLab</th>
                        <th class="px-5 py-4 text-slate-400">Webhook.site</th>
                        <th class="px-5 py-4 text-slate-400">RequestBin</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    <tr>
                        <td class="px-5 py-3.5 font-medium text-slate-900">Request History Retention</td>
                        <td class="px-5 py-3.5 font-bold text-emerald-600 bg-blue-50/20">Permanent (User-Deletable)</td>
                        <td class="px-5 py-3.5 text-slate-500">Wiped unless paid</td>
                        <td class="px-5 py-3.5 text-slate-500">Ephemeral (48 hrs)</td>
                    </tr>
                    <tr>
                        <td class="px-5 py-3.5 font-medium text-slate-900">SSRF &amp; Private IP Blocking</td>
                        <td class="px-5 py-3.5 font-bold text-emerald-600 bg-blue-50/20">Built-in Kernel &amp; DNS Guard</td>
                        <td class="px-5 py-3.5 text-slate-500">Limited / None</td>
                        <td class="px-5 py-3.5 text-slate-500">None</td>
                    </tr>
                    <tr>
                        <td class="px-5 py-3.5 font-medium text-slate-900">Request Replay &amp; Editing</td>
                        <td class="px-5 py-3.5 font-bold text-emerald-600 bg-blue-50/20">100% Free &amp; Unlimited</td>
                        <td class="px-5 py-3.5 text-slate-500">Paywalled Pro Feature</td>
                        <td class="px-5 py-3.5 text-slate-500">Requires Account Upgrade</td>
                    </tr>
                    <tr>
                        <td class="px-5 py-3.5 font-medium text-slate-900">Dedicated n8n Diagnostic Mode</td>
                        <td class="px-5 py-3.5 font-bold text-emerald-600 bg-blue-50/20">Native Integration Guide</td>
                        <td class="px-5 py-3.5 text-slate-500">Generic only</td>
                        <td class="px-5 py-3.5 text-slate-500">Generic only</td>
                    </tr>
                    <tr>
                        <td class="px-5 py-3.5 font-medium text-slate-900">Admin Payload Privacy</td>
                        <td class="px-5 py-3.5 font-bold text-emerald-600 bg-blue-50/20">Zero-Payload Architecture</td>
                        <td class="px-5 py-3.5 text-slate-500">Vendor accessible</td>
                        <td class="px-5 py-3.5 text-slate-500">Vendor accessible</td>
                    </tr>
                </tbody>
            </table>
        </div>
    </section>

    <?php if ($isPaidMode && !empty($plansList)): ?>
    <!-- Dynamic Plans Section (Active when Super Admin chooses Paid with Plans mode) -->
    <section id="plans" class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-16">
        <div class="text-center max-w-2xl mx-auto mb-12">
            <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[11px] font-mono font-bold uppercase tracking-wider bg-blue-50 text-blue-700 border border-blue-200 mb-3">
                Transparent Tiers
            </span>
            <h2 class="text-2xl sm:text-4xl font-black text-slate-900 tracking-tight">Plans built for your request volume</h2>
            <p class="mt-3 text-sm text-slate-600">Start on the starter tier and scale quotas seamlessly as your n8n and API integrations grow.</p>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-3 gap-6 max-w-5xl mx-auto">
            <?php foreach ($plansList as $plan): ?>
                <div class="card-lift bg-white p-7 rounded-2xl border <?= !empty($plan['is_default']) ? 'border-blue-500 ring-1 ring-blue-500/20' : 'border-slate-200' ?> shadow-xs flex flex-col justify-between">
                    <div>
                        <div class="flex items-center justify-between mb-2">
                            <h3 class="text-lg font-extrabold text-slate-900"><?= \App\Core\View::escape($plan['name']) ?></h3>
                            <?php if (!empty($plan['is_default'])): ?>
                                <span class="px-2 py-0.5 rounded text-[10px] font-mono font-bold bg-blue-50 text-blue-700 border border-blue-200">STARTER</span>
                            <?php endif; ?>
                        </div>
                        <p class="text-xs text-slate-500 min-h-[2.25rem]"><?= \App\Core\View::escape($plan['description'] ?? '') ?></p>

                        <div class="my-5 flex items-baseline gap-1 font-mono">
                            <span class="text-3xl font-black text-slate-900">$<?= number_format((float) $plan['price_monthly'], 2) ?></span>
                            <span class="text-xs text-slate-500">/ month</span>
                        </div>

                        <ul class="space-y-2.5 text-xs text-slate-700 border-t border-slate-100 pt-4 font-mono">
                            <li class="flex items-center justify-between">
                                <span class="text-slate-500 font-sans">Outbound / mo</span>
                                <span class="font-bold text-slate-900"><?= (int) $plan['monthly_outbound_limit'] < 0 ? 'Unlimited' : number_format((int) $plan['monthly_outbound_limit']) ?></span>
                            </li>
                            <li class="flex items-center justify-between">
                                <span class="text-slate-500 font-sans">Max Catchers</span>
                                <span class="font-bold text-slate-900"><?= (int) $plan['max_catchers'] < 0 ? 'Unlimited' : number_format((int) $plan['max_catchers']) ?></span>
                            </li>
                            <li class="flex items-center justify-between">
                                <span class="text-slate-500 font-sans">Saved Presets</span>
                                <span class="font-bold text-slate-900"><?= (int) $plan['max_saved_requests'] < 0 ? 'Unlimited' : number_format((int) $plan['max_saved_requests']) ?></span>
                            </li>
                        </ul>
                    </div>

                    <div class="mt-6 pt-4">
                        <a href="<?= \App\Core\View::escape($appUrl) ?>/register" class="btn-press block text-center w-full py-2.5 px-4 rounded-xl text-xs font-semibold transition <?= !empty($plan['is_default']) ? 'bg-blue-600 hover:bg-blue-700 text-white' : 'bg-slate-900 hover:bg-black text-white' ?>">
                            Get Started &rarr;
                        </a>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </section>
    <?php endif; ?>

    <!-- Bottom Call To Action -->
    <section class="max-w-5xl mx-auto px-4 sm:px-6 lg:px-8 py-16">
        <div class="bg-gradient-to-r from-slate-900 via-blue-950 to-slate-900 rounded-3xl p-8 sm:p-12 text-center text-white border border-slate-800 shadow-xl relative overflow-hidden">
            <h2 class="text-2xl sm:text-4xl font-black tracking-tight mb-4">
                Ready to test webhooks with total confidence?
            </h2>
            <p class="text-slate-300 text-sm sm:text-base max-w-xl mx-auto mb-8 font-normal">
                Join backend engineers and automation specialists using WebhookLab. No payment required, no usage expiration.
            </p>
            <a href="<?= \App\Core\View::escape($appUrl) ?>/register" class="inline-flex items-center gap-2 px-8 py-4 rounded-xl bg-blue-600 hover:bg-blue-500 text-white font-bold text-sm shadow-lg hover:shadow-xl transition btn-press">
                <span>Start Testing Free</span>
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M14 5l7 7m0 0l-7 7m7-7H3"></path>
                </svg>
            </a>
        </div>
    </section>
</div>
