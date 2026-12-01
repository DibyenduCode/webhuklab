<?php $activeTab = $activeTab ?? 'overview'; ?>
<div class="border-b border-slate-200 mb-8">
    <nav class="-mb-px flex flex-wrap gap-6 text-xs sm:text-sm">
        <a href="<?= \App\Core\View::escape($appUrl) ?>/admin"
           class="border-b-2 pb-3 px-1 transition <?= $activeTab === 'overview' ? 'border-purple-600 font-bold text-purple-700' : 'border-transparent font-medium text-slate-500 hover:text-slate-800 hover:border-slate-300' ?>">
            Overview &amp; Metrics
        </a>
        <a href="<?= \App\Core\View::escape($appUrl) ?>/admin/users"
           class="border-b-2 pb-3 px-1 transition <?= $activeTab === 'users' ? 'border-purple-600 font-bold text-purple-700' : 'border-transparent font-medium text-slate-500 hover:text-slate-800 hover:border-slate-300' ?>">
            Users &amp; Accounts
        </a>
        <a href="<?= \App\Core\View::escape($appUrl) ?>/admin/smtp"
           class="border-b-2 pb-3 px-1 inline-flex items-center gap-1.5 transition <?= $activeTab === 'smtp' ? 'border-purple-600 font-bold text-purple-700' : 'border-transparent font-medium text-slate-500 hover:text-slate-800 hover:border-slate-300' ?>">
            <span>SMTP &amp; Email</span>
            <span class="px-1.5 py-0.5 rounded text-[10px] font-mono font-bold bg-purple-50 text-purple-700 border border-purple-200">MAIL</span>
        </a>
        <a href="<?= \App\Core\View::escape($appUrl) ?>/admin/audit-logs"
           class="border-b-2 pb-3 px-1 transition <?= $activeTab === 'audit' ? 'border-purple-600 font-bold text-purple-700' : 'border-transparent font-medium text-slate-500 hover:text-slate-800 hover:border-slate-300' ?>">
            Security Audit Logs
        </a>
    </nav>
</div>
