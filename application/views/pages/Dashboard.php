<?php
$dashboardData = isset($dashboard) ? $dashboard : [
    'meta' => [
        'range'             => 'all',
        'range_label'       => 'All time',
        'granularity'       => 'month',
        'department_id'     => null,
        'department_name'   => 'All departments',
        'generated_at'      => date('c'),
        'generated_display' => date('M j, Y · g:i A'),
    ],
    'kpis' => [
        'total'              => 0,
        'total_delta'        => null,
        'open'               => 0,
        'open_delta'         => null,
        'for_approval'       => 0,
        'for_approval_delta' => null,
        'in_progress'        => 0,
        'on_going'           => 0,
        'for_testing'        => 0,
        'closed'             => 0,
        'closed_delta'       => null,
        'rejected'           => 0,
        'resolution_rate'    => 0,
        'avg_open_days'      => 0,
        'unassigned_open'    => 0,
    ],
    'status_breakdown' => [],
    'series'           => ['labels' => [], 'full_labels' => [], 'created' => [], 'closed' => []],
    'priority'         => ['high' => 0, 'medium' => 0, 'low' => 0, 'unset' => 0],
    'department_load'  => [],
    'recent_tickets'   => [],
];
$departmentsList = isset($departments) ? $departments : [];
$activeRange = $dashboardData['meta']['range'] ?? 'all';
$activeDept  = $dashboardData['meta']['department_id'] ?? null;
$ranges = [
    '7d'  => '7D',
    '30d' => '30D',
    '90d' => '90D',
    '6m'  => '6M',
    '1y'  => '1Y',
    'all' => 'All',
];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>Operations Overview — Ticketing System</title>
    <link rel="stylesheet" href="<?= base_url('assets/CSS/dashboard.css') ?>" />
    <script src="https://cdnjs.cloudflare.com/ajax/libs/Chart.js/4.4.1/chart.umd.js"></script>
