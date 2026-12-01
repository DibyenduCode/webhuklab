<div class="min-h-[calc(100vh-10rem)] flex items-center justify-center py-12 px-4 sm:px-6 lg:px-8">
    <div class="card-lift max-w-md w-full bg-white p-8 rounded-2xl border border-slate-200/90 shadow-xs">
        <div class="text-center mb-8">
            <a href="<?= \App\Core\View::escape($appUrl) ?>/" class="inline-block mb-5">
                <img src="<?= \App\Core\View::escape($appUrl) ?>/assets/images/logo.png" alt="WebhookLab" class="h-10 mx-auto w-auto object-contain">
            </a>
            <h2 class="text-2xl font-black text-slate-900 tracking-tight">Verify your email</h2>
            <p class="text-xs sm:text-sm text-slate-500 mt-1">Enter the 6-digit OTP code sent to your inbox</p>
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

        <form action="<?= \App\Core\View::escape($appUrl) ?>/verify-email" method="POST" class="space-y-4">
            <input type="hidden" name="_csrf" value="<?= \App\Core\View::escape($csrfToken) ?>">

            <div>
                <label for="verify_email" class="block text-[11px] font-mono font-bold text-slate-700 uppercase tracking-wider mb-1.5">Email Address</label>
                <input type="email" id="verify_email" name="email" required value="<?= \App\Core\View::escape($email ?? '') ?>"
                       class="w-full px-3.5 py-2.5 border border-slate-300 rounded-xl font-mono text-xs sm:text-sm focus:outline-none focus:ring-2 focus:ring-blue-500 transition">
            </div>

            <div>
                <label for="verify_otp" class="block text-[11px] font-mono font-bold text-slate-700 uppercase tracking-wider mb-1.5">6-Digit OTP Code</label>
                <input type="text" id="verify_otp" name="otp" required maxlength="6" pattern="[0-9]{6}" inputmode="numeric" placeholder="000000"
                       class="w-full px-3.5 py-3 border border-slate-300 rounded-xl font-mono text-center text-lg font-bold tracking-[0.35em] focus:outline-none focus:ring-2 focus:ring-blue-500 transition">
            </div>

            <button type="submit" class="btn-press w-full py-2.5 px-4 bg-blue-600 hover:bg-blue-700 text-white font-semibold rounded-xl text-xs sm:text-sm shadow-xs transition">
                Verify Email Address
            </button>
        </form>

        <form action="<?= \App\Core\View::escape($appUrl) ?>/verify-email/resend" method="POST" class="mt-4">
            <input type="hidden" name="_csrf" value="<?= \App\Core\View::escape($csrfToken) ?>">
            <input type="hidden" name="email" value="<?= \App\Core\View::escape($email ?? '') ?>">
            <button type="submit" class="btn-press w-full py-2 px-4 bg-slate-50 hover:bg-slate-100 text-slate-700 border border-slate-200 font-semibold rounded-xl text-xs transition">
                Resend Verification OTP
            </button>
        </form>
    </div>
</div>
