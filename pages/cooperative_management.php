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
    <title>Cooperative Management · WorkSync</title>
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
        .coop-table th {
            font-size: 11px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.03em;
            white-space: nowrap;
            padding: 0.7rem 0.85rem;
        }
        .coop-table td {
            padding: 0.75rem 0.85rem;
            font-size: 13px;
        }
    </style>
</head>

<body class="bg-slate-50 text-slate-800 antialiased">
    <div class="min-h-screen w-full flex">
        <?php sidebar('cooperative'); ?>
        <div class="flex-1 flex flex-col min-w-0">
            <?php navbar(); ?>

            <main class="flex-1 main-body">
                <div class="mx-auto max-w-[1400px] px-4 sm:px-6 py-6 space-y-5">

                    <!-- Page Header -->
                    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                        <div class="flex items-center gap-3.5">
                            <div class="w-11 h-11 rounded-2xl bg-emerald-50 border border-emerald-200/70 text-emerald-600 flex items-center justify-center text-lg shadow-sm shrink-0">
                                <i class="fa-solid fa-hand-holding-dollar"></i>
                            </div>
                            <div>
                                <h1 class="text-2xl font-bold text-slate-800 tracking-tight">Cooperative Management</h1>
                                <p class="text-xs sm:text-sm text-slate-500 mt-0.5">
                                    Configure and manage employee cooperative deductions such as share capital, savings, and cooperative loans.
                                </p>
                            </div>
                        </div>

                        <div class="flex items-center gap-2 shrink-0">
                            <button type="button" id="addDeductionBtn"
                                class="btn-primary px-4 py-2.5 rounded-xl text-xs sm:text-sm font-bold inline-flex items-center gap-2 transition-all">
                                <i class="fa-solid fa-plus"></i>
                                <span>Add Deduction</span>
                            </button>
                        </div>
                    </div>

                    <!-- KPI Summary Cards -->
                    <div class="grid grid-cols-2 lg:grid-cols-4 gap-3.5">
                        <div class="card p-4 flex items-center justify-between">
                            <div>
                                <div class="text-[11px] font-bold uppercase tracking-wider text-slate-400">Active Deductions</div>
                                <div id="kpiActive" class="text-2xl font-extrabold text-slate-800 mono mt-1">0</div>
                            </div>
                            <div class="w-10 h-10 rounded-xl bg-indigo-50 text-indigo-600 flex items-center justify-center">
                                <i class="fa-solid fa-file-invoice-dollar"></i>
                            </div>
                        </div>
                        <div class="card p-4 flex items-center justify-between">
                            <div>
                                <div class="text-[11px] font-bold uppercase tracking-wider text-emerald-600">Enrolled Members</div>
                                <div id="kpiMembers" class="text-2xl font-extrabold text-emerald-600 mono mt-1">0</div>
                            </div>
                            <div class="w-10 h-10 rounded-xl bg-emerald-50 text-emerald-600 flex items-center justify-center">
                                <i class="fa-solid fa-users"></i>
                            </div>
                        </div>
                        <div class="card p-4 flex items-center justify-between">
                            <div>
                                <div class="text-[11px] font-bold uppercase tracking-wider text-amber-600">Per-Cutoff Total</div>
                                <div id="kpiPerCutoff" class="text-2xl font-extrabold text-amber-600 mono mt-1">&#8369;0.00</div>
                            </div>
                            <div class="w-10 h-10 rounded-xl bg-amber-50 text-amber-600 flex items-center justify-center">
                                <i class="fa-solid fa-coins"></i>
                            </div>
                        </div>
                        <div class="card p-4 flex items-center justify-between">
                            <div>
                                <div class="text-[11px] font-bold uppercase tracking-wider text-violet-600">Monthly Equivalent</div>
                                <div id="kpiMonthly" class="text-2xl font-extrabold text-violet-600 mono mt-1">&#8369;0.00</div>
                            </div>
                            <div class="w-10 h-10 rounded-xl bg-violet-50 text-violet-600 flex items-center justify-center">
                                <i class="fa-solid fa-piggy-bank"></i>
                            </div>
                        </div>
                    </div>

                    <!-- Filters & Table Card -->
                    <div class="card overflow-hidden">
                        <div class="p-4 border-b border-slate-100 flex flex-col lg:flex-row lg:items-center justify-between gap-3">
                            <div class="relative flex-1 max-w-md">
                                <i class="fa-solid fa-magnifying-glass absolute left-3.5 top-1/2 -translate-y-1/2 text-slate-400 text-xs"></i>
                                <input type="text" id="searchInput" class="input pl-9 text-sm"
                                    placeholder="Search employee, department, deduction type, or remarks..." />
                            </div>

                            <div class="flex flex-wrap items-center gap-2">
                                <select id="typeFilter" class="input text-xs sm:text-sm !w-auto min-w-[160px]">
                                    <option value="all">All Deduction Types</option>
                                    <option value="Share Capital">Share Capital</option>
                                    <option value="Savings">Savings</option>
                                    <option value="Cooperative Loan">Cooperative Loan</option>
                                    <option value="Emergency Loan">Emergency Loan</option>
                                    <option value="Membership Fee">Membership Fee</option>
                                    <option value="Other">Other</option>
                                </select>

                                <select id="frequencyFilter" class="input text-xs sm:text-sm !w-auto min-w-[140px]">
                                    <option value="all">All Frequencies</option>
                                    <option value="per_cutoff">Per Cutoff</option>
                                    <option value="monthly">Monthly</option>
                                    <option value="first_cutoff">1st Cutoff</option>
                                    <option value="second_cutoff">2nd Cutoff</option>
                                    <option value="one_time">One-Time</option>
                                </select>

                                <select id="statusFilter" class="input text-xs sm:text-sm !w-auto min-w-[130px]">
                                    <option value="all">All Statuses</option>
                                    <option value="active">Active</option>
                                    <option value="paused">Paused</option>
                                    <option value="completed">Completed</option>
                                </select>

                                <button type="button" id="refreshBtn"
                                    class="px-3 py-2 rounded-xl border border-slate-200 text-slate-600 hover:bg-slate-50 text-xs sm:text-sm font-semibold inline-flex items-center gap-1.5 transition"
                                    title="Refresh list">
                                    <i class="fa-solid fa-rotate-right"></i>
                                    <span class="hidden sm:inline">Refresh</span>
                                </button>
                            </div>
                        </div>

                        <div class="overflow-x-auto">
                            <table class="w-full text-left coop-table">
                                <thead class="bg-slate-50/80 text-slate-500 border-b border-slate-100">
                                    <tr>
                                        <th>Employee</th>
                                        <th>Deduction Type</th>
                                        <th class="text-right">Amount</th>
                                        <th>Frequency</th>
                                        <th>Effective Period</th>
                                        <th>Status</th>
                                        <th>Remarks</th>
                                        <th class="text-right">Actions</th>
                                    </tr>
                                </thead>
                                <tbody id="deductionsBody" class="divide-y divide-slate-100">
                                    <tr>
                                        <td colspan="8" class="text-center py-10 text-slate-400">
                                            <i class="fa-solid fa-spinner fa-spin mr-2"></i> Loading cooperative deductions...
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

    <!-- Add / Edit Deduction Modal -->
    <div id="deductionModal" class="fixed inset-0 z-50 hidden items-center justify-center bg-slate-900/55 backdrop-blur-sm p-4">
        <div class="card w-full max-w-xl overflow-hidden shadow-2xl">
            <div class="px-5 py-4 border-b border-slate-100 flex items-center justify-between">
                <div class="flex items-center gap-2.5">
                    <div class="w-9 h-9 rounded-xl bg-indigo-50 text-indigo-600 flex items-center justify-center">
                        <i class="fa-solid fa-hand-holding-dollar"></i>
                    </div>
                    <div>
                        <h2 id="modalTitle" class="text-base font-bold text-slate-800">Add Cooperative Deduction</h2>
                        <p class="text-xs text-slate-400">Set recurring or one-time cooperative deduction for an employee.</p>
                    </div>
                </div>
                <button type="button" id="closeModalBtn" class="w-8 h-8 rounded-lg hover:bg-slate-100 text-slate-400 hover:text-slate-600 flex items-center justify-center transition">
                    <i class="fa-solid fa-xmark"></i>
                </button>
            </div>

            <form id="deductionForm" class="p-5 space-y-4">
                <input type="hidden" id="deductionId" value="0" />

                <div>
                    <label for="employeeSelect" class="block text-xs font-bold uppercase tracking-wider text-slate-500 mb-1.5">
                        Employee <span class="text-rose-500">*</span>
                    </label>
                    <select id="employeeSelect" class="input text-sm" required>
                        <option value="">Select an employee...</option>
                    </select>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5">
                    <div>
                        <label for="deductionTypeSelect" class="block text-xs font-bold uppercase tracking-wider text-slate-500 mb-1.5">
                            Deduction Type <span class="text-rose-500">*</span>
                        </label>
                        <select id="deductionTypeSelect" class="input text-sm" required>
                            <option value="Share Capital">Share Capital</option>
                            <option value="Savings">Savings</option>
                            <option value="Cooperative Loan">Cooperative Loan</option>
                            <option value="Emergency Loan">Emergency Loan</option>
                            <option value="Membership Fee">Membership Fee</option>
                            <option value="Other">Other (Custom)</option>
                        </select>
                    </div>

                    <div>
                        <label for="amountInput" class="block text-xs font-bold uppercase tracking-wider text-slate-500 mb-1.5">
                            Amount (&#8369;) <span class="text-rose-500">*</span>
                        </label>
                        <input type="number" id="amountInput" class="input text-sm mono" step="0.01" min="0.01" placeholder="e.g. 500.00" required />
                    </div>
                </div>

                <div id="customTypeWrap" class="hidden">
                    <label for="customTypeInput" class="block text-xs font-bold uppercase tracking-wider text-slate-500 mb-1.5">
                        Custom Deduction Type <span class="text-rose-500">*</span>
                    </label>
                    <input type="text" id="customTypeInput" class="input text-sm" maxlength="80" placeholder="Enter custom deduction label" />
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5">
                    <div>
                        <label for="frequencySelect" class="block text-xs font-bold uppercase tracking-wider text-slate-500 mb-1.5">
                            Deduction Frequency <span class="text-rose-500">*</span>
                        </label>
                        <select id="frequencySelect" class="input text-sm" required>
                            <option value="per_cutoff">Per Cutoff (Twice a Month)</option>
                            <option value="monthly">Monthly</option>
                            <option value="first_cutoff">1st Cutoff Only</option>
                            <option value="second_cutoff">2nd Cutoff Only</option>
                            <option value="one_time">One-Time</option>
                        </select>
                    </div>

                    <div>
                        <label for="statusSelect" class="block text-xs font-bold uppercase tracking-wider text-slate-500 mb-1.5">
                            Status <span class="text-rose-500">*</span>
                        </label>
                        <select id="statusSelect" class="input text-sm" required>
                            <option value="active">Active</option>
                            <option value="paused">Paused</option>
                            <option value="completed">Completed</option>
                        </select>
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5">
                    <div>
                        <label for="effectiveFromInput" class="block text-xs font-bold uppercase tracking-wider text-slate-500 mb-1.5">
                            Effective From
                        </label>
                        <input type="date" id="effectiveFromInput" class="input text-sm mono" />
                    </div>

                    <div>
                        <label for="effectiveToInput" class="block text-xs font-bold uppercase tracking-wider text-slate-500 mb-1.5">
                            Effective To <span class="text-slate-400 font-normal normal-case">(optional)</span>
                        </label>
                        <input type="date" id="effectiveToInput" class="input text-sm mono" />
                    </div>
                </div>

                <div>
                    <label for="remarksInput" class="block text-xs font-bold uppercase tracking-wider text-slate-500 mb-1.5">
                        Remarks / Reference
                    </label>
                    <textarea id="remarksInput" rows="2" maxlength="500" class="input text-sm"
                        placeholder="Optional loan reference number, terms, or notes..."></textarea>
                </div>

                <div class="pt-2 flex items-center justify-end gap-2.5 border-t border-slate-100">
                    <button type="button" id="cancelModalBtn"
                        class="px-4 py-2 rounded-xl border border-slate-200 text-slate-600 hover:bg-slate-50 text-xs sm:text-sm font-semibold transition">
                        Cancel
                    </button>
                    <button type="submit" id="saveBtn"
                        class="btn-primary px-5 py-2 rounded-xl text-xs sm:text-sm font-bold inline-flex items-center gap-2 transition">
                        <i class="fa-solid fa-check"></i>
                        <span>Save Deduction</span>
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- Toast Container -->
    <div id="toastContainer" class="fixed bottom-5 right-5 z-[60] flex flex-col gap-2 pointer-events-none"></div>

    <script src="../assets/js/searchable_select.js"></script>
    <script>
        (function () {
            const API_URL = '../api/cooperative_management.php';

            const STANDARD_TYPES = [
                'Share Capital',
                'Savings',
                'Cooperative Loan',
                'Emergency Loan',
                'Membership Fee'
            ];

            const FREQ_LABELS = {
                per_cutoff:    'Per Cutoff',
                monthly:       'Monthly',
                first_cutoff:  '1st Cutoff',
                second_cutoff: '2nd Cutoff',
                one_time:      'One-Time'
            };

            const deductionsBody      = document.getElementById('deductionsBody');
            const searchInput         = document.getElementById('searchInput');
            const typeFilter          = document.getElementById('typeFilter');
            const frequencyFilter     = document.getElementById('frequencyFilter');
            const statusFilter        = document.getElementById('statusFilter');
            const refreshBtn          = document.getElementById('refreshBtn');
            const addDeductionBtn     = document.getElementById('addDeductionBtn');

            const kpiActive           = document.getElementById('kpiActive');
            const kpiMembers          = document.getElementById('kpiMembers');
            const kpiPerCutoff        = document.getElementById('kpiPerCutoff');
            const kpiMonthly          = document.getElementById('kpiMonthly');

            const modalEl             = document.getElementById('deductionModal');
            const modalTitle          = document.getElementById('modalTitle');
            const closeModalBtn       = document.getElementById('closeModalBtn');
            const cancelModalBtn      = document.getElementById('cancelModalBtn');
            const deductionForm       = document.getElementById('deductionForm');
            const deductionIdEl       = document.getElementById('deductionId');
            const employeeSelect      = document.getElementById('employeeSelect');
            const deductionTypeSelect = document.getElementById('deductionTypeSelect');
            const customTypeWrap      = document.getElementById('customTypeWrap');
            const customTypeInput     = document.getElementById('customTypeInput');
            const amountInput         = document.getElementById('amountInput');
            const frequencySelect     = document.getElementById('frequencySelect');
            const statusSelect        = document.getElementById('statusSelect');
            const effectiveFromInput  = document.getElementById('effectiveFromInput');
            const effectiveToInput    = document.getElementById('effectiveToInput');
            const remarksInput        = document.getElementById('remarksInput');
            const saveBtn             = document.getElementById('saveBtn');

            let currentRows = [];
            let searchTimer = null;

            function escapeHtml(str) {
                return String(str ?? '')
                    .replace(/&/g, '&amp;')
                    .replace(/</g, '&lt;')
                    .replace(/>/g, '&gt;')
                    .replace(/"/g, '&quot;')
                    .replace(/'/g, '&#39;');
            }

            function formatMoney(val) {
                const n = Number(val || 0);
                return '\u20B1' + n.toLocaleString('en-PH', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
            }

            function formatDateShort(iso) {
                if (!iso) return '';
                const parts = iso.split('-');
                if (parts.length !== 3) return iso;
                const dt = new Date(Number(parts[0]), Number(parts[1]) - 1, Number(parts[2]));
                if (isNaN(dt.getTime())) return iso;
                return dt.toLocaleDateString('en-US', { month: 'short', day: 'numeric', year: 'numeric' });
            }

            function showToast(message, type = 'success') {
                const container = document.getElementById('toastContainer');
                const toast = document.createElement('div');
                const colors = type === 'error'
                    ? 'bg-rose-600 text-white'
                    : (type === 'info' ? 'bg-slate-800 text-white' : 'bg-emerald-600 text-white');
                const icon = type === 'error'
                    ? 'fa-circle-exclamation'
                    : (type === 'info' ? 'fa-circle-info' : 'fa-circle-check');

                toast.className = `pointer-events-auto ${colors} px-4 py-2.5 rounded-xl shadow-lg text-xs sm:text-sm font-semibold flex items-center gap-2 transition-all`;
                toast.innerHTML = `<i class="fa-solid ${icon}"></i><span>${escapeHtml(message)}</span>`;
                container.appendChild(toast);
                setTimeout(() => {
                    toast.style.opacity = '0';
                    toast.style.transform = 'translateY(6px)';
                    setTimeout(() => toast.remove(), 220);
                }, 3000);
            }

            function syncCustomTypeField() {
                if (deductionTypeSelect.value === 'Other') {
                    customTypeWrap.classList.remove('hidden');
                    customTypeInput.required = true;
                } else {
                    customTypeWrap.classList.add('hidden');
                    customTypeInput.required = false;
                }
            }

            function openModal() {
                modalEl.classList.remove('hidden');
                modalEl.classList.add('flex');
            }

            function closeModal() {
                modalEl.classList.add('hidden');
                modalEl.classList.remove('flex');
            }

            function openCreateModal() {
                modalTitle.textContent = 'Add Cooperative Deduction';
                deductionIdEl.value = '0';
                employeeSelect.value = '';
                employeeSelect.dispatchEvent(new Event('change'));
                deductionTypeSelect.value = 'Share Capital';
                customTypeInput.value = '';
                amountInput.value = '';
                frequencySelect.value = 'per_cutoff';
                statusSelect.value = 'active';
                effectiveFromInput.value = new Date().toISOString().slice(0, 10);
                effectiveToInput.value = '';
                remarksInput.value = '';
                syncCustomTypeField();
                openModal();
            }

            function openEditModal(row) {
                modalTitle.textContent = 'Edit Cooperative Deduction';
                deductionIdEl.value = String(row.id);
                employeeSelect.value = String(row.user_id);
                employeeSelect.dispatchEvent(new Event('change'));

                if (STANDARD_TYPES.includes(row.deduction_type)) {
                    deductionTypeSelect.value = row.deduction_type;
                    customTypeInput.value = '';
                } else {
                    deductionTypeSelect.value = 'Other';
                    customTypeInput.value = row.deduction_type || '';
                }
                syncCustomTypeField();

                amountInput.value = Number(row.amount || 0).toFixed(2);
                frequencySelect.value = row.frequency || 'per_cutoff';
                statusSelect.value = row.status || 'active';
                effectiveFromInput.value = row.effective_from || '';
                effectiveToInput.value = row.effective_to || '';
                remarksInput.value = row.remarks || '';
                openModal();
            }

            function statusBadge(status) {
                if (status === 'active') {
                    return '<span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-[11px] font-bold bg-emerald-50 text-emerald-700 border border-emerald-200/70"><span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span>Active</span>';
                }
                if (status === 'paused') {
                    return '<span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-[11px] font-bold bg-amber-50 text-amber-700 border border-amber-200/70"><span class="w-1.5 h-1.5 rounded-full bg-amber-500"></span>Paused</span>';
                }
                return '<span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-[11px] font-bold bg-slate-100 text-slate-600 border border-slate-200/80"><span class="w-1.5 h-1.5 rounded-full bg-slate-400"></span>Completed</span>';
            }

            function typeBadge(type) {
                const map = {
                    'Share Capital':    'bg-indigo-50 text-indigo-700 border-indigo-200/70',
                    'Savings':          'bg-emerald-50 text-emerald-700 border-emerald-200/70',
                    'Cooperative Loan': 'bg-rose-50 text-rose-700 border-rose-200/70',
                    'Emergency Loan':   'bg-amber-50 text-amber-700 border-amber-200/70',
                    'Membership Fee':   'bg-sky-50 text-sky-700 border-sky-200/70'
                };
                const cls = map[type] || 'bg-slate-100 text-slate-700 border-slate-200';
                return `<span class="inline-flex items-center px-2.5 py-0.5 rounded-lg text-[11px] font-bold border ${cls}">${escapeHtml(type)}</span>`;
            }

            async function loadEmployees() {
                try {
                    const res = await fetch(`${API_URL}?action=employees`, { credentials: 'same-origin' });
                    const json = await res.json();
                    if (!json.success) throw new Error(json.error || 'Failed to load employees.');

                    const list = json.data.employees || [];
                    employeeSelect.innerHTML = '<option value="">Select an employee...</option>' + list.map(emp => {
                        const dept = emp.department_name ? ` · ${emp.department_name}` : '';
                        const uname = emp.username ? ` (@${emp.username})` : '';
                        return `<option value="${escapeHtml(emp.user_id)}">${escapeHtml(emp.full_name)}${escapeHtml(uname)}${escapeHtml(dept)}</option>`;
                    }).join('');
                } catch (err) {
                    showToast(err.message, 'error');
                }
            }

            async function loadDeductions() {
                const params = new URLSearchParams({
                    action: 'list',
                    q: searchInput.value.trim(),
                    type: typeFilter.value,
                    frequency: frequencyFilter.value,
                    status: statusFilter.value
                });

                try {
                    const res = await fetch(`${API_URL}?${params.toString()}`, { credentials: 'same-origin' });
                    const json = await res.json();
                    if (!json.success) throw new Error(json.error || 'Failed to load deductions.');

                    const rows = json.data.rows || [];
                    const summary = json.data.summary || {};
                    currentRows = rows;

                    kpiActive.textContent    = String(summary.active_count ?? 0);
                    kpiMembers.textContent   = String(summary.unique_members ?? 0);
                    kpiPerCutoff.textContent = formatMoney(summary.total_per_cutoff ?? 0);
                    kpiMonthly.textContent   = formatMoney(summary.total_monthly ?? 0);

                    if (rows.length === 0) {
                        deductionsBody.innerHTML = `
                            <tr>
                                <td colspan="8" class="text-center py-12 text-slate-400">
                                    <div class="flex flex-col items-center gap-2">
                                        <i class="fa-solid fa-hand-holding-dollar text-2xl opacity-40"></i>
                                        <span class="text-sm font-medium">No cooperative deductions found.</span>
                                        <span class="text-xs">Click <strong>Add Deduction</strong> to assign a cooperative deduction to an employee.</span>
                                    </div>
                                </td>
                            </tr>`;
                        return;
                    }

                    deductionsBody.innerHTML = rows.map(row => {
                        const period = (row.effective_from || row.effective_to)
                            ? `${row.effective_from ? formatDateShort(row.effective_from) : 'Start'} &rarr; ${row.effective_to ? formatDateShort(row.effective_to) : 'Ongoing'}`
                            : '<span class="text-slate-400">Ongoing</span>';

                        const freqLabel = FREQ_LABELS[row.frequency] || row.frequency;
                        const toggleTitle = row.status === 'active' ? 'Pause deduction' : 'Activate deduction';
                        const toggleIcon = row.status === 'active' ? 'fa-pause' : 'fa-play';

                        return `
                            <tr class="hover:bg-slate-50/70 transition-colors">
                                <td>
                                    <div class="font-bold text-slate-800">${escapeHtml(row.employee_name)}</div>
                                    <div class="text-[11px] text-slate-400 mt-0.5">
                                        ${row.username ? '@' + escapeHtml(row.username) : ''}${row.department_name ? ' &middot; ' + escapeHtml(row.department_name) : ''}
                                    </div>
                                </td>
                                <td>${typeBadge(row.deduction_type)}</td>
                                <td class="text-right font-extrabold text-slate-800 mono">${formatMoney(row.amount)}</td>
                                <td>
                                    <span class="inline-flex items-center px-2 py-0.5 rounded-md text-[11px] font-semibold bg-slate-100 text-slate-600">
                                        ${escapeHtml(freqLabel)}
                                    </span>
                                </td>
                                <td class="text-xs text-slate-600 whitespace-nowrap">${period}</td>
                                <td>
                                    <button type="button" data-action="toggle" data-id="${row.id}" title="${toggleTitle}" class="cursor-pointer hover:opacity-80 transition">
                                        ${statusBadge(row.status)}
                                    </button>
                                </td>
                                <td class="text-xs text-slate-500 max-w-[220px] truncate" title="${escapeHtml(row.remarks)}">
                                    ${row.remarks ? escapeHtml(row.remarks) : '<span class="text-slate-300">&mdash;</span>'}
                                </td>
                                <td class="text-right whitespace-nowrap">
                                    <div class="inline-flex items-center gap-1.5">
                                        <button type="button" data-action="toggle" data-id="${row.id}" title="${toggleTitle}"
                                            class="w-8 h-8 rounded-lg border border-slate-200 text-slate-500 hover:text-amber-600 hover:border-amber-200 hover:bg-amber-50 inline-flex items-center justify-center transition">
                                            <i class="fa-solid ${toggleIcon} text-xs"></i>
                                        </button>
                                        <button type="button" data-action="edit" data-id="${row.id}" title="Edit deduction"
                                            class="w-8 h-8 rounded-lg border border-slate-200 text-slate-500 hover:text-indigo-600 hover:border-indigo-200 hover:bg-indigo-50 inline-flex items-center justify-center transition">
                                            <i class="fa-solid fa-pen text-xs"></i>
                                        </button>
                                        <button type="button" data-action="delete" data-id="${row.id}" title="Delete deduction"
                                            class="w-8 h-8 rounded-lg border border-slate-200 text-slate-500 hover:text-rose-600 hover:border-rose-200 hover:bg-rose-50 inline-flex items-center justify-center transition">
                                            <i class="fa-solid fa-trash text-xs"></i>
                                        </button>
                                    </div>
                                </td>
                            </tr>`;
                    }).join('');
                } catch (err) {
                    deductionsBody.innerHTML = `
                        <tr>
                            <td colspan="8" class="text-center py-10 text-rose-500 font-semibold">
                                <i class="fa-solid fa-triangle-exclamation mr-2"></i>${escapeHtml(err.message)}
                            </td>
                        </tr>`;
                }
            }

            deductionForm.addEventListener('submit', async (e) => {
                e.preventDefault();

                const resolvedType = deductionTypeSelect.value === 'Other'
                    ? customTypeInput.value.trim()
                    : deductionTypeSelect.value;

                if (!resolvedType) {
                    showToast('Please enter a deduction type.', 'error');
                    return;
                }

                const payload = {
                    id: Number(deductionIdEl.value || 0),
                    user_id: employeeSelect.value,
                    deduction_type: resolvedType,
                    amount: Number(amountInput.value),
                    frequency: frequencySelect.value,
                    effective_from: effectiveFromInput.value || null,
                    effective_to: effectiveToInput.value || null,
                    status: statusSelect.value,
                    remarks: remarksInput.value.trim()
                };

                saveBtn.disabled = true;
                const origHtml = saveBtn.innerHTML;
                saveBtn.innerHTML = '<i class="fa-solid fa-spinner fa-spin"></i><span>Saving...</span>';

                try {
                    const res = await fetch(`${API_URL}?action=save`, {
                        method: 'POST',
                        headers: { 'Content-Type': 'application/json' },
                        credentials: 'same-origin',
                        body: JSON.stringify(payload)
                    });
                    const json = await res.json();
                    if (!json.success) throw new Error(json.error || 'Failed to save deduction.');

                    closeModal();
                    showToast(json.data.message || 'Deduction saved.');
                    await loadDeductions();
                } catch (err) {
                    showToast(err.message, 'error');
                } finally {
                    saveBtn.disabled = false;
                    saveBtn.innerHTML = origHtml;
                }
            });

            deductionsBody.addEventListener('click', async (e) => {
                const btn = e.target.closest('button[data-action]');
                if (!btn) return;
                const action = btn.dataset.action;
                const id = Number(btn.dataset.id || 0);
                const row = currentRows.find(r => r.id === id);
                if (!row) return;

                if (action === 'edit') {
                    openEditModal(row);
                    return;
                }

                if (action === 'toggle') {
                    try {
                        const res = await fetch(`${API_URL}?action=toggle_status`, {
                            method: 'POST',
                            headers: { 'Content-Type': 'application/json' },
                            credentials: 'same-origin',
                            body: JSON.stringify({ id })
                        });
                        const json = await res.json();
                        if (!json.success) throw new Error(json.error || 'Failed to update status.');
                        showToast(`Deduction marked as ${json.data.status}.`, 'info');
                        await loadDeductions();
                    } catch (err) {
                        showToast(err.message, 'error');
                    }
                    return;
                }

                if (action === 'delete') {
                    if (!confirm(`Delete ${row.deduction_type} (${formatMoney(row.amount)}) for ${row.employee_name}?`)) {
                        return;
                    }
                    try {
                        const res = await fetch(`${API_URL}?action=delete`, {
                            method: 'POST',
                            headers: { 'Content-Type': 'application/json' },
                            credentials: 'same-origin',
                            body: JSON.stringify({ id })
                        });
                        const json = await res.json();
                        if (!json.success) throw new Error(json.error || 'Failed to delete deduction.');
                        showToast('Cooperative deduction deleted.');
                        await loadDeductions();
                    } catch (err) {
                        showToast(err.message, 'error');
                    }
                }
            });

            addDeductionBtn.addEventListener('click', openCreateModal);
            closeModalBtn.addEventListener('click', closeModal);
            cancelModalBtn.addEventListener('click', closeModal);
            modalEl.addEventListener('click', (e) => {
                if (e.target === modalEl) closeModal();
            });
            document.addEventListener('keydown', (e) => {
                if (!modalEl.classList.contains('hidden') && e.key === 'Escape') closeModal();
            });

            deductionTypeSelect.addEventListener('change', syncCustomTypeField);
            refreshBtn.addEventListener('click', loadDeductions);
            [typeFilter, frequencyFilter, statusFilter].forEach(el => {
                el.addEventListener('change', loadDeductions);
            });
            searchInput.addEventListener('input', () => {
                clearTimeout(searchTimer);
                searchTimer = setTimeout(loadDeductions, 220);
            });

            (async function init() {
                if (typeof window.enhanceSearchableSelect === 'function') {
                    window.enhanceSearchableSelect(employeeSelect, {
                        placeholder: 'Select an employee...',
                        searchPlaceholder: 'Search by name, @username, or department...',
                        emptyText: 'No matching employee found.'
                    });
                }
                await loadEmployees();
                await loadDeductions();
            })();
        })();
    </script>
</body>

</html>
