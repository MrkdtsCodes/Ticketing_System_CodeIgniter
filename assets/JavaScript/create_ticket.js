$(function () {
    const base_url = 'http://localhost/Projects/TICKETING_SYSTEM/';
    const ALLOWED_EXT = ['gif', 'jpg', 'jpeg', 'png', 'webp', 'pdf', 'doc', 'docx', 'xls', 'xlsx', 'ppt', 'pptx', 'txt', 'csv', 'zip', 'rar'];
    const MAX_BYTES = 5 * 1024 * 1024; // 5MB

    const selectedDeptId = $('#department_dropdown').data('selected_id');
    const fileInput = document.getElementById('fileInput');
    const previewContainer = document.getElementById('filePreviewContainer');

    function formatSize(bytes) {
        if (bytes < 1024) return bytes + ' B';
        if (bytes < 1024 * 1024) return (bytes / 1024).toFixed(1) + ' KB';
        return (bytes / (1024 * 1024)).toFixed(1) + ' MB';
    }

    function renderFilePreview() {
        if (!fileInput || !previewContainer) return;
        previewContainer.innerHTML = '';

        Array.from(fileInput.files).forEach((file, index) => {
            const chip = document.createElement('div');
            chip.className = 'inline-flex items-center gap-2 bg-[#292F38] border border-[#414955] text-[#E6E9EF] text-xs px-3 py-1.5 rounded-lg mr-2 mb-2';

            const name = document.createElement('span');
            name.textContent = `${file.name} (${formatSize(file.size)})`;

            const rm = document.createElement('button');
            rm.type = 'button';
            rm.textContent = '×';
            rm.className = 'text-[#EB949D] hover:text-[#DF6B77] font-semibold leading-none';
            rm.addEventListener('click', () => {
                const dt = new DataTransfer();
                Array.from(fileInput.files).forEach((f, i) => {
                    if (i !== index) dt.items.add(f);
                });
                fileInput.files = dt.files;
                renderFilePreview();
            });

            chip.appendChild(name);
            chip.appendChild(rm);
            previewContainer.appendChild(chip);
        });
    }

    function validateFiles() {
        if (!fileInput || !fileInput.files.length) return true;
        const dt = new DataTransfer();
        const rejected = [];

        Array.from(fileInput.files).forEach((file) => {
            const ext = (file.name.split('.').pop() || '').toLowerCase();
            if (!ALLOWED_EXT.includes(ext)) {
                rejected.push(`${file.name} (unsupported type)`);
            } else if (file.size > MAX_BYTES) {
                rejected.push(`${file.name} (over 5MB)`);
            } else {
                dt.items.add(file);
            }
        });

        if (rejected.length) {
            fileInput.files = dt.files;
            const msg = 'Skipped invalid file(s): ' + rejected.join(', ');
            if (window.notify) window.notify.warning(msg);
            else alert(msg);
        }

        renderFilePreview();
        return true;
    }

    if (fileInput) {
        fileInput.addEventListener('change', validateFiles);
    }

    // Load department dropdown options
    $.ajax({
        url: base_url + 'Pages/dsplyDept',
        type: 'GET',
        dataType: 'json',
        success: function (response) {
            let optionsHtml = '<option value="" disabled selected>Select Department</option>';
            response.forEach((dept) => {
                const isSelected = String(dept.id) === String(selectedDeptId) ? 'selected' : '';
                optionsHtml += `<option value="${dept.id}" ${isSelected}>${dept.dept_name}</option>`;
            });
            $('#department_dropdown').html(optionsHtml);
        },
        error: function (error) {
            console.error('Department load error:', error);
        },
    });

    $('#create_ticket_form').on('reset', function () {
        if (previewContainer) previewContainer.innerHTML = '';
        $('#error_subject, #error_description, #error_depertment').text('');
    });

    $('#create_ticket_form').on('submit', async function (event) {
        event.preventDefault();

        const form = this;
        const subject = $("[name='subject']").val().trim();
        const description = $("[name='description']").val().trim();
        const dept = $('[name="department"]').val();

        $('#error_subject, #error_description, #error_depertment').text('');
        let isValid = true;

        if (subject === '') {
            $('#error_subject').text('Subject is required').addClass('text-[#EB949D]');
            isValid = false;
        }
        if (description === '') {
            $('#error_description').text('Description is required').addClass('text-[#EB949D]');
            isValid = false;
        }
        if (!dept) {
            $('#error_depertment').text('Please select a department').addClass('text-[#EB949D]');
            isValid = false;
        }
        if (!isValid) return;

        const formdata = new FormData(form);
        const submitBtn = $(form).find('[type="submit"]');
        submitBtn.prop('disabled', true);

        try {
            const response = await fetch(base_url + 'ticket/creation', {
                method: 'POST',
                headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                body: formdata,
            });
            const data = await response.json().catch(() => ({}));

            if (!response.ok || !data.success) {
                const errMsg = data.message || 'Could not create ticket.';
                if (window.notify) window.notify.error(errMsg);
                else alert(errMsg);
                return;
            }

            const okMsg = data.attachments_count > 0
                ? `${data.message} (${data.attachments_count} attachment${data.attachments_count > 1 ? 's' : ''})`
                : data.message;

            if (window.notify) window.notify.success(okMsg);
            else alert(okMsg);

            form.reset();
            if (previewContainer) previewContainer.innerHTML = '';
        } catch (error) {
            console.error(error);
            if (window.notify) window.notify.error('Network error while uploading ticket.');
            else alert('Network error while uploading ticket.');
        } finally {
            submitBtn.prop('disabled', false);
        }
    });
});
