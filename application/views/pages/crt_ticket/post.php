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

$requesterName = '';
if (isset($this->session)) {
    $requesterName = trim((string) $this->session->userdata('firstname') . ' ' . (string) $this->session->userdata('lastname'));
}
if ($requesterName === '') {
    $requesterName = 'Current User';
}

$headingText = !empty($ticket_row['ticket_code']) ? $ticket_row['ticket_code'] : 'Create Ticket';
$errFile     = function_exists('form_error') ? trim(strip_tags((string) form_error('userfile'))) : '';
?>
    <main class="crt-root crt-root--standalone"
          id="crt-ticket-root"
          data-base-url="<?= html_escape(base_url()) ?>"
          data-max-bytes="<?= (int) $effectiveMaxBytes ?>"
          data-max-label="<?= html_escape($effectiveMaxLabel) ?>">

        <header class="crt-header">
            <a href="<?= base_url('all/tickets') ?>" class="crt-back-link">
                <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="m15 18-6-6 6-6" />
                </svg>
                Back to Tickets
            </a>

            <div class="crt-title-row">
                <div>
                    <h1 class="crt-title"><?= html_escape($headingText) ?></h1>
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

        <!-- Dynamic AJAX Submission Feedback -->
        <div id="crtSuccessBanner" role="status" class="crt-alert crt-alert--success" hidden>
            <div class="crt-alert-body">
                <svg class="crt-alert-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="M22 11.08V12a10 10 0 1 1-5.93-9.14" />
                    <polyline points="22 4 12 14.01 9 11.01" />
                </svg>
                <span id="crtSuccessMessage"></span>
            </div>
            <div class="crt-alert-actions">
                <a id="crtSuccessLink" href="#" class="crt-alert-link" hidden>View Ticket</a>
                <button type="button" id="dismissSuccessBanner" class="crt-alert-dismiss" aria-label="Dismiss success notice">&times;</button>
            </div>
        </div>

        <div id="crtErrorBanner" role="alert" class="crt-alert crt-alert--error" hidden>
            <div class="crt-alert-body">
                <svg class="crt-alert-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <circle cx="12" cy="12" r="10" />
                    <line x1="12" x2="12" y1="8" y2="12" />
                    <line x1="12" x2="12.01" y1="16" y2="16" />
                </svg>
                <span id="crtErrorMessage"></span>
            </div>
            <button type="button" id="dismissErrorBanner" class="crt-alert-dismiss" aria-label="Dismiss error notice">&times;</button>
        </div>

        <form id="create_ticket_form" enctype="multipart/form-data" novalidate>

            <div class="crt-grid">

                <!-- Primary Ticket Content -->
                <div class="crt-panel">

                    <section class="crt-panel-section" aria-labelledby="crt-ajax-details-heading">
                        <h2 id="crt-ajax-details-heading" class="crt-section-heading">Ticket Details</h2>

                        <div class="crt-stack">

                            <div class="crt-field">
                                <div class="crt-label-row">
                                    <label for="ticket_subject" class="crt-label">
                                        Subject <span class="crt-req-mark" aria-hidden="true">*</span>
                                    </label>
                                    <span id="subject_counter" class="crt-counter" aria-live="polite">0 chars</span>
                                </div>
                                <input
                                    type="text"
                                    id="ticket_subject"
                                    name="subject"
                                    required
                                    autocomplete="off"
                                    placeholder="e.g., Unable to access shared network folder"
                                    value="<?= html_escape($ticket_row['title'] ?? '') ?>"
                                    aria-invalid="false"
                                    aria-describedby="subject_help error_subject"
                                    class="crt-input"
                                />
                                <p id="subject_help" class="crt-help">Use a short, specific summary that helps staff triage your request quickly.</p>
                                <small id="error_subject" class="crt-error" role="alert"></small>
                            </div>

                            <div class="crt-field">
                                <div class="crt-label-row">
                                    <label for="ticket_description" class="crt-label">
                                        Description <span class="crt-req-mark" aria-hidden="true">*</span>
                                    </label>
                                    <span id="description_counter" class="crt-counter" aria-live="polite">0 chars</span>
                                </div>
                                <textarea
                                    id="ticket_description"
                                    name="description"
                                    required
                                    placeholder="Explain what happened, what you expected, and any error messages or steps to reproduce..."
                                    aria-invalid="false"
                                    aria-describedby="description_help error_description"
                                    class="crt-textarea"
                                ><?= html_escape($ticket_row['body'] ?? '') ?></textarea>
                                <p id="description_help" class="crt-help">Include affected workstations, dates, or reference numbers when applicable.</p>
                                <small id="error_description" class="crt-error" role="alert"></small>
                            </div>

                        </div>
                    </section>

                    <section class="crt-panel-section" aria-labelledby="crt-ajax-attachments-heading">
                        <h2 id="crt-ajax-attachments-heading" class="crt-section-heading">
                            Attachments <span class="crt-optional-tag">(Optional)</span>
                        </h2>

                        <div class="crt-field">
                            <label for="fileInput" id="fileDropzone" class="crt-dropzone">
                                <input
                                    class="crt-dropzone-input"
                                    name="attachment[]"
                                    type="file"
                                    id="fileInput"
                                    multiple
                                    accept=".gif,.jpg,.jpeg,.png,.webp,.pdf,.doc,.docx,.xls,.xlsx,.ppt,.pptx,.txt,.csv,.zip,.rar"
                                    aria-describedby="file_upload_help error_attachment"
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

                            <small id="error_attachment" class="crt-error" role="alert"><?= html_escape($errFile) ?></small>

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
                            <label for="department_dropdown" class="crt-label">
                                Department In-Charge <span class="crt-req-mark" aria-hidden="true">*</span>
                            </label>
                            <div class="crt-select-wrap">
                                <select
                                    name="department"
                                    id="department_dropdown"
                                    required
                                    data-selected_id="<?= html_escape($ticket_row['department_id'] ?? '') ?>"
                                    aria-invalid="false"
                                    aria-describedby="department_help error_depertment"
                                    class="crt-select"
                                >
                                    <option value="" disabled selected>Loading departments...</option>
                                </select>
                                <svg class="crt-select-chevron" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                    <path d="m6 9 6 6 6-6" />
                                </svg>
                            </div>
                            <p id="department_help" class="crt-help">Select the team responsible for handling this request.</p>
                            <small id="error_depertment" class="crt-error" role="alert"></small>
                            <button type="button" id="retryDeptLoadBtn" class="crt-dept-retry" hidden>Retry loading departments</button>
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
