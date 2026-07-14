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
    <title>Shift Attendance</title>

    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css" />

    <style>
        .card { background: #fff; border: 1px solid #e5e7eb; border-radius: 14px; }
        .card-header { padding: 16px 18px; border-bottom: 1px solid #eef0f3; font-weight: 600; }
        .card-body { padding: 18px 20px; }
        .btn { border-radius: 12px; padding: 10px 16px; font-weight: 700; }
        .btn:disabled { opacity: .5; cursor: not-allowed; }
        .btn-primary { background: #4f46e5; color: #fff; }
        .btn-green { background: #16a34a; color: #fff; }
        .btn-orange { background: #f59e0b; color: #fff; }
        .btn-red { background: #ef4444; color: #fff; }
        .grid-cols-auto { grid-template-columns: repeat(auto-fit, minmax(180px, 1fr)); }
        .vstack>*+* { margin-top: .5rem; }
        .kpi { border: 1px dashed #e2e8f0; border-radius: 12px; padding: 12px; }
        .mono { font-variant-numeric: tabular-nums; font-family: ui-monospace,SFMono-Regular,Menlo,Monaco,Consolas,"Liberation Mono","Courier New",monospace; }
    </style>
</head>

<body class="bg-slate-50 text-slate-800">
    <div class="min-h-screen w-full flex">
        <?php sidebar('attendance'); ?>
        <div class="flex-1 flex flex-col min-w-0">
            <?php navbar(); ?>

            <main class="flex-1">
                <div class="mx-auto max-w-5xl px-4 py-6 space-y-6">
                    <!-- Header + Live Worked Time -->
                    <section class="card">
                        <div class="card-header flex items-center justify-between">
                            <h1 class="text-xl">Shift Attendance</h1>
                            <div class="text-sm text-slate-500" id="todayLabel">—</div>
                        </div>
                        <div class="card-body grid md:grid-cols-2 gap-6">
                            <div class="space-y-4">
                                <div class="kpi">
                                    <div class="text-sm text-slate-500">Worked Time (live)</div>
                                    <div id="workedDisplay" class="mono text-4xl font-semibold mt-1">00:00:00</div>
                                    <div class="text-xs text-slate-500 mt-1" id="statusHint">—</div>
                                </div>

                                <div class="kpi">
                                    <div class="text-sm text-slate-500 mb-1">Timestamps</div>
                                    <div class="grid grid-cols-2 gap-2 text-sm">
                                        <div class="vstack">
                                            <span class="text-slate-500">Time In</span>
                                            <span id="ti" class="mono">—</span>
                                        </div>
                                        <div class="vstack">
                                            <span class="text-slate-500">Break In</span>
                                            <span id="bi" class="mono">—</span>
                                        </div>
                                        <div class="vstack">
                                            <span class="text-slate-500">Break Out</span>
                                            <span id="bo" class="mono">—</span>
                                        </div>
                                        <div class="vstack">
                                            <span class="text-slate-500">Time Out</span>
                                            <span id="to" class="mono">—</span>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <div class="space-y-4">
                                <div class="kpi">
                                    <div class="text-sm text-slate-500 mb-2">Actions</div>
                                    <div class="grid grid-cols-auto gap-3">
                                        <button id="btnTimeIn" class="btn btn-green"><i class="fa fa-sign-in-alt mr-2"></i>Time In</button>
                                        <button id="btnBreakIn" class="btn btn-orange"><i class="fa fa-mug-hot mr-2"></i>Break In</button>
                                        <button id="btnBreakOut" class="btn btn-primary"><i class="fa fa-walkie-talkie mr-2"></i>Break Out</button>
                                        <button id="btnTimeOut" class="btn btn-red"><i class="fa fa-sign-out-alt mr-2"></i>Time Out</button>
                                    </div>
                                    <p class="text-xs text-slate-500 mt-3">Buttons auto-disable based on your current state.</p>
                                </div>

                                <div class="text-xs text-slate-500">
                                    Tip: If you click <span class="font-semibold">Time Out</span> while on break, the system will auto-set your <span class="font-semibold">Break Out</span> at the same time.
                                </div>
                            </div>
                        </div>
                    </section>

                    <!-- Optional history (last 14 days) -->
                    <section class="card">
                        <div class="card-header">Recent History</div>
                        <div class="card-body overflow-x-auto">
                            <table class="min-w-full text-sm">
                                <thead>
                                    <tr class="text-left text-slate-600">
                                        <th class="py-2 pr-4">Date</th>
                                        <th class="py-2 pr-4">Time In</th>
                                        <th class="py-2 pr-4">Break In</th>
                                        <th class="py-2 pr-4">Break Out</th>
                                        <th class="py-2 pr-4">Time Out</th>
                                        <th class="py-2 pr-4">Worked</th>
                                    </tr>
                                </thead>
                                <tbody id="histBody">
                                    <tr>
                                        <td colspan="6" class="py-6 text-slate-500 text-center">Loading…</td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                    </section>
                </div>
            </main>
        </div>
    </div>

    <?= script_list() ?>

    <script>
        // -------- Key change: force Illinois timezone override on every request --------
        const API = '../api/attendance_shift.php';
        const TZ_OVERRIDE = 'America/Chicago';
        const tzParam = `tz=${encodeURIComponent(TZ_OVERRIDE)}`;

        let SERVER_TZ = 'Asia/Manila';
        let serverBase = null;
        let clientBase = null;
        let record = null;
        let today = null;

        const workedEl = document.getElementById('workedDisplay');
        const statusHint = document.getElementById('statusHint');
        const todayLabel = document.getElementById('todayLabel');
        const tiEl = document.getElementById('ti');
        const biEl = document.getElementById('bi');
        const boEl = document.getElementById('bo');
        const toEl = document.getElementById('to');
        const histBody = document.getElementById('histBody');

        const btnTimeIn = document.getElementById('btnTimeIn');
        const btnBreakIn = document.getElementById('btnBreakIn');
        const btnBreakOut = document.getElementById('btnBreakOut');
        const btnTimeOut = document.getElementById('btnTimeOut');

        const pad = (n) => String(n).padStart(2, '0');

        // Format date/time in the SERVER TIMEZONE
        const fmtTimeTZ = (epochSec) => {
            if (!epochSec) return '—';
            return new Intl.DateTimeFormat(undefined, {
                hour: 'numeric',
                minute: '2-digit',
                second: '2-digit',
                hour12: true,
                timeZone: SERVER_TZ
            }).format(new Date(epochSec * 1000));
        };
        const fmtDateTZ = (y_m_d) => {
            if (!y_m_d) return '—';
            const [y, m, d] = y_m_d.split('-').map(Number);
            const dt = new Date(Date.UTC(y, m - 1, d, 12, 0, 0)); // noon UTC to avoid DST edges
            return new Intl.DateTimeFormat(undefined, {
                year: 'numeric',
                month: 'short',
                day: '2-digit',
                timeZone: SERVER_TZ
            }).format(dt);
        };

        function fmtHMS(totalSec) {
            const h = Math.floor(totalSec / 3600);
            const m = Math.floor((totalSec % 3600) / 60);
            const s = totalSec % 60;
            return `${pad(h)}:${pad(m)}:${pad(s)}`;
        }

        function nowServerSeconds() {
            if (serverBase == null || clientBase == null) return Math.floor(Date.now() / 1000);
            const drift = Math.floor(Date.now() / 1000) - clientBase;
            return serverBase + drift;
        }

        // Use epoch fields from the API to avoid browser TZ re-interpretation
        function computeWorkedSec(rec) {
            if (!rec || !rec.time_in_ts) return 0;
            const now = nowServerSeconds();
            const ti = rec.time_in_ts;
            const to = rec.time_out_ts ?? now;
            if (to < ti) return 0;

            let base = to - ti;
            let breakDur = 0;
            if (rec.break_in_ts) {
                const bi = rec.break_in_ts;
                const bo = rec.break_out_ts ?? (rec.time_out_ts ? to : now);
                if (bo > bi) breakDur = bo - bi;
            }
            return Math.max(0, base - breakDur);
        }

        function updateUI() {
            todayLabel.textContent = today ? `Today (${SERVER_TZ}): ${fmtDateTZ(today)}` : '—';

            tiEl.textContent = fmtTimeTZ(record?.time_in_ts);
            biEl.textContent = fmtTimeTZ(record?.break_in_ts);
            boEl.textContent = fmtTimeTZ(record?.break_out_ts);
            toEl.textContent = fmtTimeTZ(record?.time_out_ts);

            const hasTI = !!record?.time_in_ts;
            const hasBI = !!record?.break_in_ts;
            const hasBO = !!record?.break_out_ts;
            const hasTO = !!record?.time_out_ts;

            btnTimeIn.disabled = hasTI;
            btnBreakIn.disabled = !hasTI || hasTO || (hasBI && !hasBO) || (hasBI && hasBO);
            btnBreakOut.disabled = !hasTI || !hasBI || hasBO || hasTO;
            btnTimeOut.disabled = !hasTI || hasTO;

            let hint = '';
            if (!hasTI) hint = 'You are not yet clocked in.';
            else if (hasBI && !hasBO && !hasTO) hint = 'You are currently on break.';
            else if (hasTO) hint = 'Shift completed.';
            else hint = 'You are currently working.';
            statusHint.textContent = hint;

            workedEl.textContent = fmtHMS(computeWorkedSec(record));
        }

        async function fetchStatus() {
            const res = await fetch(`${API}?action=status&${tzParam}`, { cache: 'no-store' });
            const json = await res.json();
            if (!json.success) throw new Error(json.error || 'Failed to fetch status');
            SERVER_TZ = json.data.tz_name || TZ_OVERRIDE;
            serverBase = json.data.server_time;
            clientBase = Math.floor(Date.now() / 1000);
            today = json.data.today;
            record = json.data.record;
            updateUI();
        }

        async function fetchHistory() {
            const res = await fetch(`${API}?action=history&limit=14&${tzParam}`, { cache: 'no-store' });
            const json = await res.json();
            if (!json.success) throw new Error(json.error || 'Failed to fetch history');

            SERVER_TZ = json.data.tz_name || SERVER_TZ;

            const rows = json.data.items || [];
            if (!rows.length) {
                histBody.innerHTML = `<tr><td colspan="6" class="py-6 text-slate-500 text-center">No history yet.</td></tr>`;
                return;
            }

            histBody.innerHTML = rows.map(r => {
                const worked = (() => {
                    if (!r.time_in_ts) return 0;
                    const ti = r.time_in_ts;
                    const to = r.time_out_ts ?? r.time_in_ts;
                    if (to < ti) return 0;
                    let base = to - ti, brk = 0;
                    if (r.break_in_ts) {
                        const bi = r.break_in_ts;
                        const bo = r.break_out_ts ?? to;
                        if (bo > bi) brk = bo - bi;
                    }
                    return Math.max(0, base - brk);
                })();

                return `
        <tr class="border-b border-slate-100">
          <td class="py-2 pr-4">${fmtDateTZ(r.work_date)}</td>
          <td class="py-2 pr-4 mono">${fmtTimeTZ(r.time_in_ts)}</td>
          <td class="py-2 pr-4 mono">${fmtTimeTZ(r.break_in_ts)}</td>
          <td class="py-2 pr-4 mono">${fmtTimeTZ(r.break_out_ts)}</td>
          <td class="py-2 pr-4 mono">${fmtTimeTZ(r.time_out_ts)}</td>
          <td class="py-2 pr-4 mono">${fmtHMS(worked)}</td>
        </tr>`;
            }).join('');
        }

        async function punch(type) {
            const payload = new FormData();
            payload.append('action', 'punch');
            payload.append('type', type);
            // Send tz override in the querystring as well (backend reads ?tz=...)
            const res = await fetch(`${API}?${tzParam}`, {
                method: 'POST',
                body: payload
            });
            const json = await res.json();
            if (!json.success) throw new Error(json.error || 'Punch failed');
            SERVER_TZ = json.data.tz_name || SERVER_TZ;
            serverBase = json.data.server_time;
            clientBase = Math.floor(Date.now() / 1000);
            today = json.data.today;
            record = json.data.record;
            updateUI();
            fetchHistory().catch(() => {});
        }

        btnTimeIn.addEventListener('click', () => punch('time_in').catch(e => alert(e.message)));
        btnBreakIn.addEventListener('click', () => punch('break_in').catch(e => alert(e.message)));
        btnBreakOut.addEventListener('click', () => punch('break_out').catch(e => alert(e.message)));
        btnTimeOut.addEventListener('click', () => punch('time_out').catch(e => alert(e.message)));

        setInterval(updateUI, 1000);

        (async () => {
            try {
                await fetchStatus();
                await fetchHistory();
            } catch (e) {
                alert(e.message);
            }
        })();
    </script>

</body>
</html>
