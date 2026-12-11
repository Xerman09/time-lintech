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
    header('Location: overtime_requests.php');
    exit;
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <title>Overtime Approvals · WorkSync</title>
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
        .ot-table th {
            font-size: 11px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.03em;
            white-space: nowrap;
            padding: 0.7rem 0.85rem;
        }
        .ot-table td {
            padding: 0.75rem 0.85rem;
            font-size: 13px;
        }
    </style>
</head>

<body class="bg-slate-50 text-slate-800 antialiased">
    <div class="min-h-screen w-full flex">
        <?php sidebar('overtime_approvals'); ?>
        <div class="flex-1 flex flex-col min-w-0">
            <?php navbar(); ?>

            <main class="flex-1 main-body">
                <div class="mx-auto max-w-[1400px] px-4 sm:px-6 py-6 space-y-5">

                    <!-- Page Header -->
                    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                        <div class="flex items-center gap-3.5">
                            <div class="w-11 h-11 rounded-2xl bg-emerald-50 border border-emerald-200/70 text-emerald-600 flex items-center justify-center text-lg shadow-sm shrink-0">
                                <i class="fa-solid fa-clipboard-check"></i>
                            </div>
                            <div>
                                <h1 class="text-2xl font-bold text-slate-800 tracking-tight">Overtime Approvals</h1>
                                <p class="text-xs sm:text-sm text-slate-500 mt-0.5">
                                    Review, approve, or reject employee overtime requests across your organization.
                                </p>
                            </div>
                        </div>

                        <div class="flex items-center gap-2 shrink-0">
                            <button type="button" id="exportCsvBtn"
                                class="px-3.5 py-2.5 rounded-xl border border-slate-200 bg-white hover:bg-slate-50 text-slate-700 text-xs sm:text-sm font-semibold inline-flex items-center gap-2 transition">
                                <i class="fa-solid fa-file-csv text-emerald-600"></i>
                                <span>Export CSV</span>
                            </button>
                        </div>
                    </div>

                    <!-- KPI Summary Cards -->
                    <div class="grid grid-cols-2 lg:grid-cols-4 gap-3.5">
                        <div class="card p-4 border-l-4 border-l-amber-400">
                            <div class="text-[11px] font-bold uppercase tracking-wider text-slate-400">Pending Review</div>
                            <div id="kpiPending" class="text-2xl font-extrabold text-amber-600 mono mt-1">0</div>
                            <div class="text-[11px] text-slate-400 font-medium mt-0.5">Awaiting manager action</div>
                        </div>
                        <div class="card p-4 border-l-4 border-l-emerald-500">
                            <div class="text-[11px] font-bold uppercase tracking-wider text-slate-400">Approved Requests</div>
                            <div id="kpiApproved" class="text-2xl font-extrabold text-emerald-600 mono mt-1">0</div>
                            <div class="text-[11px] text-slate-400 font-medium mt-0.5">Total approved filings</div>
                        </div>
                        <div class="card p-4 border-l-4 border-l-indigo-500">
                            <div class="text-[11px] font-bold uppercase tracking-wider text-slate-400">Approved OT Hours</div>
                            <div id="kpiApprovedHours" class="text-2xl font-extrabold text-indigo-600 mono mt-1">0.00</div>
                            <div class="text-[11px] text-slate-400 font-medium mt-0.5">Cumulative granted hours</div>
                        </div>
                        <div class="card p-4 border-l-4 border-l-rose-500">
                            <div class="text-[11px] font-bold uppercase tracking-wider text-slate-400">Rejected Requests</div>
                            <div id="kpiRejected" class="text-2xl font-extrabold text-rose-600 mono mt-1">0</div>
                            <div class="text-[11px] text-slate-400 font-medium mt-0.5">Declined filings</div>
                        </div>
                    </div>

                    <!-- Filters & Table Card -->
                    <div class="card overflow-hidden">
                        <div class="p-4 border-b border-slate-100 flex flex-col lg:flex-row lg:items-center justify-between gap-3">
                            <div class="relative flex-1 max-w-md">
                                <i class="fa-solid fa-magnifying-glass absolute left-3.5 top-1/2 -translate-y-1/2 text-slate-400 text-xs"></i>
                                <input type="text" id="searchInput" class="input pl-9 text-sm"
                                    placeholder="Search employee, department, or reason..." />
                            </div>

                            <div class="flex flex-wrap items-center gap-2">
                                <select id="statusFilter" class="input text-xs sm:text-sm !w-auto min-w-[130px]">
                                    <option value="pending" selected>Pending</option>
                                    <option value="all">All Statuses</option>
                                    <option value="approved">Approved</option>
                                    <option value="rejected">Rejected</option>
                                    <option value="cancelled">Cancelled</option>
                                </select>

                                <select id="deptFilter" class="input text-xs sm:text-sm !w-auto min-w-[155px]">
                                    <option value="all">All Departments</option>
                                </select>

                                <input type="date" id="dateFrom" class="input text-xs !w-auto mono" title="From date" />
                                <input type="date" id="dateTo" class="input text-xs !w-auto mono" title="To date" />

                                <button type="button" id="refreshBtn"
                                    class="px-3 py-2 rounded-xl border border-slate-200 text-slate-600 hover:bg-slate-50 text-xs sm:text-sm font-semibold inline-flex items-center gap-1.5 transition">
                                    <i class="fa-solid fa-rotate-right"></i>
                                </button>
                            </div>
                        </div>

                        <div class="overflow-x-auto">
                            <table class="w-full text-left ot-table">
                                <thead class="bg-slate-50/80 text-slate-500 border-b border-slate-100">
                                    <tr>
                                        <th>Employee</th>
                                        <th>Overtime Date</th>
                                        <th>Time Window &amp; Hours</th>
                                        <th>Reason</th>
                                        <th>Status</th>
                                        <th>Manager Remarks</th>
                                        <th class="text-right">Actions</th>
                                    </tr>
                                </thead>
                                <tbody id="approvalsBody" class="divide-y divide-slate-100">
                                    <tr>
                                        <td colspan="7" class="text-center py-10 text-slate-400">
                                            <i class="fa-solid fa-spinner fa-spin mr-2"></i> Loading overtime requests...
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

    <!-- Review Modal -->
    <div id="reviewModal" class="fixed inset-0 z-50 hidden items-center justify-center bg-slate-900/55 backdrop-blur-sm p-4">
        <div class="card w-full max-w-md overflow-hidden shadow-2xl">
            <div class="px-5 py-4 border-b border-slate-100 flex items-center justify-between">
                <div class="flex items-center gap-2.5">
                    <div id="reviewIconBox" class="w-9 h-9 rounded-xl bg-emerald-50 text-emerald-600 flex items-center justify-center">
                        <i id="reviewIcon" class="fa-solid fa-check"></i>
                    </div>
                    <div>
                        <h2 id="reviewModalTitle" class="text-base font-bold text-slate-800">Approve Overtime</h2>
                        <p id="reviewModalSub" class="text-xs text-slate-400"></p>
                    </div>
                </div>
                <button type="button" id="closeReviewBtn" class="w-8 h-8 rounded-lg hover:bg-slate-100 text-slate-400 hover:text-slate-600 flex items-center justify-center transition">
                    <i class="fa-solid fa-xmark"></i>
                </button>
            </div>

            <form id="reviewForm" class="p-5 space-y-4">
                <input type="hidden" id="reviewRequestId" value="0" />
                <input type="hidden" id="reviewActionStatus" value="approved" />

                <div id="reviewSummaryBox" class="p-3 rounded-xl bg-slate-50 border border-slate-200/70 text-xs text-slate-600 space-y-1"></div>

                <div>
                    <label for="reviewRemarks" class="block text-xs font-bold uppercase tracking-wider text-slate-500 mb-1.5">
                        Manager Remarks <span class="text-slate-400 font-normal normal-case">(optional)</span>
                    </label>
                    <textarea id="reviewRemarks" rows="3" maxlength="500" class="input text-sm"
                        placeholder="Add approval notes or reason for rejection..."></textarea>
                </div>

                <div class="pt-2 flex items-center justify-end gap-2.5 border-t border-slate-100">
                    <button type="button" id="cancelReviewBtn"
                        class="px-4 py-2 rounded-xl border border-slate-200 text-slate-600 hover:bg-slate-50 text-xs sm:text-sm font-semibold transition">
                        Cancel
                    </button>
                    <button type="submit" id="confirmReviewBtn"
                        class="px-5 py-2 rounded-xl text-white text-xs sm:text-sm font-bold inline-flex items-center gap-2 transition">
                        <i class="fa-solid fa-check"></i>
                        <span>Confirm</span>
                    </button>
                </div>
            </form>
        </div>
    </div>

    <div id="toastContainer" class="fixed bottom-5 right-5 z-[60] flex flex-col gap-2 pointer-events-none"></div>

    <script>
        (function () {
            const API_URL = '../api/overtime_requests.php';

            const approvalsBody    = document.getElementById('approvalsBody');
            const searchInput      = document.getElementById('searchInput');
            const statusFilter     = document.getElementById('statusFilter');
            const deptFilter       = document.getElementById('deptFilter');
            const dateFrom         = document.getElementById('dateFrom');
            const dateTo           = document.getElementById('dateTo');
            const refreshBtn       = document.getElementById('refreshBtn');
            const exportCsvBtn     = document.getElementById('exportCsvBtn');

            const kpiPending       = document.getElementById('kpiPending');
            const kpiApproved      = document.getElementById('kpiApproved');
            const kpiApprovedHours = document.getElementById('kpiApprovedHours');
            const kpiRejected      = document.getElementById('kpiRejected');

            const reviewModal        = document.getElementById('reviewModal');
            const reviewIconBox      = document.getElementById('reviewIconBox');
            const reviewIcon         = document.getElementById('reviewIcon');
            const reviewModalTitle   = document.getElementById('reviewModalTitle');
            const reviewModalSub     = document.getElementById('reviewModalSub');
            const reviewSummaryBox   = document.getElementById('reviewSummaryBox');
            const reviewForm         = document.getElementById('reviewForm');
            const reviewRequestId    = document.getElementById('reviewRequestId');
            const reviewActionStatus = document.getElementById('reviewActionStatus');
            const reviewRemarks      = document.getElementById('reviewRemarks');
            const confirmReviewBtn   = document.getElementById('confirmReviewBtn');
            const closeReviewBtn     = document.getElementById('closeReviewBtn');
            const cancelReviewBtn    = document.getElementById('cancelReviewBtn');

            let currentRows = [];
            let searchTimer = null;

            function esc(str) {
                return String(str ?? '')
                    .replace(/&/g, '&amp;')
                    .replace(/</g, '&lt;')
                    .replace(/>/g, '&gt;')
                    .replace(/"/g, '&quot;')
                    .replace(/'/g, '&#39;');
            }

            function fmtDate(ymd) {
                if (!ymd || !/^\d{4}-\d{2}-\d{2}$/.test(ymd)) return ymd || '—';
                const [y, m, d] = ymd.split('-').map(Number);
                return new Date(y, m - 1, d).toLocaleDateString('en-US', { weekday: 'short', month: 'short', day: 'numeric', year: 'numeric' });
            }

            function fmtTime12(hms) {
                if (!hms) return '—';
                const parts = String(hms).split(':');
                let h = Number(parts[0] || 0);
                const min = String(parts[1] || '00').padStart(2, '0');
                const ampm = h >= 12 ? 'PM' : 'AM';
                h = h % 12 || 12;
                return `${h}:${min} ${ampm}`;
            }

            function statusPill(st) {
                const s = String(st || '').toLowerCase();
                if (s === 'approved') {
                    return '<span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-emerald-50 text-emerald-700 border border-emerald-200"><i class="fa-solid fa-check text-[9px]"></i> Approved</span>';
                }
                if (s === 'rejected') {
                    return '<span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-rose-50 text-rose-700 border border-rose-200"><i class="fa-solid fa-xmark text-[9px]"></i> Rejected</span>';
                }
                if (s === 'cancelled') {
                    return '<span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-slate-100 text-slate-500 border border-slate-200"><i class="fa-solid fa-ban text-[9px]"></i> Cancelled</span>';
                }
                return '<span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-amber-50 text-amber-700 border border-amber-200"><i class="fa-solid fa-hourglass-half text-[9px]"></i> Pending</span>';
            }

            function showToast(msg, type = 'success') {
                const container = document.getElementById('toastContainer');
                const el = document.createElement('div');
                const cls = type === 'error' ? 'bg-rose-600 text-white' : 'bg-emerald-600 text-white';
                const ic = type === 'error' ? 'fa-circle-exclamation' : 'fa-circle-check';
                el.className = `pointer-events-auto ${cls} px-4 py-2.5 rounded-xl shadow-lg text-xs sm:text-sm font-semibold flex items-center gap-2 transition-all`;
                el.innerHTML = `<i class="fa-solid ${ic}"></i><span>${esc(msg)}</span>`;
                container.appendChild(el);
                setTimeout(() => {
                    el.style.opacity = '0';
                    setTimeout(() => el.remove(), 220);
                }, 3000);
            }

            function buildFilterParams(action) {
                return new URLSearchParams({
                    action,
                    view_all: '1',
                    status: statusFilter.value,
                    department_id: deptFilter.value,
                    date_from: dateFrom.value,
                    date_to: dateTo.value,
                    search: searchInput.value.trim()
                });
            }

            async function loadDepartments() {
                try {
                    const res = await fetch(`${API_URL}?action=departments`, { credentials: 'same-origin' });
                    const json = await res.json();
                    if (!json.success) return;
                    const list = json.data || [];
                    deptFilter.innerHTML = '<option value="all">All Departments</option>' + list.map(d =>
                        `<option value="${esc(d.id)}">${esc(d.dept_name)}</option>`
                    ).join('');
                } catch (_) {}
            }

            async function loadStats() {
                try {
                    const res = await fetch(`${API_URL}?action=stats&view_all=1`, { credentials: 'same-origin' });
                    const json = await res.json();
                    if (!json.success) return;
                    const d = json.data || {};
                    kpiPending.textContent       = String(d.pending ?? 0);
                    kpiApproved.textContent      = String(d.approved ?? 0);
                    kpiApprovedHours.textContent = Number(d.total_approved_hours ?? 0).toFixed(2);
                    kpiRejected.textContent      = String(d.rejected ?? 0);
                } catch (_) {}
            }

            async function loadApprovals() {
                try {
                    const res = await fetch(`${API_URL}?${buildFilterParams('list').toString()}`, { credentials: 'same-origin' });
                    const json = await res.json();
                    if (!json.success) throw new Error(json.error || 'Failed to load overtime requests.');

                    const rows = json.data || [];
                    currentRows = rows;

                    if (rows.length === 0) {
                        approvalsBody.innerHTML = `
                            <tr>
                                <td colspan="7" class="text-center py-12 text-slate-400">
                                    <i class="fa-solid fa-clipboard-check text-2xl opacity-40 block mb-2"></i>
                                    <span class="text-sm font-medium">No overtime requests match your filters.</span>
                                </td>
                            </tr>`;
                        return;
                    }

                    approvalsBody.innerHTML = rows.map(r => {
                        const empName = `${r.first_name || ''} ${r.last_name || ''}`.trim() || r.username || `User #${r.user_id}`;
                        const initials = empName.split(/\s+/).map(p => p[0] || '').join('').slice(0, 2).toUpperCase() || 'U';
                        const isPending = String(r.status).toLowerCase() === 'pending';
                        const reviewer = (r.manager_first_name || r.manager_last_name)
                            ? `${r.manager_first_name || ''} ${r.manager_last_name || ''}`.trim()
                            : '';

                        return `
                            <tr class="hover:bg-slate-50/70 transition-colors">
                                <td>
                                    <div class="flex items-center gap-2.5">
                                        <div class="w-8 h-8 rounded-full bg-indigo-100 text-indigo-700 font-bold text-xs flex items-center justify-center shrink-0">
                                            ${esc(initials)}
                                        </div>
                                        <div>
                                            <div class="font-bold text-slate-800">${esc(empName)}</div>
                                            <div class="text-[11px] text-slate-400">
                                                ${r.username ? '@' + esc(r.username) : ''} &middot; ${esc(r.dept_name || 'No Department')}
                                            </div>
                                        </div>
                                    </div>
                                </td>
                                <td class="font-bold text-slate-800 whitespace-nowrap">${esc(fmtDate(r.overtime_date))}</td>
                                <td class="whitespace-nowrap">
                                    <div class="font-semibold text-slate-700 mono text-xs">${esc(fmtTime12(r.start_time))} &ndash; ${esc(fmtTime12(r.end_time))}</div>
                                    <span class="inline-flex items-center mt-0.5 px-2 py-0.5 rounded-md text-[10px] font-bold bg-indigo-50 text-indigo-700 mono">
                                        ${Number(r.total_hours || 0).toFixed(2)} hrs
                                    </span>
                                </td>
                                <td class="text-xs text-slate-600 max-w-[240px]">
                                    <div class="line-clamp-2" title="${esc(r.reason)}">${esc(r.reason)}</div>
                                </td>
                                <td>${statusPill(r.status)}</td>
                                <td class="text-xs text-slate-500 max-w-[200px]">
                                    ${r.manager_remarks ? `<div class="line-clamp-2" title="${esc(r.manager_remarks)}">${esc(r.manager_remarks)}</div>` : '<span class="text-slate-300">&mdash;</span>'}
                                    ${reviewer ? `<div class="text-[10px] text-slate-400 mt-0.5">by ${esc(reviewer)}</div>` : ''}
                                </td>
                                <td class="text-right whitespace-nowrap">
                                    ${isPending
                                        ? `<div class="inline-flex items-center gap-1.5">
                                                <button type="button" data-review-action="approved" data-review-id="${r.id}"
                                                    class="px-2.5 py-1.5 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold inline-flex items-center gap-1 transition">
                                                    <i class="fa-solid fa-check text-[10px]"></i> Approve
                                                </button>
                                                <button type="button" data-review-action="rejected" data-review-id="${r.id}"
                                                    class="px-2.5 py-1.5 rounded-lg border border-rose-200 text-rose-600 hover:bg-rose-50 text-xs font-bold inline-flex items-center gap-1 transition">
                                                    <i class="fa-solid fa-xmark text-[10px]"></i> Reject
                                                </button>
                                           </div>`
                                        : '<span class="text-xs text-slate-400">Reviewed</span>'}
                                </td>
                            </tr>`;
                    }).join('');
                } catch (err) {
                    approvalsBody.innerHTML = `
                        <tr>
                            <td colspan="7" class="text-center py-10 text-rose-500 font-semibold text-sm">
                                <i class="fa-solid fa-triangle-exclamation mr-1.5"></i>${esc(err.message)}
                            </td>
                        </tr>`;
                }
            }

            function openReviewModal(row, decision) {
                const empName = `${row.first_name || ''} ${row.last_name || ''}`.trim() || row.username || `User #${row.user_id}`;
                const isApprove = decision === 'approved';

                reviewRequestId.value = String(row.id);
                reviewActionStatus.value = decision;
                reviewRemarks.value = '';

                reviewModalTitle.textContent = isApprove ? 'Approve Overtime Request' : 'Reject Overtime Request';
                reviewModalSub.textContent   = `${empName} · ${fmtDate(row.overtime_date)}`;

                reviewIconBox.className = isApprove
                    ? 'w-9 h-9 rounded-xl bg-emerald-50 text-emerald-600 flex items-center justify-center'
                    : 'w-9 h-9 rounded-xl bg-rose-50 text-rose-600 flex items-center justify-center';
                reviewIcon.className = isApprove ? 'fa-solid fa-check' : 'fa-solid fa-xmark';

                confirmReviewBtn.className = isApprove
                    ? 'px-5 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs sm:text-sm font-bold inline-flex items-center gap-2 transition'
                    : 'px-5 py-2 rounded-xl bg-rose-600 hover:bg-rose-700 text-white text-xs sm:text-sm font-bold inline-flex items-center gap-2 transition';
                confirmReviewBtn.innerHTML = isApprove
                    ? '<i class="fa-solid fa-check"></i><span>Approve Overtime</span>'
                    : '<i class="fa-solid fa-xmark"></i><span>Reject Overtime</span>';

                reviewSummaryBox.innerHTML = `
                    <div><strong>Time Window:</strong> ${esc(fmtTime12(row.start_time))} &ndash; ${esc(fmtTime12(row.end_time))} (${Number(row.total_hours || 0).toFixed(2)} hrs)</div>
                    <div><strong>Reason:</strong> ${esc(row.reason)}</div>
                `;

                reviewModal.classList.remove('hidden');
                reviewModal.classList.add('flex');
            }

            function closeReviewModal() {
                reviewModal.classList.add('hidden');
                reviewModal.classList.remove('flex');
            }

            approvalsBody.addEventListener('click', (e) => {
                const btn = e.target.closest('button[data-review-id]');
                if (!btn) return;
                const id = Number(btn.getAttribute('data-review-id') || 0);
                const decision = btn.getAttribute('data-review-action') || 'approved';
                const row = currentRows.find(r => Number(r.id) === id);
                if (row) openReviewModal(row, decision);
            });

            reviewForm.addEventListener('submit', async (e) => {
                e.preventDefault();
                confirmReviewBtn.disabled = true;
                try {
                    const fd = new FormData();
                    fd.append('action', 'update_status');
                    fd.append('request_id', reviewRequestId.value);
                    fd.append('new_status', reviewActionStatus.value);
                    fd.append('manager_remarks', reviewRemarks.value.trim());

                    const res = await fetch(API_URL, { method: 'POST', credentials: 'same-origin', body: fd });
                    const json = await res.json();
                    if (!json.success) throw new Error(json.error || 'Failed to update overtime request.');

                    closeReviewModal();
                    showToast(json.data || 'Overtime request updated.');
                    await Promise.all([loadStats(), loadApprovals()]);
                } catch (err) {
                    showToast(err.message, 'error');
                } finally {
                    confirmReviewBtn.disabled = false;
                }
            });

            closeReviewBtn.addEventListener('click', closeReviewModal);
            cancelReviewBtn.addEventListener('click', closeReviewModal);
            reviewModal.addEventListener('click', (e) => { if (e.target === reviewModal) closeReviewModal(); });
            document.addEventListener('keydown', (e) => { if (!reviewModal.classList.contains('hidden') && e.key === 'Escape') closeReviewModal(); });

            [statusFilter, deptFilter, dateFrom, dateTo].forEach(el => el.addEventListener('change', loadApprovals));
            searchInput.addEventListener('input', () => {
                clearTimeout(searchTimer);
                searchTimer = setTimeout(loadApprovals, 220);
            });
            refreshBtn.addEventListener('click', () => Promise.all([loadStats(), loadApprovals()]));
            exportCsvBtn.addEventListener('click', () => {
                window.location.href = `${API_URL}?${buildFilterParams('export_csv').toString()}`;
            });

            (async function init() {
                await loadDepartments();
                await Promise.all([loadStats(), loadApprovals()]);
            })();
        })();
    </script>
</body>

</html>
