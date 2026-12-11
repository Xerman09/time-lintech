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
    <title>Today's Attendance Report · WorkSync</title>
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

        @media print {
            .no-print { display: none !important; }
            body { background: #ffffff !important; color: #000000 !important; }
            .main-body { max-height: none !important; overflow: visible !important; }
            .card { border: none !important; box-shadow: none !important; }
            table { width: 100% !important; border-collapse: collapse !important; }
            th, td { border: 1px solid #cbd5e1 !important; padding: 6px 8px !important; }
            .print-only { display: block !important; }
        }

        .print-only { display: none; }
    </style>
</head>

<body class="bg-slate-50/70 text-slate-800 antialiased">
    <div class="min-h-screen w-full flex">
        <div class="no-print">
            <?php sidebar('report_today'); ?>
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
                                <i class="fa-solid fa-calendar-day"></i>
                            </div>
                            <div>
                                <div class="flex items-center gap-2">
                                    <h1 class="text-2xl font-bold tracking-tight text-slate-900">Today's Attendance Report</h1>
                                    <span id="tzLabel" class="text-xs px-2.5 py-0.5 rounded-full bg-slate-100 text-slate-600 font-semibold border border-slate-200/80 inline-flex items-center gap-1.5">
                                        <i class="fa-solid fa-earth-americas text-indigo-500 text-[10px]"></i> Timezone: —
                                    </span>
                                </div>
                                <p class="text-xs md:text-sm text-slate-500">
                                    Daily attendance activity, real-time punch timestamps, and cumulative worked hours.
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
                            <a href="attendance_report_days.php" class="px-3.5 py-2 rounded-xl text-xs font-bold bg-indigo-50 border border-indigo-100 text-indigo-700 hover:bg-indigo-100 shadow-xs inline-flex items-center gap-2 transition-all">
                                <i class="fa-solid fa-chart-column"></i> Range Report
                            </a>
                        </div>
                    </div>

                    <!-- Print Title Header (Visible only on print) -->
                    <div class="print-only text-center mb-6">
                        <h2 class="text-2xl font-bold">WorkSync · Daily Attendance Report</h2>
                        <p class="text-xs text-slate-500 mt-1" id="printReportMeta">Generated on: <?= date('F j, Y, g:i a') ?></p>
                    </div>

                    <!-- KPI Statistics Row -->
                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 no-print">
                        <div class="card p-4 bg-white border-l-4 border-l-emerald-500">
                            <div class="flex items-center justify-between">
                                <div>
                                    <p class="text-[11px] font-bold text-slate-400 uppercase tracking-wider">Present Today</p>
                                    <h3 id="kpiPresent" class="text-3xl font-bold text-slate-900 mono mt-1">0</h3>
                                </div>
                                <div class="w-11 h-11 rounded-xl bg-emerald-50 text-emerald-600 flex items-center justify-center text-lg">
                                    <i class="fa-solid fa-user-check"></i>
                                </div>
                            </div>
                            <p class="text-xs text-emerald-600 font-semibold mt-2">Active punch-ins</p>
                        </div>

                        <div class="card p-4 bg-white border-l-4 border-l-indigo-500">
                            <div class="flex items-center justify-between">
                                <div>
                                    <p class="text-[11px] font-bold text-slate-400 uppercase tracking-wider">Total Worked Time</p>
                                    <h3 id="kpiTotal" class="text-3xl font-bold text-slate-900 mono mt-1">00:00:00</h3>
                                </div>
                                <div class="w-11 h-11 rounded-xl bg-indigo-50 text-indigo-600 flex items-center justify-center text-lg">
                                    <i class="fa-solid fa-business-time"></i>
                                </div>
                            </div>
                            <p class="text-xs text-slate-500 mt-2">Cumulative workforce hours</p>
                        </div>

                        <div class="card p-4 bg-white border-l-4 border-l-sky-500">
                            <div class="flex items-center justify-between">
                                <div>
                                    <p class="text-[11px] font-bold text-slate-400 uppercase tracking-wider">Average Worked Time</p>
                                    <h3 id="kpiAvg" class="text-3xl font-bold text-slate-900 mono mt-1">00:00:00</h3>
                                </div>
                                <div class="w-11 h-11 rounded-xl bg-sky-50 text-sky-600 flex items-center justify-center text-lg">
                                    <i class="fa-solid fa-chart-line"></i>
                                </div>
                            </div>
                            <p class="text-xs text-slate-500 mt-2">Per present employee</p>
                        </div>
                    </div>

                    <!-- Filter Bar -->
                    <div class="card p-4 bg-white no-print">
                        <div class="flex flex-col sm:flex-row sm:items-end justify-between gap-3 text-xs">
                            <div class="flex flex-col sm:flex-row sm:items-end gap-3 flex-1">
                                <div>
                                    <label class="block text-[11px] font-bold text-slate-500 uppercase tracking-wider mb-1">Report Date</label>
                                    <input id="dateInput" type="date" class="input w-44 py-1.5 text-xs bg-slate-50/50 font-medium" />
                                </div>
                                <div>
                                    <label class="block text-[11px] font-bold text-slate-500 uppercase tracking-wider mb-1">Timezone</label>
                                    <select id="tzSelect" class="input w-52 py-1.5 text-xs bg-slate-50/50 font-medium">
                                        <option value="America/Chicago">America/Chicago (Illinois)</option>
                                        <option value="Asia/Manila">Asia/Manila (Philippines)</option>
                                    </select>
                                </div>
                                <div>
                                    <label class="block text-[11px] font-bold text-slate-500 uppercase tracking-wider mb-1">Source</label>
                                    <select id="sourceSelect" class="input w-44 py-1.5 text-xs bg-slate-50/50 font-medium">
                                        <option value="">All Sources</option>
                                        <option value="web">Web</option>
                                        <option value="web_geotag">Web (Geotag)</option>
                                        <option value="face_recognition">Face Recognition</option>
                                    </select>
                                </div>
                                <button id="btnRefresh" type="button" class="py-2 px-4 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white font-bold text-xs shadow-xs inline-flex items-center gap-1.5 transition-all">
                                    <i class="fa-solid fa-rotate"></i> Refresh Report
                                </button>
                            </div>
                            <div class="text-xs font-semibold text-slate-600 bg-slate-50 px-3 py-1.5 rounded-lg border border-slate-200/80">
                                <span id="summaryDate">—</span>
                            </div>
                        </div>
                    </div>

                    <!-- Data Table -->
                    <div class="card overflow-hidden bg-white">
                        <div class="p-4 border-b border-slate-100 flex items-center justify-between no-print">
                            <h2 class="text-sm font-bold text-slate-800">Daily Punch Logs</h2>
                            <span class="text-xs text-slate-400 font-medium">Auto-synced with live punches</span>
                        </div>

                        <div class="overflow-x-auto">
                            <table class="w-full text-xs text-left border-collapse">
                                <thead>
                                    <tr class="bg-slate-50/75 border-b border-slate-200/80 text-[11px] font-bold text-slate-500 uppercase tracking-wider">
                                        <th class="py-3 px-4">Employee</th>
                                        <th class="py-3 px-4">Date</th>
                                        <th class="py-3 px-4 text-center">Time In</th>
                                        <th class="py-3 px-4 text-center">Break In</th>
                                        <th class="py-3 px-4 text-center">Break Out</th>
                                        <th class="py-3 px-4 text-center">Time Out</th>
                                        <th class="py-3 px-4 text-center">Source</th>
                                        <th class="py-3 px-4 text-center">Worked Hours</th>
                                    </tr>
                                </thead>
                                <tbody id="tblBody" class="divide-y divide-slate-100 text-slate-700">
                                    <tr>
                                        <td colspan="8" class="py-12 px-4 text-center text-slate-400">
                                            <i class="fa fa-spinner fa-spin text-xl mb-2 block text-indigo-500"></i>
                                            Loading daily attendance...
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
        const API = '../api/attendance_report_today.php';

        const dateInput = document.getElementById('dateInput');
        const tzSelect = document.getElementById('tzSelect');
        const sourceSelect = document.getElementById('sourceSelect');
        const btnRefresh = document.getElementById('btnRefresh');
        const btnCSV = document.getElementById('btnCSV');

        const tzLabel = document.getElementById('tzLabel');
        const summaryDate = document.getElementById('summaryDate');
        const bodyEl = document.getElementById('tblBody');

        const kpiPresent = document.getElementById('kpiPresent');
        const kpiTotal = document.getElementById('kpiTotal');
        const kpiAvg = document.getElementById('kpiAvg');

        function pad(n) {
            return String(n).padStart(2, '0');
        }

        function hms(sec) {
            const h = Math.floor(sec / 3600),
                m = Math.floor((sec % 3600) / 60),
                s = sec % 60;
            return `${pad(h)}:${pad(m)}:${pad(s)}`;
        }

        function escapeHtml(s) {
            return (s ?? '').toString().replace(/[&<>"']/g, m => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#039;' }[m]));
        }

        function renderSourceBadge(it) {
            const src = it.attendance_source || '';
            if (src === 'face_recognition') {
                return `<button type="button" data-face-capture-user="${escapeHtml(it.user_id)}" data-face-capture-date="${escapeHtml(it.work_date)}" data-face-capture-name="${escapeHtml(it.user_name || '')}" class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[11px] font-bold bg-violet-50 text-violet-700 border border-violet-200 hover:bg-violet-100 hover:border-violet-300 cursor-pointer whitespace-nowrap transition" title="Click to view captured face photo(s)"><i class="fa-solid fa-camera text-[9px]"></i> Face Recognition <i class="fa-regular fa-eye text-[9px] opacity-75"></i></button>`;
            }
            if (src === 'web_geotag') {
                const locTitle = it.time_in_address || (it.time_in_lat != null && it.time_in_lng != null ? `${it.time_in_lat}, ${it.time_in_lng}` : 'Geotagged Web Punch');
                const badge = `<span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[11px] font-bold bg-emerald-50 text-emerald-700 border border-emerald-200 whitespace-nowrap" title="${escapeHtml(locTitle)}"><i class="fa-solid fa-location-dot text-[9px]"></i> Web (Geotag)</span>`;
                if (it.time_in_lat != null && it.time_in_lng != null) {
                    return `<a href="https://www.google.com/maps?q=${encodeURIComponent(it.time_in_lat)},${encodeURIComponent(it.time_in_lng)}" target="_blank" rel="noopener noreferrer" class="hover:opacity-80 transition-opacity">${badge}</a>`;
                }
                return badge;
            }
            if (src === 'web') {
                return `<span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[11px] font-bold bg-sky-50 text-sky-700 border border-sky-200 whitespace-nowrap" title="Clocked via Web Portal"><i class="fa-solid fa-globe text-[9px]"></i> Web</span>`;
            }
            return `<span class="text-slate-300">—</span>`;
        }

        const today = new Date();
        dateInput.value = today.toISOString().slice(0, 10);
        tzSelect.value = 'America/Chicago';

        function fmtTimeTZ(epochSec, tz) {
            if (!epochSec) return '—';
            return new Intl.DateTimeFormat(undefined, {
                hour: 'numeric',
                minute: '2-digit',
                second: '2-digit',
                hour12: true,
                timeZone: tz
            }).format(new Date(epochSec * 1000));
        }

        function fmtDateTZ(y_m_d, tz) {
            if (!y_m_d) return '—';
            const [y, m, d] = y_m_d.split('-').map(Number);
            const dt = new Date(Date.UTC(y, m - 1, d, 12, 0, 0));
            return new Intl.DateTimeFormat(undefined, {
                month: 'short',
                day: '2-digit',
                year: 'numeric',
                weekday: 'short',
                timeZone: tz
            }).format(dt);
        }

        async function loadReport() {
            const date = dateInput.value || new Date().toISOString().slice(0, 10);
            const tz = tzSelect.value || 'America/Chicago';
            const source = sourceSelect ? sourceSelect.value : '';
            bodyEl.innerHTML = `<tr><td colspan="8" class="py-12 px-4 text-center text-slate-400"><i class="fa fa-spinner fa-spin text-xl mb-2 block text-indigo-500"></i>Loading daily report...</td></tr>`;

            btnRefresh.disabled = true;
            btnRefresh.innerHTML = '<i class="fa fa-spinner fa-spin"></i> Refreshing...';

            try {
                let url = `${API}?date=${encodeURIComponent(date)}&tz=${encodeURIComponent(tz)}`;
                if (source) url += `&source=${encodeURIComponent(source)}`;
                const res = await fetch(url, { cache: 'no-store' });
                const json = await res.json();

                if (!json.success) {
                    bodyEl.innerHTML = `<tr><td colspan="8" class="py-8 px-4 text-center text-rose-600 font-semibold text-sm">${escapeHtml(json.error || 'Failed to load report')}</td></tr>`;
                    return;
                }

                const data = json.data;
                tzLabel.innerHTML = `<i class="fa-solid fa-earth-americas text-indigo-500 text-[10px]"></i> Timezone: ${escapeHtml(data.tz_name)}`;
                summaryDate.textContent = `Report Date: ${fmtDateTZ(data.date, data.tz_name)}`;

                kpiPresent.textContent = data.present_count ?? 0;
                kpiTotal.textContent = hms(data.total_worked ?? 0);
                kpiAvg.textContent = hms(data.avg_worked ?? 0);

                const items = data.items || [];
                if (items.length === 0) {
                    bodyEl.innerHTML = `
                        <tr>
                            <td colspan="8" class="py-12 px-4 text-center">
                                <div class="w-12 h-12 rounded-full bg-slate-100 text-slate-400 flex items-center justify-center mx-auto mb-2 text-lg">
                                    <i class="fa-regular fa-calendar-xmark"></i>
                                </div>
                                <p class="text-sm font-semibold text-slate-700">No attendance records for this date</p>
                                <p class="text-xs text-slate-400 mt-0.5">Employees have not clocked in or punches are outside the selected date.</p>
                            </td>
                        </tr>
                    `;
                    return;
                }

                bodyEl.innerHTML = items.map(it => {
                    const initials = (it.user_name || 'U').split(' ').map(n => n[0]).join('').substring(0, 2).toUpperCase();
                    const hasWorked = (it.worked_hms && it.worked_hms !== '00:00:00');

                    return `
                        <tr class="hover:bg-slate-50/80 transition-colors">
                            <td class="py-3 px-4">
                                <div class="flex items-center gap-2.5">
                                    <div class="w-8 h-8 rounded-full bg-indigo-100 text-indigo-700 font-bold flex items-center justify-center text-xs shrink-0 shadow-2xs">
                                        ${escapeHtml(initials)}
                                    </div>
                                    <div>
                                        <div class="font-bold text-slate-800 leading-tight">
                                            ${escapeHtml(it.user_name)}
                                        </div>
                                        ${it.username ? `<div class="text-[11px] text-slate-400">@${escapeHtml(it.username)}</div>` : ''}
                                    </div>
                                </div>
                            </td>
                            <td class="py-3 px-4 text-slate-600 font-medium">
                                ${fmtDateTZ(it.work_date, data.tz_name)}
                            </td>
                            <td class="py-3 px-4 text-center mono text-xs font-semibold ${it.time_in_ts ? 'text-slate-800' : 'text-slate-300'}">
                                ${fmtTimeTZ(it.time_in_ts, data.tz_name)}
                            </td>
                            <td class="py-3 px-4 text-center mono text-xs ${it.break_in_ts ? 'text-slate-600' : 'text-slate-300'}">
                                ${fmtTimeTZ(it.break_in_ts, data.tz_name)}
                            </td>
                            <td class="py-3 px-4 text-center mono text-xs ${it.break_out_ts ? 'text-slate-600' : 'text-slate-300'}">
                                ${fmtTimeTZ(it.break_out_ts, data.tz_name)}
                            </td>
                            <td class="py-3 px-4 text-center mono text-xs font-semibold ${it.time_out_ts ? 'text-slate-800' : 'text-slate-300'}">
                                ${fmtTimeTZ(it.time_out_ts, data.tz_name)}
                            </td>
                            <td class="py-3 px-4 text-center">
                                ${renderSourceBadge(it)}
                            </td>
                            <td class="py-3 px-4 text-center mono text-xs ${hasWorked ? 'font-bold text-indigo-700' : 'text-slate-400'}">
                                ${escapeHtml(it.worked_hms || '00:00:00')}
                            </td>
                        </tr>
                    `;
                }).join('');
            } catch (e) {
                bodyEl.innerHTML = `<tr><td colspan="8" class="py-8 px-4 text-center text-rose-600 font-semibold text-sm">${escapeHtml(e.message)}</td></tr>`;
            } finally {
                btnRefresh.disabled = false;
                btnRefresh.innerHTML = '<i class="fa-solid fa-rotate"></i> Refresh Report';
            }
        }

        btnRefresh.addEventListener('click', () => {
            loadReport().catch(err => alert(err.message));
        });

        if (sourceSelect) {
            sourceSelect.addEventListener('change', () => {
                loadReport().catch(err => alert(err.message));
            });
        }

        btnCSV.addEventListener('click', () => {
            const date = dateInput.value || new Date().toISOString().slice(0, 10);
            const tz = tzSelect.value || 'America/Chicago';
            const source = sourceSelect ? sourceSelect.value : '';
            let href = `${API}?date=${encodeURIComponent(date)}&tz=${encodeURIComponent(tz)}&format=csv`;
            if (source) href += `&source=${encodeURIComponent(source)}`;
            window.location.href = href;
        });

        loadReport().catch(err => alert(err.message));
    </script>
    <script src="../assets/js/face_capture_viewer.js"></script>
</body>

</html>
