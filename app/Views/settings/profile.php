<div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
    <div class="mb-8">
        <h1 class="text-2xl font-extrabold text-slate-900 tracking-tight">Account Settings</h1>
        <p class="text-sm text-slate-500 mt-1">Manage your profile details, password, and account preferences.</p>
    </div>

    <?php if (!empty($successMsg)): ?>
        <div class="mb-6 p-4 bg-emerald-50 border border-emerald-200 text-emerald-800 text-sm rounded-xl">
            <?= \App\Core\View::escape($successMsg) ?>
        </div>
    <?php endif; ?>

    <div class="space-y-8">
        <!-- 1. Profile Information -->
        <div class="bg-white p-6 sm:p-8 rounded-2xl border border-slate-200 shadow-xs">
            <h2 class="text-base font-bold text-slate-900 mb-1">Profile Information</h2>
            <p class="text-xs text-slate-500 mb-6">Update your account name and email address.</p>

            <?php if (!empty($errors['profile'])): ?>
                <div class="mb-4 p-3 bg-red-50 border border-red-200 text-red-700 text-xs rounded-lg">
                    <?= \App\Core\View::escape($errors['profile'][0]) ?>
                </div>
            <?php endif; ?>

            <form action="<?= \App\Core\View::escape($appUrl) ?>/settings/profile" method="POST" class="space-y-4 max-w-lg">
                <input type="hidden" name="_csrf" value="<?= \App\Core\View::escape($csrfToken) ?>">

                <div>
                    <label for="name" class="block text-xs font-semibold text-slate-700 uppercase mb-1">Full Name</label>
                    <input type="text" id="name" name="name" required value="<?= \App\Core\View::escape($user->name) ?>"
                           class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm shadow-xs focus:ring-2 focus:ring-blue-500 focus:outline-none">
                </div>

                <div>
                    <label for="email" class="block text-xs font-semibold text-slate-700 uppercase mb-1">Email Address</label>
                    <input type="email" id="email" name="email" required value="<?= \App\Core\View::escape($user->email) ?>"
                           class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm shadow-xs focus:ring-2 focus:ring-blue-500 focus:outline-none">
                </div>

                <button type="submit" class="px-4 py-2 bg-blue-600 hover:bg-blue-700 text-white text-sm font-semibold rounded-lg shadow-xs transition">
                    Save Changes
                </button>
            </form>
        </div>

        <!-- 2. Security / Change Password -->
        <div class="bg-white p-6 sm:p-8 rounded-2xl border border-slate-200 shadow-xs">
            <h2 class="text-base font-bold text-slate-900 mb-1">Change Password</h2>
            <p class="text-xs text-slate-500 mb-6">Ensure your account is protected with a strong, unique password.</p>

            <?php if (!empty($errors['password'])): ?>
                <div class="mb-4 p-3 bg-red-50 border border-red-200 text-red-700 text-xs rounded-lg">
                    <?= \App\Core\View::escape($errors['password'][0]) ?>
                </div>
            <?php endif; ?>

            <form action="<?= \App\Core\View::escape($appUrl) ?>/settings/password" method="POST" class="space-y-4 max-w-lg">
                <input type="hidden" name="_csrf" value="<?= \App\Core\View::escape($csrfToken) ?>">

                <div>
                    <label for="current_password" class="block text-xs font-semibold text-slate-700 uppercase mb-1">Current Password</label>
                    <input type="password" id="current_password" name="current_password" required
                           class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm shadow-xs focus:ring-2 focus:ring-blue-500 focus:outline-none">
                </div>

                <div>
                    <label for="new_password" class="block text-xs font-semibold text-slate-700 uppercase mb-1">New Password (min 8 chars)</label>
                    <input type="password" id="new_password" name="password" required minlength="8"
                           class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm shadow-xs focus:ring-2 focus:ring-blue-500 focus:outline-none">
                </div>

                <div>
                    <label for="new_password_confirmation" class="block text-xs font-semibold text-slate-700 uppercase mb-1">Confirm New Password</label>
                    <input type="password" id="new_password_confirmation" name="password_confirmation" required minlength="8"
                           class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm shadow-xs focus:ring-2 focus:ring-blue-500 focus:outline-none">
                </div>

                <button type="submit" class="px-4 py-2 bg-slate-900 hover:bg-black text-white text-sm font-semibold rounded-lg shadow-xs transition">
                    Update Password
                </button>
            </form>
        </div>

        <!-- 3. Danger Zone / Delete Account -->
        <div class="bg-red-50/50 p-6 sm:p-8 rounded-2xl border border-red-200">
            <h2 class="text-base font-bold text-red-900 mb-1">Danger Zone</h2>
            <p class="text-xs text-red-700 mb-6">Permanently delete your account and all saved requests, history, and captured events. This action is irreversible.</p>

            <?php if (!empty($errors['delete'])): ?>
                <div class="mb-4 p-3 bg-red-100 border border-red-300 text-red-800 text-xs rounded-lg">
                    <?= \App\Core\View::escape($errors['delete'][0]) ?>
                </div>
            <?php endif; ?>

            <form action="<?= \App\Core\View::escape($appUrl) ?>/settings/account/delete" method="POST" class="space-y-4 max-w-lg">
                <input type="hidden" name="_csrf" value="<?= \App\Core\View::escape($csrfToken) ?>">

                <div>
                    <label for="confirm_delete" class="block text-xs font-semibold text-red-900 uppercase mb-1">
                        Type <span class="font-mono lowercase text-red-600 bg-red-100 px-1 py-0.5 rounded">delete my account</span> to confirm
                    </label>
                    <input type="text" id="confirm_delete" name="confirm_delete" required placeholder="delete my account"
                           class="w-full px-3 py-2 border border-red-300 rounded-lg text-sm shadow-xs focus:ring-2 focus:ring-red-500 focus:outline-none">
                </div>

                <div>
                    <label for="delete_password" class="block text-xs font-semibold text-red-900 uppercase mb-1">Your Password</label>
                    <input type="password" id="delete_password" name="password" required
                           class="w-full px-3 py-2 border border-red-300 rounded-lg text-sm shadow-xs focus:ring-2 focus:ring-red-500 focus:outline-none">
                </div>

                <button type="submit" onclick="return confirm('Are you absolutely sure you want to permanently delete your account? All data will be wiped.');"
                        class="px-4 py-2 bg-red-600 hover:bg-red-700 text-white text-sm font-semibold rounded-lg shadow-xs transition">
                    Permanently Delete Account
                </button>
            </form>
        </div>
    </div>
</div>
