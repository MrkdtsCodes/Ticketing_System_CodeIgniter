<?php
$accountsList    = isset($accounts) ? $accounts : [];
$departmentsList = isset($departments) ? $departments : [];
$rolesList       = isset($roles) ? $roles : [];
$summaryData     = isset($summary) ? $summary : ['total' => 0, 'active' => 0, 'inactive' => 0, 'admins' => 0, 'employees' => 0];
$currentUserId   = isset($current_user_id) ? (int) $current_user_id : 0;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>Employees — Ticketing System</title>
    <link rel="stylesheet" href="<?= base_url('assets/CSS/employees.css') ?>" />
</head>
<body class="min-h-screen">

    <main id="employees-root"
          class="emp-root w-full pt-24 pb-12 px-5 sm:px-6 lg:px-8"
          data-create-url="<?= html_escape(base_url('employees/create')) ?>"
          data-update-base-url="<?= html_escape(base_url('employees/update/')) ?>"
          data-soft-delete-base-url="<?= html_escape(base_url('employees/soft-delete/')) ?>"
          data-restore-base-url="<?= html_escape(base_url('employees/restore/')) ?>"
          data-current-user-id="<?= $currentUserId ?>">

        <!-- PAGE HEADER -->
        <header class="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between mb-6">
            <div class="min-w-0">
                <h1 class="text-[1.375rem] font-semibold tracking-[-0.025em] text-[#E6E9EF] leading-tight">
                    Employees
                </h1>
                <p class="text-[0.8125rem] text-[#A1AAB7] mt-1">
                    Create employee accounts, assign roles, and revoke access via soft delete.
                </p>
            </div>

            <button type="button" id="openCreateEmployeeBtn"
                    class="sd-btn-primary inline-flex items-center gap-2 h-[38px] px-4 rounded-[10px] text-[0.8125rem] font-medium shrink-0">
                <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><line x1="19" x2="19" y1="8" y2="14"/><line x1="22" x2="16" y1="11" y2="11"/></svg>
                Add Employee
            </button>
        </header>

        <!-- UNIFIED KPI LEDGER STRIP -->
        <section aria-label="Employee directory metrics" class="emp-panel mb-5 overflow-hidden">
            <div class="emp-kpi-grid grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-5 gap-px">
                <div class="emp-kpi-cell">
                    <span class="text-xs font-medium text-[#A1AAB7]">Total accounts</span>
                    <p id="stat-total" class="emp-kpi-value tabular-nums mt-2"><?= number_format((int) $summaryData['total']) ?></p>
                </div>
                <div class="emp-kpi-cell">
                    <div class="flex items-center justify-between gap-2">
                        <span class="text-xs font-medium text-[#A1AAB7]">Active</span>
                        <span class="w-2 h-2 rounded-full bg-[#4EBA8D]" aria-hidden="true"></span>
                    </div>
                    <p id="stat-active" class="emp-kpi-value tabular-nums mt-2"><?= number_format((int) $summaryData['active']) ?></p>
                </div>
                <div class="emp-kpi-cell">
                    <div class="flex items-center justify-between gap-2">
                        <span class="text-xs font-medium text-[#A1AAB7]">Admins</span>
                        <span class="w-2 h-2 rounded-full bg-[#8A84E2]" aria-hidden="true"></span>
                    </div>
                    <p id="stat-admins" class="emp-kpi-value tabular-nums mt-2"><?= number_format((int) $summaryData['admins']) ?></p>
                </div>
                <div class="emp-kpi-cell">
                    <div class="flex items-center justify-between gap-2">
                        <span class="text-xs font-medium text-[#A1AAB7]">Employees</span>
                        <span class="w-2 h-2 rounded-full bg-[#5B8DEF]" aria-hidden="true"></span>
                    </div>
                    <p id="stat-employees" class="emp-kpi-value tabular-nums mt-2"><?= number_format((int) $summaryData['employees']) ?></p>
                </div>
                <div class="emp-kpi-cell col-span-2 sm:col-span-1">
                    <div class="flex items-center justify-between gap-2">
                        <span class="text-xs font-medium text-[#A1AAB7]">Deleted</span>
                        <span class="w-2 h-2 rounded-full bg-[#DF6B77]" aria-hidden="true"></span>
                    </div>
                    <p id="stat-inactive" class="emp-kpi-value tabular-nums mt-2"><?= number_format((int) $summaryData['inactive']) ?></p>
                </div>
            </div>
        </section>

        <!-- FILTER BAR -->
        <section aria-label="Employee filters" class="emp-panel p-4 mb-5">
            <div class="flex flex-wrap items-center gap-3">

                <!-- Status tabs -->
                <div class="emp-segment-group" role="group" aria-label="Account status view">
                    <button type="button" class="emp-segment-btn" data-status-tab="active" aria-pressed="true">
                        Active
                        <span id="tab-count-active" class="text-[11px] font-semibold text-[#A1AAB7] tabular-nums"><?= (int) $summaryData['active'] ?></span>
                    </button>
                    <button type="button" class="emp-segment-btn" data-status-tab="inactive" aria-pressed="false">
                        Deleted
                        <span id="tab-count-inactive" class="text-[11px] font-semibold text-[#A1AAB7] tabular-nums"><?= (int) $summaryData['inactive'] ?></span>
                    </button>
                    <button type="button" class="emp-segment-btn" data-status-tab="all" aria-pressed="false">
                        All
                    </button>
                </div>

                <!-- Search -->
                <div class="emp-filter-field emp-filter-field--search">
                    <label for="emp-search" class="sr-only">Search employees</label>
                    <svg class="pointer-events-none absolute left-3 top-1/2 -translate-y-1/2 w-4 h-4 text-[#A1AAB7]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="11" cy="11" r="8"/><path d="m21 21-4.3-4.3"/></svg>
                    <input type="search" id="emp-search" placeholder="Search name, email, dept..."
                           class="emp-input" style="padding-left: 34px;" />
                </div>

                <!-- Role filter -->
                <div class="emp-filter-field emp-filter-field--role">
                    <label for="emp-role-filter" class="sr-only">Filter by role</label>
                    <select id="emp-role-filter" class="emp-select">
                        <option value="">All roles</option>
                        <?php foreach ($rolesList as $role): ?>
                            <option value="<?= (int) $role['id'] ?>"><?= html_escape($role['role_name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                    <svg class="pointer-events-none absolute right-2.5 top-1/2 -translate-y-1/2 w-4 h-4 text-[#A1AAB7]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m6 9 6 6 6-6"/></svg>
                </div>

                <!-- Department filter -->
                <div class="emp-filter-field emp-filter-field--dept">
                    <label for="emp-dept-filter" class="sr-only">Filter by department</label>
                    <select id="emp-dept-filter" class="emp-select">
                        <option value="">All departments</option>
                        <?php foreach ($departmentsList as $dept): ?>
                            <option value="<?= (int) $dept['id'] ?>"><?= html_escape($dept['dept_name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                    <svg class="pointer-events-none absolute right-2.5 top-1/2 -translate-y-1/2 w-4 h-4 text-[#A1AAB7]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m6 9 6 6 6-6"/></svg>
                </div>

                <!-- Reset -->
                <button type="button" id="emp-filter-reset"
                        class="sd-btn-secondary inline-flex items-center gap-1.5 h-[38px] px-3.5 rounded-[10px] text-[0.8125rem] font-medium">
                    <svg class="w-3.5 h-3.5 text-[#A1AAB7]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 12a9 9 0 1 0 9-9 9.75 9.75 0 0 0-6.74 2.74L3 8"/><path d="M3 3v5h5"/></svg>
                    Reset
                </button>
            </div>
        </section>

        <!-- DIRECTORY TABLE -->
        <section aria-label="Employee accounts table" class="emp-panel w-full overflow-hidden">
            <div class="w-full overflow-x-auto">
                <table class="w-full text-sm text-left text-[#E6E9EF] border-collapse">
                    <thead class="sticky top-0 z-10 bg-[#292F38] border-b border-[#414955] text-[11px] font-semibold uppercase tracking-wider text-[#A1AAB7]">
                        <tr>
                            <th scope="col" class="pl-5 pr-4 py-3.5 whitespace-nowrap">Employee</th>
                            <th scope="col" class="px-4 py-3.5 whitespace-nowrap">Email</th>
                            <th scope="col" class="px-4 py-3.5 whitespace-nowrap">Department</th>
                            <th scope="col" class="px-4 py-3.5 whitespace-nowrap">Role</th>
                            <th scope="col" class="px-4 py-3.5 whitespace-nowrap">Status</th>
                            <th scope="col" class="px-4 py-3.5 whitespace-nowrap">Joined</th>
                            <th scope="col" class="pl-4 pr-5 py-3.5 text-right whitespace-nowrap">Actions</th>
                        </tr>
                    </thead>
                    <tbody id="emp-table-body" class="divide-y divide-[#414955]/70 bg-[#303741]">
                        <!-- Hydrated dynamically -->
                    </tbody>
                    <tfoot class="border-t border-[#414955] bg-[#292F38]">
                        <tr>
                            <td colspan="7" class="px-5 py-3 text-xs text-[#A1AAB7] tabular-nums">
                                <span id="emp-table-count">Loading accounts...</span>
                            </td>
                        </tr>
                    </tfoot>
                </table>
            </div>
        </section>

    </main>

    <!-- CREATE / EDIT EMPLOYEE MODAL -->
    <div id="employeeFormModal" role="dialog" aria-modal="true" aria-labelledby="emp-modal-title"
         class="hidden fixed inset-0 z-50 bg-[#14171D]/70 overflow-y-auto">
        <div class="min-h-full flex items-center justify-center p-4">
            <div class="emp-modal-card w-full max-w-xl bg-[#303741] rounded-2xl border border-[#414955] overflow-hidden">

                <div class="px-6 py-4 border-b border-[#414955] bg-[#292F38] flex items-start justify-between gap-4">
                    <div>
                        <h2 id="emp-modal-title" class="text-base font-semibold text-[#E6E9EF] tracking-[-0.01em]">Add Employee</h2>
                        <p id="emp-modal-subtitle" class="text-xs text-[#A1AAB7] mt-0.5">Create an active employee account with department and role permissions.</p>
                    </div>
                    <button type="button" data-close-form-modal aria-label="Close employee dialog"
                            class="sd-btn-secondary shrink-0 w-8 h-8 flex items-center justify-center rounded-lg">
                        <svg class="w-4 h-4 text-[#A1AAB7]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M18 6 6 18"/><path d="m6 6 12 12"/></svg>
                    </button>
                </div>

                <form id="employeeForm" novalidate>
                    <div class="px-6 py-5 space-y-4">

                        <div id="emp-form-error" role="alert"
                             class="hidden rounded-xl border border-[#DF6B77]/35 bg-[#DF6B77]/12 px-3.5 py-2.5 text-xs font-medium text-[#EB949D]"></div>

                        <!-- Name row -->
                        <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                            <div>
                                <label for="field-firstname" class="block text-xs font-medium text-[#A1AAB7] mb-1.5">First name <span class="text-[#DF6B77]">*</span></label>
                                <input type="text" id="field-firstname" name="firstname" required class="emp-input" placeholder="Juan" />
                                <p data-field-error="firstname" class="hidden text-[11px] text-[#EB949D] mt-1"></p>
                            </div>
                            <div>
                                <label for="field-middlename" class="block text-xs font-medium text-[#A1AAB7] mb-1.5">Middle name</label>
                                <input type="text" id="field-middlename" name="middlename" class="emp-input" placeholder="Optional" />
                                <p data-field-error="middlename" class="hidden text-[11px] text-[#EB949D] mt-1"></p>
                            </div>
                            <div>
                                <label for="field-lastname" class="block text-xs font-medium text-[#A1AAB7] mb-1.5">Last name <span class="text-[#DF6B77]">*</span></label>
                                <input type="text" id="field-lastname" name="lastname" required class="emp-input" placeholder="Dela Cruz" />
                                <p data-field-error="lastname" class="hidden text-[11px] text-[#EB949D] mt-1"></p>
                            </div>
                        </div>

                        <!-- Birthdate & Zipcode -->
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                            <div>
                                <label for="field-birthdate" class="block text-xs font-medium text-[#A1AAB7] mb-1.5">Birthdate <span class="text-[#DF6B77]">*</span></label>
                                <input type="date" id="field-birthdate" name="birthdate" required class="emp-input" />
                                <p data-field-error="birthdate" class="hidden text-[11px] text-[#EB949D] mt-1"></p>
                            </div>
                            <div>
                                <label for="field-zipcode" class="block text-xs font-medium text-[#A1AAB7] mb-1.5">Zip code <span class="text-[#DF6B77]">*</span></label>
                                <input type="text" id="field-zipcode" name="zipcode" required maxlength="10" class="emp-input" placeholder="e.g. 1000" />
                                <p data-field-error="zipcode" class="hidden text-[11px] text-[#EB949D] mt-1"></p>
                            </div>
                        </div>

                        <!-- Address -->
                        <div>
                            <label for="field-address" class="block text-xs font-medium text-[#A1AAB7] mb-1.5">Address <span class="text-[#DF6B77]">*</span></label>
                            <input type="text" id="field-address" name="address" required class="emp-input" placeholder="Street, Barangay, City" />
                            <p data-field-error="address" class="hidden text-[11px] text-[#EB949D] mt-1"></p>
                        </div>

                        <!-- Department & Role -->
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 pt-3 border-t border-[#414955]">
                            <div>
                                <label for="field-department" class="block text-xs font-medium text-[#A1AAB7] mb-1.5">Department <span class="text-[#DF6B77]">*</span></label>
                                <div class="relative">
                                    <select id="field-department" name="department" required class="emp-select">
                                        <option value="">Select department</option>
                                        <?php foreach ($departmentsList as $dept): ?>
                                            <option value="<?= (int) $dept['id'] ?>"><?= html_escape($dept['dept_name']) ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                    <svg class="pointer-events-none absolute right-2.5 top-1/2 -translate-y-1/2 w-4 h-4 text-[#A1AAB7]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m6 9 6 6 6-6"/></svg>
                                </div>
                                <p data-field-error="department" class="hidden text-[11px] text-[#EB949D] mt-1"></p>
                            </div>
                            <div>
                                <label for="field-role" class="block text-xs font-medium text-[#A1AAB7] mb-1.5">Role <span class="text-[#DF6B77]">*</span></label>
                                <div class="relative">
                                    <select id="field-role" name="role" required class="emp-select">
                                        <option value="">Select role</option>
                                        <?php foreach ($rolesList as $role): ?>
                                            <option value="<?= (int) $role['id'] ?>"><?= html_escape($role['role_name']) ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                    <svg class="pointer-events-none absolute right-2.5 top-1/2 -translate-y-1/2 w-4 h-4 text-[#A1AAB7]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m6 9 6 6 6-6"/></svg>
                                </div>
                                <p data-field-error="role" class="hidden text-[11px] text-[#EB949D] mt-1"></p>
                            </div>
                        </div>

                        <!-- Email & Password -->
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                            <div>
                                <label for="field-email" class="block text-xs font-medium text-[#A1AAB7] mb-1.5">Work email <span class="text-[#DF6B77]">*</span></label>
                                <input type="email" id="field-email" name="email" required class="emp-input" placeholder="name@company.com" />
                                <p data-field-error="email" class="hidden text-[11px] text-[#EB949D] mt-1"></p>
                            </div>
                            <div>
                                <label for="field-password" class="block text-xs font-medium text-[#A1AAB7] mb-1.5">
                                    Password <span id="emp-password-req" class="text-[#DF6B77]">*</span>
                                </label>
                                <div class="relative">
                                    <input type="password" id="field-password" name="password" required minlength="8" class="emp-input" style="padding-right: 36px;" placeholder="Min. 8 characters" />
                                    <button type="button" id="toggle-emp-pw" aria-label="Toggle password visibility"
                                            class="absolute right-2.5 top-1/2 -translate-y-1/2 text-[#A1AAB7] hover:text-[#E6E9EF]">
                                        <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M2.062 12.348a1 1 0 0 1 0-.696 10.75 10.75 0 0 1 19.876 0 1 1 0 0 1 0 .696 10.75 10.75 0 0 1-19.876 0"/><circle cx="12" cy="12" r="3"/></svg>
                                    </button>
                                </div>
                                <p id="emp-password-hint" class="text-[11px] text-[#8690A0] mt-1">Minimum 8 characters.</p>
                                <p data-field-error="password" class="hidden text-[11px] text-[#EB949D] mt-1"></p>
                            </div>
                        </div>

                    </div>

                    <div class="px-6 py-3.5 border-t border-[#414955] bg-[#292F38] flex items-center justify-end gap-2">
                        <button type="button" data-close-form-modal
                                class="sd-btn-secondary h-9 px-3.5 rounded-lg text-xs font-medium">
                            Cancel
                        </button>
                        <button type="submit" id="emp-submit-btn"
                                class="sd-btn-primary h-9 px-4 rounded-lg text-xs font-semibold">
                            Create Employee
                        </button>
                    </div>
                </form>

            </div>
        </div>
    </div>

    <!-- SOFT DELETE CONFIRMATION MODAL -->
    <div id="softDeleteModal" role="dialog" aria-modal="true" aria-labelledby="delete-modal-title"
         class="hidden fixed inset-0 z-50 bg-[#14171D]/70 overflow-y-auto">
        <div class="min-h-full flex items-center justify-center p-4">
            <div class="emp-modal-card w-full max-w-md bg-[#303741] rounded-2xl border border-[#414955] overflow-hidden">

                <div class="px-5 py-4 border-b border-[#414955] bg-[#292F38] flex items-start justify-between gap-3">
                    <div>
                        <h2 id="delete-modal-title" class="text-[0.9375rem] font-semibold text-[#E6E9EF]">delete employee</h2>
                        <p class="text-xs text-[#A1AAB7] mt-0.5">Access will be revoked immediately.</p>
                    </div>
                    <button type="button" data-close-delete-modal aria-label="Close confirmation dialog"
                            class="sd-btn-secondary shrink-0 w-8 h-8 flex items-center justify-center rounded-lg">
                        <svg class="w-4 h-4 text-[#A1AAB7]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M18 6 6 18"/><path d="m6 6 12 12"/></svg>
                    </button>
                </div>

                <div class="px-5 py-4 space-y-3">
                    <div class="rounded-xl border border-[#414955] bg-[#292F38] px-3.5 py-2.5">
                        <p id="delete-emp-name" class="text-sm font-semibold text-[#E6E9EF]"></p>
                        <p id="delete-emp-email" class="font-code text-xs text-[#A1AAB7] mt-0.5"></p>
                    </div>
                    <p class="text-xs text-[#A1AAB7] leading-relaxed">
                        This marks the account as <strong class="font-semibold text-[#E6E9EF]">inactive</strong> so the user can no longer sign in, while preserving all past tickets, assignments, and audit logs. You can restore the account anytime from the Deleted tab.
                    </p>
                </div>

                <div class="px-5 py-3.5 border-t border-[#414955] bg-[#292F38] flex justify-end gap-2">
                    <button type="button" data-close-delete-modal
                            class="sd-btn-secondary h-9 px-3.5 rounded-lg text-xs font-medium">
                        Cancel
                    </button>
                    <button type="button" id="confirmSoftDeleteBtn"
                            class="h-9 px-4 rounded-lg bg-[#B84A57] hover:bg-[#C95865] border border-[#DF6B77]/40 text-xs font-semibold text-[#F0F3F8] transition-colors">
                        Delete
                    </button>
                </div>

            </div>
        </div>
    </div>

    <!-- TOAST -->
    <div id="emp-toast" role="status" aria-live="polite"
         class="hidden fixed bottom-5 right-5 z-50 flex items-center gap-2.5 rounded-xl bg-[#292F38] border border-[#414955] text-[#E6E9EF] px-4 py-3 text-xs font-medium shadow-[0_12px_28px_rgba(10,12,18,0.45)]">
        <span id="emp-toast-dot" class="w-2 h-2 rounded-full bg-[#4EBA8D] shrink-0"></span>
        <span id="emp-toast-text"></span>
    </div>

    <script id="employees-seed" type="application/json"><?= json_encode($accountsList, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?></script>
    <script src="<?= base_url('assets/JavaScript/employees.js') ?>"></script>
</body>
</html>
