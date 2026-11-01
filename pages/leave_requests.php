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
$isAdmin = in_array($role, ['admin', 'superadmin'], true);
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <title>Leave Requests · WorkSync</title>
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
        <?php sidebar('leave_requests'); ?>
        <div class="flex-1 flex flex-col min-w-0">
            <?php navbar(); ?>

            <main class="flex-1 main-body">
                <div class="mx-auto max-w-7xl px-4 md:px-8 py-6 space-y-6">

                    <!-- Header -->
                    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 pb-2 border-b border-slate-200/80">
                        <div class="flex items-center gap-3">
                            <div class="w-12 h-12 rounded-2xl bg-indigo-50 border border-indigo-100 text-indigo-600 flex items-center justify-center text-xl shadow-xs shrink-0">
                                <i class="fa-solid fa-calendar-check"></i>
                            </div>
                            <div>
                                <h1 class="text-2xl font-bold tracking-tight text-slate-900">Leave Requests</h1>
                                <p class="text-xs md:text-sm text-slate-500">
                                    Submit leave applications and monitor approval statuses.
                                </p>
                            </div>
                        </div>

                        <!-- Top Actions -->
                        <div class="flex items-center gap-2">
                            <?php if ($isAdmin): ?>
                            <a href="leave_approvals.php" class="px-3.5 py-2 rounded-xl text-xs font-semibold bg-white border border-slate-200 text-slate-700 hover:bg-slate-50 hover:border-slate-300 shadow-xs inline-flex items-center gap-2 transition-all">
                                <i class="fa-solid fa-clipboard-check text-indigo-600"></i> Go to Approvals
                            </a>
                            <?php endif; ?>
                            <button type="button" onclick="openNewLeaveModal()" class="px-4 py-2 rounded-xl text-xs font-bold bg-indigo-600 hover:bg-indigo-700 text-white shadow-sm inline-flex items-center gap-2 transition-all">
                                <i class="fa fa-plus"></i> Request Leave
                            </button>
                        </div>
                    </div>

                    <?php if ($isAdmin): ?>
                    <!-- Admin Shortcut Banner -->
                    <div class="p-4 rounded-xl bg-gradient-to-r from-indigo-50 via-purple-50 to-indigo-50 border border-indigo-100 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                        <div class="flex items-center gap-3">
                            <div class="w-9 h-9 rounded-xl bg-indigo-600 text-white flex items-center justify-center text-sm shadow-sm shrink-0">
                                <i class="fa-solid fa-shield-halved"></i>
                            </div>
                            <div>
                                <h4 class="text-xs font-bold text-slate-800">Administrator Tools: Leave Approvals &amp; Reporting</h4>
                                <p class="text-[11px] text-slate-500">Need to approve team leaves or export payroll leave reports? Use the dedicated management dashboards.</p>
                            </div>
                        </div>
                        <div class="flex items-center gap-2 shrink-0">
                            <a href="leave_approvals.php" class="px-3 py-1.5 rounded-lg text-xs font-bold bg-white text-indigo-700 hover:bg-indigo-50 border border-indigo-200 shadow-2xs inline-flex items-center gap-1.5 transition-all">
                                <i class="fa-solid fa-clipboard-check"></i> Leave Approvals
                            </a>
                            <a href="leave_report.php" class="px-3 py-1.5 rounded-lg text-xs font-bold bg-white text-slate-700 hover:bg-slate-50 border border-slate-200 shadow-2xs inline-flex items-center gap-1.5 transition-all">
                                <i class="fa-solid fa-file-lines"></i> Leave Report
                            </a>
                        </div>
                    </div>
                    <?php endif; ?>

                    <!-- Personal Leave KPI Stats -->
                    <div class="grid grid-cols-2 md:grid-cols-4 gap-4">
                        <div class="card p-4 bg-white border-l-4 border-l-amber-500">
                            <p class="text-[11px] font-bold text-slate-400 uppercase tracking-wider">Pending Requests</p>
                            <h3 id="statMyPending" class="text-2xl font-bold text-slate-900 mt-1">0</h3>
                            <p class="text-[11px] text-amber-600 font-semibold mt-1">Under review</p>
                        </div>
                        <div class="card p-4 bg-white border-l-4 border-l-emerald-500">
                            <p class="text-[11px] font-bold text-slate-400 uppercase tracking-wider">Approved Leaves</p>
                            <h3 id="statMyApproved" class="text-2xl font-bold text-slate-900 mt-1">0</h3>
                            <p class="text-[11px] text-emerald-600 font-semibold mt-1"><span id="statMyDays">0</span> days granted</p>
                        </div>
                        <div class="card p-4 bg-white border-l-4 border-l-rose-500">
                            <p class="text-[11px] font-bold text-slate-400 uppercase tracking-wider">Rejected Leaves</p>
                            <h3 id="statMyRejected" class="text-2xl font-bold text-slate-900 mt-1">0</h3>
                            <p class="text-[11px] text-slate-400 mt-1">Declined applications</p>
                        </div>
                        <div class="card p-4 bg-white border-l-4 border-l-indigo-500">
                            <p class="text-[11px] font-bold text-slate-400 uppercase tracking-wider">Total Submissions</p>
                            <h3 id="statMyTotal" class="text-2xl font-bold text-slate-900 mt-1">0</h3>
                            <p class="text-[11px] text-slate-400 mt-1">All time records</p>
                        </div>
                    </div>

                    <!-- Leave Table -->
                    <div class="card overflow-hidden bg-white">
                        <div class="p-4 border-b border-slate-100 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                            <div class="flex items-center gap-2">
                                <h2 class="text-sm font-bold text-slate-800">Your Leave Applications</h2>
                                <span id="recordCountBadge" class="text-xs px-2 py-0.5 rounded-full bg-slate-100 text-slate-600 font-semibold">0 records</span>
                            </div>

                            <div class="flex items-center gap-2">
                                <select id="statusFilter" class="input py-1 text-xs bg-slate-50/50" onchange="loadLeaves()">
                                    <option value="all">All Statuses</option>
                                    <option value="pending">Pending</option>
                                    <option value="approved">Approved</option>
                                    <option value="rejected">Rejected</option>
                                </select>
                                <button type="button" onclick="loadLeaves()" class="text-xs text-indigo-600 hover:text-indigo-800 font-semibold inline-flex items-center gap-1.5 px-2.5 py-1.5 rounded-lg border border-slate-200 bg-slate-50 hover:bg-slate-100 transition-colors">
                                    <i class="fa fa-rotate"></i> Refresh
                                </button>
                            </div>
                        </div>

                        <div class="overflow-x-auto">
                            <table class="w-full text-left border-collapse text-xs">
                                <thead>
                                    <tr class="bg-slate-50/75 border-b border-slate-200/80 text-[11px] font-bold text-slate-500 uppercase tracking-wider">
                                        <th class="py-3 px-4">Leave Type</th>
                                        <th class="py-3 px-4">Duration &amp; Dates</th>
                                        <th class="py-3 px-4">Reason</th>
                                        <th class="py-3 px-4">Status</th>
                                        <th class="py-3 px-4">Manager Remarks</th>
                                        <th class="py-3 px-4">Requested On</th>
                                    </tr>
                                </thead>
                                <tbody id="leavesTbody" class="divide-y divide-slate-100 text-slate-700">
                                    <tr>
                                        <td colspan="6" class="text-center py-12 text-slate-400">
                                            <i class="fa fa-spinner fa-spin text-xl mb-2 block text-indigo-500"></i>
                                            Loading leave history...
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

    <!-- New Leave Modal -->
    <div id="newLeaveModal" class="hidden fixed inset-0 z-[100]">
        <div class="absolute inset-0 bg-slate-900/50 backdrop-blur-xs transition-opacity" onclick="closeNewLeaveModal()"></div>
        <div class="absolute inset-0 flex items-center justify-center p-4">
            <div class="relative w-full max-w-lg bg-white rounded-2xl shadow-2xl border border-slate-200 overflow-hidden transform transition-all">
                <!-- Modal Header -->
                <div class="px-6 py-4 border-b border-slate-100 flex items-center justify-between bg-slate-50/50">
                    <div class="flex items-center gap-3">
                        <div class="w-10 h-10 rounded-xl bg-indigo-50 border border-indigo-100 text-indigo-600 flex items-center justify-center text-base shadow-xs shrink-0">
                            <i class="fa-solid fa-calendar-plus"></i>
                        </div>
                        <div>
                            <h3 class="text-base font-bold text-slate-800">Request Leave</h3>
                            <p class="text-xs text-slate-400">Submit a new leave application for managerial review.</p>
                        </div>
                    </div>
                    <button type="button" onclick="closeNewLeaveModal()" class="w-8 h-8 rounded-full text-slate-400 hover:text-slate-600 hover:bg-slate-100 flex items-center justify-center transition-colors">
                        <i class="fa fa-times text-sm"></i>
                    </button>
                </div>

                <form id="leaveForm" onsubmit="submitLeave(event)" class="p-6 space-y-4 text-xs">
                    <div>
                        <label class="block text-[11px] font-bold text-slate-600 uppercase tracking-wider mb-1.5">Leave Type *</label>
                        <select name="leave_type" required class="input w-full py-2 text-xs bg-slate-50/50 hover:bg-white focus:bg-white font-medium">
                            <option value="">Select Leave Type</option>
                            <option value="Vacation">Vacation Leave</option>
                            <option value="Sick">Sick Leave</option>
                            <option value="Unpaid">Unpaid Leave</option>
                            <option value="Emergency">Emergency Leave</option>
                            <option value="Other">Other</option>
                        </select>
                    </div>

                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="block text-[11px] font-bold text-slate-600 uppercase tracking-wider mb-1.5">Start Date *</label>
                            <input type="date" name="start_date" id="modalStartDate" required class="input w-full py-2 text-xs bg-slate-50/50 hover:bg-white focus:bg-white font-medium" onchange="calculateModalDays()" />
                        </div>
                        <div>
                            <label class="block text-[11px] font-bold text-slate-600 uppercase tracking-wider mb-1.5">End Date *</label>
                            <input type="date" name="end_date" id="modalEndDate" required class="input w-full py-2 text-xs bg-slate-50/50 hover:bg-white focus:bg-white font-medium" onchange="calculateModalDays()" />
                        </div>
                    </div>

                    <!-- Duration Preview -->
                    <div id="durationPreviewBox" class="p-2.5 rounded-xl bg-indigo-50/60 border border-indigo-100 flex items-center justify-between text-indigo-900 font-semibold text-xs">
                        <span class="flex items-center gap-1.5"><i class="fa-regular fa-clock text-indigo-600"></i> Total Duration:</span>
                        <span id="modalDurationText" class="font-bold text-indigo-700">1 day</span>
                    </div>

                    <div>
                        <label class="block text-[11px] font-bold text-slate-600 uppercase tracking-wider mb-1.5">Reason / Justification *</label>
                        <textarea name="reason" required rows="3" class="input w-full text-xs bg-slate-50/50 hover:bg-white focus:bg-white" placeholder="Provide a brief explanation or reason for your leave request..."></textarea>
                    </div>

                    <!-- Modal Footer -->
                    <div class="pt-3 border-t border-slate-100 flex items-center justify-end gap-2">
                        <button type="button" onclick="closeNewLeaveModal()" class="px-4 py-2 rounded-xl text-xs font-semibold text-slate-600 hover:bg-slate-100 transition-colors">
                            Cancel
                        </button>
                        <button type="submit" id="submitLeaveBtn" class="px-5 py-2 rounded-xl text-xs font-bold text-white bg-indigo-600 hover:bg-indigo-700 shadow-sm transition-all inline-flex items-center gap-1.5">
                            <i class="fa fa-paper-plane"></i> Submit Request
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <?= script_list() ?>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

    <script>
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

        function openNewLeaveModal() {
            const today = new Date().toISOString().substring(0, 10);
            const startInput = document.getElementById('modalStartDate');
            const endInput = document.getElementById('modalEndDate');
            if (!startInput.value) startInput.value = today;
            if (!endInput.value) endInput.value = today;
            calculateModalDays();
            document.getElementById('newLeaveModal').classList.remove('hidden');
        }

        function closeNewLeaveModal() {
            document.getElementById('newLeaveModal').classList.add('hidden');
        }

        function calculateModalDays() {
            const s = document.getElementById('modalStartDate').value;
            const e = document.getElementById('modalEndDate').value;
            const textEl = document.getElementById('modalDurationText');
            if (s && e) {
                const d1 = new Date(s);
                const d2 = new Date(e);
                const diffTime = d2 - d1;
                const diffDays = Math.ceil(diffTime / (1000 * 60 * 60 * 24)) + 1;
                if (diffDays > 0) {
                    textEl.textContent = `${diffDays} ${diffDays === 1 ? 'day' : 'days'}`;
                } else {
                    textEl.textContent = 'Invalid date range';
                }
            }
        }

        async function loadStats() {
            try {
                const res = await fetch('../api/leave_requests.php?action=stats&view_all=0');
                const json = await res.json();
                if (json.success && json.data) {
                    const d = json.data;
                    document.getElementById('statMyPending').textContent = d.pending ?? 0;
                    document.getElementById('statMyApproved').textContent = d.approved ?? 0;
                    document.getElementById('statMyRejected').textContent = d.rejected ?? 0;
                    document.getElementById('statMyTotal').textContent = d.total ?? 0;
                    document.getElementById('statMyDays').textContent = d.total_approved_days ?? 0;
                }
            } catch (e) {
                console.error('Failed to load personal stats', e);
            }
        }

        async function loadLeaves() {
            const tbody = document.getElementById('leavesTbody');
            tbody.innerHTML = `<tr><td colspan="6" class="text-center py-12 text-slate-400"><i class="fa fa-spinner fa-spin text-xl mb-2 block text-indigo-500"></i>Loading leave history...</td></tr>`;

            const status = document.getElementById('statusFilter').value;
            let url = `../api/leave_requests.php?action=list&view_all=0`;
            if (status !== 'all') url += `&status=${encodeURIComponent(status)}`;

            try {
                const res = await fetch(url);
                const json = await res.json();
                if (!json.success) throw new Error(json.error || 'Failed to load leaves.');

                const rows = json.data || [];
                document.getElementById('recordCountBadge').textContent = `${rows.length} records`;

                if (!rows.length) {
                    tbody.innerHTML = `
                        <tr>
                            <td colspan="6" class="text-center py-12">
                                <div class="w-12 h-12 rounded-full bg-slate-100 text-slate-400 flex items-center justify-center mx-auto mb-2 text-lg">
                                    <i class="fa-regular fa-calendar"></i>
                                </div>
                                <p class="text-sm font-semibold text-slate-600">No leave requests found</p>
                                <p class="text-xs text-slate-400 mt-0.5">Click "Request Leave" above to submit an application.</p>
                            </td>
                        </tr>
                    `;
                    return;
                }

                tbody.innerHTML = rows.map(r => {
                    const days = r.duration_days || 1;
                    return `
                        <tr class="hover:bg-slate-50/80 transition-colors">
                            <td class="py-3 px-4 font-bold text-slate-800">
                                ${getLeaveTypeBadge(r.leave_type)}
                            </td>
                            <td class="py-3 px-4">
                                <div class="font-semibold text-slate-800">${escapeHtml(r.start_date)} → ${escapeHtml(r.end_date)}</div>
                                <div class="text-[11px] text-indigo-600 font-bold mt-0.5">${days} ${days === 1 ? 'day' : 'days'}</div>
                            </td>
                            <td class="py-3 px-4 max-w-xs">
                                <p class="truncate text-slate-600" title="${escapeHtml(r.reason)}">${escapeHtml(r.reason)}</p>
                            </td>
                            <td class="py-3 px-4">
                                ${getStatusPill(r.status)}
                            </td>
                            <td class="py-3 px-4 max-w-xs">
                                ${r.manager_remarks 
                                    ? `<p class="truncate text-slate-700 italic" title="${escapeHtml(r.manager_remarks)}">"${escapeHtml(r.manager_remarks)}"</p>` 
                                    : `<span class="text-slate-400">—</span>`}
                            </td>
                            <td class="py-3 px-4 text-slate-400 text-[11px]">
                                ${escapeHtml(r.created_at || '').substring(0, 10)}
                            </td>
                        </tr>
                    `;
                }).join('');

            } catch (e) {
                tbody.innerHTML = `<tr><td colspan="6" class="text-center py-10 text-rose-500 font-semibold"><i class="fa fa-triangle-exclamation mr-1.5"></i> ${escapeHtml(e.message)}</td></tr>`;
            }
        }

        async function submitLeave(e) {
            e.preventDefault();
            const form = e.target;
            const submitBtn = document.getElementById('submitLeaveBtn');
            submitBtn.disabled = true;
            submitBtn.innerHTML = '<i class="fa fa-spinner fa-spin"></i> Submitting...';

            const fd = new FormData(form);
            fd.append('action', 'create');

            try {
                const res = await fetch('../api/leave_requests.php', { method: 'POST', body: fd });
                const json = await res.json();
                if (!json.success) throw new Error(json.error || 'Failed to submit request');

                Swal.fire({
                    icon: 'success',
                    title: 'Request Submitted',
                    text: json.data,
                    timer: 2000,
                    showConfirmButton: false
                });

                form.reset();
                closeNewLeaveModal();
                loadStats();
                loadLeaves();
            } catch (err) {
                Swal.fire({
                    icon: 'error',
                    title: 'Submission Failed',
                    text: err.message
                });
            } finally {
                submitBtn.disabled = false;
                submitBtn.innerHTML = '<i class="fa fa-paper-plane"></i> Submit Request';
            }
        }

        // Initialize
        loadStats();
        loadLeaves();
    </script>
</body>
</html>
