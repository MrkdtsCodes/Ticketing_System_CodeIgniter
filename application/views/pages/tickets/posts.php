<?php
// Color maps: change the keys to match the exact values stored in your DB
$statusPills = [
    'for_approval' => 'sd-pill--for_approval',
    'approved'     => 'sd-pill--approved',
    'assigned'     => 'sd-pill--assigned',
    'on_going'     => 'sd-pill--on_going',
    'for_testing'  => 'sd-pill--for_testing',
    'rejected'     => 'sd-pill--rejected',
    'closed'       => 'sd-pill--closed',
];
$priorityDots = [
    'low'    => 'sd-prio-low',
    'medium' => 'sd-prio-medium',
    'high'   => 'sd-prio-high',
];
?>


<div class="tickets_table_list tkt-panel w-full overflow-hidden">

    <div class="w-full overflow-x-auto">
        <table class="w-full text-sm text-left text-[#E6E9EF] border-collapse">

            <!-- Table Header -->
            <thead class="sticky top-0 z-10 bg-[#292F38] border-b border-[#414955] text-[11px] font-semibold uppercase tracking-wider text-[#A1AAB7]">
                <tr>
                    <th scope="col" class="pl-5 pr-4 py-3.5 whitespace-nowrap">Ticket Code</th>
                    <th scope="col" class="px-4 py-3.5 whitespace-nowrap">Title</th>
                    <th scope="col" class="px-4 py-3.5 whitespace-nowrap">Author</th>
                    <th scope="col" class="px-4 py-3.5 whitespace-nowrap">PIC(s)</th>
                    <th scope="col" class="px-4 py-3.5 whitespace-nowrap">Department</th>
                    <th scope="col" class="px-4 py-3.5 whitespace-nowrap">Status</th>
                    <th scope="col" class="px-4 py-3.5 whitespace-nowrap">Priority</th>
                    <th scope="col" class="px-4 py-3.5 whitespace-nowrap">Created</th>
                    <th scope="col" class="px-4 py-3.5 whitespace-nowrap">Updated</th>
                    <th scope="col" class="pl-4 pr-5 py-3.5 text-right whitespace-nowrap">Actions</th>
                </tr>
            </thead>

            <!-- Table Body -->
            <tbody class="divide-y divide-[#414955]/70 bg-[#303741]">
                <?php if (!empty($crtdTickets)): ?>
                    <?php foreach ($crtdTickets as $tickets): ?>
                        <?php
                            $statusRaw   = trim((string) ($tickets['status'] ?? ''));
                            $statusKey   = strtolower(str_replace(['-', ' '], '_', $statusRaw));
                            $priorityRaw = trim((string) ($tickets['priority'] ?? ''));
                            $priorityKey = strtolower($priorityRaw);
                            $pillClass   = $statusPills[$statusKey] ?? 'sd-pill--neutral';
                            $dotClass    = $priorityDots[$priorityKey] ?? 'sd-prio-unset';
                            $viewUrl     = base_url('ticket/view/' . $tickets['id']);
                            $checker     = ["For Approval", "On-Going"];
                            $canReview   = in_array($tickets['status'], $checker) && (!function_exists('rbac_can') || rbac_can('tickets.approve'));
                        ?>
                        <tr class="tkt-row">

                            <!-- Ticket code -->
                            <td class="pl-5 pr-4 py-3.5 whitespace-nowrap align-middle">
                                <a href="<?= html_escape($viewUrl) ?>" class="tkt-link font-code text-xs font-medium text-[#93B7F6]">
                                    <?= html_escape($tickets['ticket_code']) ?>
                                </a>
                            </td>

                            <!-- Title -->
                            <td class="px-4 py-3.5 max-w-md align-middle">
                                <a href="<?= html_escape($viewUrl) ?>"
                                   title="<?= html_escape($tickets['title']) ?>"
                                   class="tkt-link block font-medium text-[#E6E9EF] truncate">
                                    <?= html_escape($tickets['title']) ?>
                                </a>
                            </td>

                            <!-- Author -->
                            <td class="px-4 py-3.5 whitespace-nowrap text-[#A1AAB7] align-middle">
                                <?= html_escape($tickets['author_fullname']) ?>
                            </td>

                            <!-- Assigned employee -->
                            <td class="px-4 py-3.5 whitespace-nowrap align-middle">
                                <?php if (!empty($tickets['count_author_id'])): ?>
                                    <span title="<?= $tickets['assigned_employees']?>" class="inline-flex items-center gap-1.5 rounded-full bg-[#292F38] border border-[#414955] px-2.5 py-0.5 text-xs font-medium text-[#E6E9EF] tabular-nums">
                                        <svg class="w-3.5 h-3.5 text-[#A1AAB7]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M22 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75" /></svg>
                                        <?= html_escape($tickets['count_author_id']) ?>
                                    </span>
                                <?php else: ?>
                                    <span class="text-xs text-[#8690A0]">Unassigned</span>
                                <?php endif; ?>
                            </td>

                            <!-- Department -->
                            <td class="px-4 py-3.5 whitespace-nowrap text-[#A1AAB7] align-middle">
                                <?= html_escape($tickets['dept_name']) ?>
                            </td>

                            <!-- Status badge -->
                            <td class="px-4 py-3.5 whitespace-nowrap align-middle">
                                <span class="sd-pill <?= $pillClass ?>">
                                    <span class="sd-pill-dot" aria-hidden="true"></span>
                                    <?= html_escape($tickets['status']) ?>
                                </span>
                            </td>

                            <!-- Priority with colored dot -->
                            <td class="px-4 py-3.5 whitespace-nowrap align-middle">
                                <?php if ($priorityRaw !== ''): ?>
                                    <span class="inline-flex items-center gap-1.5 text-xs font-medium text-[#E6E9EF] capitalize">
                                        <span class="h-2 w-2 rounded-full <?= $dotClass ?>" aria-hidden="true"></span>
                                        <?= html_escape($priorityRaw) ?>
                                    </span>
                                <?php else: ?>
                                    <span class="inline-flex items-center gap-1.5 text-xs text-[#8690A0]">
                                        <span class="h-2 w-2 rounded-full sd-prio-unset" aria-hidden="true"></span>
                                        Unset
                                    </span>
                                <?php endif; ?>
                            </td>

                            <!-- Dates -->
                            <td class="px-4 py-3.5 whitespace-nowrap text-xs text-[#A1AAB7] tabular-nums align-middle"
                                title="<?= html_escape($tickets['created_at']) ?>">
                                <?= !empty($tickets['created_at']) ? date('M j, Y', strtotime($tickets['created_at'])) : '—' ?>
                            </td>

                            <td class="px-4 py-3.5 whitespace-nowrap text-xs text-[#8690A0] tabular-nums align-middle"
                                title="<?= html_escape($tickets['updated_at']) ?>">
                                <?= !empty($tickets['updated_at']) ? date('M j, Y', strtotime($tickets['updated_at'])) : '—' ?>
                            </td>

                            <!-- Actions -->
                            <td class="pl-4 pr-5 py-3.5 text-right whitespace-nowrap align-middle">
                                <div class="tkt-action-wrap">
                                    <select name="ticket_list"
                                            id="ticket_list_<?= (int) $tickets['id'] ?>"
                                            aria-label="Actions for <?= html_escape($tickets['ticket_code']) ?>"
                                            class="tkt-action-select"
                                            data-tckt_id="<?= $tickets['id'] ?>"
                                            data-tckt_code="<?= html_escape($tickets['ticket_code']) ?>"
                                            data-author_name="<?= html_escape($tickets['author_fullname']) ?>"
                                            data-status="<?= html_escape($tickets['status']) ?>">
                                        <option value="" selected disabled>Actions</option>
                                        <option value="view">View</option>
                                        <?php if ($canReview): ?>
                                            <option value="approved">Approved</option>
                                            <option value="reject">Reject</option>
                                        <?php endif; ?>
                                    </select>
                                    <svg class="pointer-events-none absolute right-2.5 top-1/2 -translate-y-1/2 w-3.5 h-3.5 text-[#A1AAB7]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m6 9 6 6 6-6"/></svg>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="10" class="px-5 py-16 text-center">
                            <div class="inline-flex items-center justify-center w-11 h-11 rounded-full bg-[#292F38] border border-[#414955] text-[#A1AAB7] mb-3">
                                <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M2 9a3 3 0 0 1 0 6v2a2 2 0 0 0 2 2h16a2 2 0 0 0 2-2v-2a3 3 0 0 1 0-6V7a2 2 0 0 0-2-2H4a2 2 0 0 0-2 2Z"/><path d="m9.5 14.5 5-5"/><path d="m9.5 9.5 5 5"/></svg>
                            </div>
                            <p class="text-sm font-medium text-[#E6E9EF]">No tickets match these filters</p>
                            <p class="text-xs text-[#A1AAB7] mt-1">Adjust or reset your filters to see all available tickets.</p>
                        </td>
                    </tr>
                <?php endif; ?>
            </tbody>

            <!-- Footer / Pagination -->
            <tfoot class="border-t border-[#414955] bg-[#292F38]">
                <tr>
                    <td colspan="10" class="px-5 py-3.5">
                        <?php if (!empty($links)): ?>
                            <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                                <div class="text-xs text-[#A1AAB7] tabular-nums">
                                    Showing <span class="font-semibold text-[#E6E9EF]"><?= number_format((int) ($total_rows ?? 0)); ?></span> tickets
                                </div>
                                <div class="pagination" aria-label="Pagination">
                                    <?= $links; ?>
                                </div>
                            </div>
                        <?php else: ?>
                            <div class="flex items-center justify-between text-xs text-[#A1AAB7] tabular-nums">
                                <span><?= isset($total_rows) ? number_format((int) $total_rows) . ' total tickets' : 'End of list' ?></span>
                                <span>No additional pages</span>
                            </div>
                        <?php endif; ?>
                    </td>
                </tr>
            </tfoot>

        </table>
    </div>
