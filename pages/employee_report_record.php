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
    <title>Employee Record Report · WorkSync</title>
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

        /* Modal styling */
        .modal-backdrop {
            position: fixed;
            inset: 0;
            background: rgba(15, 23, 42, 0.6);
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
            padding: 1.25rem;
            z-index: 100;
            overflow-y: auto;
        }

        .modal.show,
        .modal-backdrop.show {
            display: flex;
        }

        .modal-panel {
            background: #ffffff;
            border: 1px solid rgba(226, 232, 240, 0.9);
            border-radius: 1.25rem;
            max-width: 1050px;
            width: 100%;
            max-height: 90vh;
            display: flex;
            flex-direction: column;
            box-shadow: 0 25px 60px -15px rgba(15, 23, 42, 0.25);
            overflow: hidden;
        }

        .modal-head {
            padding: 1.125rem 1.5rem;
            border-bottom: 1px solid #f1f5f9;
            background: #f8fafc;
            display: flex;
            align-items: center;
            justify-content: space-between;
        }

        .modal-body {
            padding: 1.25rem 1.5rem;
            overflow-y: auto;
        }

        .pill {
            border: 1px solid #e2e8f0;
            border-radius: 0.625rem;
            padding: 0.45rem 0.85rem;
            cursor: pointer;
            font-size: 0.8125rem;
            font-weight: 600;
            color: #64748b;
            background: #ffffff;
            transition: all 0.15s;
        }

        .pill:hover {
            color: #1e293b;
            background: #f8fafc;
        }

        .pill.active {
            background: #4f46e5;
            color: #ffffff;
            border-color: #4f46e5;
            box-shadow: 0 1px 3px 0 rgba(79, 70, 229, 0.25);
        }

        .hidden {
            display: none;
        }

        .subtle-scroll::-webkit-scrollbar {
            height: 6px;
            width: 6px;
        }

        .subtle-scroll::-webkit-scrollbar-track {
            background: #f1f5f9;
        }

        .subtle-scroll::-webkit-scrollbar-thumb {
            background: #cbd5e1;
            border-radius: 999px;
        }
    </style>
</head>

