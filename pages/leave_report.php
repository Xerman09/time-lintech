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
    <title>Leave Report · WorkSync</title>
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

        .preset-btn {
            padding: 0.35rem 0.75rem;
            border-radius: 0.5rem;
            font-size: 0.75rem;
            font-weight: 600;
            background: #f1f5f9;
            color: #475569;
            border: 1px solid #e2e8f0;
            transition: all 0.15s;
        }

        .preset-btn:hover {
            background: #e2e8f0;
            color: #1e293b;
        }

        .preset-btn.active {
            background: #4f46e5;
            color: #ffffff;
            border-color: #4f46e5;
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
            <?php sidebar('report_leave'); ?>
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
                                <i class="fa-solid fa-file-lines"></i>
                            </div>
                            <div>
                                <h1 class="text-2xl font-bold tracking-tight text-slate-900">Leave Report</h1>
                                <p class="text-xs md:text-sm text-slate-500">
                                    Comprehensive workforce leave analytics, duration summaries, and compliance audit trail.
                                </p>
                            </div>
                        </div>

                        <!-- Action Toolbar -->
                        <div class="flex items-center gap-2 no-print">
                            <button type="button" onclick="exportCsv()" class="px-4 py-2 rounded-xl text-xs font-bold bg-white border border-slate-200 text-slate-700 hover:bg-slate-50 hover:border-slate-300 shadow-xs inline-flex items-center gap-2 transition-all">
                                <i class="fa-solid fa-file-csv text-emerald-600 text-sm"></i> Export to CSV
                            </button>
                            <button type="button" onclick="window.print()" class="px-4 py-2 rounded-xl text-xs font-bold bg-white border border-slate-200 text-slate-700 hover:bg-slate-50 hover:border-slate-300 shadow-xs inline-flex items-center gap-2 transition-all">
                                <i class="fa-solid fa-print text-indigo-600 text-sm"></i> Print Report
                            </button>
                            <a href="leave_approvals.php" class="px-4 py-2 rounded-xl text-xs font-bold bg-indigo-600 hover:bg-indigo-700 text-white shadow-sm inline-flex items-center gap-2 transition-all">
                                <i class="fa-solid fa-clipboard-check"></i> Leave Approvals
                            </a>
                        </div>
                    </div>

                    <!-- Print Title Header (Visible only on print) -->
                    <div class="print-only text-center mb-6">
                        <h2 class="text-2xl font-bold">WorkSync · Leave Report</h2>
                        <p class="text-xs text-slate-500 mt-1" id="printReportMeta">Generated on: <?= date('F j, Y, g:i a') ?></p>
                    </div>

                    <!-- KPI Statistics Row -->
                    <div class="grid grid-cols-2 md:grid-cols-4 gap-4 no-print">
                        <div class="card p-4 bg-white border-l-4 border-l-emerald-500">
                            <p class="text-[11px] font-bold text-slate-400 uppercase tracking-wider">Approved Leave Days</p>
                            <h3 id="statApprovedDays" class="text-2xl font-bold text-slate-900 mt-1">0</h3>
                            <p class="text-[11px] text-emerald-600 font-semibold mt-1">Total days utilized</p>
                        </div>
                        <div class="card p-4 bg-white border-l-4 border-l-indigo-500">
                            <p class="text-[11px] font-bold text-slate-400 uppercase tracking-wider">Approved Requests</p>
                            <h3 id="statApprovedCount" class="text-2xl font-bold text-slate-900 mt-1">0</h3>
                            <p class="text-[11px] text-slate-500 mt-1">Confirmed applications</p>
                        </div>
                        <div class="card p-4 bg-white border-l-4 border-l-amber-500">
                            <p class="text-[11px] font-bold text-slate-400 uppercase tracking-wider">Pending Review</p>
                            <h3 id="statPendingCount" class="text-2xl font-bold text-slate-900 mt-1">0</h3>
                            <p class="text-[11px] text-amber-600 font-semibold mt-1">Awaiting approval</p>
                        </div>
                        <div class="card p-4 bg-white border-l-4 border-l-rose-500">
                            <p class="text-[11px] font-bold text-slate-400 uppercase tracking-wider">Rejected Requests</p>
                            <h3 id="statRejectedCount" class="text-2xl font-bold text-slate-900 mt-1">0</h3>
                            <p class="text-[11px] text-slate-500 mt-1">Denied submissions</p>
                        </div>
                    </div>

                    <!-- Filters Section -->
                    <div class="card p-4 bg-white space-y-3 no-print">
                        <!-- Quick Presets -->
                        <div class="flex items-center gap-1.5 flex-wrap">
                            <span class="text-xs font-bold text-slate-400 uppercase mr-1">Date Presets:</span>
                            <button type="button" class="preset-btn active" onclick="applyPreset('this_month', this)">This Month</button>
                            <button type="button" class="preset-btn" onclick="applyPreset('last_month', this)">Last Month</button>
                            <button type="button" class="preset-btn" onclick="applyPreset('this_quarter', this)">This Quarter</button>
                            <button type="button" class="preset-btn" onclick="applyPreset('this_year', this)">This Year</button>
                            <button type="button" class="preset-btn" onclick="applyPreset('all', this)">All Time</button>
                        </div>

                        <!-- Filter Controls -->
                        <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-5 gap-3 pt-2 border-t border-slate-100 text-xs">
                            <div>
                                <label class="block text-[11px] font-bold text-slate-500 uppercase tracking-wider mb-1">Date From</label>
                                <input type="date" id="dateFrom" class="input w-full py-1.5 text-xs bg-slate-50/50" onchange="loadReport()" />
                            </div>
                            <div>
                                <label class="block text-[11px] font-bold text-slate-500 uppercase tracking-wider mb-1">Date To</label>
                                <input type="date" id="dateTo" class="input w-full py-1.5 text-xs bg-slate-50/50" onchange="loadReport()" />
                            </div>
                            <div>
                                <label class="block text-[11px] font-bold text-slate-500 uppercase tracking-wider mb-1">Department</label>
                                <select id="deptSelect" class="input w-full py-1.5 text-xs bg-slate-50/50" onchange="loadReport()">
                                    <option value="all">All Departments</option>
                                </select>
                            </div>
                            <div>
                                <label class="block text-[11px] font-bold text-slate-500 uppercase tracking-wider mb-1">Leave Type</label>
                                <select id="typeSelect" class="input w-full py-1.5 text-xs bg-slate-50/50" onchange="loadReport()">
                                    <option value="all">All Leave Types</option>
                                    <option value="Vacation">Vacation</option>
                                    <option value="Sick">Sick Leave</option>
                                    <option value="Unpaid">Unpaid Leave</option>
                                    <option value="Emergency">Emergency Leave</option>
                                    <option value="Other">Other</option>
                                </select>
                            </div>
                            <div>
                                <label class="block text-[11px] font-bold text-slate-500 uppercase tracking-wider mb-1">Status</label>
                                <select id="statusSelect" class="input w-full py-1.5 text-xs bg-slate-50/50" onchange="loadReport()">
                                    <option value="all">All Statuses</option>
                                    <option value="approved">Approved Only</option>
                                    <option value="pending">Pending Only</option>
                                    <option value="rejected">Rejected Only</option>
                                </select>
                            </div>
                        </div>

                        <!-- Search -->
                        <div class="relative pt-1">
                            <i class="fa fa-search absolute left-3 top-1/2 -translate-y-1/2 text-slate-400 text-xs"></i>
                            <input type="text" id="searchInput" placeholder="Search employee name, username, reason..." 
                                   class="input pl-9 pr-3 py-2 text-xs w-full bg-slate-50/50 hover:bg-white focus:bg-white" 
                                   oninput="debounceSearch()" />
                        </div>
                    </div>

                    <!-- Report Table -->
                    <div class="card overflow-hidden bg-white">
                        <div class="p-4 border-b border-slate-100 flex items-center justify-between no-print">
                            <div class="flex items-center gap-2">
                                <h2 class="text-sm font-bold text-slate-800">Leave Report Entries</h2>
                                <span id="recordCountBadge" class="text-xs px-2 py-0.5 rounded-full bg-slate-100 text-slate-600 font-semibold">0 records</span>
                            </div>
                            <span id="filteredRangeText" class="text-xs text-slate-400 font-medium">All Records</span>
                        </div>

                        <div class="overflow-x-auto">
                            <table class="w-full text-left border-collapse text-xs">
                                <thead>
                                    <tr class="bg-slate-50/75 border-b border-slate-200/80 text-[11px] font-bold text-slate-500 uppercase tracking-wider">
                                        <th class="py-3 px-3.5">ID</th>
                                        <th class="py-3 px-3.5">Employee</th>
                                        <th class="py-3 px-3.5">Department</th>
                                        <th class="py-3 px-3.5">Leave Type</th>
                                        <th class="py-3 px-3.5">Start Date</th>
                                        <th class="py-3 px-3.5">End Date</th>
                                        <th class="py-3 px-3.5 text-center">Days</th>
                                        <th class="py-3 px-3.5">Status</th>
                                        <th class="py-3 px-3.5">Reason</th>
                                        <th class="py-3 px-3.5">Reviewed By</th>
                                        <th class="py-3 px-3.5">Manager Remarks</th>
                                        <th class="py-3 px-3.5">Applied On</th>
                                    </tr>
                                </thead>
                                <tbody id="reportTbody" class="divide-y divide-slate-100 text-slate-700">
                                    <tr>
                                        <td colspan="12" class="text-center py-12 text-slate-400">
                                            <i class="fa fa-spinner fa-spin text-xl mb-2 block text-indigo-500"></i>
                                            Loading leave report...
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
        let searchTimer = null;
        let reportData = [];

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

        function debounceSearch() {
            clearTimeout(searchTimer);
            searchTimer = setTimeout(() => {
                loadReport();
            }, 300);
        }

        function applyPreset(preset, btn) {
            document.querySelectorAll('.preset-btn').forEach(b => b.classList.remove('active'));
            if (btn) btn.classList.add('active');

            const now = new Date();
            const y = now.getFullYear();
            const m = now.getMonth();

            const dateFromInput = document.getElementById('dateFrom');
            const dateToInput = document.getElementById('dateTo');

            const formatDate = (d) => {
                const year = d.getFullYear();
                const month = String(d.getMonth() + 1).padStart(2, '0');
                const day = String(d.getDate()).padStart(2, '0');
                return `${year}-${month}-${day}`;
            };

            if (preset === 'this_month') {
                const firstDay = new Date(y, m, 1);
                const lastDay = new Date(y, m + 1, 0);
                dateFromInput.value = formatDate(firstDay);
                dateToInput.value = formatDate(lastDay);
            } else if (preset === 'last_month') {
                const firstDay = new Date(y, m - 1, 1);
                const lastDay = new Date(y, m, 0);
                dateFromInput.value = formatDate(firstDay);
                dateToInput.value = formatDate(lastDay);
            } else if (preset === 'this_quarter') {
                const qMonth = Math.floor(m / 3) * 3;
                const firstDay = new Date(y, qMonth, 1);
                const lastDay = new Date(y, qMonth + 3, 0);
                dateFromInput.value = formatDate(firstDay);
                dateToInput.value = formatDate(lastDay);
            } else if (preset === 'this_year') {
                dateFromInput.value = `${y}-01-01`;
                dateToInput.value = `${y}-12-31`;
            } else if (preset === 'all') {
                dateFromInput.value = '';
                dateToInput.value = '';
            }

            loadReport();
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

        async function loadReport() {
            const tbody = document.getElementById('reportTbody');
            tbody.innerHTML = `<tr><td colspan="12" class="text-center py-12 text-slate-400"><i class="fa fa-spinner fa-spin text-xl mb-2 block text-indigo-500"></i>Loading report...</td></tr>`;

            const dateFrom = document.getElementById('dateFrom').value;
            const dateTo   = document.getElementById('dateTo').value;
            const dept     = document.getElementById('deptSelect').value;
            const type     = document.getElementById('typeSelect').value;
            const status   = document.getElementById('statusSelect').value;
            const search   = document.getElementById('searchInput').value.trim();

            let url = `../api/leave_requests.php?action=list&view_all=1`;
            if (dateFrom) url += `&date_from=${encodeURIComponent(dateFrom)}`;
            if (dateTo) url += `&date_to=${encodeURIComponent(dateTo)}`;
            if (dept !== 'all') url += `&department_id=${encodeURIComponent(dept)}`;
            if (type !== 'all') url += `&leave_type=${encodeURIComponent(type)}`;
            if (status !== 'all') url += `&status=${encodeURIComponent(status)}`;
            if (search) url += `&search=${encodeURIComponent(search)}`;

            try {
                const res = await fetch(url);
                const json = await res.json();
                if (!json.success) throw new Error(json.error || 'Failed to load report.');

                reportData = json.data || [];
                document.getElementById('recordCountBadge').textContent = `${reportData.length} records`;

                // Update date label
                let rangeLabel = 'All Records';
                if (dateFrom && dateTo) {
                    rangeLabel = `${dateFrom} to ${dateTo}`;
                } else if (dateFrom) {
                    rangeLabel = `From ${dateFrom}`;
                } else if (dateTo) {
                    rangeLabel = `Until ${dateTo}`;
                }
                document.getElementById('filteredRangeText').textContent = rangeLabel;

                // Compute KPI metrics from filtered rows
                let approvedDays = 0;
                let approvedCount = 0;
                let pendingCount = 0;
                let rejectedCount = 0;

                reportData.forEach(r => {
                    const st = (r.status || '').toLowerCase();
                    const days = parseInt(r.duration_days, 10) || 1;
                    if (st === 'approved') {
                        approvedCount++;
                        approvedDays += days;
                    } else if (st === 'pending') {
                        pendingCount++;
                    } else if (st === 'rejected') {
                        rejectedCount++;
                    }
                });

                document.getElementById('statApprovedDays').textContent = approvedDays;
                document.getElementById('statApprovedCount').textContent = approvedCount;
                document.getElementById('statPendingCount').textContent = pendingCount;
                document.getElementById('statRejectedCount').textContent = rejectedCount;

                if (!reportData.length) {
                    tbody.innerHTML = `
                        <tr>
                            <td colspan="12" class="text-center py-12">
                                <div class="w-12 h-12 rounded-full bg-slate-100 text-slate-400 flex items-center justify-center mx-auto mb-2 text-lg">
                                    <i class="fa-regular fa-folder-open"></i>
                                </div>
                                <p class="text-sm font-semibold text-slate-600">No records found for the selected criteria</p>
                                <p class="text-xs text-slate-400 mt-0.5">Try clearing filters or selecting a broader date range.</p>
                            </td>
                        </tr>
                    `;
                    return;
                }

                tbody.innerHTML = reportData.map(row => {
                    const days = row.duration_days || 1;
                    let managerText = '<span class="text-slate-400">—</span>';
                    if (row.manager_first_name || row.manager_last_name) {
                        managerText = `${escapeHtml(row.manager_first_name)} ${escapeHtml(row.manager_last_name)}`;
                    }

                    return `
                        <tr class="hover:bg-slate-50/80 transition-colors">
                            <td class="py-2.5 px-3.5 text-slate-400 font-mono text-[11px]">#${row.id}</td>
                            <td class="py-2.5 px-3.5 font-bold text-slate-800">
                                <div>${escapeHtml(row.first_name)} ${escapeHtml(row.last_name)}</div>
                                <div class="text-[10px] text-slate-400 font-normal">@${escapeHtml(row.username)}</div>
                            </td>
                            <td class="py-2.5 px-3.5">
                                <span class="px-2 py-0.5 rounded-md bg-slate-100 text-slate-600 font-medium text-[11px] border border-slate-200/60">
                                    ${escapeHtml(row.dept_name)}
                                </span>
                            </td>
                            <td class="py-2.5 px-3.5">${getLeaveTypeBadge(row.leave_type)}</td>
                            <td class="py-2.5 px-3.5 font-medium">${escapeHtml(row.start_date)}</td>
                            <td class="py-2.5 px-3.5 font-medium">${escapeHtml(row.end_date)}</td>
                            <td class="py-2.5 px-3.5 text-center font-bold text-indigo-600">${days}</td>
                            <td class="py-2.5 px-3.5">${getStatusPill(row.status)}</td>
                            <td class="py-2.5 px-3.5 max-w-xs truncate text-slate-600" title="${escapeHtml(row.reason)}">${escapeHtml(row.reason)}</td>
                            <td class="py-2.5 px-3.5 font-medium text-slate-700">${managerText}</td>
                            <td class="py-2.5 px-3.5 text-slate-500 italic max-w-xs truncate" title="${escapeHtml(row.manager_remarks || '')}">
                                ${escapeHtml(row.manager_remarks || '—')}
                            </td>
                            <td class="py-2.5 px-3.5 text-slate-400 text-[11px]">${escapeHtml(row.created_at || '').substring(0, 10)}</td>
                        </tr>
                    `;
                }).join('');

            } catch (e) {
                tbody.innerHTML = `<tr><td colspan="12" class="text-center py-10 text-rose-500 font-semibold"><i class="fa fa-triangle-exclamation mr-1.5"></i> ${escapeHtml(e.message)}</td></tr>`;
            }
        }

        function exportCsv() {
            const dateFrom = document.getElementById('dateFrom').value;
            const dateTo   = document.getElementById('dateTo').value;
            const dept     = document.getElementById('deptSelect').value;
            const type     = document.getElementById('typeSelect').value;
            const status   = document.getElementById('statusSelect').value;
            const search   = document.getElementById('searchInput').value.trim();

            let url = `../api/leave_requests.php?action=export_csv`;
            if (dateFrom) url += `&date_from=${encodeURIComponent(dateFrom)}`;
            if (dateTo) url += `&date_to=${encodeURIComponent(dateTo)}`;
            if (dept !== 'all') url += `&department_id=${encodeURIComponent(dept)}`;
            if (type !== 'all') url += `&leave_type=${encodeURIComponent(type)}`;
            if (status !== 'all') url += `&status=${encodeURIComponent(status)}`;
            if (search) url += `&search=${encodeURIComponent(search)}`;

            window.location.href = url;
        }

        // Initialize
        loadDepartments();
        applyPreset('this_month', document.querySelector('.preset-btn.active'));
    </script>
</body>
</html>

