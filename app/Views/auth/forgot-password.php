<div class="min-h-[calc(100vh-8rem)] flex items-center justify-center py-12 px-4 sm:px-6 lg:px-8">
    <div class="max-w-md w-full bg-white p-8 rounded-2xl border border-slate-200 shadow-sm">
        <div class="text-center mb-8">
            <a href="<?= \App\Core\View::escape($appUrl) ?>/" class="inline-block mb-4">
                <img src="<?= \App\Core\View::escape($appUrl) ?>/assets/images/logo.png" alt="WebhookLab" class="h-10 mx-auto w-auto object-contain">
            </a>
            <h2 class="text-2xl font-bold text-slate-900">Reset your password</h2>
            <p class="text-sm text-slate-500 mt-1">Enter your registered email address to receive a reset link</p>
        </div>

        <?php if (!empty($successMsg)): ?>
            <div class="mb-4 p-3 bg-emerald-50 border border-emerald-200 text-emerald-700 text-sm rounded-lg">
                <?= \App\Core\View::escape($successMsg) ?>
            </div>
        <?php endif; ?>

        <?php if (!empty($resetToken)): ?>
            <div class="mb-4 p-3 bg-amber-50 border border-amber-200 text-amber-800 text-xs rounded-lg">
                <strong>Local Development Link:</strong><br>
                <a href="<?= \App\Core\View::escape($appUrl) ?>/reset-password?token=<?= \App\Core\View::escape($resetToken) ?>" class="text-blue-600 underline break-all">
                    Click here to reset your password
                </a>
            </div>
        <?php endif; ?>

        <form action="<?= \App\Core\View::escape($appUrl) ?>/forgot-password" method="POST" class="space-y-4">
            <input type="hidden" name="_csrf" value="<?= \App\Core\View::escape($csrfToken) ?>">

            <div>
                <label for="email" class="block text-sm font-medium text-slate-700 mb-1">Email Address</label>
                <input type="email" id="email" name="email" required
                    class="w-full px-3 py-2 border border-slate-300 rounded-lg shadow-sm focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-blue-500 text-sm">
            </div>

            <button type="submit"
                class="w-full py-2.5 px-4 bg-blue-600 hover:bg-blue-700 text-white font-medium rounded-lg text-sm shadow transition">
                Send Reset Link
            </button>
        </form>

        <p class="text-center text-xs text-slate-500 mt-6">
            Remembered your password? 
            <a href="<?= \App\Core\View::escape($appUrl) ?>/login" class="text-blue-600 hover:underline font-medium">Sign in</a>
        </p>
    </div>
</div>