</head>
<body class="min-h-screen">

    <main id="dashboard-root"
          class="dash-root pt-24 pb-12 px-5 sm:px-6 lg:px-8 max-w-7xl mx-auto"
          data-endpoint="<?= html_escape(base_url('tickets/dashboard/data')) ?>"
          data-ticket-view-base="<?= html_escape(base_url('ticket/view/')) ?>"
          aria-busy="false">

        <div id="dash-live-region" class="sr-only" aria-live="polite" aria-atomic="true"></div>

        <!-- HEADER & CONTROLS -->
        <header class="flex flex-col gap-4 lg:flex-row lg:items-end lg:justify-between mb-6">
            <div class="min-w-0">
                <h1 class="text-[1.375rem] font-semibold tracking-[-0.025em] text-[#E6E9EF] leading-tight">
                    Operations Overview
                </h1>
                <p id="dash-scope-subtitle" class="text-[0.8125rem] text-[#A1AAB7] mt-1 tabular-nums">
                    <?= html_escape($dashboardData['meta']['range_label']) ?> · <?= html_escape($dashboardData['meta']['department_name']) ?> · Updated <?= html_escape($dashboardData['meta']['generated_display']) ?>
                </p>
            </div>

            <div class="flex flex-wrap items-center gap-2.5">
                <!-- Time range segmented control -->
                <div class="dash-segment-group" role="group" aria-label="Time range filter">
                    <?php foreach ($ranges as $key => $label): ?>
                        <button type="button"
                                class="dash-segment-btn tabular-nums"
                                data-range="<?= html_escape($key) ?>"
                                aria-pressed="<?= $activeRange === $key ? 'true' : 'false' ?>">
                            <?= html_escape($label) ?>
                        </button>
                    <?php endforeach; ?>
                </div>

                <!-- Department filter -->
                <div class="dash-select-wrap">
                    <label for="dash-dept-select" class="sr-only">Filter by department</label>
                    <select id="dash-dept-select" class="dash-select">
                        <option value="">All departments</option>
                        <?php foreach ($departmentsList as $dept): ?>
                            <option value="<?= (int) $dept['id'] ?>" <?= ((int) $activeDept === (int) $dept['id']) ? 'selected' : '' ?>>
                                <?= html_escape($dept['dept_name']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <svg class="pointer-events-none absolute right-2.5 w-4 h-4 text-[#A1AAB7]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m6 9 6 6 6-6"/></svg>
                </div>

                <!-- Refresh -->
                <button type="button"
                        id="dash-refresh-btn"
                        aria-label="Refresh dashboard metrics"
                        title="Refresh live metrics"
                        class="sd-btn-secondary inline-flex items-center justify-center w-9 h-9 rounded-[10px]">
                    <svg id="dash-refresh-icon" class="w-4 h-4 text-[#A1AAB7]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M21 12a9 9 0 0 0-9-9 9.75 9.75 0 0 0-6.74 2.74L3 8"/><path d="M3 3v5h5"/><path d="M3 12a9 9 0 0 0 9 9 9.75 9.75 0 0 0 6.74-2.74L21 16"/><path d="M16 16h5v5"/></svg>
                </button>
            </div>
        </header>

        <!-- ACTIVE DEPARTMENT FILTER CHIP -->
        <div id="dash-active-filter-bar" class="<?= $activeDept ? '' : 'hidden' ?> flex items-center gap-2 mb-4">
            <span class="text-xs font-medium text-[#A1AAB7]">Filtered by department:</span>
            <span class="inline-flex items-center gap-1.5 rounded-full bg-[#5B8DEF]/15 text-[#93B7F6] border border-[#5B8DEF]/30 px-2.5 py-0.5 text-xs font-medium">
                <span id="dash-active-dept-label"><?= html_escape($dashboardData['meta']['department_name']) ?></span>
                <button type="button" id="dash-clear-dept" aria-label="Clear department filter"
                        class="inline-flex items-center justify-center rounded-full hover:bg-[#5B8DEF]/25 p-0.5 transition-colors">
                    <svg class="w-3 h-3" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M18 6 6 18"/><path d="m6 6 12 12"/></svg>
                </button>
            </span>
        </div>

        <!-- ERROR BANNER -->
        <div id="dash-error-banner" role="alert"
             class="hidden mb-5 flex items-center justify-between gap-3 rounded-xl border border-[#DF6B77]/35 bg-[#DF6B77]/12 px-4 py-3 text-sm text-[#EB949D]">
            <div class="flex items-center gap-2.5 min-w-0">
                <svg class="w-4 h-4 shrink-0 text-[#DF6B77]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="10"/><line x1="12" x2="12" y1="8" y2="12"/><line x1="12" x2="12.01" y1="16" y2="16"/></svg>
                <span id="dash-error-text" class="truncate">Unable to refresh dashboard data.</span>
            </div>
            <button type="button" id="dash-retry-btn"
                    class="sd-btn-secondary shrink-0 px-3 py-1 text-xs font-semibold rounded-lg">
                Retry
            </button>
        </div>

        <!-- UNIFIED KPI LEDGER STRIP -->
        <section aria-label="Key ticket metrics" class="dash-panel mb-6 overflow-hidden">
            <div class="dash-kpi-grid grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-6 gap-px">

                <!-- Primary Focal Metric (2 cols) -->
                <div class="dash-kpi-cell dash-kpi-primary sm:col-span-2 flex flex-col justify-between">
                    <div class="flex items-center justify-between gap-2">
                        <span class="text-xs font-medium text-[#A1AAB7]">Total tickets</span>
                        <span id="kpi-resolution-rate"
                              class="sd-pill sd-pill--closed text-[11px] font-semibold tabular-nums">
                            <?= number_format((float) $dashboardData['kpis']['resolution_rate'], 1) ?>% closed
                        </span>
                    </div>

                    <div class="mt-2.5 flex items-baseline gap-3">
                        <p id="kpi-total" class="dash-kpi-value tabular-nums"><?= number_format((int) $dashboardData['kpis']['total']) ?></p>
                        <div id="kpi-total-delta" class="truncate"></div>
                    </div>

                    <!-- Inline composition track: Closed / Open / Rejected -->
                    <div class="mt-3.5">
                        <div class="flex h-1.5 w-full overflow-hidden rounded-full bg-[#292F38] gap-px" aria-hidden="true">
                            <div id="kpi-bar-closed" class="h-full bg-[#4EBA8D]" style="width: 0%;"></div>
                            <div id="kpi-bar-open" class="h-full bg-[#5B8DEF]" style="width: 0%;"></div>
                            <div id="kpi-bar-rejected" class="h-full bg-[#DF6B77]" style="width: 0%;"></div>
                        </div>
                    </div>
                </div>

                <!-- Open Queue -->
                <div class="dash-kpi-cell flex flex-col justify-between">
                    <div class="flex items-center justify-between gap-2">
                        <span class="text-xs font-medium text-[#A1AAB7]">Open queue</span>
                        <span class="w-2 h-2 rounded-full bg-[#5B8DEF]" aria-hidden="true"></span>
                    </div>
                    <p id="kpi-open" class="dash-kpi-value tabular-nums mt-2.5"><?= number_format((int) $dashboardData['kpis']['open']) ?></p>
                    <p id="kpi-open-sub" class="text-xs text-[#A1AAB7] mt-2 truncate tabular-nums">
                        Avg age <?= number_format((float) $dashboardData['kpis']['avg_open_days'], 1) ?>d
                    </p>
                </div>

                <!-- For Approval -->
                <div class="dash-kpi-cell flex flex-col justify-between">
                    <div class="flex items-center justify-between gap-2">
                        <span class="text-xs font-medium text-[#A1AAB7]">For approval</span>
                        <span class="w-2 h-2 rounded-full bg-[#DDA359]" aria-hidden="true"></span>
                    </div>
                    <p id="kpi-approval" class="dash-kpi-value tabular-nums mt-2.5"><?= number_format((int) $dashboardData['kpis']['for_approval']) ?></p>
                    <div id="kpi-approval-delta" class="mt-2 truncate"></div>
                </div>

                <!-- In Progress -->
                <div class="dash-kpi-cell flex flex-col justify-between">
                    <div class="flex items-center justify-between gap-2">
                        <span class="text-xs font-medium text-[#A1AAB7]">In progress</span>
                        <span class="w-2 h-2 rounded-full bg-[#8A84E2]" aria-hidden="true"></span>
                    </div>
                    <p id="kpi-inprogress" class="dash-kpi-value tabular-nums mt-2.5"><?= number_format((int) $dashboardData['kpis']['in_progress']) ?></p>
                    <p id="kpi-inprogress-sub" class="text-xs text-[#A1AAB7] mt-2 truncate tabular-nums">
                        <?= number_format((int) $dashboardData['kpis']['on_going']) ?> active · <?= number_format((int) $dashboardData['kpis']['for_testing']) ?> in testing
                    </p>
                </div>

                <!-- Closed -->
                <div class="dash-kpi-cell flex flex-col justify-between">
                    <div class="flex items-center justify-between gap-2">
                        <span class="text-xs font-medium text-[#A1AAB7]">Closed</span>
                        <span class="w-2 h-2 rounded-full bg-[#4EBA8D]" aria-hidden="true"></span>
                    </div>
                    <p id="kpi-closed" class="dash-kpi-value tabular-nums mt-2.5"><?= number_format((int) $dashboardData['kpis']['closed']) ?></p>
                    <div id="kpi-closed-sub" class="mt-2 truncate"></div>
                </div>

            </div>
        </section>

        <!-- PRIMARY ANALYTICS ROW -->
        <section class="grid grid-cols-1 lg:grid-cols-12 gap-5 mb-6">

            <!-- Ticket Throughput (8 cols) -->
            <div class="dash-panel dash-fade-target lg:col-span-8 p-5 flex flex-col">
                <div class="flex flex-col sm:flex-row sm:items-start sm:justify-between gap-3 mb-5">
                    <div class="min-w-0">
                        <h2 class="text-[0.9375rem] font-semibold text-[#E6E9EF] tracking-[-0.01em]">
                            Ticket throughput
                        </h2>
                        <p id="trend-subtitle" class="text-xs text-[#A1AAB7] mt-0.5 tabular-nums">
                            Created vs closed volume
                        </p>
                    </div>

                    <div class="flex flex-wrap items-center gap-2">
                        <button type="button" class="dash-legend-pill" data-toggle-series="created" aria-pressed="true">
                            <span class="w-2.5 h-2.5 rounded-full bg-[#5B8DEF]" aria-hidden="true"></span>
                            <span class="dash-legend-label">Created</span>
                        </button>
                        <button type="button" class="dash-legend-pill" data-toggle-series="closed" aria-pressed="true">
                            <span class="w-2.5 h-2.5 rounded-full bg-[#4EBA8D]" aria-hidden="true"></span>
                            <span class="dash-legend-label">Closed</span>
                        </button>

                        <div class="dash-segment-group ml-1" role="group" aria-label="Chart visualization style">
                            <button type="button" class="dash-segment-btn" data-chart-mode="line" aria-pressed="true">
                                Area
                            </button>
                            <button type="button" class="dash-segment-btn" data-chart-mode="bar" aria-pressed="false">
                                Bar
                            </button>
                        </div>
                    </div>
                </div>

                <div class="relative w-full flex-1 min-h-[270px]">
                    <canvas id="trendChart" role="img" aria-label="Ticket volume created versus closed over time"></canvas>
                    <div id="trend-empty" class="hidden absolute inset-0 flex flex-col items-center justify-center text-center pointer-events-none">
                        <p class="text-sm font-medium text-[#E6E9EF]">No ticket activity in this period</p>
                        <p class="text-xs text-[#A1AAB7] mt-1">Select a wider date range to inspect volume trends.</p>
                    </div>
                </div>
            </div>

            <!-- Status Distribution (4 cols) -->
            <div class="dash-panel dash-fade-target lg:col-span-4 p-5 flex flex-col">
                <div class="mb-4">
                    <h2 class="text-[0.9375rem] font-semibold text-[#E6E9EF] tracking-[-0.01em]">
                        Status breakdown
                    </h2>
                    <p class="text-xs text-[#A1AAB7] mt-0.5">
                        Hover a stage to inspect share
                    </p>
                </div>

                <div class="relative w-full h-[185px] mb-4">
                    <canvas id="statusChart" role="img" aria-label="Ticket distribution across workflow statuses"></canvas>
                </div>

                <div id="status-ledger" class="flex flex-col gap-0.5 mt-auto pt-3 border-t border-[#414955]">
                    <!-- Hydrated dynamically -->
                </div>
            </div>

        </section>

        <!-- OPERATIONAL DETAIL ROW -->
        <section class="grid grid-cols-1 lg:grid-cols-12 gap-5">

            <!-- Recent Tickets Table (7 cols) -->
            <div class="dash-panel dash-fade-target lg:col-span-7 flex flex-col overflow-hidden">
                <div class="px-5 pt-5 pb-4 flex items-start justify-between gap-3 border-b border-[#414955]">
                    <div>
                        <h2 class="text-[0.9375rem] font-semibold text-[#E6E9EF] tracking-[-0.01em]">
                            Recent tickets
                        </h2>
                        <p id="recent-tickets-subtitle" class="text-xs text-[#A1AAB7] mt-0.5 tabular-nums">
                            Latest submissions
                        </p>
                    </div>
                    <a href="<?= base_url('all/tickets') ?>"
                       class="inline-flex items-center gap-1 text-xs font-semibold text-[#5B8DEF] hover:text-[#93B7F6] transition-colors shrink-0 mt-0.5">
                        View all
                        <svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12h14"/><path d="m12 5 7 7-7 7"/></svg>
                    </a>
                </div>

                <div class="overflow-x-auto flex-1">
                    <table class="w-full text-left border-collapse">
                        <thead>
                            <tr class="bg-[#292F38] border-b border-[#414955] text-[11px] font-semibold uppercase tracking-wider text-[#A1AAB7]">
                                <th scope="col" class="py-2.5 pl-5 pr-3">Code</th>
                                <th scope="col" class="py-2.5 px-3">Subject</th>
                                <th scope="col" class="py-2.5 px-3">Status</th>
                                <th scope="col" class="py-2.5 px-3">Priority</th>
                                <th scope="col" class="py-2.5 pl-3 pr-5 text-right">Created</th>
                            </tr>
                        </thead>
                        <tbody id="recent-tickets-body" class="divide-y divide-[#414955]/70">
                            <!-- Hydrated dynamically -->
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- Department Workload & Priority Mix (5 cols) -->
            <div class="dash-panel dash-fade-target lg:col-span-5 p-5 flex flex-col justify-between">
                <div>
                    <div class="flex items-start justify-between gap-3 mb-4">
                        <div>
                            <h2 class="text-[0.9375rem] font-semibold text-[#E6E9EF] tracking-[-0.01em]">
                                Department workload
                            </h2>
                            <p class="text-xs text-[#A1AAB7] mt-0.5">
                                Click any bar to filter the dashboard
                            </p>
                        </div>
                        <div class="flex items-center gap-3 text-[11px] font-medium text-[#A1AAB7] shrink-0 mt-0.5">
                            <span class="inline-flex items-center gap-1.5">
                                <span class="w-2 h-2 rounded-sm bg-[#5B8DEF]" aria-hidden="true"></span>Open
                            </span>
                            <span class="inline-flex items-center gap-1.5">
                                <span class="w-2 h-2 rounded-sm bg-[#4EBA8D]/75" aria-hidden="true"></span>Closed
                            </span>
                        </div>
                    </div>

                    <div id="dept-chart-wrap" class="relative w-full" style="height: 210px;">
                        <canvas id="deptChart" role="img" aria-label="Open and closed ticket counts per department"></canvas>
                    </div>

                    <div id="dept-empty" class="hidden py-10 text-center text-xs text-[#A1AAB7]">
                        No departments configured yet.
                    </div>
                </div>

                <!-- Priority Mix -->
                <div class="mt-6 pt-5 border-t border-[#414955]">
                    <div class="flex items-center justify-between mb-3">
                        <h3 class="text-xs font-semibold text-[#E6E9EF]">Priority mix</h3>
                        <span class="text-[11px] text-[#A1AAB7]">Share of current view</span>
                    </div>

                    <div id="priority-bar" class="flex h-2 w-full rounded-full overflow-hidden bg-[#292F38] gap-0.5 mb-4" aria-hidden="true">
                        <!-- Hydrated dynamically -->
                    </div>

                    <div id="priority-ledger" class="grid grid-cols-4 gap-3">
                        <!-- Hydrated dynamically -->
                    </div>
                </div>
            </div>

        </section>

    </main>

    <script id="dashboard-seed" type="application/json"><?= json_encode($dashboardData, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?></script>
    <script src="<?= base_url('assets/JavaScript/dashboard.js') ?>"></script>

</body>
</html>
