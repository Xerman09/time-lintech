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
    <title>Employee Record Report</title>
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

        .mono {
            font-variant-numeric: tabular-nums;
            font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, "Liberation Mono", "Courier New", monospace
        }

        .grid-cols-auto {
            grid-template-columns: repeat(auto-fit, minmax(180px, 1fr))
        }

        .table th {
            white-space: nowrap
        }

        /* Modal */
        .modal-backdrop {
            position: fixed;
            inset: 0;
            background: rgba(15, 23, 42, .6);
            backdrop-filter: blur(4px);
            display: none;
            z-index: 90;
        }

        .modal {
            position: fixed;
            inset: 0;
            display: none;
            align-items: center;
            justify-content: center;
            padding: 20px;
            z-index: 100;
            overflow-y: auto;
        }

        .modal.show,
        .modal-backdrop.show {
            display: flex
        }

        .modal-panel {
            background: #fff;
            border: 1px solid #e5e7eb;
            border-radius: 16px;
            max-width: 1100px;
            width: 100%;
            max-height: 90vh;
            display: flex;
            flex-direction: column;
            box-shadow: 0 20px 60px rgba(0, 0, 0, .2)
        }

        .modal-head {
            padding: 14px 18px;
            border-bottom: 1px solid #eef0f3;
            display: flex;
            align-items: center;
            justify-content: space-between
        }

        .modal-body {
            padding: 16px 18px;
            overflow: auto
        }

        .icon-btn {
            height: 36px;
            width: 36px;
            border-radius: 10px;
            border: 1px solid #e5e7eb;
            background: #fff;
            display: inline-flex;
            align-items: center;
            justify-content: center
        }

        .pill {
            border: 1px solid #cbd5e1;
            border-radius: 9999px;
            padding: 6px 12px;
            cursor: pointer;
            font-weight: 600
        }

        .pill.active {
            background: #4f46e5;
            color: #fff;
            border-color: #4f46e5
        }

        .hidden {
            display: none
        }
    </style>
</head>

