<div class="min-h-[calc(100vh-10rem)] flex items-center justify-center py-12 px-4 sm:px-6 lg:px-8">
    <div class="card-lift max-w-md w-full bg-white p-8 rounded-2xl border border-slate-200/90 shadow-xs">
        <div class="text-center mb-6">
            <a href="<?= \App\Core\View::escape($appUrl) ?>/" class="inline-block mb-5">
                <img src="<?= \App\Core\View::escape($appUrl) ?>/assets/images/logo.png" alt="WebhookLab" class="h-10 mx-auto w-auto object-contain">
            </a>
            <h2 class="text-2xl font-black text-slate-900 tracking-tight">Choose new password</h2>
            <p class="text-xs sm:text-sm text-slate-500 mt-1">
                <?= !empty($token) ? 'Set your new account password below' : 'Enter the 6-digit OTP sent to your email and choose a new password' ?>
            </p>
        </div>

        <?php if (!empty($errors['token']) || !empty($errors['otp'])): ?>
            <div class="mb-5 p-3.5 bg-rose-50 border border-rose-200 text-rose-700 text-xs sm:text-sm rounded-xl flex items-center gap-2">
                <svg class="w-4 h-4 text-rose-600 shrink-0" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zM8.707 7.293a1 1 0 00-1.414 1.414L8.586 10l-1.293 1.293a1 1 0 101.414 1.414L10 11.414l1.293 1.293a1 1 0 001.414-1.414L11.414 10l1.293-1.293a1 1 0 00-1.414-1.414L10 8.586 8.707 7.293z" clip-rule="evenodd"></path></svg>
                <span><?= \App\Core\View::escape(($errors['token'][0] ?? null) ?: ($errors['otp'][0] ?? '')) ?></span>
            </div>
        <?php endif; ?>

        <form action="<?= \App\Core\View::escape($appUrl) ?>/reset-password" method="POST" class="space-y-4">
            <input type="hidden" name="_csrf" value="<?= \App\Core\View::escape($csrfToken) ?>">

            <?php if (!empty($token)): ?>
                <input type="hidden" name="token" value="<?= \App\Core\View::escape($token) ?>">
            <?php else: ?>
                <div>
                    <label for="email" class="block text-[11px] font-mono font-bold text-slate-700 uppercase tracking-wider mb-1.5">Email Address</label>
                    <input type="email" id="email" name="email" required value="<?= \App\Core\View::escape($email ?? '') ?>"
                        class="w-full px-3.5 py-2.5 border border-slate-300 rounded-xl font-mono text-xs sm:text-sm shadow-xs focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-blue-500 transition">
                </div>

                <div>
                    <label for="otp" class="block text-[11px] font-mono font-bold text-slate-700 uppercase tracking-wider mb-1.5">6-Digit Reset OTP</label>
                    <input type="text" id="otp" name="otp" required maxlength="6" pattern="[0-9]{6}" inputmode="numeric" placeholder="000000"
                        class="w-full px-3.5 py-2.5 border border-slate-300 rounded-xl font-mono text-center text-base font-bold tracking-[0.35em] shadow-xs focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-blue-500 transition">
                </div>
            <?php endif; ?>

            <div>
                <label for="password" class="block text-[11px] font-mono font-bold text-slate-700 uppercase tracking-wider mb-1.5">New Password (min 8 chars)</label>
                <div class="relative">
                    <input type="password" id="password" name="password" required minlength="8"
                        class="w-full pl-3.5 pr-10 py-2.5 border border-slate-300 rounded-xl text-xs sm:text-sm shadow-xs focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-blue-500 transition">
                    <?= \App\Core\View::passwordToggleButton('Show new password') ?>
                </div>
                <?php if (!empty($errors['password'])): ?>
                    <p class="text-xs text-rose-600 mt-1"><?= \App\Core\View::escape($errors['password'][0]) ?></p>
                <?php endif; ?>
            </div>

            <div>
                <label for="password_confirmation" class="block text-[11px] font-mono font-bold text-slate-700 uppercase tracking-wider mb-1.5">Confirm New Password</label>
                <div class="relative">
                    <input type="password" id="password_confirmation" name="password_confirmation" required minlength="8"
                        class="w-full pl-3.5 pr-10 py-2.5 border border-slate-300 rounded-xl text-xs sm:text-sm shadow-xs focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-blue-500 transition">
                    <?= \App\Core\View::passwordToggleButton('Show confirm password') ?>
                </div>
            </div>

            <div class="pt-2">
                <button type="submit"
                    class="btn-press w-full py-2.5 px-4 bg-blue-600 hover:bg-blue-700 text-white font-semibold rounded-xl text-xs sm:text-sm shadow-xs transition">
                    Reset Password
                </button>
            </div>
        </form>

        <p class="text-center text-xs text-slate-500 mt-6 pt-5 border-t border-slate-100">
            <a href="<?= \App\Core\View::escape($appUrl) ?>/forgot-password" class="text-blue-600 hover:text-blue-800 font-semibold underline underline-offset-2">&larr; Request a new link / OTP</a>
        </p>
    </div>
</div>
