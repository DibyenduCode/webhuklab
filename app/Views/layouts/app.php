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
                        <span class="mr-2 inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-[11px] font-mono font-bold bg-purple-50 text-purple-700 border border-purple-200">
                            <span class="w-1.5 h-1.5 rounded-full bg-purple-600"></span>
                            Super Admin
                        </span>
                        <a href="<?= \App\Core\View::escape($appUrl) ?>/admin"
                           class="px-3 py-2 rounded-md text-sm font-medium transition <?= $currentPath === '/admin' ? 'bg-purple-50 text-purple-700 font-semibold' : 'text-slate-600 hover:text-slate-900 hover:bg-slate-100' ?>">
                            Dashboard
                        </a>
                        <a href="<?= \App\Core\View::escape($appUrl) ?>/admin/users"
                           class="px-3 py-2 rounded-md text-sm font-medium transition <?= str_contains($currentPath, '/admin/users') ? 'bg-purple-50 text-purple-700 font-semibold' : 'text-slate-600 hover:text-slate-900 hover:bg-slate-100' ?>">
                            Users &amp; Activity
                        </a>
                        <a href="<?= \App\Core\View::escape($appUrl) ?>/admin/smtp"
                           class="px-3 py-2 rounded-md text-sm font-medium transition <?= str_contains($currentPath, '/admin/smtp') ? 'bg-purple-50 text-purple-700 font-semibold' : 'text-slate-600 hover:text-slate-900 hover:bg-slate-100' ?>">
                            SMTP &amp; Email
                        </a>
                        <a href="<?= \App\Core\View::escape($appUrl) ?>/admin/audit-logs"
                           class="px-3 py-2 rounded-md text-sm font-medium transition <?= str_contains($currentPath, '/admin/audit-logs') ? 'bg-purple-50 text-purple-700 font-semibold' : 'text-slate-600 hover:text-slate-900 hover:bg-slate-100' ?>">
                            Audit Logs
                        </a>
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
        <div class="md:hidden border-t border-slate-200 px-4 py-2 flex items-center justify-around bg-slate-50 text-xs font-medium text-slate-600">
            <?php if ($role === 'super_admin'): ?>
                <a href="<?= \App\Core\View::escape($appUrl) ?>/admin" class="<?= $currentPath === '/admin' ? 'text-purple-700 font-bold' : '' ?>">Overview</a>
                <a href="<?= \App\Core\View::escape($appUrl) ?>/admin/users" class="<?= str_contains($currentPath, '/admin/users') ? 'text-purple-700 font-bold' : '' ?>">Users</a>
                <a href="<?= \App\Core\View::escape($appUrl) ?>/admin/smtp" class="<?= str_contains($currentPath, '/admin/smtp') ? 'text-purple-700 font-bold' : '' ?>">SMTP</a>
                <a href="<?= \App\Core\View::escape($appUrl) ?>/admin/audit-logs" class="<?= str_contains($currentPath, '/admin/audit-logs') ? 'text-purple-700 font-bold' : '' ?>">Audit</a>
            <?php else: ?>
                <a href="<?= \App\Core\View::escape($appUrl) ?>/dashboard" class="<?= str_contains($currentPath, '/dashboard') ? 'text-blue-600 font-bold' : '' ?>">Dashboard</a>
                <a href="<?= \App\Core\View::escape($appUrl) ?>/requests/new" class="<?= str_contains($currentPath, '/requests') ? 'text-blue-600 font-bold' : '' ?>">New</a>
                <a href="<?= \App\Core\View::escape($appUrl) ?>/history" class="<?= str_contains($currentPath, '/history') ? 'text-blue-600 font-bold' : '' ?>">History</a>
                <a href="<?= \App\Core\View::escape($appUrl) ?>/catchers" class="<?= str_contains($currentPath, '/catchers') ? 'text-blue-600 font-bold' : '' ?>">Catchers</a>
                <a href="<?= \App\Core\View::escape($appUrl) ?>/collections" class="<?= str_contains($currentPath, '/collections') ? 'text-blue-600 font-bold' : '' ?>">Collections</a>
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
    <main class="flex-1">
        <?= $content ?>
    </main>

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
</body>
</html>
