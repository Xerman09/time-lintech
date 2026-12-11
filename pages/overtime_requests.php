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
$isAdmin = in_array($role, ['admin', 'superadmin'], true);
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <title>Overtime Requests · WorkSync</title>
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
        <?php sidebar('overtime_requests'); ?>
        <div class="flex-1 flex flex-col min-w-0">
            <?php navbar(); ?>

            <main class="flex-1 main-body">
                <div class="mx-auto max-w-[1400px] px-4 sm:px-6 py-6 space-y-5">

                    <!-- Page Header -->
                    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                        <div class="flex items-center gap-3.5">
                            <div class="w-11 h-11 rounded-2xl bg-indigo-50 border border-indigo-200/70 text-indigo-600 flex items-center justify-center text-lg shadow-sm shrink-0">
                                <i class="fa-solid fa-business-time"></i>
                            </div>
                            <div>
                                <h1 class="text-2xl font-bold text-slate-800 tracking-tight">Overtime Requests</h1>
                                <p class="text-xs sm:text-sm text-slate-500 mt-0.5">
                                    Submit overtime applications and monitor approval statuses.
                                </p>
                            </div>
                        </div>

                        <div class="flex items-center gap-2 shrink-0">
                            <?php if ($isAdmin): ?>
                                <a href="overtime_approvals.php"
                                    class="px-3.5 py-2.5 rounded-xl border border-slate-200 bg-white hover:bg-slate-50 text-slate-700 text-xs sm:text-sm font-semibold inline-flex items-center gap-2 transition">
                                    <i class="fa-solid fa-clipboard-check text-indigo-600"></i>
                                    <span>Go to Approvals</span>
                                </a>
                            <?php endif; ?>
                            <button type="button" id="openModalBtn"
                                class="btn-primary px-4 py-2.5 rounded-xl text-xs sm:text-sm font-bold inline-flex items-center gap-2 transition-all">
                                <i class="fa-solid fa-plus"></i>
                                <span>Request Overtime</span>
                            </button>
                        </div>
                    </div>

                    <!-- KPI Summary Cards -->
                    <div class="grid grid-cols-2 lg:grid-cols-4 gap-3.5">
                        <div class="card p-4 border-l-4 border-l-amber-400">
                            <div class="text-[11px] font-bold uppercase tracking-wider text-slate-400">Pending Requests</div>
                            <div id="kpiPending" class="text-2xl font-extrabold text-slate-800 mono mt-1">0</div>
                            <div class="text-[11px] text-amber-600 font-medium mt-0.5">Under review</div>
                        </div>
                        <div class="card p-4 border-l-4 border-l-emerald-500">
                            <div class="text-[11px] font-bold uppercase tracking-wider text-slate-400">Approved Overtime</div>
                            <div id="kpiApproved" class="text-2xl font-extrabold text-slate-800 mono mt-1">0</div>
                            <div id="kpiApprovedHours" class="text-[11px] text-emerald-600 font-medium mt-0.5">0.00 hrs granted</div>
                        </div>
                        <div class="card p-4 border-l-4 border-l-rose-500">
                            <div class="text-[11px] font-bold uppercase tracking-wider text-slate-400">Rejected Requests</div>
                            <div id="kpiRejected" class="text-2xl font-extrabold text-slate-800 mono mt-1">0</div>
                            <div class="text-[11px] text-rose-500 font-medium mt-0.5">Declined applications</div>
                        </div>
                        <div class="card p-4 border-l-4 border-l-indigo-500">
                            <div class="text-[11px] font-bold uppercase tracking-wider text-slate-400">Total Submissions</div>
                            <div id="kpiTotal" class="text-2xl font-extrabold text-slate-800 mono mt-1">0</div>
                            <div class="text-[11px] text-slate-400 font-medium mt-0.5">All time records</div>
                        </div>
                    </div>

                    <!-- Applications Table Card -->
                    <div class="card overflow-hidden">
                        <div class="p-4 border-b border-slate-100 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                            <div class="flex items-center gap-2.5">
                                <h2 class="text-sm font-bold text-slate-800">Your Overtime Applications</h2>
                                <span id="recordCountBadge" class="px-2 py-0.5 rounded-full text-[11px] font-semibold bg-slate-100 text-slate-500">0 records</span>
                            </div>

                            <div class="flex flex-wrap items-center gap-2">
                                <select id="statusFilter" class="input text-xs sm:text-sm !w-auto min-w-[140px]">
                                    <option value="all">All Statuses</option>
                                    <option value="pending">Pending</option>
                                    <option value="approved">Approved</option>
                                    <option value="rejected">Rejected</option>
                                    <option value="cancelled">Cancelled</option>
                                </select>
                                <button type="button" id="refreshBtn"
                                    class="px-3 py-2 rounded-xl border border-slate-200 text-slate-600 hover:bg-slate-50 text-xs sm:text-sm font-semibold inline-flex items-center gap-1.5 transition">
                                    <i class="fa-solid fa-rotate-right"></i>
                                    <span>Refresh</span>
                                </button>
                            </div>
                        </div>

                        <div class="overflow-x-auto">
                            <table class="w-full text-left ot-table">
                                <thead class="bg-slate-50/80 text-slate-500 border-b border-slate-100">
                                    <tr>
                                        <th>Overtime Date</th>
                                        <th>Time Window &amp; Hours</th>
                                        <th>Reason</th>
                                        <th>Status</th>
                                        <th>Manager Remarks</th>
                                        <th>Requested On</th>
                                        <th class="text-right">Action</th>
                                    </tr>
                                </thead>
                                <tbody id="otTableBody" class="divide-y divide-slate-100">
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

    <!-- Request Overtime Modal -->
    <div id="otModal" class="fixed inset-0 z-50 hidden items-center justify-center bg-slate-900/55 backdrop-blur-sm p-4">
        <div class="card w-full max-w-lg overflow-hidden shadow-2xl">
            <div class="px-5 py-4 border-b border-slate-100 flex items-center justify-between">
                <div class="flex items-center gap-2.5">
                    <div class="w-9 h-9 rounded-xl bg-indigo-50 text-indigo-600 flex items-center justify-center">
                        <i class="fa-solid fa-business-time"></i>
                    </div>
                    <div>
                        <h2 class="text-base font-bold text-slate-800">Request Overtime</h2>
                        <p class="text-xs text-slate-400">Specify the date, time window, and reason for overtime work.</p>
                    </div>
                </div>
                <button type="button" id="closeModalBtn" class="w-8 h-8 rounded-lg hover:bg-slate-100 text-slate-400 hover:text-slate-600 flex items-center justify-center transition">
                    <i class="fa-solid fa-xmark"></i>
                </button>
            </div>

            <form id="otForm" class="p-5 space-y-4">
                <div>
                    <label for="otDate" class="block text-xs font-bold uppercase tracking-wider text-slate-500 mb-1.5">
                        Overtime Date <span class="text-rose-500">*</span>
                    </label>
                    <input type="date" id="otDate" class="input text-sm mono" required />
                </div>

                <div class="grid grid-cols-2 gap-3.5">
                    <div>
                        <label for="otStartTime" class="block text-xs font-bold uppercase tracking-wider text-slate-500 mb-1.5">
                            Start Time <span class="text-rose-500">*</span>
                        </label>
                        <input type="time" id="otStartTime" class="input text-sm mono" required />
                    </div>
                    <div>
                        <label for="otEndTime" class="block text-xs font-bold uppercase tracking-wider text-slate-500 mb-1.5">
                            End Time <span class="text-rose-500">*</span>
                        </label>
                        <input type="time" id="otEndTime" class="input text-sm mono" required />
                    </div>
                </div>

                <div class="p-3 rounded-xl bg-indigo-50/70 border border-indigo-100 flex items-center justify-between">
                    <span class="text-xs font-semibold text-indigo-700">
                        <i class="fa-solid fa-clock mr-1.5"></i>Calculated Overtime Duration
                    </span>
                    <span id="computedHoursBadge" class="text-sm font-extrabold text-indigo-700 mono">0.00 hrs</span>
                </div>

                <div>
                    <label for="otReason" class="block text-xs font-bold uppercase tracking-wider text-slate-500 mb-1.5">
                        Reason / Tasks Covered <span class="text-rose-500">*</span>
                    </label>
                    <textarea id="otReason" rows="3" maxlength="1000" class="input text-sm" required
                        placeholder="Describe the project, deliverable, or reason requiring overtime..."></textarea>
                </div>

                <div class="pt-2 flex items-center justify-end gap-2.5 border-t border-slate-100">
                    <button type="button" id="cancelModalBtn"
                        class="px-4 py-2 rounded-xl border border-slate-200 text-slate-600 hover:bg-slate-50 text-xs sm:text-sm font-semibold transition">
                        Cancel
                    </button>
                    <button type="submit" id="submitOtBtn"
                        class="btn-primary px-5 py-2 rounded-xl text-xs sm:text-sm font-bold inline-flex items-center gap-2 transition">
                        <i class="fa-solid fa-paper-plane"></i>
                        <span>Submit Request</span>
                    </button>
                </div>
            </form>
        </div>
    </div>

    <div id="toastContainer" class="fixed bottom-5 right-5 z-[60] flex flex-col gap-2 pointer-events-none"></div>

    <script>
        (function () {
            const API_URL = '../api/overtime_requests.php';

            const otTableBody       = document.getElementById('otTableBody');
            const recordCountBadge  = document.getElementById('recordCountBadge');
            const statusFilter      = document.getElementById('statusFilter');
            const refreshBtn        = document.getElementById('refreshBtn');

            const kpiPending        = document.getElementById('kpiPending');
            const kpiApproved       = document.getElementById('kpiApproved');
            const kpiApprovedHours  = document.getElementById('kpiApprovedHours');
            const kpiRejected       = document.getElementById('kpiRejected');
            const kpiTotal          = document.getElementById('kpiTotal');

            const otModal           = document.getElementById('otModal');
            const openModalBtn      = document.getElementById('openModalBtn');
            const closeModalBtn     = document.getElementById('closeModalBtn');
            const cancelModalBtn    = document.getElementById('cancelModalBtn');
            const otForm            = document.getElementById('otForm');
            const otDate            = document.getElementById('otDate');
            const otStartTime       = document.getElementById('otStartTime');
            const otEndTime         = document.getElementById('otEndTime');
            const otReason          = document.getElementById('otReason');
            const computedHoursBadge = document.getElementById('computedHoursBadge');
            const submitOtBtn       = document.getElementById('submitOtBtn');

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

            function fmtDateTime(dt) {
                if (!dt) return '—';
                const d = new Date(String(dt).replace(' ', 'T'));
                if (isNaN(d.getTime())) return dt;
                return d.toLocaleString('en-US', { month: 'short', day: 'numeric', year: 'numeric', hour: 'numeric', minute: '2-digit' });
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

            function updateComputedHours() {
                const s = otStartTime.value;
                const e = otEndTime.value;
                if (!s || !e) {
                    computedHoursBadge.textContent = '0.00 hrs';
                    return;
                }
                const [sh, sm] = s.split(':').map(Number);
                const [eh, em] = e.split(':').map(Number);
                let sMin = sh * 60 + sm;
                let eMin = eh * 60 + em;
                if (eMin <= sMin) eMin += 24 * 60;
                const hrs = ((eMin - sMin) / 60).toFixed(2);
                computedHoursBadge.textContent = `${hrs} hrs`;
            }

            function openModal() {
                otDate.value = new Date().toISOString().slice(0, 10);
                otStartTime.value = '17:00';
                otEndTime.value = '19:00';
                otReason.value = '';
                updateComputedHours();
                otModal.classList.remove('hidden');
                otModal.classList.add('flex');
            }

            function closeModal() {
                otModal.classList.add('hidden');
                otModal.classList.remove('flex');
            }

            async function loadStats() {
                try {
                    const res = await fetch(`${API_URL}?action=stats`, { credentials: 'same-origin' });
                    const json = await res.json();
                    if (!json.success) return;
                    const d = json.data || {};
                    kpiPending.textContent       = String(d.pending ?? 0);
                    kpiApproved.textContent      = String(d.approved ?? 0);
                    kpiApprovedHours.textContent = `${Number(d.total_approved_hours ?? 0).toFixed(2)} hrs granted`;
                    kpiRejected.textContent      = String(d.rejected ?? 0);
                    kpiTotal.textContent         = String(d.total ?? 0);
                } catch (_) {}
            }

            async function loadList() {
                const params = new URLSearchParams({ action: 'list', status: statusFilter.value });
                try {
                    const res = await fetch(`${API_URL}?${params.toString()}`, { credentials: 'same-origin' });
                    const json = await res.json();
                    if (!json.success) throw new Error(json.error || 'Failed to load overtime requests.');

                    const rows = json.data || [];
                    recordCountBadge.textContent = `${rows.length} ${rows.length === 1 ? 'record' : 'records'}`;

                    if (rows.length === 0) {
                        otTableBody.innerHTML = `
                            <tr>
                                <td colspan="7" class="text-center py-12 text-slate-400">
                                    <i class="fa-solid fa-business-time text-2xl opacity-40 block mb-2"></i>
                                    <span class="text-sm font-medium">No overtime requests found.</span>
                                </td>
                            </tr>`;
                        return;
                    }

                    otTableBody.innerHTML = rows.map(r => {
                        const isPending = String(r.status).toLowerCase() === 'pending';
                        const reviewer = (r.manager_first_name || r.manager_last_name)
                            ? `${r.manager_first_name || ''} ${r.manager_last_name || ''}`.trim()
                            : '';
                        return `
                            <tr class="hover:bg-slate-50/70 transition-colors">
                                <td class="font-bold text-slate-800 whitespace-nowrap">${esc(fmtDate(r.overtime_date))}</td>
                                <td class="whitespace-nowrap">
                                    <div class="font-semibold text-slate-700 mono text-xs">${esc(fmtTime12(r.start_time))} &ndash; ${esc(fmtTime12(r.end_time))}</div>
                                    <span class="inline-flex items-center mt-0.5 px-2 py-0.5 rounded-md text-[10px] font-bold bg-indigo-50 text-indigo-700 mono">
                                        ${Number(r.total_hours || 0).toFixed(2)} hrs
                                    </span>
                                </td>
                                <td class="text-xs text-slate-600 max-w-[260px]">
                                    <div class="line-clamp-2" title="${esc(r.reason)}">${esc(r.reason)}</div>
                                </td>
                                <td>${statusPill(r.status)}</td>
                                <td class="text-xs text-slate-500 max-w-[220px]">
                                    ${r.manager_remarks ? `<div class="line-clamp-2" title="${esc(r.manager_remarks)}">${esc(r.manager_remarks)}</div>` : '<span class="text-slate-300">&mdash;</span>'}
                                    ${reviewer ? `<div class="text-[10px] text-slate-400 mt-0.5">by ${esc(reviewer)}</div>` : ''}
                                </td>
                                <td class="text-xs text-slate-400 whitespace-nowrap">${esc(fmtDateTime(r.created_at))}</td>
                                <td class="text-right whitespace-nowrap">
                                    ${isPending
                                        ? `<button type="button" data-cancel-id="${r.id}"
                                                class="px-2.5 py-1 rounded-lg border border-rose-200 text-rose-600 hover:bg-rose-50 text-xs font-semibold transition">
                                                Cancel
                                           </button>`
                                        : '<span class="text-slate-300 text-xs">&mdash;</span>'}
                                </td>
                            </tr>`;
                    }).join('');
                } catch (err) {
                    otTableBody.innerHTML = `
                        <tr>
                            <td colspan="7" class="text-center py-10 text-rose-500 font-semibold text-sm">
                                <i class="fa-solid fa-triangle-exclamation mr-1.5"></i>${esc(err.message)}
                            </td>
                        </tr>`;
                }
            }

            otForm.addEventListener('submit', async (e) => {
                e.preventDefault();
                submitOtBtn.disabled = true;
                const orig = submitOtBtn.innerHTML;
                submitOtBtn.innerHTML = '<i class="fa-solid fa-spinner fa-spin"></i><span>Submitting...</span>';

                try {
                    const fd = new FormData();
                    fd.append('action', 'create');
                    fd.append('overtime_date', otDate.value);
                    fd.append('start_time', otStartTime.value);
                    fd.append('end_time', otEndTime.value);
                    fd.append('reason', otReason.value.trim());

                    const res = await fetch(API_URL, { method: 'POST', credentials: 'same-origin', body: fd });
                    const json = await res.json();
                    if (!json.success) throw new Error(json.error || 'Failed to submit overtime request.');

                    closeModal();
                    showToast('Overtime request submitted.');
                    await Promise.all([loadStats(), loadList()]);
                } catch (err) {
                    showToast(err.message, 'error');
                } finally {
                    submitOtBtn.disabled = false;
                    submitOtBtn.innerHTML = orig;
                }
            });

            otTableBody.addEventListener('click', async (e) => {
                const btn = e.target.closest('button[data-cancel-id]');
                if (!btn) return;
                const id = btn.getAttribute('data-cancel-id');
                if (!confirm('Cancel this pending overtime request?')) return;

                try {
                    const fd = new FormData();
                    fd.append('action', 'cancel');
                    fd.append('request_id', id);
                    const res = await fetch(API_URL, { method: 'POST', credentials: 'same-origin', body: fd });
                    const json = await res.json();
                    if (!json.success) throw new Error(json.error || 'Failed to cancel request.');
                    showToast('Overtime request cancelled.');
                    await Promise.all([loadStats(), loadList()]);
                } catch (err) {
                    showToast(err.message, 'error');
                }
            });

            openModalBtn.addEventListener('click', openModal);
            closeModalBtn.addEventListener('click', closeModal);
            cancelModalBtn.addEventListener('click', closeModal);
            otModal.addEventListener('click', (e) => { if (e.target === otModal) closeModal(); });
            document.addEventListener('keydown', (e) => { if (!otModal.classList.contains('hidden') && e.key === 'Escape') closeModal(); });
            otStartTime.addEventListener('change', updateComputedHours);
            otEndTime.addEventListener('change', updateComputedHours);
            statusFilter.addEventListener('change', loadList);
            refreshBtn.addEventListener('click', () => Promise.all([loadStats(), loadList()]));

            Promise.all([loadStats(), loadList()]);
        })();
    </script>
</body>

</html>
