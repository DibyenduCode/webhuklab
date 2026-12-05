<!DOCTYPE html>
<html lang="en" class="h-full bg-slate-50">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= \App\Core\View::escape($pageTitle ?? 'WebhookLab') ?> - <?= \App\Core\View::escape($appName) ?></title>
    <link rel="icon" type="image/png" href="<?= \App\Core\View::escape($appUrl) ?>/assets/images/logo.png">
    
    <!-- Google Fonts: IBM Plex Sans & IBM Plex Mono -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=IBM+Plex+Sans:wght@400;500;600;700&family=IBM+Plex+Mono:wght@400;500;600&display=swap" rel="stylesheet">

    <!-- Taste Skill Micro-Interactions -->
    <link rel="stylesheet" href="<?= \App\Core\View::escape($appUrl) ?>/assets/motion/motion.css">

    <!-- Tailwind CSS CDN -->
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    fontFamily: {
                        sans: ['"IBM Plex Sans"', 'system-ui', '-apple-system', 'sans-serif'],
                        mono: ['"IBM Plex Mono"', 'ui-monospace', 'Menlo', 'monospace'],
                    },
                    colors: {
                        brand: {
                            50: '#eff6ff',
                            100: '#dbeafe',
                            500: '#3b82f6',
                            600: '#2563eb',
                            700: '#1d4ed8',
                            900: '#1e3a8a',
                        }
                    }
                }
            }
        }
    </script>
    <style>
        [x-cloak] { display: none !important; }
        .card-lift {
            transition: transform 0.2s cubic-bezier(0.16, 1, 0.3, 1), box-shadow 0.2s cubic-bezier(0.16, 1, 0.3, 1);
        }
        .card-lift:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 25px -5px rgba(15, 23, 42, 0.08), 0 8px 10px -6px rgba(15, 23, 42, 0.04);
        }
        .btn-press:active {
            transform: scale(0.98);
        }
    </style>
