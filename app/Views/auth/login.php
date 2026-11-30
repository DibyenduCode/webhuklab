<div class="min-h-[calc(100vh-8rem)] flex items-center justify-center py-12 px-4 sm:px-6 lg:px-8">
    <div class="max-w-md w-full bg-white p-8 rounded-2xl border border-slate-200 shadow-sm">
        <div class="text-center mb-8">
            <a href="<?= \App\Core\View::escape($appUrl) ?>/" class="inline-block mb-4">
                <img src="<?= \App\Core\View::escape($appUrl) ?>/assets/images/logo.png" alt="WebhookLab" class="h-10 mx-auto w-auto object-contain">
            </a>
            <h2 class="text-2xl font-bold text-slate-900">Sign in to WebhookLab</h2>
            <p class="text-sm text-slate-500 mt-1">Access your webhook workspace & history</p>
        </div>

        <?php if (!empty($successMsg)): ?>
            <div class="mb-4 p-3 bg-emerald-50 border border-emerald-200 text-emerald-700 text-sm rounded-lg">
                <?= \App\Core\View::escape($successMsg) ?>
            </div>
        <?php endif; ?>

        <?php if (!empty($errors['auth'])): ?>
            <div class="mb-4 p-3 bg-red-50 border border-red-200 text-red-700 text-sm rounded-lg">
                <?= \App\Core\View::escape($errors['auth'][0]) ?>
            </div>
        <?php endif; ?>

        <form action="<?= \App\Core\View::escape($appUrl) ?>/login" method="POST" class="space-y-4">
            <input type="hidden" name="_csrf" value="<?= \App\Core\View::escape($csrfToken) ?>">

            <div>
                <label for="email" class="block text-sm font-medium text-slate-700 mb-1">Email Address</label>
                <input type="email" id="email" name="email" required value="<?= \App\Core\View::escape($old['email'] ?? '') ?>"
                    class="w-full px-3 py-2 border border-slate-300 rounded-lg shadow-sm focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-blue-500 text-sm">
            </div>

            <div>
                <div class="flex justify-between items-center mb-1">
                    <label for="password" class="block text-sm font-medium text-slate-700">Password</label>
                    <a href="<?= \App\Core\View::escape($appUrl) ?>/forgot-password" class="text-xs text-blue-600 hover:underline">Forgot password?</a>
                </div>
                <input type="password" id="password" name="password" required
                    class="w-full px-3 py-2 border border-slate-300 rounded-lg shadow-sm focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-blue-500 text-sm">
            </div>

            <button type="submit"
                class="w-full py-2.5 px-4 bg-blue-600 hover:bg-blue-700 text-white font-medium rounded-lg text-sm shadow transition">
                Sign In
            </button>
        </form>

        <p class="text-center text-xs text-slate-500 mt-6">
            Don't have an account? 
            <a href="<?= \App\Core\View::escape($appUrl) ?>/register" class="text-blue-600 hover:underline font-medium">Create one now</a>
        </p>
    </div>
</div>
