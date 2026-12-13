<?php
$parseIniBytes = function ($val) {
    $val = trim((string) $val);
    if ($val === '') {
        return 0;
    }
    $unit = strtolower(substr($val, -1));
    $num  = (float) $val;
    if ($unit === 'g') return (int) ($num * 1024 * 1024 * 1024);
    if ($unit === 'm') return (int) ($num * 1024 * 1024);
    if ($unit === 'k') return (int) ($num * 1024);
    return (int) $num;
};

$appMaxBytes = 5 * 1024 * 1024;
$phpIniBytes = $parseIniBytes(ini_get('upload_max_filesize'));
$effectiveMaxBytes = ($phpIniBytes > 0 && $phpIniBytes < $appMaxBytes) ? $phpIniBytes : $appMaxBytes;
$effectiveMaxLabel = ($effectiveMaxBytes >= 1024 * 1024)
    ? rtrim(rtrim(number_format($effectiveMaxBytes / (1024 * 1024), 1), '0'), '.') . ' MB'
    : round($effectiveMaxBytes / 1024) . ' KB';

$departmentsList = isset($departments) && is_array($departments) ? $departments : [];

$errTitle = function_exists('form_error') ? trim(strip_tags((string) form_error('ticket_title'))) : '';
$errBody  = function_exists('form_error') ? trim(strip_tags((string) form_error('ticket_body'))) : '';
$errDept  = function_exists('form_error') ? trim(strip_tags((string) form_error('departments'))) : '';
$errFile  = function_exists('form_error') ? trim(strip_tags((string) form_error('userfile'))) : '';

$oldTitle = function_exists('set_value') ? set_value('ticket_title', '', false) : '';
$oldBody  = function_exists('set_value') ? set_value('ticket_body', '', false) : '';

