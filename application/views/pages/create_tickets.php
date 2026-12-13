<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>Create Ticket — Ticketing System</title>
</head>

<body class="min-h-screen">

    <main class="pt-24 pb-12 px-5 sm:px-6 lg:px-8 max-w-6xl mx-auto">

        <?php if (!empty($error)) : ?>
            <div role="alert" class="mb-4 flex items-center gap-2.5 bg-[#DF6B77]/12 border border-[#DF6B77]/35 rounded-xl px-4 py-3 text-sm text-[#EB949D]">
                <svg class="w-4 h-4 shrink-0 text-[#DF6B77]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="10"/><line x1="12" x2="12" y1="8" y2="12"/><line x1="12" x2="12.01" y1="16" y2="16"/></svg>
                <?= $error ?>
            </div>
        <?php endif; ?>

        <form action="<?php echo base_url('tickets/send') ?>" method="POST" enctype="multipart/form-data">
            <div class="bg-[#303741] border border-[#414955] rounded-[14px] p-6 md:p-8 shadow-[0_2px_6px_rgba(11,14,20,0.24),0_8px_20px_-8px_rgba(11,14,20,0.26)]">

                <div class="flex items-center gap-3 mb-7 border-b border-[#414955] pb-4">
                    <div class="w-9 h-9 rounded-xl bg-[#292F38] border border-[#414955] flex items-center justify-center text-[#5B8DEF]">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                d="M9 13h6m-3-3v6m5 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z">
                            </path>
                        </svg>
                    </div>
                    <div>
                        <h1 class="text-lg font-semibold tracking-[-0.02em] text-[#E6E9EF]">Create Ticket</h1>
                        <p class="text-xs text-[#A1AAB7]">Log a new request and route it to the responsible department.</p>
                    </div>
                </div>

                <div class="grid grid-cols-1 lg:grid-cols-3 gap-7">

                    <div class="lg:col-span-2 space-y-5">

                        <div>
                            <label class="block text-xs font-medium text-[#A1AAB7] mb-1.5">Subject <span class="text-[#DF6B77]">*</span></label>
                            <input type="text" placeholder="Enter ticket subject..." name="ticket_title"
                                class="w-full border border-[#414955] rounded-[10px] px-3.5 py-2.5 text-sm bg-[#292F38] text-[#E6E9EF] placeholder:text-[#8690A0] focus:outline-none focus:border-[#5B8DEF] focus:ring-2 focus:ring-[#5B8DEF]/25 transition-colors">
                            <small class="text-[#EB949D] text-xs mt-1 block"><?php echo form_error('ticket_title') ?></small>
                        </div>

                        <div>
                            <label class="block text-xs font-medium text-[#A1AAB7] mb-1.5">Description <span class="text-[#DF6B77]">*</span></label>
                            <div class="rounded-[10px] border border-[#414955] bg-[#292F38] overflow-hidden focus-within:border-[#5B8DEF] focus-within:ring-2 focus-within:ring-[#5B8DEF]/25 transition-colors">
                                <textarea
                                    class="border-0 w-full h-56 p-3.5 text-sm bg-transparent text-[#E6E9EF] resize-y outline-none placeholder:text-[#8690A0]"
                                    placeholder="Please describe your issue in detail..." name="ticket_body"></textarea>
                            </div>
                            <small class="text-[#EB949D] text-xs mt-1 block"><?php echo form_error('ticket_body') ?></small>
                        </div>

                        <div>
                            <label class="block text-xs font-medium text-[#A1AAB7] mb-1.5" for="fileInput">
                                Attachments <span class="text-[#8690A0]">(Optional)</span>
                            </label>
                            <input
                                class="block w-full text-xs text-[#A1AAB7] border border-[#414955] rounded-[10px] cursor-pointer bg-[#292F38] focus:outline-none file:mr-4 file:py-2.5 file:px-4 file:rounded-l-[9px] file:border-0 file:text-xs file:font-medium file:bg-[#373F4B] file:text-[#E6E9EF] hover:file:bg-[#414955]"
                                name="userfile[]" type="file" id="fileInput" multiple
                                accept=".gif,.jpg,.jpeg,.png,.webp,.pdf,.doc,.docx,.xls,.xlsx,.ppt,.pptx,.txt,.csv,.zip,.rar">
                            <p class="text-[11px] text-[#8690A0] mt-1">Allowed: images, PDF, Office docs, TXT/CSV, ZIP/RAR (max 5MB per file).</p>
                            <small class="text-[#EB949D] text-xs mt-1 block"><?php echo form_error('userfile') ?></small>
                            <div id="filePreviewContainer" class="mt-3 flex flex-wrap gap-2"></div>
                        </div>

                    </div>

                    <div class="lg:col-span-1 space-y-5">

                        <div>
                            <label class="block text-xs font-medium text-[#A1AAB7] mb-1.5">Department In-Charge <span class="text-[#DF6B77]">*</span></label>
                            <div class="relative">
                                <select name="departments"
                                    style="background-image: none !important;"
                                    class="w-full h-10 border border-[#414955] rounded-[10px] pl-3.5 pr-9 text-sm bg-[#292F38] appearance-none text-[#E6E9EF] focus:outline-none focus:border-[#5B8DEF] focus:ring-2 focus:ring-[#5B8DEF]/25 transition-colors cursor-pointer">
                                    <option value="" disabled selected class="bg-[#303741] text-[#A1AAB7]">Select Department</option>
                                    <?php foreach ($departments as $departs): ?>
                                        <option value="<?php echo $departs['id'] ?>" class="bg-[#303741] text-[#E6E9EF]"><?php echo html_escape($departs['dept_name']) ?></option>
                                    <?php endforeach ?>
                                </select>
                                <svg class="pointer-events-none absolute right-3 top-1/2 -translate-y-1/2 w-4 h-4 text-[#A1AAB7]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m6 9 6 6 6-6"/></svg>
                                <small class="text-[#EB949D] text-xs mt-1 block"><?php echo form_error('departments') ?></small>
                            </div>
                        </div>

                        <div class="pt-3 flex flex-col gap-2.5">
                            <button type="submit"
                                class="sd-btn-primary w-full h-10 font-medium rounded-[10px] text-sm px-5">
                                Submit Ticket
                            </button>

                            <input type="reset"
                                class="sd-btn-secondary w-full h-10 text-center font-medium rounded-[10px] text-sm px-5 cursor-pointer"
                                value="Clear">
                        </div>

                    </div>

                </div>
            </div>
        </form>

    </main>

    <script>
        const fileInput = document.getElementById('fileInput');
        const previewContainer = document.getElementById('filePreviewContainer');
        const ALLOWED_EXT = ['gif', 'jpg', 'jpeg', 'png', 'webp', 'pdf', 'doc', 'docx', 'xls', 'xlsx', 'ppt', 'pptx', 'txt', 'csv', 'zip', 'rar'];
        const MAX_BYTES = 5 * 1024 * 1024;

        function formatFileSize(bytes) {
            if (bytes < 1024) return bytes + ' B';
            if (bytes < 1024 * 1024) return (bytes / 1024).toFixed(1) + ' KB';
            return (bytes / (1024 * 1024)).toFixed(1) + ' MB';
        }

        fileInput.addEventListener('change', function () {
            const dt = new DataTransfer();
            const skipped = [];
            Array.from(fileInput.files).forEach((file) => {
                const ext = (file.name.split('.').pop() || '').toLowerCase();
                if (!ALLOWED_EXT.includes(ext)) skipped.push(file.name + ' (unsupported type)');
                else if (file.size > MAX_BYTES) skipped.push(file.name + ' (over 5MB)');
                else dt.items.add(file);
            });
            if (skipped.length) {
                fileInput.files = dt.files;
                const msg = 'Skipped: ' + skipped.join(', ');
                if (window.notify) window.notify.warning(msg);
                else alert(msg);
            }
            updatePreviewUI();
        });

        function updatePreviewUI() {
            previewContainer.innerHTML = '';

            Array.from(fileInput.files).forEach((file, index) => {
                const fileBox = document.createElement('div');
                fileBox.className = 'inline-flex items-center gap-2 bg-[#292F38] border border-[#414955] text-[#E6E9EF] text-xs px-3 py-1.5 rounded-lg';

                const fileNameText = document.createElement('span');
                fileNameText.textContent = `${file.name} (${formatFileSize(file.size)})`;

                const removeBtn = document.createElement('button');
                removeBtn.textContent = '×';
                removeBtn.type = 'button';
                removeBtn.className = 'text-[#EB949D] hover:text-[#DF6B77] font-semibold leading-none';

                removeBtn.onclick = function(event) {
                    event.preventDefault();
                    removeFileFromInput(index);
                };

                fileBox.appendChild(fileNameText);
                fileBox.appendChild(removeBtn);
                previewContainer.appendChild(fileBox);
            });
        }

        function removeFileFromInput(indexToRemove) {
            const dataTransfer = new DataTransfer();
            const files = fileInput.files;
            for (let i = 0; i < files.length; i++) {
                if (i !== indexToRemove) {
                    dataTransfer.items.add(files[i]);
                }
            }
            fileInput.files = dataTransfer.files;
            updatePreviewUI();
        }
    </script>
</body>

</html>
