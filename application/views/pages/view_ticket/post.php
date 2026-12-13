<?php
    $status = $ticket_data['status'];
    $statusKey = strtolower(str_replace(['-', ' '], '_', trim((string) $status)));
    $priorityKey = strtolower(trim((string) ($ticket_data['priority'] ?? '')));

    $statusPills = [
        'for_approval' => 'sd-pill--for_approval',
        'approved'     => 'sd-pill--approved',
        'assigned'     => 'sd-pill--assigned',
        'on_going'     => 'sd-pill--on_going',
        'for_testing'  => 'sd-pill--for_testing',
        'rejected'     => 'sd-pill--rejected',
        'closed'       => 'sd-pill--closed',
    ];
    $prioPills = [
        'high'   => 'sd-pill--rejected',
        'medium' => 'sd-pill--for_approval',
        'low'    => 'sd-pill--closed',
    ];
    $statusPillClass = $statusPills[$statusKey] ?? 'sd-pill--neutral';
    $prioPillClass   = $prioPills[$priorityKey] ?? 'sd-pill--neutral';

    // Shared button styles (Soft Dark Mode)
    $btn_outline = "sd-btn-secondary inline-flex items-center gap-2 text-xs font-medium px-3.5 h-9 rounded-[10px]";
    $btn_next    = "sd-btn-primary inline-flex items-center gap-2.5 h-9 px-5 rounded-[10px] text-xs font-semibold";
    $label       = "text-xs font-medium text-[#A1AAB7] mb-1";
?>