</head>
<body class="h-full flex flex-col font-sans antialiased text-slate-800">
    <?php
        $currentPath = parse_url($_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH);
        $role = $_SESSION['user_role'] ?? null;
        $userName = $_SESSION['user_name'] ?? 'User';
        $userEmail = $_SESSION['user_email'] ?? '';
    ?>

    <!-- Navigation Bar -->
    <header class="bg-white border-b border-slate-200 sticky top-0 z-30 shadow-xs">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="flex items-center justify-between h-16">
                <!-- Brand & Logo -->
                <div class="flex items-center gap-6">
                    <a href="<?= \App\Core\View::escape($appUrl) ?><?= $role === 'super_admin' ? '/admin' : ($user ? '/dashboard' : '/') ?>" class="flex items-center">
                        <img src="<?= \App\Core\View::escape($appUrl) ?>/assets/images/logo.png" alt="WebhookLab" class="h-8 sm:h-9 w-auto object-contain">
                    </a>

                    <?php if (!empty($user)): ?>
                    <!-- Desktop Nav Links -->
                    <nav class="hidden md:flex items-center space-x-1" aria-label="Main Navigation">
                        <?php if ($role === 'super_admin'): ?>
                        <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-[11px] font-mono font-bold bg-purple-50 text-purple-700 border border-purple-200">
                            <span class="w-2 h-2 rounded-full bg-purple-600 animate-pulse"></span>
                            Super Admin Control Plane
                        </span>
                        <?php else: ?>
                        <a href="<?= \App\Core\View::escape($appUrl) ?>/dashboard"
                           class="px-3 py-2 rounded-md text-sm font-medium transition <?= str_contains($currentPath, '/dashboard') ? 'bg-blue-50 text-blue-700 font-semibold' : 'text-slate-600 hover:text-slate-900 hover:bg-slate-100' ?>">
                            Dashboard
                        </a>
                        <a href="<?= \App\Core\View::escape($appUrl) ?>/requests/new"
                           class="px-3 py-2 rounded-md text-sm font-medium transition <?= str_contains($currentPath, '/requests') ? 'bg-blue-50 text-blue-700 font-semibold' : 'text-slate-600 hover:text-slate-900 hover:bg-slate-100' ?>">
                            New Request
                        </a>
                        <a href="<?= \App\Core\View::escape($appUrl) ?>/history"
                           class="px-3 py-2 rounded-md text-sm font-medium transition <?= str_contains($currentPath, '/history') ? 'bg-blue-50 text-blue-700 font-semibold' : 'text-slate-600 hover:text-slate-900 hover:bg-slate-100' ?>">
                            History
                        </a>
                        <a href="<?= \App\Core\View::escape($appUrl) ?>/catchers"
                           class="px-3 py-2 rounded-md text-sm font-medium transition <?= str_contains($currentPath, '/catchers') ? 'bg-blue-50 text-blue-700 font-semibold' : 'text-slate-600 hover:text-slate-900 hover:bg-slate-100' ?>">
                            Catchers
                        </a>
                        <a href="<?= \App\Core\View::escape($appUrl) ?>/collections"
                           class="px-3 py-2 rounded-md text-sm font-medium transition <?= str_contains($currentPath, '/collections') ? 'bg-blue-50 text-blue-700 font-semibold' : 'text-slate-600 hover:text-slate-900 hover:bg-slate-100' ?>">
                            Collections
                        </a>
                        <?php endif; ?>
                    </nav>
                    <?php endif; ?>
                </div>

                <!-- Right Side Profile / Auth Buttons -->
                <div class="flex items-center gap-3">
                    <?php if (!empty($user)): ?>
                        <div class="hidden sm:flex flex-col text-right">
                            <span class="text-sm font-semibold text-slate-900"><?= \App\Core\View::escape($userName) ?></span>
                            <span class="text-xs text-slate-500"><?= \App\Core\View::escape($userEmail) ?></span>
                        </div>

                        <a href="<?= \App\Core\View::escape($appUrl) ?>/settings/profile"
                           class="p-2 text-slate-500 hover:text-slate-700 hover:bg-slate-100 rounded-lg transition" title="Account Settings">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z"></path>
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"></path>
                            </svg>
                        </a>

                        <form action="<?= \App\Core\View::escape($appUrl) ?>/logout" method="POST" class="inline">
                            <input type="hidden" name="_csrf" value="<?= \App\Core\View::escape($csrfToken) ?>">
                            <button type="submit"
                                    class="px-3 py-1.5 text-xs font-semibold text-red-600 hover:text-red-700 hover:bg-red-50 border border-red-200 rounded-lg transition">
                                Logout
                            </button>
                        </form>
                    <?php else: ?>
                        <a href="<?= \App\Core\View::escape($appUrl) ?>/login" class="text-sm font-semibold text-slate-700 hover:text-slate-900 px-3 py-2">Sign in</a>
                        <a href="<?= \App\Core\View::escape($appUrl) ?>/register" class="px-4 py-2 bg-blue-600 hover:bg-blue-700 text-white text-sm font-semibold rounded-lg shadow-xs transition">
                            Create Free Account
                        </a>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <?php if (!empty($user)): ?>
        <!-- Mobile Navigation Row -->
        <div class="lg:hidden border-t border-slate-200 px-3 py-2 flex items-center justify-around bg-slate-50 text-xs font-medium text-slate-600 overflow-x-auto gap-2">
            <?php if ($role === 'super_admin'): ?>
                <a href="<?= \App\Core\View::escape($appUrl) ?>/admin" class="whitespace-nowrap <?= str_ends_with((string) $currentPath, '/admin') ? 'text-purple-700 font-bold' : '' ?>">Overview</a>
                <a href="<?= \App\Core\View::escape($appUrl) ?>/admin/users" class="whitespace-nowrap <?= str_contains((string) $currentPath, '/admin/users') ? 'text-purple-700 font-bold' : '' ?>">Users</a>
                <a href="<?= \App\Core\View::escape($appUrl) ?>/admin/plans" class="whitespace-nowrap <?= str_contains((string) $currentPath, '/admin/plans') ? 'text-purple-700 font-bold' : '' ?>">Plans</a>
                <a href="<?= \App\Core\View::escape($appUrl) ?>/admin/smtp" class="whitespace-nowrap <?= str_contains((string) $currentPath, '/admin/smtp') ? 'text-purple-700 font-bold' : '' ?>">SMTP</a>
                <a href="<?= \App\Core\View::escape($appUrl) ?>/admin/audit-logs" class="whitespace-nowrap <?= str_contains((string) $currentPath, '/admin/audit-logs') ? 'text-purple-700 font-bold' : '' ?>">Audit</a>
            <?php else: ?>
                <a href="<?= \App\Core\View::escape($appUrl) ?>/dashboard" class="<?= str_contains((string) $currentPath, '/dashboard') ? 'text-blue-600 font-bold' : '' ?>">Dashboard</a>
                <a href="<?= \App\Core\View::escape($appUrl) ?>/requests/new" class="<?= str_contains((string) $currentPath, '/requests') ? 'text-blue-600 font-bold' : '' ?>">New</a>
                <a href="<?= \App\Core\View::escape($appUrl) ?>/history" class="<?= str_contains((string) $currentPath, '/history') ? 'text-blue-600 font-bold' : '' ?>">History</a>
                <a href="<?= \App\Core\View::escape($appUrl) ?>/catchers" class="<?= str_contains((string) $currentPath, '/catchers') ? 'text-blue-600 font-bold' : '' ?>">Catchers</a>
                <a href="<?= \App\Core\View::escape($appUrl) ?>/collections" class="<?= str_contains((string) $currentPath, '/collections') ? 'text-blue-600 font-bold' : '' ?>">Collections</a>
            <?php endif; ?>
        </div>
        <?php endif; ?>
    </header>

    <!-- Global Flash Notifications -->
    <?php if (!empty($_SESSION['_flash_success'])): ?>
        <div class="bg-emerald-50 border-b border-emerald-200 px-4 py-3 text-center text-sm font-medium text-emerald-800">
            <?= \App\Core\View::escape($_SESSION['_flash_success']) ?>
            <?php unset($_SESSION['_flash_success']); ?>
        </div>
    <?php endif; ?>

    <?php if (!empty($_SESSION['_flash_error'])): ?>
        <div class="bg-red-50 border-b border-red-200 px-4 py-3 text-center text-sm font-medium text-red-800">
            <?= \App\Core\View::escape($_SESSION['_flash_error']) ?>
            <?php unset($_SESSION['_flash_error']); ?>
        </div>
    <?php endif; ?>

    <!-- Main Workspace Content -->
    <?php if (!empty($user) && $role === 'super_admin'): ?>
        <?php
            $sidebarMode = 'free';
            try {
                $sidebarMode = (new \App\Services\PlanService())->getPlatformMode();
            } catch (\Throwable $e) {
                $sidebarMode = 'free';
            }
            $isOverviewActive = str_ends_with((string) $currentPath, '/admin');
            $isUsersActive = str_contains((string) $currentPath, '/admin/users');
            $isPlansActive = str_contains((string) $currentPath, '/admin/plans');
            $isSmtpActive = str_contains((string) $currentPath, '/admin/smtp');
            $isAuditActive = str_contains((string) $currentPath, '/admin/audit-logs');
            $isProfileActive = str_contains((string) $currentPath, '/settings/profile');
        ?>
        <div class="flex-1 flex">
            <!-- Super Admin Left Sidebar -->
            <aside class="hidden lg:flex lg:flex-col w-64 shrink-0 bg-white border-r border-slate-200/90 justify-between">
                <div class="p-4 space-y-6">
                    <!-- Section 1: Operations -->
                    <div>
                        <div class="px-3 mb-2 text-[10px] font-mono font-bold uppercase tracking-wider text-slate-400">Operations</div>
                        <nav class="space-y-1" aria-label="Super Admin Sidebar">
                            <a href="<?= \App\Core\View::escape($appUrl) ?>/admin"
                               class="flex items-center gap-3 px-3 py-2.5 rounded-xl text-xs font-semibold transition <?= $isOverviewActive ? 'bg-purple-50 text-purple-800 border border-purple-200/80 shadow-xs' : 'text-slate-600 hover:text-slate-900 hover:bg-slate-50' ?>">
                                <svg class="w-4 h-4 shrink-0 <?= $isOverviewActive ? 'text-purple-600' : 'text-slate-400' ?>" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2V6zM14 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2V6zM4 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2v-2zM14 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2v-2z"></path></svg>
                                <span>Overview &amp; Metrics</span>
                            </a>

                            <a href="<?= \App\Core\View::escape($appUrl) ?>/admin/users"
                               class="flex items-center gap-3 px-3 py-2.5 rounded-xl text-xs font-semibold transition <?= $isUsersActive ? 'bg-purple-50 text-purple-800 border border-purple-200/80 shadow-xs' : 'text-slate-600 hover:text-slate-900 hover:bg-slate-50' ?>">
                                <svg class="w-4 h-4 shrink-0 <?= $isUsersActive ? 'text-purple-600' : 'text-slate-400' ?>" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z"></path></svg>
                                <span>Users &amp; Activity</span>
                            </a>
                        </nav>
                    </div>

                    <!-- Section 2: Monetization -->
                    <div>
                        <div class="px-3 mb-2 text-[10px] font-mono font-bold uppercase tracking-wider text-slate-400">Monetization</div>
                        <nav class="space-y-1">
                            <a href="<?= \App\Core\View::escape($appUrl) ?>/admin/plans"
                               class="flex items-center justify-between px-3 py-2.5 rounded-xl text-xs font-semibold transition <?= $isPlansActive ? 'bg-purple-50 text-purple-800 border border-purple-200/80 shadow-xs' : 'text-slate-600 hover:text-slate-900 hover:bg-slate-50' ?>">
                                <span class="flex items-center gap-3">
                                    <svg class="w-4 h-4 shrink-0 <?= $isPlansActive ? 'text-purple-600' : 'text-slate-400' ?>" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 10h18M7 15h1m4 0h1m-7 4h12a3 3 0 003-3V8a3 3 0 00-3-3H6a3 3 0 00-3 3v8a3 3 0 003 3z"></path></svg>
                                    <span>Platform Mode &amp; Plans</span>
                                </span>
                                <span class="px-1.5 py-0.5 rounded text-[9px] font-mono font-bold uppercase <?= $sidebarMode === 'paid' ? 'bg-indigo-100 text-indigo-700' : 'bg-emerald-100 text-emerald-700' ?>">
                                    <?= $sidebarMode === 'paid' ? 'PAID' : 'FREE' ?>
                                </span>
                            </a>
                        </nav>
                    </div>

                    <!-- Section 3: Infrastructure & Security -->
                    <div>
                        <div class="px-3 mb-2 text-[10px] font-mono font-bold uppercase tracking-wider text-slate-400">Infrastructure</div>
                        <nav class="space-y-1">
                            <a href="<?= \App\Core\View::escape($appUrl) ?>/admin/smtp"
                               class="flex items-center gap-3 px-3 py-2.5 rounded-xl text-xs font-semibold transition <?= $isSmtpActive ? 'bg-purple-50 text-purple-800 border border-purple-200/80 shadow-xs' : 'text-slate-600 hover:text-slate-900 hover:bg-slate-50' ?>">
                                <svg class="w-4 h-4 shrink-0 <?= $isSmtpActive ? 'text-purple-600' : 'text-slate-400' ?>" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"></path></svg>
                                <span>SMTP &amp; Email</span>
                            </a>

                            <a href="<?= \App\Core\View::escape($appUrl) ?>/admin/audit-logs"
                               class="flex items-center gap-3 px-3 py-2.5 rounded-xl text-xs font-semibold transition <?= $isAuditActive ? 'bg-purple-50 text-purple-800 border border-purple-200/80 shadow-xs' : 'text-slate-600 hover:text-slate-900 hover:bg-slate-50' ?>">
                                <svg class="w-4 h-4 shrink-0 <?= $isAuditActive ? 'text-purple-600' : 'text-slate-400' ?>" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"></path></svg>
                                <span>Security Audit Logs</span>
                            </a>
                        </nav>
                    </div>

                    <!-- Section 4: Account -->
                    <div>
                        <div class="px-3 mb-2 text-[10px] font-mono font-bold uppercase tracking-wider text-slate-400">Account</div>
                        <nav class="space-y-1">
                            <a href="<?= \App\Core\View::escape($appUrl) ?>/settings/profile"
                               class="flex items-center gap-3 px-3 py-2.5 rounded-xl text-xs font-semibold transition <?= $isProfileActive ? 'bg-purple-50 text-purple-800 border border-purple-200/80 shadow-xs' : 'text-slate-600 hover:text-slate-900 hover:bg-slate-50' ?>">
                                <svg class="w-4 h-4 shrink-0 <?= $isProfileActive ? 'text-purple-600' : 'text-slate-400' ?>" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z"></path><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"></path></svg>
                                <span>Admin Profile</span>
                            </a>
                        </nav>
                    </div>
                </div>

                <!-- Sidebar Footer Status Card -->
                <div class="p-4 border-t border-slate-100">
                    <a href="<?= \App\Core\View::escape($appUrl) ?>/admin/plans" class="block p-3.5 rounded-xl bg-slate-50 hover:bg-slate-100 border border-slate-200/80 transition">
                        <div class="text-[10px] font-mono font-bold uppercase tracking-wider text-slate-400">Pricing Mode</div>
                        <div class="flex items-center justify-between mt-1">
                            <span class="text-xs font-bold text-slate-900">
                                <?= $sidebarMode === 'paid' ? 'Paid with Plans' : 'Fully Free Mode' ?>
                            </span>
                            <span class="w-2 h-2 rounded-full <?= $sidebarMode === 'paid' ? 'bg-indigo-500' : 'bg-emerald-500' ?>"></span>
                        </div>
                    </a>
                </div>
            </aside>

            <main class="flex-1 min-w-0">
                <?= $content ?>
            </main>
        </div>
    <?php else: ?>
    <main class="flex-1">
        <?= $content ?>
    </main>
    <?php endif; ?>

    <!-- Application Footer -->
    <footer class="bg-white border-t border-slate-200 py-6">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 flex flex-col sm:flex-row items-center justify-between text-xs text-slate-500 gap-2">
            <div>
                &copy; <?= date('Y') ?> <?= \App\Core\View::escape($appName) ?>. 100% Free & Developer-First Webhook Utility.
            </div>
            <div class="flex items-center gap-4">
                <span>Permanent User History</span>
                <span>&bull;</span>
                <span>SSRF Safe</span>
                <span>&bull;</span>
                <a href="<?= \App\Core\View::escape($appUrl) ?>/health" class="text-blue-600 hover:underline">API Health</a>
            </div>
        </div>
    </footer>

    <!-- Taste-Skill Motion Engine -->
    <script type="module" src="<?= \App\Core\View::escape($appUrl) ?>/assets/motion/motion.js"></script>
    <script>
        document.addEventListener('click', function (e) {
            var btn = e.target.closest('[data-password-toggle]');
            if (!btn) return;
            var wrapper = btn.closest('.relative') || btn.parentElement;
            var input = wrapper ? wrapper.querySelector('input[type="password"], input[type="text"]') : null;
            if (!input) return;

            var showing = input.type === 'text';
            input.type = showing ? 'password' : 'text';
            btn.setAttribute('aria-label', showing ? 'Show password' : 'Hide password');
            btn.setAttribute('aria-pressed', showing ? 'false' : 'true');

            var eyeOpen = btn.querySelector('[data-eye-open]');
            var eyeClosed = btn.querySelector('[data-eye-closed]');
            if (eyeOpen && eyeClosed) {
                eyeOpen.classList.toggle('hidden', !showing);
                eyeClosed.classList.toggle('hidden', showing);
            }
        });
    </script>
</body>
</html>
