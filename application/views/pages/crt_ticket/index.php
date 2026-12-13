<?php
$activeTheme = function_exists('ui_theme') ? ui_theme() : 'dark';
$firstName   = isset($this->session) ? (string) $this->session->userdata('firstname') : '';
$lastName    = isset($this->session) ? (string) $this->session->userdata('lastname') : '';
$roleName    = isset($this->session) ? (string) ($this->session->userdata('role_name') ?: 'Employee') : 'Employee';
$initials    = strtoupper(substr(trim($firstName), 0, 1) . substr(trim($lastName), 0, 1)) ?: 'U';
$canViewEmp  = function_exists('rbac_can') && rbac_can('employees.view');
?>
<!DOCTYPE html>
<html lang="en" data-theme="<?= html_escape($activeTheme) ?>">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>Create Ticket — Ticketing System</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="preconnect" href="https://fonts.googleapis.com" />
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:ital,opsz,wght@0,9..40,400;0,9..40,500;0,9..40,600;0,9..40,700&family=JetBrains+Mono:wght@400;500&display=swap" rel="stylesheet" />
    <link rel="stylesheet" href="<?= base_url('assets/CSS/theme.css') ?>" />
    <link rel="stylesheet" href="<?= base_url('assets/CSS/create_ticket.css') ?>?v=<?= @filemtime(FCPATH . 'assets/CSS/create_ticket.css') ?: '1' ?>" />
</head>
<body class="min-h-screen">

    <nav class="sd-nav fixed w-full z-30 top-0 start-0">
        <div class="w-full mx-auto flex items-center justify-between px-5 sm:px-6 lg:px-8 py-3">
            <div class="flex items-center gap-6">
                <a href="<?= base_url('tickets/dashboard') ?>" class="flex items-center gap-2.5">
                    <span class="w-8 h-8 rounded-lg flex items-center justify-center bg-[#303741] border border-[#414955] text-[#5B8DEF]">
                        <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="M2 9a3 3 0 0 1 0 6v2a2 2 0 0 0 2 2h16a2 2 0 0 0 2-2v-2a3 3 0 0 1 0-6V7a2 2 0 0 0-2-2H4a2 2 0 0 0-2 2Z" />
                            <path d="M13 5v2" />
                            <path d="M13 17v2" />
                            <path d="M13 11v2" />
                        </svg>
                    </span>
                    <span class="self-center text-[0.95rem] font-semibold tracking-[-0.015em] whitespace-nowrap text-[#E6E9EF]">
                        Ticketing
                    </span>
                </a>

                <ul class="hidden md:flex items-center gap-1">
                    <li>
                        <a href="<?= base_url('tickets/dashboard') ?>" class="sd-nav-link block">Dashboard</a>
                    </li>
                    <li>
                        <a href="<?= base_url('all/tickets') ?>" class="sd-nav-link block">Tickets</a>
                    </li>
                    <?php if ($canViewEmp): ?>
                        <li>
                            <a href="<?= base_url('employees') ?>" class="sd-nav-link block">Employees</a>
                        </li>
                    <?php endif; ?>
                </ul>
            </div>

            <div class="flex items-center gap-3">
                <button type="button"
                        id="theme_toggle_btn"
                        aria-label="Switch color theme"
                        aria-pressed="<?= $activeTheme === 'dark' ? 'true' : 'false' ?>"
                        title="<?= $activeTheme === 'dark' ? 'Switch to light mode' : 'Switch to soft dark mode' ?>"
                        class="w-9 h-9 rounded-[10px] flex items-center justify-center text-[#A1AAB7] hover:text-[#E6E9EF] hover:bg-[#303741] border border-transparent hover:border-[#414955]">
                    <svg class="sd-icon-sun w-[18px] h-[18px]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <circle cx="12" cy="12" r="4" />
                        <path d="M12 2v2" /><path d="M12 20v2" />
                        <path d="m4.93 4.93 1.41 1.41" /><path d="m17.66 17.66 1.41 1.41" />
                        <path d="M2 12h2" /><path d="M20 12h2" />
                        <path d="m6.34 17.66-1.41 1.41" /><path d="m19.07 4.93-1.41 1.41" />
                    </svg>
                    <svg class="sd-icon-moon w-[18px] h-[18px]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M12 3a6 6 0 0 0 9 9 9 9 0 1 1-9-9Z" />
                    </svg>
                </button>

                <div class="flex items-center gap-2.5 pl-1.5 pr-2 py-1">
                    <div class="w-8 h-8 rounded-full bg-[#303741] border border-[#414955] text-[#E6E9EF] text-xs font-semibold flex items-center justify-center">
                        <?= html_escape($initials) ?>
                    </div>
                    <div class="hidden sm:block text-left leading-tight">
                        <div class="text-[0.8125rem] font-medium text-[#E6E9EF]">
                            <?= html_escape(trim($firstName . ' ' . $lastName) ?: 'User') ?>
                        </div>
                        <div class="text-[11px] text-[#A1AAB7]">
                            <?= html_escape($roleName) ?>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </nav>

    <?php $this->load->view('pages/crt_ticket/post'); ?>
    <?php $this->load->view('pages/partials/alertify'); ?>

    <script>
        (function () {
            const btn = document.getElementById('theme_toggle_btn');
            if (!btn) return;
            btn.addEventListener('click', function () {
                const html = document.documentElement;
                const current = html.getAttribute('data-theme') === 'light' ? 'light' : 'dark';
                const next = current === 'dark' ? 'light' : 'dark';
                html.setAttribute('data-theme', next);
                document.cookie = 'tkt_theme=' + next + '; path=/; max-age=31536000; SameSite=Lax';
                btn.setAttribute('aria-pressed', next === 'dark' ? 'true' : 'false');
                btn.title = next === 'dark' ? 'Switch to light mode' : 'Switch to soft dark mode';
                window.dispatchEvent(new CustomEvent('themechange', { detail: { theme: next } }));
            });
        })();
    </script>
    <script src="<?= base_url('assets/JavaScript/jquery-4.0.0.min.js') ?>"></script>
    <script src="<?= base_url('assets/JavaScript/create_ticket.js') ?>?v=<?= @filemtime(FCPATH . 'assets/JavaScript/create_ticket.js') ?: '1' ?>"></script>
</body>
</html>