<main class="px-5 sm:px-6 lg:px-8 py-8 max-w-7xl mx-auto">

    <div class="mb-4">
        <a href="<?= base_url('all/tickets') ?>" class="inline-flex items-center gap-1.5 text-xs font-medium text-[#A1AAB7] hover:text-[#E6E9EF] transition-colors">
            <svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m12 19-7-7 7-7"/><path d="M19 12H5"/></svg>
            Back to Tickets
        </a>
    </div>

    <div id="tabledata"
        class="relative w-full bg-[#303741] rounded-[14px] border border-[#414955] shadow-[0_2px_6px_rgba(11,14,20,0.24),0_8px_20px_-8px_rgba(11,14,20,0.26)] overflow-hidden">

        <!-- HEADER -->
        <div class="px-6 lg:px-8 py-5 border-b border-[#414955] bg-[#292F38] flex flex-col lg:flex-row lg:items-start lg:justify-between gap-4">

            <div class="flex-1 min-w-0">
                <h1 class="font-semibold text-[#E6E9EF] text-xl tracking-[-0.02em] mb-3"><?= html_escape(ucfirst($ticket_data['title'])) ?></h1>
                <div class="flex flex-wrap items-center gap-2">

                    <!-- Ticket code -->
                    <span class="font-code inline-flex items-center gap-1.5 bg-[#5B8DEF]/15 text-[#93B7F6] border border-[#5B8DEF]/30 text-xs font-medium px-2.5 py-0.5 rounded-full">
                        <?= html_escape(ucfirst($ticket_data['ticket_code'])) ?>
                    </span>

                    <!-- Status badge -->
                    <span class="sd-pill <?= $statusPillClass ?>">
                        <span class="sd-pill-dot" aria-hidden="true"></span>
                        <?= html_escape(ucfirst($status)) ?>
                    </span>

                    <!-- Priority badge -->
                    <span class="sd-pill <?= $prioPillClass ?>">
                        <span class="sd-pill-dot" aria-hidden="true"></span>
                        <?= html_escape($priorityKey !== '' ? ucfirst($priorityKey) : 'Unset') ?>
                    </span>

                </div>
            </div>

            <div class="flex flex-wrap items-center gap-2 shrink-0">

                <!-- Timeline Button -->
                <button id="tckt_hstry" class="<?= $btn_outline ?>">
                    <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none"
                        stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <circle cx="12" cy="18" r="3" />
                        <circle cx="6" cy="6" r="3" />
                        <circle cx="18" cy="6" r="3" />
                        <path d="M18 9v2c0 .6-.4 1-1 1H7c-.6 0-1-.4-1-1V9" />
                        <path d="M12 12v3" />
                    </svg>
                    <span>Ticket Timeline</span>
                </button>

                <!-- Re-Assign Department -->
                <?php if(!empty($status) && $status == 'Assigned' && (!function_exists('rbac_can') || rbac_can('tickets.reassign_department'))): ?>
                    <button id="ReassignEmpBtn" class="<?= $btn_outline ?>">
                        <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none"
                            stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="M10 12h4" />
                            <path d="M10 8h4" />
                            <path d="M14 21v-3a2 2 0 0 0-4 0v3" />
                            <path d="M6 10H4a2 2 0 0 0-2 2v7a2 2 0 0 0 2 2h16a2 2 0 0 0 2-2V9a2 2 0 0 0-2-2h-2" />
                            <path d="M6 21V5a2 2 0 0 1 2-2h8a2 2 0 0 1 2 2v16" />
                        </svg>
                        <span>Re-Assign Department</span>
                    </button>
                <?php endif; ?>

                <!-- Assign Employee (only when Approved) -->
                <?php if(!empty($status) && $status == 'Approved' && (!function_exists('rbac_can') || rbac_can('tickets.assign'))): ?>
                    <button id="AssignEmployeeBtn"
                        class="<?= $btn_outline ?>"
                        data-department_id="<?= $ticket_data['department_id'] ?>"
                        data-ticket_id="<?= $ticket_data['id'] ?>">
                        <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none"
                            stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2" />
                            <circle cx="9" cy="7" r="4" />
                            <line x1="19" x2="19" y1="8" y2="14" />
                            <line x1="22" x2="16" y1="11" y2="11" />
                        </svg>
                        <span>Assign Employee</span>
                    </button>
                <?php endif; ?>

                <!-- Re-Assign Employee -->
                <?php if(!empty($status) && $status == 'Assigned' && (!function_exists('rbac_can') || rbac_can('tickets.reassign_employee'))): ?>
                    <button id="re_assignEmployeeBtn" class="<?= $btn_outline ?>">
                        <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none"
                            stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2" />
                            <circle cx="9" cy="7" r="4" />
                            <line x1="19" x2="19" y1="8" y2="14" />
                            <line x1="22" x2="16" y1="11" y2="11" />
                        </svg>
                        <span>Re-Assign Employee</span>
                    </button>
                <?php endif; ?>

            </div>
        </div>

        <!-- BODY: 3/5 details + 2/5 comments -->
        <div class="grid grid-cols-1 lg:grid-cols-5 divide-y lg:divide-y-0 lg:divide-x divide-[#414955]">

            <!-- LEFT: Ticket details -->
            <div class="lg:col-span-3 p-6 lg:p-8 space-y-7">

                <h2 class="text-sm font-semibold text-[#E6E9EF]">Ticket details</h2>

                <?php
                    $date_created = new DateTimeImmutable($ticket_data['created_at']);
                    $date_updated = new DateTimeImmutable($ticket_data['updated_at']);
                    $assigned_date = $ticket_data['date_assigned'];
                ?>

                <!-- Details grid -->
                <div class="grid grid-cols-2 xl:grid-cols-3 gap-px bg-[#414955] border border-[#414955] rounded-xl overflow-hidden">

                    <div class="bg-[#292F38] p-4">
                        <p class="<?= $label ?>">Department</p>
                        <p title="Department" class="text-sm font-medium text-[#E6E9EF]"><?= html_escape($ticket_data['department_name']) ?></p>
                    </div>

                    <div class="bg-[#292F38] p-4">
                        <p class="<?= $label ?>">Requested by</p>
                        <p title="Author" class="text-sm font-medium text-[#E6E9EF]"><?= html_escape($ticket_data['author_fullname']) ?></p>
                    </div>

                    <div class="bg-[#292F38] p-4">
                        <p class="<?= $label ?>">Assigned to</p>
                        <p id="assigned_employees" title="PIC's" class="text-sm font-medium text-[#E6E9EF]">
                            <?= (!empty($ticket_data['assigned_employees']) ? html_escape($ticket_data['assigned_employees']) : '<span class="text-[#EB949D] font-normal">Unassigned</span>') ?>
                        </p>
                    </div>

                    <div class="bg-[#292F38] p-4">
                        <p class="<?= $label ?>">Date created</p>
                        <p class="text-sm font-medium text-[#E6E9EF] tabular-nums"><?= $date_created->format('F j, Y') ?></p>
                    </div>

                    <div class="bg-[#292F38] p-4">
                        <p class="<?= $label ?>">Time created</p>
                        <p class="text-sm font-medium text-[#E6E9EF] tabular-nums"><?= $date_created->format('h:i A') ?></p>
                    </div>

                    <div class="bg-[#292F38] p-4">
                        <p class="<?= $label ?>">Last updated</p>
                        <p class="text-sm font-medium text-[#E6E9EF] tabular-nums"><?= $date_updated->format('F j, Y') ?></p>
                    </div>

                    <div class="bg-[#292F38] p-4">
                        <p class="<?= $label ?>">Assigned date</p>
                        <p class="text-sm font-medium text-[#E6E9EF] tabular-nums">
                            <?= (isset($assigned_date)) ? html_escape($assigned_date) : 'Unassigned' ?>
                        </p>
                    </div>

                    <div class="bg-[#292F38] p-4">
                        <p class="<?= $label ?>">Ticket age</p>
                        <p class="text-sm font-medium text-[#E6E9EF] tabular-nums"><?= isset($ticket_data['Ticket_Age']) ? (int) $ticket_data['Ticket_Age'] . ' days' : '—' ?></p>
                    </div>

                </div>

                <!-- Issue -->
                <div>
                    <p class="text-sm font-semibold text-[#E6E9EF] mb-2">Issue</p>
                    <div class="bg-[#292F38] border border-[#414955] rounded-xl p-4 text-sm text-[#E6E9EF] leading-relaxed">
                        <?= nl2br(html_escape(ucfirst($ticket_data['body']))) ?>
                    </div>
                </div>

                <!-- Attachments -->
                <?php
                    $attachmentsList = isset($attachments) && is_array($attachments) ? $attachments : [];
                    $imageExts       = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
                ?>
                <div>
                    <div class="flex items-center justify-between gap-3 mb-3">
                        <p class="text-sm font-semibold text-[#E6E9EF]">
                            Attachments (<span><?= count($attachmentsList) ?></span>)
                        </p>
                    </div>

                    <div id="ticket-attachments-grid" class="grid grid-cols-1 xl:grid-cols-2 gap-3">
                        <?php if (!empty($attachmentsList)): ?>
                            <?php foreach ($attachmentsList as $att): ?>
                                <?php
                                    $ext = strtolower((string) ($att['file_type'] ?: pathinfo($att['file_name'], PATHINFO_EXTENSION)));
                                    $isImg = in_array($ext, $imageExts, true);
                                    $isPdf = $ext === 'pdf';
                                    $fileUrl = base_url($att['file_path']);
                                ?>
                                <a href="<?= html_escape($fileUrl) ?>" target="_blank" rel="noopener noreferrer"
                                   class="flex items-center gap-3 p-3 bg-[#292F38] border border-[#414955] rounded-xl hover:bg-[#373F4B] group">
                                    <?php if ($isImg): ?>
                                        <div class="w-9 h-9 rounded-lg border flex items-center justify-center shrink-0 text-[#93B7F6] bg-[#5B8DEF]/15 border-[#5B8DEF]/30">
                                            <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect width="18" height="18" x="3" y="3" rx="2" ry="2"/><circle cx="9" cy="9" r="2"/><path d="m21 15-3.086-3.086a2 2 0 0 0-2.828 0L6 21"/></svg>
                                        </div>
                                    <?php elseif ($isPdf): ?>
                                        <div class="w-9 h-9 rounded-lg border flex items-center justify-center shrink-0 text-[#EB949D] bg-[#DF6B77]/15 border-[#DF6B77]/30">
                                            <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M15 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V7Z"/><path d="M14 2v4a2 2 0 0 0 2 2h4"/></svg>
                                        </div>
                                    <?php else: ?>
                                        <div class="w-9 h-9 rounded-lg border flex items-center justify-center shrink-0 text-[#A1AAB7] bg-[#303741] border-[#414955]">
                                            <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m21.44 11.05-9.19 9.19a6 6 0 0 1-8.49-8.49l8.57-8.57A4 4 0 1 1 18 8.84l-8.59 8.57a2 2 0 0 1-2.83-2.83l8.49-8.48"/></svg>
                                        </div>
                                    <?php endif; ?>
                                    <div class="flex-1 min-w-0">
                                        <p class="text-sm font-medium text-[#E6E9EF] truncate"><?= html_escape($att['file_name']) ?></p>
                                        <p class="text-xs text-[#A1AAB7] tabular-nums">
                                            <?= !empty($att['uploaded_at']) ? date('M j, Y g:i A', strtotime($att['uploaded_at'])) : strtoupper($ext) ?>
                                        </p>
                                    </div>
                                    <svg class="w-4 h-4 text-[#A1AAB7] group-hover:text-[#E6E9EF] shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="7 10 12 15 17 10"/><line x1="12" x2="12" y1="15" y2="3"/></svg>
                                </a>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <div class="xl:col-span-2 rounded-xl border border-dashed border-[#414955] bg-[#292F38]/60 px-4 py-6 text-center text-xs text-[#A1AAB7]">
                                No attachments uploaded yet.
                            </div>
                        <?php endif; ?>
                    </div>
                </div>

            </div>

            <!-- RIGHT: Comments -->
            <div class="lg:col-span-2 p-6 lg:p-8 flex flex-col gap-4 bg-[#292F38]/55">

                <div class="flex items-center justify-between">
                    <h2 class="text-sm font-semibold text-[#E6E9EF]">Comments (2)</h2>
                </div>

                <form action="#" method="POST">
                    <div class="flex flex-col gap-2.5">
                        <textarea name="comment_body" rows="3" placeholder="Write a comment..."
                            class="w-full text-sm text-[#E6E9EF] placeholder:text-[#8690A0] bg-[#292F38] border border-[#414955] rounded-xl p-3 resize-none focus:outline-none focus:border-[#5B8DEF] focus:ring-2 focus:ring-[#5B8DEF]/25 transition"></textarea>
                        <button type="submit"
                            class="self-end inline-flex items-center gap-1.5 text-xs font-semibold text-[#F0F3F8] bg-[#2F8F6B] hover:bg-[#37A27A] border border-[#4EBA8D]/35 h-9 px-4 rounded-lg transition">
                            Post comment
                        </button>
                    </div>
                </form>

                <hr class="border-[#414955]" />

                <div class="flex flex-col gap-3 overflow-y-auto max-h-[560px] pr-1">

                    <div class="flex gap-3 p-4 bg-[#292F38] border border-[#414955] rounded-xl">
                        <div class="w-8 h-8 rounded-full bg-[#5B8DEF]/15 text-[#93B7F6] border border-[#5B8DEF]/30 text-xs font-semibold flex items-center justify-center shrink-0 uppercase">M</div>
                        <div class="flex-1 min-w-0">
                            <div class="flex items-center justify-between gap-2 mb-1">
                                <span class="text-xs font-semibold text-[#E6E9EF]">Maria Santos</span>
                                <span class="text-xs text-[#A1AAB7]">Oct 11, 2026 1:00 PM</span>
                            </div>
                            <p class="text-sm text-[#A1AAB7] leading-relaxed">I'll check the unit this afternoon.</p>
                        </div>
                    </div>

                    <div class="flex gap-3 p-4 bg-[#292F38] border border-[#414955] rounded-xl">
                        <div class="w-8 h-8 rounded-full bg-[#5B8DEF]/15 text-[#93B7F6] border border-[#5B8DEF]/30 text-xs font-semibold flex items-center justify-center shrink-0 uppercase">J</div>
                        <div class="flex-1 min-w-0">
                            <div class="flex items-center justify-between gap-2 mb-1">
                                <span class="text-xs font-semibold text-[#E6E9EF]">Juan Dela Cruz</span>
                                <span class="text-xs text-[#A1AAB7]">Oct 11, 2026 1:30 PM</span>
                            </div>
                            <p class="text-sm text-[#A1AAB7] leading-relaxed">Thanks, please let me know once it's fixed.</p>
                        </div>
                    </div>

                </div>
            </div>
        </div>

        <!-- ACTION BUTTON PANEL -->
        <div class="startworkingbtn border-t border-[#414955] bg-[#292F38] px-6 lg:px-8 py-4 flex flex-row-reverse items-center justify-between gap-3">

            <div class="flex flex-row-reverse gap-3 items-center">

                <?php if($ticket_data['status'] === "For Testing"): ?>
                    <button class="<?= $btn_next ?> mv_btn" data-tckt_stage="closed" data-ticket_id="<?= $ticket_data['id'] ?>">
                        Move to Closed
                        <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M18 8L22 12L18 16" /><path d="M2 12H22" /></svg>
                    </button>
                <?php endif; ?>

                <?php if($ticket_data['status'] === "On-Going"): ?>
                    <button class="<?= $btn_next ?> mv_btn" data-tckt_stage="for_testing" data-ticket_id="<?= $ticket_data['id'] ?>">
                        Move to Testing
                        <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M18 8L22 12L18 16" /><path d="M2 12H22" /></svg>
                    </button>
                <?php endif; ?>

                <?php if($ticket_data['status'] === "Assigned"): ?>
                    <button class="<?= $btn_next ?> mv_btn" data-tckt_stage="on_going" data-ticket_id="<?= $ticket_data['id'] ?>">
                        Move to On-going
                        <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M18 8L22 12L18 16" /><path d="M2 12H22" /></svg>
                    </button>
                <?php endif; ?>

                <?php if($ticket_data['status'] === "Approved"): ?>
                    <div class="flex items-center gap-2 py-2 px-4 rounded-lg border border-[#DDA359]/35 bg-[#DDA359]/12 text-[#E8BC80] text-xs font-medium">
                        Please assign an Employee
                    </div>
                <?php endif; ?>

                <?php if($ticket_data['status'] === "Closed" || $ticket_data['status'] === "Rejected"): ?>
                    <span class="text-xs font-medium text-[#A1AAB7] bg-[#303741] border border-[#414955] px-3.5 py-2 rounded-lg flex items-center gap-1.5">
                        This ticket is closed
                    </span>
                <?php endif; ?>

            </div>

            <div class="hidden sm:block">
                <span class="text-xs text-[#A1AAB7] font-medium block">Current workflow stage</span>
                <span class="text-sm font-semibold text-[#E6E9EF] capitalize">
                    <?= html_escape($ticket_data['status']) ?>
                </span>
            </div>
        </div>
    </div>
