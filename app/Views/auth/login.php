<div class="min-h-[calc(100vh-10rem)] flex items-center justify-center py-12 px-4 sm:px-6 lg:px-8">
    <div class="card-lift max-w-md w-full bg-white p-8 rounded-2xl border border-slate-200/90 shadow-xs">
        <div class="text-center mb-8">
            <a href="<?= \App\Core\View::escape($appUrl) ?>/" class="inline-block mb-5">
                <img src="<?= \App\Core\View::escape($appUrl) ?>/assets/images/logo.png" alt="WebhookLab" class="h-10 mx-auto w-auto object-contain">
            </a>
            <h2 class="text-2xl font-black text-slate-900 tracking-tight">Sign in to WebhookLab</h2>
            <p class="text-xs sm:text-sm text-slate-500 mt-1">Access your webhook workspace &amp; history</p>
        </div>

        <?php if (!empty($successMsg)): ?>
            <div class="mb-5 p-3.5 bg-emerald-50 border border-emerald-200 text-emerald-800 text-xs sm:text-sm rounded-xl flex items-center gap-2">
                <svg class="w-4 h-4 text-emerald-600 shrink-0" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"></path></svg>
                <span><?= \App\Core\View::escape($successMsg) ?></span>
            </div>
        <?php endif; ?>

        <?php if (!empty($errors['auth'])): ?>
            <div class="mb-5 p-3.5 bg-rose-50 border border-rose-200 text-rose-700 text-xs sm:text-sm rounded-xl flex items-center gap-2">
                <svg class="w-4 h-4 text-rose-600 shrink-0" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zM8.707 7.293a1 1 0 00-1.414 1.414L8.586 10l-1.293 1.293a1 1 0 101.414 1.414L10 11.414l1.293 1.293a1 1 0 001.414-1.414L11.414 10l1.293-1.293a1 1 0 00-1.414-1.414L10 8.586 8.707 7.293z" clip-rule="evenodd"></path></svg>
                <span><?= \App\Core\View::escape($errors['auth'][0]) ?></span>
            </div>
        <?php endif; ?>

        <form action="<?= \App\Core\View::escape($appUrl) ?>/login" method="POST" class="space-y-4">
            <input type="hidden" name="_csrf" value="<?= \App\Core\View::escape($csrfToken) ?>">

            <div>
                <label for="email" class="block text-[11px] font-mono font-bold text-slate-700 uppercase tracking-wider mb-1.5">Email Address</label>
                <input type="email" id="email" name="email" required value="<?= \App\Core\View::escape($old['email'] ?? '') ?>"
                    class="w-full px-3.5 py-2.5 border border-slate-300 rounded-xl font-mono text-xs sm:text-sm shadow-xs focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-blue-500 transition">
            </div>

            <div>
                <div class="flex justify-between items-center mb-1.5">
                    <label for="password" class="block text-[11px] font-mono font-bold text-slate-700 uppercase tracking-wider">Password</label>
                    <a href="<?= \App\Core\View::escape($appUrl) ?>/forgot-password" class="text-xs text-blue-600 hover:text-blue-800 font-semibold transition">Forgot password?</a>
                </div>
                <div class="relative">
                    <input type="password" id="password" name="password" required
                        class="w-full pl-3.5 pr-10 py-2.5 border border-slate-300 rounded-xl text-xs sm:text-sm shadow-xs focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-blue-500 transition">
                    <?= \App\Core\View::passwordToggleButton('Show password') ?>
                </div>
            </div>

            <div class="flex items-center justify-between pt-0.5">
                <label for="remember_me" class="inline-flex items-center gap-2 text-xs text-slate-600 cursor-pointer select-none">
                    <input type="checkbox" id="remember_me" name="remember_me" value="1"
                           class="w-4 h-4 rounded border-slate-300 text-blue-600 focus:ring-blue-500">
                    <span>Remember me for 30 days</span>
                </label>
            </div>

            <div class="pt-2 space-y-2.5">
                <button type="submit"
                    class="btn-press w-full py-2.5 px-4 bg-blue-600 hover:bg-blue-700 text-white font-semibold rounded-xl text-xs sm:text-sm shadow-xs transition">
                    Sign In
                </button>
                <a href="<?= \App\Core\View::escape($appUrl) ?>/login/otp"
                   class="btn-press block text-center w-full py-2.5 px-4 bg-slate-50 hover:bg-slate-100 text-slate-700 border border-slate-200 font-semibold rounded-xl text-xs transition">
                    Sign in with 6-Digit Email OTP
                </a>
            </div>
        </form>

        <p class="text-center text-xs text-slate-500 mt-6 pt-5 border-t border-slate-100">
            Don't have an account? 
            <a href="<?= \App\Core\View::escape($appUrl) ?>/register" class="text-blue-600 hover:text-blue-800 font-semibold underline underline-offset-2">Create one now</a>
        </p>
    </div>
</div>
