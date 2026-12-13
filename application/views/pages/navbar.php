<?php
$currentUri = trim((string) uri_string(), '/');
$isDash = strpos($currentUri, 'tickets/dashboard') === 0;
$isTickets = strpos($currentUri, 'all/tickets') === 0 || strpos($currentUri, 'ticket/') === 0;
$isEmployees = strpos($currentUri, 'employees') === 0 || strpos($currentUri, 'tickets/account') === 0;
$firstName = (string) $this->session->userdata('firstname');
$lastName  = (string) $this->session->userdata('lastname');
$initials  = strtoupper(substr(trim($firstName), 0, 1) . substr(trim($lastName), 0, 1)) ?: 'U';
$activeTheme = function_exists('ui_theme') ? ui_theme() : 'dark';
?>
<!DOCTYPE html>
<html lang="en" data-theme="<?= html_escape($activeTheme) ?>">

<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://cdn.jsdelivr.net/npm/flowbite@2.3.0/dist/flowbite.min.css" rel="stylesheet" />
    <link rel="preconnect" href="https://fonts.googleapis.com" />
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:ital,opsz,wght@0,9..40,400;0,9..40,500;0,9..40,600;0,9..40,700&family=JetBrains+Mono:wght@400;500&display=swap" rel="stylesheet" />
    <link rel="stylesheet" href="<?= base_url('assets/CSS/theme.css') ?>" />
</head>

