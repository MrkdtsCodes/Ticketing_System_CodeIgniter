(() => {
    'use strict';

    const root = document.getElementById('dashboard-root');
    const seedEl = document.getElementById('dashboard-seed');
    if (!root || !seedEl) return;

    const prefersReducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    const dataEndpoint = root.dataset.endpoint || '';
    const ticketViewBase = root.dataset.ticketViewBase || '';

    // Soft Dark Mode muted semantic palette
    const STATUS_META = {
        closed:       { label: 'Closed',       color: '#4eba8d', pillClass: 'sd-pill--closed' },
        on_going:     { label: 'On-Going',     color: '#5b8def', pillClass: 'sd-pill--on_going' },
        assigned:     { label: 'Assigned',     color: '#8a84e2', pillClass: 'sd-pill--assigned' },
        for_testing:  { label: 'For Testing',  color: '#53b3c8', pillClass: 'sd-pill--for_testing' },
        approved:     { label: 'Approved',     color: '#4fb3a4', pillClass: 'sd-pill--approved' },
        for_approval: { label: 'For Approval', color: '#dda359', pillClass: 'sd-pill--for_approval' },
        rejected:     { label: 'Rejected',     color: '#df6b77', pillClass: 'sd-pill--rejected' },
    };

    const PRIORITY_META = {
        high:   { label: 'High',   color: '#df6b77', dotClass: 'sd-prio-high' },
        medium: { label: 'Medium', color: '#dda359', dotClass: 'sd-prio-medium' },
        low:    { label: 'Low',    color: '#4eba8d', dotClass: 'sd-prio-low' },
        unset:  { label: 'Unset',  color: '#656f7f', dotClass: 'sd-prio-unset' },
    };

    let currentState = {
        range: 'all',
        department: '',
        chartMode: 'line', // 'line' | 'bar'
        hiddenSeries: { created: false, closed: false },
        data: null,
    };

    let trendChart = null;
    let statusChart = null;
    let deptChart = null;
    let activeDoughnutHover = null;
    let activeAbort = null;

    function getChartTheme() {
        const isLight = document.documentElement.getAttribute('data-theme') === 'light';
        if (isLight) {
            return {
                isLight: true,
                text: '#0f172a',
                secondary: '#64748b',
                deptTick: '#334155',
                grid: '#f1f5f9',
                crosshair: '#cbd5e1',
                cardBg: '#ffffff',
                emptySlice: '#e2e8f0',
                tooltipBg: '#0f172a',
                tooltipBorder: '#1e293b',
                tooltipTitle: '#f8fafc',
                tooltipBody: '#e2e8f0',
                tooltipFooter: '#94a3b8',
                created: '#2563eb',
                createdRgb: '37, 99, 235',
                createdBar: 'rgba(37, 99, 235, 0.85)',
                createdHover: '#1d4ed8',
                closed: '#059669',
                closedRgb: '5, 150, 105',
                closedBar: 'rgba(5, 150, 105, 0.82)',
                closedHover: '#047857',
                closedSub: '#059669',
                deptClosed: '#6ee7b7',
                deptClosedMuted: 'rgba(16, 185, 129, 0.22)',
                deptOpenMuted: 'rgba(37, 99, 235, 0.28)',
                pointHoverBorder: '#ffffff',
            };
        }
        return {
            isLight: false,
            text: '#e6e9ef',
            secondary: '#a1aab7',
            deptTick: '#e6e9ef',
            grid: 'rgba(161, 170, 183, 0.11)',
            crosshair: '#535d6c',
            cardBg: '#303741',
            emptySlice: '#414955',
            tooltipBg: '#20242b',
            tooltipBorder: '#414955',
            tooltipTitle: '#e6e9ef',
            tooltipBody: '#d0d5df',
            tooltipFooter: '#a1aab7',
            created: '#5b8def',
            createdRgb: '91, 141, 239',
            createdBar: 'rgba(91, 141, 239, 0.82)',
            createdHover: '#76a1f4',
            closed: '#4eba8d',
            closedRgb: '78, 186, 141',
            closedBar: 'rgba(78, 186, 141, 0.80)',
            closedHover: '#69caa1',
            closedSub: '#7ad4ae',
            deptClosed: 'rgba(78, 186, 141, 0.68)',
            deptClosedMuted: 'rgba(78, 186, 141, 0.22)',
            deptOpenMuted: 'rgba(91, 141, 239, 0.25)',
            pointHoverBorder: '#e6e9ef',
        };
    }

    // ─── Custom Chart.js Plugins ──────────────────────────────────────────────

    const verticalCrosshairPlugin = {
        id: 'verticalCrosshair',
        afterDatasetsDraw(chart) {
            if (chart.config.type !== 'line') return;
            const tooltip = chart.tooltip;
            if (!tooltip || !tooltip._active || !tooltip._active.length) return;
            const t = getChartTheme();
            const ctx = chart.ctx;
            const x = tooltip._active[0].element.x;
            const { top, bottom } = chart.chartArea;
            ctx.save();
            ctx.beginPath();
            ctx.moveTo(x, top);
            ctx.lineTo(x, bottom);
            ctx.lineWidth = 1;
            ctx.setLineDash([3, 3]);
            ctx.strokeStyle = t.crosshair;
            ctx.stroke();
            ctx.restore();
        },
    };

    const doughnutCenterPlugin = {
        id: 'doughnutCenter',
        afterDraw(chart) {
            const { ctx, chartArea } = chart;
            if (!chartArea) return;
            const t = getChartTheme();
            const cx = (chartArea.left + chartArea.right) / 2;
            const cy = (chartArea.top + chartArea.bottom) / 2;

            const info = chart.$centerInfo || { value: '0', label: 'Total tickets', sub: '' };
            ctx.save();
            ctx.textAlign = 'center';
            ctx.textBaseline = 'middle';

            ctx.font = '600 26px "DM Sans", system-ui, sans-serif';
            ctx.fillStyle = t.text;
            ctx.fillText(String(info.value), cx, info.sub ? cy - 10 : cy - 6);

            ctx.font = '500 11.5px "DM Sans", system-ui, sans-serif';
            ctx.fillStyle = t.secondary;
            ctx.fillText(String(info.label), cx, info.sub ? cy + 12 : cy + 14);

            if (info.sub) {
                ctx.font = '600 11px "DM Sans", system-ui, sans-serif';
                ctx.fillStyle = info.subColor || t.secondary;
                ctx.fillText(String(info.sub), cx, cy + 27);
            }

            ctx.restore();
        },
    };

    // ─── Helpers ──────────────────────────────────────────────────────────────

    function escapeHtml(str) {
        return String(str ?? '')
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#39;');
    }

    function fmtNum(n) {
        return Number(n || 0).toLocaleString('en-US');
    }

    function formatRelativeTime(isoLike) {
        if (!isoLike) return '—';
        const d = new Date(String(isoLike).replace(' ', 'T'));
        if (Number.isNaN(d.getTime())) return String(isoLike);
        const diffMs = Date.now() - d.getTime();
        const mins = Math.floor(diffMs / 60000);
        if (mins < 1) return 'Just now';
        if (mins < 60) return `${mins}m ago`;
        const hrs = Math.floor(mins / 60);
        if (hrs < 24) return `${hrs}h ago`;
        const days = Math.floor(hrs / 24);
        if (days < 14) return `${days}d ago`;
        return d.toLocaleDateString('en-US', { month: 'short', day: 'numeric', year: 'numeric' });
    }

    function formatExactDate(isoLike) {
        if (!isoLike) return '';
        const d = new Date(String(isoLike).replace(' ', 'T'));
        if (Number.isNaN(d.getTime())) return String(isoLike);
        return d.toLocaleString('en-US', {
            month: 'short', day: 'numeric', year: 'numeric', hour: 'numeric', minute: '2-digit',
        });
    }

    function formatDeltaBadge(delta, invertGood = false) {
        if (delta === null || delta === undefined) {
            return '<span class="text-xs text-[#A1AAB7]">All recorded tickets</span>';
        }
        if (delta === 0) {
            return '<span class="inline-flex items-center gap-1 text-xs font-medium text-[#A1AAB7] tabular-nums">No change vs prior</span>';
        }
        const isUp = delta > 0;
        const isGood = invertGood ? !isUp : isUp;
        const color = isGood ? 'text-[#7AD4AE]' : 'text-[#EB949D]';
        const sign = isUp ? '+' : '';
        return `<span class="inline-flex items-center gap-0.5 text-xs font-medium ${color} tabular-nums">${sign}${delta}% vs prior</span>`;
    }

    function announce(text) {
        const live = document.getElementById('dash-live-region');
        if (live) live.textContent = text;
    }

    // ─── Render KPIs ──────────────────────────────────────────────────────────

    function renderKpis(data) {
        const k = data.kpis;
        const m = data.meta;

        const scopeEl = document.getElementById('dash-scope-subtitle');
        if (scopeEl) {
            scopeEl.textContent = `${m.range_label} · ${m.department_name} · Updated ${m.generated_display}`;
        }

        const chipBar = document.getElementById('dash-active-filter-bar');
        const chipLabel = document.getElementById('dash-active-dept-label');
        if (chipBar && chipLabel) {
            if (m.department_id) {
                chipLabel.textContent = m.department_name;
                chipBar.classList.remove('hidden');
            } else {
                chipBar.classList.add('hidden');
            }
        }

        document.getElementById('kpi-total').textContent = fmtNum(k.total);
        document.getElementById('kpi-resolution-rate').textContent = `${Number(k.resolution_rate).toFixed(1)}% closed`;
        document.getElementById('kpi-total-delta').innerHTML = formatDeltaBadge(k.total_delta, false);

        const totalSafe = Math.max(k.total, 1);
        document.getElementById('kpi-bar-closed').style.width = `${k.total ? (k.closed / totalSafe) * 100 : 0}%`;
        document.getElementById('kpi-bar-open').style.width = `${k.total ? (k.open / totalSafe) * 100 : 0}%`;
        document.getElementById('kpi-bar-rejected').style.width = `${k.total ? (k.rejected / totalSafe) * 100 : 0}%`;

        document.getElementById('kpi-open').textContent = fmtNum(k.open);
        document.getElementById('kpi-open-sub').textContent = k.open > 0
            ? `Avg age ${Number(k.avg_open_days).toFixed(1)}d · ${fmtNum(k.unassigned_open)} unassigned`
            : 'Queue clear';

        document.getElementById('kpi-approval').textContent = fmtNum(k.for_approval);
        document.getElementById('kpi-approval-delta').innerHTML = k.for_approval_delta !== null
            ? formatDeltaBadge(k.for_approval_delta, true)
            : `<span class="text-xs text-[#A1AAB7]">${k.for_approval > 0 ? 'Awaiting triage' : 'No pending reviews'}</span>`;

        document.getElementById('kpi-inprogress').textContent = fmtNum(k.in_progress);
        document.getElementById('kpi-inprogress-sub').textContent =
            `${fmtNum(k.on_going)} active · ${fmtNum(k.for_testing)} in testing`;

        document.getElementById('kpi-closed').textContent = fmtNum(k.closed);
        document.getElementById('kpi-closed-sub').innerHTML = k.closed_delta !== null
            ? formatDeltaBadge(k.closed_delta, false)
            : `<span class="text-xs text-[#A1AAB7] tabular-nums">${fmtNum(k.rejected)} rejected</span>`;
    }

    // ─── Render Throughput Trend Chart ────────────────────────────────────────

    function createAreaGradient(ctx, chartArea, rgb) {
        if (!chartArea) return `rgba(${rgb}, 0.12)`;
        const grad = ctx.createLinearGradient(0, chartArea.top, 0, chartArea.bottom);
        grad.addColorStop(0, `rgba(${rgb}, 0.22)`);
        grad.addColorStop(0.85, `rgba(${rgb}, 0.03)`);
        grad.addColorStop(1, `rgba(${rgb}, 0.0)`);
        return grad;
    }

    function renderTrendChart(data) {
        const canvas = document.getElementById('trendChart');
        const emptyEl = document.getElementById('trend-empty');
        if (!canvas) return;

        const s = data.series;
        const totalCreated = s.created.reduce((a, b) => a + b, 0);
        const totalClosed = s.closed.reduce((a, b) => a + b, 0);
        const net = totalCreated - totalClosed;

        const granWord = data.meta.granularity === 'day'
            ? 'Daily'
            : data.meta.granularity === 'week'
                ? 'Weekly'
                : 'Monthly';
        const netText = net === 0 ? 'balanced flow' : net > 0 ? `+${fmtNum(net)} net backlog` : `${fmtNum(net)} backlog reduction`;
        document.getElementById('trend-subtitle').textContent =
            `${granWord} volume · ${fmtNum(totalCreated)} created, ${fmtNum(totalClosed)} closed (${netText})`;

        const hasData = totalCreated > 0 || totalClosed > 0;
        if (emptyEl) emptyEl.classList.toggle('hidden', hasData);
        canvas.classList.toggle('opacity-20', !hasData);

        const isBar = currentState.chartMode === 'bar';

        if (trendChart) {
            trendChart.destroy();
            trendChart = null;
        }

        const maxVal = Math.max(1, ...s.created, ...s.closed);
        const suggestedMax = maxVal <= 4 ? 5 : Math.ceil(maxVal * 1.15);
        const ct = getChartTheme();

        trendChart = new Chart(canvas, {
            type: isBar ? 'bar' : 'line',
            plugins: [verticalCrosshairPlugin],
            data: {
                labels: s.labels,
                datasets: [
                    {
                        label: 'Created',
                        data: s.created,
                        hidden: currentState.hiddenSeries.created,
                        borderColor: ct.created,
                        backgroundColor: isBar
                            ? ct.createdBar
                            : (ctx) => createAreaGradient(ctx.chart.ctx, ctx.chart.chartArea, ct.createdRgb),
                        hoverBackgroundColor: ct.createdHover,
                        borderWidth: isBar ? 0 : 2.25,
                        borderRadius: isBar ? 5 : 0,
                        barPercentage: 0.72,
                        categoryPercentage: 0.68,
                        tension: 0.32,
                        fill: !isBar,
                        pointRadius: s.labels.length > 16 ? 0 : 3,
                        pointHoverRadius: 5,
                        pointBackgroundColor: ct.cardBg,
                        pointBorderColor: ct.created,
                        pointBorderWidth: 2,
                        pointHoverBackgroundColor: ct.created,
                        pointHoverBorderColor: ct.pointHoverBorder,
                        pointHoverBorderWidth: 2,
                    },
                    {
                        label: 'Closed',
                        data: s.closed,
                        hidden: currentState.hiddenSeries.closed,
                        borderColor: ct.closed,
                        backgroundColor: isBar
                            ? ct.closedBar
                            : (ctx) => createAreaGradient(ctx.chart.ctx, ctx.chart.chartArea, ct.closedRgb),
                        hoverBackgroundColor: ct.closedHover,
                        borderWidth: isBar ? 0 : 2.25,
                        borderRadius: isBar ? 5 : 0,
                        barPercentage: 0.72,
                        categoryPercentage: 0.68,
                        tension: 0.32,
                        fill: !isBar,
                        pointRadius: s.labels.length > 16 ? 0 : 3,
                        pointHoverRadius: 5,
                        pointBackgroundColor: ct.cardBg,
                        pointBorderColor: ct.closed,
                        pointBorderWidth: 2,
                        pointHoverBackgroundColor: ct.closed,
                        pointHoverBorderColor: ct.pointHoverBorder,
                        pointHoverBorderWidth: 2,
                    },
                ],
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                animation: false,
                interaction: { mode: 'index', intersect: false },
                plugins: {
                    legend: { display: false },
                    tooltip: {
                        backgroundColor: ct.tooltipBg,
                        titleColor: ct.tooltipTitle,
                        bodyColor: ct.tooltipBody,
                        borderColor: ct.tooltipBorder,
                        borderWidth: 1,
                        padding: 12,
                        cornerRadius: 10,
                        displayColors: true,
                        boxWidth: 8,
                        boxHeight: 8,
                        boxPadding: 5,
                        usePointStyle: true,
                        titleFont: { family: 'DM Sans, sans-serif', size: 12, weight: '600' },
                        bodyFont: { family: 'DM Sans, sans-serif', size: 12, weight: '500' },
                        footerFont: { family: 'DM Sans, sans-serif', size: 11, weight: '500' },
                        footerColor: ct.tooltipFooter,
                        callbacks: {
                            title(items) {
                                const idx = items[0]?.dataIndex ?? 0;
                                return s.full_labels[idx] || items[0]?.label || '';
                            },
                            label(ctx) {
                                return ` ${ctx.dataset.label}: ${fmtNum(ctx.parsed.y)}`;
                            },
                            footer(items) {
                                const idx = items[0]?.dataIndex ?? 0;
                                const c = s.created[idx] || 0;
                                const r = s.closed[idx] || 0;
                                const delta = c - r;
                                const sign = delta > 0 ? '+' : '';
                                return `Net change: ${sign}${delta}`;
                            },
                        },
                    },
                },
                scales: {
                    x: {
                        grid: { display: false },
                        border: { display: false },
                        ticks: {
                            color: ct.secondary,
                            font: { family: 'DM Sans, sans-serif', size: 11, weight: '500' },
                            maxRotation: 0,
                            autoSkip: true,
                            maxTicksLimit: 10,
                            padding: 6,
                        },
                    },
                    y: {
                        beginAtZero: true,
                        suggestedMax,
                        border: { display: false },
                        grid: {
                            color: ct.grid,
                            drawTicks: false,
                        },
                        ticks: {
                            color: ct.secondary,
                            font: { family: 'DM Sans, sans-serif', size: 11, weight: '500' },
                            precision: 0,
                            padding: 10,
                            maxTicksLimit: 5,
                        },
                    },
                },
            },
        });
    }

    // ─── Render Status Breakdown Doughnut + Synced Ledger ─────────────────────

    function renderStatusChart(data) {
        const canvas = document.getElementById('statusChart');
        const listEl = document.getElementById('status-ledger');
        if (!canvas || !listEl) return;

        const breakdown = data.status_breakdown || [];
        const total = breakdown.reduce((sum, item) => sum + item.count, 0);
        const nonZero = breakdown.filter((item) => item.count > 0);
        const chartItems = nonZero.length > 0 ? nonZero : [{ key: 'empty', label: 'No tickets', count: 1 }];

        const ct = getChartTheme();
        const colors = nonZero.length > 0
            ? chartItems.map((item) => (STATUS_META[item.key]?.color || '#656f7f'))
            : [ct.emptySlice];

        const defaultCenter = {
            value: fmtNum(total),
            label: total === 1 ? 'Ticket' : 'Total tickets',
            sub: total > 0 ? `${Number(data.kpis.resolution_rate).toFixed(0)}% closed` : '',
            subColor: ct.closedSub,
        };

        if (statusChart) {
            statusChart.destroy();
            statusChart = null;
        }

        statusChart = new Chart(canvas, {
            type: 'doughnut',
            plugins: [doughnutCenterPlugin],
            data: {
                labels: chartItems.map((i) => i.label),
                datasets: [{
                    data: chartItems.map((i) => i.count),
                    backgroundColor: colors,
                    borderColor: ct.cardBg,
                    borderWidth: nonZero.length > 1 ? 2.5 : 0,
                    borderRadius: nonZero.length > 1 ? 4 : 0,
                    hoverOffset: nonZero.length > 0 ? 5 : 0,
                }],
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                cutout: '75%',
                animation: false,
                plugins: {
                    legend: { display: false },
                    tooltip: {
                        enabled: nonZero.length > 0,
                        backgroundColor: ct.tooltipBg,
                        titleColor: ct.tooltipTitle,
                        bodyColor: ct.tooltipBody,
                        borderColor: ct.tooltipBorder,
                        borderWidth: 1,
                        padding: 10,
                        cornerRadius: 8,
                        displayColors: true,
                        usePointStyle: true,
                        callbacks: {
                            label(ctx) {
                                const val = ctx.parsed;
                                const pct = total > 0 ? ((val / total) * 100).toFixed(1) : '0.0';
                                return ` ${fmtNum(val)} tickets (${pct}%)`;
                            },
                        },
                    },
                },
                onHover(event, elements) {
                    if (!nonZero.length) return;
                    if (elements.length > 0) {
                        const idx = elements[0].index;
                        const item = nonZero[idx];
                        const pct = total > 0 ? ((item.count / total) * 100).toFixed(1) : '0.0';
                        statusChart.$centerInfo = {
                            value: fmtNum(item.count),
                            label: item.label,
                            sub: `${pct}% share`,
                            subColor: STATUS_META[item.key]?.color || '#a1aab7',
                        };
                        highlightStatusRow(item.key);
                    } else if (activeDoughnutHover === null) {
                        statusChart.$centerInfo = defaultCenter;
                        highlightStatusRow(null);
                    }
                    statusChart.draw();
                },
            },
        });
        statusChart.$centerInfo = defaultCenter;
        statusChart.draw();

        const activeRows = breakdown.filter((item) => item.count > 0 || ['closed', 'on_going', 'for_approval', 'rejected'].includes(item.key));
        listEl.innerHTML = activeRows.map((item) => {
            const meta = STATUS_META[item.key] || { color: '#656f7f' };
            const pct = total > 0 ? Math.round((item.count / total) * 100) : 0;
            const sliceIdx = nonZero.findIndex((x) => x.key === item.key);
            return `
                <div class="dash-status-row" data-status-key="${escapeHtml(item.key)}" data-slice-idx="${sliceIdx}">
                    <div class="flex items-center gap-2 min-w-0">
                        <span class="w-2 h-2 rounded-full shrink-0" style="background-color:${meta.color}"></span>
                        <span class="text-xs font-medium text-[#E6E9EF] truncate">${escapeHtml(item.label)}</span>
                    </div>
                    <div class="h-1.5 rounded-full bg-[#292F38] overflow-hidden">
                        <div class="h-full rounded-full" style="width:${pct}%; background-color:${meta.color}"></div>
                    </div>
                    <span class="text-xs font-semibold text-[#E6E9EF] text-right tabular-nums">${fmtNum(item.count)}</span>
                    <span class="text-xs text-[#A1AAB7] text-right tabular-nums">${pct}%</span>
                </div>
            `;
        }).join('');

        listEl.querySelectorAll('.dash-status-row').forEach((row) => {
            row.addEventListener('mouseenter', () => {
                const idx = Number(row.dataset.sliceIdx);
                const key = row.dataset.statusKey;
                const item = breakdown.find((b) => b.key === key);
                if (!item || !statusChart) return;
                activeDoughnutHover = key;
                const pct = total > 0 ? ((item.count / total) * 100).toFixed(1) : '0.0';
                statusChart.$centerInfo = {
                    value: fmtNum(item.count),
                    label: item.label,
                    sub: `${pct}% share`,
                    subColor: STATUS_META[key]?.color || '#a1aab7',
                };
                if (idx >= 0) {
                    statusChart.setActiveElements([{ datasetIndex: 0, index: idx }]);
                }
                statusChart.update('none');
            });
            row.addEventListener('mouseleave', () => {
                activeDoughnutHover = null;
                if (!statusChart) return;
                statusChart.$centerInfo = defaultCenter;
                statusChart.setActiveElements([]);
                statusChart.update('none');
            });
        });
    }

    function highlightStatusRow(statusKey) {
        document.querySelectorAll('#status-ledger .dash-status-row').forEach((el) => {
            el.classList.toggle('is-active', statusKey !== null && el.dataset.statusKey === statusKey);
        });
    }

    // ─── Render Department Workload Chart ─────────────────────────────────────

    function renderDepartmentChart(data) {
        const canvas = document.getElementById('deptChart');
        const wrap = document.getElementById('dept-chart-wrap');
        const emptyEl = document.getElementById('dept-empty');
        if (!canvas || !wrap) return;

        const depts = data.department_load || [];
        const hasAny = depts.length > 0;
        if (emptyEl) emptyEl.classList.toggle('hidden', hasAny);
        wrap.classList.toggle('hidden', !hasAny);
        if (!hasAny) return;

        const height = Math.max(175, Math.min(280, depts.length * 38 + 36));
        wrap.style.height = `${height}px`;

        const selectedDeptId = data.meta.department_id;

        if (deptChart) {
            deptChart.destroy();
            deptChart = null;
        }

        const ct = getChartTheme();
        const openColors = depts.map((d) =>
            selectedDeptId && d.id !== selectedDeptId ? ct.deptOpenMuted : ct.created
        );
        const closedColors = depts.map((d) =>
            selectedDeptId && d.id !== selectedDeptId ? ct.deptClosedMuted : ct.deptClosed
        );

        deptChart = new Chart(canvas, {
            type: 'bar',
            data: {
                labels: depts.map((d) => d.dept_name),
                datasets: [
                    {
                        label: 'Open',
                        data: depts.map((d) => d.open_tickets),
                        backgroundColor: openColors,
                        hoverBackgroundColor: ct.createdHover,
                        borderRadius: 4,
                        barThickness: 14,
                    },
                    {
                        label: 'Closed',
                        data: depts.map((d) => d.closed_tickets),
                        backgroundColor: closedColors,
                        hoverBackgroundColor: ct.closed,
                        borderRadius: 4,
                        barThickness: 14,
                    },
                ],
            },
            options: {
                indexAxis: 'y',
                responsive: true,
                maintainAspectRatio: false,
                animation: false,
                onClick(event, elements) {
                    if (!elements.length) return;
                    const dept = depts[elements[0].index];
                    if (!dept) return;
                    const nextDept = String(currentState.department) === String(dept.id) ? '' : String(dept.id);
                    setDepartmentFilter(nextDept);
                },
                onHover(event, elements) {
                    event.native.target.style.cursor = elements.length ? 'pointer' : 'default';
                },
                plugins: {
                    legend: { display: false },
                    tooltip: {
                        backgroundColor: ct.tooltipBg,
                        titleColor: ct.tooltipTitle,
                        bodyColor: ct.tooltipBody,
                        borderColor: ct.tooltipBorder,
                        borderWidth: 1,
                        padding: 10,
                        cornerRadius: 8,
                        usePointStyle: true,
                        callbacks: {
                            afterBody(items) {
                                const dept = depts[items[0]?.dataIndex ?? 0];
                                if (!dept) return '';
                                const lines = [`Total: ${fmtNum(dept.total_tickets)}`];
                                if (dept.high_open > 0) lines.push(`High priority open: ${fmtNum(dept.high_open)}`);
                                lines.push('Click bar to filter');
                                return lines;
                            },
                        },
                    },
                },
                scales: {
                    x: {
                        stacked: true,
                        beginAtZero: true,
                        suggestedMax: 4,
                        border: { display: false },
                        grid: { color: ct.grid, drawTicks: false },
                        ticks: {
                            color: ct.secondary,
                            font: { family: 'DM Sans, sans-serif', size: 11 },
                            precision: 0,
                            maxTicksLimit: 5,
                        },
                    },
                    y: {
                        stacked: true,
                        border: { display: false },
                        grid: { display: false },
                        ticks: {
                            color: ct.deptTick,
                            font: { family: 'DM Sans, sans-serif', size: 12, weight: '500' },
                            padding: 6,
                        },
                    },
                },
            },
        });
    }

    // ─── Render Priority Mix ──────────────────────────────────────────────────

    function renderPriorityMix(data) {
        const p = data.priority || { high: 0, medium: 0, low: 0, unset: 0 };
        const total = p.high + p.medium + p.low + p.unset;
        const barEl = document.getElementById('priority-bar');
        const listEl = document.getElementById('priority-ledger');
        if (!barEl || !listEl) return;

        const order = ['high', 'medium', 'low', 'unset'];

        if (total === 0) {
            barEl.innerHTML = '<div class="h-full w-full bg-[#292F38] rounded-full"></div>';
        } else {
            barEl.innerHTML = order
                .filter((k) => p[k] > 0)
                .map((k) => {
                    const pct = (p[k] / total) * 100;
                    const meta = PRIORITY_META[k];
                    return `<div class="h-full first:rounded-l-full last:rounded-r-full" style="width:${pct}%; background-color:${meta.color}" title="${meta.label}: ${fmtNum(p[k])}"></div>`;
                })
                .join('');
        }

        listEl.innerHTML = order.map((k) => {
            const meta = PRIORITY_META[k];
            const count = p[k] || 0;
            const pct = total > 0 ? Math.round((count / total) * 100) : 0;
            return `
                <div class="flex flex-col gap-0.5">
                    <div class="flex items-center gap-1.5">
                        <span class="w-2 h-2 rounded-full ${meta.dotClass}"></span>
                        <span class="text-xs text-[#A1AAB7]">${meta.label}</span>
                    </div>
                    <div class="flex items-baseline gap-1.5">
                        <span class="text-base font-semibold text-[#E6E9EF] tabular-nums">${fmtNum(count)}</span>
                        <span class="text-[11px] text-[#A1AAB7] tabular-nums">${pct}%</span>
                    </div>
                </div>
            `;
        }).join('');
    }

    // ─── Render Recent Tickets Table ──────────────────────────────────────────

    function renderRecentTickets(data) {
        const tbody = document.getElementById('recent-tickets-body');
        const countEl = document.getElementById('recent-tickets-subtitle');
        if (!tbody) return;

        const rows = data.recent_tickets || [];
        if (countEl) {
            countEl.textContent = rows.length
                ? `Latest ${rows.length} of ${fmtNum(data.kpis.total)} tickets in current view`
                : 'No tickets match the active filter';
        }

        if (!rows.length) {
            tbody.innerHTML = `
                <tr>
                    <td colspan="5" class="py-12 px-4 text-center">
                        <p class="text-sm font-medium text-[#E6E9EF]">No tickets found in this slice</p>
                        <p class="text-xs text-[#A1AAB7] mt-1">Expand the date range, clear the department filter, or log a new ticket.</p>
                        <div class="mt-4 inline-flex items-center gap-2">
                            <button type="button" id="dash-empty-reset"
                                class="sd-btn-secondary px-3 py-1.5 text-xs font-medium rounded-lg">
                                Reset filters
                            </button>
                        </div>
                    </td>
                </tr>
            `;
            const resetBtn = document.getElementById('dash-empty-reset');
            if (resetBtn) resetBtn.addEventListener('click', resetFilters);
            return;
        }

        tbody.innerHTML = rows.map((t) => {
            const st = STATUS_META[t.status_key] || { label: t.status_label, pillClass: 'sd-pill--neutral' };
            const pr = PRIORITY_META[t.priority] || PRIORITY_META.unset;
            const href = `${ticketViewBase}${encodeURIComponent(t.id)}`;
            const relTime = formatRelativeTime(t.created_at);
            const exactTime = formatExactDate(t.created_at);

            return `
                <tr class="dash-table-row">
                    <td class="py-3 pl-5 pr-3 whitespace-nowrap align-middle">
                        <a href="${href}" class="dash-ticket-link font-code text-xs font-medium text-[#93B7F6]">
                            ${escapeHtml(t.ticket_code)}
                        </a>
                    </td>
                    <td class="py-3 px-3 max-w-[260px] align-middle">
                        <a href="${href}" class="dash-ticket-link block text-sm font-medium text-[#E6E9EF] truncate">
                            ${escapeHtml(t.title)}
                        </a>
                        <span class="block text-xs text-[#A1AAB7] truncate mt-0.5">
                            ${escapeHtml(t.dept_name)} · ${escapeHtml(t.author_fullname)}
                        </span>
                    </td>
                    <td class="py-3 px-3 whitespace-nowrap align-middle">
                        <span class="sd-pill ${st.pillClass}">
                            <span class="sd-pill-dot"></span>
                            ${escapeHtml(t.status_label)}
                        </span>
                    </td>
                    <td class="py-3 px-3 whitespace-nowrap align-middle">
                        <span class="inline-flex items-center gap-1.5 text-xs font-medium text-[#E6E9EF]">
                            <span class="w-2 h-2 rounded-full ${pr.dotClass}"></span>
                            ${escapeHtml(pr.label)}
                        </span>
                    </td>
                    <td class="py-3 pl-3 pr-5 whitespace-nowrap text-right align-middle">
                        <span class="text-xs text-[#A1AAB7] tabular-nums" title="${escapeHtml(exactTime)}">
                            ${escapeHtml(relTime)}
                        </span>
                    </td>
                </tr>
            `;
        }).join('');
    }

    // ─── Master Render & Async Fetch ──────────────────────────────────────────

    function renderAll(data) {
        currentState.data = data;
        renderKpis(data);
        renderTrendChart(data);
        renderStatusChart(data);
        renderDepartmentChart(data);
        renderPriorityMix(data);
        renderRecentTickets(data);
    }

    function setLoading(isLoading) {
        root.classList.toggle('is-loading', isLoading);
        root.setAttribute('aria-busy', isLoading ? 'true' : 'false');
        const icon = document.getElementById('dash-refresh-icon');
        if (icon) icon.classList.toggle('dash-refresh-spin', isLoading);
    }

    function showError(msg) {
        const banner = document.getElementById('dash-error-banner');
        const text = document.getElementById('dash-error-text');
        if (!banner || !text) return;
        text.textContent = msg;
        banner.classList.remove('hidden');
    }

    function hideError() {
        const banner = document.getElementById('dash-error-banner');
        if (banner) banner.classList.add('hidden');
    }

    async function fetchDashboard() {
        if (!dataEndpoint) return;
        if (activeAbort) activeAbort.abort();
        activeAbort = new AbortController();

        hideError();
        setLoading(true);

        const params = new URLSearchParams();
        params.set('range', currentState.range);
        if (currentState.department) params.set('department', currentState.department);

        try {
            const res = await fetch(`${dataEndpoint}?${params.toString()}`, {
                method: 'GET',
                headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                signal: activeAbort.signal,
            });
            if (!res.ok) {
                const errPayload = await res.json().catch(() => ({}));
                throw new Error(errPayload.error || `Request failed (${res.status})`);
            }
            const payload = await res.json();
            renderAll(payload);
            announce(`Dashboard updated: ${payload.meta.range_label}, ${payload.meta.department_name}, ${payload.kpis.total} tickets.`);
        } catch (err) {
            if (err.name === 'AbortError') return;
            showError(err.message || 'Unable to load latest ticket metrics. Check your connection and try again.');
        } finally {
            setLoading(false);
        }
    }

    function setRangeFilter(range) {
        if (currentState.range === range) return;
        currentState.range = range;
        document.querySelectorAll('[data-range]').forEach((btn) => {
            btn.setAttribute('aria-pressed', btn.dataset.range === range ? 'true' : 'false');
        });
        fetchDashboard();
    }

    function setDepartmentFilter(deptId) {
        currentState.department = deptId;
        const select = document.getElementById('dash-dept-select');
        if (select) select.value = deptId;
        fetchDashboard();
    }

    function resetFilters() {
        currentState.range = 'all';
        currentState.department = '';
        document.querySelectorAll('[data-range]').forEach((btn) => {
            btn.setAttribute('aria-pressed', btn.dataset.range === 'all' ? 'true' : 'false');
        });
        const select = document.getElementById('dash-dept-select');
        if (select) select.value = '';
        fetchDashboard();
    }

    // ─── Event Bindings ───────────────────────────────────────────────────────

    document.querySelectorAll('[data-range]').forEach((btn) => {
        btn.addEventListener('click', () => setRangeFilter(btn.dataset.range));
    });

    const deptSelect = document.getElementById('dash-dept-select');
    if (deptSelect) {
        deptSelect.addEventListener('change', (e) => setDepartmentFilter(e.target.value));
    }

    const clearDeptBtn = document.getElementById('dash-clear-dept');
    if (clearDeptBtn) {
        clearDeptBtn.addEventListener('click', () => setDepartmentFilter(''));
    }

    const refreshBtn = document.getElementById('dash-refresh-btn');
    if (refreshBtn) {
        refreshBtn.addEventListener('click', () => fetchDashboard());
    }

    const retryBtn = document.getElementById('dash-retry-btn');
    if (retryBtn) {
        retryBtn.addEventListener('click', () => fetchDashboard());
    }

    document.querySelectorAll('[data-chart-mode]').forEach((btn) => {
        btn.addEventListener('click', () => {
            const mode = btn.dataset.chartMode;
            if (currentState.chartMode === mode) return;
            currentState.chartMode = mode;
            document.querySelectorAll('[data-chart-mode]').forEach((b) => {
                b.setAttribute('aria-pressed', b.dataset.chartMode === mode ? 'true' : 'false');
            });
            if (currentState.data) renderTrendChart(currentState.data);
        });
    });

    document.querySelectorAll('[data-toggle-series]').forEach((btn) => {
        btn.addEventListener('click', () => {
            const key = btn.dataset.toggleSeries;
            currentState.hiddenSeries[key] = !currentState.hiddenSeries[key];
            btn.setAttribute('aria-pressed', currentState.hiddenSeries[key] ? 'false' : 'true');
            if (trendChart) {
                const dsIdx = key === 'created' ? 0 : 1;
                trendChart.setDatasetVisibility(dsIdx, !currentState.hiddenSeries[key]);
                trendChart.update();
            }
        });
    });

    window.addEventListener('themechange', () => {
        if (currentState.data) {
            renderTrendChart(currentState.data);
            renderStatusChart(currentState.data);
            renderDepartmentChart(currentState.data);
        }
    });

    // ─── Hydrate Initial SSR Payload ──────────────────────────────────────────

    try {
        const initialData = JSON.parse(seedEl.textContent || '{}');
        if (initialData && initialData.meta) {
            currentState.range = initialData.meta.range || 'all';
            currentState.department = initialData.meta.department_id ? String(initialData.meta.department_id) : '';
            renderAll(initialData);
        }
    } catch (err) {
        showError('Failed to initialize dashboard data.');
    }
})();