<body class="bg-slate-50 text-slate-800">
    <div class="min-h-screen w-full flex">
        <?php sidebar('report_record'); ?>
        <div class="flex-1 flex flex-col min-w-0">
            <?php navbar(); ?>

            <main class="flex-1">
                <div class="mx-auto max-w-7xl px-4 py-6 space-y-6">

                    <!-- EMPLOYEE LIST -->
                    <section class="card">
                        <div class="card-header flex items-center justify-between">
                            <h1 class="text-xl">Employee Record Report</h1>
                            <div id="tzLabel" class="text-sm text-slate-500">—</div>
                        </div>
                        <div class="card-body space-y-4">
                            <!-- Filters -->
                            <div class="grid md:grid-cols-5 gap-3">
                                <div class="md:col-span-2">
                                    <label class="text-xs text-slate-500 block mb-1">Search (name/username)</label>
                                    <input id="q" type="text" class="border border-slate-300 rounded-lg px-3 py-2 bg-white w-full" placeholder="e.g. andrei" />
                                </div>
                                <div>
                                    <label class="text-xs text-slate-500 block mb-1">Timezone</label>
                                    <select id="tz" class="border border-slate-300 rounded-lg px-3 py-2 bg-white w-full">
                                        <option value="America/Chicago">America/Chicago (Illinois)</option>
                                        <option value="Asia/Manila">Asia/Manila (Philippines)</option>
                                    </select>
                                </div>
                                <div class="flex items-end gap-2">
                                    <button id="btnSearch" class="btn btn-primary"><i class="fa fa-search mr-2"></i>Search</button>
                                    <button id="btnReset" class="btn btn-outline"><i class="fa fa-eraser mr-2"></i>Reset</button>
                                </div>
                            </div>

                            <!-- Employee Table -->
                            <div class="overflow-x-auto">
                                <table class="min-w-full text-sm table">
                                    <thead>
                                        <tr class="text-left text-slate-600 border-b border-slate-100">
                                            <th class="py-2 pr-4">Name</th>
                                            <th class="py-2 pr-4">Username</th>
                                            <th class="py-2 pr-4">Email</th>
                                            <th class="py-2 pr-4">Position</th>
                                            <th class="py-2 pr-4">Actions</th>
                                        </tr>
                                    </thead>
                                    <tbody id="empBody">
                                        <tr>
                                            <td colspan="5" class="py-6 text-center text-slate-500">Loading…</td>
                                        </tr>
                                    </tbody>
                                </table>
                            </div>

                            <!-- Pagination -->
                            <div class="flex items-center justify-between">
                                <div id="empCount" class="text-sm text-slate-500">—</div>
                                <div class="flex gap-2">
                                    <button id="prev" class="btn btn-outline">&laquo; Prev</button>
                                    <button id="next" class="btn btn-outline">Next &raquo;</button>
                                </div>
                            </div>
                        </div>
                    </section>

                </div>
            </main>
        </div>
    </div>

    <!-- MODAL -->
    <div id="backdrop" class="modal-backdrop z-[90]"></div>
    <div id="modal" class="modal z-[100]" aria-hidden="true">
        <div class="modal-panel">
            <div class="modal-head">
                <div>
                    <div class="text-sm text-slate-500" id="detailUser">—</div>
                    <div class="text-xs text-slate-500" id="detailRange">—</div>
                </div>
                <div class="flex items-center gap-2">
                    <button id="btnCSV" class="btn btn-outline"><i class="fa fa-file-csv mr-2"></i>Export CSV</button>
                    <button id="btnClose" class="icon-btn" aria-label="Close"><i class="fa fa-times text-slate-600"></i></button>
                </div>
            </div>
            <div class="modal-body space-y-4">

                <!-- Cut-Off & Date Controls -->
                <div class="grid md:grid-cols-6 gap-3 items-end">
                    <!-- Cut-Off pills -->
                    <div class="md:col-span-2">
                        <label class="text-xs text-slate-500 block mb-1">Cut-Off</label>
                        <div class="flex gap-2">
                            <button id="pillFirst" class="pill" data-cutoff="first">1–15</button>
                            <button id="pillSecond" class="pill" data-cutoff="second">15–31</button>
                        </div>
                    </div>
                    <!-- Month / Year -->
                    <div>
                        <label class="text-xs text-slate-500 block mb-1">Year</label>
                        <input id="year" type="number" class="border border-slate-300 rounded-lg px-3 py-2 bg-white w-full" />
                    </div>
                    <div>
                        <label class="text-xs text-slate-500 block mb-1">Month</label>
                        <select id="month" class="border border-slate-300 rounded-lg px-3 py-2 bg-white w-full"></select>
                    </div>

                    <!-- Custom toggle -->
                    <div class="md:col-span-2">
                        <label class="text-xs text-slate-500 block mb-1">Custom Range</label>
                        <label class="inline-flex items-center gap-2">
                            <input id="customToggle" type="checkbox" class="w-4 h-4 border-slate-300 rounded" />
                            <span class="text-sm">Use custom From/To instead of cut-off</span>
                        </label>
                    </div>

                    <!-- Custom dates -->
                    <div class="mode-custom hidden">
                        <label class="text-xs text-slate-500 block mb-1">From</label>
                        <input id="dateFrom" type="date" class="border border-slate-300 rounded-lg px-3 py-2 bg-white w-full" />
                    </div>
                    <div class="mode-custom hidden">
                        <label class="text-xs text-slate-500 block mb-1">To</label>
                        <input id="dateTo" type="date" class="border border-slate-300 rounded-lg px-3 py-2 bg-white w-full" />
                    </div>
                </div>

                <!-- Records Table -->
                <div class="overflow-x-auto">
                    <table class="min-w-full text-sm">
                        <thead>
                            <tr class="text-left text-slate-600 border-b border-slate-100">
                                <th class="py-2 pr-4">Date</th>
                                <th class="py-2 pr-4">Time In</th>
                                <th class="py-2 pr-4">Break In</th>
                                <th class="py-2 pr-4">Break Out</th>
                                <th class="py-2 pr-4">Time Out</th>
                                <th class="py-2 pr-4">Worked</th>
                            </tr>
                        </thead>
                        <tbody id="recBody">
                            <tr>
                                <td colspan="6" class="py-6 text-center text-slate-500">Loading…</td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <!-- Totals -->
                <div id="totals" class="text-sm text-slate-600">
                    Total Worked: <span id="totalHMS" class="mono">00:00:00</span>
                </div>

            </div>
        </div>
    </div>

    <?= script_list() ?>
    <script>
        const API = '../api/employee_record_report.php';

        function escapeHtml(s) {
            return (s ?? '').toString().replace(/[&<>"']/g, m => ({
                '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#039;'
            }[m]));
        }

        // --- Formatting helper: YYYY-MM-DD -> "NOV 11, 2025"
        function fmtDatePrettyYMD(ymd) {
            if (!ymd) return '—';
            const [y, m, d] = ymd.split('-').map(n => parseInt(n, 10));
            const MON = ['JAN', 'FEB', 'MAR', 'APR', 'MAY', 'JUN', 'JUL', 'AUG', 'SEP', 'OCT', 'NOV', 'DEC'];
            return `${MON[m - 1]} ${d}, ${y}`;
        }
        // "YYYY-MM-DD HH:MM:SS" -> "HH:MM AM/PM"
        function fmtTimeOnly(ymdhms) {
            if (!ymdhms) return '—';
            const parts = String(ymdhms).trim().split(' ');
            if (parts.length < 2) return '—';
            const time = parts[1]; // "HH:MM:SS"
            const [hh, mm] = time.split(':').map(x => parseInt(x, 10));
            if (Number.isNaN(hh) || Number.isNaN(mm)) return '—';
            const ampm = hh >= 12 ? 'PM' : 'AM';
            const h12 = ((hh % 12) || 12);
            return `${String(h12).padStart(2,'0')}:${String(mm).padStart(2,'0')} ${ampm}`;
        }

        // --- List elements ---
        const q = document.getElementById('q');
        const tz = document.getElementById('tz');
        const btnSearch = document.getElementById('btnSearch');
        const btnReset = document.getElementById('btnReset');
        const empBody = document.getElementById('empBody');
        const empCount = document.getElementById('empCount');
        const prevBtn = document.getElementById('prev');
        const nextBtn = document.getElementById('next');
        const tzLabel = document.getElementById('tzLabel');

        // --- Modal elements ---
        const backdrop = document.getElementById('backdrop');
        const modal = document.getElementById('modal');
        const btnClose = document.getElementById('btnClose');
        const btnCSV = document.getElementById('btnCSV');

        const yearEl = document.getElementById('year');
        const monthEl = document.getElementById('month');
        const pillFirst = document.getElementById('pillFirst');
        const pillSecond = document.getElementById('pillSecond');
        const customToggle = document.getElementById('customToggle');
        const dateFrom = document.getElementById('dateFrom');
        const dateTo = document.getElementById('dateTo');

        const detailUser = document.getElementById('detailUser');
        const detailRange = document.getElementById('detailRange');
        const recBody = document.getElementById('recBody');
        const totalHMS = document.getElementById('totalHMS');

        // Defaults
        tz.value = 'America/Chicago';

        // Month options
        (function initDateControls() {
            monthEl.innerHTML = Array.from({
                length: 12
            }).map((_, i) => {
                const m = String(i + 1).padStart(2, '0');
                return `<option value="${m}">${m}</option>`;
            }).join('');
            const now = new Date();
            yearEl.value = now.getFullYear();
            monthEl.value = String(now.getMonth() + 1).padStart(2, '0');
        })();

        // Modal helpers
        function openModal() {
            backdrop.classList.add('show');
            modal.classList.add('show');
        }

        function closeModal() {
            backdrop.classList.remove('show');
            modal.classList.remove('show');
        }
        btnClose.addEventListener('click', closeModal);
        backdrop.addEventListener('click', closeModal);
        window.addEventListener('keydown', (e) => {
            if (e.key === 'Escape') closeModal();
        });

        // Pagination state
        let page = 1,
            pages = 1,
            lastTZ = 'America/Chicago';

        async function loadEmployees() {
            empBody.innerHTML = `<tr><td colspan="5" class="py-6 text-center text-slate-500">Loading…</td></tr>`;
            const params = new URLSearchParams({
                action: 'employees',
                q: q.value || '',
                page: String(page),
                limit: '10',
                tz: tz.value,
            });
            const res = await fetch(`${API}?${params.toString()}`, {
                cache: 'no-store'
            });
            const json = await res.json();
            if (!json.success) {
                empBody.innerHTML = `<tr><td colspan="5" class="py-6 text-center text-rose-600">${json.error || 'Failed to load'}</td></tr>`;
                return;
            }
            const d = json.data;
            lastTZ = d.tz_name || tz.value;
            tzLabel.textContent = `Timezone: ${lastTZ}`;
            pages = d.pages || 1;

            const items = d.items || [];
            if (items.length === 0) {
                empBody.innerHTML = `<tr><td colspan="5" class="py-6 text-center text-slate-500">No employees found.</td></tr>`;
            } else {
                empBody.innerHTML = items.map(it => `
          <tr class="border-b border-slate-100">
            <td class="py-2 pr-4">
              <div class="font-medium">${it.name}</div>
              ${it.email ? `<div class="text-xs text-slate-500">${it.email}</div>` : ''}
            </td>
            <td class="py-2 pr-4">${it.username || '—'}</td>
            <td class="py-2 pr-4">${it.email || '—'}</td>
            <td class="py-2 pr-4">${it.position || '—'}</td>
            <td class="py-2 pr-4">
              <button class="btn btn-outline" data-user="${it.user_id}" data-name="${encodeURIComponent(it.name)}" data-username="${encodeURIComponent(it.username || '')}">
                <i class="fa fa-eye mr-2"></i>View
              </button>
            </td>
          </tr>
        `).join('');
            }
            empCount.textContent = `Showing page ${page} of ${pages} • ${d.total} total`;

            // Attach handlers
            document.querySelectorAll('button[data-user]').forEach(btn => {
                btn.addEventListener('click', () => {
                    const uid = parseInt(btn.getAttribute('data-user'), 10);
                    const name = decodeURIComponent(btn.getAttribute('data-name') || '');
                    const username = decodeURIComponent(btn.getAttribute('data-username') || '');
                    openDetail(uid, name, username);
                });
            });
        }

        prevBtn.addEventListener('click', () => {
            if (page > 1) {
                page--;
                loadEmployees().catch(console.error);
            }
        });
        nextBtn.addEventListener('click', () => {
            if (page < pages) {
                page++;
                loadEmployees().catch(console.error);
            }
        });
        btnSearch.addEventListener('click', () => {
            page = 1;
            loadEmployees().catch(console.error);
        });
        btnReset.addEventListener('click', () => {
            q.value = '';
            page = 1;
            loadEmployees().catch(console.error);
        });

        // Detail state
        let currentUserId = null;
        let currentUserLabel = '';
        let currentCutoff = 'first'; // 'first' | 'second'
        let usingCustom = false;

        function setCutoffPills(active) {
            currentCutoff = active;
            pillFirst.classList.toggle('active', active === 'first');
            pillSecond.classList.toggle('active', active === 'second');
        }

        function toggleCustomUI(on) {
            usingCustom = !!on;
            document.querySelectorAll('.mode-custom').forEach(e => e.classList.toggle('hidden', !usingCustom));
        }

        function computeDefaultCutoffToday() {
            const today = new Date();
            return (today.getDate() <= 15) ? 'first' : 'second';
        }

        function openDetail(userId, name, username) {
            currentUserId = userId;
            currentUserLabel = `${name}${username ? ' ('+username+')' : ''}`;
            document.getElementById('detailUser').textContent = currentUserLabel;

            // default: cutoff based on today, no custom, auto-load
            setCutoffPills(computeDefaultCutoffToday());
            toggleCustomUI(false);

            // reset dates (custom)
            const iso = new Date().toISOString().slice(0, 10);
            dateFrom.value = iso;
            dateTo.value = iso;

            // show modal and AUTO LOAD
            openModal();
            loadDetails().catch(console.error);
        }

        function rangeLabelText(data) {
            if (!data?.range) return '—';
            const r = data.range;
            if (r.mode === 'custom') {
                return `Range (${data.tz_name}): ${fmtDatePrettyYMD(r.date_from)} → ${fmtDatePrettyYMD(r.date_to)}`;
            }
            const txt = r.cutoff === 'first' ? 'Cut-Off: 1–15' : 'Cut-Off: 15–31';
            return `${txt} ${r.year}-${String(r.month).padStart(2,'0')} (${data.tz_name})`;
        }

        async function loadDetails() {
            if (!currentUserId) return;
            recBody.innerHTML = `<tr><td colspan="6" class="py-6 text-center text-slate-500">Loading…</td></tr>`;

            let qs = new URLSearchParams({
                action: 'details',
                user_id: String(currentUserId),
                tz: lastTZ
            });

            if (usingCustom) {
                if (!dateFrom.value || !dateTo.value) {
                    alert('Select date from and to');
                    return;
                }
                qs.set('mode', 'custom');
                qs.set('date_from', dateFrom.value);
                qs.set('date_to', dateTo.value);
            } else {
                qs.set('mode', 'cutoff');
                qs.set('year', yearEl.value);
                qs.set('month', monthEl.value);
                qs.set('cutoff', currentCutoff);
            }

            const res = await fetch(`${API}?${qs.toString()}`, {
                cache: 'no-store'
            });
            const json = await res.json();
            if (!json.success) {
                recBody.innerHTML = `<tr><td colspan="6" class="py-6 text-center text-rose-600">${json.error || 'Failed to load'}</td></tr>`;
                return;
            }

            const d = json.data;
            tzLabel.textContent = `Timezone: ${d.tz_name}`;
            detailRange.textContent = rangeLabelText(d);
            totalHMS.textContent = d.total_worked_hms || '00:00:00';

            const rows = d.items || [];
            if (rows.length === 0) {
                recBody.innerHTML = `<tr><td colspan="6" class="py-6 text-center text-slate-500">No records.</td></tr>`;
                return;
            }
            recBody.innerHTML = rows.map(r => `
        <tr class="border-b border-slate-100">
          <td class="py-2 pr-4">${fmtDatePrettyYMD(r.work_date)}</td>
          <td class="py-2 pr-4 mono">
            <div class="inline-flex items-center">
              <span>${fmtTimeOnly(r.time_in || '—')}</span>
              ${(r.time_in_lat != null && r.time_in_lng != null)
                ? `<a href="https://www.google.com/maps?q=${encodeURIComponent(r.time_in_lat)},${encodeURIComponent(r.time_in_lng)}" 
                      target="_blank" rel="noopener noreferrer" 
                      class="inline-flex items-center justify-center w-5 h-5 rounded bg-indigo-50 hover:bg-indigo-100 text-indigo-600 hover:text-indigo-800 border border-indigo-200/70 ml-1.5 transition text-[10px]" 
                      title="${escapeHtml(r.time_in_address || `${r.time_in_lat}, ${r.time_in_lng}`)} — View on Google Maps">
                    <i class="fa-solid fa-location-dot"></i>
                   </a>`
                : ''}
            </div>
          </td>
          <td class="py-2 pr-4 mono">${fmtTimeOnly(r.break_in || '—')}</td>
          <td class="py-2 pr-4 mono">${fmtTimeOnly(r.break_out || '—')}</td>
          <td class="py-2 pr-4 mono">${fmtTimeOnly(r.time_out || '—')}</td>
          <td class="py-2 pr-4 mono">${r.worked_hms}</td>
        </tr>
      `).join('');
        }

        // Auto-reload when user changes controls
        pillFirst.addEventListener('click', () => {
            if (usingCustom) return;
            setCutoffPills('first');
            loadDetails().catch(console.error);
        });
        pillSecond.addEventListener('click', () => {
            if (usingCustom) return;
            setCutoffPills('second');
            loadDetails().catch(console.error);
        });
        yearEl.addEventListener('change', () => {
            if (usingCustom) return;
            loadDetails().catch(console.error);
        });
        monthEl.addEventListener('change', () => {
            if (usingCustom) return;
            loadDetails().catch(console.error);
        });

        customToggle.addEventListener('change', (e) => {
            toggleCustomUI(e.target.checked);
            loadDetails().catch(console.error);
        });
        dateFrom.addEventListener('change', () => {
            if (usingCustom) loadDetails().catch(console.error);
        });
        dateTo.addEventListener('change', () => {
            if (usingCustom) loadDetails().catch(console.error);
        });

        // CSV export mirrors current selection
        btnCSV.addEventListener('click', () => {
            if (!currentUserId) return;
            let qs = new URLSearchParams({
                action: 'csv',
                user_id: String(currentUserId),
                tz: lastTZ
            });
            if (usingCustom) {
                if (!dateFrom.value || !dateTo.value) {
                    alert('Select date from and to');
                    return;
                }
                qs.set('mode', 'custom');
                qs.set('date_from', dateFrom.value);
                qs.set('date_to', dateTo.value);
            } else {
                qs.set('mode', 'cutoff');
                qs.set('year', yearEl.value);
                qs.set('month', monthEl.value);
                qs.set('cutoff', currentCutoff);
            }
            window.location.href = `${API}?${qs.toString()}`;
        });

        // Initial load
        loadEmployees().catch(console.error);
    </script>
</body>

</html>