</main>


<!-- DEPARTMENT REASSIGN MODAL -->
<div id="ReassignModal" style="display:none;"
    class="fixed inset-0 z-50 flex items-center justify-center bg-[#14171D]/70 px-4">
    <div class="w-full max-w-md bg-[#303741] rounded-2xl border border-[#414955] shadow-[0_24px_48px_-12px_rgba(10,12,18,0.58)] overflow-hidden">
        <div class="px-5 py-4 border-b border-[#414955] bg-[#292F38] flex items-start justify-between gap-3">
            <div>
                <p class="text-sm font-semibold text-[#E6E9EF]">Re-Assign department</p>
                <div class="flex items-center gap-2 mt-1.5">
                    <span id="reassign-modal-code" class="font-code inline-flex items-center bg-[#5B8DEF]/15 text-[#93B7F6] border border-[#5B8DEF]/30 text-xs font-medium px-2 py-0.5 rounded-md"><?= html_escape($ticket_data['ticket_code']) ?></span>
                    <span id="reassign-modal-priority" class="text-xs text-[#A1AAB7]"><?= html_escape(ucfirst((string)$ticket_data['priority'])) ?></span>
                    <span id="reassign-modal-status" class="text-xs text-[#A1AAB7]"><?= html_escape(ucfirst($status)) ?></span>
                </div>
            </div>
            <button id="re_assign_backbutton" class="sd-btn-secondary shrink-0 w-8 h-8 flex items-center justify-center rounded-lg">
                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M18 6 6 18" /><path d="m6 6 12 12" /></svg>
            </button>
        </div>
        <form id="reassignForm" method="POST">
            <div class="px-5 py-4">
                <p class="text-xs font-medium text-[#A1AAB7] mb-2">Select department</p>
                <div class="relative">
                    <select name="department" id="department" style="background-image:none !important;"
                        class="w-full h-10 pl-3.5 pr-9 text-sm text-[#E6E9EF] bg-[#292F38] border border-[#414955] rounded-[10px] appearance-none cursor-pointer focus:outline-none focus:border-[#5B8DEF]">
                        <option value="" disabled>Select department</option>
                        <option value="1" selected>Facilities</option>
                        <option value="2">IT</option>
                        <option value="3">HR</option>
                    </select>
                    <svg class="pointer-events-none absolute right-3 top-1/2 -translate-y-1/2 w-4 h-4 text-[#A1AAB7]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="m6 9 6 6 6-6"/></svg>
                </div>
            </div>
            <div class="px-5 py-3.5 border-t border-[#414955] bg-[#292F38] flex justify-end gap-2">
                <button type="button" id="re_assign_cancel" class="sd-btn-secondary h-9 px-3.5 text-xs font-medium rounded-lg">Cancel</button>
                <button type="submit" class="sd-btn-primary h-9 px-4 text-xs font-semibold rounded-lg">Re-Assign Department</button>
            </div>
        </form>
    </div>
