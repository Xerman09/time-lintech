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
    <title>User Management</title>

    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css" />

    <style>
        .main-body {
            max-height: calc(100vh - 4rem);
            overflow-y: auto;
        }

        .card {
            background: #fff;
            border: 1px solid #e5e7eb;
            border-radius: 14px;
        }

        .card-header {
            padding: 18px 20px;
            border-bottom: 1px solid #eef0f3;
            font-weight: 600;
        }

        .card-body {
            padding: 18px 20px;
        }

        .input {
            border: 1px solid #e5e7eb;
            border-radius: 10px;
            padding: 10px 12px;
            width: 100%;
        }

        .input:focus {
            outline: none;
            border-color: #4f46e5;
            box-shadow: 0 0 0 1px rgba(79, 70, 229, .15);
        }

        .btn {
            border-radius: 12px;
            padding: 10px 16px;
            font-weight: 600;
        }

        .btn-primary {
            background: #4f46e5;
            color: #fff;
        }

        .btn-primary:hover {
            background: #4338ca;
        }

        .btn-light {
            background: #f3f4f6;
            color: #111827;
        }

        .table th {
            font-weight: 600;
            color: #334155;
            background: #f8fafc;
            user-select: none;
        }

        .table th,
        .table td {
            padding: 12px 14px;
            border-bottom: 1px solid #eef0f3;
        }

        .pill {
            border-radius: 999px;
            padding: 3px 10px;
            font-size: 12px;
        }

        .badge-active {
            background: #dcfce7;
            color: #166534;
        }

        .badge-inactive {
            background: #fee2e2;
            color: #991b1b;
        }

        .icon-btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            width: 38px;
            height: 38px;
            border-radius: 50%;
        }

        .icon-btn:hover {
            transform: scale(1.05);
            box-shadow: 0 4px 10px rgba(2, 6, 23, .08);
        }

        .modal-backdrop {
            background: rgba(15, 23, 42, .55);
        }

        .modal-enter {
            transform: translateY(10px) scale(.98);
            opacity: 0;
        }

        .modal-enter-active {
            transform: translateY(0) scale(1);
            opacity: 1;
            transition: transform .12s ease, opacity .12s ease;
        }

        .modal-exit {
            transform: translateY(0) scale(1);
            opacity: 1;
        }

        .modal-exit-active {
            transform: translateY(10px) scale(.98);
            opacity: 0;
            transition: transform .12s ease, opacity .12s ease;
        }

        .sort-btn {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            cursor: pointer;
        }

        .sort-arrow {
            opacity: .35;
        }

        .sort-active .sort-arrow {
            opacity: 1;
        }

        /* ===== Modal Tabs ===== */
        .tab-header {
            display: flex;
            gap: 1.25rem;
            border-bottom: 1px solid #e5e7eb;
            margin-bottom: 1rem;
        }

        .tab-btn {
            position: relative;
            padding-bottom: 0.75rem;
            font-size: 0.95rem;
            font-weight: 500;
            color: #6b7280;
            cursor: pointer;
            background: none;
            border: none;
        }

        .tab-btn:focus {
            outline: none;
        }

        .tab-btn-active {
            color: #111827;
            font-weight: 600;
        }

        .tab-btn-active::after {
            content: "";
            position: absolute;
            left: 0;
            bottom: -1px;
            width: 100%;
            height: 2px;
            border-radius: 999px;
            background: #4f46e5;
        }

        .tab-icon {
            margin-right: 0.35rem;
        }
    </style>
</head>

