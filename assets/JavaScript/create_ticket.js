$(function () {
    const root = document.getElementById('crt-ticket-root');
    const base_url = (root && root.dataset.baseUrl)
        ? root.dataset.baseUrl
        : 'http://localhost/Projects/TICKETING_SYSTEM/';

    const ALLOWED_EXT = ['gif', 'jpg', 'jpeg', 'png', 'webp', 'pdf', 'doc', 'docx', 'xls', 'xlsx', 'ppt', 'pptx', 'txt', 'csv', 'zip', 'rar'];
    const MAX_BYTES = (root && root.dataset.maxBytes) ? parseInt(root.dataset.maxBytes, 10) : 5 * 1024 * 1024;
    const MAX_LABEL = (root && root.dataset.maxLabel) ? root.dataset.maxLabel : '5 MB';

    const form = document.getElementById('create_ticket_form');
    if (!form) return;

    const subjectInput = form.querySelector('[name="subject"]');
    const descriptionInput = form.querySelector('[name="description"]');
    const deptSelect = document.getElementById('department_dropdown');
    const selectedDeptId = deptSelect ? (deptSelect.dataset.selected_id || '') : '';

    const subjectCounter = document.getElementById('subject_counter');
    const descriptionCounter = document.getElementById('description_counter');

    const errorSubject = document.getElementById('error_subject');
    const errorDescription = document.getElementById('error_description');
    const errorDept = document.getElementById('error_depertment');
    const retryDeptBtn = document.getElementById('retryDeptLoadBtn');

    const fileInput = document.getElementById('fileInput');
    const dropzone = document.getElementById('fileDropzone');
    const previewContainer = document.getElementById('filePreviewContainer');
    const summaryBar = document.getElementById('fileSummaryBar');
    const summaryText = document.getElementById('fileSummaryText');
    const clearFilesBtn = document.getElementById('clearFilesBtn');
    const warningBanner = document.getElementById('fileWarningBanner');
    const warningText = document.getElementById('fileWarningText');
    const dismissWarningBtn = document.getElementById('dismissFileWarning');

    const successBanner = document.getElementById('crtSuccessBanner');
    const successMessage = document.getElementById('crtSuccessMessage');
    const successLink = document.getElementById('crtSuccessLink');
    const dismissSuccessBtn = document.getElementById('dismissSuccessBanner');

    const errorBanner = document.getElementById('crtErrorBanner');
    const errorMessage = document.getElementById('crtErrorMessage');
    const dismissErrorBtn = document.getElementById('dismissErrorBanner');

    const submitBtn = document.getElementById('submitTicketBtn') || form.querySelector('[type="submit"]');
    const submitSpinner = document.getElementById('submitSpinner');
    const submitIcon = document.getElementById('submitIcon');
    const submitLabel = document.getElementById('submitLabel');

    let attachedFiles = [];
    let departmentsReady = false;
    let isSubmitting = false;

    function formatSize(bytes) {
        if (bytes < 1024) return bytes + ' B';
        if (bytes < 1024 * 1024) return (bytes / 1024).toFixed(1) + ' KB';
        return (bytes / (1024 * 1024)).toFixed(2) + ' MB';
    }

    function updateCounters() {
        if (subjectCounter && subjectInput) {
            const len = subjectInput.value.length;
            subjectCounter.textContent = len + (len === 1 ? ' char' : ' chars');
        }
        if (descriptionCounter && descriptionInput) {
            const len = descriptionInput.value.length;
            descriptionCounter.textContent = len + (len === 1 ? ' char' : ' chars');
        }
    }

    function setFieldError(el, errEl, message) {
        if (errEl) errEl.textContent = message;
        if (!el) return;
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

    function showSuccessBanner(message, ticketId) {
        if (!successBanner || !successMessage) return;
        successMessage.textContent = message;
        if (successLink) {
            if (ticketId) {
                successLink.href = base_url + 'ticket/view/' + encodeURIComponent(ticketId);
                successLink.hidden = false;
            } else {
                successLink.hidden = true;
            }
        }
        successBanner.hidden = false;
        if (errorBanner) errorBanner.hidden = true;
    }

    function showErrorBanner(message) {
        if (!errorBanner || !errorMessage) return;
        errorMessage.textContent = message;
        errorBanner.hidden = false;
        if (successBanner) successBanner.hidden = true;
    }

    function setSubmitState(loading) {
        isSubmitting = loading;
        if (submitBtn) {
            submitBtn.disabled = loading;
        }
        if (submitSpinner) submitSpinner.hidden = !loading;
        if (submitIcon) submitIcon.hidden = loading;
        if (submitLabel) submitLabel.textContent = loading ? 'Submitting...' : 'Submit Ticket';
    }

    function syncFileInput() {
        if (!fileInput) return;
        const dt = new DataTransfer();
        attachedFiles.forEach((f) => dt.items.add(f));
        fileInput.files = dt.files;
    }

    function renderFilePreview() {
        if (!previewContainer) return;
        previewContainer.innerHTML = '';

        if (attachedFiles.length === 0) {
            if (summaryBar) summaryBar.hidden = true;
            return;
        }

        if (summaryBar && summaryText) {
            const totalBytes = attachedFiles.reduce((sum, f) => sum + f.size, 0);
            summaryText.textContent = attachedFiles.length + (attachedFiles.length === 1 ? ' file' : ' files') + ' attached \u00b7 ' + formatSize(totalBytes);
            summaryBar.hidden = false;
        }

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
            sizeEl.textContent = formatSize(file.size);

            textWrap.appendChild(nameEl);
            textWrap.appendChild(sizeEl);
            info.appendChild(badge);
            info.appendChild(textWrap);

            const removeBtn = document.createElement('button');
            removeBtn.type = 'button';
            removeBtn.className = 'crt-file-remove';
            removeBtn.setAttribute('aria-label', 'Remove ' + file.name);
            removeBtn.innerHTML = '<svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><line x1="18" x2="6" y1="6" y2="18"/><line x1="6" x2="18" y1="6" y2="18"/></svg>';
            removeBtn.addEventListener('click', () => {
                attachedFiles.splice(index, 1);
                syncFileInput();
                renderFilePreview();
            });

            row.appendChild(info);
            row.appendChild(removeBtn);
            previewContainer.appendChild(row);
        });
    }

    function addFiles(fileList) {
        if (!fileList || !fileList.length) return;
        const rejected = [];

        Array.from(fileList).forEach((file) => {
            const ext = (file.name.split('.').pop() || '').toLowerCase();
            if (!ALLOWED_EXT.includes(ext)) {
                rejected.push(`${file.name} (unsupported type)`);
                return;
            }
            if (file.size > MAX_BYTES) {
                rejected.push(`${file.name} (exceeds ${MAX_LABEL})`);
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
        renderFilePreview();

        if (rejected.length) {
            const msg = 'Skipped: ' + rejected.join(', ');
            showFileWarning(msg);
            if (window.notify) window.notify.warning(msg);
        } else {
            showFileWarning('');
        }
    }

    if (fileInput) {
        fileInput.addEventListener('change', () => {
            if (fileInput.files && fileInput.files.length) {
                addFiles(fileInput.files);
            }
        });
    }

    if (dropzone) {
        ['dragenter', 'dragover'].forEach((evt) => {
            dropzone.addEventListener(evt, (e) => {
                e.preventDefault();
                e.stopPropagation();
                dropzone.classList.add('is-dragover');
            });
        });
        ['dragleave', 'drop'].forEach((evt) => {
            dropzone.addEventListener(evt, (e) => {
                e.preventDefault();
                e.stopPropagation();
                dropzone.classList.remove('is-dragover');
            });
        });
        dropzone.addEventListener('drop', (e) => {
            if (e.dataTransfer && e.dataTransfer.files && e.dataTransfer.files.length) {
                addFiles(e.dataTransfer.files);
            }
        });
    }

    if (clearFilesBtn) {
        clearFilesBtn.addEventListener('click', () => {
            attachedFiles = [];
            syncFileInput();
            renderFilePreview();
            showFileWarning('');
        });
    }

    if (dismissWarningBtn) {
        dismissWarningBtn.addEventListener('click', () => showFileWarning(''));
    }
    if (dismissSuccessBtn && successBanner) {
        dismissSuccessBtn.addEventListener('click', () => { successBanner.hidden = true; });
    }
    if (dismissErrorBtn && errorBanner) {
        dismissErrorBtn.addEventListener('click', () => { errorBanner.hidden = true; });
    }

    // Load department dropdown options
    function loadDepartments() {
        if (!deptSelect) return;
        departmentsReady = false;
        deptSelect.innerHTML = '<option value="" disabled selected>Loading departments...</option>';
        if (retryDeptBtn) retryDeptBtn.hidden = true;
        setFieldError(deptSelect, errorDept, '');

        $.ajax({
            url: base_url + 'Pages/dsplyDept',
            type: 'GET',
            dataType: 'json',
            success: function (response) {
                const list = Array.isArray(response) ? response : [];
                deptSelect.innerHTML = '';

                const placeholder = document.createElement('option');
                placeholder.value = '';
                placeholder.disabled = true;
                placeholder.selected = !selectedDeptId;
                placeholder.textContent = 'Select department';
                deptSelect.appendChild(placeholder);

                list.forEach((dept) => {
                    const opt = document.createElement('option');
                    opt.value = dept.id;
                    opt.textContent = dept.dept_name;
                    if (String(dept.id) === String(selectedDeptId)) {
                        opt.selected = true;
                    }
                    deptSelect.appendChild(opt);
                });

                deptSelect.disabled = false;
                deptSelect.removeAttribute('disabled');
                departmentsReady = true;
                setSubmitState(false);
            },
            error: function (error) {
                console.error('Department load error:', error);
                deptSelect.innerHTML = '<option value="" disabled selected>Unable to load departments</option>';
                departmentsReady = false;
                setFieldError(deptSelect, errorDept, 'Failed to load department list.');
                if (retryDeptBtn) retryDeptBtn.hidden = false;
                setSubmitState(false);
            },
        });
    }

    if (retryDeptBtn) {
        retryDeptBtn.addEventListener('click', loadDepartments);
    }

    if (subjectInput) {
        subjectInput.addEventListener('input', () => {
            updateCounters();
            if (subjectInput.value.trim() !== '') setFieldError(subjectInput, errorSubject, '');
        });
    }

    if (descriptionInput) {
        descriptionInput.addEventListener('input', () => {
            updateCounters();
            if (descriptionInput.value.trim() !== '') setFieldError(descriptionInput, errorDescription, '');
        });
    }

    if (deptSelect) {
        deptSelect.addEventListener('change', () => {
            if (deptSelect.value) setFieldError(deptSelect, errorDept, '');
        });
    }

    $('#create_ticket_form').on('reset', function () {
        attachedFiles = [];
        setTimeout(() => {
            syncFileInput();
            renderFilePreview();
            showFileWarning('');
            setFieldError(subjectInput, errorSubject, '');
            setFieldError(descriptionInput, errorDescription, '');
            setFieldError(deptSelect, errorDept, '');
            if (errorBanner) errorBanner.hidden = true;
            updateCounters();
        }, 0);
    });

    $('#create_ticket_form').on('submit', async function (event) {
        event.preventDefault();
        if (isSubmitting) return;

        const subject = subjectInput ? subjectInput.value.trim() : '';
        const description = descriptionInput ? descriptionInput.value.trim() : '';
        const dept = deptSelect ? deptSelect.value : '';

        if (errorBanner) errorBanner.hidden = true;
        let firstInvalid = null;

        if (subject === '') {
            setFieldError(subjectInput, errorSubject, 'Enter a subject for this ticket.');
            firstInvalid = firstInvalid || subjectInput;
        } else {
            setFieldError(subjectInput, errorSubject, '');
        }

        if (description === '') {
            setFieldError(descriptionInput, errorDescription, 'Describe the issue before submitting.');
            firstInvalid = firstInvalid || descriptionInput;
        } else {
            setFieldError(descriptionInput, errorDescription, '');
        }

        if (!dept) {
            setFieldError(deptSelect, errorDept, 'Select the department in charge.');
            firstInvalid = firstInvalid || deptSelect;
        } else {
            setFieldError(deptSelect, errorDept, '');
        }

        if (firstInvalid) {
            firstInvalid.focus();
            return;
        }

        const formdata = new FormData(form);
        setSubmitState(true);

        try {
            const response = await fetch(base_url + 'ticket/creation', {
                method: 'POST',
                headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                body: formdata,
            });
            const data = await response.json().catch(() => ({}));

            if (!response.ok || !data.success) {
                const errMsg = data.message || 'Could not create ticket. Please try again.';
                showErrorBanner(errMsg);
                if (window.notify) window.notify.error(errMsg);
                return;
            }

            const okMsg = data.attachments_count > 0
                ? `${data.message} (${data.attachments_count} attachment${data.attachments_count > 1 ? 's' : ''})`
                : data.message;

            showSuccessBanner(okMsg, data.ticket_id);
            if (window.notify) window.notify.success(okMsg);

            form.reset();
        } catch (error) {
            console.error(error);
            const netErr = 'Network error while submitting ticket. Please check your connection and try again.';
            showErrorBanner(netErr);
            if (window.notify) window.notify.error(netErr);
        } finally {
            setSubmitState(false);
        }
    });

    updateCounters();
    loadDepartments();
});