</div>


<!-- EMPLOYEE ASSIGN MODAL -->
<div id="assignModal" style="display:none;"
    class="fixed inset-0 z-50 flex items-center justify-center bg-[#14171D]/70 px-4">
    <div class="w-full max-w-md bg-[#303741] rounded-2xl border border-[#414955] shadow-[0_24px_48px_-12px_rgba(10,12,18,0.58)] overflow-hidden">
        <div class="px-5 py-4 border-b border-[#414955] bg-[#292F38] flex items-start justify-between gap-3">
            <div>
                <p class="text-sm font-semibold text-[#E6E9EF]">Assign employee</p>
                <div class="flex items-center gap-2 mt-1.5">
                    <span id="assign-modal-code" class="font-code inline-flex items-center bg-[#5B8DEF]/15 text-[#93B7F6] border border-[#5B8DEF]/30 text-xs font-medium px-2 py-0.5 rounded-md"><?= html_escape(ucfirst($ticket_data['ticket_code'])) ?></span>
                    <span id="assign-modal-priority" class="text-xs text-[#A1AAB7]"><?= html_escape(ucfirst((string)$ticket_data['priority'])) ?></span>
                    <span id="assign-modal-status" class="text-xs text-[#A1AAB7]"><?= html_escape(ucfirst($ticket_data['status'])) ?></span>
                </div>
            </div>
            <button id="assignback_button" class="sd-btn-secondary shrink-0 w-8 h-8 flex items-center justify-center rounded-lg">
                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M18 6 6 18" /><path d="m6 6 12 12" /></svg>
            </button>
        </div>
        <form id="assignForm" method="POST">
            <div class="px-5 pt-4 pb-2">
                <p class="text-xs font-medium text-[#A1AAB7] mb-1">Department assigned</p>
                <p id="employeeModalDisplay" class="text-sm font-semibold text-[#E6E9EF] uppercase"><?= html_escape(ucfirst($ticket_data['department_name'])) ?></p>
                <input type="hidden" id="assign-department-id" name="department_id" value="">
            </div>
            <div class="px-5 py-3">
                <p class="text-xs font-medium text-[#A1AAB7] mb-2">Select employee</p>
                <div class="border border-[#414955] bg-[#292F38] rounded-xl text-sm text-[#E6E9EF] max-h-56 overflow-y-auto">
                    <div id="assign-employee-dropdown" class="p-2.5 space-y-1">
                        <!-- checkboxes injected here -->
                    </div>
                </div>
            </div>
            <div class="px-5 py-3.5 border-t border-[#414955] bg-[#292F38] flex justify-end gap-2">
                <button type="button" id="assign_cancel" class="sd-btn-secondary h-9 px-3.5 text-xs font-medium rounded-lg">Cancel</button>
                <button type="submit" class="sd-btn-primary h-9 px-4 text-xs font-semibold rounded-lg">Assign Employee</button>
            </div>
        </form>
    </div>