<body class="bg-slate-50 text-slate-800">
    <div class="min-h-screen w-full flex">
        <?php sidebar('tables.data'); ?>
        <div class="flex-1 flex flex-col min-w-0">
            <?php navbar(); ?>

            <main class="flex-1 main-body">
                <div class="mx-auto max-w-7xl px-4 py-6">
                    <div class="flex items-center justify-between mb-4">
                        <h1 class="text-2xl font-semibold">User Management</h1>
                        <button id="addBtn" class="btn btn-primary">
                            <i class="fa fa-plus mr-2"></i> Add User
                        </button>
                    </div>

                    <section class="card">
                        <div class="card-header flex items-center justify-between">
                            <span>Data Table</span>
                            <div class="flex items-center gap-3">
                                <div class="hidden md:flex items-center gap-2">
                                    <label class="text-sm text-slate-500">Show</label>
                                    <select id="pageSize" class="input w-24">
                                        <option value="10">10</option>
                                        <option value="25">25</option>
                                        <option value="50">50</option>
                                    </select>
                                    <span class="text-sm text-slate-500">entries</span>
                                </div>
                                <div class="relative">
                                    <input id="searchInput" class="input pl-10" placeholder="Search username, name, email, dept..." />
                                    <i class="fa fa-search absolute left-3 top-1/2 -translate-y-1/2 text-slate-400"></i>
                                </div>
                            </div>
                        </div>

                        <div class="card-body">
                            <div class="overflow-x-auto">
                                <table class="table w-full">
                                    <thead>
                                        <tr>
                                            <th class="w-20">
                                                <span id="sort-user_id" class="sort-btn">
                                                    ID <span class="sort-arrow"><i class="fa fa-sort"></i></span>
                                                </span>
                                            </th>
                                            <th>
                                                <span id="sort-username" class="sort-btn">
                                                    Username <span class="sort-arrow"><i class="fa fa-sort"></i></span>
                                                </span>
                                            </th>
                                            <th>
                                                <span id="sort-email" class="sort-btn">
                                                    Email <span class="sort-arrow"><i class="fa fa-sort"></i></span>
                                                </span>
                                            </th>
                                            <th>Name</th>
                                            <th>Role</th>
                                            <th>Position</th>
                                            <th>
                                                <span id="sort-dept_name" class="sort-btn">
                                                    Department <span class="sort-arrow"><i class="fa fa-sort"></i></span>
                                                </span>
                                            </th>
                                            <th class="w-28">
                                                <span id="sort-status" class="sort-btn">
                                                    Status <span class="sort-arrow"><i class="fa fa-sort"></i></span>
                                                </span>
                                            </th>
                                            <th class="w-44 text-center">Actions</th>
                                        </tr>
                                    </thead>
                                    <tbody id="usersTbody">
                                        <tr>
                                            <td colspan="9" class="text-center text-slate-500 py-8">Loading…</td>
                                        </tr>
                                    </tbody>
                                </table>
                            </div>

                            <div class="mt-4 flex items-center justify-between">
                                <p id="resultInfo" class="text-sm text-slate-500">—</p>
                                <div class="flex items-center gap-2">
                                    <button id="prevBtn" class="btn btn-light">
                                        <i class="fa fa-chevron-left mr-1"></i>Prev
                                    </button>
                                    <span id="pageIndicator" class="text-sm text-slate-600">1 / 1</span>
                                    <button id="nextBtn" class="btn btn-light">
                                        Next<i class="fa fa-chevron-right ml-1"></i>
                                    </button>
                                </div>
                            </div>
                        </div>
                    </section>
                </div>
            </main>
        </div>
    </div>

    <!-- Modal -->
    <div id="userModal" class="fixed inset-0 z-50 hidden">
        <div id="modalBackdrop" class="absolute inset-0 modal-backdrop"></div>
        <div class="absolute inset-0 flex items-start md:items-center justify-center p-4 md:p-6">
            <div id="modalPanel" class="w-full max-w-3xl mx-auto bg-white rounded-2xl shadow-xl border border-slate-200 modal-enter">
                <div class="px-5 py-4 border-b border-slate-100 flex items-center justify-between">
                    <h3 id="modalTitle" class="text-lg font-semibold">Add User</h3>
                    <button id="closeModalBtn" class="text-slate-500 hover:text-slate-700 p-2">
                        <i class="fa fa-times"></i>
                    </button>
                </div>

                <form id="userForm" class="p-5 space-y-4">
                    <input type="hidden" id="userId" />

                    <!-- Tabs -->
                    <div class="tab-header">
                        <button type="button" class="tab-btn tab-btn-active" data-tab="info">
                            <i class="fa fa-user tab-icon"></i> User Information
                        </button>
                        <button type="button" class="tab-btn" data-tab="schedule">
                            <i class="fa fa-calendar-days tab-icon"></i> Schedule
                        </button>
                    </div>

                    <!-- Tab: User Information -->
                    <div id="tab-info" class="space-y-4">
                        <div class="grid md:grid-cols-3 gap-3">
                            <div>
                                <label class="block text-sm mb-1">Username <span class="text-red-500">*</span></label>
                                <input id="username" class="input" maxlength="64" required />
                            </div>
                            <div>
                                <label class="block text-sm mb-1">Email</label>
                                <input id="email" class="input" maxlength="120" />
                            </div>
                            <div>
                                <label class="block text-sm mb-1">
                                    Password <span id="pwdReq" class="text-red-500">*</span>
                                </label>
                                <div class="relative">
                                    <input id="password" type="password" class="input pr-10" placeholder="(blank = keep on edit)" />
                                    <button type="button" id="togglePwd" class="absolute right-2 top-1/2 -translate-y-1/2 text-slate-500">
                                        <i class="fa fa-eye"></i>
                                    </button>
                                </div>
                                <p class="text-xs text-slate-500 mt-1" id="pwdHint">
                                    Required when creating; leave blank on edit to keep.
                                </p>
                            </div>
                        </div>

                        <div class="grid md:grid-cols-3 gap-3">
                            <div>
                                <label class="block text-sm mb-1">Last Name</label>
                                <input id="lastName" class="input" maxlength="120" />
                            </div>
                            <div>
                                <label class="block text-sm mb-1">First Name</label>
                                <input id="firstName" class="input" maxlength="120" />
                            </div>
                            <div>
                                <label class="block text-sm mb-1">Middle Name</label>
                                <input id="middleName" class="input" maxlength="120" />
                            </div>
                        </div>

                        <div class="grid md:grid-cols-3 gap-3">
                            <div>
                                <label class="block text-sm mb-1">Department</label>
                                <select id="departmentId" class="input">
                                    <option value="">— No department —</option>
                                </select>
                            </div>
                            <div>
                                <label class="block text-sm mb-1">Status</label>
                                <select id="status" class="input">
                                    <option value="1">Active</option>
                                    <option value="0">Inactive</option>
                                </select>
                            </div>
                        </div>
                    </div>

                    <!-- Tab: Schedule -->
                    <div id="tab-schedule" class="space-y-3 hidden">
                        <div class="flex items-center justify-between">
                            <div>
                                <h4 class="font-semibold text-sm">Weekly Schedule</h4>
                                <p class="text-xs text-slate-500">
                                    Set Time In / Break / Time Out per day. Mark Rest Day when applicable.
                                </p>
                            </div>
                        </div>
                        <div class="overflow-x-auto rounded-xl border border-slate-200">
                            <table class="w-full text-xs md:text-sm">
                                <thead>
                                    <tr class="text-slate-500 bg-slate-50">
                                        <th class="text-left py-2 px-3">Day</th>
                                        <th class="text-center py-2 px-3">Rest Day</th>
                                        <th class="text-left py-2 px-3">Time In</th>
                                        <th class="text-left py-2 px-3">Break In</th>
                                        <th class="text-left py-2 px-3">Break Out</th>
                                        <th class="text-left py-2 px-3">Time Out</th>
                                    </tr>
                                </thead>
                                <tbody class="align-middle">
                                    <tr>
                                        <td class="py-1 px-3">Monday</td>
                                        <td class="py-1 px-3 text-center">
                                            <label class="inline-flex items-center gap-1 text-xs text-slate-600">
                                                <input type="checkbox" id="sched-mon-rest" class="h-4 w-4">
                                                <span>RD</span>
                                            </label>
                                        </td>
                                        <td class="py-1 px-3"><input type="time" id="sched-mon-time-in" class="input !py-1 !px-2" /></td>
                                        <td class="py-1 px-3"><input type="time" id="sched-mon-break-in" class="input !py-1 !px-2" /></td>
                                        <td class="py-1 px-3"><input type="time" id="sched-mon-break-out" class="input !py-1 !px-2" /></td>
                                        <td class="py-1 px-3"><input type="time" id="sched-mon-time-out" class="input !py-1 !px-2" /></td>
                                    </tr>
                                    <tr>
                                        <td class="py-1 px-3">Tuesday</td>
                                        <td class="py-1 px-3 text-center">
                                            <label class="inline-flex items-center gap-1 text-xs text-slate-600">
                                                <input type="checkbox" id="sched-tue-rest" class="h-4 w-4">
                                                <span>RD</span>
                                            </label>
                                        </td>
                                        <td class="py-1 px-3"><input type="time" id="sched-tue-time-in" class="input !py-1 !px-2" /></td>
                                        <td class="py-1 px-3"><input type="time" id="sched-tue-break-in" class="input !py-1 !px-2" /></td>
                                        <td class="py-1 px-3"><input type="time" id="sched-tue-break-out" class="input !py-1 !px-2" /></td>
                                        <td class="py-1 px-3"><input type="time" id="sched-tue-time-out" class="input !py-1 !px-2" /></td>
                                    </tr>
                                    <tr>
                                        <td class="py-1 px-3">Wednesday</td>
                                        <td class="py-1 px-3 text-center">
                                            <label class="inline-flex items-center gap-1 text-xs text-slate-600">
                                                <input type="checkbox" id="sched-wed-rest" class="h-4 w-4">
                                                <span>RD</span>
                                            </label>
                                        </td>
                                        <td class="py-1 px-3"><input type="time" id="sched-wed-time-in" class="input !py-1 !px-2" /></td>
                                        <td class="py-1 px-3"><input type="time" id="sched-wed-break-in" class="input !py-1 !px-2" /></td>
                                        <td class="py-1 px-3"><input type="time" id="sched-wed-break-out" class="input !py-1 !px-2" /></td>
                                        <td class="py-1 px-3"><input type="time" id="sched-wed-time-out" class="input !py-1 !px-2" /></td>
                                    </tr>
                                    <tr>
                                        <td class="py-1 px-3">Thursday</td>
                                        <td class="py-1 px-3 text-center">
                                            <label class="inline-flex items-center gap-1 text-xs text-slate-600">
                                                <input type="checkbox" id="sched-thu-rest" class="h-4 w-4">
                                                <span>RD</span>
                                            </label>
                                        </td>
                                        <td class="py-1 px-3"><input type="time" id="sched-thu-time-in" class="input !py-1 !px-2" /></td>
                                        <td class="py-1 px-3"><input type="time" id="sched-thu-break-in" class="input !py-1 !px-2" /></td>
                                        <td class="py-1 px-3"><input type="time" id="sched-thu-break-out" class="input !py-1 !px-2" /></td>
                                        <td class="py-1 px-3"><input type="time" id="sched-thu-time-out" class="input !py-1 !px-2" /></td>
                                    </tr>
                                    <tr>
                                        <td class="py-1 px-3">Friday</td>
                                        <td class="py-1 px-3 text-center">
                                            <label class="inline-flex items-center gap-1 text-xs text-slate-600">
                                                <input type="checkbox" id="sched-fri-rest" class="h-4 w-4">
                                                <span>RD</span>
                                            </label>
                                        </td>
                                        <td class="py-1 px-3"><input type="time" id="sched-fri-time-in" class="input !py-1 !px-2" /></td>
                                        <td class="py-1 px-3"><input type="time" id="sched-fri-break-in" class="input !py-1 !px-2" /></td>
                                        <td class="py-1 px-3"><input type="time" id="sched-fri-break-out" class="input !py-1 !px-2" /></td>
                                        <td class="py-1 px-3"><input type="time" id="sched-fri-time-out" class="input !py-1 !px-2" /></td>
                                    </tr>
                                    <tr>
                                        <td class="py-1 px-3">Saturday</td>
                                        <td class="py-1 px-3 text-center">
                                            <label class="inline-flex items-center gap-1 text-xs text-slate-600">
                                                <input type="checkbox" id="sched-sat-rest" class="h-4 w-4">
                                                <span>RD</span>
                                            </label>
                                        </td>
                                        <td class="py-1 px-3"><input type="time" id="sched-sat-time-in" class="input !py-1 !px-2" /></td>
                                        <td class="py-1 px-3"><input type="time" id="sched-sat-break-in" class="input !py-1 !px-2" /></td>
                                        <td class="py-1 px-3"><input type="time" id="sched-sat-break-out" class="input !py-1 !px-2" /></td>
                                        <td class="py-1 px-3"><input type="time" id="sched-sat-time-out" class="input !py-1 !px-2" /></td>
                                    </tr>
                                    <tr>
                                        <td class="py-1 px-3">Sunday</td>
                                        <td class="py-1 px-3 text-center">
                                            <label class="inline-flex items-center gap-1 text-xs text-slate-600">
                                                <input type="checkbox" id="sched-sun-rest" class="h-4 w-4">
                                                <span>RD</span>
                                            </label>
                                        </td>
                                        <td class="py-1 px-3"><input type="time" id="sched-sun-time-in" class="input !py-1 !px-2" /></td>
                                        <td class="py-1 px-3"><input type="time" id="sched-sun-break-in" class="input !py-1 !px-2" /></td>
                                        <td class="py-1 px-3"><input type="time" id="sched-sun-break-out" class="input !py-1 !px-2" /></td>
                                        <td class="py-1 px-3"><input type="time" id="sched-sun-time-out" class="input !py-1 !px-2" /></td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                    </div>

                    <div class="pt-4 grid grid-cols-2 gap-3">
                        <button type="submit" class="btn btn-primary">Save</button>
                        <button type="button" id="resetBtn" class="btn btn-light">Reset</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <?= script_list() ?>

    <script>
        // ------- State -------
        let currentPage = 1,
            totalPages = 1,
            totalItems = 0,
            pageSize = 10;
        let searchTerm = '',
            sortBy = 'user_id',
            sortDir = 'desc';

        const tbody = document.getElementById('usersTbody');
        const pageIndicator = document.getElementById('pageIndicator');
        const resultInfo = document.getElementById('resultInfo');
        const prevBtn = document.getElementById('prevBtn');
        const nextBtn = document.getElementById('nextBtn');
        const pageSizeSel = document.getElementById('pageSize');
        const searchInput = document.getElementById('searchInput');

        const hdrId = document.getElementById('sort-user_id');
        const hdrUsername = document.getElementById('sort-username');
        const hdrEmail = document.getElementById('sort-email');
        const hdrDept = document.getElementById('sort-dept_name');
        const hdrStatus = document.getElementById('sort-status');
        const allHdrs = [hdrId, hdrUsername, hdrEmail, hdrDept, hdrStatus];

        // Modal + form
        const modal = document.getElementById('userModal');
        const modalBackdrop = document.getElementById('modalBackdrop');
        const modalPanel = document.getElementById('modalPanel');
        const modalTitle = document.getElementById('modalTitle');
        const addBtn = document.getElementById('addBtn');
        const closeModalBtn = document.getElementById('closeModalBtn');

        const userForm = document.getElementById('userForm');
        const userId = document.getElementById('userId');
        const username = document.getElementById('username');
        const email = document.getElementById('email');
        const password = document.getElementById('password');
        const lastName = document.getElementById('lastName');
        const firstName = document.getElementById('firstName');
        const middleName = document.getElementById('middleName');
        const departmentId = document.getElementById('departmentId');
        const status = document.getElementById('status');
        const resetBtn = document.getElementById('resetBtn');
        const togglePwd = document.getElementById('togglePwd');
        const pwdReq = document.getElementById('pwdReq');
        const pwdHint = document.getElementById('pwdHint');

        // Tabs
        const tabButtons = document.querySelectorAll('.tab-btn');
        const tabInfo = document.getElementById('tab-info');
        const tabSchedule = document.getElementById('tab-schedule');

        function activateTab(name) {
            tabButtons.forEach(btn => {
                const isActive = btn.dataset.tab === name;
                btn.classList.toggle('tab-btn-active', isActive);
            });
            tabInfo.classList.toggle('hidden', name !== 'info');
            tabSchedule.classList.toggle('hidden', name !== 'schedule');
        }

        tabButtons.forEach(btn => {
            btn.addEventListener('click', () => {
                const name = btn.dataset.tab || 'info';
                activateTab(name);
            });
        });

        // ===== Weekly schedule controls =====
        const scheduleRows = [
            { dow: 1, key: 'mon' },
            { dow: 2, key: 'tue' },
            { dow: 3, key: 'wed' },
            { dow: 4, key: 'thu' },
            { dow: 5, key: 'fri' },
            { dow: 6, key: 'sat' },
            { dow: 7, key: 'sun' },
        ];

        const scheduleInputs = scheduleRows.map(row => ({
            dow: row.dow,
            key: row.key,
            rest: document.getElementById(`sched-${row.key}-rest`),
            timeIn: document.getElementById(`sched-${row.key}-time-in`),
            breakIn: document.getElementById(`sched-${row.key}-break-in`),
            breakOut: document.getElementById(`sched-${row.key}-break-out`),
            timeOut: document.getElementById(`sched-${row.key}-time-out`),
        }));

        function clearScheduleForm() {
            scheduleInputs.forEach(r => {
                if (r.rest) r.rest.checked = false;
                if (r.timeIn) r.timeIn.value = '';
                if (r.breakIn) r.breakIn.value = '';
                if (r.breakOut) r.breakOut.value = '';
                if (r.timeOut) r.timeOut.value = '';
            });
        }

        function applyScheduleToForm(scheduleArray) {
            clearScheduleForm();
            if (!Array.isArray(scheduleArray)) return;
            scheduleArray.forEach(item => {
                const dow = Number(item.day_of_week ?? item.dow ?? 0);
                const row = scheduleInputs.find(r => r.dow === dow);
                if (!row) return;

                const isRest = Number(item.is_rest_day ?? item.rest_day ?? item.is_rest ?? 0) === 1;
                if (row.rest) row.rest.checked = isRest;
                if (row.timeIn) row.timeIn.value = item.time_in || '';
                if (row.breakIn) row.breakIn.value = item.break_in || '';
                if (row.breakOut) row.breakOut.value = item.break_out || '';
                if (row.timeOut) row.timeOut.value = item.time_out || '';
            });
        }

        function buildSchedulePayload() {
            return scheduleInputs.map(r => ({
                day_of_week: r.dow,
                is_rest_day: r.rest && r.rest.checked ? 1 : 0,
                time_in: r.timeIn && r.timeIn.value ? r.timeIn.value : '',
                break_in: r.breakIn && r.breakIn.value ? r.breakIn.value : '',
                break_out: r.breakOut && r.breakOut.value ? r.breakOut.value : '',
                time_out: r.timeOut && r.timeOut.value ? r.timeOut.value : '',
            }));
        }

        // Helpers
        function escapeHtml(s) {
            return (s ?? '').toString().replace(/[&<>"']/g, m => ({
                '&': '&amp;',
                '<': '&lt;',
                '>': '&gt;',
                '"': '&quot;',
                "'": '&#039;'
            }[m]));
        }

        function resetForm() {
            userId.value = '';
            username.value = '';
            email.value = '';
            password.value = '';
            lastName.value = '';
            firstName.value = '';
            middleName.value = '';
            departmentId.value = '';
            status.value = '1';
            pwdReq.classList.remove('hidden');
            clearScheduleForm();
            activateTab('info');
            username.focus();
        }

        function openModal(titleText) {
            modalTitle.textContent = titleText;
            activateTab('info');
            modal.classList.remove('hidden');
            modalPanel.classList.remove('modal-exit', 'modal-exit-active');
            modalPanel.classList.add('modal-enter');
            requestAnimationFrame(() => modalPanel.classList.add('modal-enter-active'));
            setTimeout(() => modalPanel.classList.remove('modal-enter', 'modal-enter-active'), 130);
            const isEdit = !!userId.value;
            pwdReq.classList.toggle('hidden', isEdit);
            pwdHint.textContent = isEdit ? 'Leave blank to keep current password.' : 'Required for new users.';
        }

        function closeModal() {
            modalPanel.classList.add('modal-exit');
            requestAnimationFrame(() => modalPanel.classList.add('modal-exit-active'));
            setTimeout(() => {
                modalPanel.classList.remove('modal-exit', 'modal-exit-active');
                modal.classList.add('hidden');
            }, 130);
        }
        modalBackdrop.addEventListener('click', closeModal);
        closeModalBtn.addEventListener('click', closeModal);
        document.addEventListener('keydown', (e) => {
            if (!modal.classList.contains('hidden') && e.key === 'Escape') closeModal();
        });
        addBtn.addEventListener('click', () => {
            resetForm();
            openModal('Add User');
        });
        togglePwd.addEventListener('click', () => {
            const isPw = password.getAttribute('type') === 'password';
            password.setAttribute('type', isPw ? 'text' : 'password');
            togglePwd.innerHTML = isPw ? '<i class="fa fa-eye-slash"></i>' : '<i class="fa fa-eye"></i>';
        });
        resetBtn.addEventListener('click', resetForm);

        // Sorting
        function toggleSort(field) {
            if (sortBy === field) sortDir = (sortDir === 'asc' ? 'desc' : 'asc');
            else {
                sortBy = field;
                sortDir = 'asc';
            }
            currentPage = 1;
            loadUsers();
        }

        function updateSortHeaderStyles() {
            allHdrs.forEach(h => h.classList.remove('sort-active'));
            const map = {
                'user_id': hdrId,
                'username': hdrUsername,
                'email': hdrEmail,
                'dept_name': hdrDept,
                'status': hdrStatus
            };
            const active = map[sortBy];
            if (active) active.classList.add('sort-active');
            allHdrs.forEach(el => {
                const icon = el.querySelector('.sort-arrow i');
                if (!icon) return;
                icon.className = (el === active)
                    ? (sortDir === 'asc' ? 'fa fa-sort-up' : 'fa fa-sort-down')
                    : 'fa fa-sort';
            });
        }
        hdrId.addEventListener('click', () => toggleSort('user_id'));
        hdrUsername.addEventListener('click', () => toggleSort('username'));
        hdrEmail.addEventListener('click', () => toggleSort('email'));
        hdrDept.addEventListener('click', () => toggleSort('dept_name'));
        hdrStatus.addEventListener('click', () => toggleSort('status'));

        // Data loaders
        async function loadDepartments() {
            try {
                const res = await fetch(`../api/user_management.php?action=departments`);
                const json = await res.json();
                if (!json.success) throw new Error(json.error || 'Failed departments');
                const list = json.data || [];
                departmentId.innerHTML =
                    `<option value="">— No department —</option>` +
                    list.map(d => `<option value="${d.id}">${escapeHtml(d.dept_name)}</option>`).join('');
            } catch (e) {
                departmentId.innerHTML = `<option value="">— No department —</option>`;
                console.error(e);
            }
        }

        async function loadUsers() {
            const url =
                `../api/user_management.php?action=list&q=${encodeURIComponent(searchTerm)}&page=${currentPage}` +
                `&limit=${pageSize}&sort_by=${encodeURIComponent(sortBy)}&sort_dir=${encodeURIComponent(sortDir)}`;
            tbody.innerHTML =
                `<tr><td colspan="9" class="text-center text-slate-500 py-8">Loading…</td></tr>`;
            try {
                const res = await fetch(url);
                const json = await res.json();
                if (!json.success) throw new Error(json.error || 'Failed to load');

                const { items, page, pages, total } = json.data;
                currentPage = page;
                totalPages = pages;
                totalItems = total;

                if (!items.length) {
                    tbody.innerHTML =
                        `<tr><td colspan="9" class="text-center text-slate-500 py-8">No records found.</td></tr>`;
                } else {
                    tbody.innerHTML = items.map(row => {
                        const name = [row.last_name, row.first_name, row.middle_name].filter(Boolean).join(', ');
                        const badge = row.status === '1'
                            ? `<span class="pill badge-active">Active</span>`
                            : `<span class="pill badge-inactive">Inactive</span>`;
                        const dept = row.department_name
                            ? escapeHtml(row.department_name)
                            : '<span class="text-slate-400">—</span>';
                        return `
            <tr>
              <td class="text-slate-500">${row.user_id}</td>
              <td class="font-medium">${escapeHtml(row.username)}</td>
              <td>${escapeHtml(row.email || '')}</td>
              <td>${escapeHtml(name || '')}</td>
              <td>${escapeHtml(row.role || '')}</td>
              <td>${escapeHtml(row.position || '')}</td>
              <td>${dept}</td>
              <td>${badge}</td>
              <td class="text-center">
                <div class="inline-flex gap-2">
                  <button class="icon-btn bg-amber-500 hover:bg-amber-600 text-white" title="Toggle Status" onclick="toggleStatus('${row.user_id}')">
                    <i class="fa fa-toggle-on"></i>
                  </button>
                  <button class="icon-btn bg-blue-500 hover:bg-blue-600 text-white"  title="Edit" onclick="editUser('${row.user_id}')">
                    <i class="fa fa-pen"></i>
                  </button>
                  <button class="icon-btn bg-red-500 hover:bg-red-600 text-white"   title="Delete" onclick="deleteUser('${row.user_id}')">
                    <i class="fa fa-trash"></i>
                  </button>
                </div>
              </td>
            </tr>
          `;
                    }).join('');
                }

                pageIndicator.textContent = `${currentPage} / ${totalPages || 1}`;
                resultInfo.textContent = items.length
                    ? `Showing ${(page - 1) * pageSize + 1}–${(page - 1) * pageSize + items.length} of ${total} entries`
                    : `Showing 0 of ${total} entries`;
                prevBtn.disabled = currentPage <= 1;
                nextBtn.disabled = currentPage >= totalPages;
                updateSortHeaderStyles();
            } catch (e) {
                tbody.innerHTML =
                    `<tr><td colspan="9" class="text-center text-red-600 py-8">${e.message}</td></tr>`;
                pageIndicator.textContent = '—';
                resultInfo.textContent = '';
            }
        }

        // Actions
        async function editUser(id) {
            try {
                const res = await fetch(`../api/user_management.php?action=get&id=${encodeURIComponent(id)}`);
                const json = await res.json();
                if (!json.success) throw new Error(json.error || 'Failed');

                const row = json.data;
                userId.value = row.user_id;
                username.value = row.username ?? '';
                email.value = row.email ?? '';
                lastName.value = row.last_name ?? '';
                firstName.value = row.first_name ?? '';
                middleName.value = row.middle_name ?? '';
                status.value = row.status ?? '1';
                departmentId.value = row.department_id ?? '';
                password.value = '';

                applyScheduleToForm(row.schedule || []);

                openModal('Edit User');
            } catch (e) {
                alert(e.message);
            }
        }
        window.editUser = editUser;

        async function deleteUser(id) {
            if (!confirm('Set this user to Inactive?')) return;
            try {
                const fd = new FormData();
                fd.append('action', 'delete');
                fd.append('id', id);
                const res = await fetch(`../api/user_management.php?action=delete&id=${encodeURIComponent(id)}`, {
                    method: 'POST',
                    body: fd
                });
                const json = await res.json();
                if (!json.success) throw new Error(json.error || 'Delete failed');
                if (
                    currentPage > 1 &&
                    ((totalItems - 1) <= (pageSize * (currentPage - 1)))
                ) currentPage -= 1;
                await loadUsers();
            } catch (e) {
                alert(e.message);
            }
        }
        window.deleteUser = deleteUser;

        async function toggleStatus(id) {
            try {
                const fd = new FormData();
                fd.append('action', 'toggle_status');
                fd.append('id', id);
                const res = await fetch(`../api/user_management.php?action=toggle_status`, {
                    method: 'POST',
                    body: fd
                });
                const json = await res.json();
                if (!json.success) throw new Error(json.error || 'Toggle failed');
                await loadUsers();
            } catch (e) {
                alert(e.message);
            }
        }
        window.toggleStatus = toggleStatus;

        userForm.addEventListener('submit', async (ev) => {
            ev.preventDefault();

            const uid = userId.value ? String(userId.value) : '';
            const pl = new FormData();
            pl.append('action', 'save');
            if (uid) pl.append('user_id', uid);

            const _username = username.value.trim();
            const _email = email.value.trim();
            const _password = password.value;
            const _last = lastName.value.trim();
            const _first = firstName.value.trim();
            const _middle = middleName.value.trim();
            const _status = status.value;
            const _dept = departmentId.value;

            if (!_username) {
                alert('Username is required.');
                return;
            }
            if (!uid && _password.trim() === '') {
                alert('Password is required for new users.');
                return;
            }

            pl.append('username', _username);
            pl.append('email', _email);
            if (_password.trim() !== '') pl.append('password', _password);

            pl.append('last_name', _last);
            pl.append('first_name', _first);
            pl.append('middle_name', _middle);
            pl.append('status', _status);
            if (_dept !== '') pl.append('department_id', _dept);

            // Weekly schedule
            const schedulePayload = buildSchedulePayload();
            pl.append('schedule_json', JSON.stringify(schedulePayload));

            try {
                const res = await fetch(`../api/user_management.php?action=save`, {
                    method: 'POST',
                    body: pl
                });
                const json = await res.json();
                if (!json.success) throw new Error(json.error || 'Save failed');
                closeModal();
                await loadUsers();
            } catch (e) {
                alert(e.message);
            }
        });

        // paging / search
        prevBtn.addEventListener('click', () => {
            if (currentPage > 1) {
                currentPage -= 1;
                loadUsers();
            }
        });
        nextBtn.addEventListener('click', () => {
            if (currentPage < totalPages) {
                currentPage += 1;
                loadUsers();
            }
        });
        pageSizeSel.addEventListener('change', () => {
            pageSize = Number(pageSizeSel.value || 10);
            currentPage = 1;
            loadUsers();
        });

        let searchTimer = null;
        searchInput.addEventListener('input', () => {
            clearTimeout(searchTimer);
            searchTimer = setTimeout(() => {
                searchTerm = searchInput.value.trim();
                currentPage = 1;
                loadUsers();
            }, 250);
        });

        // init
        (async () => {
            pageSizeSel.value = '10';
            activateTab('info');
            await loadDepartments();
            updateSortHeaderStyles();
            await loadUsers();
        })();
    </script>
</body>

</html>
