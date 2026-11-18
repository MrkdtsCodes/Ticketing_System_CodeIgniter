<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Ticket View (Static Layout)</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/@tabler/icons-webfont@latest/dist/tabler-icons.min.css">
</head>

<!-- <?php if ($this->session->flashdata('success')): ?>
    <div class="bg-green-100 text-green-700 p-3 rounded">
        <?= $this->session->flashdata('success') ?>
    </div>
<?php endif; ?> -->
<?php if (!empty($error)) : ?>
            <div class="mb-3 flex flex-row justify-center gap-3 max-w-6xl mx-auto bg-white border border-gray-200 rounded-xl p-1 md:p-8 shadow-s text-red-500">
                <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-ticket-x-icon lucide-ticket-x"><path d="M2 9a3 3 0 0 1 0 6v2a2 2 0 0 0 2 2h16a2 2 0 0 0 2-2v-2a3 3 0 0 1 0-6V7a2 2 0 0 0-2-2H4a2 2 0 0 0-2 2Z"/><path d="m9.5 14.5 5-5"/><path d="m9.5 9.5 5 5"/></svg>
                <?= $error ?>
            </div>

        <?php elseif ($this->session->flashdata('success')): ?>
            <div class="mb-3 flex flex-row justify-center gap-3 max-w-6xl mx-auto bg-white border border-gray-200 rounded-xl p-1 md:p-8 shadow-s text-green-500">
                <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-ticket-check-icon lucide-ticket-check"><path d="M2 9a3 3 0 0 1 0 6v2a2 2 0 0 0 2 2h16a2 2 0 0 0 2-2v-2a3 3 0 0 1 0-6V7a2 2 0 0 0-2-2H4a2 2 0 0 0-2 2Z"/><path d="m9 12 2 2 4-4"/></svg>
                <?= $this->session->flashdata('success') ?>
            </div>
        <?php endif; ?>
<body class="bg-gray-50"><?php $this->load->view('pages/view_ticket/post') ?></body>
