<?php
    $uObj = $profileUser ?? null;
    $uName = is_object($uObj) ? $uObj->name : (is_array($user) ? ($user['name'] ?? '') : ($user->name ?? ''));
    $uEmail = is_object($uObj) ? $uObj->email : (is_array($user) ? ($user['email'] ?? '') : ($user->email ?? ''));
    $uRole = is_object($uObj) ? $uObj->role : (is_array($user) ? ($user['role'] ?? 'user') : ($user->role ?? 'user'));
    $uVerifiedAt = is_object($uObj) ? $uObj->email_verified_at : (is_array($user) ? ($user['email_verified_at'] ?? null) : ($user->email_verified_at ?? null));
?>
<div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
    <div class="mb-8 border-b border-slate-200/80 pb-6">
        <div class="flex items-center gap-2 mb-1.5">
            <span class="inline-flex items-center px-2 py-0.5 rounded text-[10px] font-mono font-bold uppercase tracking-wider bg-slate-100 text-slate-700 border border-slate-200">
                User Preferences
            </span>
            <span class="text-xs text-slate-400 font-mono">&bull; Security &amp; Credentials</span>
        </div>
        <h1 class="text-2xl sm:text-3xl font-extrabold text-slate-900 tracking-tight">Account Settings</h1>
        <p class="text-xs sm:text-sm text-slate-500 mt-1">Manage your profile details, password, and account preferences.</p>
    </div>

    <?php if (!empty($successMsg)): ?>
        <div class="mb-6 p-4 bg-emerald-50 border border-emerald-200 text-emerald-800 text-xs sm:text-sm rounded-xl flex items-center gap-2.5">
            <svg class="w-4 h-4 text-emerald-600 shrink-0" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"></path></svg>
            <span><?= \App\Core\View::escape($successMsg) ?></span>
        </div>
    <?php endif; ?>

    <div class="space-y-8">
        <!-- 1. Profile Information -->
        <div class="card-lift bg-white p-6 sm:p-8 rounded-2xl border border-slate-200/90 shadow-xs">
            <div class="flex items-center justify-between mb-1">
                <h2 class="text-base font-bold text-slate-900">Profile Information</h2>
                <div class="flex items-center gap-2">
                    <?php if (!empty($uVerifiedAt)): ?>
                        <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-[10px] font-mono font-bold bg-emerald-50 text-emerald-700 border border-emerald-200">
                            Email Verified
                        </span>
                    <?php else: ?>
                        <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-[10px] font-mono font-bold bg-amber-50 text-amber-700 border border-amber-200">
                            Unverified
                        </span>
                    <?php endif; ?>
                </div>
            </div>
            <p class="text-xs text-slate-500 mb-6">Update your account name and email address.</p>

            <?php if (!empty($errors['profile'])): ?>
                <div class="mb-4 p-3.5 bg-rose-50 border border-rose-200 text-rose-700 text-xs rounded-xl flex items-center gap-2">
                    <svg class="w-4 h-4 text-rose-600 shrink-0" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zM8.707 7.293a1 1 0 00-1.414 1.414L8.586 10l-1.293 1.293a1 1 0 101.414 1.414L10 11.414l1.293 1.293a1 1 0 001.414-1.414L11.414 10l1.293-1.293a1 1 0 00-1.414-1.414L10 8.586 8.707 7.293z" clip-rule="evenodd"></path></svg>
                    <span><?= \App\Core\View::escape($errors['profile'][0]) ?></span>
                </div>
            <?php endif; ?>

            <form action="<?= \App\Core\View::escape($appUrl) ?>/settings/profile" method="POST" class="space-y-4 max-w-lg">
                <input type="hidden" name="_csrf" value="<?= \App\Core\View::escape($csrfToken) ?>">

                <div>
                    <label for="name" class="block text-[11px] font-mono font-bold text-slate-700 uppercase tracking-wider mb-1.5">Full Name</label>
                    <input type="text" id="name" name="name" required value="<?= \App\Core\View::escape($uName) ?>"
                           class="w-full px-3.5 py-2.5 border border-slate-300 rounded-xl text-sm focus:ring-2 focus:ring-blue-500 focus:border-blue-500 focus:outline-none transition">
                </div>

                <div>
                    <label for="email" class="block text-[11px] font-mono font-bold text-slate-700 uppercase tracking-wider mb-1.5">Email Address</label>
                    <input type="email" id="email" name="email" required value="<?= \App\Core\View::escape($uEmail) ?>"
                           class="w-full px-3.5 py-2.5 border border-slate-300 rounded-xl text-sm font-mono focus:ring-2 focus:ring-blue-500 focus:border-blue-500 focus:outline-none transition">
                </div>

                <div class="pt-2 flex flex-wrap items-center gap-3">
                    <button type="submit" class="btn-press px-5 py-2.5 bg-blue-600 hover:bg-blue-700 text-white text-xs font-semibold rounded-xl shadow-xs transition">
                        Save Changes
                    </button>
                </div>
            </form>

            <?php if (empty($uVerifiedAt)): ?>
                <div class="mt-6 pt-5 border-t border-slate-100 flex flex-col sm:flex-row sm:items-center justify-between gap-3 max-w-lg">
                    <div class="text-xs text-slate-600">
                        Verify your email address via a 6-digit OTP code.
                    </div>
                    <form action="<?= \App\Core\View::escape($appUrl) ?>/verify-email/resend" method="POST">
                        <input type="hidden" name="_csrf" value="<?= \App\Core\View::escape($csrfToken) ?>">
                        <input type="hidden" name="email" value="<?= \App\Core\View::escape($uEmail) ?>">
                        <button type="submit" class="btn-press px-3.5 py-2 bg-slate-900 hover:bg-black text-white text-xs font-semibold rounded-xl transition">
                            Send Verification OTP
                        </button>
                    </form>
                </div>
            <?php endif; ?>
        </div>

        <!-- 2. Security / Change Password -->
        <div class="card-lift bg-white p-6 sm:p-8 rounded-2xl border border-slate-200/90 shadow-xs">
            <div class="flex items-center justify-between mb-1">
                <h2 class="text-base font-bold text-slate-900">Change Password</h2>
                <span class="text-[10px] font-mono font-bold uppercase tracking-wider text-slate-400">Security</span>
            </div>
            <p class="text-xs text-slate-500 mb-6">Ensure your account is protected with a strong, unique password.</p>

            <?php if (!empty($errors['password'])): ?>
                <div class="mb-4 p-3.5 bg-rose-50 border border-rose-200 text-rose-700 text-xs rounded-xl flex items-center gap-2">
                    <svg class="w-4 h-4 text-rose-600 shrink-0" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zM8.707 7.293a1 1 0 00-1.414 1.414L8.586 10l-1.293 1.293a1 1 0 101.414 1.414L10 11.414l1.293 1.293a1 1 0 001.414-1.414L11.414 10l1.293-1.293a1 1 0 00-1.414-1.414L10 8.586 8.707 7.293z" clip-rule="evenodd"></path></svg>
                    <span><?= \App\Core\View::escape($errors['password'][0]) ?></span>
                </div>
            <?php endif; ?>

            <form action="<?= \App\Core\View::escape($appUrl) ?>/settings/password" method="POST" class="space-y-4 max-w-lg">
                <input type="hidden" name="_csrf" value="<?= \App\Core\View::escape($csrfToken) ?>">

                <div>
                    <label for="current_password" class="block text-[11px] font-mono font-bold text-slate-700 uppercase tracking-wider mb-1.5">Current Password</label>
                    <div class="relative">
                        <input type="password" id="current_password" name="current_password" required
                               class="w-full pl-3.5 pr-10 py-2.5 border border-slate-300 rounded-xl text-sm focus:ring-2 focus:ring-blue-500 focus:border-blue-500 focus:outline-none transition">
                        <?= \App\Core\View::passwordToggleButton('Show current password') ?>
                    </div>
                </div>

                <div>
                    <label for="new_password" class="block text-[11px] font-mono font-bold text-slate-700 uppercase tracking-wider mb-1.5">New Password (min 8 chars)</label>
                    <div class="relative">
                        <input type="password" id="new_password" name="password" required minlength="8"
                               class="w-full pl-3.5 pr-10 py-2.5 border border-slate-300 rounded-xl text-sm focus:ring-2 focus:ring-blue-500 focus:border-blue-500 focus:outline-none transition">
                        <?= \App\Core\View::passwordToggleButton('Show new password') ?>
                    </div>
                </div>

                <div>
                    <label for="new_password_confirmation" class="block text-[11px] font-mono font-bold text-slate-700 uppercase tracking-wider mb-1.5">Confirm New Password</label>
                    <div class="relative">
                        <input type="password" id="new_password_confirmation" name="password_confirmation" required minlength="8"
                               class="w-full pl-3.5 pr-10 py-2.5 border border-slate-300 rounded-xl text-sm focus:ring-2 focus:ring-blue-500 focus:border-blue-500 focus:outline-none transition">
                        <?= \App\Core\View::passwordToggleButton('Show confirm password') ?>
                    </div>
                </div>

                <div class="pt-2">
                    <button type="submit" class="btn-press px-5 py-2.5 bg-slate-900 hover:bg-black text-white text-xs font-semibold rounded-xl shadow-xs transition">
                        Update Password
                    </button>
                </div>
            </form>
        </div>

        <?php if ($uRole !== 'super_admin'): ?>
        <!-- 3. Danger Zone / Delete Account (Users Only) -->
        <div class="bg-rose-50/60 p-6 sm:p-8 rounded-2xl border border-rose-200/90 shadow-xs">
            <div class="flex items-center gap-2 mb-1">
                <span class="w-2 h-2 rounded-full bg-rose-600"></span>
                <h2 class="text-base font-bold text-rose-950">Danger Zone</h2>
            </div>
            <p class="text-xs text-rose-800 mb-6 leading-relaxed">Permanently delete your account and all saved requests, history, and captured events. This action is irreversible.</p>

            <?php if (!empty($errors['delete'])): ?>
                <div class="mb-4 p-3.5 bg-rose-100 border border-rose-300 text-rose-900 text-xs rounded-xl flex items-center gap-2">
                    <svg class="w-4 h-4 text-rose-600 shrink-0" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zM8.707 7.293a1 1 0 00-1.414 1.414L8.586 10l-1.293 1.293a1 1 0 101.414 1.414L10 11.414l1.293 1.293a1 1 0 001.414-1.414L11.414 10l1.293-1.293a1 1 0 00-1.414-1.414L10 8.586 8.707 7.293z" clip-rule="evenodd"></path></svg>
                    <span><?= \App\Core\View::escape($errors['delete'][0]) ?></span>
                </div>
            <?php endif; ?>

            <form action="<?= \App\Core\View::escape($appUrl) ?>/settings/account/delete" method="POST" class="space-y-4 max-w-lg">
                <input type="hidden" name="_csrf" value="<?= \App\Core\View::escape($csrfToken) ?>">

                <div>
                    <label for="confirm_delete" class="block text-[11px] font-mono font-bold text-rose-950 uppercase tracking-wider mb-1.5">
                        Type <span class="font-mono lowercase text-rose-700 bg-rose-100 px-1.5 py-0.5 rounded border border-rose-200">delete my account</span> to confirm
                    </label>
                    <input type="text" id="confirm_delete" name="confirm_delete" required placeholder="delete my account"
                           class="w-full px-3.5 py-2.5 border border-rose-300 rounded-xl text-sm font-mono focus:ring-2 focus:ring-rose-500 focus:outline-none transition">
                </div>

                <div>
                    <label for="delete_password" class="block text-[11px] font-mono font-bold text-rose-950 uppercase tracking-wider mb-1.5">Your Password</label>
                    <div class="relative">
                        <input type="password" id="delete_password" name="password" required
                               class="w-full pl-3.5 pr-10 py-2.5 border border-rose-300 rounded-xl text-sm focus:ring-2 focus:ring-rose-500 focus:outline-none transition">
                        <?= \App\Core\View::passwordToggleButton('Show password') ?>
                    </div>
                </div>

                <div class="pt-2">
                    <button type="submit" onclick="return confirm('Are you absolutely sure you want to permanently delete your account? All data will be wiped.');"
                            class="btn-press px-5 py-2.5 bg-rose-600 hover:bg-rose-700 text-white text-xs font-semibold rounded-xl shadow-xs transition">
                        Permanently Delete Account
                    </button>
                </div>
            </form>
        </div>
        <?php endif; ?>
    </div>
</div>
