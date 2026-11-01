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
    <title>Department Management · WorkSync</title>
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

        .btn {
            border-radius: 0.75rem;
            padding: 0.5rem 1rem;
            font-weight: 600;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            transition: all 0.2s;
        }

        .btn-primary {
            background: #4f46e5;
            color: #fff;
        }

        .btn-primary:hover {
            background: #4338ca;
        }

        .btn-light {
            background: #f1f5f9;
            color: #334155;
            border: 1px solid #e2e8f0;
        }

        .btn-light:hover {
            background: #e2e8f0;
            color: #0f172a;
        }

        /* Segmented Tabs */
        .tab-header {
            display: flex;
            gap: 0.375rem;
            padding: 0.25rem;
            background: rgba(241, 245, 249, 0.85);
            border-radius: 0.75rem;
            border: 1px solid rgba(226, 232, 240, 0.8);
            margin-bottom: 1.25rem;
        }

        .tab-btn {
            padding: 0.5rem 1rem;
            font-size: 0.8125rem;
            font-weight: 600;
            color: #64748b;
            cursor: pointer;
            border-radius: 0.625rem;
            transition: all 0.2s cubic-bezier(0.16, 1, 0.3, 1);
            background: transparent;
            border: 1px solid transparent;
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            outline: none;
        }

        .tab-btn:hover {
            color: #1e293b;
            background: rgba(255, 255, 255, 0.6);
        }

        .tab-btn-active {
            color: #4338ca !important;
            background: #ffffff !important;
            box-shadow: 0 1px 3px 0 rgba(0, 0, 0, 0.08), 0 1px 2px -1px rgba(0, 0, 0, 0.08);
            border-color: rgba(226, 232, 240, 0.9) !important;
        }

        .action-btn {
            width: 32px;
            height: 32px;
            border-radius: 0.5rem;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            transition: all 0.15s;
        }

        .modal-backdrop {
            background: rgba(15, 23, 42, 0.55);
            backdrop-filter: blur(4px);
        }

        .sort-btn {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            cursor: pointer;
        }

        .sort-arrow {
            opacity: 0.35;
        }

        .sort-active .sort-arrow {
            opacity: 1;
            color: #4f46e5;
        }
    </style>
</head>

