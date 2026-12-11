<?php
$parent = '../';
require_once $parent . 'modules/auth.php';
include_once $parent . 'modules/function.php';
include_once $parent . 'assets/modules/nav_bar.php';
include_once $parent . 'assets/modules/sidebar.php';
include_once $parent . 'assets/modules/link_list.php';
include_once $parent . 'assets/modules/script_list.php';
require_login();
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <title>Attendance Report · WorkSync</title>
    <?php app_favicon(); ?>

    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css" />

    <style>
        body {
            font-family: 'Outfit', sans-serif;
        }

        .main-body {
            max-height: calc(100vh - 4rem);
            overflow-y: auto;
        }

        .card {
            background: #ffffff;
            border: 1px solid rgba(226, 232, 240, 0.9);
            border-radius: 1rem;
            box-shadow: 0 1px 3px 0 rgba(0, 0, 0, 0.05);
        }

        .mono {
            font-variant-numeric: tabular-nums;
            font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, "Liberation Mono", "Courier New", monospace;
        }

        .input {
            border: 1px solid #e2e8f0;
            border-radius: 0.625rem;
            padding: 0.5rem 0.75rem;
            transition: all 0.2s;
        }

        .input:focus {
            outline: none;
            border-color: #6366f1;
            box-shadow: 0 0 0 3px rgba(99, 102, 241, 0.12);
        }

        .preset-btn {
            padding: 0.35rem 0.75rem;
            border-radius: 0.5rem;
            font-size: 0.75rem;
            font-weight: 600;
            background: #f1f5f9;
            color: #475569;
            border: 1px solid #e2e8f0;
            transition: all 0.15s;
        }

        .preset-btn:hover {
            background: #e2e8f0;
            color: #1e293b;
        }

        .preset-btn.active {
            background: #4f46e5;
            color: #ffffff;
            border-color: #4f46e5;
        }

        /* Sticky Left Column for Table */
        .sticky-col {
            position: sticky;
            left: 0;
            z-index: 20;
            background-color: #ffffff;
            box-shadow: 3px 0 6px -2px rgba(0, 0, 0, 0.06);
        }

        th.sticky-col {
            z-index: 30;
            background-color: #f8fafc;
        }

        thead.sticky-header th {
            position: sticky;
            top: 0;
            z-index: 25;
        }

        .subtle-scroll::-webkit-scrollbar {
            height: 8px;
            width: 8px;
        }

        .subtle-scroll::-webkit-scrollbar-track {
            background: #f1f5f9;
            border-radius: 999px;
        }

        .subtle-scroll::-webkit-scrollbar-thumb {
            background: #cbd5e1;
            border-radius: 999px;
        }

        .subtle-scroll::-webkit-scrollbar-thumb:hover {
            background: #94a3b8;
        }

        @media print {
            .no-print { display: none !important; }
            body { background: #ffffff !important; color: #000000 !important; }
            .main-body { max-height: none !important; overflow: visible !important; }
            .card { border: none !important; box-shadow: none !important; }
            table { width: 100% !important; border-collapse: collapse !important; }
            th, td { border: 1px solid #cbd5e1 !important; padding: 4px 6px !important; }
            .sticky-col { position: static !important; box-shadow: none !important; }
            .print-only { display: block !important; }
        }

        .print-only { display: none; }
    </style>
</head>

<body class="bg-slate-50/70 text-slate-800 antialiased">
    <div class="min-h-screen w-full flex">
        <div class="no-print">
            <?php sidebar('report_days'); ?>
        </div>
        <div class="flex-1 flex flex-col min-w-0">
            <div class="no-print">
                <?php navbar(); ?>
            </div>

            <main class="flex-1 main-body">
                <div class="mx-auto max-w-7xl px-4 md:px-8 py-6 space-y-6">

                    <!-- Header -->
                    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 pb-2 border-b border-slate-200/80">
                        <div class="flex items-center gap-3">
                            <div class="w-12 h-12 rounded-2xl bg-indigo-50 border border-indigo-100 text-indigo-600 flex items-center justify-center text-xl shadow-xs shrink-0">
                                <i class="fa-solid fa-chart-column"></i>
                            </div>
                            <div>
                                <div class="flex items-center gap-2">
                                    <h1 class="text-2xl font-bold tracking-tight text-slate-900">Attendance Report</h1>
                                    <span id="tzLabel" class="text-xs px-2.5 py-0.5 rounded-full bg-slate-100 text-slate-600 font-semibold border border-slate-200/80 inline-flex items-center gap-1.5">
                                        <i class="fa-solid fa-earth-americas text-indigo-500 text-[10px]"></i> Timezone: —
                                    </span>
                                </div>
                                <p class="text-xs md:text-sm text-slate-500">
                                    Multi-day attendance matrix with breakdown of Time In, Breaks, Time Out, Hours, Late, and Undertime.
                                </p>
                            </div>
                        </div>

                        <!-- Action Controls -->
                        <div class="flex items-center gap-2 no-print">
                            <button id="btnCSV" type="button" class="px-3.5 py-2 rounded-xl text-xs font-bold bg-white border border-slate-200 text-slate-700 hover:bg-slate-50 hover:border-slate-300 shadow-xs inline-flex items-center gap-2 transition-all">
                                <i class="fa-solid fa-file-csv text-emerald-600 text-sm"></i> Export CSV
                            </button>
                            <button type="button" onclick="window.print()" class="px-3.5 py-2 rounded-xl text-xs font-bold bg-white border border-slate-200 text-slate-700 hover:bg-slate-50 hover:border-slate-300 shadow-xs inline-flex items-center gap-2 transition-all">
                                <i class="fa-solid fa-print text-indigo-600 text-sm"></i> Print
                            </button>
                            <a href="attendance_report_today.php" class="px-3.5 py-2 rounded-xl text-xs font-bold bg-indigo-50 border border-indigo-100 text-indigo-700 hover:bg-indigo-100 shadow-xs inline-flex items-center gap-2 transition-all">
                                <i class="fa-solid fa-calendar-day"></i> Today's Report
                            </a>
                        </div>
                    </div>

                    <!-- Print Title Header (Visible only on print) -->
                    <div class="print-only text-center mb-6">
                        <h2 class="text-2xl font-bold">WorkSync · Attendance Range Report</h2>
                        <p class="text-xs text-slate-500 mt-1" id="printReportMeta">Generated on: <?= date('F j, Y, g:i a') ?></p>
                    </div>

                    <!-- KPI Statistics Row -->
                    <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-6 gap-3 no-print">
                        <div class="card p-3.5 bg-white border-l-4 border-l-emerald-500">
                            <p class="text-[10px] font-bold text-slate-400 uppercase tracking-wider">Present</p>
                            <h3 id="kpiPresent" class="text-2xl font-bold text-slate-900 mono mt-0.5">0</h3>
                            <p class="text-[10px] text-emerald-600 font-semibold mt-0.5">Logged in</p>
                        </div>
                        <div class="card p-3.5 bg-white border-l-4 border-l-indigo-500">
                            <p class="text-[10px] font-bold text-slate-400 uppercase tracking-wider">Total Worked</p>
                            <h3 id="kpiTotal" class="text-2xl font-bold text-slate-900 mono mt-0.5">00:00:00</h3>
                            <p class="text-[10px] text-slate-500 mt-0.5">Cumulative hours</p>
                        </div>
                        <div class="card p-3.5 bg-white border-l-4 border-l-sky-500">
                            <p class="text-[10px] font-bold text-slate-400 uppercase tracking-wider">Average Worked</p>
                            <h3 id="kpiAvg" class="text-2xl font-bold text-slate-900 mono mt-0.5">00:00:00</h3>
                            <p class="text-[10px] text-slate-500 mt-0.5">Per record</p>
                        </div>
                        <div class="card p-3.5 bg-white border-l-4 border-l-amber-500">
                            <p class="text-[10px] font-bold text-slate-400 uppercase tracking-wider">Total Late</p>
                            <h3 id="kpiLate" class="text-2xl font-bold text-slate-900 mono mt-0.5">00:00:00</h3>
                            <p class="text-[10px] text-amber-600 font-semibold mt-0.5">Tardiness accrued</p>
                        </div>
                        <div class="card p-3.5 bg-white border-l-4 border-l-rose-500">
                            <p class="text-[10px] font-bold text-slate-400 uppercase tracking-wider">Undertime</p>
                            <h3 id="kpiUndertime" class="text-2xl font-bold text-slate-900 mono mt-0.5">00:00:00</h3>
                            <p class="text-[10px] text-slate-500 mt-0.5">Early departures</p>
                        </div>
                        <div class="card p-3.5 bg-white border-l-4 border-l-slate-400">
                            <p class="text-[10px] font-bold text-slate-400 uppercase tracking-wider">Total Break</p>
                            <h3 id="kpiBreak" class="text-2xl font-bold text-slate-900 mono mt-0.5">00:00:00</h3>
                            <p class="text-[10px] text-slate-500 mt-0.5">Break durations</p>
                        </div>
                    </div>

                    <!-- Filter Card -->
                    <div class="card p-4 bg-white space-y-3 no-print">
                        <!-- Date Presets & Capture Source Filter -->
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <div class="flex items-center gap-1.5 flex-wrap">
                                <span class="text-xs font-bold text-slate-400 uppercase mr-1">Presets:</span>
                                <button type="button" class="preset-btn active" onclick="applyPreset('today', this)">Today</button>
                                <button type="button" class="preset-btn" onclick="applyPreset('yesterday', this)">Yesterday</button>
                                <button type="button" class="preset-btn" onclick="applyPreset('this_week', this)">This Week</button>
                                <button type="button" class="preset-btn" onclick="applyPreset('last_7_days', this)">Last 7 Days</button>
                                <button type="button" class="preset-btn" onclick="applyPreset('this_month', this)">This Month</button>
                                <button type="button" class="preset-btn" onclick="applyPreset('last_month', this)">Last Month</button>
                            </div>
                            <div class="flex items-center gap-2 text-xs">
                                <label for="sourceSelect" class="text-[11px] font-bold text-slate-500 uppercase tracking-wider">Source:</label>
                                <select id="sourceSelect" class="input py-1 px-2.5 text-xs bg-slate-50/50 font-medium">
                                    <option value="">All Sources</option>
                                    <option value="web">Web</option>
                                    <option value="web_geotag">Web (Geotag)</option>
                                    <option value="face_recognition">Face Recognition</option>
                                </select>
                            </div>
                        </div>

                        <!-- Form Controls -->
                        <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-12 gap-3 pt-2 border-t border-slate-100 text-xs">
                            <div class="md:col-span-4">
                                <label class="block text-[11px] font-bold text-slate-500 uppercase tracking-wider mb-1">Employee Search</label>
                                <div class="relative">
                                    <i class="fa fa-search absolute left-3 top-1/2 -translate-y-1/2 text-slate-400 text-xs"></i>
                                    <input id="nameInput" type="text" placeholder="Search by name or username..." 
                                           class="input pl-9 pr-3 py-1.5 text-xs w-full bg-slate-50/50 hover:bg-white focus:bg-white font-medium" />
                                </div>
                            </div>
                            <div class="md:col-span-2">
                                <label class="block text-[11px] font-bold text-slate-500 uppercase tracking-wider mb-1">From Date</label>
                                <input id="fromInput" type="date" class="input w-full py-1.5 text-xs bg-slate-50/50 font-medium" />
                            </div>
                            <div class="md:col-span-2">
                                <label class="block text-[11px] font-bold text-slate-500 uppercase tracking-wider mb-1">To Date</label>
                                <input id="toInput" type="date" class="input w-full py-1.5 text-xs bg-slate-50/50 font-medium" />
                            </div>
                            <div class="md:col-span-2">
                                <label class="block text-[11px] font-bold text-slate-500 uppercase tracking-wider mb-1">Timezone</label>
                                <select id="tzSelect" class="input w-full py-1.5 text-xs bg-slate-50/50 font-medium">
                                    <option value="America/Chicago">America/Chicago (US)</option>
                                    <option value="Asia/Manila">Asia/Manila (PH)</option>
                                </select>
                            </div>
                            <div class="md:col-span-2 flex items-end">
                                <button id="btnRefresh" type="button" class="w-full py-2 px-3 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white font-bold text-xs shadow-xs inline-flex items-center justify-center gap-1.5 transition-all">
                                    <i class="fa-solid fa-rotate"></i> Apply Filter
                                </button>
                            </div>
                        </div>
                    </div>

                    <!-- Pivot Data Table Card -->
                    <div class="card overflow-hidden bg-white">
                        <div class="p-4 border-b border-slate-100 flex flex-col sm:flex-row sm:items-center justify-between gap-2 no-print">
                            <div class="flex items-center gap-2">
                                <h2 class="text-sm font-bold text-slate-800">Attendance Matrix</h2>
                                <span id="summaryDate" class="text-xs px-2.5 py-0.5 rounded-full bg-slate-100 text-slate-600 font-semibold border border-slate-200/80">
                                    —
                                </span>
                            </div>
                            <p class="text-[11px] text-slate-400 flex items-center gap-1">
                                <i class="fa fa-info-circle text-indigo-400"></i> The employee column stays pinned while scrolling horizontally through dates.
                            </p>
                        </div>

                        <div class="overflow-x-auto subtle-scroll">
                            <table class="min-w-full text-xs text-left border-collapse">
                                <thead id="tblHead" class="sticky-header text-[11px] font-bold uppercase tracking-wider text-slate-600 bg-slate-50">
                                    <tr class="border-b border-slate-200">
                                        <th class="py-3 px-4 sticky-col">Employee</th>
                                    </tr>
                                </thead>
                                <tbody id="tblBody" class="divide-y divide-slate-100 text-slate-700">
                                    <tr>
                                        <td class="py-12 px-4 text-center text-slate-400">
                                            <i class="fa fa-spinner fa-spin text-xl mb-2 block text-indigo-500"></i>
                                            Loading attendance data...
                                        </td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                    </div>

                </div>
            </main>
        </div>
    </div>

    <?= script_list() ?>
    <script>
        const API = '../api/attendance_report_days.php';

        const nameInput = document.getElementById('nameInput');
        const fromInput = document.getElementById('fromInput');
        const toInput = document.getElementById('toInput');
        const tzSelect = document.getElementById('tzSelect');
        const sourceSelect = document.getElementById('sourceSelect');
        const btnRefresh = document.getElementById('btnRefresh');
        const btnCSV = document.getElementById('btnCSV');

        const tzLabel = document.getElementById('tzLabel');
        const summaryDate = document.getElementById('summaryDate');
        const headEl = document.getElementById('tblHead');
        const bodyEl = document.getElementById('tblBody');

        const kpiPresent = document.getElementById('kpiPresent');
        const kpiTotal = document.getElementById('kpiTotal');
        const kpiAvg = document.getElementById('kpiAvg');
        const kpiLate = document.getElementById('kpiLate');
        const kpiUndertime = document.getElementById('kpiUndertime');
        const kpiBreak = document.getElementById('kpiBreak');

        function pad(n) {
            return String(n).padStart(2, '0');
        }

        function hms(sec) {
            const h = Math.floor(sec / 3600),
                m = Math.floor((sec % 3600) / 60),
                s = sec % 60;
            return `${pad(h)}:${pad(m)}:${pad(s)}`;
        }

        function fmtDateTZ(y_m_d, tz) {
            if (!y_m_d) return '—';
            const [y, m, d] = y_m_d.split('-').map(Number);
            const dt = new Date(Date.UTC(y, m - 1, d, 12, 0, 0));
            const formatted = new Intl.DateTimeFormat(undefined, {
                month: 'short',
                day: '2-digit',
                weekday: 'short',
                timeZone: tz
            }).format(dt);
            return formatted;
        }

        function fmtRangeTZ(from, to, tz) {
            if (!from || !to) return '—';
            const labelFrom = fmtDateTZ(from, tz);
            const labelTo = fmtDateTZ(to, tz);
            if (from === to) return labelFrom;
            return `${labelFrom} → ${labelTo}`;
        }

        function fmtTimeTZ(epochSec, tz) {
            if (!epochSec) return '—';
            return new Intl.DateTimeFormat(undefined, {
                hour: 'numeric',
                minute: '2-digit',
                hour12: true,
                timeZone: tz
            }).format(new Date(epochSec * 1000));
        }

        function escapeHtml(s) {
            return (s ?? '').toString().replace(/[&<>"']/g, m => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#039;' }[m]));
        }

        function renderSourceBadge(rec, userId, workDate, employeeName) {
            const src = rec.attendance_source || '';
            if (src === 'face_recognition') {
                return `<button type="button" data-face-capture-user="${escapeHtml(userId)}" data-face-capture-date="${escapeHtml(workDate)}" data-face-capture-name="${escapeHtml(employeeName || '')}" class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[10px] font-bold bg-violet-50 text-violet-700 border border-violet-200 hover:bg-violet-100 hover:border-violet-300 cursor-pointer whitespace-nowrap transition" title="Click to view captured face photo(s)"><i class="fa-solid fa-camera text-[9px]"></i> Face Recognition <i class="fa-regular fa-eye text-[9px] opacity-75"></i></button>`;
            }
            if (src === 'web_geotag') {
                const locTitle = rec.time_in_address || (rec.time_in_lat != null && rec.time_in_lng != null ? `${rec.time_in_lat}, ${rec.time_in_lng}` : 'Geotagged Web Punch');
                const badge = `<span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[10px] font-bold bg-emerald-50 text-emerald-700 border border-emerald-200 whitespace-nowrap" title="${escapeHtml(locTitle)}"><i class="fa-solid fa-location-dot text-[9px]"></i> Web (Geotag)</span>`;
                if (rec.time_in_lat != null && rec.time_in_lng != null) {
                    return `<a href="https://www.google.com/maps?q=${encodeURIComponent(rec.time_in_lat)},${encodeURIComponent(rec.time_in_lng)}" target="_blank" rel="noopener noreferrer" class="hover:opacity-80 transition-opacity">${badge}</a>`;
                }
                return badge;
            }
            if (src === 'web') {
                return `<span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[10px] font-bold bg-sky-50 text-sky-700 border border-sky-200 whitespace-nowrap" title="Clocked via Web Portal"><i class="fa-solid fa-globe text-[9px]"></i> Web</span>`;
            }
            return `<span class="text-slate-300">—</span>`;
        }

        const today = new Date();
        const formatDate = (d) => {
            const y = d.getFullYear();
            const m = String(d.getMonth() + 1).padStart(2, '0');
            const day = String(d.getDate()).padStart(2, '0');
            return `${y}-${m}-${day}`;
        };

        const todayStr = formatDate(today);
        fromInput.value = todayStr;
        toInput.value = todayStr;
        tzSelect.value = 'America/Chicago';

        function applyPreset(preset, btn) {
            document.querySelectorAll('.preset-btn').forEach(b => b.classList.remove('active'));
            if (btn) btn.classList.add('active');

            const now = new Date();
            const y = now.getFullYear();
            const m = now.getMonth();

            if (preset === 'today') {
                fromInput.value = formatDate(now);
                toInput.value = formatDate(now);
            } else if (preset === 'yesterday') {
                const yDate = new Date(now);
                yDate.setDate(yDate.getDate() - 1);
                fromInput.value = formatDate(yDate);
                toInput.value = formatDate(yDate);
            } else if (preset === 'this_week') {
                const day = now.getDay();
                const diffToMonday = now.getDate() - day + (day === 0 ? -6 : 1);
                const monday = new Date(now.setDate(diffToMonday));
                const sunday = new Date(monday);
                sunday.setDate(monday.getDate() + 6);
                fromInput.value = formatDate(monday);
                toInput.value = formatDate(sunday);
            } else if (preset === 'last_7_days') {
                const past7 = new Date(now);
                past7.setDate(past7.getDate() - 6);
                fromInput.value = formatDate(past7);
                toInput.value = formatDate(new Date());
            } else if (preset === 'this_month') {
                const firstDay = new Date(y, m, 1);
                const lastDay = new Date(y, m + 1, 0);
                fromInput.value = formatDate(firstDay);
                toInput.value = formatDate(lastDay);
            } else if (preset === 'last_month') {
                const firstDay = new Date(y, m - 1, 1);
                const lastDay = new Date(y, m, 0);
                fromInput.value = formatDate(firstDay);
                toInput.value = formatDate(lastDay);
            }

            loadReport();
        }

        async function loadReport() {
            const from = fromInput.value || todayStr;
            const to = toInput.value || from;
            const tz = tzSelect.value || 'America/Chicago';
            const name = (nameInput.value || '').trim();
            const source = sourceSelect ? sourceSelect.value : '';

            bodyEl.innerHTML = `
                <tr>
                    <td colspan="100" class="py-12 px-4 text-center text-slate-400">
                        <i class="fa fa-spinner fa-spin text-xl mb-2 block text-indigo-500"></i>
                        Loading attendance matrix...
                    </td>
                </tr>
            `;

            headEl.innerHTML = `
                <tr class="text-left text-slate-600 border-b border-slate-200">
                    <th class="py-3 px-4 sticky-col">Employee</th>
                </tr>
            `;

            btnRefresh.disabled = true;
            btnRefresh.innerHTML = '<i class="fa fa-spinner fa-spin"></i> Filtering...';

            const params = new URLSearchParams();
            params.set('from', from);
            params.set('to', to);
            params.set('tz', tz);
            if (name !== '') {
                params.set('user', name);
            }
            if (source !== '') {
                params.set('source', source);
            }

            try {
                const url = `${API}?${params.toString()}`;
                const res = await fetch(url, { cache: 'no-store' });
                const json = await res.json();

                if (!json.success) {
                    bodyEl.innerHTML = `
                        <tr>
                            <td colspan="100" class="py-10 px-4 text-center text-rose-600 font-semibold text-sm">
                                <i class="fa fa-triangle-exclamation mr-1.5"></i> ${escapeHtml(json.error || 'Failed to load report')}
                            </td>
                        </tr>
                    `;
                    tzLabel.innerHTML = `<i class="fa fa-triangle-exclamation mr-1 text-amber-500"></i> Error`;
                    return;
                }

                const data = json.data;
                const tzName = data.tz_name;
                const fromDate = data.from_date;
                const toDate = data.to_date;
                const dateList = Array.isArray(data.date_list) ? data.date_list : [];

                tzLabel.innerHTML = `
                    <i class="fa-solid fa-earth-americas text-indigo-500 text-[10px]"></i> Timezone: ${escapeHtml(tzName)}
                `;
                summaryDate.textContent = `${fmtRangeTZ(fromDate, toDate, tzName)}`;

                kpiPresent.textContent = data.present_count ?? 0;
                kpiTotal.textContent = hms(data.total_worked ?? 0);
                kpiAvg.textContent = hms(data.avg_worked ?? 0);
                kpiLate.textContent = hms(data.total_late ?? 0);
                kpiUndertime.textContent = hms(data.total_undertime ?? 0);
                kpiBreak.textContent = hms(data.total_break ?? 0);

                const items = Array.isArray(data.items) ? data.items : [];
                if (!items.length || !dateList.length) {
                    bodyEl.innerHTML = `
                        <tr>
                            <td colspan="100" class="py-12 px-4 text-center">
                                <div class="w-12 h-12 rounded-full bg-slate-100 text-slate-400 flex items-center justify-center mx-auto mb-2 text-lg">
                                    <i class="fa-regular fa-calendar-xmark"></i>
                                </div>
                                <p class="text-sm font-semibold text-slate-700">No attendance records found</p>
                                <p class="text-xs text-slate-400 mt-0.5">Try selecting a different date range or adjusting your employee search filter.</p>
                            </td>
                        </tr>
                    `;
                    return;
                }

                // Build user map: { user_id: { user_name, username, dates: {date: record} } }
                const userMap = new Map();
                for (const it of items) {
                    const key = it.user_id || 0;
                    if (!userMap.has(key)) {
                        userMap.set(key, {
                            user_id: key,
                            user_name: it.user_name || `User #${key}`,
                            username: it.username || '',
                            dates: {}
                        });
                    }
                    const row = userMap.get(key);
                    if (it.work_date) {
                        row.dates[it.work_date] = it;
                    }
                }

                const users = Array.from(userMap.values()).sort((a, b) =>
                    (a.user_name || '').localeCompare(b.user_name || '')
                );

                // HEADER: 2 rows with styled date banner tags
                const firstRowDates = dateList.map(d => `
                    <th colspan="8" class="py-2.5 px-3 bg-slate-100/80 whitespace-nowrap text-center text-xs font-bold text-slate-800 border-l border-slate-200">
                        <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-lg bg-white shadow-2xs border border-slate-200/80">
                            <i class="fa-regular fa-calendar text-indigo-500 text-[11px]"></i> ${fmtDateTZ(d, tzName)}
                        </span>
                    </th>
                `).join('');

                const secondRowMetrics = dateList.map(() => `
                    <th class="py-2 px-2.5 bg-slate-50 whitespace-nowrap text-center text-[10px] font-bold text-slate-500 uppercase tracking-wider border-l border-slate-200">Time In</th>
                    <th class="py-2 px-2.5 bg-slate-50 whitespace-nowrap text-center text-[10px] font-bold text-slate-500 uppercase tracking-wider border-l border-slate-200">Break In</th>
                    <th class="py-2 px-2.5 bg-slate-50 whitespace-nowrap text-center text-[10px] font-bold text-slate-500 uppercase tracking-wider border-l border-slate-200">Break Out</th>
                    <th class="py-2 px-2.5 bg-slate-50 whitespace-nowrap text-center text-[10px] font-bold text-slate-500 uppercase tracking-wider border-l border-slate-200">Time Out</th>
                    <th class="py-2 px-2.5 bg-slate-50 whitespace-nowrap text-center text-[10px] font-bold text-slate-500 uppercase tracking-wider border-l border-slate-200">Source</th>
                    <th class="py-2 px-2.5 bg-slate-50 whitespace-nowrap text-center text-[10px] font-bold text-slate-500 uppercase tracking-wider border-l border-slate-200">Worked</th>
                    <th class="py-2 px-2.5 bg-slate-50 whitespace-nowrap text-center text-[10px] font-bold text-slate-500 uppercase tracking-wider border-l border-slate-200">Late</th>
                    <th class="py-2 px-2.5 bg-slate-50 whitespace-nowrap text-center text-[10px] font-bold text-slate-500 uppercase tracking-wider border-l border-slate-200">Break</th>
                `).join('');

                headEl.innerHTML = `
                    <tr class="text-left text-slate-700 border-b border-slate-200">
                        <th rowspan="2" class="py-3 px-4 sticky-col border-r border-slate-200 text-xs font-bold uppercase tracking-wider bg-slate-50">
                            Employee Name
                        </th>
                        ${firstRowDates}
                    </tr>
                    <tr class="text-left text-slate-600 border-b border-slate-200">
                        ${secondRowMetrics}
                    </tr>
                `;

                // BODY rows
                let rowsHtml = '';
                let rowIndex = 0;

                for (const u of users) {
                    let cells = '';
                    const initials = (u.user_name || 'U').split(' ').map(n => n[0]).join('').substring(0, 2).toUpperCase();

                    for (const d of dateList) {
                        const rec = u.dates[d];

                        if (rec) {
                            const ti = fmtTimeTZ(rec.time_in_ts, tzName);
                            const bi = fmtTimeTZ(rec.break_in_ts, tzName);
                            const bo = fmtTimeTZ(rec.break_out_ts, tzName);
                            const toTs = fmtTimeTZ(rec.time_out_ts, tzName);

                            const worked = rec.worked_hms || hms(rec.worked_sec || 0);
                            const late = rec.late_hms || '00:00:00';
                            const brk = rec.break_hms || hms(rec.break_sec || 0);

                            const isLate = (rec.late_sec || 0) > 0;
                            const hasWorked = (rec.worked_sec || 0) > 0;

                            cells += `
                                <td class="py-2.5 px-2 text-center mono text-xs border-l border-slate-100 ${ti !== '—' ? 'font-semibold text-slate-800' : 'text-slate-300'}">${ti}</td>
                                <td class="py-2.5 px-2 text-center mono text-xs border-l border-slate-100 ${bi !== '—' ? 'text-slate-600' : 'text-slate-300'}">${bi}</td>
                                <td class="py-2.5 px-2 text-center mono text-xs border-l border-slate-100 ${bo !== '—' ? 'text-slate-600' : 'text-slate-300'}">${bo}</td>
                                <td class="py-2.5 px-2 text-center mono text-xs border-l border-slate-100 ${toTs !== '—' ? 'font-semibold text-slate-800' : 'text-slate-300'}">${toTs}</td>
                                <td class="py-2.5 px-2 text-center text-xs border-l border-slate-100">${renderSourceBadge(rec, u.user_id, d, u.user_name)}</td>
                                <td class="py-2.5 px-2 text-center mono text-xs border-l border-slate-100 ${hasWorked ? 'font-bold text-indigo-700' : 'text-slate-400'}">${worked}</td>
                                <td class="py-2.5 px-2 text-center mono text-xs border-l border-slate-100">
                                    ${isLate ? `<span class="px-1.5 py-0.5 rounded bg-amber-50 text-amber-700 font-bold border border-amber-200/60">${late}</span>` : `<span class="text-slate-400">${late}</span>`}
                                </td>
                                <td class="py-2.5 px-2 text-center mono text-xs border-l border-slate-100 text-slate-600">${brk}</td>
                            `;
                        } else {
                            // Empty group for this date
                            cells += `
                                <td class="py-2.5 px-2 text-center text-slate-300 border-l border-slate-100">—</td>
                                <td class="py-2.5 px-2 text-center text-slate-300 border-l border-slate-100">—</td>
                                <td class="py-2.5 px-2 text-center text-slate-300 border-l border-slate-100">—</td>
                                <td class="py-2.5 px-2 text-center text-slate-300 border-l border-slate-100">—</td>
                                <td class="py-2.5 px-2 text-center text-slate-300 border-l border-slate-100">—</td>
                                <td class="py-2.5 px-2 text-center text-slate-300 border-l border-slate-100">—</td>
                                <td class="py-2.5 px-2 text-center text-slate-300 border-l border-slate-100">—</td>
                                <td class="py-2.5 px-2 text-center text-slate-300 border-l border-slate-100">—</td>
                            `;
                        }
                    }

                    const rowBg = rowIndex % 2 === 0 ? 'bg-white' : 'bg-slate-50/50';
                    rowsHtml += `
                        <tr class="${rowBg} hover:bg-indigo-50/40 transition-colors border-b border-slate-100">
                            <td class="py-3 px-4 sticky-col border-r border-slate-200 whitespace-nowrap">
                                <div class="flex items-center gap-2.5">
                                    <div class="w-8 h-8 rounded-full bg-indigo-100 text-indigo-700 font-bold flex items-center justify-center text-xs shrink-0 shadow-2xs">
                                        ${escapeHtml(initials)}
                                    </div>
                                    <div>
                                        <div class="font-bold text-slate-800 leading-tight">
                                            ${escapeHtml(u.user_name)}
                                        </div>
                                        ${u.username ? `<div class="text-[11px] text-slate-400 font-normal">@${escapeHtml(u.username)}</div>` : ''}
                                    </div>
                                </div>
                            </td>
                            ${cells}
                        </tr>
                    `;
                    rowIndex++;
                }

                bodyEl.innerHTML = rowsHtml;
            } catch (err) {
                bodyEl.innerHTML = `
                    <tr>
                        <td colspan="100" class="py-10 px-4 text-center text-rose-600 font-semibold text-sm">
                            <i class="fa fa-triangle-exclamation mr-1.5"></i> ${escapeHtml(err.message)}
                        </td>
                    </tr>
                `;
            } finally {
                btnRefresh.disabled = false;
                btnRefresh.innerHTML = '<i class="fa-solid fa-rotate"></i> Apply Filter';
            }
        }

        btnRefresh.addEventListener('click', () => {
            loadReport().catch(err => alert(err.message));
        });

        nameInput.addEventListener('keydown', (e) => {
            if (e.key === 'Enter') {
                loadReport().catch(err => alert(err.message));
            }
        });

        if (sourceSelect) {
            sourceSelect.addEventListener('change', () => {
                loadReport().catch(err => alert(err.message));
            });
        }

        btnCSV.addEventListener('click', () => {
            const from = fromInput.value || todayStr;
            const to = toInput.value || from;
            const tz = tzSelect.value || 'America/Chicago';
            const name = (nameInput.value || '').trim();
            const source = sourceSelect ? sourceSelect.value : '';

            const params = new URLSearchParams();
            params.set('from', from);
            params.set('to', to);
            params.set('tz', tz);
            params.set('format', 'csv');
            if (name !== '') {
                params.set('user', name);
            }
            if (source !== '') {
                params.set('source', source);
            }

            const href = `${API}?${params.toString()}`;
            window.location.href = href;
        });

        // Initial load with today's date
        loadReport().catch(err => alert(err.message));
    </script>
    <script src="../assets/js/face_capture_viewer.js"></script>
</body>

</html>