</div>


<!-- APPROVE & SET PRIORITY MODAL -->
<div id="approveModal" style="display:none;" role="dialog" aria-modal="true" aria-labelledby="approve-modal-title"
     class="fixed inset-0 z-50 bg-[#14171D]/70 overflow-y-auto">
    <div class="min-h-full flex items-center justify-center p-4">
        <div class="tkt-modal-card w-full max-w-md bg-[#303741] rounded-2xl border border-[#414955] overflow-hidden">

            <div class="px-5 py-4 border-b border-[#414955] bg-[#292F38] flex items-start justify-between gap-3">
                <div class="min-w-0">
                    <h2 id="approve-modal-title" class="text-[0.9375rem] font-semibold text-[#E6E9EF] tracking-[-0.01em]">
                        Approve ticket
                    </h2>
                    <div class="flex items-center gap-2 mt-1.5 flex-wrap">
                        <span id="modal-code" class="font-code inline-flex items-center bg-[#5B8DEF]/15 text-[#93B7F6] border border-[#5B8DEF]/30 text-xs font-medium px-2 py-0.5 rounded-md"></span>
                        <span id="modal-author" class="text-xs text-[#A1AAB7] truncate"></span>
                    </div>
                </div>
                <button type="button" id="backbutton" aria-label="Close approval dialog"
                    class="sd-btn-secondary shrink-0 w-8 h-8 flex items-center justify-center rounded-lg">
                    <svg class="w-4 h-4 text-[#A1AAB7]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M18 6 6 18"/><path d="m6 6 12 12"/></svg>
                </button>
            </div>

            <form id="approveForm" method="POST">
                <div class="px-5 py-4">
                    <p class="text-xs font-medium text-[#A1AAB7] mb-3">Select priority level</p>
                    <div class="flex flex-col gap-2">
                        <label id="lbl-low" class="tkt-priority-option" data-tone="low">
                            <input type="radio" name="modal_priority" value="low" class="w-4 h-4 accent-[#4EBA8D] shrink-0">
                            <span class="w-2 h-2 rounded-full bg-[#4EBA8D] shrink-0" aria-hidden="true"></span>
                            <div class="flex-1 min-w-0">
                                <p class="text-sm font-medium text-[#E6E9EF]">Low</p>
                                <p class="text-xs text-[#A1AAB7]">Standard queue, handle when capacity allows</p>
                            </div>
                        </label>
                        <label id="lbl-medium" class="tkt-priority-option" data-tone="medium">
                            <input type="radio" name="modal_priority" value="medium" class="w-4 h-4 accent-[#DDA359] shrink-0">
                            <span class="w-2 h-2 rounded-full bg-[#DDA359] shrink-0" aria-hidden="true"></span>
                            <div class="flex-1 min-w-0">
                                <p class="text-sm font-medium text-[#E6E9EF]">Medium</p>
                                <p class="text-xs text-[#A1AAB7]">Moderate impact, schedule prompt turnaround</p>
                            </div>
                        </label>
                        <label id="lbl-high" class="tkt-priority-option" data-tone="high">
                            <input type="radio" name="modal_priority" value="high" class="w-4 h-4 accent-[#DF6B77] shrink-0">
                            <span class="w-2 h-2 rounded-full bg-[#DF6B77] shrink-0" aria-hidden="true"></span>
                            <div class="flex-1 min-w-0">
                                <p class="text-sm font-medium text-[#E6E9EF]">High</p>
                                <p class="text-xs text-[#A1AAB7]">Urgent blocker, requires immediate attention</p>
                            </div>
                        </label>
                    </div>

                    <div class="mt-3.5 flex gap-2.5 items-start px-3.5 py-2.5 bg-[#DDA359]/12 border border-[#DDA359]/30 rounded-xl">
                        <svg class="w-4 h-4 text-[#DDA359] shrink-0 mt-0.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m21.73 18-8-14a2 2 0 0 0-3.48 0l-8 14A2 2 0 0 0 4 21h16a2 2 0 0 0 1.73-3Z"/><path d="M12 9v4"/><path d="M12 17h.01"/></svg>
                        <p class="text-xs text-[#E8BC80] leading-relaxed">Priority locks after approval. Confirm urgency before continuing.</p>
                    </div>
                </div>

                <div class="px-5 py-3.5 border-t border-[#414955] bg-[#292F38] flex justify-end gap-2">
                    <button type="button" id="cancelApprove"
                        class="sd-btn-secondary h-9 px-3.5 text-xs font-medium rounded-lg">
                        Cancel
                    </button>
                    <button type="submit"
                        class="inline-flex items-center gap-1.5 h-9 px-4 text-xs font-semibold text-[#F0F3F8] rounded-lg transition-colors bg-[#2F8F6B] hover:bg-[#37A27A] border border-[#4EBA8D]/35">
                        <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="10"/><path d="m9 12 2 2 4-4"/></svg>
                        Approve &amp; Set Priority
                    </button>
                </div>
            </form>

        </div>
    </div>
</div>

<script src="<?= base_url('assets/JavaScript/jquery-4.0.0.min.js') ?>"></script>
<script src="<?= base_url('assets/JavaScript/all_tickets_view.js') ?>"></script>
