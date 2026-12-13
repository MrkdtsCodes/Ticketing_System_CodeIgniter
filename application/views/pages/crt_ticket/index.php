<?php $activeTheme = function_exists('ui_theme') ? ui_theme() : 'dark'; ?>
<!DOCTYPE html>
<html lang="en" data-theme="<?= html_escape($activeTheme) ?>">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>Create Ticket — Ticketing System</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="preconnect" href="https://fonts.googleapis.com" />
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:ital,opsz,wght@0,9..40,400;0,9..40,500;0,9..40,600;0,9..40,700&display=swap" rel="stylesheet" />
    <link rel="stylesheet" href="<?= base_url('assets/CSS/theme.css') ?>" />
</head>
<body class="min-h-screen">
<?php $this->load->view('pages/crt_ticket/post') ?>
<?php $this->load->view('pages/partials/alertify'); ?>
</body>
</html>
<script src="<?= base_url('assets/JavaScript/jquery-4.0.0.min.js') ?>"></script>
<script src="<?= base_url('assets/JavaScript/create_ticket.js') ?>"></script>
