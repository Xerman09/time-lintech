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
    <title>Attendance · Today’s Report</title>
    <?php app_favicon(); ?>

    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css" />
    <style>
        .card {
            background: #fff;
            border: 1px solid #e5e7eb;
            border-radius: 14px
        }

        .card-header {
            padding: 16px 18px;
            border-bottom: 1px solid #eef0f3;
            font-weight: 600
        }

        .card-body {
            padding: 18px 20px
        }

        .mono {
            font-variant-numeric: tabular-nums;
            font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, "Liberation Mono", "Courier New", monospace
        }

        .btn {
            border-radius: 12px;
            padding: 10px 14px;
            font-weight: 700
        }

        .btn-primary {
            background: #4f46e5;
            color: #fff
        }

        .btn-outline {
            border: 1px solid #cbd5e1;
            background: #fff
        }

        .kpi {
            border: 1px dashed #e2e8f0;
            border-radius: 12px;
            padding: 12px
        }

        .grid-cols-auto {
            grid-template-columns: repeat(auto-fit, minmax(180px, 1fr))
        }
    </style>
</head>

<body class="bg-slate-50 text-slate-800">
    <div class="min-h-screen w-full flex">
        <?php sidebar('report_today'); ?>
        <div class="flex-1 flex flex-col min-w-0">
            <?php navbar(); ?>
            <main class="flex-1">
                <div class="mx-auto max-w-6xl px-4 py-6 space-y-6">

                    <section class="card">
                        <div class="card-header flex items-center justify-between">
                            <h1 class="text-xl">Today’s Attendance Report</h1>
                            <div class="text-sm text-slate-500" id="tzLabel">—</div>
                        </div>
                        <div class="card-body space-y-4">

                            <!-- Filters -->
                            <div class="flex flex-col md:flex-row gap-3 items-start md:items-end">
                                <div>
                                    <label class="text-xs text-slate-500 block mb-1">Report Date</label>
                                    <input id="dateInput" type="date" class="border border-slate-300 rounded-lg px-3 py-2 bg-white" />
                                </div>
                                <div>
                                    <label class="text-xs text-slate-500 block mb-1">Timezone</label>
                                    <select id="tzSelect" class="border border-slate-300 rounded-lg px-3 py-2 bg-white">
                                        <option value="America/Chicago">America/Chicago (Illinois)</option>
                                        <option value="Asia/Manila">Asia/Manila (Philippines)</option>
                                    </select>
                                </div>
                                <div class="flex gap-2">
                                    <button id="btnRefresh" class="btn btn-primary"><i class="fa fa-rotate-right mr-2"></i>Refresh</button>
                                    <button id="btnCSV" class="btn btn-outline"><i class="fa fa-file-csv mr-2"></i>Export CSV</button>
                                </div>
                                <div class="ml-auto text-sm text-slate-500 hidden md:block">
                                    <span id="summaryDate">—</span>
                                </div>
                            </div>

                            <!-- KPIs -->
                            <div class="grid grid-cols-auto gap-3">
                                <div class="kpi">
                                    <div class="text-xs text-slate-500">Present</div>
                                    <div id="kpiPresent" class="text-2xl font-semibold mono">0</div>
                                </div>
                                <div class="kpi">
                                    <div class="text-xs text-slate-500">Total Worked</div>
                                    <div id="kpiTotal" class="text-2xl font-semibold mono">00:00:00</div>
                                </div>
                                <div class="kpi">
                                    <div class="text-xs text-slate-500">Avg Worked</div>
                                    <div id="kpiAvg" class="text-2xl font-semibold mono">00:00:00</div>
                                </div>
                            </div>

                            <!-- Table -->
                            <div class="overflow-x-auto">
                                <table class="min-w-full text-sm">
                                    <thead>
                                        <tr class="text-left text-slate-600 border-b border-slate-100">
                                            <th class="py-2 pr-4">User</th>
                                            <th class="py-2 pr-4">Date</th>
                                            <th class="py-2 pr-4">Time In</th>
                                            <th class="py-2 pr-4">Break In</th>
                                            <th class="py-2 pr-4">Break Out</th>
                                            <th class="py-2 pr-4">Time Out</th>
                                            <th class="py-2 pr-4">Worked</th>
                                        </tr>
                                    </thead>
                                    <tbody id="tblBody">
                                        <tr>
                                            <td colspan="7" class="py-6 text-center text-slate-500">Loading…</td>
                                        </tr>
                                    </tbody>
                                </table>
                            </div>

                        </div>
                    </section>

                </div>
            </main>
        </div>
    </div>

    <?= script_list() ?>
    <script>
        const API = '../api/attendance_report_today.php';

        const dateInput = document.getElementById('dateInput');
        const tzSelect = document.getElementById('tzSelect');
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

        const today = new Date();
        dateInput.value = today.toISOString().slice(0, 10);
        tzSelect.value = 'America/Chicago'; // default to Illinois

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
                year: 'numeric',
                month: 'short',
                day: '2-digit',
                timeZone: tz
            }).format(dt);
        }

        async function loadReport() {
            const date = dateInput.value || new Date().toISOString().slice(0, 10);
            const tz = tzSelect.value || 'America/Chicago';
            bodyEl.innerHTML = `<tr><td colspan="7" class="py-6 text-center text-slate-500">Loading…</td></tr>`;

            const url = `${API}?date=${encodeURIComponent(date)}&tz=${encodeURIComponent(tz)}`;
            const res = await fetch(url, {
                cache: 'no-store'
            });
            const json = await res.json();

            if (!json.success) {
                bodyEl.innerHTML = `<tr><td colspan="7" class="py-6 text-center text-rose-600">${json.error || 'Failed to load'}</td></tr>`;
                return;
            }

            const data = json.data;
            tzLabel.textContent = `Timezone: ${data.tz_name}`;
            summaryDate.textContent = `Report Date (${data.tz_name}): ${fmtDateTZ(data.date, data.tz_name)}`;

            kpiPresent.textContent = data.present_count ?? 0;
            kpiTotal.textContent = hms(data.total_worked ?? 0);
            kpiAvg.textContent = hms(data.avg_worked ?? 0);

            const items = data.items || [];
            if (items.length === 0) {
                bodyEl.innerHTML = `<tr><td colspan="7" class="py-6 text-center text-slate-500">No records.</td></tr>`;
                return;
            }

            bodyEl.innerHTML = items.map(it => `
        <tr class="border-b border-slate-100">
          <td class="py-2 pr-4">
            ${it.user_name}${it.username ? ` <span class="text-slate-500">(${it.username})</span>` : ''}
          </td>
          <td class="py-2 pr-4">${fmtDateTZ(it.work_date, data.tz_name)}</td>
          <td class="py-2 pr-4 mono">${fmtTimeTZ(it.time_in_ts, data.tz_name)}</td>
          <td class="py-2 pr-4 mono">${fmtTimeTZ(it.break_in_ts, data.tz_name)}</td>
          <td class="py-2 pr-4 mono">${fmtTimeTZ(it.break_out_ts, data.tz_name)}</td>
          <td class="py-2 pr-4 mono">${fmtTimeTZ(it.time_out_ts, data.tz_name)}</td>
          <td class="py-2 pr-4 mono">${it.worked_hms}</td>
        </tr>
      `).join('');
        }

        btnRefresh.addEventListener('click', () => {
            loadReport().catch(err => alert(err.message));
        });
        btnCSV.addEventListener('click', () => {
            const date = dateInput.value || new Date().toISOString().slice(0, 10);
            const tz = tzSelect.value || 'America/Chicago';
            const href = `${API}?date=${encodeURIComponent(date)}&tz=${encodeURIComponent(tz)}&format=csv`;
            window.location.href = href;
        });

        loadReport().catch(err => alert(err.message));
    </script>
</body>

</html>