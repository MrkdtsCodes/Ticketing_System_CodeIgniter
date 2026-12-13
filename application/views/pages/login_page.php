<?php $activeTheme = function_exists('ui_theme') ? ui_theme() : 'dark'; ?>
<!DOCTYPE html>
<html lang="en" data-theme="<?= html_escape($activeTheme) ?>">

<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>Sign in — Ticketing System</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="preconnect" href="https://fonts.googleapis.com" />
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:ital,opsz,wght@0,9..40,400;0,9..40,500;0,9..40,600;0,9..40,700&display=swap" rel="stylesheet" />
    <link rel="stylesheet" href="<?= base_url('assets/CSS/theme.css') ?>" />
    <style>
        .login-card {
            background-color: #303741;
            border: 1px solid #414955;
            box-shadow: 0 10px 28px -8px rgba(10, 12, 18, 0.42), 0 2px 6px rgba(10, 12, 18, 0.24);
        }

        .login-input {
            background-color: #292f38;
            border: 1px solid #414955;
            color: #e6e9ef;
            transition: border-color 150ms ease, box-shadow 150ms ease, background-color 150ms ease;
        }

        .login-input::placeholder {
            color: #8690a0;
        }

        .login-input:hover {
            border-color: #535d6c;
        }

        .login-input:focus {
            outline: none;
            border-color: #5b8def;
            box-shadow: 0 0 0 3px rgba(91, 141, 239, 0.22);
        }
    </style>
</head>

<body class="min-h-screen flex items-center justify-center px-4 py-10">
    <div class="w-full max-w-md">

        <!-- Brand Mark -->
        <div class="flex items-center justify-center gap-2.5 mb-6">
            <span class="w-9 h-9 rounded-xl flex items-center justify-center bg-[#303741] border border-[#414955] text-[#5B8DEF]">
                <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="M2 9a3 3 0 0 1 0 6v2a2 2 0 0 0 2 2h16a2 2 0 0 0 2-2v-2a3 3 0 0 1 0-6V7a2 2 0 0 0-2-2H4a2 2 0 0 0-2 2Z" />
                    <path d="M13 5v2" />
                    <path d="M13 17v2" />
                    <path d="M13 11v2" />
                </svg>
            </span>
            <span class="text-base font-semibold tracking-[-0.015em] text-[#E6E9EF]">Ticketing</span>
        </div>

        <!-- Card -->
        <div class="login-card rounded-2xl p-7 sm:p-8">

            <!-- Header -->
            <div class="mb-6">
                <h1 class="text-[1.375rem] font-semibold tracking-[-0.025em] text-[#E6E9EF]">Sign in</h1>
                <p class="text-[0.8125rem] text-[#A1AAB7] mt-1">Enter your work credentials to continue</p>
            </div>

            <!-- Form -->
            <form class="space-y-4" action="<?= base_url('validate/user') ?>" method="POST">

                <div>
                    <label for="emailInput" class="block text-xs font-medium text-[#A1AAB7] mb-1.5">Email address</label>
                    <input type="email" placeholder="you@company.com" id="emailInput" name="email"
                        class="login-input w-full rounded-[10px] px-3.5 py-2.5 text-sm" />
                    <small class="text-[#EB949D] text-xs block mt-1" id="error_email"><?= form_error('email') ?></small>
                </div>

                <div>
                    <label for="passwordInput" class="block text-xs font-medium text-[#A1AAB7] mb-1.5">Password</label>
                    <div class="relative">
                        <input type="password" id="passwordInput" placeholder="Enter your password"
                            class="login-input w-full rounded-[10px] px-3.5 py-2.5 pr-11 text-sm" name="password" />

                        <button type="button" id="passwordbtn" aria-label="Toggle password visibility"
                            class="absolute right-3 top-1/2 -translate-y-1/2 p-1 text-[#A1AAB7] hover:text-[#E6E9EF] transition-colors"
                            title="Toggle visibility">
                            <svg id="eyeIcon" xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="none"
                                viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round"
                                    d="M2.458 12C3.732 7.943 7.523 5 12 5c4.477 0 8.268 2.943 9.542 7-1.274 4.057-5.065 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
                                <circle cx="12" cy="12" r="3" stroke-linecap="round" />
                            </svg>
                        </button>
                    </div>
                    <small class="text-[#EB949D] text-xs block mt-1" id="error_password"><?= form_error('password') ?></small>
                </div>

                <button type="submit" id="sbmt_btnn"
                    class="sd-btn-primary w-full rounded-[10px] h-10 text-sm font-semibold mt-2">
                    Sign in
                </button>

            </form>

        </div>
    </div>

    <script>
        (function () {
            const passInput = document.getElementById('passwordInput');
            const eyeBtn = document.getElementById('passwordbtn');
            if (!passInput || !eyeBtn) return;

            eyeBtn.addEventListener('click', () => {
                passInput.type = passInput.type === 'text' ? 'password' : 'text';
            });
        })();
    </script>
    <?php $this->load->view('pages/partials/alertify'); ?>
</body>

</html>
