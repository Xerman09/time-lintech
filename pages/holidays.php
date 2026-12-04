<?php
$parent = '../';
require_once $parent . 'modules/auth.php';
include_once $parent . 'modules/function.php';
include_once $parent . 'assets/modules/nav_bar.php';
include_once $parent . 'assets/modules/sidebar.php';
include_once $parent . 'assets/modules/link_list.php';
include_once $parent . 'assets/modules/script_list.php';
require_login();

$role = strtolower(trim((string)($_SESSION['role'] ?? 'employee')));
if (!in_array($role, ['admin', 'superadmin'], true)) {
    header('Location: shifts.php');
    exit;
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <title>Holiday Registration · WorkSync</title>
    <?php app_favicon(); ?>

    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css" />

    <style>
        body { font-family: 'Outfit', sans-serif; }
        .main-body { max-height: calc(100vh - 4rem); overflow-y: auto; }
        .card {
            background: #ffffff;
            border: 1px solid rgba(226, 232, 240, 0.9);
            border-radius: 1rem;
            box-shadow: 0 1px 3px rgba(0, 0, 0, 0.04);
        }
        .dark .card {
            background: #0f172a;
            border-color: #1e293b;
        }
        .mono {
            font-variant-numeric: tabular-nums;
            font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, "Liberation Mono", "Courier New", monospace;
        }
        .input {
            border: 1px solid #e2e8f0;
            border-radius: 0.625rem;
            padding: 0.5rem 0.75rem;
            width: 100%;
            background: #ffffff;
            transition: all 0.2s;
        }
        .dark .input {
            background: #1e293b;
            border-color: #334155;
            color: #f1f5f9;
        }
        .input:focus {
            outline: none;
            border-color: #4f46e5;
            box-shadow: 0 0 0 3px rgba(79, 70, 229, 0.14);
        }
        .btn-primary {
            background: linear-gradient(135deg, #4f46e5 0%, #6366f1 100%);
            color: #ffffff;
            box-shadow: 0 4px 12px rgba(79, 70, 229, 0.25);
        }
        .btn-primary:hover:not(:disabled) {
            box-shadow: 0 6px 16px rgba(79, 70, 229, 0.35);
            transform: translateY(-1px);
        }
        .hol-table th {
            font-size: 11px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.03em;
            white-space: nowrap;
            padding: 0.7rem 0.85rem;
        }
        .hol-table td {
            padding: 0.7rem 0.85rem;
            font-size: 13px;
        }
        .paid-choice-card {
            border: 2px solid #e2e8f0;
            border-radius: 0.85rem;
            padding: 0.75rem 0.9rem;
            cursor: pointer;
            transition: all 0.15s ease;
        }
        .dark .paid-choice-card {
            border-color: #334155;
            background: rgba(30, 41, 59, 0.5);
        }
        .paid-choice-card.selected-paid {
            border-color: #10b981;
            background: rgba(16, 185, 129, 0.08);
        }
        .paid-choice-card.selected-unpaid {
            border-color: #f59e0b;
            background: rgba(245, 158, 11, 0.08);
        }
    </style>
</head>

<body class="bg-slate-50 text-slate-800 antialiased">
    <div class="min-h-screen w-full flex">
        <?php sidebar('holidays'); ?>
        <div class="flex-1 flex flex-col min-w-0">
            <?php navbar(); ?>

            <main class="flex-1 main-body">
                <div class="mx-auto max-w-[1400px] px-4 sm:px-6 py-6 space-y-5">

                    <!-- Page Header -->
                    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                        <div class="flex items-center gap-3.5">
                            <div class="w-11 h-11 rounded-2xl bg-amber-50 border border-amber-200/70 text-amber-600 flex items-center justify-center text-lg shadow-sm shrink-0">
                                <i class="fa-solid fa-calendar-plus"></i>
                            </div>
                            <div>
                                <h1 class="text-2xl font-bold text-slate-800 tracking-tight">Holiday Registration</h1>
                                <p class="text-xs sm:text-sm text-slate-500 mt-0.5">
                                    Register company, regular, and special holidays and tag whether each holiday is <strong>Paid</strong> or <strong>Unpaid</strong>. Paid holidays automatically sync with the DTR Generator.
                                </p>
                            </div>
                        </div>

                        <div class="flex items-center gap-2 shrink-0">
                            <button type="button" id="addHolidayBtn"
                                class="btn-primary px-4 py-2.5 rounded-xl text-xs sm:text-sm font-bold inline-flex items-center gap-2 transition-all">
                                <i class="fa-solid fa-plus"></i>
                                <span>Register Holiday</span>
                            </button>
                        </div>
                    </div>

                    <!-- KPI Summary Cards -->
                    <div class="grid grid-cols-2 lg:grid-cols-4 gap-3.5">
                        <div class="card p-4 flex items-center justify-between">
                            <div>
                                <div class="text-[11px] font-bold uppercase tracking-wider text-slate-400">Total Holidays</div>
                                <div id="kpiTotal" class="text-2xl font-extrabold text-slate-800 mono mt-1">0</div>
                            </div>
                            <div class="w-10 h-10 rounded-xl bg-slate-100 text-slate-600 flex items-center justify-center">
                                <i class="fa-solid fa-calendar-days"></i>
                            </div>
                        </div>
                        <div class="card p-4 flex items-center justify-between">
                            <div>
                                <div class="text-[11px] font-bold uppercase tracking-wider text-emerald-600">Paid Holidays</div>
                                <div id="kpiPaid" class="text-2xl font-extrabold text-emerald-600 mono mt-1">0</div>
                            </div>
                            <div class="w-10 h-10 rounded-xl bg-emerald-50 text-emerald-600 flex items-center justify-center">
                                <i class="fa-solid fa-sack-dollar"></i>
                            </div>
                        </div>
                        <div class="card p-4 flex items-center justify-between">
                            <div>
                                <div class="text-[11px] font-bold uppercase tracking-wider text-amber-600">Unpaid Holidays</div>
                                <div id="kpiUnpaid" class="text-2xl font-extrabold text-amber-600 mono mt-1">0</div>
                            </div>
                            <div class="w-10 h-10 rounded-xl bg-amber-50 text-amber-600 flex items-center justify-center">
                                <i class="fa-solid fa-ban"></i>
                            </div>
                        </div>
                        <div class="card p-4 flex items-center justify-between">
                            <div>
                                <div class="text-[11px] font-bold uppercase tracking-wider text-indigo-600">Upcoming</div>
                                <div id="kpiUpcoming" class="text-2xl font-extrabold text-indigo-600 mono mt-1">0</div>
                            </div>
                            <div class="w-10 h-10 rounded-xl bg-indigo-50 text-indigo-600 flex items-center justify-center">
                                <i class="fa-solid fa-clock"></i>
                            </div>
                        </div>
                    </div>

                    <!-- Filters & Table Card -->
                    <section class="card overflow-hidden">
                        <div class="p-4 sm:p-5 border-b border-slate-100 grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-12 gap-3 items-end">
                            <div class="lg:col-span-2">
                                <label for="yearFilter" class="block text-[11px] font-bold uppercase tracking-wider text-slate-400 mb-1">Year</label>
                                <select id="yearFilter" class="input text-xs font-semibold">
                                    <option value="all">All Years</option>
                                </select>
                            </div>
                            <div class="lg:col-span-3">
                                <label for="paidFilter" class="block text-[11px] font-bold uppercase tracking-wider text-slate-400 mb-1">Pay Status</label>
                                <select id="paidFilter" class="input text-xs font-semibold">
                                    <option value="all">All (Paid &amp; Unpaid)</option>
                                    <option value="1">Paid Only</option>
                                    <option value="0">Unpaid Only</option>
                                </select>
                            </div>
                            <div class="lg:col-span-3">
                                <label for="typeFilter" class="block text-[11px] font-bold uppercase tracking-wider text-slate-400 mb-1">Holiday Type</label>
                                <select id="typeFilter" class="input text-xs font-semibold">
                                    <option value="all">All Types</option>
                                    <option value="Regular">Regular Holiday</option>
                                    <option value="Special Non-Working">Special Non-Working</option>
                                    <option value="Special Working">Special Working</option>
                                    <option value="Company">Company Holiday</option>
                                    <option value="Working">Working</option>
                                </select>
                            </div>
                            <div class="lg:col-span-4">
                                <label for="searchInput" class="block text-[11px] font-bold uppercase tracking-wider text-slate-400 mb-1">Search</label>
                                <div class="relative">
                                    <input type="text" id="searchInput" class="input pl-9 text-xs" placeholder="Search holiday name, notes, department..." />
                                    <i class="fa-solid fa-magnifying-glass absolute left-3 top-1/2 -translate-y-1/2 text-slate-400 text-xs"></i>
                                </div>
                            </div>
                        </div>

                        <div class="overflow-x-auto">
                            <table class="min-w-full hol-table">
                                <thead>
                                    <tr class="bg-slate-50 text-slate-500 border-b border-slate-200/80 text-left">
                                        <th>Date</th>
                                        <th>Holiday Name</th>
                                        <th>Type</th>
                                        <th>Applies To</th>
                                        <th class="text-center">Pay Tag</th>
                                        <th class="text-center w-32">Actions</th>
                                    </tr>
                                </thead>
                                <tbody id="holidaysTbody" class="divide-y divide-slate-100">
                                    <tr>
                                        <td colspan="6" class="py-10 text-center text-slate-400 text-sm">Loading holidays...</td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                    </section>

                </div>
            </main>
        </div>
    </div>

    <!-- Register / Edit Holiday Modal -->
    <div id="holidayModal" class="fixed inset-0 z-50 hidden bg-slate-900/60 backdrop-blur-sm flex items-center justify-center p-4">
        <div class="bg-white dark:bg-slate-900 rounded-2xl shadow-2xl border border-slate-200 dark:border-slate-700 max-w-lg w-full overflow-hidden">
            <div class="px-5 py-4 border-b border-slate-100 dark:border-slate-800 flex items-center justify-between bg-slate-50/70 dark:bg-slate-800/60">
                <div class="flex items-center gap-2.5">
                    <span class="w-9 h-9 rounded-xl bg-amber-50 text-amber-600 border border-amber-200 flex items-center justify-center">
                        <i class="fa-solid fa-calendar-plus"></i>
                    </span>
                    <div>
                        <h3 id="modalTitle" class="text-base font-bold text-slate-800">Register Holiday</h3>
                        <p class="text-xs text-slate-500">Tag whether employees receive holiday pay for this date.</p>
                    </div>
                </div>
                <button type="button" id="closeModalBtn" class="text-slate-400 hover:text-slate-600 text-xl leading-none px-1">&times;</button>
            </div>

            <form id="holidayForm" class="p-5 space-y-4">
                <input type="hidden" id="holId" value="" />

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5">
                    <div class="sm:col-span-2">
                        <label for="holName" class="block text-xs font-bold uppercase tracking-wider text-slate-500 mb-1">
                            Holiday Name <span class="text-rose-500">*</span>
                        </label>
                        <input type="text" id="holName" class="input text-sm font-medium" maxlength="255" placeholder="e.g. Thanksgiving Day, Independence Day" required />
                    </div>

                    <div>
                        <label for="holDate" class="block text-xs font-bold uppercase tracking-wider text-slate-500 mb-1">
                            Holiday Date <span class="text-rose-500">*</span>
                        </label>
                        <input type="date" id="holDate" class="input text-sm" required />
                    </div>

                    <div>
                        <label for="holType" class="block text-xs font-bold uppercase tracking-wider text-slate-500 mb-1">
                            Holiday Type
                        </label>
                        <select id="holType" class="input text-sm font-medium">
                            <option value="Regular">Regular Holiday</option>
                            <option value="Special Non-Working">Special Non-Working</option>
                            <option value="Special Working">Special Working</option>
                            <option value="Company">Company Holiday</option>
                        </select>
                    </div>
                </div>

                <!-- Paid / Unpaid Tag Selector -->
                <div>
                    <label class="block text-xs font-bold uppercase tracking-wider text-slate-500 mb-1.5">
                        Pay Tag <span class="text-rose-500">*</span>
                    </label>
                    <div class="grid grid-cols-2 gap-3">
                        <label id="paidChoiceCard" class="paid-choice-card selected-paid flex items-start gap-2.5 select-none">
                            <input type="radio" name="is_paid" id="holPaidYes" value="1" class="mt-0.5 text-emerald-600 focus:ring-emerald-500" checked />
                            <div class="min-w-0">
                                <div class="text-xs font-bold text-emerald-700 flex items-center gap-1.5">
                                    <i class="fa-solid fa-sack-dollar"></i>
                                    <span>Paid Holiday</span>
                                </div>
                                <p class="text-[11px] text-slate-500 mt-0.5">Auto-included as a paid day in DTR.</p>
                            </div>
                        </label>

                        <label id="unpaidChoiceCard" class="paid-choice-card flex items-start gap-2.5 select-none">
                            <input type="radio" name="is_paid" id="holPaidNo" value="0" class="mt-0.5 text-amber-600 focus:ring-amber-500" />
                            <div class="min-w-0">
                                <div class="text-xs font-bold text-amber-700 flex items-center gap-1.5">
                                    <i class="fa-solid fa-ban"></i>
                                    <span>Not Paid (Unpaid)</span>
                                </div>
                                <p class="text-[11px] text-slate-500 mt-0.5">No work, no pay — excluded from DTR paid days.</p>
                            </div>
                        </label>
                    </div>
                </div>

                <div>
                    <label for="holDept" class="block text-xs font-bold uppercase tracking-wider text-slate-500 mb-1">
                        Applies To Department
                    </label>
                    <select id="holDept" class="input text-sm font-medium">
                        <option value="">All Departments (Company-wide)</option>
                    </select>
                </div>

                <div>
                    <label for="holDesc" class="block text-xs font-bold uppercase tracking-wider text-slate-500 mb-1">
                        Notes / Description <span class="text-slate-400 font-normal normal-case">(optional)</span>
                    </label>
                    <textarea id="holDesc" rows="2" maxlength="500" class="input text-sm" placeholder="Optional payroll notes or holiday proclamation details..."></textarea>
                </div>

                <div class="flex items-center justify-end gap-2 pt-3 border-t border-slate-100 dark:border-slate-800">
                    <button type="button" id="cancelModalBtn" class="px-4 py-2 rounded-xl text-xs font-semibold bg-slate-100 hover:bg-slate-200 text-slate-700">Cancel</button>
                    <button type="submit" id="saveHolidayBtn" class="btn-primary px-5 py-2 rounded-xl text-xs font-bold inline-flex items-center gap-1.5">
                        <i class="fa-solid fa-check"></i>
                        <span>Save Holiday</span>
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- Toast Container -->
    <div id="toastContainer" class="fixed bottom-5 right-5 z-[60] flex flex-col gap-2 max-w-sm"></div>

    <?= script_list() ?>

    <script>
        (function () {
            const API_URL = '../api/holidays.php';
            let yearsPopulated = false;
            let searchTimer = null;

            // DOM
            const kpiTotalEl       = document.getElementById('kpiTotal');
            const kpiPaidEl        = document.getElementById('kpiPaid');
            const kpiUnpaidEl      = document.getElementById('kpiUnpaid');
            const kpiUpcomingEl    = document.getElementById('kpiUpcoming');
            const yearFilterEl     = document.getElementById('yearFilter');
            const paidFilterEl     = document.getElementById('paidFilter');
            const typeFilterEl     = document.getElementById('typeFilter');
            const searchInputEl    = document.getElementById('searchInput');
            const tbodyEl          = document.getElementById('holidaysTbody');

            const addHolidayBtn    = document.getElementById('addHolidayBtn');
            const modalEl          = document.getElementById('holidayModal');
            const modalTitleEl     = document.getElementById('modalTitle');
            const closeModalBtn    = document.getElementById('closeModalBtn');
            const cancelModalBtn   = document.getElementById('cancelModalBtn');
            const holidayForm      = document.getElementById('holidayForm');
            const saveHolidayBtn   = document.getElementById('saveHolidayBtn');

            const holIdEl          = document.getElementById('holId');
            const holNameEl        = document.getElementById('holName');
            const holDateEl        = document.getElementById('holDate');
            const holTypeEl        = document.getElementById('holType');
            const holDeptEl        = document.getElementById('holDept');
            const holDescEl        = document.getElementById('holDesc');
            const holPaidYesEl     = document.getElementById('holPaidYes');
            const holPaidNoEl      = document.getElementById('holPaidNo');
            const paidCardEl       = document.getElementById('paidChoiceCard');
            const unpaidCardEl     = document.getElementById('unpaidChoiceCard');

            function escapeHtml(s) {
                return String(s ?? '').replace(/[&<>"']/g, m => ({
                    '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#039;'
                }[m]));
            }

            function showToast(msg, type = 'success') {
                const container = document.getElementById('toastContainer');
                const bg = type === 'error' ? 'bg-rose-600' : (type === 'info' ? 'bg-slate-800' : 'bg-emerald-600');
                const toast = document.createElement('div');
                toast.className = `px-4 py-3 rounded-xl shadow-lg text-white text-sm font-medium flex items-center gap-2 ${bg}`;
                toast.innerHTML = `<i class="fa-solid ${type === 'error' ? 'fa-circle-exclamation' : 'fa-circle-check'}"></i><span>${escapeHtml(msg)}</span>`;
                container.appendChild(toast);
                setTimeout(() => {
                    toast.style.opacity = '0';
                    toast.style.transition = 'opacity 0.25s';
                    setTimeout(() => toast.remove(), 260);
                }, 3000);
            }

            function fmtHolidayDate(ymd) {
                if (!/^\d{4}-\d{2}-\d{2}$/.test(String(ymd || ''))) return { main: ymd || '—', sub: '' };
                const [y, m, d] = ymd.split('-').map(Number);
                const dt = new Date(y, m - 1, d);
                return {
                    main: dt.toLocaleDateString('en-US', { month: 'short', day: '2-digit', year: 'numeric' }),
                    sub: dt.toLocaleDateString('en-US', { weekday: 'long' }),
                };
            }

            function syncPaidChoiceCards() {
                const isPaid = holPaidYesEl.checked;
                paidCardEl.classList.toggle('selected-paid', isPaid);
                unpaidCardEl.classList.toggle('selected-unpaid', !isPaid);
            }

            function typeBadge(type) {
                if (type === 'Regular') {
                    return '<span class="inline-flex items-center px-2.5 py-0.5 rounded-md text-[11px] font-bold bg-indigo-50 text-indigo-700 border border-indigo-200/80">Regular</span>';
                }
                if (type === 'Special Non-Working') {
                    return '<span class="inline-flex items-center px-2.5 py-0.5 rounded-md text-[11px] font-bold bg-purple-50 text-purple-700 border border-purple-200/80">Special Non-Working</span>';
                }
                if (type === 'Special Working' || type === 'Working') {
                    return `<span class="inline-flex items-center px-2.5 py-0.5 rounded-md text-[11px] font-semibold bg-sky-50 text-sky-700 border border-sky-200/80">${escapeHtml(type)}</span>`;
                }
                return `<span class="inline-flex items-center px-2.5 py-0.5 rounded-md text-[11px] font-semibold bg-slate-100 text-slate-700 border border-slate-200">${escapeHtml(type)}</span>`;
            }

            async function loadDepartments() {
                try {
                    const res = await fetch(`${API_URL}?action=departments&_t=${Date.now()}`, {
                        credentials: 'same-origin',
                        cache: 'no-store'
                    });
                    const json = await res.json();
                    if (!json.success) return;
                    const list = json.data || [];
                    holDeptEl.innerHTML = '<option value="">All Departments (Company-wide)</option>' +
                        list.map(d => `<option value="${d.id}">${escapeHtml(d.dept_name)}</option>`).join('');
                } catch (e) {}
            }

            async function loadHolidays() {
                const params = new URLSearchParams({
                    action: 'list',
                    year: yearFilterEl.value || 'all',
                    is_paid: paidFilterEl.value || 'all',
                    type: typeFilterEl.value || 'all',
                    q: searchInputEl.value.trim(),
                    _t: String(Date.now()),
                });

                try {
                    const res = await fetch(`${API_URL}?${params.toString()}`, {
                        credentials: 'same-origin',
                        cache: 'no-store'
                    });
                    const json = await res.json();
                    if (!json.success) throw new Error(json.error || 'Failed to load holidays.');

                    const data = json.data;
                    const items = data.items || [];
                    const s = data.summary || { total: 0, paid: 0, unpaid: 0, upcoming: 0 };

                    kpiTotalEl.textContent    = String(s.total);
                    kpiPaidEl.textContent     = String(s.paid);
                    kpiUnpaidEl.textContent   = String(s.unpaid);
                    kpiUpcomingEl.textContent = String(s.upcoming);

                    if (!yearsPopulated && Array.isArray(data.years)) {
                        const cur = String(new Date().getFullYear());
                        yearFilterEl.innerHTML = '<option value="all">All Years</option>' +
                            data.years.map(y => `<option value="${y}">${y}</option>`).join('');
                        if (data.years.includes(Number(cur))) {
                            yearFilterEl.value = cur;
                        }
                        yearsPopulated = true;
                    }

                    if (!items.length) {
                        tbodyEl.innerHTML = `
                            <tr>
                                <td colspan="6" class="py-12 text-center text-slate-400 text-sm">
                                    <div class="w-12 h-12 mx-auto mb-3 rounded-2xl bg-slate-100 text-slate-400 flex items-center justify-center text-lg">
                                        <i class="fa-solid fa-calendar-xmark"></i>
                                    </div>
                                    No holidays registered for the current filters. Click <strong>Register Holiday</strong> to add one.
                                </td>
                            </tr>`;
                        return;
                    }

                    const todayStr = new Date().toISOString().slice(0, 10);
                    tbodyEl.innerHTML = items.map(h => {
                        const df = fmtHolidayDate(h.holiday_date);
                        const isPaid = Number(h.is_paid) === 1;
                        const isPast = h.holiday_date < todayStr;
                        const paidBadge = isPaid
                            ? `<button type="button" data-toggle-paid="${h.id}" data-next-paid="0" title="Click to switch to Unpaid"
                                   class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-xs font-bold bg-emerald-50 hover:bg-emerald-100 text-emerald-700 border border-emerald-200 transition-colors">
                                   <i class="fa-solid fa-sack-dollar text-[10px]"></i> Paid
                               </button>`
                            : `<button type="button" data-toggle-paid="${h.id}" data-next-paid="1" title="Click to switch to Paid"
                                   class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-xs font-bold bg-amber-50 hover:bg-amber-100 text-amber-700 border border-amber-200 transition-colors">
                                   <i class="fa-solid fa-ban text-[10px]"></i> Unpaid
                               </button>`;

                        const scopeHtml = h.dept_name
                            ? `<span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-lg text-xs font-medium bg-slate-100 text-slate-700"><i class="fa-solid fa-building-user text-[10px] text-slate-400"></i> ${escapeHtml(h.dept_name)}</span>`
                            : '<span class="text-xs text-slate-500 font-medium">All Departments</span>';

                        return `
                            <tr class="hover:bg-slate-50/70 transition-colors ${isPast ? 'opacity-80' : ''}">
                                <td class="whitespace-nowrap">
                                    <div class="font-bold text-slate-800">${escapeHtml(df.main)}</div>
                                    <div class="text-[11px] text-slate-400">${escapeHtml(df.sub)}</div>
                                </td>
                                <td>
                                    <div class="font-bold text-slate-800">${escapeHtml(h.holiday_name)}</div>
                                    ${h.description ? `<div class="text-xs text-slate-500 mt-0.5 max-w-md truncate" title="${escapeHtml(h.description)}">${escapeHtml(h.description)}</div>` : ''}
                                </td>
                                <td class="whitespace-nowrap">${typeBadge(h.type)}</td>
                                <td class="whitespace-nowrap">${scopeHtml}</td>
                                <td class="text-center whitespace-nowrap">${paidBadge}</td>
                                <td class="text-center whitespace-nowrap">
                                    <div class="inline-flex items-center gap-1.5">
                                        <button type="button" data-edit-id="${h.id}" title="Edit Holiday"
                                            class="w-8 h-8 rounded-lg bg-blue-50 hover:bg-blue-100 text-blue-600 border border-blue-200/70 inline-flex items-center justify-center transition-colors">
                                            <i class="fa-solid fa-pen text-xs"></i>
                                        </button>
                                        <button type="button" data-delete-id="${h.id}" data-delete-name="${escapeHtml(h.holiday_name)}" title="Delete Holiday"
                                            class="w-8 h-8 rounded-lg bg-rose-50 hover:bg-rose-100 text-rose-600 border border-rose-200/70 inline-flex items-center justify-center transition-colors">
                                            <i class="fa-solid fa-trash text-xs"></i>
                                        </button>
                                    </div>
                                </td>
                            </tr>`;
                    }).join('');
                } catch (err) {
                    tbodyEl.innerHTML = `<tr><td colspan="6" class="py-10 text-center text-rose-600 text-sm">${escapeHtml(err.message)}</td></tr>`;
                }
            }

            function openCreateModal() {
                holIdEl.value   = '';
                holNameEl.value = '';
                holDateEl.value = new Date().toISOString().slice(0, 10);
                holTypeEl.value = 'Regular';
                holDeptEl.value = '';
                holDescEl.value = '';
                holPaidYesEl.checked = true;
                holPaidNoEl.checked  = false;
                syncPaidChoiceCards();
                modalTitleEl.textContent = 'Register Holiday';
                modalEl.classList.remove('hidden');
                setTimeout(() => holNameEl.focus(), 50);
            }

            async function openEditModal(id) {
                try {
                    const res = await fetch(`${API_URL}?action=get&id=${encodeURIComponent(id)}&_t=${Date.now()}`, {
                        credentials: 'same-origin',
                        cache: 'no-store'
                    });
                    const json = await res.json();
                    if (!json.success) throw new Error(json.error || 'Could not load holiday.');
                    const h = json.data;

                    holIdEl.value   = String(h.id);
                    holNameEl.value = h.holiday_name || '';
                    holDateEl.value = h.holiday_date || '';
                    holTypeEl.value = h.type || 'Regular';
                    holDeptEl.value = h.department_id != null ? String(h.department_id) : '';
                    holDescEl.value = h.description || '';
                    const paid = Number(h.is_paid) === 1;
                    holPaidYesEl.checked = paid;
                    holPaidNoEl.checked  = !paid;
                    syncPaidChoiceCards();

                    modalTitleEl.textContent = 'Edit Holiday';
                    modalEl.classList.remove('hidden');
                    setTimeout(() => holNameEl.focus(), 50);
                } catch (err) {
                    showToast(err.message, 'error');
                }
            }

            function closeModal() {
                modalEl.classList.add('hidden');
            }

            holidayForm.addEventListener('submit', async (e) => {
                e.preventDefault();
                saveHolidayBtn.disabled = true;
                try {
                    const payload = {
                        id: holIdEl.value ? Number(holIdEl.value) : 0,
                        holiday_name: holNameEl.value.trim(),
                        holiday_date: holDateEl.value,
                        type: holTypeEl.value,
                        is_paid: holPaidYesEl.checked ? 1 : 0,
                        department_id: holDeptEl.value || null,
                        description: holDescEl.value.trim(),
                    };

                    const res = await fetch(`${API_URL}?action=save`, {
                        method: 'POST',
                        credentials: 'same-origin',
                        headers: { 'Content-Type': 'application/json' },
                        body: JSON.stringify(payload),
                    });
                    const json = await res.json();
                    if (!json.success) throw new Error(json.error || 'Failed to save holiday.');

                    closeModal();
                    // If the saved holiday belongs to a different year than selected, switch year filter so user sees it right away
                    const savedYear = payload.holiday_date.slice(0, 4);
                    if (yearFilterEl.value !== 'all' && yearFilterEl.value !== savedYear) {
                        if (![...yearFilterEl.options].some(o => o.value === savedYear)) {
                            const opt = document.createElement('option');
                            opt.value = savedYear;
                            opt.textContent = savedYear;
                            yearFilterEl.appendChild(opt);
                        }
                        yearFilterEl.value = savedYear;
                    }
                    await loadHolidays();
                    showToast(payload.id ? 'Holiday updated.' : 'Holiday registered.');
                } catch (err) {
                    showToast(err.message, 'error');
                } finally {
                    saveHolidayBtn.disabled = false;
                }
            });

            tbodyEl.addEventListener('click', async (e) => {
                const toggleBtn = e.target.closest('button[data-toggle-paid]');
                if (toggleBtn) {
                    const id = Number(toggleBtn.dataset.togglePaid);
                    const nextPaid = Number(toggleBtn.dataset.nextPaid);
                    try {
                        const res = await fetch(`${API_URL}?action=toggle_paid`, {
                            method: 'POST',
                            credentials: 'same-origin',
                            headers: { 'Content-Type': 'application/json' },
                            body: JSON.stringify({ id, is_paid: nextPaid }),
                        });
                        const json = await res.json();
                        if (!json.success) throw new Error(json.error || 'Failed to update pay tag.');
                        await loadHolidays();
                        showToast(nextPaid === 1 ? 'Tagged as Paid Holiday.' : 'Tagged as Unpaid Holiday.', 'info');
                    } catch (err) {
                        showToast(err.message, 'error');
                    }
                    return;
                }

                const editBtn = e.target.closest('button[data-edit-id]');
                if (editBtn) {
                    openEditModal(Number(editBtn.dataset.editId));
                    return;
                }

                const delBtn = e.target.closest('button[data-delete-id]');
                if (delBtn) {
                    const id = Number(delBtn.dataset.deleteId);
                    const name = delBtn.dataset.deleteName || 'this holiday';
                    if (!confirm(`Delete "${name}"?`)) return;
                    try {
                        const res = await fetch(`${API_URL}?action=delete`, {
                            method: 'POST',
                            credentials: 'same-origin',
                            headers: { 'Content-Type': 'application/json' },
                            body: JSON.stringify({ id }),
                        });
                        const json = await res.json();
                        if (!json.success) throw new Error(json.error || 'Failed to delete holiday.');
                        await loadHolidays();
                        showToast('Holiday deleted.', 'info');
                    } catch (err) {
                        showToast(err.message, 'error');
                    }
                }
            });

            // Events
            addHolidayBtn.addEventListener('click', openCreateModal);
            closeModalBtn.addEventListener('click', closeModal);
            cancelModalBtn.addEventListener('click', closeModal);
            modalEl.addEventListener('click', (e) => {
                if (e.target === modalEl) closeModal();
            });
            document.addEventListener('keydown', (e) => {
                if (!modalEl.classList.contains('hidden') && e.key === 'Escape') closeModal();
            });

            holPaidYesEl.addEventListener('change', syncPaidChoiceCards);
            holPaidNoEl.addEventListener('change', syncPaidChoiceCards);

            [yearFilterEl, paidFilterEl, typeFilterEl].forEach(el => {
                el.addEventListener('change', loadHolidays);
            });
            searchInputEl.addEventListener('input', () => {
                clearTimeout(searchTimer);
                searchTimer = setTimeout(loadHolidays, 220);
            });

            (async function init() {
                await loadDepartments();
                await loadHolidays();
            })();
        })();
    </script>
</body>

</html>
