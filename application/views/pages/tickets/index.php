<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>Tickets — Ticketing System</title>
    <link rel="stylesheet" href="<?= base_url('assets/CSS/tickets.css') ?>" />
</head>

<body class="min-h-screen">

    <main class="tkt-root w-full pt-24 pb-10 px-5 sm:px-6 lg:px-8">

        <!-- FILTER BAR -->
        <section aria-label="Ticket filters" class="tkt-panel p-4 mb-5">
            <form id="tickets_filter" class="tkt-filter-form">

                <!-- Status -->
                <div class="tkt-filter-field">
                    <label for="status" class="mb-1.5 block text-xs font-medium text-[#A1AAB7]">Status</label>
                    <div class="tkt-select-wrap">
                        <select name="status" id="status" class="tkt-select">
                            <option value="">All statuses</option>
                            <option value="for_approval">For Approval</option>
                            <option value="approved">Approved</option>
                            <option value="assigned">Assigned</option>
                            <option value="on_going">On-Going</option>
                            <option value="for_testing">For Testing</option>
                            <option value="closed">Closed</option>
                            <option value="rejected">Rejected</option>
                        </select>
                        <svg class="pointer-events-none absolute right-2.5 top-1/2 -translate-y-1/2 w-4 h-4 text-[#A1AAB7]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m6 9 6 6 6-6"/></svg>
                    </div>
                </div>

                <!-- Priority -->
                <div class="tkt-filter-field tkt-filter-field--sm">
                    <label for="priority" class="mb-1.5 block text-xs font-medium text-[#A1AAB7]">Priority</label>
                    <div class="tkt-select-wrap">
                        <select name="priority" id="priority" class="tkt-select">
                            <option value="">All priorities</option>
                            <option value="high">High</option>
                            <option value="medium">Medium</option>
                            <option value="low">Low</option>
                        </select>
                        <svg class="pointer-events-none absolute right-2.5 top-1/2 -translate-y-1/2 w-4 h-4 text-[#A1AAB7]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m6 9 6 6 6-6"/></svg>
                    </div>
                </div>

                <!-- Assigned Employee -->
                <div class="tkt-filter-field tkt-filter-field--lg">
                    <label for="assigned_employee" class="mb-1.5 block text-xs font-medium text-[#A1AAB7]">Assigned employee</label>
                    <div class="tkt-select-wrap">
                        <select name="assigned_employee" id="assigned_employee" class="tkt-select">
                            <option value="">All employees</option>
                            <?php if (!empty($employees)): ?>
                                <?php foreach ($employees as $emp): ?>
                                    <option value="<?= $emp['emp_id'] ?>"><?= html_escape($emp['fullname']) ?></option>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </select>
                        <svg class="pointer-events-none absolute right-2.5 top-1/2 -translate-y-1/2 w-4 h-4 text-[#A1AAB7]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m6 9 6 6 6-6"/></svg>
                    </div>
                </div>

                <!-- Filter Actions -->
                <div class="tkt-filter-actions">
                    <button type="submit" id="f_button"
                        class="sd-btn-primary inline-flex items-center gap-1.5 h-[38px] px-4 rounded-[10px] text-[0.8125rem] font-medium">
                        <svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><line x1="21" x2="14" y1="4" y2="4"/><line x1="10" x2="3" y1="4" y2="4"/><line x1="21" x2="12" y1="12" y2="12"/><line x1="8" x2="3" y1="12" y2="12"/><line x1="21" x2="16" y1="20" y2="20"/><line x1="12" x2="3" y1="20" y2="20"/><line x1="14" x2="14" y1="2" y2="6"/><line x1="8" x2="8" y1="10" y2="14"/><line x1="16" x2="16" y1="18" y2="22"/></svg>
                        Apply filters
                    </button>
                    <button type="button" id="f_reset_btn"
                        class="sd-btn-secondary inline-flex items-center gap-1.5 h-[38px] px-3.5 rounded-[10px] text-[0.8125rem] font-medium">
                        <svg class="w-3.5 h-3.5 text-[#A1AAB7]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 12a9 9 0 1 0 9-9 9.75 9.75 0 0 0-6.74 2.74L3 8"/><path d="M3 3v5h5"/></svg>
                        Reset
                    </button>
                </div>

            </form>
        </section>

        <!-- Table gets swapped in here -->
        <div id="Target">
            <?php $this->load->view('pages/tickets/posts'); ?>
        </div>

    </main>

    <script src="<?= base_url('assets/JavaScript/jquery-4.0.0.min.js') ?>"></script>
    <script src="<?= base_url('assets/JavaScript/all_tickets_view.js') ?>"></script>
    <script>

        $(document).ready(function(){
            const base_url = '<?= base_url() ?>';
            const form = document.getElementById('tickets_filter');
            const target = $('#Target');

            // Delegated, so it still works on .limits elements that arrive after a swap
            $(document).on('click', '.limits', function (){
                const limit = this.getAttribute('data-limit');
                target.addClass('is-loading');
                $.ajax({
                    url: base_url + "filterTicket/" + limit,
                    type: "GET",
                    dataType: "html",
                    success: function(response){
                        target.html(response);
                    },
                    error: function(error){
                        console.error("The Error is: ", error);
                    },
                    complete: function(){
                        target.removeClass('is-loading');
                    }
                });
            });

            $('#f_button').click(function(e){
                e.preventDefault();

                const formData = new FormData(form);
                const formObjct = Object.fromEntries(formData);
                target.addClass('is-loading');

                $.post(base_url + 'filterTicket', {formObjct}, function(response){
                    target.html(response);
                }).always(function(){
                    target.removeClass('is-loading');
                });
            });

            $('#f_reset_btn').click(function(){
                form.reset();
                $('#f_button').trigger('click');
            });

            $(document).on('click', '.pagination a', function(e){
                e.preventDefault();

                const page = $(this).data('ci-pagination-page');
                const offset = (page - 1) * 10;

                const formObjct = Object.fromEntries(new FormData(form));
                target.addClass('is-loading');

                $.post(base_url + 'filterTicket', {formObjct, offset}, function(response){
                    target.html(response);
                }).always(function(){
                    target.removeClass('is-loading');
                });
            });
        });
    </script>
</body>

</html>
