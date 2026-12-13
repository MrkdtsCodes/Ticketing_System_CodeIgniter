<?php $activeTheme = function_exists('ui_theme') ? ui_theme() : 'dark'; ?>
<!DOCTYPE html>
<html lang="en" data-theme="<?= html_escape($activeTheme) ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Ticket Details — Ticketing System</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="preconnect" href="https://fonts.googleapis.com" />
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:ital,opsz,wght@0,9..40,400;0,9..40,500;0,9..40,600;0,9..40,700&family=JetBrains+Mono:wght@400;500&display=swap" rel="stylesheet" />
    <link rel="stylesheet" href="<?= base_url('assets/CSS/theme.css') ?>?v=<?= @filemtime(FCPATH . 'assets/CSS/theme.css') ?: '1' ?>" />
</head>
<body class="min-h-screen">
    <?php if (!empty($error)) : ?>
        <div role="alert" class="mt-6 mb-3 flex items-center justify-center gap-2.5 max-w-6xl mx-auto bg-[#DF6B77]/12 border border-[#DF6B77]/35 rounded-xl px-4 py-3 text-sm text-[#EB949D]">
            <svg class="w-4 h-4 shrink-0 text-[#DF6B77]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="10"/><line x1="12" x2="12" y1="8" y2="12"/><line x1="12" x2="12.01" y1="16" y2="16"/></svg>
            <?= html_escape($error) ?>
        </div>
    <?php endif; ?>

    <?php $this->load->view('pages/partials/alertify'); ?>
    <?php $this->load->view('pages/view_ticket/post') ?>
</body>
</html>
