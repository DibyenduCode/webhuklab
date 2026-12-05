<div class="min-h-[calc(100vh-10rem)] flex items-center justify-center py-12 px-4 sm:px-6 lg:px-8">
    <div class="card-lift max-w-md w-full bg-white p-8 rounded-2xl border border-slate-200/90 shadow-xs">
        <div class="text-center mb-8">
            <a href="<?= \App\Core\View::escape($appUrl) ?>/" class="inline-block mb-5">
                <img src="<?= \App\Core\View::escape($appUrl) ?>/assets/images/logo.png" alt="WebhookLab" class="h-10 mx-auto w-auto object-contain">
            </a>
            <h2 class="text-2xl font-black text-slate-900 tracking-tight">Sign in with Email OTP</h2>
            <p class="text-xs sm:text-sm text-slate-500 mt-1">Receive a one-time 6-digit verification code in your inbox</p>
        </div>

        <?php if (!empty($successMsg)): ?>
            <div class="mb-5 p-3.5 bg-emerald-50 border border-emerald-200 text-emerald-800 text-xs sm:text-sm rounded-xl flex items-center gap-2">
                <svg class="w-4 h-4 text-emerald-600 shrink-0" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"></path></svg>
                <span><?= \App\Core\View::escape($successMsg) ?></span>
            </div>
        <?php endif; ?>

        <?php if (!empty($devOtp)): ?>
            <div class="mb-5 p-3.5 bg-amber-50 border border-amber-200 text-amber-900 text-xs rounded-xl font-mono">
                <div class="font-bold font-sans text-amber-950 mb-1">Local Development OTP (SMTP Disabled):</div>
                <div class="text-lg font-black tracking-widest text-slate-900"><?= \App\Core\View::escape($devOtp) ?></div>
            </div>
        <?php endif; ?>

        <?php if (!empty($errors['otp'])): ?>
            <div class="mb-5 p-3.5 bg-rose-50 border border-rose-200 text-rose-700 text-xs sm:text-sm rounded-xl flex items-center gap-2">
                <svg class="w-4 h-4 text-rose-600 shrink-0" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zM8.707 7.293a1 1 0 00-1.414 1.414L8.586 10l-1.293 1.293a1 1 0 101.414 1.414L10 11.414l1.293 1.293a1 1 0 001.414-1.414L11.414 10l1.293-1.293a1 1 0 00-1.414-1.414L10 8.586 8.707 7.293z" clip-rule="evenodd"></path></svg>
                <span><?= \App\Core\View::escape($errors['otp'][0]) ?></span>
            </div>
        <?php endif; ?>

        <!-- Step 1: Request OTP -->
        <form action="<?= \App\Core\View::escape($appUrl) ?>/login/otp/send" method="POST" class="space-y-3 pb-6 border-b border-slate-100">
            <input type="hidden" name="_csrf" value="<?= \App\Core\View::escape($csrfToken) ?>">
            <div>
                <label for="otp_email" class="block text-[11px] font-mono font-bold text-slate-700 uppercase tracking-wider mb-1.5">1. Email Address</label>
                <div class="flex gap-2">
                    <input type="email" id="otp_email" name="email" required value="<?= \App\Core\View::escape($email ?? '') ?>" placeholder="you@domain.com"
                           class="w-full px-3.5 py-2.5 border border-slate-300 rounded-xl font-mono text-xs sm:text-sm focus:outline-none focus:ring-2 focus:ring-blue-500 transition">
                    <button type="submit" class="btn-press shrink-0 px-4 py-2.5 bg-slate-900 hover:bg-black text-white text-xs font-semibold rounded-xl transition">
                        Send OTP
                    </button>
                </div>
            </div>
        </form>

        <!-- Step 2: Verify OTP -->
        <form action="<?= \App\Core\View::escape($appUrl) ?>/login/otp/verify" method="POST" class="space-y-4 pt-6">
            <input type="hidden" name="_csrf" value="<?= \App\Core\View::escape($csrfToken) ?>">
            <input type="hidden" name="email" value="<?= \App\Core\View::escape($email ?? '') ?>">

            <div>
                <label for="otp_code" class="block text-[11px] font-mono font-bold text-slate-700 uppercase tracking-wider mb-1.5">2. Enter 6-Digit OTP</label>
                <input type="text" id="otp_code" name="otp" required maxlength="6" pattern="[0-9]{6}" inputmode="numeric" placeholder="000000"
                       class="w-full px-3.5 py-3 border border-slate-300 rounded-xl font-mono text-center text-lg font-bold tracking-[0.35em] focus:outline-none focus:ring-2 focus:ring-blue-500 transition">
            </div>

            <label for="otp_remember_me" class="inline-flex items-center gap-2 text-xs text-slate-600 cursor-pointer select-none">
                <input type="checkbox" id="otp_remember_me" name="remember_me" value="1"
                       class="w-4 h-4 rounded border-slate-300 text-blue-600 focus:ring-blue-500">
                <span>Remember me for 30 days</span>
            </label>

            <button type="submit" class="btn-press w-full py-2.5 px-4 bg-blue-600 hover:bg-blue-700 text-white font-semibold rounded-xl text-xs sm:text-sm shadow-xs transition">
                Verify &amp; Sign In
            </button>
        </form>

        <p class="text-center text-xs text-slate-500 mt-6 pt-5 border-t border-slate-100">
            Prefer password login?
            <a href="<?= \App\Core\View::escape($appUrl) ?>/login" class="text-blue-600 hover:text-blue-800 font-semibold underline underline-offset-2">Sign in with password</a>
        </p>
    </div>
</div>
