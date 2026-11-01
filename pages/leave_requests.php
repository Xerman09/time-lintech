<?php
$parent = '../';
require_once $parent . '/modules/auth.php';
include $parent . '/modules/function.php';
include_once $parent . 'assets/modules/nav_bar.php';
include_once $parent . 'assets/modules/sidebar.php';
include_once $parent . 'assets/modules/link_list.php';
include_once $parent . 'assets/modules/script_list.php';
require_login();

$role = $_SESSION['role'] ?? 'employee';
$isAdmin = in_array($role, ['admin', 'superadmin']);
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <title>Leave Requests</title>
    <?php app_favicon(); ?>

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
            display: inline-flex;
            align-items: center;
            justify-content: center;
            transition: all 0.2s;
            cursor: pointer;
        }

        .btn-primary { background: #4f46e5; color: #fff; }
        .btn-primary:hover { background: #4338ca; }
        .btn-light { background: #f3f4f6; color: #111827; }
        .btn-light:hover { background: #e5e7eb; }
        
        .table th {
            font-weight: 600;
            color: #334155;
            background: #f8fafc;
            padding: 12px 14px;
            border-bottom: 1px solid #eef0f3;
            text-align: left;
        }

        .table td {
            padding: 12px 14px;
            border-bottom: 1px solid #eef0f3;
        }

        .pill {
            border-radius: 999px;
            padding: 4px 10px;
            font-size: 12px;
            font-weight: 600;
        }
        
        .badge-pending { background: #fef08a; color: #854d0e; }
        .badge-approved { background: #dcfce7; color: #166534; }
        .badge-rejected { background: #fee2e2; color: #991b1b; }
    </style>
</head>

<body class="bg-slate-50 text-slate-800">
    <div class="min-h-screen w-full flex">
        <?php sidebar('leave_requests'); ?>
        <div class="flex-1 flex flex-col min-w-0">
            <?php navbar(); ?>

            <main class="flex-1 main-body">
                <div class="mx-auto max-w-7xl px-4 py-6">
                    <div class="flex items-center justify-between mb-6">
                        <h1 class="text-2xl font-semibold">Leave Requests</h1>
                        <button onclick="document.getElementById('newLeaveModal').classList.remove('hidden')" class="btn btn-primary shadow-sm">
                            <i class="fa fa-plus mr-2"></i> Request Leave
                        </button>
                    </div>

                    <section class="card">
                        <div class="card-header flex justify-between items-center">
                            <span>Your Leave History</span>
                            <?php if ($isAdmin): ?>
                            <div class="flex items-center gap-2">
                                <label class="text-sm text-slate-600 font-normal cursor-pointer flex items-center gap-2 bg-slate-50 px-3 py-1.5 rounded-lg border border-slate-200 hover:bg-slate-100 transition-colors">
                                    <input type="checkbox" id="viewAllCheck" class="rounded border-slate-300 text-indigo-600 focus:ring-indigo-500 w-4 h-4" onchange="loadLeaves()">
                                    View All Employee Requests
                                </label>
                            </div>
                            <?php endif; ?>
                        </div>

                        <div class="card-body">
                            <div class="overflow-x-auto">
                                <table class="table w-full">
                                    <thead>
                                        <tr>
                                            <th>Employee</th>
                                            <th>Leave Type</th>
                                            <th>Start Date</th>
                                            <th>End Date</th>
                                            <th>Reason</th>
                                            <th>Requested On</th>
                                            <th>Status</th>
                                            <?php if ($isAdmin): ?>
                                            <th class="w-24 text-center" id="actionHeader" style="display: none;">Actions</th>
                                            <?php endif; ?>
                                        </tr>
                                    </thead>
                                    <tbody id="leavesTbody">
                                        <tr>
                                            <td colspan="8" class="text-center text-slate-500 py-8">Loading…</td>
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

    <!-- New Leave Modal -->
    <div id="newLeaveModal" class="hidden fixed inset-0 z-[100] flex items-center justify-center bg-slate-900/50 backdrop-blur-sm">
        <div class="bg-white rounded-xl shadow-xl w-full max-w-lg m-4">
            <form id="leaveForm" onsubmit="submitLeave(event)">
                <div class="flex items-center justify-between p-5 border-b border-slate-100">
                    <h3 class="text-xl font-semibold text-slate-800">Request Leave</h3>
                    <button type="button" class="text-slate-400 hover:text-slate-600" onclick="document.getElementById('newLeaveModal').classList.add('hidden')">
                        <i class="fa fa-times text-xl"></i>
                    </button>
                </div>
                <div class="p-6 space-y-4">
                    <div>
                        <label class="block text-sm font-medium text-slate-700 mb-1">Leave Type</label>
                        <select name="leave_type" required class="input bg-white">
                            <option value="">Select Type</option>
                            <option value="Vacation">Vacation</option>
                            <option value="Sick">Sick Leave</option>
                            <option value="Unpaid">Unpaid Leave</option>
                            <option value="Other">Other</option>
                        </select>
                    </div>
                    <div class="grid grid-cols-2 gap-4">
                        <div>
                            <label class="block text-sm font-medium text-slate-700 mb-1">Start Date</label>
                            <input type="date" name="start_date" required class="input bg-white" />
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-slate-700 mb-1">End Date</label>
                            <input type="date" name="end_date" required class="input bg-white" />
                        </div>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-slate-700 mb-1">Reason</label>
                        <textarea name="reason" required class="input bg-white" rows="3" placeholder="Brief reason for the leave..."></textarea>
                    </div>
                </div>
                <div class="p-5 border-t border-slate-100 bg-slate-50 rounded-b-xl flex justify-end gap-3">
                    <button type="button" class="btn btn-light" onclick="document.getElementById('newLeaveModal').classList.add('hidden')">Cancel</button>
                    <button type="submit" class="btn btn-primary shadow-sm"><i class="fa fa-paper-plane mr-2"></i> Submit Request</button>
                </div>
            </form>
        </div>
    </div>

    <?= script_list() ?>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

    <script>
        const isAdmin = <?= json_encode($isAdmin) ?>;
        const tbody = document.getElementById('leavesTbody');
        
        function escapeHtml(s) {
            return (s ?? '').toString().replace(/[&<>"']/g, m => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#039;' }[m]));
        }

        function getBadgeHtml(status) {
            let badgeClass = 'badge-pending';
            if (status === 'approved') badgeClass = 'badge-approved';
            else if (status === 'rejected') badgeClass = 'badge-rejected';
            return `<span class="pill ${badgeClass}">${escapeHtml((status || '').charAt(0).toUpperCase() + (status || '').slice(1))}</span>`;
        }

        async function loadLeaves() {
            let viewAll = 0;
            if (isAdmin && document.getElementById('viewAllCheck')) {
                viewAll = document.getElementById('viewAllCheck').checked ? 1 : 0;
                document.getElementById('actionHeader').style.display = viewAll ? 'table-cell' : 'none';
            }

            tbody.innerHTML = `<tr><td colspan="8" class="text-center text-slate-500 py-8">Loading…</td></tr>`;
            try {
                const res = await fetch(`../api/leave_requests.php?action=list&view_all=${viewAll}`);
                const json = await res.json();
                if (!json.success) throw new Error(json.error || 'Failed to load leaves');

                if (!json.data.length) {
                    tbody.innerHTML = `<tr><td colspan="8" class="text-center text-slate-500 py-8">No leave requests found.</td></tr>`;
                    return;
                }

                tbody.innerHTML = json.data.map(row => {
                    let actionsHtml = '';
                    if (isAdmin && viewAll) {
                        if (row.status === 'pending') {
                            actionsHtml = `
                                <td class="text-center whitespace-nowrap">
                                    <button class="btn bg-emerald-50 text-emerald-600 hover:bg-emerald-100 p-2 rounded-full w-8 h-8 inline-flex items-center justify-center mr-1 shadow-sm" onclick="updateStatus(${row.id}, 'approved')" title="Approve">
                                        <i class="fa fa-check"></i>
                                    </button>
                                    <button class="btn bg-rose-50 text-rose-600 hover:bg-rose-100 p-2 rounded-full w-8 h-8 inline-flex items-center justify-center shadow-sm" onclick="updateStatus(${row.id}, 'rejected')" title="Reject">
                                        <i class="fa fa-times"></i>
                                    </button>
                                </td>
                            `;
                        } else {
                            actionsHtml = `<td class="text-center text-slate-400">-</td>`;
                        }
                    } else if (isAdmin && !viewAll) {
                        actionsHtml = `<td class="hidden"></td>`;
                    }

                    return `
                        <tr>
                            <td class="font-medium text-slate-700">${escapeHtml(row.first_name)} ${escapeHtml(row.last_name)}</td>
                            <td>${escapeHtml(row.leave_type)}</td>
                            <td>${escapeHtml(row.start_date)}</td>
                            <td>${escapeHtml(row.end_date)}</td>
                            <td class="text-slate-600 max-w-xs truncate" title="${escapeHtml(row.reason)}">${escapeHtml(row.reason)}</td>
                            <td class="text-slate-500 text-sm">${escapeHtml(row.created_at).substring(0, 10)}</td>
                            <td>${getBadgeHtml(row.status)}</td>
                            ${actionsHtml}
                        </tr>
                    `;
                }).join('');
            } catch (e) {
                tbody.innerHTML = `<tr><td colspan="8" class="text-center text-red-500 py-8"><i class="fa fa-exclamation-triangle mr-2"></i> ${e.message}</td></tr>`;
            }
        }

        async function submitLeave(e) {
            e.preventDefault();
            const form = e.target;
            const fd = new FormData(form);
            fd.append('action', 'create');

            try {
                const res = await fetch('../api/leave_requests.php', { method: 'POST', body: fd });
                const json = await res.json();
                if (!json.success) throw new Error(json.error || 'Failed to submit request');
                
                Swal.fire('Success', json.data, 'success');
                form.reset();
                document.getElementById('newLeaveModal').classList.add('hidden');
                loadLeaves();
            } catch (err) {
                Swal.fire('Error', err.message, 'error');
            }
        }

        async function updateStatus(id, newStatus) {
            const result = await Swal.fire({
                title: 'Confirm',
                text: `Are you sure you want to ${newStatus} this request?`,
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: newStatus === 'approved' ? '#10b981' : '#f43f5e',
                confirmButtonText: `Yes, ${newStatus} it!`
            });
            if (!result.isConfirmed) return;

            try {
                const fd = new FormData();
                fd.append('action', 'update_status');
                fd.append('request_id', id);
                fd.append('new_status', newStatus);

                const res = await fetch('../api/leave_requests.php', { method: 'POST', body: fd });
                const json = await res.json();
                if (!json.success) throw new Error(json.error || 'Failed to update status');
                
                Swal.fire('Updated!', `Leave request has been ${newStatus}.`, 'success');
                loadLeaves();
            } catch (err) {
                Swal.fire('Error', err.message, 'error');
            }
        }

        // Init
        loadLeaves();
    </script>
</body>
</html>