$requesterName = '';
if (isset($this->session)) {
    $requesterName = trim((string) $this->session->userdata('firstname') . ' ' . (string) $this->session->userdata('lastname'));
}
if ($requesterName === '') {
    $requesterName = 'Current User';
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>Create Ticket — Ticketing System</title>
    <link rel="stylesheet" href="<?= base_url('assets/CSS/create_ticket.css') ?>?v=<?= @filemtime(FCPATH . 'assets/CSS/create_ticket.css') ?: '1' ?>" />
</head>

<body class="min-h-screen">

    <main class="crt-root" id="crt-ticket-root" data-max-bytes="<?= (int) $effectiveMaxBytes ?>" data-max-label="<?= html_escape($effectiveMaxLabel) ?>">

        <header class="crt-header">
            <a href="<?= base_url('all/tickets') ?>" class="crt-back-link">
                <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="m15 18-6-6 6-6" />
                </svg>
                Back to Tickets
            </a>

            <div class="crt-title-row">
                <div>
                    <h1 class="crt-title">Create Ticket</h1>
                    <p class="crt-subtitle">Describe the issue and route it to the responsible department for review.</p>
                </div>
                <span class="crt-required-legend">
                    <span class="crt-req-mark" aria-hidden="true">*</span> Required fields
                </span>
            </div>
        </header>

        <?php if (!empty($error)) : ?>
            <div role="alert" class="crt-alert crt-alert--error">
                <div class="crt-alert-body">
                    <svg class="crt-alert-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <circle cx="12" cy="12" r="10" />
                        <line x1="12" x2="12" y1="8" y2="12" />
                        <line x1="12" x2="12.01" y1="16" y2="16" />
                    </svg>
                    <span><?= html_escape($error) ?></span>
                </div>
            </div>
        <?php endif; ?>

        <form id="create_ticket_standard_form"
              action="<?= base_url('tickets/send') ?>"
              method="POST"
              enctype="multipart/form-data"
              novalidate>

            <div class="crt-grid">

                <!-- Primary Ticket Content -->
                <div class="crt-panel">

                    <section class="crt-panel-section" aria-labelledby="crt-details-heading">
                        <h2 id="crt-details-heading" class="crt-section-heading">Ticket Details</h2>

                        <div class="crt-stack">

                            <div class="crt-field">
                                <div class="crt-label-row">
                                    <label for="ticket_title" class="crt-label">
                                        Subject <span class="crt-req-mark" aria-hidden="true">*</span>
                                    </label>
                                    <span id="subject_counter" class="crt-counter" aria-live="polite">0 chars</span>
                                </div>
                                <input
                                    type="text"
                                    id="ticket_title"
                                    name="ticket_title"
                                    required
                                    autocomplete="off"
                                    placeholder="e.g., Unable to access shared network folder"
                                    value="<?= html_escape($oldTitle) ?>"
                                    aria-invalid="<?= $errTitle !== '' ? 'true' : 'false' ?>"
                                    aria-describedby="ticket_title_help error_ticket_title"
                                    class="crt-input<?= $errTitle !== '' ? ' is-invalid' : '' ?>"
                                />
                                <p id="ticket_title_help" class="crt-help">Use a short, specific summary that helps staff triage your request quickly.</p>
                                <small id="error_ticket_title" class="crt-error" role="alert"><?= html_escape($errTitle) ?></small>
                            </div>

                            <div class="crt-field">
                                <div class="crt-label-row">
                                    <label for="ticket_body" class="crt-label">
                                        Description <span class="crt-req-mark" aria-hidden="true">*</span>
                                    </label>
                                    <span id="body_counter" class="crt-counter" aria-live="polite">0 chars</span>
                                </div>
                                <textarea
                                    id="ticket_body"
                                    name="ticket_body"
                                    required
                                    placeholder="Explain what happened, what you expected, and any error messages or steps to reproduce..."
                                    aria-invalid="<?= $errBody !== '' ? 'true' : 'false' ?>"
                                    aria-describedby="ticket_body_help error_ticket_body"
                                    class="crt-textarea<?= $errBody !== '' ? ' is-invalid' : '' ?>"
                                ><?= html_escape($oldBody) ?></textarea>
                                <p id="ticket_body_help" class="crt-help">Include affected workstations, dates, or reference numbers when applicable.</p>
                                <small id="error_ticket_body" class="crt-error" role="alert"><?= html_escape($errBody) ?></small>
                            </div>

                        </div>
                    </section>

                    <section class="crt-panel-section" aria-labelledby="crt-attachments-heading">
                        <h2 id="crt-attachments-heading" class="crt-section-heading">
                            Attachments <span class="crt-optional-tag">(Optional)</span>
                        </h2>

                        <div class="crt-field">
                            <label for="fileInput" id="fileDropzone" class="crt-dropzone">
                                <input
                                    class="crt-dropzone-input"
                                    name="userfile[]"
                                    type="file"
                                    id="fileInput"
                                    multiple
                                    accept=".gif,.jpg,.jpeg,.png,.webp,.pdf,.doc,.docx,.xls,.xlsx,.ppt,.pptx,.txt,.csv,.zip,.rar"
                                    aria-describedby="file_upload_help error_userfile"
                                />
                                <svg class="crt-dropzone-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                    <path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4" />
                                    <polyline points="17 8 12 3 7 8" />
                                    <line x1="12" x2="12" y1="3" y2="15" />
                                </svg>
                                <span class="crt-dropzone-title">
                                    <span class="crt-dropzone-cta">Choose files</span> or drag and drop here
                                </span>
                                <span id="file_upload_help" class="crt-dropzone-meta">
                                    Images, PDF, Office docs, TXT/CSV, ZIP/RAR &middot; Max <?= html_escape($effectiveMaxLabel) ?> per file
                                </span>
                            </label>

                            <div id="fileWarningBanner" role="status" class="crt-alert crt-alert--warning" hidden>
                                <div class="crt-alert-body">
                                    <svg class="crt-alert-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                        <path d="m21.73 18-8-14a2 2 0 0 0-3.48 0l-8 14A2 2 0 0 0 4 21h16a2 2 0 0 0 1.73-3Z" />
                                        <line x1="12" x2="12" y1="9" y2="13" />
                                        <line x1="12" x2="12.01" y1="17" y2="17" />
                                    </svg>
                                    <span id="fileWarningText"></span>
                                </div>
                                <button type="button" id="dismissFileWarning" class="crt-alert-dismiss" aria-label="Dismiss attachment warning">&times;</button>
                            </div>

                            <small id="error_userfile" class="crt-error" role="alert"><?= html_escape($errFile) ?></small>

                            <div id="fileSummaryBar" class="crt-file-summary" hidden>
                                <span id="fileSummaryText"></span>
                                <button type="button" id="clearFilesBtn" class="crt-file-clear">Remove all</button>
                            </div>

                            <div id="filePreviewContainer" class="crt-file-list" aria-live="polite"></div>
                        </div>
                    </section>

                </div>

                <!-- Routing & Submission Sidebar -->
                <aside class="crt-panel" aria-label="Ticket routing and submission">

                    <section class="crt-panel-section">
                        <h2 class="crt-section-heading">Routing</h2>

                        <div class="crt-field">
                            <label for="departments" class="crt-label">
                                Department In-Charge <span class="crt-req-mark" aria-hidden="true">*</span>
                            </label>
                            <div class="crt-select-wrap">
                                <select
                                    id="departments"
                                    name="departments"
                                    required
                                    aria-invalid="<?= $errDept !== '' ? 'true' : 'false' ?>"
                                    aria-describedby="departments_help error_departments"
                                    class="crt-select<?= $errDept !== '' ? ' is-invalid' : '' ?>"
                                >
                                    <option value="" disabled <?= (function_exists('set_select') && set_select('departments', '', true)) ? 'selected' : '' ?>>Select department</option>
                                    <?php foreach ($departmentsList as $departs): ?>
                                        <option value="<?= (int) $departs['id'] ?>" <?= function_exists('set_select') ? set_select('departments', (string) $departs['id']) : '' ?>>
                                            <?= html_escape($departs['dept_name']) ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                                <svg class="crt-select-chevron" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                    <path d="m6 9 6 6 6-6" />
                                </svg>
                            </div>
                            <p id="departments_help" class="crt-help">Select the team responsible for handling this request.</p>
                            <small id="error_departments" class="crt-error" role="alert"><?= html_escape($errDept) ?></small>
                        </div>
                    </section>

                    <section class="crt-panel-section">
                        <dl class="crt-meta-list">
                            <div class="crt-meta-item">
                                <dt class="crt-meta-label">Initial status</dt>
                                <dd class="crt-meta-value">
                                    <span class="sd-pill sd-pill--for_approval">
                                        <span class="sd-pill-dot" aria-hidden="true"></span>
                                        For Approval
                                    </span>
                                </dd>
                            </div>
                            <div class="crt-meta-item">
                                <dt class="crt-meta-label">Submitted by</dt>
                                <dd class="crt-meta-value" title="<?= html_escape($requesterName) ?>"><?= html_escape($requesterName) ?></dd>
                            </div>
                        </dl>
                    </section>

                    <section class="crt-panel-section">
                        <div class="crt-actions">
                            <button type="submit" id="submitTicketBtn" class="crt-btn sd-btn-primary">
                                <span id="submitSpinner" class="crt-spinner" hidden aria-hidden="true"></span>
                                <svg id="submitIcon" class="crt-btn-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                    <path d="M5 12h14" />
                                    <path d="m12 5 7 7-7 7" />
                                </svg>
                                <span id="submitLabel">Submit Ticket</span>
                            </button>

                            <button type="reset" id="resetTicketBtn" class="crt-btn sd-btn-secondary">
                                Clear Form
                            </button>
                        </div>
                    </section>

                </aside>

            </div>
        </form>

    </main>

    <script>
        (function () {
            const root = document.getElementById('crt-ticket-root');
            const form = document.getElementById('create_ticket_standard_form');
            const titleInput = document.getElementById('ticket_title');
            const bodyInput = document.getElementById('ticket_body');
            const deptSelect = document.getElementById('departments');
            const subjectCounter = document.getElementById('subject_counter');
            const bodyCounter = document.getElementById('body_counter');

            const errorTitle = document.getElementById('error_ticket_title');
            const errorBody = document.getElementById('error_ticket_body');
            const errorDept = document.getElementById('error_departments');

            const fileInput = document.getElementById('fileInput');
            const dropzone = document.getElementById('fileDropzone');
            const previewContainer = document.getElementById('filePreviewContainer');
            const summaryBar = document.getElementById('fileSummaryBar');
            const summaryText = document.getElementById('fileSummaryText');
            const clearFilesBtn = document.getElementById('clearFilesBtn');
            const warningBanner = document.getElementById('fileWarningBanner');
            const warningText = document.getElementById('fileWarningText');
            const dismissWarningBtn = document.getElementById('dismissFileWarning');

            const submitBtn = document.getElementById('submitTicketBtn');
            const submitSpinner = document.getElementById('submitSpinner');
            const submitIcon = document.getElementById('submitIcon');
            const submitLabel = document.getElementById('submitLabel');

            const ALLOWED_EXT = ['gif', 'jpg', 'jpeg', 'png', 'webp', 'pdf', 'doc', 'docx', 'xls', 'xlsx', 'ppt', 'pptx', 'txt', 'csv', 'zip', 'rar'];
            const MAX_BYTES = parseInt(root.dataset.maxBytes || String(5 * 1024 * 1024), 10);
            const MAX_LABEL = root.dataset.maxLabel || '5 MB';

            let attachedFiles = [];
            let isSubmitting = false;

            function formatFileSize(bytes) {
                if (bytes < 1024) return bytes + ' B';
                if (bytes < 1024 * 1024) return (bytes / 1024).toFixed(1) + ' KB';
                return (bytes / (1024 * 1024)).toFixed(2) + ' MB';
            }

            function updateCounters() {
                if (subjectCounter && titleInput) {
                    const len = titleInput.value.length;
                    subjectCounter.textContent = len + (len === 1 ? ' char' : ' chars');
                }
                if (bodyCounter && bodyInput) {
                    const len = bodyInput.value.length;
                    bodyCounter.textContent = len + (len === 1 ? ' char' : ' chars');
                }
            }

            function setFieldError(el, errEl, message) {
                if (!el || !errEl) return;
                errEl.textContent = message;
                if (message) {
                    el.classList.add('is-invalid');
                    el.setAttribute('aria-invalid', 'true');
                } else {
                    el.classList.remove('is-invalid');
                    el.setAttribute('aria-invalid', 'false');
                }
            }

            function showFileWarning(msg) {
                if (!warningBanner || !warningText) return;
                if (msg) {
                    warningText.textContent = msg;
                    warningBanner.hidden = false;
                } else {
                    warningText.textContent = '';
                    warningBanner.hidden = true;
                }
            }

            function syncFileInput() {
                const dt = new DataTransfer();
                attachedFiles.forEach((f) => dt.items.add(f));
                fileInput.files = dt.files;
            }

            function renderFiles() {
                previewContainer.innerHTML = '';

                if (attachedFiles.length === 0) {
                    summaryBar.hidden = true;
                    return;
                }

                const totalBytes = attachedFiles.reduce((sum, f) => sum + f.size, 0);
                summaryText.textContent = attachedFiles.length + (attachedFiles.length === 1 ? ' file' : ' files') + ' attached \u00b7 ' + formatFileSize(totalBytes);
                summaryBar.hidden = false;

                attachedFiles.forEach((file, index) => {
                    const ext = (file.name.split('.').pop() || 'FILE').toUpperCase().slice(0, 5);

                    const row = document.createElement('div');
                    row.className = 'crt-file-row';

                    const info = document.createElement('div');
                    info.className = 'crt-file-info';

                    const badge = document.createElement('span');
                    badge.className = 'crt-file-badge';
                    badge.textContent = ext;

                    const textWrap = document.createElement('div');
                    textWrap.className = 'crt-file-text';

                    const nameEl = document.createElement('span');
                    nameEl.className = 'crt-file-name';
                    nameEl.textContent = file.name;
                    nameEl.title = file.name;

                    const sizeEl = document.createElement('span');
                    sizeEl.className = 'crt-file-size';
                    sizeEl.textContent = formatFileSize(file.size);

                    textWrap.appendChild(nameEl);
                    textWrap.appendChild(sizeEl);
                    info.appendChild(badge);
                    info.appendChild(textWrap);

                    const removeBtn = document.createElement('button');
                    removeBtn.type = 'button';
                    removeBtn.className = 'crt-file-remove';
                    removeBtn.setAttribute('aria-label', 'Remove ' + file.name);
                    removeBtn.innerHTML = '<svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><line x1="18" x2="6" y1="6" y2="18"/><line x1="6" x2="18" y1="6" y2="18"/></svg>';
                    removeBtn.addEventListener('click', function () {
                        attachedFiles.splice(index, 1);
                        syncFileInput();
                        renderFiles();
                    });

                    row.appendChild(info);
                    row.appendChild(removeBtn);
                    previewContainer.appendChild(row);
                });
            }

            function addFiles(fileList) {
                const skipped = [];
                Array.from(fileList || []).forEach((file) => {
                    const ext = (file.name.split('.').pop() || '').toLowerCase();
                    if (!ALLOWED_EXT.includes(ext)) {
                        skipped.push(file.name + ' (unsupported type)');
                        return;
                    }
                    if (file.size > MAX_BYTES) {
                        skipped.push(file.name + ' (exceeds ' + MAX_LABEL + ')');
                        return;
                    }
                    const duplicate = attachedFiles.some(
                        (existing) => existing.name === file.name && existing.size === file.size && existing.lastModified === file.lastModified
                    );
                    if (!duplicate) {
                        attachedFiles.push(file);
                    }
                });

                syncFileInput();
                renderFiles();

                if (skipped.length) {
                    const msg = 'Skipped: ' + skipped.join(', ');
                    showFileWarning(msg);
                    if (window.notify) window.notify.warning(msg);
                } else {
                    showFileWarning('');
                }
            }

            fileInput.addEventListener('change', function () {
                if (fileInput.files && fileInput.files.length) {
                    addFiles(fileInput.files);
                }
            });

            if (dropzone) {
                ['dragenter', 'dragover'].forEach((evt) => {
                    dropzone.addEventListener(evt, function (e) {
                        e.preventDefault();
                        e.stopPropagation();
                        dropzone.classList.add('is-dragover');
                    });
                });
                ['dragleave', 'drop'].forEach((evt) => {
                    dropzone.addEventListener(evt, function (e) {
                        e.preventDefault();
                        e.stopPropagation();
                        dropzone.classList.remove('is-dragover');
                    });
                });
                dropzone.addEventListener('drop', function (e) {
                    if (e.dataTransfer && e.dataTransfer.files && e.dataTransfer.files.length) {
                        addFiles(e.dataTransfer.files);
                    }
                });
            }

            if (clearFilesBtn) {
                clearFilesBtn.addEventListener('click', function () {
                    attachedFiles = [];
                    syncFileInput();
                    renderFiles();
                    showFileWarning('');
                });
            }

            if (dismissWarningBtn) {
                dismissWarningBtn.addEventListener('click', function () {
                    showFileWarning('');
                });
            }

            titleInput.addEventListener('input', function () {
                updateCounters();
                if (titleInput.value.trim() !== '') setFieldError(titleInput, errorTitle, '');
            });

            bodyInput.addEventListener('input', function () {
                updateCounters();
                if (bodyInput.value.trim() !== '') setFieldError(bodyInput, errorBody, '');
            });

            deptSelect.addEventListener('change', function () {
                if (deptSelect.value) setFieldError(deptSelect, errorDept, '');
            });

            form.addEventListener('reset', function () {
                attachedFiles = [];
                setTimeout(function () {
                    syncFileInput();
                    renderFiles();
                    showFileWarning('');
                    setFieldError(titleInput, errorTitle, '');
                    setFieldError(bodyInput, errorBody, '');
                    setFieldError(deptSelect, errorDept, '');
                    updateCounters();
                }, 0);
            });

            form.addEventListener('submit', function (event) {
                if (isSubmitting) {
                    event.preventDefault();
                    return;
                }

                let firstInvalid = null;

                if (titleInput.value.trim() === '') {
                    setFieldError(titleInput, errorTitle, 'Enter a subject for this ticket.');
                    firstInvalid = firstInvalid || titleInput;
                } else {
                    setFieldError(titleInput, errorTitle, '');
                }

                if (bodyInput.value.trim() === '') {
                    setFieldError(bodyInput, errorBody, 'Describe the issue before submitting.');
                    firstInvalid = firstInvalid || bodyInput;
                } else {
                    setFieldError(bodyInput, errorBody, '');
                }

                if (!deptSelect.value) {
                    setFieldError(deptSelect, errorDept, 'Select the department in charge.');
                    firstInvalid = firstInvalid || deptSelect;
                } else {
                    setFieldError(deptSelect, errorDept, '');
                }

                if (firstInvalid) {
                    event.preventDefault();
                    firstInvalid.focus();
                    return;
                }

                isSubmitting = true;
                submitBtn.disabled = true;
                submitSpinner.hidden = false;
                submitIcon.hidden = true;
                submitLabel.textContent = 'Submitting...';
            });

            updateCounters();
        })();
    </script>
</body>

</html>