<body class="bg-slate-50/70 text-slate-800 antialiased">
    <div class="min-h-screen w-full flex">
        <?php sidebar('report_record'); ?>
        <div class="flex-1 flex flex-col min-w-0">
            <?php navbar(); ?>

            <main class="flex-1 main-body">
                <div class="mx-auto max-w-7xl px-4 md:px-8 py-6 space-y-6">

                    <!-- Header -->
                    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 pb-2 border-b border-slate-200/80">
                        <div class="flex items-center gap-3">
                            <div class="w-12 h-12 rounded-2xl bg-indigo-50 border border-indigo-100 text-indigo-600 flex items-center justify-center text-xl shadow-xs shrink-0">
                                <i class="fa-solid fa-clipboard-user"></i>
                            </div>
                            <div>
                                <div class="flex items-center gap-2">
                                    <h1 class="text-2xl font-bold tracking-tight text-slate-900">Employee Record Report</h1>
                                    <span id="tzLabel" class="text-xs px-2.5 py-0.5 rounded-full bg-slate-100 text-slate-600 font-semibold border border-slate-200/80 inline-flex items-center gap-1.5">
                                        <i class="fa-solid fa-earth-americas text-indigo-500 text-[10px]"></i> Timezone: —
                                    </span>
                                </div>
                                <p class="text-xs md:text-sm text-slate-500">
                                    Individual employee timesheets, cut-off period aggregations (1–15 &amp; 16–31), and GPS punch locations.
                                </p>
                            </div>
                        </div>

                        <!-- Top Quick Links -->
                        <div class="flex items-center gap-2">
                            <a href="attendance_report_days.php" class="px-3.5 py-2 rounded-xl text-xs font-bold bg-white border border-slate-200 text-slate-700 hover:bg-slate-50 hover:border-slate-300 shadow-xs inline-flex items-center gap-2 transition-all">
                                <i class="fa-solid fa-chart-column text-indigo-600"></i> Attendance Matrix
                            </a>
                            <a href="attendance_report_today.php" class="px-3.5 py-2 rounded-xl text-xs font-bold bg-white border border-slate-200 text-slate-700 hover:bg-slate-50 hover:border-slate-300 shadow-xs inline-flex items-center gap-2 transition-all">
                                <i class="fa-solid fa-calendar-day text-indigo-600"></i> Today's Report
                            </a>
                        </div>
                    </div>

                    <!-- Search & Filter Card -->
                    <div class="card p-4 bg-white">
                        <div class="grid grid-cols-1 md:grid-cols-12 gap-3 items-end text-xs">
                            <div class="md:col-span-5">
                                <label class="block text-[11px] font-bold text-slate-500 uppercase tracking-wider mb-1">Search Employee</label>
                                <div class="relative">
                                    <i class="fa fa-search absolute left-3 top-1/2 -translate-y-1/2 text-slate-400 text-xs"></i>
                                    <input id="q" type="text" placeholder="Search by full name, first name, or username..." 
                                           class="input pl-9 pr-3 py-1.5 text-xs w-full bg-slate-50/50 hover:bg-white focus:bg-white font-medium" />
                                </div>
                            </div>
                            <div class="md:col-span-4">
                                <label class="block text-[11px] font-bold text-slate-500 uppercase tracking-wider mb-1">Timezone</label>
                                <select id="tz" class="input w-full py-1.5 text-xs bg-slate-50/50 font-medium">
                                    <option value="America/Chicago">America/Chicago (Illinois)</option>
                                    <option value="Asia/Manila">Asia/Manila (Philippines)</option>
                                </select>
                            </div>
                            <div class="md:col-span-3 flex items-center gap-2">
                                <button id="btnSearch" type="button" class="flex-1 py-2 px-3 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white font-bold text-xs shadow-xs inline-flex items-center justify-center gap-1.5 transition-all">
                                    <i class="fa fa-search"></i> Search
                                </button>
                                <button id="btnReset" type="button" class="py-2 px-3 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-600 font-bold text-xs border border-slate-200 inline-flex items-center justify-center gap-1.5 transition-all" title="Clear search">
                                    <i class="fa fa-rotate-left"></i> Reset
                                </button>
                            </div>
                        </div>
                    </div>

                    <!-- Employee Directory Table -->
                    <div class="card overflow-hidden bg-white">
                        <div class="p-4 border-b border-slate-100 flex items-center justify-between">
                            <h2 class="text-sm font-bold text-slate-800">Workforce Timesheet Directory</h2>
                            <span id="empCount" class="text-xs text-slate-500 font-medium">—</span>
                        </div>

                        <div class="overflow-x-auto">
                            <table class="w-full text-xs text-left border-collapse">
                                <thead>
                                    <tr class="bg-slate-50/75 border-b border-slate-200/80 text-[11px] font-bold text-slate-500 uppercase tracking-wider">
                                        <th class="py-3 px-4">Employee</th>
                                        <th class="py-3 px-4">Username</th>
                                        <th class="py-3 px-4">Email</th>
                                        <th class="py-3 px-4">Position</th>
                                        <th class="py-3 px-4 text-center">Action</th>
                                    </tr>
                                </thead>
                                <tbody id="empBody" class="divide-y divide-slate-100 text-slate-700">
                                    <tr>
                                        <td colspan="5" class="py-12 px-4 text-center text-slate-400">
                                            <i class="fa fa-spinner fa-spin text-xl mb-2 block text-indigo-500"></i>
                                            Loading employee directory...
                                        </td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>

                        <!-- Pagination Footer -->
                        <div class="p-4 border-t border-slate-100 flex items-center justify-between bg-slate-50/50">
                            <span class="text-xs text-slate-400">Click "View Record" to inspect cutoff timesheets</span>
                            <div class="flex items-center gap-2">
                                <button id="prev" class="px-3 py-1.5 rounded-lg border border-slate-200 bg-white hover:bg-slate-50 text-slate-700 text-xs font-semibold shadow-2xs transition-colors">
                                    <i class="fa fa-chevron-left text-[10px] mr-1"></i> Prev
                                </button>
                                <button id="next" class="px-3 py-1.5 rounded-lg border border-slate-200 bg-white hover:bg-slate-50 text-slate-700 text-xs font-semibold shadow-2xs transition-colors">
                                    Next <i class="fa fa-chevron-right text-[10px] ml-1"></i>
                                </button>
                            </div>
                        </div>
                    </div>

                </div>
            </main>
        </div>
    </div>

    <!-- Timesheet Detail Modal -->
    <div id="backdrop" class="modal-backdrop z-[90]"></div>
    <div id="modal" class="modal z-[100]" aria-hidden="true">
        <div class="modal-panel">
            <!-- Modal Header -->
            <div class="modal-head">
                <div class="flex items-center gap-3">
                    <div class="w-10 h-10 rounded-xl bg-indigo-50 border border-indigo-100 text-indigo-600 flex items-center justify-center text-base shadow-xs shrink-0">
                        <i class="fa-solid fa-clock-rotate-left"></i>
                    </div>
                    <div>
                        <div class="text-sm font-bold text-slate-900 leading-tight" id="detailUser">—</div>
                        <div class="text-[11px] text-slate-400 mt-0.5" id="detailRange">—</div>
                    </div>
                </div>
                <div class="flex items-center gap-2">
                    <button id="btnCSV" type="button" class="px-3.5 py-1.5 rounded-xl text-xs font-bold bg-white border border-slate-200 text-slate-700 hover:bg-slate-50 hover:border-slate-300 shadow-2xs inline-flex items-center gap-1.5 transition-all">
                        <i class="fa-solid fa-file-csv text-emerald-600 text-sm"></i> Export CSV
                    </button>
                    <button id="btnClose" type="button" class="w-8 h-8 rounded-full text-slate-400 hover:text-slate-600 hover:bg-slate-200/60 flex items-center justify-center transition-colors" aria-label="Close">
                        <i class="fa fa-times text-sm"></i>
                    </button>
                </div>
            </div>

            <!-- Modal Content -->
            <div class="modal-body space-y-4 subtle-scroll">

                <!-- Cut-Off & Date Controls Card -->
                <div class="p-3.5 rounded-xl bg-slate-50 border border-slate-200/80 space-y-3">
                    <div class="flex flex-col md:flex-row md:items-end justify-between gap-3 text-xs">
                        <!-- Cut-Off Pills -->
                        <div>
                            <label class="block text-[11px] font-bold text-slate-500 uppercase tracking-wider mb-1.5">Cut-Off Period</label>
                            <div class="flex items-center gap-1.5">
                                <button id="pillFirst" type="button" class="pill" data-cutoff="first">
                                    <i class="fa-regular fa-calendar-days text-[11px] mr-1"></i> 1st Half (1–15)
                                </button>
                                <button id="pillSecond" type="button" class="pill" data-cutoff="second">
                                    <i class="fa-regular fa-calendar-days text-[11px] mr-1"></i> 2nd Half (16–31)
                                </button>
                            </div>
                        </div>

                        <!-- Year & Month Selectors -->
                        <div class="flex items-center gap-2">
                            <div>
                                <label class="block text-[11px] font-bold text-slate-500 uppercase tracking-wider mb-1">Year</label>
                                <input id="year" type="number" class="input py-1 px-2.5 text-xs w-24 bg-white font-medium" />
                            </div>
                            <div>
                                <label class="block text-[11px] font-bold text-slate-500 uppercase tracking-wider mb-1">Month</label>
                                <select id="month" class="input py-1 px-2.5 text-xs w-24 bg-white font-medium"></select>
                            </div>
                        </div>

                        <!-- Custom Date Toggle -->
                        <div class="pt-1 md:pt-0">
                            <label class="inline-flex items-center gap-2 cursor-pointer text-xs font-semibold text-slate-700 bg-white px-3 py-1.5 rounded-lg border border-slate-200 hover:bg-slate-50 transition-colors">
                                <input id="customToggle" type="checkbox" class="w-4 h-4 rounded text-indigo-600 focus:ring-indigo-500 border-slate-300" />
                                <span>Custom Date Range</span>
                            </label>
                        </div>
                    </div>

                    <!-- Custom Date Range (Hidden by default) -->
                    <div class="mode-custom hidden grid grid-cols-1 sm:grid-cols-2 gap-3 pt-2 border-t border-slate-200/70 text-xs">
                        <div>
                            <label class="block text-[11px] font-bold text-slate-500 uppercase tracking-wider mb-1">From Date</label>
                            <input id="dateFrom" type="date" class="input w-full py-1 text-xs bg-white font-medium" />
                        </div>
                        <div>
                            <label class="block text-[11px] font-bold text-slate-500 uppercase tracking-wider mb-1">To Date</label>
                            <input id="dateTo" type="date" class="input w-full py-1 text-xs bg-white font-medium" />
                        </div>
                    </div>
                </div>

                <!-- KPI Totals Bar -->
                <div class="flex items-center justify-between p-3 rounded-xl bg-indigo-50/70 border border-indigo-100 text-xs">
                    <span class="font-semibold text-indigo-900 flex items-center gap-1.5">
                        <i class="fa-solid fa-hourglass-end text-indigo-600"></i> Cutoff Summary:
                    </span>
                    <div id="totals" class="font-bold text-indigo-900 flex items-center gap-2">
                        Total Worked: <span id="totalHMS" class="mono text-sm px-2.5 py-0.5 rounded-md bg-white border border-indigo-200 text-indigo-700 shadow-2xs">00:00:00</span>
                    </div>
                </div>

                <!-- Records Table -->
                <div class="overflow-hidden rounded-xl border border-slate-200 bg-white">
                    <div class="overflow-x-auto">
                        <table class="min-w-full text-xs text-left border-collapse">
                            <thead>
                                <tr class="bg-slate-50 border-b border-slate-200/80 text-[11px] font-bold text-slate-500 uppercase tracking-wider">
                                    <th class="py-2.5 px-3.5">Work Date</th>
                                    <th class="py-2.5 px-3.5 text-center">Time In</th>
                                    <th class="py-2.5 px-3.5 text-center">Break In</th>
                                    <th class="py-2.5 px-3.5 text-center">Break Out</th>
                                    <th class="py-2.5 px-3.5 text-center">Time Out</th>
                                    <th class="py-2.5 px-3.5 text-center">Source</th>
                                    <th class="py-2.5 px-3.5 text-center">Worked Hours</th>
                                </tr>
                            </thead>
                            <tbody id="recBody" class="divide-y divide-slate-100 text-slate-700">
                                <tr>
                                    <td colspan="7" class="py-8 px-4 text-center text-slate-400">
                                        <i class="fa fa-spinner fa-spin text-base mb-1 block text-indigo-500"></i>
                                        Loading punch logs...
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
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

        function renderSourceBadge(r, userId, employeeName) {
            const src = r.attendance_source || '';
            if (src === 'face_recognition') {
                return `<button type="button" data-face-capture-user="${escapeHtml(userId)}" data-face-capture-date="${escapeHtml(r.work_date)}" data-face-capture-name="${escapeHtml(employeeName || '')}" class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[10px] font-bold bg-violet-50 text-violet-700 border border-violet-200 hover:bg-violet-100 hover:border-violet-300 cursor-pointer whitespace-nowrap transition" title="Click to view captured face photo(s)"><i class="fa-solid fa-camera text-[9px]"></i> Face Recognition <i class="fa-regular fa-eye text-[9px] opacity-75"></i></button>`;
            }
            if (src === 'web_geotag') {
                const locTitle = r.time_in_address || (r.time_in_lat != null && r.time_in_lng != null ? `${r.time_in_lat}, ${r.time_in_lng}` : 'Geotagged Web Punch');
                return `<span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[10px] font-bold bg-emerald-50 text-emerald-700 border border-emerald-200 whitespace-nowrap" title="${escapeHtml(locTitle)}"><i class="fa-solid fa-location-dot text-[9px]"></i> Web (Geotag)</span>`;
            }
            if (src === 'web') {
                return `<span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[10px] font-bold bg-sky-50 text-sky-700 border border-sky-200 whitespace-nowrap" title="Clocked via Web Portal"><i class="fa-solid fa-globe text-[9px]"></i> Web</span>`;
            }
            return `<span class="text-slate-300">—</span>`;
        }

        // Formatting helper: YYYY-MM-DD -> "NOV 11, 2025"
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
            const time = parts[1];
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
            monthEl.innerHTML = Array.from({ length: 12 }).map((_, i) => {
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
            empBody.innerHTML = `<tr><td colspan="5" class="py-12 px-4 text-center text-slate-400"><i class="fa fa-spinner fa-spin text-xl mb-2 block text-indigo-500"></i>Loading employees...</td></tr>`;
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
                empBody.innerHTML = `<tr><td colspan="5" class="py-8 px-4 text-center text-rose-600 font-semibold"><i class="fa fa-triangle-exclamation mr-1.5"></i>${escapeHtml(json.error || 'Failed to load')}</td></tr>`;
                return;
            }
            const d = json.data;
            lastTZ = d.tz_name || tz.value;
            tzLabel.innerHTML = `<i class="fa-solid fa-earth-americas text-indigo-500 text-[10px]"></i> Timezone: ${escapeHtml(lastTZ)}`;
            pages = d.pages || 1;

            const items = d.items || [];
            if (items.length === 0) {
                empBody.innerHTML = `
                    <tr>
                        <td colspan="5" class="py-12 px-4 text-center">
                            <div class="w-12 h-12 rounded-full bg-slate-100 text-slate-400 flex items-center justify-center mx-auto mb-2 text-lg">
                                <i class="fa-regular fa-user"></i>
                            </div>
                            <p class="text-sm font-semibold text-slate-700">No employees found</p>
                            <p class="text-xs text-slate-400 mt-0.5">Try searching with a different name or keyword.</p>
                        </td>
                    </tr>
                `;
            } else {
                empBody.innerHTML = items.map(it => {
                    const initials = (it.name || 'U').split(' ').map(n => n[0]).join('').substring(0, 2).toUpperCase();
                    return `
                        <tr class="hover:bg-slate-50/80 transition-colors border-b border-slate-100">
                            <td class="py-3 px-4">
                                <div class="flex items-center gap-2.5">
                                    <div class="w-8 h-8 rounded-full bg-indigo-100 text-indigo-700 font-bold flex items-center justify-center text-xs shrink-0 shadow-2xs">
                                        ${escapeHtml(initials)}
                                    </div>
                                    <div class="font-bold text-slate-800 leading-tight">
                                        ${escapeHtml(it.name)}
                                    </div>
                                </div>
                            </td>
                            <td class="py-3 px-4 font-mono text-slate-600">@${escapeHtml(it.username || '—')}</td>
                            <td class="py-3 px-4 text-slate-600">${escapeHtml(it.email || '—')}</td>
                            <td class="py-3 px-4">
                                ${it.position 
                                    ? `<span class="px-2 py-0.5 rounded-md bg-slate-100 text-slate-600 font-medium text-[11px] border border-slate-200/60">${escapeHtml(it.position)}</span>` 
                                    : `<span class="text-slate-400">—</span>`}
                            </td>
                            <td class="py-3 px-4 text-center">
                                <button type="button" class="px-3 py-1.5 rounded-xl bg-indigo-50 hover:bg-indigo-100 text-indigo-700 font-bold text-xs border border-indigo-100 inline-flex items-center gap-1.5 transition-all shadow-2xs" 
                                        data-user="${it.user_id}" data-name="${encodeURIComponent(it.name)}" data-username="${encodeURIComponent(it.username || '')}">
                                    <i class="fa-solid fa-clipboard-list"></i> View Timesheet
                                </button>
                            </td>
                        </tr>
                    `;
                }).join('');
            }
            empCount.textContent = `Showing page ${page} of ${pages} • ${d.total} employees`;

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
        q.addEventListener('keydown', (e) => {
            if (e.key === 'Enter') {
                page = 1;
                loadEmployees().catch(console.error);
            }
        });
        btnReset.addEventListener('click', () => {
            q.value = '';
            page = 1;
            loadEmployees().catch(console.error);
        });

        // Detail state
        let currentUserId = null;
        let currentUserLabel = '';
        let currentCutoff = 'first';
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
            currentUserLabel = `${name}${username ? ' (@' + username + ')' : ''}`;
            document.getElementById('detailUser').textContent = currentUserLabel;

            setCutoffPills(computeDefaultCutoffToday());
            toggleCustomUI(false);

            const iso = new Date().toISOString().slice(0, 10);
            dateFrom.value = iso;
            dateTo.value = iso;

            openModal();
            loadDetails().catch(console.error);
        }

        function rangeLabelText(data) {
            if (!data?.range) return '—';
            const r = data.range;
            if (r.mode === 'custom') {
                return `Custom Range: ${fmtDatePrettyYMD(r.date_from)} → ${fmtDatePrettyYMD(r.date_to)}`;
            }
            const txt = r.cutoff === 'first' ? '1st Cut-Off (1–15)' : '2nd Cut-Off (16–31)';
            return `${txt} • ${r.year}-${String(r.month).padStart(2,'0')}`;
        }

        async function loadDetails() {
            if (!currentUserId) return;
            recBody.innerHTML = `<tr><td colspan="7" class="py-8 px-4 text-center text-slate-400"><i class="fa fa-spinner fa-spin text-base mb-1 block text-indigo-500"></i>Loading punch records...</td></tr>`;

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

            try {
                const res = await fetch(`${API}?${qs.toString()}`, {
                    cache: 'no-store'
                });
                const json = await res.json();
                if (!json.success) {
                    recBody.innerHTML = `<tr><td colspan="7" class="py-6 text-center text-rose-600 font-semibold">${escapeHtml(json.error || 'Failed to load')}</td></tr>`;
                    return;
                }

                const d = json.data;
                tzLabel.innerHTML = `<i class="fa-solid fa-earth-americas text-indigo-500 text-[10px]"></i> Timezone: ${escapeHtml(d.tz_name)}`;
                detailRange.textContent = rangeLabelText(d);
                totalHMS.textContent = d.total_worked_hms || '00:00:00';

                const rows = d.items || [];
                if (rows.length === 0) {
                    recBody.innerHTML = `
                        <tr>
                            <td colspan="7" class="py-8 text-center text-slate-400">
                                <i class="fa-regular fa-calendar-xmark text-lg mb-1 block"></i>
                                No attendance records logged for this cutoff period.
                            </td>
                        </tr>
                    `;
                    return;
                }
                recBody.innerHTML = rows.map(r => {
                    const hasWorked = (r.worked_hms && r.worked_hms !== '00:00:00');
                    return `
                        <tr class="hover:bg-slate-50/80 transition-colors border-b border-slate-100">
                            <td class="py-2.5 px-3.5 font-bold text-slate-800">${fmtDatePrettyYMD(r.work_date)}</td>
                            <td class="py-2.5 px-3.5 mono text-center">
                                <div class="inline-flex items-center justify-center gap-1.5">
                                    <span class="font-semibold text-slate-800">${fmtTimeOnly(r.time_in || '—')}</span>
                                    ${(r.time_in_lat != null && r.time_in_lng != null)
                                        ? `<a href="https://www.google.com/maps?q=${encodeURIComponent(r.time_in_lat)},${encodeURIComponent(r.time_in_lng)}" 
                                              target="_blank" rel="noopener noreferrer" 
                                              class="inline-flex items-center justify-center w-5 h-5 rounded-md bg-indigo-50 hover:bg-indigo-600 text-indigo-600 hover:text-white border border-indigo-200 shadow-2xs transition text-[10px]" 
                                              title="${escapeHtml(r.time_in_address || `${r.time_in_lat}, ${r.time_in_lng}`)} — View on Google Maps">
                                            <i class="fa-solid fa-location-dot"></i>
                                           </a>`
                                        : ''}
                                </div>
                            </td>
                            <td class="py-2.5 px-3.5 mono text-center text-slate-600">${fmtTimeOnly(r.break_in || '—')}</td>
                            <td class="py-2.5 px-3.5 mono text-center text-slate-600">${fmtTimeOnly(r.break_out || '—')}</td>
                            <td class="py-2.5 px-3.5 mono text-center font-semibold text-slate-800">${fmtTimeOnly(r.time_out || '—')}</td>
                            <td class="py-2.5 px-3.5 text-center">${renderSourceBadge(r, currentUserId, (detailUser && detailUser.textContent) || '')}</td>
                            <td class="py-2.5 px-3.5 mono text-center ${hasWorked ? 'font-bold text-indigo-700' : 'text-slate-400'}">${escapeHtml(r.worked_hms || '00:00:00')}</td>
                        </tr>
                    `;
                }).join('');
            } catch (err) {
                recBody.innerHTML = `<tr><td colspan="7" class="py-6 text-center text-rose-600 font-semibold">${escapeHtml(err.message)}</td></tr>`;
            }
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

        // CSV export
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
    <script src="../assets/js/face_capture_viewer.js"></script>
</body>

</html>