</div>


<!-- EMPLOYEE REASSIGN MODAL -->
<div id="reassignEmpModal" style="display:none;"
    class="fixed inset-0 z-50 flex items-center justify-center bg-[#14171D]/70 px-4">
    <div class="w-full max-w-md bg-[#303741] rounded-2xl border border-[#414955] shadow-[0_24px_48px_-12px_rgba(10,12,18,0.58)] overflow-hidden">
        <div class="px-5 py-4 border-b border-[#414955] bg-[#292F38] flex items-start justify-between gap-3">
            <div>
                <p class="text-sm font-semibold text-[#E6E9EF]">Re-Assign employee</p>
                <div class="flex items-center gap-2 mt-1.5">
                    <span id="re_assign-modal-code" class="font-code inline-flex items-center bg-[#5B8DEF]/15 text-[#93B7F6] border border-[#5B8DEF]/30 text-xs font-medium px-2 py-0.5 rounded-md"><?= html_escape($ticket_data['ticket_code']) ?></span>
                    <span id="re_assign-modal-priority" class="text-xs text-[#A1AAB7]"><?= html_escape(ucfirst((string)$ticket_data['priority'])) ?></span>
                    <span id="re_assign-modal-status" class="text-xs text-[#A1AAB7]"><?= html_escape(ucfirst($status)) ?></span>
                </div>
            </div>
            <button id="re_assignEmp_backbutton" class="sd-btn-secondary shrink-0 w-8 h-8 flex items-center justify-center rounded-lg">
                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M18 6 6 18" /><path d="m6 6 12 12" /></svg>
            </button>
        </div>
        <form id="re_assignEmpForm" method="POST">
            <div class="px-5 pt-4 pb-2">
                <p class="text-xs font-medium text-[#A1AAB7] mb-1">Department assigned</p>
                <p id="re_employeeModalDisplay" class="text-sm font-semibold text-[#E6E9EF] uppercase"><?= html_escape($ticket_data['department_name']) ?></p>
                <input type="hidden" id="re_assign-department-id" name="department_id" value="">
            </div>
            <div class="px-5 py-3">
                <p class="text-xs font-medium text-[#A1AAB7] mb-2">Select employee</p>
                <div class="border border-[#414955] bg-[#292F38] rounded-xl text-sm text-[#E6E9EF]">
                    <div id="re_assign-employee-dropdown" class="p-2.5 space-y-1">
                        <label class="flex items-center gap-2 p-1"><input type="checkbox" checked class="accent-[#5B8DEF]"> Maria Santos</label>
                        <label class="flex items-center gap-2 p-1"><input type="checkbox" class="accent-[#5B8DEF]"> Pedro Reyes</label>
                    </div>
                </div>
            </div>
            <div class="px-5 py-3.5 border-t border-[#414955] bg-[#292F38] flex justify-end gap-2">
                <button type="button" id="re_assignEmp_cancel" class="sd-btn-secondary h-9 px-3.5 text-xs font-medium rounded-lg">Cancel</button>
                <button type="submit" class="sd-btn-primary h-9 px-4 text-xs font-semibold rounded-lg">Re-Assign Employee</button>
            </div>
        </form>
    </div>
