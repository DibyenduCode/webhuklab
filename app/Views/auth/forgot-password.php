<div class="min-h-[calc(100vh-10rem)] flex items-center justify-center py-12 px-4 sm:px-6 lg:px-8">
    <div class="card-lift max-w-md w-full bg-white p-8 rounded-2xl border border-slate-200/90 shadow-xs">
        <div class="text-center mb-8">
            <a href="<?= \App\Core\View::escape($appUrl) ?>/" class="inline-block mb-5">
                <img src="<?= \App\Core\View::escape($appUrl) ?>/assets/images/logo.png" alt="WebhookLab" class="h-10 mx-auto w-auto object-contain">
            </a>
            <h2 class="text-2xl font-black text-slate-900 tracking-tight">Reset your password</h2>
            <p class="text-xs sm:text-sm text-slate-500 mt-1">Enter your registered email address to receive a reset link &amp; 6-digit OTP</p>
        </div>

        <?php if (!empty($successMsg)): ?>
            <div class="mb-5 p-3.5 bg-emerald-50 border border-emerald-200 text-emerald-800 text-xs sm:text-sm rounded-xl space-y-2">
                <div class="flex items-center gap-2">
                    <svg class="w-4 h-4 text-emerald-600 shrink-0" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"></path></svg>
                    <span><?= \App\Core\View::escape($successMsg) ?></span>
                </div>
                <div>
                    <a href="<?= \App\Core\View::escape($appUrl) ?>/reset-password<?= !empty($resetEmail) ? '?email=' . urlencode((string) $resetEmail) : '' ?>"
                       class="inline-block text-xs font-bold text-emerald-900 underline underline-offset-2">
                        Have your 6-digit OTP? Enter OTP to reset password &rarr;
                    </a>
                </div>
            </div>
        <?php endif; ?>

        <?php if (!empty($resetToken)): ?>
            <div class="mb-5 p-3.5 bg-amber-50 border border-amber-200 text-amber-900 text-xs rounded-xl font-mono">
                <div class="font-bold mb-1 flex items-center gap-1.5 text-amber-950 font-sans">
                    <svg class="w-3.5 h-3.5 text-amber-600" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7-4a1 1 0 11-2 0 1 1 0 012 0zM9 9a1 1 0 000 2v3a1 1 0 001 1h1a1 1 0 100-2v-3a1 1 0 00-1-1H9z" clip-rule="evenodd"></path></svg>
                    Local Development Link:
                </div>
                <a href="<?= \App\Core\View::escape($appUrl) ?>/reset-password?token=<?= \App\Core\View::escape($resetToken) ?>" class="text-blue-700 hover:text-blue-900 underline break-all">
                    Click here to reset your password
                </a>
            </div>
        <?php endif; ?>

        <form action="<?= \App\Core\View::escape($appUrl) ?>/forgot-password" method="POST" class="space-y-4">
            <input type="hidden" name="_csrf" value="<?= \App\Core\View::escape($csrfToken) ?>">

            <div>
                <label for="email" class="block text-[11px] font-mono font-bold text-slate-700 uppercase tracking-wider mb-1.5">Email Address</label>
                <input type="email" id="email" name="email" required value="<?= \App\Core\View::escape($resetEmail ?? '') ?>"
                    class="w-full px-3.5 py-2.5 border border-slate-300 rounded-xl font-mono text-xs sm:text-sm shadow-xs focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-blue-500 transition">
            </div>

            <div class="pt-2">
                <button type="submit"
                    class="btn-press w-full py-2.5 px-4 bg-blue-600 hover:bg-blue-700 text-white font-semibold rounded-xl text-xs sm:text-sm shadow-xs transition">
                    Send Reset Link &amp; OTP
                </button>
            </div>
        </form>

        <p class="text-center text-xs text-slate-500 mt-6 pt-5 border-t border-slate-100">
            Remembered your password? 
            <a href="<?= \App\Core\View::escape($appUrl) ?>/login" class="text-blue-600 hover:text-blue-800 font-semibold underline underline-offset-2">Sign in</a>
        </p>
    </div>
</div>