<body class="bg-slate-50/70 text-slate-800 antialiased">
    <div class="min-h-screen w-full flex">
        <?php sidebar('department'); ?>
        <div class="flex-1 flex flex-col min-w-0">
            <?php navbar(); ?>

            <main class="flex-1 main-body">
                <div class="mx-auto max-w-7xl px-4 md:px-8 py-6 space-y-6">

                    <!-- Header -->
                    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 pb-2 border-b border-slate-200/80">
                        <div class="flex items-center gap-3">
                            <div class="w-12 h-12 rounded-2xl bg-indigo-50 border border-indigo-100 text-indigo-600 flex items-center justify-center text-xl shadow-xs shrink-0">
                                <i class="fa-solid fa-building-user"></i>
                            </div>
                            <div>
                                <h1 class="text-2xl font-bold tracking-tight text-slate-900">Department Management</h1>
                                <p class="text-xs md:text-sm text-slate-500">
                                    Configure company organizational units, flexible open schedules, and overtime allowances.
                                </p>
                            </div>
                        </div>

                        <div>
                            <button id="addBtn" type="button" class="btn btn-primary shadow-sm text-xs font-bold gap-2">
                                <i class="fa fa-plus text-xs"></i> Add Department
                            </button>
                        </div>
                    </div>

                    <!-- KPI Statistics -->
                    <div class="grid grid-cols-2 md:grid-cols-4 gap-4">
                        <div class="card p-4 bg-white border-l-4 border-l-indigo-500">
                            <p class="text-[11px] font-bold text-slate-400 uppercase tracking-wider">Total Departments</p>
                            <h3 id="statTotalDepts" class="text-2xl font-bold text-slate-900 mt-1">0</h3>
                            <p class="text-[11px] text-slate-500 mt-1">Active business units</p>
                        </div>
                        <div class="card p-4 bg-white border-l-4 border-l-emerald-500">
                            <p class="text-[11px] font-bold text-slate-400 uppercase tracking-wider">Assigned Employees</p>
                            <h3 id="statTotalEmployees" class="text-2xl font-bold text-slate-900 mt-1">0</h3>
                            <p class="text-[11px] text-emerald-600 font-semibold mt-1">Workforce members</p>
                        </div>
                        <div class="card p-4 bg-white border-l-4 border-l-sky-500">
                            <p class="text-[11px] font-bold text-slate-400 uppercase tracking-wider">Open Schedules</p>
                            <h3 id="statOpenSchedule" class="text-2xl font-bold text-slate-900 mt-1">0</h3>
                            <p class="text-[11px] text-slate-500 mt-1">Flexible time-in units</p>
                        </div>
                        <div class="card p-4 bg-white border-l-4 border-l-amber-500">
                            <p class="text-[11px] font-bold text-slate-400 uppercase tracking-wider">Overtime Allowed</p>
                            <h3 id="statOvertime" class="text-2xl font-bold text-slate-900 mt-1">0</h3>
                            <p class="text-[11px] text-amber-600 font-semibold mt-1">OT-eligible departments</p>
                        </div>
                    </div>

                    <!-- Department Data Table Card -->
                    <div class="card overflow-hidden bg-white">
                        <div class="p-4 border-b border-slate-100 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                            <div class="flex items-center gap-2">
                                <h2 class="text-sm font-bold text-slate-800">Departments Directory</h2>
                                <span id="recordBadge" class="text-xs px-2 py-0.5 rounded-full bg-slate-100 text-slate-600 font-semibold">0 departments</span>
                            </div>

                            <div class="flex items-center gap-3">
                                <div class="flex items-center gap-2 text-xs text-slate-500">
                                    <label>Show</label>
                                    <select id="pageSize" class="input py-1 text-xs w-20 bg-slate-50/50">
                                        <option value="10">10</option>
                                        <option value="25">25</option>
                                        <option value="50">50</option>
                                    </select>
                                </div>
                                <div class="relative">
                                    <i class="fa fa-search absolute left-3 top-1/2 -translate-y-1/2 text-slate-400 text-xs"></i>
                                    <input id="searchInput" class="input pl-9 pr-3 py-1.5 text-xs w-60 bg-slate-50/50 hover:bg-white focus:bg-white" placeholder="Search department name or code..." />
                                </div>
                            </div>
                        </div>

                        <div class="overflow-x-auto">
                            <table class="w-full text-xs text-left border-collapse">
                                <thead>
                                    <tr class="bg-slate-50/75 border-b border-slate-200/80 text-[11px] font-bold text-slate-500 uppercase tracking-wider">
                                        <th class="py-3 px-4 w-20">
                                            <span id="sort-id" class="sort-btn">
                                                <span>ID</span>
                                                <span class="sort-arrow"><i class="fa fa-sort"></i></span>
                                            </span>
                                        </th>
                                        <th class="py-3 px-4">
                                            <span id="sort-dept_name" class="sort-btn">
                                                <span>Department Details</span>
                                                <span class="sort-arrow"><i class="fa fa-sort"></i></span>
                                            </span>
                                        </th>
                                        <th class="py-3 px-4">
                                            <span id="sort-employee_count" class="sort-btn">
                                                <span>Workforce Assigned</span>
                                                <span class="sort-arrow"><i class="fa fa-sort"></i></span>
                                            </span>
                                        </th>
                                        <th class="py-3 px-4">Schedule Policy</th>
                                        <th class="py-3 px-4">Overtime Rules</th>
                                        <th class="py-3 px-4 text-center w-28">Actions</th>
                                    </tr>
                                </thead>
                                <tbody id="deptTbody" class="divide-y divide-slate-100 text-slate-700">
                                    <tr>
                                        <td colspan="6" class="py-12 text-center text-slate-400">
                                            <i class="fa fa-spinner fa-spin text-xl mb-2 block text-indigo-500"></i>
                                            Loading departments...
                                        </td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>

                        <!-- Pagination Footer -->
                        <div class="p-4 border-t border-slate-100 flex items-center justify-between bg-slate-50/50 text-xs">
                            <p id="resultInfo" class="text-slate-500 font-medium">—</p>
                            <div class="flex items-center gap-2">
                                <button id="prevBtn" type="button" class="btn btn-light !py-1.5 !px-3 text-xs gap-1">
                                    <i class="fa fa-chevron-left text-[10px]"></i> Prev
                                </button>
                                <span id="pageIndicator" class="px-2 font-semibold text-slate-600">1 / 1</span>
                                <button id="nextBtn" type="button" class="btn btn-light !py-1.5 !px-3 text-xs gap-1">
                                    Next <i class="fa fa-chevron-right text-[10px]"></i>
                                </button>
                            </div>
                        </div>
                    </div>

                </div>
            </main>
        </div>
    </div>

    <!-- Add / Edit Department Modal -->
    <div id="deptModal" class="fixed inset-0 z-[100] hidden" aria-hidden="true">
        <div id="modalBackdrop" class="absolute inset-0 modal-backdrop"></div>

        <div class="absolute inset-0 flex items-start md:items-center justify-center p-4 md:p-6 overflow-y-auto">
            <div id="modalPanel" class="w-full max-w-lg mx-auto bg-white rounded-2xl shadow-2xl border border-slate-200 modal-enter my-auto overflow-hidden">
                <!-- Modal Header -->
                <div class="px-6 py-4 border-b border-slate-100 flex items-center justify-between bg-slate-50/50">
                    <div class="flex items-center gap-3">
                        <div class="w-10 h-10 rounded-xl bg-indigo-50 border border-indigo-100 text-indigo-600 flex items-center justify-center text-base shadow-xs shrink-0">
                            <i class="fa-solid fa-building-gear"></i>
                        </div>
                        <div>
                            <h3 id="modalTitle" class="text-base font-bold text-slate-800">Add Department</h3>
                            <p class="text-xs text-slate-400">Manage business unit name, code, and shift policy rules.</p>
                        </div>
                    </div>
                    <button id="closeModalBtn" type="button" class="w-8 h-8 rounded-full text-slate-400 hover:text-slate-600 hover:bg-slate-200/60 flex items-center justify-center transition-colors" title="Close">
                        <i class="fa fa-times text-sm"></i>
                    </button>
                </div>

                <form id="deptForm" class="p-6 space-y-5">
                    <input type="hidden" id="deptId" />

                    <!-- Segmented Tabs -->
                    <div class="tab-header">
                        <button type="button" class="tab-btn tab-btn-active" data-tab="general" onclick="switchDeptTab('general', this)">
                            <i class="fa-solid fa-circle-info text-xs"></i> General Info
                        </button>
                        <button type="button" class="tab-btn" data-tab="rules" onclick="switchDeptTab('rules', this)">
                            <i class="fa-solid fa-sliders text-xs"></i> Schedule &amp; Overtime Rules
                        </button>
                    </div>

                    <!-- Tab: General Info -->
                    <div id="tabGeneral" class="space-y-4">
                        <div>
                            <label class="block text-xs font-bold text-slate-600 uppercase tracking-wider mb-1.5">
                                Department Name <span class="text-rose-500">*</span>
                            </label>
                            <input id="deptName" class="input w-full py-2 text-xs bg-slate-50/50 hover:bg-white focus:bg-white font-medium" maxlength="120" placeholder="e.g., Operations &amp; Logistics" required />
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-slate-600 uppercase tracking-wider mb-1.5">
                                Department Code <span class="text-slate-400 font-normal lowercase">(optional)</span>
                            </label>
                            <input id="deptCode" class="input w-full py-2 text-xs bg-slate-50/50 hover:bg-white focus:bg-white font-medium" maxlength="30" placeholder="e.g., OPS-01" />
                        </div>
                    </div>

                    <!-- Tab: Rules & Settings -->
                    <div id="tabRules" class="space-y-4 hidden text-xs">
                        <!-- Open Schedule Setting -->
                        <div class="p-3.5 rounded-xl border border-slate-200 bg-slate-50/60 flex items-center justify-between gap-3">
                            <div>
                                <h4 class="font-bold text-slate-800">Open / Flexible Schedule</h4>
                                <p class="text-[11px] text-slate-500 mt-0.5">Waives tardiness calculation for flexible-hour roles.</p>
                            </div>
                            <label class="relative inline-flex items-center cursor-pointer">
                                <input type="checkbox" id="isOpenSchedule" class="sr-only peer" />
                                <div class="w-11 h-6 bg-slate-200 peer-focus:outline-none rounded-full peer peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:border-slate-300 after:border after:rounded-full after:h-5 after:w-5 after:transition-all peer-checked:bg-indigo-600"></div>
                            </label>
                        </div>

                        <!-- Allow Overtime Setting -->
                        <div class="p-3.5 rounded-xl border border-slate-200 bg-slate-50/60 flex items-center justify-between gap-3">
                            <div>
                                <h4 class="font-bold text-slate-800">Allow Overtime</h4>
                                <p class="text-[11px] text-slate-500 mt-0.5">Enables overtime logging and approvals for this department.</p>
                            </div>
                            <label class="relative inline-flex items-center cursor-pointer">
                                <input type="checkbox" id="overtimeAllowed" class="sr-only peer" onchange="toggleOtFields()" />
                                <div class="w-11 h-6 bg-slate-200 peer-focus:outline-none rounded-full peer peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:border-slate-300 after:border after:rounded-full after:h-5 after:w-5 after:transition-all peer-checked:bg-indigo-600"></div>
                            </label>
                        </div>

                        <!-- Overtime Details -->
                        <div id="otDetailsContainer" class="p-3.5 rounded-xl border border-indigo-100 bg-indigo-50/30 space-y-3">
                            <div class="grid grid-cols-2 gap-3">
                                <div>
                                    <label class="block text-[11px] font-bold text-slate-600 uppercase tracking-wider mb-1">OT Start Time</label>
                                    <input type="time" id="overtimeStartTime" class="input w-full py-1.5 text-xs bg-white font-medium" />
                                </div>
                                <div>
                                    <label class="block text-[11px] font-bold text-slate-600 uppercase tracking-wider mb-1">OT End Time</label>
                                    <input type="time" id="overtimeEndTime" class="input w-full py-1.5 text-xs bg-white font-medium" />
                                </div>
                            </div>
                            <div>
                                <label class="block text-[11px] font-bold text-slate-600 uppercase tracking-wider mb-1">Max Overtime Hours</label>
                                <input type="number" step="0.5" min="0" max="24" id="maxOvertimeHours" class="input w-full py-1.5 text-xs bg-white font-medium" placeholder="e.g. 4.0" />
                            </div>
                        </div>
                    </div>

                    <!-- Modal Footer -->
                    <div class="pt-4 border-t border-slate-100 flex items-center justify-between mt-6">
                        <button type="button" id="resetBtn" class="px-4 py-2 rounded-xl text-xs font-semibold text-slate-500 hover:text-slate-800 hover:bg-slate-100 transition-all inline-flex items-center gap-1.5">
                            <i class="fa fa-rotate-left text-[11px]"></i> Reset
                        </button>
                        <div class="flex items-center gap-2">
                            <button type="button" onclick="closeModal()" class="px-4 py-2 rounded-xl text-xs font-semibold text-slate-600 bg-slate-100 hover:bg-slate-200 transition-all">
                                Cancel
                            </button>
                            <button type="submit" id="submitDeptBtn" class="btn btn-primary text-xs font-bold !py-2 !px-5 shadow-md shadow-indigo-500/20 inline-flex items-center gap-1.5 transition-all">
                                <i class="fa fa-check"></i> Save Department
                            </button>
                        </div>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <?= script_list() ?>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

    <script>
        // ------- State -------
        let currentPage = 1;
        let totalPages = 1;
        let totalItems = 0;
        let pageSize = 10;
        let searchTerm = '';
        let sortBy = 'id';
        let sortDir = 'desc';

        const tbody = document.getElementById('deptTbody');
        const pageIndicator = document.getElementById('pageIndicator');
        const resultInfo = document.getElementById('resultInfo');
        const prevBtn = document.getElementById('prevBtn');
        const nextBtn = document.getElementById('nextBtn');
        const pageSizeSel = document.getElementById('pageSize');
        const searchInput = document.getElementById('searchInput');

        const hdrId = document.getElementById('sort-id');
        const hdrName = document.getElementById('sort-dept_name');
        const hdrCount = document.getElementById('sort-employee_count');
        const allHdrs = [hdrId, hdrName, hdrCount];

        const modal = document.getElementById('deptModal');
        const modalBackdrop = document.getElementById('modalBackdrop');
        const modalPanel = document.getElementById('modalPanel');
        const modalTitle = document.getElementById('modalTitle');
        const addBtn = document.getElementById('addBtn');
        const closeModalBtn = document.getElementById('closeModalBtn');

        const deptForm = document.getElementById('deptForm');
        const deptId = document.getElementById('deptId');
        const deptName = document.getElementById('deptName');
        const deptCode = document.getElementById('deptCode');
        const resetBtn = document.getElementById('resetBtn');

        const isOpenSchedule = document.getElementById('isOpenSchedule');
        const overtimeAllowed = document.getElementById('overtimeAllowed');
        const overtimeStartTime = document.getElementById('overtimeStartTime');
        const overtimeEndTime = document.getElementById('overtimeEndTime');
        const maxOvertimeHours = document.getElementById('maxOvertimeHours');
        const otDetailsContainer = document.getElementById('otDetailsContainer');

        function escapeHtml(s) {
            return (s ?? '').toString().replace(/[&<>"']/g, m => ({
                '&': '&amp;',
                '<': '&lt;',
                '>': '&gt;',
                '"': '&quot;',
                "'": '&#039;'
            }[m]));
        }

        function switchDeptTab(tab, btn) {
            document.querySelectorAll('.tab-btn').forEach(b => b.classList.remove('tab-btn-active'));
            if (btn) btn.classList.add('tab-btn-active');

            document.getElementById('tabGeneral').classList.toggle('hidden', tab !== 'general');
            document.getElementById('tabRules').classList.toggle('hidden', tab !== 'rules');
        }

        function toggleOtFields() {
            if (overtimeAllowed.checked) {
                otDetailsContainer.classList.remove('opacity-40', 'pointer-events-none');
            } else {
                otDetailsContainer.classList.add('opacity-40', 'pointer-events-none');
            }
        }

        async function loadStats() {
            try {
                const res = await fetch('../api/departments.php?action=stats');
                const json = await res.json();
                if (json.success && json.data) {
                    const d = json.data;
                    document.getElementById('statTotalDepts').textContent = d.total_departments ?? 0;
                    document.getElementById('statTotalEmployees').textContent = d.total_assigned_employees ?? 0;
                    document.getElementById('statOpenSchedule').textContent = d.open_schedule_count ?? 0;
                    document.getElementById('statOvertime').textContent = d.overtime_allowed_count ?? 0;
                    document.getElementById('recordBadge').textContent = `${d.total_departments ?? 0} departments`;
                }
            } catch (e) {
                console.error('Failed to load department stats', e);
            }
        }

        async function loadDepts() {
            const url = `../api/departments.php?action=list&q=${encodeURIComponent(searchTerm)}&page=${currentPage}&limit=${pageSize}&sort_by=${encodeURIComponent(sortBy)}&sort_dir=${encodeURIComponent(sortDir)}`;
            tbody.innerHTML = `<tr><td colspan="6" class="text-center text-slate-400 py-12"><i class="fa fa-spinner fa-spin text-xl mb-2 block text-indigo-500"></i>Loading departments...</td></tr>`;

            try {
                const res = await fetch(url);
                const json = await res.json();
                if (!json.success) throw new Error(json.error || 'Failed to load');

                const { items, page, pages, total } = json.data;
                currentPage = page;
                totalPages = pages;
                totalItems = total;

                if (!items.length) {
                    tbody.innerHTML = `
                        <tr>
                            <td colspan="6" class="text-center py-12">
                                <div class="w-12 h-12 rounded-full bg-slate-100 text-slate-400 flex items-center justify-center mx-auto mb-2 text-lg">
                                    <i class="fa-regular fa-building"></i>
                                </div>
                                <p class="text-sm font-semibold text-slate-700">No departments found</p>
                                <p class="text-xs text-slate-400 mt-0.5">Click "Add Department" above to create an organizational unit.</p>
                            </td>
                        </tr>
                    `;
                } else {
                    tbody.innerHTML = items.map(row => {
                        const count = row.employee_count ?? 0;
                        const openSched = (row.is_open_schedule == 1);
                        const otAllowed = (row.overtime_allowed == 1);

                        return `
                            <tr class="hover:bg-slate-50/80 transition-colors border-b border-slate-100">
                                <td class="py-3 px-4 font-mono text-slate-400 font-semibold text-[11px]">#${row.id}</td>
                                <td class="py-3 px-4">
                                    <div class="flex items-center gap-2">
                                        <div class="w-8 h-8 rounded-lg bg-indigo-50 text-indigo-600 font-bold flex items-center justify-center text-xs shrink-0 border border-indigo-100">
                                            <i class="fa-solid fa-building"></i>
                                        </div>
                                        <div>
                                            <div class="font-bold text-slate-800 text-xs">${escapeHtml(row.dept_name)}</div>
                                            ${row.dept_code ? `<span class="text-[10px] px-1.5 py-0.2 rounded bg-slate-100 text-slate-500 font-mono">${escapeHtml(row.dept_code)}</span>` : ''}
                                        </div>
                                    </div>
                                </td>
                                <td class="py-3 px-4">
                                    <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-xs font-semibold ${count > 0 ? 'bg-indigo-50 text-indigo-700 border border-indigo-100' : 'bg-slate-100 text-slate-500 border border-slate-200/60'}">
                                        <i class="fa-solid fa-users text-[10px]"></i> ${count} ${count === 1 ? 'Employee' : 'Employees'}
                                    </span>
                                </td>
                                <td class="py-3 px-4">
                                    ${openSched 
                                        ? `<span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full bg-sky-50 text-sky-700 border border-sky-200 text-[11px] font-bold"><i class="fa-solid fa-clock-rotate-left"></i> Flexible Schedule</span>` 
                                        : `<span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full bg-slate-100 text-slate-600 border border-slate-200 text-[11px] font-semibold"><i class="fa-solid fa-calendar-check"></i> Standard Shift</span>`}
                                </td>
                                <td class="py-3 px-4">
                                    ${otAllowed 
                                        ? `<span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full bg-amber-50 text-amber-800 border border-amber-200 text-[11px] font-bold"><i class="fa-solid fa-business-time"></i> OT Allowed (${row.max_overtime_hours > 0 ? row.max_overtime_hours + 'h' : 'Window'})</span>` 
                                        : `<span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full bg-slate-100 text-slate-500 border border-slate-200 text-[11px] font-medium"><i class="fa-solid fa-ban"></i> Disabled</span>`}
                                </td>
                                <td class="py-3 px-4 text-center">
                                    <div class="inline-flex items-center gap-1.5">
                                        <button class="action-btn bg-slate-100 hover:bg-indigo-50 text-slate-600 hover:text-indigo-600 border border-slate-200" title="Edit Department &amp; Rules" onclick="editDept(${row.id})">
                                            <i class="fa fa-pen text-xs"></i>
                                        </button>
                                        <button class="action-btn bg-slate-100 hover:bg-rose-50 text-slate-600 hover:text-rose-600 border border-slate-200" title="Delete Department" onclick="deleteDept(${row.id})">
                                            <i class="fa fa-trash text-xs"></i>
                                        </button>
                                    </div>
                                </td>
                            </tr>
                        `;
                    }).join('');
                }

                pageIndicator.textContent = `${currentPage} / ${totalPages || 1}`;
                resultInfo.textContent = items.length ?
                    `Showing ${(page-1)*pageSize + 1}–${(page-1)*pageSize + items.length} of ${total} entries` :
                    `Showing 0 of ${total} entries`;

                prevBtn.disabled = currentPage <= 1;
                nextBtn.disabled = currentPage >= totalPages;

                updateSortHeaderStyles();
            } catch (e) {
                tbody.innerHTML = `<tr><td colspan="6" class="text-center text-rose-600 font-semibold py-8"><i class="fa fa-triangle-exclamation mr-1.5"></i> ${escapeHtml(e.message)}</td></tr>`;
                pageIndicator.textContent = `—`;
                resultInfo.textContent = '';
            }
        }

        function resetForm() {
            deptId.value = '';
            deptName.value = '';
            deptCode.value = '';
            isOpenSchedule.checked = false;
            overtimeAllowed.checked = false;
            overtimeStartTime.value = '';
            overtimeEndTime.value = '';
            maxOvertimeHours.value = '';
            toggleOtFields();
            switchDeptTab('general', document.querySelector('[data-tab="general"]'));
            deptName.focus();
        }

        // Sort controls
        function toggleSort(field) {
            if (sortBy === field) {
                sortDir = (sortDir === 'asc') ? 'desc' : 'asc';
            } else {
                sortBy = field;
                sortDir = 'asc';
            }
            currentPage = 1;
            loadDepts();
        }

        function updateSortHeaderStyles() {
            allHdrs.forEach(h => {
                if (h) h.classList.remove('sort-active');
            });
            const active = {
                'id': hdrId,
                'dept_name': hdrName,
                'employee_count': hdrCount
            }[sortBy];
            if (active) active.classList.add('sort-active');

            allHdrs.forEach(el => {
                if (!el) return;
                const icon = el.querySelector('.sort-arrow i');
                if (!icon) return;
                if (el === active) {
                    icon.className = sortDir === 'asc' ? 'fa fa-sort-up text-indigo-600' : 'fa fa-sort-down text-indigo-600';
                } else {
                    icon.className = 'fa fa-sort';
                }
            });
        }

        if (hdrId) hdrId.addEventListener('click', () => toggleSort('id'));
        if (hdrName) hdrName.addEventListener('click', () => toggleSort('dept_name'));
        if (hdrCount) hdrCount.addEventListener('click', () => toggleSort('employee_count'));

        // Modal controls
        function openModal(titleText = 'Add Department') {
            modalTitle.textContent = titleText;
            modal.classList.remove('hidden');
            deptName.focus();
        }

        function closeModal() {
            modal.classList.add('hidden');
        }

        modalBackdrop.addEventListener('click', closeModal);
        closeModalBtn.addEventListener('click', closeModal);
        document.addEventListener('keydown', (e) => {
            if (!modal.classList.contains('hidden') && e.key === 'Escape') closeModal();
        });

        addBtn.addEventListener('click', () => {
            resetForm();
            openModal('Add Department');
        });

        // Edit
        async function editDept(id) {
            try {
                const res = await fetch(`../api/departments.php?action=get&id=${id}`);
                const json = await res.json();
                if (!json.success) throw new Error(json.error || 'Failed to load department details.');

                const row = json.data;
                deptId.value = row.id;
                deptName.value = row.dept_name ?? '';
                deptCode.value = row.dept_code ?? '';
                isOpenSchedule.checked = (row.is_open_schedule == 1);
                overtimeAllowed.checked = (row.overtime_allowed == 1);
                overtimeStartTime.value = row.overtime_start_time ?? '';
                overtimeEndTime.value = row.overtime_end_time ?? '';
                maxOvertimeHours.value = (parseFloat(row.max_overtime_hours) > 0) ? row.max_overtime_hours : '';

                toggleOtFields();
                switchDeptTab('general', document.querySelector('[data-tab="general"]'));
                openModal('Edit Department');
            } catch (e) {
                Swal.fire({
                    icon: 'error',
                    title: 'Error',
                    text: e.message
                });
            }
        }
        window.editDept = editDept;

        // Delete
        async function deleteDept(id) {
            const confirmResult = await Swal.fire({
                title: 'Delete Department?',
                text: 'Are you sure you want to remove this department? This action cannot be undone.',
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#e11d48',
                confirmButtonText: 'Yes, delete it!'
            });

            if (!confirmResult.isConfirmed) return;

            try {
                const res = await fetch(`../api/departments.php?action=delete&id=${id}`, {
                    method: 'POST'
                });
                const json = await res.json();
                if (!json.success) throw new Error(json.error || 'Failed to delete department');

                Swal.fire({
                    icon: 'success',
                    title: 'Deleted',
                    text: json.data || 'Department removed successfully.',
                    timer: 2000,
                    showConfirmButton: false
                });

                if (currentPage > 1 && ((totalItems - 1) <= (pageSize * (currentPage - 1)))) {
                    currentPage -= 1;
                }
                await loadStats();
                await loadDepts();
            } catch (e) {
                Swal.fire({
                    icon: 'error',
                    title: 'Cannot Delete',
                    text: e.message
                });
            }
        }
        window.deleteDept = deleteDept;

        // Form Submit
        deptForm.addEventListener('submit', async (ev) => {
            ev.preventDefault();
            const name = deptName.value.trim();
            if (!name) return alert('Department name is required.');

            const submitBtn = document.getElementById('submitDeptBtn');
            submitBtn.disabled = true;
            submitBtn.innerHTML = '<i class="fa fa-spinner fa-spin"></i> Saving...';

            const payload = new FormData();
            payload.append('action', 'save');
            if (deptId.value) payload.append('id', deptId.value);
            payload.append('dept_name', name);
            payload.append('dept_code', deptCode.value.trim());

            payload.append('is_open_schedule', isOpenSchedule.checked ? '1' : '0');
            payload.append('overtime_allowed', overtimeAllowed.checked ? '1' : '0');
            payload.append('overtime_start_time', overtimeStartTime.value);
            payload.append('overtime_end_time', overtimeEndTime.value);
            payload.append('max_overtime_hours', maxOvertimeHours.value || '0.00');

            try {
                const res = await fetch(`../api/departments.php?action=save`, {
                    method: 'POST',
                    body: payload
                });
                const json = await res.json();
                if (!json.success) throw new Error(json.error || 'Failed to save department.');

                closeModal();
                Swal.fire({
                    icon: 'success',
                    title: 'Saved',
                    text: json.data?.message || 'Department saved successfully.',
                    timer: 2000,
                    showConfirmButton: false
                });

                await loadStats();
                await loadDepts();
            } catch (e) {
                Swal.fire({
                    icon: 'error',
                    title: 'Error',
                    text: e.message
                });
            } finally {
                submitBtn.disabled = false;
                submitBtn.innerHTML = '<i class="fa fa-check"></i> Save Department';
            }
        });

        resetBtn.addEventListener('click', () => resetForm());

        prevBtn.addEventListener('click', () => {
            if (currentPage > 1) {
                currentPage -= 1;
                loadDepts();
            }
        });
        nextBtn.addEventListener('click', () => {
            if (currentPage < totalPages) {
                currentPage += 1;
                loadDepts();
            }
        });
        pageSizeSel.addEventListener('change', () => {
            pageSize = Number(pageSizeSel.value || 10);
            currentPage = 1;
            loadDepts();
        });

        let searchTimer = null;
        searchInput.addEventListener('input', () => {
            clearTimeout(searchTimer);
            searchTimer = setTimeout(() => {
                searchTerm = searchInput.value.trim();
                currentPage = 1;
                loadDepts();
            }, 250);
        });

        // Initialize
        (async () => {
            pageSizeSel.value = '10';
            updateSortHeaderStyles();
            await loadStats();
            await loadDepts();
        })();
    </script>
</body>

</html>
