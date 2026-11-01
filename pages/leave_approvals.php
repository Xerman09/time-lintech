<?php
$parent = '../';
require_once $parent . 'modules/auth.php';
include_once $parent . 'modules/function.php';
include_once $parent . 'assets/modules/nav_bar.php';
include_once $parent . 'assets/modules/sidebar.php';
include_once $parent . 'assets/modules/link_list.php';
include_once $parent . 'assets/modules/script_list.php';
require_login();

$role = $_SESSION['role'] ?? 'employee';
if (!in_array($role, ['admin', 'superadmin'], true)) {
    header('Location: leave_requests.php');
    exit;
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <title>Leave Approvals · WorkSync</title>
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

        .tab-pill {
            padding: 0.45rem 0.9rem;
            font-size: 0.8125rem;
            font-weight: 600;
            color: #64748b;
            border-radius: 0.5rem;
            transition: all 0.2s;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            gap: 0.375rem;
        }

        .tab-pill:hover {
            color: #1e293b;
            background: rgba(255, 255, 255, 0.8);
        }

        .tab-pill.active {
            color: #4338ca;
            background: #ffffff;
            box-shadow: 0 1px 2px 0 rgba(0, 0, 0, 0.06);
        }

        .badge-type {
            font-size: 0.75rem;
            font-weight: 700;
            padding: 0.25rem 0.625rem;
            border-radius: 9999px;
            display: inline-flex;
            align-items: center;
            gap: 0.25rem;
        }

        .badge-vacation { background: #e0f2fe; color: #0369a1; border: 1px solid #bae6fd; }
        .badge-sick { background: #fee2e2; color: #b91c1c; border: 1px solid #fecaca; }
        .badge-unpaid { background: #f1f5f9; color: #475569; border: 1px solid #e2e8f0; }
        .badge-emergency { background: #fef3c7; color: #b45309; border: 1px solid #fde68a; }
        .badge-other { background: #f3e8ff; color: #7e22ce; border: 1px solid #e9d5ff; }

        .status-pill {
            font-size: 0.75rem;
            font-weight: 700;
            padding: 0.25rem 0.625rem;
            border-radius: 9999px;
            display: inline-flex;
            align-items: center;
            gap: 0.35rem;
        }

        .status-pending { background: #fef9c3; color: #854d0e; border: 1px solid #fef08a; }
        .status-approved { background: #dcfce7; color: #166534; border: 1px solid #bbf7d0; }
        .status-rejected { background: #fee2e2; color: #991b1b; border: 1px solid #fecaca; }
    </style>
</head>

<body class="bg-slate-50/70 text-slate-800 antialiased">
    <div class="min-h-screen w-full flex">
        <?php sidebar('leave_approvals'); ?>
        <div class="flex-1 flex flex-col min-w-0">
            <?php navbar(); ?>

            <main class="flex-1 main-body">
                <div class="mx-auto max-w-7xl px-4 md:px-8 py-6 space-y-6">

                    <!-- Header -->
                    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 pb-2 border-b border-slate-200/80">
                        <div class="flex items-center gap-3">
                            <div class="w-12 h-12 rounded-2xl bg-indigo-50 border border-indigo-100 text-indigo-600 flex items-center justify-center text-xl shadow-xs shrink-0">
                                <i class="fa-solid fa-clipboard-check"></i>
                            </div>
                            <div>
                                <div class="flex items-center gap-2">
                                    <h1 class="text-2xl font-bold tracking-tight text-slate-900">Leave Approvals</h1>
                                    <span id="pendingHeaderBadge" class="hidden text-xs font-bold px-2.5 py-0.5 rounded-full bg-amber-100 text-amber-800 border border-amber-200">
                                        0 Pending
                                    </span>
                                </div>
                                <p class="text-xs md:text-sm text-slate-500">
                                    Review, approve, or reject employee leave requests and monitor company leave schedules.
                                </p>
                            </div>
                        </div>
                        <div class="flex items-center gap-2">
                            <a href="leave_report.php" class="px-3.5 py-2 rounded-xl text-xs font-semibold bg-white border border-slate-200 text-slate-700 hover:bg-slate-50 hover:border-slate-300 shadow-xs inline-flex items-center gap-2 transition-all">
                                <i class="fa-solid fa-file-lines text-indigo-600"></i> View Leave Report
                            </a>
                            <a href="leave_requests.php" class="px-3.5 py-2 rounded-xl text-xs font-semibold bg-indigo-50 border border-indigo-100 text-indigo-700 hover:bg-indigo-100 shadow-xs inline-flex items-center gap-2 transition-all">
                                <i class="fa-solid fa-calendar-plus"></i> My Leave Requests
                            </a>
                        </div>
                    </div>

                    <!-- KPI Statistics Cards -->
                    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
                        <div class="card p-5 border-l-4 border-l-amber-500 bg-white">
                            <div class="flex items-center justify-between">
                                <div>
                                    <p class="text-xs font-bold text-slate-400 uppercase tracking-wider">Pending Approvals</p>
                                    <h3 id="statPending" class="text-3xl font-bold text-slate-900 mt-1">0</h3>
                                </div>
                                <div class="w-11 h-11 rounded-xl bg-amber-50 text-amber-600 flex items-center justify-center text-lg">
                                    <i class="fa-solid fa-hourglass-half"></i>
                                </div>
                            </div>
                            <p class="text-xs text-amber-600 font-semibold mt-3 flex items-center gap-1.5">
                                <span class="relative flex h-2 w-2">
                                    <span class="animate-ping absolute inline-flex h-full w-full rounded-full bg-amber-400 opacity-75"></span>
                                    <span class="relative inline-flex rounded-full h-2 w-2 bg-amber-500"></span>
                                </span>
                                Requires Manager Attention
                            </p>
                        </div>

                        <div class="card p-5 border-l-4 border-l-emerald-500 bg-white">
                            <div class="flex items-center justify-between">
                                <div>
                                    <p class="text-xs font-bold text-slate-400 uppercase tracking-wider">Approved Requests</p>
                                    <h3 id="statApproved" class="text-3xl font-bold text-slate-900 mt-1">0</h3>
                                </div>
                                <div class="w-11 h-11 rounded-xl bg-emerald-50 text-emerald-600 flex items-center justify-center text-lg">
                                    <i class="fa-solid fa-circle-check"></i>
                                </div>
                            </div>
                            <p class="text-xs text-slate-500 mt-3">
                                <span id="statApprovedDays" class="font-bold text-emerald-700">0</span> total days taken
                            </p>
                        </div>

                        <div class="card p-5 border-l-4 border-l-rose-500 bg-white">
                            <div class="flex items-center justify-between">
                                <div>
                                    <p class="text-xs font-bold text-slate-400 uppercase tracking-wider">Rejected Requests</p>
                                    <h3 id="statRejected" class="text-3xl font-bold text-slate-900 mt-1">0</h3>
                                </div>
                                <div class="w-11 h-11 rounded-xl bg-rose-50 text-rose-600 flex items-center justify-center text-lg">
                                    <i class="fa-solid fa-circle-xmark"></i>
                                </div>
                            </div>
                            <p class="text-xs text-slate-500 mt-3">Declined or cancelled</p>
                        </div>

                        <div class="card p-5 border-l-4 border-l-indigo-500 bg-white">
                            <div class="flex items-center justify-between">
                                <div>
                                    <p class="text-xs font-bold text-slate-400 uppercase tracking-wider">Total Applications</p>
                                    <h3 id="statTotal" class="text-3xl font-bold text-slate-900 mt-1">0</h3>
                                </div>
                                <div class="w-11 h-11 rounded-xl bg-indigo-50 text-indigo-600 flex items-center justify-center text-lg">
                                    <i class="fa-solid fa-layer-group"></i>
                                </div>
                            </div>
                            <p class="text-xs text-slate-500 mt-3">All recorded submissions</p>
                        </div>
                    </div>

                    <!-- Filters & Search Toolbar -->
                    <div class="card p-4 space-y-3 bg-white">
                        <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-3">
                            <!-- Status Tab Switcher -->
                            <div class="flex items-center gap-1 p-1 bg-slate-100/80 rounded-xl border border-slate-200/80 shrink-0 overflow-x-auto">
                                <button type="button" class="tab-pill active" data-status="pending" onclick="setStatusTab('pending', this)">
                                    <i class="fa-regular fa-clock"></i> Pending Approval
                                    <span id="tabPendingBadge" class="text-[11px] px-1.5 py-0.2 rounded-full bg-amber-100 text-amber-800 font-bold ml-1">0</span>
                                </button>
                                <button type="button" class="tab-pill" data-status="all" onclick="setStatusTab('all', this)">
                                    <i class="fa-solid fa-list-check"></i> All Requests
                                </button>
                                <button type="button" class="tab-pill" data-status="approved" onclick="setStatusTab('approved', this)">
                                    <i class="fa-solid fa-check"></i> Approved
                                </button>
                                <button type="button" class="tab-pill" data-status="rejected" onclick="setStatusTab('rejected', this)">
                                    <i class="fa-solid fa-times"></i> Rejected
                                </button>
                            </div>

                            <!-- Search Input -->
                            <div class="relative flex-1 max-w-md">
                                <i class="fa fa-search absolute left-3.5 top-1/2 -translate-y-1/2 text-slate-400 text-xs"></i>
                                <input type="text" id="searchInput" placeholder="Search employee name, username, reason..." 
                                       class="input pl-9 pr-3 py-2 text-xs w-full bg-slate-50/50 hover:bg-white focus:bg-white" 
                                       oninput="debounceSearch()" />
                            </div>
                        </div>

                        <!-- Secondary Filters -->
                        <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-4 gap-3 pt-2 border-t border-slate-100 text-xs">
                            <div>
                                <label class="block text-[11px] font-bold text-slate-500 uppercase tracking-wider mb-1">Department</label>
                                <select id="deptSelect" class="input w-full py-1.5 text-xs bg-slate-50/50" onchange="loadLeaves()">
                                    <option value="all">All Departments</option>
                                </select>
                            </div>
                            <div>
                                <label class="block text-[11px] font-bold text-slate-500 uppercase tracking-wider mb-1">Leave Type</label>
                                <select id="typeSelect" class="input w-full py-1.5 text-xs bg-slate-50/50" onchange="loadLeaves()">
                                    <option value="all">All Leave Types</option>
                                    <option value="Vacation">Vacation</option>
                                    <option value="Sick">Sick Leave</option>
                                    <option value="Unpaid">Unpaid Leave</option>
                                    <option value="Emergency">Emergency Leave</option>
                                    <option value="Other">Other</option>
                                </select>
                            </div>
                            <div>
                                <label class="block text-[11px] font-bold text-slate-500 uppercase tracking-wider mb-1">Start Date From</label>
                                <input type="date" id="dateFromInput" class="input w-full py-1.5 text-xs bg-slate-50/50" onchange="loadLeaves()" />
                            </div>
                            <div class="flex items-end gap-2">
                                <div class="flex-1">
                                    <label class="block text-[11px] font-bold text-slate-500 uppercase tracking-wider mb-1">End Date To</label>
                                    <input type="date" id="dateToInput" class="input w-full py-1.5 text-xs bg-slate-50/50" onchange="loadLeaves()" />
                                </div>
                                <button type="button" onclick="resetFilters()" title="Reset Filters" class="px-2.5 py-1.5 rounded-lg border border-slate-200 text-slate-500 hover:text-slate-800 hover:bg-slate-100 transition-colors shrink-0">
                                    <i class="fa fa-rotate-left"></i>
                                </button>
                            </div>
                        </div>
                    </div>

                    <!-- Leaves Data Table -->
                    <div class="card overflow-hidden bg-white">
                        <div class="p-4 border-b border-slate-100 flex items-center justify-between">
                            <div class="flex items-center gap-2">
                                <h2 class="text-sm font-bold text-slate-800">Leave Applications</h2>
                                <span id="recordCountBadge" class="text-xs px-2 py-0.5 rounded-full bg-slate-100 text-slate-600 font-semibold">0 records</span>
                            </div>
                            <button type="button" onclick="loadLeaves()" class="text-xs text-indigo-600 hover:text-indigo-800 font-semibold inline-flex items-center gap-1.5">
                                <i class="fa fa-rotate"></i> Refresh
                            </button>
                        </div>

                        <div class="overflow-x-auto">
                            <table class="w-full text-left border-collapse text-xs">
                                <thead>
                                    <tr class="bg-slate-50/75 border-b border-slate-200/80 text-[11px] font-bold text-slate-500 uppercase tracking-wider">
                                        <th class="py-3.5 px-4">Employee</th>
                                        <th class="py-3.5 px-4">Department</th>
                                        <th class="py-3.5 px-4">Leave Type</th>
                                        <th class="py-3.5 px-4">Duration &amp; Dates</th>
                                        <th class="py-3.5 px-4">Reason</th>
                                        <th class="py-3.5 px-4">Status</th>
                                        <th class="py-3.5 px-4">Reviewer &amp; Remarks</th>
                                        <th class="py-3.5 px-4 text-center">Actions</th>
                                    </tr>
                                </thead>
                                <tbody id="leavesTbody" class="divide-y divide-slate-100 text-slate-700">
                                    <tr>
                                        <td colspan="8" class="text-center py-12 text-slate-400">
                                            <i class="fa fa-spinner fa-spin text-xl mb-2 block text-indigo-500"></i>
                                            Loading leave applications...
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

    <!-- Review Modal (Approve / Reject with Remarks) -->
    <div id="reviewModal" class="hidden fixed inset-0 z-[100]">
        <div id="reviewModalBackdrop" class="absolute inset-0 bg-slate-900/50 backdrop-blur-xs transition-opacity" onclick="closeReviewModal()"></div>
        <div class="absolute inset-0 flex items-center justify-center p-4">
            <div class="relative w-full max-w-md bg-white rounded-2xl shadow-2xl border border-slate-200 overflow-hidden transform transition-all">
                <div id="reviewModalHeader" class="px-5 py-4 border-b border-slate-100 flex items-center justify-between">
                    <div class="flex items-center gap-2.5">
                        <div id="reviewHeaderIcon" class="w-8 h-8 rounded-lg flex items-center justify-center text-sm font-bold"></div>
                        <div>
                            <h3 id="reviewModalTitle" class="text-sm font-bold text-slate-900">Review Leave Request</h3>
                            <p class="text-[11px] text-slate-400">Submit your decision and managerial remarks.</p>
                        </div>
                    </div>
                    <button type="button" onclick="closeReviewModal()" class="w-7 h-7 rounded-full text-slate-400 hover:text-slate-600 hover:bg-slate-100 flex items-center justify-center transition-colors">
                        <i class="fa fa-times text-xs"></i>
                    </button>
                </div>

                <form id="reviewForm" onsubmit="submitReview(event)" class="p-5 space-y-4 text-xs">
                    <input type="hidden" id="reviewRequestId" />
                    <input type="hidden" id="reviewNewStatus" />

                    <!-- Summary Card -->
                    <div class="p-3 bg-slate-50 rounded-xl border border-slate-100 space-y-1.5">
                        <div class="flex items-center justify-between">
                            <span class="font-bold text-slate-800" id="reviewEmployeeName">—</span>
                            <span id="reviewLeaveTypeBadge" class="badge-type badge-vacation">—</span>
                        </div>
                        <p class="text-[11px] text-slate-500" id="reviewDateSpan">—</p>
                        <p class="text-[11px] text-slate-600 italic bg-white p-2 rounded-lg border border-slate-100 mt-1" id="reviewReason">—</p>
                    </div>

                    <!-- Remarks Field -->
                    <div>
                        <label class="block text-[11px] font-bold text-slate-600 uppercase tracking-wider mb-1">
                            Manager Remarks / Notes <span class="text-slate-400 font-normal lowercase">(optional)</span>
                        </label>
                        <textarea id="reviewRemarks" rows="3" class="input w-full text-xs" placeholder="e.g., Approved as requested. Team coverage confirmed..."></textarea>
                    </div>

                    <!-- Footer Actions -->
                    <div class="pt-3 border-t border-slate-100 flex items-center justify-end gap-2">
                        <button type="button" onclick="closeReviewModal()" class="px-4 py-2 rounded-xl text-xs font-semibold text-slate-600 hover:bg-slate-100 transition-colors">
                            Cancel
                        </button>
                        <button type="submit" id="reviewSubmitBtn" class="px-5 py-2 rounded-xl text-xs font-bold text-white shadow-sm transition-all flex items-center gap-1.5">
                            Confirm
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <?= script_list() ?>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

    <script>
        let currentStatusFilter = 'pending';
        let searchTimer = null;
        let allLeavesData = [];

        function escapeHtml(s) {
            return (s ?? '').toString().replace(/[&<>"']/g, m => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#039;' }[m]));
        }

        function getLeaveTypeBadge(type) {
            const t = (type || 'Other').toLowerCase();
            let cls = 'badge-other';
            let icon = 'fa-tag';
            if (t.includes('vacation')) { cls = 'badge-vacation'; icon = 'fa-umbrella-beach'; }
            else if (t.includes('sick')) { cls = 'badge-sick'; icon = 'fa-notes-medical'; }
            else if (t.includes('unpaid')) { cls = 'badge-unpaid'; icon = 'fa-calendar-xmark'; }
            else if (t.includes('emergency')) { cls = 'badge-emergency'; icon = 'fa-triangle-exclamation'; }
            return `<span class="badge-type ${cls}"><i class="fa-solid ${icon}"></i> ${escapeHtml(type)}</span>`;
        }

        function getStatusPill(status) {
            const s = (status || 'pending').toLowerCase();
            if (s === 'approved') {
                return `<span class="status-pill status-approved"><i class="fa-solid fa-circle-check text-[10px]"></i> Approved</span>`;
            } else if (s === 'rejected') {
                return `<span class="status-pill status-rejected"><i class="fa-solid fa-circle-xmark text-[10px]"></i> Rejected</span>`;
            }
            return `<span class="status-pill status-pending"><i class="fa-solid fa-hourglass-half text-[10px]"></i> Pending</span>`;
        }

        function setStatusTab(status, btn) {
            currentStatusFilter = status;
            document.querySelectorAll('.tab-pill').forEach(el => el.classList.remove('active'));
            if (btn) btn.classList.add('active');
            loadLeaves();
        }

        function debounceSearch() {
            clearTimeout(searchTimer);
            searchTimer = setTimeout(() => {
                loadLeaves();
            }, 300);
        }

        function resetFilters() {
            document.getElementById('searchInput').value = '';
            document.getElementById('deptSelect').value = 'all';
            document.getElementById('typeSelect').value = 'all';
            document.getElementById('dateFromInput').value = '';
            document.getElementById('dateToInput').value = '';
            setStatusTab('pending', document.querySelector('[data-status="pending"]'));
        }

        async function loadDepartments() {
            try {
                const res = await fetch('../api/user_management.php?action=departments');
                const json = await res.json();
                if (json.success && Array.isArray(json.data)) {
                    const sel = document.getElementById('deptSelect');
                    json.data.forEach(d => {
                        const opt = document.createElement('option');
                        opt.value = d.id;
                        opt.textContent = d.dept_name;
                        sel.appendChild(opt);
                    });
                }
            } catch (e) {
                console.error('Failed to load departments', e);
            }
        }

        async function loadStats() {
            try {
                const res = await fetch('../api/leave_requests.php?action=stats&view_all=1');
                const json = await res.json();
                if (json.success && json.data) {
                    const d = json.data;
                    document.getElementById('statPending').textContent = d.pending ?? 0;
                    document.getElementById('statApproved').textContent = d.approved ?? 0;
                    document.getElementById('statRejected').textContent = d.rejected ?? 0;
                    document.getElementById('statTotal').textContent = d.total ?? 0;
                    document.getElementById('statApprovedDays').textContent = d.total_approved_days ?? 0;
                    document.getElementById('tabPendingBadge').textContent = d.pending ?? 0;

                    const headerBadge = document.getElementById('pendingHeaderBadge');
                    if (d.pending > 0) {
                        headerBadge.textContent = `${d.pending} Pending`;
                        headerBadge.classList.remove('hidden');
                    } else {
                        headerBadge.classList.add('hidden');
                    }
                }
            } catch (e) {
                console.error('Failed to load stats', e);
            }
        }

        async function loadLeaves() {
            const tbody = document.getElementById('leavesTbody');
            tbody.innerHTML = `<tr><td colspan="8" class="text-center py-12 text-slate-400"><i class="fa fa-spinner fa-spin text-xl mb-2 block text-indigo-500"></i>Loading applications...</td></tr>`;

            const search   = encodeURIComponent(document.getElementById('searchInput').value.trim());
            const dept     = encodeURIComponent(document.getElementById('deptSelect').value);
            const type     = encodeURIComponent(document.getElementById('typeSelect').value);
            const dateFrom = encodeURIComponent(document.getElementById('dateFromInput').value);
            const dateTo   = encodeURIComponent(document.getElementById('dateToInput').value);

            let url = `../api/leave_requests.php?action=list&view_all=1&status=${currentStatusFilter}`;
            if (dept !== 'all') url += `&department_id=${dept}`;
            if (type !== 'all') url += `&leave_type=${type}`;
            if (dateFrom) url += `&date_from=${dateFrom}`;
            if (dateTo) url += `&date_to=${dateTo}`;
            if (search) url += `&search=${search}`;

            try {
                const res = await fetch(url);
                const json = await res.json();
                if (!json.success) throw new Error(json.error || 'Failed to fetch leaves.');

                allLeavesData = json.data || [];
                document.getElementById('recordCountBadge').textContent = `${allLeavesData.length} records`;

                if (!allLeavesData.length) {
                    tbody.innerHTML = `
                        <tr>
                            <td colspan="8" class="text-center py-12">
                                <div class="w-12 h-12 rounded-full bg-slate-100 text-slate-400 flex items-center justify-center mx-auto mb-2 text-lg">
                                    <i class="fa-regular fa-folder-open"></i>
                                </div>
                                <p class="text-sm font-semibold text-slate-600">No leave requests found</p>
                                <p class="text-xs text-slate-400 mt-0.5">Try adjusting your filters or status tab selection.</p>
                            </td>
                        </tr>
                    `;
                    return;
                }

                tbody.innerHTML = allLeavesData.map(row => {
                    const initials = ((row.first_name ? row.first_name[0] : '') + (row.last_name ? row.last_name[0] : '')).toUpperCase() || 'U';
                    const durationDays = row.duration_days || 1;
                    const isPending = (row.status || '').toLowerCase() === 'pending';

                    let reviewerText = '<span class="text-slate-400">—</span>';
                    if (row.manager_first_name || row.manager_last_name) {
                        reviewerText = `
                            <div>
                                <span class="font-semibold text-slate-700">${escapeHtml(row.manager_first_name)} ${escapeHtml(row.manager_last_name)}</span>
                                ${row.manager_remarks ? `<p class="text-[11px] text-slate-500 italic mt-0.5">"${escapeHtml(row.manager_remarks)}"</p>` : ''}
                            </div>
                        `;
                    }

                    let actionHtml = '';
                    if (isPending) {
                        actionHtml = `
                            <div class="flex items-center justify-center gap-1.5">
                                <button type="button" onclick="openReviewModal(${row.id}, 'approved')" 
                                        class="px-2.5 py-1.5 rounded-lg bg-emerald-50 hover:bg-emerald-100 border border-emerald-200 text-emerald-700 font-bold text-xs inline-flex items-center gap-1 transition-all" 
                                        title="Approve Request">
                                    <i class="fa fa-check"></i> Approve
                                </button>
                                <button type="button" onclick="openReviewModal(${row.id}, 'rejected')" 
                                        class="px-2.5 py-1.5 rounded-lg bg-rose-50 hover:bg-rose-100 border border-rose-200 text-rose-700 font-bold text-xs inline-flex items-center gap-1 transition-all" 
                                        title="Reject Request">
                                    <i class="fa fa-times"></i> Reject
                                </button>
                            </div>
                        `;
                    } else {
                        actionHtml = `
                            <div class="flex items-center justify-center">
                                <button type="button" onclick="openReviewModal(${row.id}, '${row.status === 'approved' ? 'rejected' : 'approved'}')" 
                                        class="px-2 py-1 rounded-lg bg-slate-50 hover:bg-slate-100 border border-slate-200 text-slate-600 text-[11px] font-semibold transition-all" 
                                        title="Change Decision">
                                    Change to ${row.status === 'approved' ? 'Reject' : 'Approve'}
                                </button>
                            </div>
                        `;
                    }

                    return `
                        <tr class="hover:bg-slate-50/80 transition-colors">
                            <td class="py-3 px-4">
                                <div class="flex items-center gap-2.5">
                                    <div class="w-8 h-8 rounded-full bg-indigo-100 text-indigo-700 font-bold flex items-center justify-center text-xs shrink-0 shadow-2xs">
                                        ${escapeHtml(initials)}
                                    </div>
                                    <div>
                                        <div class="font-bold text-slate-800 leading-tight">
                                            ${escapeHtml(row.first_name)} ${escapeHtml(row.last_name)}
                                        </div>
                                        <div class="text-[11px] text-slate-400">@${escapeHtml(row.username)}</div>
                                    </div>
                                </div>
                            </td>
                            <td class="py-3 px-4">
                                <span class="px-2 py-0.5 rounded-md bg-slate-100 text-slate-600 font-medium text-[11px] border border-slate-200/60">
                                    ${escapeHtml(row.dept_name)}
                                </span>
                            </td>
                            <td class="py-3 px-4">
                                ${getLeaveTypeBadge(row.leave_type)}
                            </td>
                            <td class="py-3 px-4">
                                <div class="font-semibold text-slate-800">${escapeHtml(row.start_date)} → ${escapeHtml(row.end_date)}</div>
                                <div class="text-[11px] text-indigo-600 font-bold mt-0.5">${durationDays} ${durationDays === 1 ? 'day' : 'days'}</div>
                            </td>
                            <td class="py-3 px-4 max-w-xs">
                                <p class="truncate text-slate-600" title="${escapeHtml(row.reason)}">${escapeHtml(row.reason)}</p>
                            </td>
                            <td class="py-3 px-4">
                                ${getStatusPill(row.status)}
                            </td>
                            <td class="py-3 px-4">
                                ${reviewerText}
                            </td>
                            <td class="py-3 px-4 text-center">
                                ${actionHtml}
                            </td>
                        </tr>
                    `;
                }).join('');

            } catch (e) {
                tbody.innerHTML = `<tr><td colspan="8" class="text-center py-10 text-rose-500 font-semibold"><i class="fa fa-triangle-exclamation mr-1.5"></i> ${escapeHtml(e.message)}</td></tr>`;
            }
        }

        function openReviewModal(requestId, newStatus) {
            const row = allLeavesData.find(item => item.id == requestId);
            if (!row) return;

            document.getElementById('reviewRequestId').value = requestId;
            document.getElementById('reviewNewStatus').value = newStatus;
            document.getElementById('reviewRemarks').value = row.manager_remarks || '';

            document.getElementById('reviewEmployeeName').textContent = `${row.first_name} ${row.last_name} (@${row.username})`;
            document.getElementById('reviewLeaveTypeBadge').innerHTML = getLeaveTypeBadge(row.leave_type);
            document.getElementById('reviewDateSpan').textContent = `${row.start_date} to ${row.end_date} (${row.duration_days || 1} days)`;
            document.getElementById('reviewReason').textContent = `"${row.reason}"`;

            const title = document.getElementById('reviewModalTitle');
            const icon = document.getElementById('reviewHeaderIcon');
            const submitBtn = document.getElementById('reviewSubmitBtn');

            if (newStatus === 'approved') {
                title.textContent = 'Approve Leave Request';
                icon.className = 'w-8 h-8 rounded-lg bg-emerald-100 text-emerald-700 flex items-center justify-center text-sm font-bold';
                icon.innerHTML = '<i class="fa fa-check"></i>';
                submitBtn.className = 'px-5 py-2 rounded-xl text-xs font-bold text-white bg-emerald-600 hover:bg-emerald-700 shadow-sm transition-all flex items-center gap-1.5';
                submitBtn.innerHTML = '<i class="fa fa-check"></i> Confirm Approval';
            } else {
                title.textContent = 'Reject Leave Request';
                icon.className = 'w-8 h-8 rounded-lg bg-rose-100 text-rose-700 flex items-center justify-center text-sm font-bold';
                icon.innerHTML = '<i class="fa fa-times"></i>';
                submitBtn.className = 'px-5 py-2 rounded-xl text-xs font-bold text-white bg-rose-600 hover:bg-rose-700 shadow-sm transition-all flex items-center gap-1.5';
                submitBtn.innerHTML = '<i class="fa fa-times"></i> Confirm Rejection';
            }

            document.getElementById('reviewModal').classList.remove('hidden');
        }

        function closeReviewModal() {
            document.getElementById('reviewModal').classList.add('hidden');
        }

        async function submitReview(e) {
            e.preventDefault();
            const requestId = document.getElementById('reviewRequestId').value;
            const newStatus = document.getElementById('reviewNewStatus').value;
            const remarks   = document.getElementById('reviewRemarks').value.trim();

            const submitBtn = document.getElementById('reviewSubmitBtn');
            submitBtn.disabled = true;
            submitBtn.innerHTML = '<i class="fa fa-spinner fa-spin"></i> Processing...';

            try {
                const fd = new FormData();
                fd.append('action', 'update_status');
                fd.append('request_id', requestId);
                fd.append('new_status', newStatus);
                fd.append('manager_remarks', remarks);

                const res = await fetch('../api/leave_requests.php', { method: 'POST', body: fd });
                const json = await res.json();
                if (!json.success) throw new Error(json.error || 'Failed to update leave request.');

                closeReviewModal();
                Swal.fire({
                    icon: 'success',
                    title: 'Decision Recorded',
                    text: json.data,
                    timer: 2000,
                    showConfirmButton: false
                });

                loadStats();
                loadLeaves();
            } catch (err) {
                Swal.fire({
                    icon: 'error',
                    title: 'Error',
                    text: err.message
                });
            } finally {
                submitBtn.disabled = false;
            }
        }

        // Initialize page
        loadDepartments();
        loadStats();
        loadLeaves();
    </script>
</body>
</html>