<body>
    <?php $tickets = isset($tickets) ? $tickets : []; ?>

    <nav class="sd-nav fixed w-full z-30 top-0 start-0">
        <div class="w-full mx-auto flex flex-wrap items-center justify-between px-5 sm:px-6 lg:px-8 py-3">

            <!-- LEFT SIDE -->
            <div class="flex items-center gap-6">

                <!-- BRAND -->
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

                <!-- NAV LINKS -->
                <div class="hidden w-full md:block md:w-auto" id="navbar-sticky">
                    <ul class="flex flex-col p-3 md:p-0 mt-3 rounded-xl md:mt-0 md:flex-row md:items-center gap-1 bg-[#303741] md:bg-transparent border border-[#414955] md:border-0">

                        <li>
                            <a href="<?= base_url('tickets/dashboard') ?>"
                               class="sd-nav-link block <?= $isDash ? 'is-active' : '' ?>">
                                Dashboard
                            </a>
                        </li>

                        <li>
                            <a id="refactored_btn"
                               href="<?= base_url('all/tickets') ?>"
                               class="sd-nav-link block <?= $isTickets ? 'is-active' : '' ?>">
                                Tickets
                            </a>
                        </li>

                        <?php if (function_exists('rbac_can') && rbac_can('employees.view')): ?>
                            <li>
                                <a href="<?= base_url('employees') ?>"
                                   class="sd-nav-link block <?= $isEmployees ? 'is-active' : '' ?>">
                                    Employees
                                </a>
                            </li>
                        <?php endif; ?>
                    </ul>
                </div>
            </div>

            <!-- RIGHT SIDE -->
            <div class="flex items-center gap-3">

                <!-- CREATE BUTTON -->
                <a href="<?= base_url('create/tickets') ?>"
                   class="sd-btn-primary hidden md:inline-flex items-center gap-1.5 font-medium rounded-[10px] text-[0.8125rem] h-9 px-3.5">
                    <svg class="w-4 h-4"
                        xmlns="http://www.w3.org/2000/svg"
                        viewBox="0 0 24 24"
                        fill="none"
                        stroke="currentColor"
                        stroke-width="2"
                        stroke-linecap="round"
                        stroke-linejoin="round"
                        aria-hidden="true">
                        <path d="M2 9a3 3 0 0 1 0 6v2a2 2 0 0 0 2 2h16a2 2 0 0 0 2-2v-2a3 3 0 0 1 0-6V7a2 2 0 0 0-2-2H4a2 2 0 0 0-2 2Z" />
                        <path d="M9 12h6" />
                        <path d="M12 9v6" />
                    </svg>
                    Create Ticket
                </a>

                <!-- THEME TOGGLE (COOKIE: tkt_theme) -->
                <button type="button"
                        id="theme_toggle_btn"
                        aria-label="Switch color theme"
                        aria-pressed="<?= $activeTheme === 'dark' ? 'true' : 'false' ?>"
                        title="<?= $activeTheme === 'dark' ? 'Switch to light mode' : 'Switch to soft dark mode' ?>"
                        class="w-9 h-9 rounded-[10px] flex items-center justify-center text-[#A1AAB7] hover:text-[#E6E9EF] hover:bg-[#303741] border border-transparent hover:border-[#414955] transition-colors">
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

                <!-- NOTIFICATION -->
                <button type="button" aria-label="Notifications"
                        class="relative w-9 h-9 rounded-[10px] flex items-center justify-center text-[#A1AAB7] hover:text-[#E6E9EF] hover:bg-[#303741] border border-transparent hover:border-[#414955] transition-colors">
                    <svg xmlns="http://www.w3.org/2000/svg"
                        width="18"
                        height="18"
                        viewBox="0 0 24 24"
                        fill="none"
                        stroke="currentColor"
                        stroke-width="2"
                        stroke-linecap="round"
                        stroke-linejoin="round"
                        aria-hidden="true">
                        <path d="M10.268 21a2 2 0 0 0 3.464 0" />
                        <path d="M3.262 15.326A1 1 0 0 0 4 17h16a1 1 0 0 0 .74-1.673C19.41 13.956 18 12.499 18 8A6 6 0 0 0 6 8c0 4.499-1.411 5.956-2.738 7.326" />
                    </svg>
                    <span class="absolute top-2 right-2 inline-flex w-2 h-2 bg-[#DF6B77] rounded-full ring-2 ring-[#292F38]"></span>
                </button>

                <!-- PROFILE DROPDOWN -->
                <div id="profile_dropdown" class="relative flex items-center gap-2.5 cursor-pointer select-none pl-1.5 pr-2 py-1 rounded-[10px] hover:bg-[#303741] border border-transparent hover:border-[#414955] transition-colors">

                    <div class="w-8 h-8 rounded-full bg-[#303741] border border-[#414955] text-[#E6E9EF] text-xs font-semibold flex items-center justify-center">
                        <?= html_escape($initials) ?>
                    </div>

                    <div class="hidden sm:block text-left leading-tight">
                        <div class="text-[0.8125rem] font-medium text-[#E6E9EF]">
                            <?= html_escape(trim($firstName . ' ' . $lastName)) ?>
                        </div>
                        <div class="text-[11px] text-[#A1AAB7]">
                            <?= html_escape($this->session->userdata('role_name') ?: 'Employee') ?>
                        </div>
                    </div>

                    <svg class="hidden sm:block w-3.5 h-3.5 text-[#A1AAB7]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="m6 9 6 6 6-6" />
                    </svg>

                    <!-- DROPDOWN MENU -->
                    <div id="dropdown_menu"
                        class="hidden absolute top-12 right-0 w-52 bg-[#303741] border border-[#414955] rounded-xl shadow-[0_16px_32px_-8px_rgba(10,12,18,0.5)] overflow-hidden z-50">

                        <!-- HEADER -->
                        <div class="px-4 py-3 border-b border-[#414955] bg-[#292F38]">
                            <p class="text-sm font-semibold text-[#E6E9EF] truncate">
                                <?= html_escape(trim($firstName . ' ' . $lastName)) ?>
                            </p>
                            <p class="text-xs text-[#A1AAB7] mt-0.5">
                                <?= html_escape($this->session->userdata('role_name') ?: 'Employee') ?>
                            </p>
                        </div>

                        <!-- MENU -->
                        <ul class="py-1.5 text-sm">
                            <li>
                                <a href="<?= base_url('settings') ?>"
                                    class="flex items-center gap-2.5 px-4 py-2 text-[#E6E9EF] hover:bg-[#373F4B] transition-colors">
                                    <svg class="w-4 h-4 text-[#A1AAB7]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                        <path d="M12.22 2h-.44a2 2 0 0 0-2 2v.18a2 2 0 0 1-1 1.73l-.43.25a2 2 0 0 1-2 0l-.15-.08a2 2 0 0 0-2.73.73l-.22.38a2 2 0 0 0 .73 2.73l.15.1a2 2 0 0 1 1 1.72v.51a2 2 0 0 1-1 1.74l-.15.09a2 2 0 0 0-.73 2.73l.22.38a2 2 0 0 0 2.73.73l.15-.08a2 2 0 0 1 2 0l.43.25a2 2 0 0 1 1 1.73V20a2 2 0 0 0 2 2h.44a2 2 0 0 0 2-2v-.18a2 2 0 0 1 1-1.73l.43-.25a2 2 0 0 1 2 0l.15.08a2 2 0 0 0 2.73-.73l.22-.39a2 2 0 0 0-.73-2.73l-.15-.08a2 2 0 0 1-1-1.74v-.5a2 2 0 0 1 1-1.74l.15-.09a2 2 0 0 0 .73-2.73l-.22-.38a2 2 0 0 0-2.73-.73l-.15.08a2 2 0 0 1-2 0l-.43-.25a2 2 0 0 1-1-1.73V4a2 2 0 0 0-2-2z"/>
                                        <circle cx="12" cy="12" r="3"/>
                                    </svg>
                                    Settings
                                </a>
                            </li>
                            <li>
                                <a href="<?= base_url('Logout') ?>"
                                    class="flex items-center gap-2.5 px-4 py-2 text-[#EB949D] hover:bg-[#DF6B77]/10 transition-colors">
                                    <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                        <path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/>
                                        <polyline points="16 17 21 12 16 7"/>
                                        <line x1="21" x2="9" y1="12" y2="12"/>
                                    </svg>
                                    Logout
                                </a>
                            </li>
                        </ul>

                    </div>
                </div>

                <!-- MOBILE MENU BUTTON -->
                <button data-collapse-toggle="navbar-sticky"
                    type="button"
                    class="inline-flex items-center p-2 w-9 h-9 justify-center text-sm text-[#A1AAB7] rounded-lg md:hidden hover:bg-[#303741] hover:text-[#E6E9EF] focus:outline-none focus:ring-2 focus:ring-[#5B8DEF]/40"
                    aria-controls="navbar-sticky"
                    aria-expanded="false">
                    <span class="sr-only">Open main menu</span>
                    <svg class="w-5 h-5" aria-hidden="true" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h16M4 18h16" />
                    </svg>
                </button>

            </div>
        </div>
    </nav>

    <script src="https://cdn.jsdelivr.net/npm/flowbite@2.3.0/dist/flowbite.min.js"></script>
    <?php $this->load->view('pages/partials/alertify'); ?>

    <script>
        (function () {
            const profileDropdown = document.getElementById('profile_dropdown');
            const dropdownMenu = document.getElementById('dropdown_menu');
            if (!profileDropdown || !dropdownMenu) return;

            profileDropdown.addEventListener('click', (e) => {
                e.stopPropagation();
                dropdownMenu.classList.toggle('hidden');
            });

            document.addEventListener('click', (e) => {
                if (!profileDropdown.contains(e.target)) {
                    dropdownMenu.classList.add('hidden');
                }
            });
        })();

        (function () {
            const btn = document.getElementById('theme_toggle_btn');
            if (!btn) return;

            btn.addEventListener('click', () => {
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
</body>

</html>
