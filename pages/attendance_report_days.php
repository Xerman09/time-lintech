<?php
$parent = '../';
require_once $parent . '/modules/auth.php';
include $parent . '/modules/function.php';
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
    <title>Attendance · Range Report</title>
    <?php app_favicon(); ?>

    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css" />
    <style>
        .card {
            background: #ffffff;
            border: 1px solid #e2e8f0;
            border-radius: 18px;
            box-shadow: 0 18px 45px rgba(15, 23, 42, 0.08);
        }

        .card-header {
            padding: 16px 20px;
            border-bottom: 1px solid #e5e7eb;
            font-weight: 600;
        }

        .card-body {
            padding: 18px 20px 22px;
        }

        .mono {
            font-variant-numeric: tabular-nums;
            font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, "Liberation Mono", "Courier New", monospace
        }

        .btn {
            border-radius: 999px;
            padding: 9px 16px;
            font-weight: 600;
            font-size: 0.85rem;
            display: inline-flex;
            align-items: center;
            gap: 0.45rem;
            transition: background 0.15s ease, color 0.15s ease, box-shadow 0.15s ease, transform 0.06s ease;
        }

        .btn-primary {
            background: linear-gradient(135deg, #4f46e5, #6366f1);
            color: #fff;
            box-shadow: 0 12px 30px rgba(79, 70, 229, 0.35);
        }

        .btn-primary:hover {
            transform: translateY(-1px);
            box-shadow: 0 18px 40px rgba(79, 70, 229, 0.45);
        }

        .btn-outline {
            border: 1px solid #cbd5e1;
            background: #ffffff;
            color: #0f172a;
        }

        .btn-outline:hover {
            background: #f8fafc;
        }

        .kpi {
            border-radius: 16px;
            padding: 14px 14px 12px;
            border: 1px solid #e2e8f0;
            background: radial-gradient(circle at top left, #eef2ff, #ffffff 50%);
        }

        .grid-cols-auto {
            grid-template-columns: repeat(auto-fit, minmax(190px, 1fr))
        }

        .badge-soft {
            display: inline-flex;
            align-items: center;
            gap: 0.35rem;
            padding: 3px 9px;
            border-radius: 999px;
            font-size: 0.7rem;
            font-weight: 500;
            background: #eef2ff;
            color: #3730a3;
        }

        .table-wrapper {
            border-radius: 14px;
            border: 1px solid #e2e8f0;
            overflow: hidden;
            background: #ffffff;
        }

        thead.sticky-header th {
            position: sticky;
            top: 0;
            z-index: 10;
            background: #f8fafc;
        }

        .filter-label {
            font-size: 0.7rem;
            font-weight: 600;
            letter-spacing: 0.04em;
            text-transform: uppercase;
            color: #64748b;
        }

        .filter-input {
            border-radius: 10px;
            border: 1px solid #cbd5e1;
            padding: 7px 10px;
            font-size: 0.85rem;
            background: #ffffff;
        }

        .filter-input:focus {
            outline: none;
            border-color: #4f46e5;
            box-shadow: 0 0 0 1px rgba(79, 70, 229, 0.25);
        }

        .subtle-scroll::-webkit-scrollbar {
            height: 6px;
        }

        .subtle-scroll::-webkit-scrollbar-track {
            background: #e5e7eb;
        }

        .subtle-scroll::-webkit-scrollbar-thumb {
            background: #cbd5e1;
            border-radius: 999px;
        }
    </style>
</head>

<body class="bg-gradient-to-br from-slate-100 via-slate-50 to-indigo-50 text-slate-800">
    <div class="min-h-screen w-full flex">
        <?php sidebar('report_days'); ?>
        <div class="flex-1 flex flex-col min-w-0">
            <?php navbar(); ?>
            <main class="flex-1">
                <div class="mx-auto max-w-6xl px-4 py-6 space-y-6">

                    <section class="card">
                        <div class="card-header flex items-center justify-between gap-3">
                            <div>
                                <h1 class="text-lg md:text-xl font-semibold text-slate-900 flex items-center gap-2">
                                    <i class="fa fa-user-check text-indigo-500"></i>
                                    Attendance Range Report
                                </h1>
                                <p class="text-xs md:text-sm text-slate-500 mt-1">
                                    Pivot by date: each day shows
                                    <span class="font-medium">
                                        Time In / Break In / Break Out / Time Out / Total Hours / Late / Total Break
                                    </span>
                                    per user.
                                </p>
                            </div>
                            <div class="flex flex-col items-end gap-1 text-right">
                                <span id="tzLabel" class="badge-soft">
                                    <i class="fa fa-earth-americas text-[0.65rem]"></i>
                                    Timezone: —
                                </span>
                                <span id="summaryDate" class="text-[0.7rem] text-slate-500">—</span>
                            </div>
                        </div>

                        <div class="card-body space-y-6">

                            <!-- Filters -->
                            <div class="rounded-2xl border border-slate-200 bg-slate-50/80 px-3 py-3 md:px-4 md:py-4">
                                <div class="grid gap-3 md:grid-cols-[minmax(0,1.4fr)_repeat(2,minmax(0,1fr))_minmax(0,1.2fr)] md:items-end">
                                    <div class="flex flex-col gap-1">
                                        <label class="filter-label">Name</label>
                                        <input id="nameInput" type="text" placeholder="Search by name or username"
                                            class="filter-input w-full" />
                                    </div>

                                    <div class="flex flex-col gap-1">
                                        <label class="filter-label">From Date</label>
                                        <input id="fromInput" type="date" class="filter-input" />
                                    </div>

                                    <div class="flex flex-col gap-1">
                                        <label class="filter-label">To Date</label>
                                        <input id="toInput" type="date" class="filter-input" />
                                    </div>

                                    <div class="flex flex-col gap-1 md:items-end md:text-right">
                                        <label class="filter-label">Timezone & Actions</label>
                                        <div class="flex flex-wrap gap-2 justify-start md:justify-end">
                                            <select id="tzSelect" class="filter-input pr-8 w-40">
                                                <option value="America/Chicago">America/Chicago</option>
                                                <option value="Asia/Manila">Asia/Manila</option>
                                            </select>
                                            <button id="btnRefresh" class="btn btn-primary">
                                                <i class="fa fa-rotate-right text-xs"></i>
                                                Refresh
                                            </button>
                                            <button id="btnCSV" class="btn btn-outline">
                                                <i class="fa fa-file-csv text-xs"></i>
                                                CSV
                                            </button>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <!-- KPIs -->
                            <div class="grid grid-cols-auto gap-3">
                                <div class="kpi">
                                    <div class="text-[0.7rem] uppercase tracking-wide text-slate-500 flex items-center gap-1.5">
                                        <span class="inline-block w-1.5 h-1.5 rounded-full bg-emerald-500"></span>
                                        Present (Time In Logged)
                                    </div>
                                    <div class="mt-1 flex items-end gap-2">
                                        <div id="kpiPresent" class="text-2xl md:text-3xl font-semibold mono text-slate-900">0</div>
                                    </div>
                                </div>
                                <div class="kpi">
                                    <div class="text-[0.7rem] uppercase tracking-wide text-slate-500">Total Worked</div>
                                    <div class="mt-1 flex items-end gap-2">
                                        <div id="kpiTotal" class="text-2xl md:text-3xl font-semibold mono text-slate-900">00:00:00</div>
                                    </div>
                                </div>
                                <div class="kpi">
                                    <div class="text-[0.7rem] uppercase tracking-wide text-slate-500">Average Worked</div>
                                    <div class="mt-1 flex items-end gap-2">
                                        <div id="kpiAvg" class="text-2xl md:text-3xl font-semibold mono text-slate-900">00:00:00</div>
                                    </div>
                                </div>
                                <div class="kpi">
                                    <div class="text-[0.7rem] uppercase tracking-wide text-slate-500">Total Late</div>
                                    <div class="mt-1 flex items-end gap-2">
                                        <div id="kpiLate" class="text-2xl md:text-3xl font-semibold mono text-slate-900">00:00:00</div>
                                    </div>
                                </div>
                                <div class="kpi">
                                    <div class="text-[0.7rem] uppercase tracking-wide text-slate-500">Total Undertime</div>
                                    <div class="mt-1 flex items-end gap-2">
                                        <div id="kpiUndertime" class="text-2xl md:text-3xl font-semibold mono text-slate-900">00:00:00</div>
                                    </div>
                                </div>
                                <div class="kpi">
                                    <div class="text-[0.7rem] uppercase tracking-wide text-slate-500">Total Break</div>
                                    <div class="mt-1 flex items-end gap-2">
                                        <div id="kpiBreak" class="text-2xl md:text-3xl font-semibold mono text-slate-900">00:00:00</div>
                                    </div>
                                </div>
                            </div>

                            <!-- Pivot Table (Name + per-day groups) -->
                            <div class="table-wrapper overflow-x-auto subtle-scroll">
                                <table class="min-w-full text-xs md:text-sm">
                                    <thead id="tblHead" class="sticky-header">
                                        <tr class="text-left text-slate-600 border-b border-slate-200">
                                            <th class="py-2.5 pl-4 pr-3 bg-slate-50 whitespace-nowrap text-[0.75rem] uppercase tracking-wide">
                                                Name
                                            </th>
                                            <!-- date groups injected by JS -->
                                        </tr>
                                    </thead>
                                    <tbody id="tblBody">
                                        <tr>
                                            <td class="py-6 px-4 text-center text-slate-500 text-sm">
                                                Loading…
                                            </td>
                                        </tr>
                                    </tbody>
                                </table>
                            </div>

                            <p class="text-[0.7rem] text-slate-500 flex items-center gap-1">
                                <i class="fa fa-circle-info text-slate-400"></i>
                                Header layout:
                                <span class="font-semibold">
                                    Name | [Date 1 → Time In / Break In / Break Out / Time Out / Total Hours / Late / Total Break] | [Date 2 → …]
                                </span>
                            </p>

                        </div>
                    </section>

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
            return new Intl.DateTimeFormat(undefined, {
                year: 'numeric',
                month: 'short',
                day: '2-digit',
                timeZone: tz
            }).format(dt);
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
                second: '2-digit',
                hour12: true,
                timeZone: tz
            }).format(new Date(epochSec * 1000));
        }

        const today = new Date();
        const todayStr = today.toISOString().slice(0, 10);
        fromInput.value = todayStr;
        toInput.value = todayStr;
        tzSelect.value = 'America/Chicago'; // default

        async function loadReport() {
            const from = fromInput.value || todayStr;
            const to = toInput.value || from;
            const tz = tzSelect.value || 'America/Chicago';
            const name = (nameInput.value || '').trim();

            bodyEl.innerHTML = `
                <tr>
                    <td class="py-6 px-4 text-center text-slate-500 text-sm">
                        Loading…
                    </td>
                </tr>
            `;

            // minimal header while loading
            headEl.innerHTML = `
                <tr class="text-left text-slate-600 border-b border-slate-200">
                    <th class="py-2.5 pl-4 pr-3 bg-slate-50 whitespace-nowrap text-[0.75rem] uppercase tracking-wide">
                        Name
                    </th>
                </tr>
            `;

            const params = new URLSearchParams();
            params.set('from', from);
            params.set('to', to);
            params.set('tz', tz);
            if (name !== '') {
                params.set('user', name);
            }

            const url = `${API}?${params.toString()}`;
            const res = await fetch(url, { cache: 'no-store' });
            const json = await res.json();

            if (!json.success) {
                bodyEl.innerHTML = `
                    <tr>
                        <td class="py-6 px-4 text-center text-rose-600 text-sm">
                            ${json.error || 'Failed to load'}
                        </td>
                    </tr>
                `;
                tzLabel.innerHTML = `<i class="fa fa-triangle-exclamation mr-1 text-amber-500"></i>Error`;
                return;
            }

            const data = json.data;
            const tzName = data.tz_name;
            const fromDate = data.from_date;
            const toDate = data.to_date;
            const dateList = Array.isArray(data.date_list) ? data.date_list : [];

            tzLabel.innerHTML = `
                <i class="fa fa-earth-americas text-[0.65rem]"></i>
                Timezone: ${tzName}
            `;
            summaryDate.textContent = `Range (${tzName}): ${fmtRangeTZ(fromDate, toDate, tzName)}`;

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
                        <td class="py-6 px-4 text-center text-slate-500 text-sm">
                            No records for this filter.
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

            // HEADER: 2 rows
            const firstRowDates = dateList.map(d => `
                <th colspan="7" class="py-2.5 px-3 bg-slate-50 whitespace-nowrap text-center text-[0.75rem] uppercase tracking-wide border-l border-slate-200">
                    ${fmtDateTZ(d, tzName)}
                </th>
            `).join('');

            const secondRowMetrics = dateList.map(() => `
                <th class="py-1.5 px-2 bg-slate-50 whitespace-nowrap text-center text-[0.7rem] uppercase tracking-wide border-l border-slate-200">Time In</th>
                <th class="py-1.5 px-2 bg-slate-50 whitespace-nowrap text-center text-[0.7rem] uppercase tracking-wide border-l border-slate-200">Break In</th>
                <th class="py-1.5 px-2 bg-slate-50 whitespace-nowrap text-center text-[0.7rem] uppercase tracking-wide border-l border-slate-200">Break Out</th>
                <th class="py-1.5 px-2 bg-slate-50 whitespace-nowrap text-center text-[0.7rem] uppercase tracking-wide border-l border-slate-200">Time Out</th>
                <th class="py-1.5 px-2 bg-slate-50 whitespace-nowrap text-center text-[0.7rem] uppercase tracking-wide border-l border-slate-200">Total Hours</th>
                <th class="py-1.5 px-2 bg-slate-50 whitespace-nowrap text-center text-[0.7rem] uppercase tracking-wide border-l border-slate-200">Late</th>
                <th class="py-1.5 px-2 bg-slate-50 whitespace-nowrap text-center text-[0.7rem] uppercase tracking-wide border-l border-slate-200">Total Break</th>
            `).join('');

            headEl.innerHTML = `
                <tr class="text-left text-slate-600 border-b border-slate-200">
                    <th rowspan="2" class="py-2.5 pl-4 pr-3 bg-slate-50 whitespace-nowrap text-[0.75rem] uppercase tracking-wide">
                        Name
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

                        cells += `
                            <td class="py-2 px-2 text-center mono text-[0.75rem] border-l border-slate-100">${ti}</td>
                            <td class="py-2 px-2 text-center mono text-[0.75rem] border-l border-slate-100">${bi}</td>
                            <td class="py-2 px-2 text-center mono text-[0.75rem] border-l border-slate-100">${bo}</td>
                            <td class="py-2 px-2 text-center mono text-[0.75rem] border-l border-slate-100">${toTs}</td>
                            <td class="py-2 px-2 text-center mono text-[0.75rem] border-l border-slate-100">${worked}</td>
                            <td class="py-2 px-2 text-center mono text-[0.75rem] border-l border-slate-100">${late}</td>
                            <td class="py-2 px-2 text-center mono text-[0.75rem] border-l border-slate-100">${brk}</td>
                        `;
                    } else {
                        // Empty group for this date
                        cells += `
                            <td class="py-2 px-2 text-center text-slate-400 border-l border-slate-100">—</td>
                            <td class="py-2 px-2 text-center text-slate-400 border-l border-slate-100">—</td>
                            <td class="py-2 px-2 text-center text-slate-400 border-l border-slate-100">—</td>
                            <td class="py-2 px-2 text-center text-slate-400 border-l border-slate-100">—</td>
                            <td class="py-2 px-2 text-center text-slate-400 border-l border-slate-100">—</td>
                            <td class="py-2 px-2 text-center text-slate-400 border-l border-slate-100">—</td>
                            <td class="py-2 px-2 text-center text-slate-400 border-l border-slate-100">—</td>
                        `;
                    }
                }

                const rowBg = rowIndex % 2 === 0 ? 'bg-white' : 'bg-slate-50/60';
                rowsHtml += `
                    <tr class="${rowBg} hover:bg-indigo-50/60 transition-colors border-b border-slate-100">
                        <td class="py-2.5 pl-4 pr-3 align-top">
                            <div class="flex flex-col">
                                <span class="text-[0.8rem] font-medium text-slate-900">${u.user_name}</span>
                                ${u.username ? `<span class="text-[0.7rem] text-slate-500">${u.username}</span>` : ''}
                            </div>
                        </td>
                        ${cells}
                    </tr>
                `;
                rowIndex++;
            }

            bodyEl.innerHTML = rowsHtml || `
                <tr>
                    <td class="py-6 px-4 text-center text-slate-500 text-sm">
                        No records for this filter.
                    </td>
                </tr>
            `;
        }

        btnRefresh.addEventListener('click', () => {
            loadReport().catch(err => alert(err.message));
        });

        nameInput.addEventListener('keydown', (e) => {
            if (e.key === 'Enter') {
                loadReport().catch(err => alert(err.message));
            }
        });

        btnCSV.addEventListener('click', () => {
            const from = fromInput.value || todayStr;
            const to = toInput.value || from;
            const tz = tzSelect.value || 'America/Chicago';
            const name = (nameInput.value || '').trim();

            const params = new URLSearchParams();
            params.set('from', from);
            params.set('to', to);
            params.set('tz', tz);
            params.set('format', 'csv');
            if (name !== '') {
                params.set('user', name);
            }

            const href = `${API}?${params.toString()}`;
            window.location.href = href;
        });

        // Initial load
        loadReport().catch(err => alert(err.message));
    </script>
</body>

</html>