</div>


<!-- TICKET HISTORY TIMELINE MODAL -->
<div id="timelineModal" class="fixed inset-0 z-50 flex items-center justify-center bg-[#14171D]/70 px-4" style="display:none;">
    <div class="bg-[#303741] rounded-2xl border border-[#414955] w-full max-w-lg overflow-hidden shadow-[0_24px_48px_-12px_rgba(10,12,18,0.58)]">
        <div class="px-5 py-4 border-b border-[#414955] bg-[#292F38] flex items-start justify-between gap-3">
            <div>
                <p class="text-sm font-semibold text-[#E6E9EF] mb-1">Ticket History Logs</p>
                <div class="flex items-center gap-2 flex-wrap">
                    <span id="modal-ticket-code" class="font-code inline-flex items-center px-2 py-0.5 rounded-md text-xs font-medium bg-[#5B8DEF]/15 text-[#93B7F6] border border-[#5B8DEF]/30"><?= html_escape($ticket_data['ticket_code']) ?></span>
                    <span id="modal-ticket-title" class="text-xs text-[#A1AAB7] truncate max-w-[250px]"><?= html_escape($ticket_data['title']) ?></span>
                </div>
            </div>
            <button id="close-timeline-btn" class="sd-btn-secondary shrink-0 w-8 h-8 flex items-center justify-center rounded-lg">
                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M18 6 6 18" /><path d="m6 6 12 12" /></svg>
            </button>
        </div>
        <div class="px-5 py-5 max-h-[420px] overflow-y-auto">
            <ol id="timeline-list" class="relative border-l border-[#414955] ml-3 space-y-5">
                <li class="ml-4 text-sm text-[#A1AAB7]">Ticket created — Oct 11, 2026 9:30 AM</li>
                <li class="ml-4 text-sm text-[#A1AAB7]">Approved by Admin — Oct 11, 2026 11:00 AM</li>
            </ol>
        </div>
    </div>
</div>

<script>
    const pairs = {
        tckt_hstry: 'timelineModal',
        ReassignEmpBtn: 'ReassignModal',
        AssignEmployeeBtn: 'assignModal',
        re_assignEmployeeBtn: 'reassignEmpModal'
    };
    Object.entries(pairs).forEach(([btn, modal]) => {
        const el = document.getElementById(btn);
        if (!el) return;
        el.addEventListener('click', () => {
            document.getElementById(modal).style.display = 'flex';
        });
    });
    [
        ['close-timeline-btn', 'timelineModal'],
        ['re_assign_backbutton', 'ReassignModal'], ['re_assign_cancel', 'ReassignModal'],
        ['assignback_button', 'assignModal'], ['assign_cancel', 'assignModal'],
        ['re_assignEmp_backbutton', 'reassignEmpModal'], ['re_assignEmp_cancel', 'reassignEmpModal']
    ].forEach(([btn, modal]) => {
        const el = document.getElementById(btn);
        if (!el) return;
        el.addEventListener('click', e => {
            e.preventDefault();
            document.getElementById(modal).style.display = 'none';
        });
    });
</script>
<script src="<?= base_url('/assets/JavaScript/compiled/view_tickets.js') ?>"></script>
