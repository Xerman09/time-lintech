<?php
$parent = '../';
require_once $parent . 'modules/auth.php';
include_once $parent . 'modules/function.php';
include_once $parent . 'assets/modules/nav_bar.php';
include_once $parent . 'assets/modules/sidebar.php';
include_once $parent . 'assets/modules/link_list.php';
include_once $parent . 'assets/modules/script_list.php';
require_login();

if (!can_access_dtr_generator()) {
    header('Location: shifts.php');
    exit;
}

$defaultCompanyLabel = strtoupper(get_system_company_name());
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <title>DTR Generator · WorkSync</title>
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
        .mono {
            font-variant-numeric: tabular-nums;
            font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, "Liberation Mono", "Courier New", monospace;
        }
        .input {
            border: 1px solid #e2e8f0;
            border-radius: 0.625rem;
            padding: 0.48rem 0.75rem;
            width: 100%;
            background: #ffffff;
            transition: all 0.2s;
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
        .btn-primary:hover {
            box-shadow: 0 6px 16px rgba(79, 70, 229, 0.35);
            transform: translateY(-1px);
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
        .preset-btn:hover { background: #e2e8f0; color: #1e293b; }
        .preset-btn.active { background: #4f46e5; color: #ffffff; border-color: #4f46e5; }

        .summary-input {
            border: 1px solid #e2e8f0;
            border-radius: 0.5rem;
            padding: 0.3rem 0.5rem;
            background: #f8fafc;
            font-size: 0.8125rem;
            font-weight: 600;
            text-align: right;
            width: 100%;
        }
        .summary-input:focus {
            outline: none;
            border-color: #4f46e5;
            background: #ffffff;
        }
        .summary-label-input {
            border: 1px solid transparent;
            border-radius: 0.375rem;
            padding: 0.2rem 0.4rem;
            background: transparent;
            font-size: 0.75rem;
            font-weight: 700;
            width: 100%;
        }
        .summary-label-input:hover,
        .summary-label-input:focus {
            border-color: #cbd5e1;
            background: #ffffff;
            outline: none;
        }

        .dtr-table th {
            font-size: 11px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.03em;
            white-space: nowrap;
            padding: 0.65rem 0.6rem;
        }
        .dtr-table td {
            padding: 0.55rem 0.6rem;
            font-size: 12.5px;
            white-space: nowrap;
        }

        @media print {
            @page { size: landscape; margin: 10mm; }
            aside#sidebar, header, .no-print { display: none !important; }
            body { background: #ffffff !important; color: #0f172a !important; }
            .main-body { max-height: none !important; overflow: visible !important; }
            .card { box-shadow: none !important; border: 1px solid #cbd5e1 !important; }
            .summary-input, .summary-label-input { border-color: transparent !important; background: transparent !important; }
        }
    </style>
</head>

<body class="bg-slate-50 text-slate-800 antialiased">
    <div class="min-h-screen w-full flex">
        <?php sidebar('dtr_generator'); ?>
        <div class="flex-1 flex flex-col min-w-0">
            <?php navbar(); ?>

            <main class="flex-1 main-body">
                <div class="mx-auto max-w-[1500px] px-4 sm:px-6 py-6 space-y-5">

                    <!-- Page Header -->
                    <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-4 no-print">
                        <div class="flex items-center gap-3.5">
                            <div class="w-11 h-11 rounded-2xl bg-indigo-50 border border-indigo-100/80 text-indigo-600 flex items-center justify-center text-lg shadow-sm shrink-0">
                                <i class="fa-solid fa-file-excel"></i>
                            </div>
                            <div>
                                <div class="flex items-center gap-2.5 flex-wrap">
                                    <h1 class="text-2xl font-bold text-slate-800 tracking-tight">DTR Generator</h1>
                                    <span id="tzBadge" class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-xs font-semibold bg-indigo-50 text-indigo-700 border border-indigo-200/70">
                                        <i class="fa-solid fa-earth-americas text-[10px]"></i> —
                                    </span>
                                </div>
                                <p class="text-xs sm:text-sm text-slate-500 mt-0.5">
                                    Generate employee Daily Time Records with automatic break overage deductions, paid holidays, and Excel/CSV payroll sheets.
                                </p>
                            </div>
                        </div>

                        <div class="flex flex-wrap items-center gap-2">
                            <button type="button" id="exportXlsxBtn" disabled
                                class="px-3.5 py-2.5 rounded-xl text-xs sm:text-sm font-bold bg-emerald-600 hover:bg-emerald-700 text-white shadow-sm inline-flex items-center gap-2 transition-all disabled:opacity-40 disabled:cursor-not-allowed">
                                <i class="fa-solid fa-file-excel"></i>
                                <span>Export Excel (.xlsx)</span>
                            </button>
                            <button type="button" id="exportCsvBtn" disabled
                                class="px-3.5 py-2.5 rounded-xl text-xs sm:text-sm font-semibold bg-white hover:bg-slate-50 text-slate-700 border border-slate-200 shadow-xs inline-flex items-center gap-2 transition-all disabled:opacity-40 disabled:cursor-not-allowed">
                                <i class="fa-solid fa-file-csv text-teal-600"></i>
                                <span>Export CSV</span>
                            </button>
                            <button type="button" id="printBtn" disabled
                                class="px-3.5 py-2.5 rounded-xl text-xs sm:text-sm font-semibold bg-white hover:bg-slate-50 text-slate-700 border border-slate-200 shadow-xs inline-flex items-center gap-2 transition-all disabled:opacity-40 disabled:cursor-not-allowed">
                                <i class="fa-solid fa-print text-indigo-600"></i>
                                <span>Print / PDF</span>
                            </button>
                        </div>
                    </div>

                    <!-- Filter & Settings Card -->
                    <section class="card p-4 sm:p-5 space-y-4 no-print">
                        <!-- Period Presets -->
                        <div class="flex flex-wrap items-center justify-between gap-3">
                            <div class="flex flex-wrap items-center gap-1.5" id="periodPresets">
                                <span class="text-xs font-bold uppercase tracking-wider text-slate-400 mr-1">Cutoff Period:</span>
                                <button type="button" class="preset-btn" data-period="first">1st Cutoff (1–15)</button>
                                <button type="button" class="preset-btn active" data-period="second">2nd Cutoff (16–End)</button>
                                <button type="button" class="preset-btn" data-period="full">Full Month</button>
                                <button type="button" class="preset-btn" data-period="custom">Custom Dates</button>
                            </div>

                            <div class="flex items-center gap-2 text-xs">
                                <label for="refMonth" class="font-semibold text-slate-500">Month:</label>
                                <input type="month" id="refMonth" class="input !w-auto !py-1 !px-2.5 text-xs font-semibold" />
                            </div>
                        </div>

                        <!-- Main Filter Row -->
                        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-12 gap-3 items-end">
                            <div class="lg:col-span-4">
                                <label for="employeeSelect" class="block text-xs font-bold uppercase tracking-wider text-slate-500 mb-1">Employee <span class="text-rose-500">*</span></label>
                                <select id="employeeSelect" class="input text-sm font-medium">
                                    <option value="">Loading employees...</option>
                                </select>
                            </div>
                            <div class="lg:col-span-2">
                                <label for="dateFrom" class="block text-xs font-bold uppercase tracking-wider text-slate-500 mb-1">Date From</label>
                                <input type="date" id="dateFrom" class="input text-sm" />
                            </div>
                            <div class="lg:col-span-2">
                                <label for="dateTo" class="block text-xs font-bold uppercase tracking-wider text-slate-500 mb-1">Date To</label>
                                <input type="date" id="dateTo" class="input text-sm" />
                            </div>
                            <div class="lg:col-span-2">
                                <label for="tzSelect" class="block text-xs font-bold uppercase tracking-wider text-slate-500 mb-1">Timezone</label>
                                <select id="tzSelect" class="input text-sm">
                                    <option value="">Branch Default</option>
                                    <option value="Asia/Manila">Asia/Manila</option>
                                    <option value="America/Chicago">America/Chicago</option>
                                </select>
                            </div>
                            <div class="lg:col-span-2">
                                <button type="button" id="generateBtn"
                                    class="btn-primary w-full py-2.5 px-4 rounded-xl text-sm font-bold inline-flex items-center justify-center gap-2 transition-all">
                                    <i class="fa-solid fa-wand-magic-sparkles text-xs"></i>
                                    <span>Generate DTR</span>
                                </button>
                            </div>
                        </div>

                        <!-- Computation Rule Settings -->
                        <div class="pt-3 border-t border-slate-100 grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-6 gap-3">
                            <div>
                                <label for="allowedBreakInput" class="block text-[11px] font-bold uppercase tracking-wider text-slate-400 mb-1">Allowed Break (mins)</label>
                                <input type="number" id="allowedBreakInput" min="0" max="240" value="60" class="input !py-1.5 text-xs font-semibold mono" />
                            </div>
                            <div>
                                <label for="breakGraceInput" class="block text-[11px] font-bold uppercase tracking-wider text-slate-400 mb-1">Break Grace (mins)</label>
                                <input type="number" id="breakGraceInput" min="0" max="60" value="5" class="input !py-1.5 text-xs font-semibold mono" />
                            </div>
                            <div>
                                <label for="defaultTimeInInput" class="block text-[11px] font-bold uppercase tracking-wider text-slate-400 mb-1" title="Fallback scheduled Time In when an employee has no weekly schedule set">Default Time In</label>
                                <input type="time" id="defaultTimeInInput" class="input !py-1.5 text-xs font-semibold mono" />
                            </div>
                            <div>
                                <label for="lateGraceInput" class="block text-[11px] font-bold uppercase tracking-wider text-slate-400 mb-1">Late Grace (mins)</label>
                                <input type="number" id="lateGraceInput" min="0" max="120" value="0" class="input !py-1.5 text-xs font-semibold mono" />
                            </div>
                            <div>
                                <label for="shiftHoursInput" class="block text-[11px] font-bold uppercase tracking-wider text-slate-400 mb-1">Shift Hours / Day</label>
                                <input type="number" id="shiftHoursInput" min="1" max="24" step="0.5" value="8" class="input !py-1.5 text-xs font-semibold mono" />
                            </div>
                            <div>
                                <label for="currencySelect" class="block text-[11px] font-bold uppercase tracking-wider text-slate-400 mb-1">Currency Symbol</label>
                                <select id="currencySelect" class="input !py-1.5 text-xs font-semibold">
                                    <option value="₱">₱ (PHP Peso)</option>
                                    <option value="$">$ (USD Dollar)</option>
                                </select>
                            </div>
                        </div>
                    </section>

                    <!-- Empty / Welcome State -->
                    <section id="emptyState" class="card p-12 text-center space-y-3 no-print">
                        <div class="w-14 h-14 mx-auto rounded-2xl bg-indigo-50 text-indigo-600 border border-indigo-100 flex items-center justify-center text-2xl">
                            <i class="fa-solid fa-table-list"></i>
                        </div>
                        <h2 class="text-lg font-bold text-slate-800">Ready to Generate a DTR Sheet</h2>
                        <p class="text-sm text-slate-500 max-w-md mx-auto">
                            Choose an employee and cutoff date range above, then click <strong>Generate DTR</strong> to preview the attendance log, adjust deductions or holidays, and export to Excel (.xlsx).
                        </p>
                    </section>

                    <!-- Generated DTR Output Workspace -->
                    <section id="dtrWorkspace" class="hidden space-y-5">

                        <!-- Sheet Info Banner -->
                        <div class="card px-5 py-3.5 flex flex-wrap items-center justify-between gap-3">
                            <div class="flex items-center gap-3">
                                <div class="w-10 h-10 rounded-xl bg-gradient-to-tr from-indigo-500 to-indigo-600 text-white flex items-center justify-center font-bold text-sm" id="sheetEmpInitials">
                                    --
                                </div>
                                <div>
                                    <div class="flex items-center gap-2 flex-wrap">
                                        <h2 id="sheetEmpName" class="text-base font-bold text-slate-800">—</h2>
                                        <span id="sheetEmpUsername" class="text-xs font-semibold text-indigo-600">@—</span>
                                        <span id="sheetEmpDept" class="text-xs text-slate-400"></span>
                                        <span id="sheetEmpWorkBadges" class="inline-flex items-center gap-1.5"></span>
                                    </div>
                                    <p id="sheetPeriodLabel" class="text-xs text-slate-500">—</p>
                                </div>
                            </div>

                            <div class="flex flex-wrap items-center gap-2 no-print">
                                <button type="button" id="saveHistoryBtn"
                                    class="px-3 py-2 rounded-xl text-xs font-bold bg-emerald-50 hover:bg-emerald-100 text-emerald-700 border border-emerald-200 inline-flex items-center gap-1.5 transition-colors"
                                    title="Save any manual adjustments to DTR History">
                                    <i class="fa-solid fa-floppy-disk"></i>
                                    <span>Save Changes</span>
                                </button>
                                <button type="button" id="addHolidayBtn"
                                    class="px-3 py-2 rounded-xl text-xs font-bold bg-amber-50 hover:bg-amber-100 text-amber-700 border border-amber-200 inline-flex items-center gap-1.5 transition-colors">
                                    <i class="fa-solid fa-calendar-plus"></i>
                                    <span>Add Paid Holiday</span>
                                </button>
                                <button type="button" id="recalcDeductionBtn"
                                    class="px-3 py-2 rounded-xl text-xs font-semibold bg-slate-100 hover:bg-slate-200 text-slate-700 border border-slate-200 inline-flex items-center gap-1.5 transition-colors"
                                    title="Reset Deduction to automatic overbreak calculation">
                                    <i class="fa-solid fa-calculator text-indigo-500"></i>
                                    <span>Auto-Calc Deduction</span>
                                </button>
                            </div>
                        </div>

                        <!-- Side-by-Side Spreadsheet Layout: Left (A-L) + Right Summary (M-Q) -->
                        <div class="grid grid-cols-1 xl:grid-cols-12 gap-5 items-start">

                            <!-- LEFT: Daily Time Record Table (Columns A-L) -->
                            <div class="xl:col-span-8 card overflow-hidden">
                                <div class="px-4 py-3 border-b border-slate-100 flex items-center justify-between">
                                    <div class="flex items-center gap-2">
                                        <span class="font-bold text-sm text-slate-800">Daily Time Record</span>
                                        <span id="rowCountPill" class="px-2 py-0.5 rounded-full text-[11px] font-bold bg-slate-100 text-slate-600">0 rows</span>
                                    </div>
                                    <span id="perMinRateBanner" class="text-xs font-bold text-rose-600 mono">₱0.00/min</span>
                                </div>

                                <div class="overflow-x-auto">
                                    <table class="min-w-full dtr-table">
                                        <thead>
                                            <tr class="bg-slate-50 text-slate-500 border-b border-slate-200/80 text-center">
                                                <th>#</th>
                                                <th class="text-left">Username</th>
                                                <th>Work Date</th>
                                                <th>Time In</th>
                                                <th>Break In</th>
                                                <th>Break Out</th>
                                                <th>Time Out</th>
                                                <th>Worked (H:M:S)</th>
                                                <th>Worked (Min)</th>
                                                <th>Break (H:M:S)</th>
                                                <th>Break (Min)</th>
                                                <th class="text-amber-600">Late (Min)</th>
                                                <th class="text-rose-600" id="obRateHeader">Overbreak</th>
                                                <th class="no-print w-8"></th>
                                            </tr>
                                        </thead>
                                        <tbody id="dtrTbody" class="divide-y divide-slate-100"></tbody>
                                        <tfoot>
                                            <tr class="bg-slate-50/90 border-t-2 border-slate-200 font-bold text-slate-800">
                                                <td colspan="7" class="text-right text-xs uppercase tracking-wider text-slate-500">Totals</td>
                                                <td id="footWorkedHms" class="text-center mono">0:00:00</td>
                                                <td id="footWorkedMin" class="text-center mono">0</td>
                                                <td id="footBreakHms" class="text-center mono">0:00:00</td>
                                                <td class="text-right text-xs uppercase text-slate-500">total</td>
                                                <td id="footLateMin" class="text-center mono text-amber-600">0mins</td>
                                                <td id="footOverbreak" class="text-center mono text-rose-600">0mins</td>
                                                <td class="no-print"></td>
                                            </tr>
                                        </tfoot>
                                    </table>
                                </div>
                            </div>

                            <!-- RIGHT: Payroll & Payout Computation Panel (Columns M-Q) -->
                            <div class="xl:col-span-4 card overflow-hidden">
                                <div class="px-4 py-3 border-b border-slate-100 bg-slate-50/60 flex items-center justify-between">
                                    <span class="font-bold text-sm text-slate-800">Payroll Summary</span>
                                    <span class="text-[11px] font-semibold text-slate-400">Live Excel Formulas</span>
                                </div>

                                <div class="p-4 space-y-4">
                                    <!-- M3:Q4 Grid -->
                                    <div class="grid grid-cols-3 gap-2.5">
                                        <div class="p-2.5 rounded-xl bg-slate-50 border border-slate-200/80">
                                            <label for="sumNoOfDays" class="block text-[10px] font-bold uppercase tracking-wider text-slate-400 mb-1">No of Days</label>
                                            <input type="number" id="sumNoOfDays" min="1" max="31" step="1" value="21" class="summary-input mono" />
                                        </div>
                                        <div class="p-2.5 rounded-xl bg-slate-50 border border-slate-200/80">
                                            <label for="sumDaysWork" class="block text-[10px] font-bold uppercase tracking-wider text-slate-400 mb-1">Days Work</label>
                                            <input type="number" id="sumDaysWork" min="0" max="31" step="0.5" value="0" class="summary-input mono" />
                                        </div>
                                        <div class="p-2.5 rounded-xl bg-slate-50 border border-slate-200/80">
                                            <label for="sumRate" class="block text-[10px] font-bold uppercase tracking-wider text-slate-400 mb-1">Rate (Monthly)</label>
                                            <input type="number" id="sumRate" min="0" step="0.01" value="0" class="summary-input mono" />
                                        </div>
                                    </div>

                                    <div class="grid grid-cols-2 gap-2.5">
                                        <div class="p-3 rounded-xl bg-indigo-50 border border-indigo-200/70">
                                            <div class="text-[10px] font-bold uppercase tracking-wider text-indigo-600">Per Day (Rate / Days)</div>
                                            <div id="calcPerDay" class="text-lg font-extrabold text-indigo-700 mono mt-0.5">₱0.00</div>
                                        </div>
                                        <div class="p-3 rounded-xl bg-indigo-50 border border-indigo-200/70">
                                            <div class="text-[10px] font-bold uppercase tracking-wider text-indigo-600">Amount (Per Day × Work)</div>
                                            <div id="calcAmount" class="text-lg font-extrabold text-indigo-700 mono mt-0.5">₱0.00</div>
                                        </div>
                                    </div>

                                    <!-- P5:Q7 Adjustment Rows -->
                                    <div class="rounded-xl border border-slate-200/80 divide-y divide-slate-100 overflow-hidden">
                                        <div class="px-3 py-2 flex items-center justify-between gap-3">
                                            <span class="text-xs font-semibold text-slate-600">Gross</span>
                                            <input type="number" id="sumGross" step="0.01" value="0" class="summary-input mono !w-36" />
                                        </div>
                                        <div class="px-3 py-2 flex items-center justify-between gap-3">
                                            <span class="text-xs font-semibold text-slate-600">Deductions</span>
                                            <input type="number" id="sumGrossDeductions" step="0.01" value="0" class="summary-input mono !w-36" />
                                        </div>
                                        <div class="px-3 py-2.5 flex items-center justify-between gap-3 bg-slate-50/70">
                                            <input type="text" id="sumMentLabel" value="Ment 2 PD" class="summary-label-input text-slate-700 !w-36" />
                                            <span id="calcMent" class="mono font-bold text-sm text-slate-800">₱0.00</span>
                                        </div>
                                    </div>

                                    <!-- P9:Q12 Net Payout Breakdown -->
                                    <div class="rounded-xl border border-slate-200/80 divide-y divide-slate-100 overflow-hidden">
                                        <div class="px-3 py-2.5 flex items-center justify-between gap-3 bg-slate-50/70">
                                            <input type="text" id="sumCompanyLabel" value="<?= htmlspecialchars($defaultCompanyLabel) ?>" class="summary-label-input text-slate-800 uppercase !w-40" />
                                            <span id="calcCompanyNet" class="mono font-extrabold text-sm text-slate-900">₱0.00</span>
                                        </div>
                                        <div class="px-3 py-2 flex items-center justify-between gap-3">
                                            <div>
                                                <span class="text-xs font-semibold text-rose-600">Deduction</span>
                                                <div id="deductionFormulaHint" class="text-[10px] text-slate-400 mono">0 mins × 0.00/min</div>
                                                <label class="mt-1 inline-flex items-center gap-1.5 text-[11px] text-slate-500 cursor-pointer select-none no-print">
                                                    <input type="checkbox" id="includeLateInDed" class="rounded border-slate-300 text-indigo-600 focus:ring-indigo-500" />
                                                    <span>Include Late mins</span>
                                                </label>
                                            </div>
                                            <input type="number" id="sumDeduction" min="0" step="0.01" value="0" class="summary-input mono !w-36 text-rose-600" />
                                        </div>
                                        <div class="px-3 py-2 flex items-center justify-between gap-3">
                                            <input type="text" id="sumShareLabel" value="Share" class="summary-label-input text-slate-600 !w-36" />
                                            <input type="number" id="sumShare" min="0" step="0.01" value="0" class="summary-input mono !w-36" />
                                        </div>
                                        <div class="px-3.5 py-3 flex items-center justify-between gap-3 bg-emerald-50">
                                            <input type="text" id="sumPayoutLabel" value="GCASH" class="summary-label-input text-emerald-700 uppercase font-extrabold !w-36" />
                                            <span id="calcFinalPayout" class="mono font-extrabold text-xl text-emerald-700">₱0.00</span>
                                        </div>
                                    </div>
                                </div>
                            </div>

                        </div>
                    </section>

                    <!-- Saved DTR History -->
                    <section id="dtrHistorySection" class="card overflow-hidden no-print">
                        <div class="px-5 py-4 border-b border-slate-100 dark:border-slate-800 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                            <div class="flex items-center gap-2.5">
                                <div class="w-9 h-9 rounded-xl bg-indigo-50 dark:bg-indigo-950/60 text-indigo-600 dark:text-indigo-400 border border-indigo-100 dark:border-indigo-800/60 flex items-center justify-center shrink-0">
                                    <i class="fa-solid fa-clock-rotate-left"></i>
                                </div>
                                <div>
                                    <div class="flex items-center gap-2">
                                        <h2 class="text-base font-bold text-slate-800 dark:text-white">DTR History</h2>
                                        <span id="historyCountBadge" class="px-2 py-0.5 rounded-full text-[11px] font-semibold bg-slate-100 dark:bg-slate-800 text-slate-500 dark:text-slate-300">0 saved</span>
                                    </div>
                                    <p class="text-xs text-slate-500 dark:text-slate-400">Generated DTRs are automatically saved here so you can reopen or re-export them anytime.</p>
                                </div>
                            </div>

                            <div class="flex flex-wrap items-center gap-2">
                                <div class="relative flex-1 sm:w-64">
                                    <i class="fa-solid fa-magnifying-glass absolute left-3 top-1/2 -translate-y-1/2 text-slate-400 text-xs"></i>
                                    <input type="text" id="historySearchInput" class="input pl-8 !py-1.5 text-xs sm:text-sm"
                                        placeholder="Search employee, @user, or date..." />
                                </div>
                                <button type="button" id="exportHistoryListXlsxBtn"
                                    class="px-3 py-1.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold inline-flex items-center gap-1.5 shadow-xs transition"
                                    title="Download DTR History list as Excel (.xlsx)">
                                    <i class="fa-solid fa-file-excel"></i>
                                    <span>Download Excel (.xlsx)</span>
                                </button>
                                <button type="button" id="refreshHistoryBtn"
                                    class="px-3 py-1.5 rounded-xl border border-slate-200 dark:border-slate-700 text-slate-600 dark:text-slate-300 hover:bg-slate-50 dark:hover:bg-slate-800 text-xs font-semibold inline-flex items-center gap-1.5 transition"
                                    title="Refresh DTR History">
                                    <i class="fa-solid fa-rotate-right"></i>
                                    <span class="hidden sm:inline">Refresh</span>
                                </button>
                            </div>
                        </div>

                        <div class="overflow-x-auto">
                            <table class="w-full text-left text-xs">
                                <thead class="bg-slate-50/80 dark:bg-slate-800/50 text-slate-500 dark:text-slate-400 border-b border-slate-100 dark:border-slate-800 uppercase tracking-wider text-[11px] font-bold">
                                    <tr>
                                        <th class="px-4 py-3">Employee</th>
                                        <th class="px-4 py-3">Period</th>
                                        <th class="px-4 py-3 text-center">Days</th>
                                        <th class="px-4 py-3 text-center">Late / OB</th>
                                        <th class="px-4 py-3 text-right">Deduction</th>
                                        <th class="px-4 py-3 text-right">Net Payout</th>
                                        <th class="px-4 py-3">Saved On</th>
                                        <th class="px-4 py-3 text-right">Actions</th>
                                    </tr>
                                </thead>
                                <tbody id="historyTableBody" class="divide-y divide-slate-100 dark:divide-slate-800">
                                    <tr>
                                        <td colspan="8" class="px-4 py-8 text-center text-slate-400">
                                            <i class="fa-solid fa-spinner fa-spin mr-1.5"></i> Loading DTR history...
                                        </td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                    </section>

                </div>
            </main>
        </div>
    </div>

    <!-- Add Paid Holiday Modal -->
    <div id="holidayModal" class="fixed inset-0 z-50 hidden bg-slate-900/60 backdrop-blur-sm flex items-center justify-center p-4 no-print">
        <div class="bg-white rounded-2xl shadow-2xl border border-slate-200 max-w-md w-full overflow-hidden">
            <div class="px-5 py-4 border-b border-slate-100 flex items-center justify-between bg-slate-50/70">
                <div class="flex items-center gap-2.5">
                    <span class="w-8 h-8 rounded-xl bg-amber-50 text-amber-600 border border-amber-200 flex items-center justify-center">
                        <i class="fa-solid fa-calendar-star"></i>
                    </span>
                    <h3 class="text-base font-bold text-slate-800">Add Paid Holiday Row</h3>
                </div>
                <button type="button" id="closeHolModalBtn" class="text-slate-400 hover:text-slate-600 text-lg leading-none px-1">&times;</button>
            </div>
            <form id="holidayForm" class="p-5 space-y-4">
                <div>
                    <label for="holDate" class="block text-xs font-bold uppercase tracking-wider text-slate-500 mb-1">Holiday Date <span class="text-rose-500">*</span></label>
                    <input type="date" id="holDate" class="input text-sm" required />
                </div>
                <div>
                    <label for="holLabel" class="block text-xs font-bold uppercase tracking-wider text-slate-500 mb-1">Holiday Name <span class="text-rose-500">*</span></label>
                    <input type="text" id="holLabel" class="input text-sm uppercase" placeholder="e.g. THANKSGIVING DAY" required />
                </div>
                <div class="flex items-center justify-end gap-2 pt-2 border-t border-slate-100">
                    <button type="button" id="cancelHolBtn" class="px-4 py-2 rounded-xl text-xs font-semibold bg-slate-100 text-slate-700 hover:bg-slate-200">Cancel</button>
                    <button type="submit" class="btn-primary px-4 py-2 rounded-xl text-xs font-bold">Add to DTR</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Toast Container -->
    <div id="toastContainer" class="fixed bottom-5 right-5 z-[60] flex flex-col gap-2 max-w-sm no-print"></div>

    <?= script_list() ?>

    <script src="../assets/js/searchable_select.js"></script>
    <script>
        (function () {
            const API_URL = '../api/dtr_generator.php';

            // State
            let activePeriod = 'second';
            let employees = [];
            let currentEmployee = null;
            let currentTzName = 'Asia/Manila';
            let activeHistoryId = 0;
            let dtrRows = [];
            let manualDeductionOverride = false;
            let manualDaysWorkOverride = false;
            let historySearchTimer = null;

            // DOM
            const saveHistoryBtn      = document.getElementById('saveHistoryBtn');
            const historySearchInput  = document.getElementById('historySearchInput');
            const exportHistoryListXlsxBtn = document.getElementById('exportHistoryListXlsxBtn');
            const refreshHistoryBtn   = document.getElementById('refreshHistoryBtn');
            const historyCountBadge   = document.getElementById('historyCountBadge');
            const historyTableBody    = document.getElementById('historyTableBody');
            const refMonthEl          = document.getElementById('refMonth');
            const employeeSelectEl    = document.getElementById('employeeSelect');
            const dateFromEl          = document.getElementById('dateFrom');
            const dateToEl            = document.getElementById('dateTo');
            const tzSelectEl          = document.getElementById('tzSelect');
            const allowedBreakEl      = document.getElementById('allowedBreakInput');
            const breakGraceEl        = document.getElementById('breakGraceInput');
            const defaultTimeInEl     = document.getElementById('defaultTimeInInput');
            const lateGraceEl         = document.getElementById('lateGraceInput');
            const shiftHoursEl        = document.getElementById('shiftHoursInput');
            const currencySelectEl    = document.getElementById('currencySelect');
            const includeLateInDedEl  = document.getElementById('includeLateInDed');
            const generateBtn         = document.getElementById('generateBtn');
            const tzBadgeEl           = document.getElementById('tzBadge');

            const exportXlsxBtn       = document.getElementById('exportXlsxBtn');
            const exportCsvBtn        = document.getElementById('exportCsvBtn');
            const printBtn            = document.getElementById('printBtn');
            const emptyStateEl        = document.getElementById('emptyState');
            const dtrWorkspaceEl      = document.getElementById('dtrWorkspace');

            const sheetEmpInitialsEl  = document.getElementById('sheetEmpInitials');
            const sheetEmpNameEl      = document.getElementById('sheetEmpName');
            const sheetEmpUsernameEl  = document.getElementById('sheetEmpUsername');
            const sheetEmpDeptEl      = document.getElementById('sheetEmpDept');
            const sheetEmpBadgesEl    = document.getElementById('sheetEmpWorkBadges');
            const sheetPeriodLabelEl  = document.getElementById('sheetPeriodLabel');
            const rowCountPillEl      = document.getElementById('rowCountPill');
            const perMinRateBannerEl  = document.getElementById('perMinRateBanner');
            const obRateHeaderEl      = document.getElementById('obRateHeader');
            const dtrTbodyEl          = document.getElementById('dtrTbody');
            const footWorkedHmsEl     = document.getElementById('footWorkedHms');
            const footWorkedMinEl     = document.getElementById('footWorkedMin');
            const footBreakHmsEl      = document.getElementById('footBreakHms');
            const footLateMinEl       = document.getElementById('footLateMin');
            const footOverbreakEl     = document.getElementById('footOverbreak');

            // Summary inputs & displays
            const sumNoOfDaysEl       = document.getElementById('sumNoOfDays');
            const sumDaysWorkEl       = document.getElementById('sumDaysWork');
            const sumRateEl           = document.getElementById('sumRate');
            const calcPerDayEl        = document.getElementById('calcPerDay');
            const calcAmountEl        = document.getElementById('calcAmount');
            const sumGrossEl          = document.getElementById('sumGross');
            const sumGrossDedEl       = document.getElementById('sumGrossDeductions');
            const sumMentLabelEl      = document.getElementById('sumMentLabel');
            const calcMentEl          = document.getElementById('calcMent');
            const sumCompanyLabelEl   = document.getElementById('sumCompanyLabel');
            const calcCompanyNetEl    = document.getElementById('calcCompanyNet');
            const deductionHintEl     = document.getElementById('deductionFormulaHint');
            const sumDeductionEl      = document.getElementById('sumDeduction');
            const sumShareLabelEl     = document.getElementById('sumShareLabel');
            const sumShareEl          = document.getElementById('sumShare');
            const sumPayoutLabelEl    = document.getElementById('sumPayoutLabel');
            const calcFinalPayoutEl   = document.getElementById('calcFinalPayout');

            // Holiday Modal
            const addHolidayBtn       = document.getElementById('addHolidayBtn');
            const recalcDeductionBtn  = document.getElementById('recalcDeductionBtn');
            const holidayModal        = document.getElementById('holidayModal');
            const holidayForm         = document.getElementById('holidayForm');
            const closeHolModalBtn    = document.getElementById('closeHolModalBtn');
            const cancelHolBtn        = document.getElementById('cancelHolBtn');
            const holDateEl           = document.getElementById('holDate');
            const holLabelEl          = document.getElementById('holLabel');

            // Helpers
            function escapeHtml(s) {
                return String(s ?? '').replace(/[&<>"']/g, m => ({
                    '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#039;'
                }[m]));
            }

            function fmtMoney(val) {
                const curr = currencySelectEl.value || '₱';
                const num = Number(val) || 0;
                return curr + num.toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
            }

            function fmtHms(sec) {
                sec = Math.max(0, Math.floor(sec));
                const h = Math.floor(sec / 3600);
                const m = String(Math.floor((sec % 3600) / 60)).padStart(2, '0');
                const s = String(sec % 60).padStart(2, '0');
                return `${h}:${m}:${s}`;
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

            function applyPeriodDates(period) {
                activePeriod = period;
                document.querySelectorAll('#periodPresets .preset-btn').forEach(btn => {
                    btn.classList.toggle('active', btn.dataset.period === period);
                });
                if (period === 'custom') return;

                const ym = refMonthEl.value;
                if (!ym || !/^\d{4}-\d{2}$/.test(ym)) return;
                const [yStr, mStr] = ym.split('-');
                const y = Number(yStr), m = Number(mStr);
                const lastDay = new Date(y, m, 0).getDate();
                const pad = n => String(n).padStart(2, '0');

                if (period === 'first') {
                    dateFromEl.value = `${y}-${pad(m)}-01`;
                    dateToEl.value   = `${y}-${pad(m)}-15`;
                } else if (period === 'second') {
                    dateFromEl.value = `${y}-${pad(m)}-16`;
                    dateToEl.value   = `${y}-${pad(m)}-${pad(lastDay)}`;
                } else if (period === 'full') {
                    dateFromEl.value = `${y}-${pad(m)}-01`;
                    dateToEl.value   = `${y}-${pad(m)}-${pad(lastDay)}`;
                }
            }

            function parseDateTimeUtcSec(dateStr, timeStr) {
                const dm = String(dateStr || '').match(/^(\d{4})-(\d{2})-(\d{2})$/);
                const tm = String(timeStr || '').match(/^(\d{1,2}):(\d{2})(?::(\d{2}))?$/);
                if (!dm || !tm) return null;
                return Math.floor(Date.UTC(
                    Number(dm[1]), Number(dm[2]) - 1, Number(dm[3]),
                    Number(tm[1]), Number(tm[2]), Number(tm[3] || 0)
                ) / 1000);
            }

            function parseSqlDateTimeUtcSec(sqlStr, fallbackDate, fallbackTime) {
                const m = String(sqlStr || '').trim().match(/^(\d{4})-(\d{2})-(\d{2})[ T](\d{1,2}):(\d{2})(?::(\d{2}))?/);
                if (m) {
                    return Math.floor(Date.UTC(
                        Number(m[1]), Number(m[2]) - 1, Number(m[3]),
                        Number(m[4]), Number(m[5]), Number(m[6] || 0)
                    ) / 1000);
                }
                return parseDateTimeUtcSec(fallbackDate, fallbackTime);
            }

            function recomputeOverbreakAndSummary() {
                const allowedBreak  = Math.max(0, Number(allowedBreakEl.value) || 0);
                const breakGrace    = Math.max(0, Number(breakGraceEl.value) || 0);
                const defaultTimeIn = (defaultTimeInEl.value || '').trim();
                const lateGrace     = Math.max(0, Number(lateGraceEl.value) || 0);
                const shiftHours    = Math.max(1, Number(shiftHoursEl.value) || 8);
                const isExemptEmp   = Number(currentEmployee?.is_part_time) === 1 || Number(currentEmployee?.is_flexible_time) === 1;
                const includeLate   = !isExemptEmp && !!(includeLateInDedEl && includeLateInDedEl.checked);

                if (includeLateInDedEl) {
                    includeLateInDedEl.disabled = isExemptEmp;
                    if (isExemptEmp) includeLateInDedEl.checked = false;
                }

                let totalWorkedSec = 0;
                let totalWorkedMin = 0;
                let totalBreakSec  = 0;
                let totalLateMin   = 0;
                let totalOverbreak = 0;

                dtrRows.forEach(row => {
                    if (row.type === 'holiday') {
                        row.late_sec = 0;
                        row.late_min = 0;
                        row.overbreak_min = 0;
                        row.effective_sched_in = '';
                        return;
                    }
                    totalWorkedSec += Number(row.worked_sec) || 0;
                    totalWorkedMin += Number(row.worked_min) || 0;
                    totalBreakSec  += Number(row.break_sec) || 0;

                    // Part-Time & Flexible-Time employees have no late or overbreak deductions;
                    // every day with a Time In counts as 1 full day.
                    if (isExemptEmp) {
                        row.effective_sched_in = '';
                        row.late_sec = 0;
                        row.late_min = 0;
                        row.overbreak_min = 0;
                        return;
                    }

                    // Compute Late Minutes live from schedule (or fallback defaultTimeIn)
                    const isRest = Number(row.is_sched_rest) === 1;
                    const effSched = isRest ? '' : ((row.sched_time_in || '').trim() || defaultTimeIn);
                    row.effective_sched_in = effSched;

                    let lateSec = 0;
                    if (effSched) {
                        const tiSec = parseSqlDateTimeUtcSec(row.time_in_sql, row.work_date, row.time_in);
                        const scSec = parseDateTimeUtcSec(row.work_date, effSched);
                        if (tiSec !== null && scSec !== null) {
                            const diff = tiSec - scSec - (lateGrace * 60);
                            if (diff > 0) lateSec = diff;
                        }
                    }
                    const lateMin = Math.floor(lateSec / 60);
                    row.late_sec = lateSec;
                    row.late_min = lateMin;
                    totalLateMin += lateMin;

                    const bm = Number(row.break_min) || 0;
                    const ob = bm > (allowedBreak + breakGrace) ? (bm - allowedBreak) : 0;
                    row.overbreak_min = ob;
                    totalOverbreak += ob;
                });

                if (!manualDaysWorkOverride) {
                    sumDaysWorkEl.value = String(dtrRows.length);
                }

                const noOfDays   = Math.max(1, Number(sumNoOfDaysEl.value) || 1);
                const daysWork   = Math.max(0, Number(sumDaysWorkEl.value) || 0);
                const rate       = Math.max(0, Number(sumRateEl.value) || 0);
                const perDay     = rate / noOfDays;
                const amount     = perDay * daysWork;
                const perMinRate = Math.round((perDay / (shiftHours * 60)) * 100) / 100;
                const dedMins    = isExemptEmp ? 0 : (includeLate ? (totalOverbreak + totalLateMin) : totalOverbreak);

                if (!manualDeductionOverride) {
                    sumDeductionEl.value = (dedMins * perMinRate).toFixed(2);
                }

                const gross      = Number(sumGrossEl.value) || 0;
                const grossDed   = Number(sumGrossDedEl.value) || 0;
                const mentVal    = gross - grossDed;
                const compNet    = amount - mentVal;
                const deduction  = Math.max(0, Number(sumDeductionEl.value) || 0);
                const share      = Math.max(0, Number(sumShareEl.value) || 0);
                const finalPay   = compNet - deduction - share;

                const curr = currencySelectEl.value || '₱';
                perMinRateBannerEl.textContent = isExemptEmp ? 'No Deductions (Exempt)' : `${curr}${perMinRate.toFixed(2)}/min`;
                obRateHeaderEl.textContent     = isExemptEmp ? 'Overbreak' : `${perMinRate.toFixed(2)}/min`;

                calcPerDayEl.textContent       = fmtMoney(perDay);
                calcAmountEl.textContent       = fmtMoney(amount);
                calcMentEl.textContent         = fmtMoney(mentVal);
                calcCompanyNetEl.textContent   = fmtMoney(compNet);
                deductionHintEl.textContent    = isExemptEmp
                    ? 'Exempt (Part-Time / Flexible — 1 day per Time In)'
                    : (includeLate
                        ? `${totalOverbreak} ob + ${totalLateMin} late = ${dedMins} mins × ${perMinRate.toFixed(2)}/min`
                        : `${totalOverbreak} mins × ${perMinRate.toFixed(2)}/min`);
                calcFinalPayoutEl.textContent  = fmtMoney(finalPay);

                footWorkedHmsEl.textContent    = fmtHms(totalWorkedSec);
                footWorkedMinEl.textContent    = String(totalWorkedMin);
                footBreakHmsEl.textContent     = fmtHms(totalBreakSec);
                footLateMinEl.textContent      = `${totalLateMin}mins`;
                footOverbreakEl.textContent    = `${totalOverbreak}mins`;
                rowCountPillEl.textContent     = `${dtrRows.length} day${dtrRows.length === 1 ? '' : 's'}`;

                renderDtrTable();

                return {
                    no_of_days: noOfDays,
                    days_work: daysWork,
                    rate: rate,
                    per_day: perDay,
                    amount: amount,
                    per_min_rate: perMinRate,
                    total_late_min: totalLateMin,
                    total_overbreak: totalOverbreak,
                    gross: gross,
                    gross_deductions: grossDed,
                    ment_label: sumMentLabelEl.value.trim() || 'Ment 2 PD',
                    company_label: sumCompanyLabelEl.value.trim() || 'NET PAY',
                    deduction: deduction,
                    share_label: sumShareLabelEl.value.trim() || 'Share',
                    share: share,
                    payout_label: sumPayoutLabelEl.value.trim() || 'GCASH',
                    currency: curr,
                };
            }

            function renderDtrTable() {
                if (!dtrRows.length) {
                    dtrTbodyEl.innerHTML = `
                        <tr>
                            <td colspan="14" class="py-10 text-center text-slate-400 text-sm">
                                No attendance logs found in this date range. You can add a Paid Holiday or pick another range.
                            </td>
                        </tr>`;
                    return;
                }

                dtrTbodyEl.innerHTML = dtrRows.map((row, idx) => {
                    const num = idx + 1;
                    if (row.type === 'holiday') {
                        return `
                            <tr class="bg-amber-50/70">
                                <td class="text-center mono font-semibold text-slate-600">${num}</td>
                                <td class="font-medium text-slate-700">${escapeHtml(row.username)}</td>
                                <td class="text-center mono text-slate-700">${escapeHtml(row.work_date)}</td>
                                <td colspan="8" class="text-center font-extrabold tracking-wider text-amber-700 uppercase">
                                    <i class="fa-solid fa-star text-[10px] mr-1.5"></i>${escapeHtml(row.holiday_label || 'HOLIDAY')}
                                </td>
                                <td class="text-center text-slate-300">—</td>
                                <td class="text-center text-slate-300">—</td>
                                <td class="text-center no-print">
                                    <button type="button" data-remove-idx="${idx}" class="text-rose-500 hover:text-rose-700 text-xs px-1" title="Remove row">
                                        <i class="fa-solid fa-xmark"></i>
                                    </button>
                                </td>
                            </tr>`;
                    }

                    const isExemptEmp = Number(currentEmployee?.is_part_time) === 1 || Number(currentEmployee?.is_flexible_time) === 1;
                    const schedTitle = isExemptEmp
                        ? 'Exempt from late/break deductions (Part-Time / Flexible — 1 day per Time In)'
                        : (row.effective_sched_in
                            ? `Sched Time In: ${row.effective_sched_in}`
                            : (Number(row.is_sched_rest) === 1 ? 'Scheduled Rest Day' : 'No schedule set (set Default Time In above)'));

                    const lateHtml = row.late_min > 0
                        ? `<span class="px-2 py-0.5 rounded-md bg-amber-50 text-amber-700 border border-amber-200/70 font-bold mono text-[11px]" title="${escapeHtml(schedTitle)}">${row.late_min}mins</span>`
                        : `<span class="text-slate-300" title="${escapeHtml(schedTitle)}">—</span>`;

                    const obHtml = row.overbreak_min > 0
                        ? `<span class="px-2 py-0.5 rounded-md bg-rose-50 text-rose-600 border border-rose-200/70 font-bold mono text-[11px]">${row.overbreak_min}mins</span>`
                        : `<span class="text-slate-300" title="${isExemptEmp ? 'Exempt from break deductions' : ''}">—</span>`;

                    return `
                        <tr class="hover:bg-slate-50/70 transition-colors">
                            <td class="text-center mono font-semibold text-slate-500">${num}</td>
                            <td class="font-medium text-slate-800">${escapeHtml(row.username)}</td>
                            <td class="text-center mono text-slate-700">${escapeHtml(row.work_date)}</td>
                            <td class="text-center mono text-slate-700">${escapeHtml(row.time_in || '—')}</td>
                            <td class="text-center mono text-slate-500">${escapeHtml(row.break_in || '—')}</td>
                            <td class="text-center mono text-slate-500">${escapeHtml(row.break_out || '—')}</td>
                            <td class="text-center mono text-slate-700">${escapeHtml(row.time_out || '—')}</td>
                            <td class="text-center mono font-semibold text-indigo-600">${escapeHtml(row.worked_hms)}</td>
                            <td class="text-center mono text-slate-700">${row.worked_min}</td>
                            <td class="text-center mono text-slate-600">${escapeHtml(row.break_hms)}</td>
                            <td class="text-center mono text-slate-700">${row.break_min}</td>
                            <td class="text-center">${lateHtml}</td>
                            <td class="text-center">${obHtml}</td>
                            <td class="text-center no-print">
                                <button type="button" data-remove-idx="${idx}" class="text-slate-300 hover:text-rose-600 text-xs px-1" title="Exclude row from DTR">
                                    <i class="fa-solid fa-xmark"></i>
                                </button>
                            </td>
                        </tr>`;
                }).join('');
            }

            async function loadEmployees() {
                try {
                    const res = await fetch(`${API_URL}?action=employees&_t=${Date.now()}`, {
                        credentials: 'same-origin',
                        cache: 'no-store'
                    });
                    const json = await res.json();
                    if (!json.success) throw new Error(json.error || 'Failed to load employees.');

                    employees = json.data.employees || [];
                    if (json.data.tz_name) {
                        tzBadgeEl.innerHTML = `<i class="fa-solid fa-earth-americas text-[10px]"></i> ${escapeHtml(json.data.tz_name)}`;
                    }
                    if (json.data.company_name) {
                        sumCompanyLabelEl.value = json.data.company_name;
                    }

                    employeeSelectEl.innerHTML = '<option value="">— Select an employee —</option>' + employees.map(e => {
                        const dept = e.dept_name ? ` · ${e.dept_name}` : '';
                        const flags = [];
                        if (Number(e.is_part_time) === 1) flags.push('Part-Time');
                        if (Number(e.is_flexible_time) === 1) flags.push('Flexible');
                        if (e.monthly_salary != null) flags.push('Salary set');
                        const tag = flags.length ? ` [${flags.join(', ')}]` : '';
                        return `<option value="${escapeHtml(e.user_id)}">${escapeHtml(e.full_name)} (@${escapeHtml(e.username)})${escapeHtml(dept)}${escapeHtml(tag)}</option>`;
                    }).join('');
                } catch (err) {
                    showToast(err.message, 'error');
                }
            }

            async function generateDtr() {
                const uid = employeeSelectEl.value;
                if (!uid) {
                    showToast('Please select an employee first.', 'error');
                    employeeSelectEl.focus();
                    return;
                }
                if (!dateFromEl.value || !dateToEl.value) {
                    showToast('Please select a valid date range.', 'error');
                    return;
                }

                generateBtn.disabled = true;
                const origHtml = generateBtn.innerHTML;
                generateBtn.innerHTML = '<i class="fa-solid fa-spinner fa-spin text-xs"></i><span>Generating...</span>';

                try {
                    const params = new URLSearchParams({
                        action: 'generate',
                        user_id: uid,
                        date_from: dateFromEl.value,
                        date_to: dateToEl.value,
                        allowed_break: allowedBreakEl.value || '60',
                        break_grace: breakGraceEl.value || '5',
                        late_grace: lateGraceEl.value || '0',
                        shift_hours: shiftHoursEl.value || '8',
                        _t: String(Date.now()),
                    });
                    if (defaultTimeInEl.value) params.set('default_time_in', defaultTimeInEl.value);
                    if (tzSelectEl.value) params.set('tz', tzSelectEl.value);

                    const res = await fetch(`${API_URL}?${params.toString()}`, {
                        credentials: 'same-origin',
                        cache: 'no-store'
                    });
                    const json = await res.json();
                    if (!json.success) throw new Error(json.error || 'Failed to generate DTR.');

                    const data = json.data;
                    currentEmployee = data.employee;
                    currentTzName = data.tz_name || 'Asia/Manila';
                    activeHistoryId = 0;
                    dtrRows = data.rows || [];
                    manualDeductionOverride = false;
                    manualDaysWorkOverride = false;

                    // Populate header
                    const parts = (currentEmployee.full_name || currentEmployee.username).trim().split(/\s+/);
                    sheetEmpInitialsEl.textContent = ((parts[0]?.[0] || '') + (parts[1]?.[0] || parts[0]?.[1] || '')).toUpperCase() || 'U';
                    sheetEmpNameEl.textContent     = currentEmployee.full_name;
                    sheetEmpUsernameEl.textContent = '@' + currentEmployee.username;
                    sheetEmpDeptEl.textContent     = currentEmployee.dept_name ? `· ${currentEmployee.dept_name}` : '';
                    const empBadges = [];
                    if (Number(currentEmployee.is_part_time) === 1) {
                        empBadges.push('<span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-amber-50 text-amber-700 border border-amber-200/80">Part-Time</span>');
                    }
                    if (Number(currentEmployee.is_flexible_time) === 1) {
                        empBadges.push('<span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-sky-50 text-sky-700 border border-sky-200/80">Flexible Time</span>');
                    }
                    if (Number(currentEmployee.is_part_time) === 1 || Number(currentEmployee.is_flexible_time) === 1) {
                        empBadges.push('<span class="px-2 py-0.5 rounded-full text-[10px] font-semibold bg-emerald-50 text-emerald-700 border border-emerald-200/80">No Deductions · 1 Day/Time In</span>');
                    }
                    sheetEmpBadgesEl.innerHTML = empBadges.join('');
                    sheetPeriodLabelEl.textContent = `Period: ${data.date_from} to ${data.date_to} (${data.tz_name})`;
                    tzBadgeEl.innerHTML            = `<i class="fa-solid fa-earth-americas text-[10px]"></i> ${escapeHtml(data.tz_name)}`;

                    // Populate summary defaults
                    const def = data.defaults;
                    sumNoOfDaysEl.value   = String(def.no_of_days);
                    sumDaysWorkEl.value   = String(def.days_work);
                    sumRateEl.value       = Number(def.rate || 0).toFixed(2);
                    sumGrossEl.value      = '0';
                    sumGrossDedEl.value   = '0';
                    sumShareEl.value      = '0';
                    if (def.company_label && !sumCompanyLabelEl.value.trim()) {
                        sumCompanyLabelEl.value = def.company_label;
                    }

                    emptyStateEl.classList.add('hidden');
                    dtrWorkspaceEl.classList.remove('hidden');
                    exportXlsxBtn.disabled = false;
                    exportCsvBtn.disabled  = false;
                    printBtn.disabled      = false;

                    recomputeOverbreakAndSummary();
                    const savedId = await saveDtrToHistory(false, true);
                    if (savedId > 0) {
                        showToast(`DTR generated (${dtrRows.length} rows) and saved to history.`);
                    } else {
                        showToast(`DTR generated (${dtrRows.length} rows).`);
                    }
                } catch (err) {
                    showToast(err.message, 'error');
                } finally {
                    generateBtn.disabled = false;
                    generateBtn.innerHTML = origHtml;
                }
            }

            async function triggerExport(actionName, fallbackExt) {
                if (!currentEmployee) return;
                const summary = recomputeOverbreakAndSummary();
                const payload = {
                    username: currentEmployee.username,
                    date_from: dateFromEl.value,
                    date_to: dateToEl.value,
                    sheet_title: `DTR_${currentEmployee.username}`,
                    rows: dtrRows,
                    summary: summary,
                };

                try {
                    const res = await fetch(`${API_URL}?action=${actionName}`, {
                        method: 'POST',
                        credentials: 'same-origin',
                        headers: { 'Content-Type': 'application/json' },
                        body: JSON.stringify(payload),
                    });

                    const contentType = res.headers.get('Content-Type') || '';
                    if (contentType.includes('application/json')) {
                        const errJson = await res.json();
                        throw new Error(errJson.error || 'Export failed.');
                    }

                    const blob = await res.blob();
                    const url = URL.createObjectURL(blob);
                    const a = document.createElement('a');
                    a.href = url;
                    a.download = `DTR_${currentEmployee.username}_${dateFromEl.value}_to_${dateToEl.value}.${fallbackExt}`;
                    document.body.appendChild(a);
                    a.click();
                    a.remove();
                    setTimeout(() => URL.revokeObjectURL(url), 1000);
                    showToast(`Exported ${fallbackExt.toUpperCase()} file.`);
                } catch (err) {
                    showToast(err.message, 'error');
                }
            }

            // Events
            document.querySelectorAll('#periodPresets .preset-btn').forEach(btn => {
                btn.addEventListener('click', () => applyPeriodDates(btn.dataset.period));
            });

            refMonthEl.addEventListener('change', () => {
                if (activePeriod !== 'custom') applyPeriodDates(activePeriod);
            });

            [dateFromEl, dateToEl].forEach(el => {
                el.addEventListener('change', () => {
                    activePeriod = 'custom';
                    document.querySelectorAll('#periodPresets .preset-btn').forEach(btn => {
                        btn.classList.toggle('active', btn.dataset.period === 'custom');
                    });
                });
            });

            function buildCurrentDtrSnapshotPayload(useExistingId) {
                const summary = recomputeOverbreakAndSummary();
                return {
                    history_id: useExistingId ? activeHistoryId : 0,
                    employee: currentEmployee,
                    date_from: dateFromEl.value,
                    date_to: dateToEl.value,
                    tz_name: currentTzName || tzSelectEl.value || 'Asia/Manila',
                    settings: {
                        allowed_break: allowedBreakEl.value || '60',
                        break_grace: breakGraceEl.value || '5',
                        default_time_in: defaultTimeInEl.value || '',
                        late_grace: lateGraceEl.value || '0',
                        shift_hours: shiftHoursEl.value || '8',
                        currency: currencySelectEl.value || '₱',
                        include_late_in_ded: includeLateInDedEl.checked ? 1 : 0,
                    },
                    rows: dtrRows,
                    summary: summary,
                };
            }

            async function saveDtrToHistory(useExistingId = true, silent = false) {
                if (!currentEmployee || !dateFromEl.value || !dateToEl.value) return 0;
                try {
                    const payload = buildCurrentDtrSnapshotPayload(useExistingId);
                    const res = await fetch(`${API_URL}?action=save_history`, {
                        method: 'POST',
                        credentials: 'same-origin',
                        headers: { 'Content-Type': 'application/json' },
                        body: JSON.stringify(payload),
                    });
                    const json = await res.json();
                    if (!json.success) throw new Error(json.error || 'Failed to save DTR history.');
                    activeHistoryId = Number(json.data.id || 0);
                    if (!silent) {
                        showToast(json.data.updated ? 'Saved changes to DTR history.' : 'DTR saved to history.');
                    }
                    await loadDtrHistory();
                    return activeHistoryId;
                } catch (err) {
                    if (!silent) showToast(err.message, 'error');
                    return 0;
                }
            }

            function fmtHistDate(ymd) {
                if (!ymd || !/^\d{4}-\d{2}-\d{2}$/.test(ymd)) return ymd || '—';
                const [y, m, d] = ymd.split('-').map(Number);
                return new Date(y, m - 1, d).toLocaleDateString('en-US', { month: 'short', day: 'numeric', year: 'numeric' });
            }

            function fmtHistDateTime(dt) {
                if (!dt) return '—';
                const d = new Date(String(dt).replace(' ', 'T'));
                if (isNaN(d.getTime())) return dt;
                return d.toLocaleString('en-US', { month: 'short', day: 'numeric', year: 'numeric', hour: 'numeric', minute: '2-digit' });
            }

            async function loadDtrHistory() {
                if (!historyTableBody) return;
                const q = historySearchInput ? historySearchInput.value.trim() : '';
                const params = new URLSearchParams({ action: 'history_list', q, _t: String(Date.now()) });
                try {
                    const res = await fetch(`${API_URL}?${params.toString()}`, { credentials: 'same-origin', cache: 'no-store' });
                    const json = await res.json();
                    if (!json.success) throw new Error(json.error || 'Failed to load DTR history.');

                    const list = (json.data && json.data.rows) ? json.data.rows : [];
                    if (historyCountBadge) {
                        historyCountBadge.textContent = `${list.length} saved`;
                    }

                    if (list.length === 0) {
                        historyTableBody.innerHTML = `
                            <tr>
                                <td colspan="8" class="px-4 py-10 text-center text-slate-400">
                                    <i class="fa-solid fa-clock-rotate-left text-xl opacity-40 block mb-1.5"></i>
                                    <span class="text-xs sm:text-sm font-medium">No saved DTR history yet.</span>
                                    <span class="block text-[11px] mt-0.5">Generate a DTR above and it will automatically be saved here.</span>
                                </td>
                            </tr>`;
                        return;
                    }

                    historyTableBody.innerHTML = list.map(h => {
                        const cur = h.currency || '₱';
                        const isActiveRow = Number(h.id) === activeHistoryId;
                        const savedTs = h.updated_at || h.created_at;
                        return `
                            <tr class="hover:bg-slate-50/70 dark:hover:bg-slate-800/40 transition-colors ${isActiveRow ? 'bg-indigo-50/40 dark:bg-indigo-950/20' : ''}">
                                <td class="px-4 py-3">
                                    <div class="font-bold text-slate-800 dark:text-slate-100">${escapeHtml(h.employee_name)}</div>
                                    <div class="text-[11px] text-slate-400">
                                        @${escapeHtml(h.username)}${h.dept_name ? ' &middot; ' + escapeHtml(h.dept_name) : ''}
                                    </div>
                                </td>
                                <td class="px-4 py-3 whitespace-nowrap font-medium text-slate-700 dark:text-slate-200">
                                    ${escapeHtml(fmtHistDate(h.date_from))} &rarr; ${escapeHtml(fmtHistDate(h.date_to))}
                                    <div class="text-[10px] text-slate-400">${Number(h.rows_count || 0)} rows</div>
                                </td>
                                <td class="px-4 py-3 text-center mono font-bold text-slate-700 dark:text-slate-200">${Number(h.days_work || 0)}</td>
                                <td class="px-4 py-3 text-center mono text-[11px]">
                                    <span class="text-amber-600 font-semibold">${Number(h.total_late_min || 0)}m</span>
                                    <span class="text-slate-300 mx-0.5">/</span>
                                    <span class="text-rose-600 font-semibold">${Number(h.total_overbreak_min || 0)}m</span>
                                </td>
                                <td class="px-4 py-3 text-right mono font-semibold text-rose-600">${escapeHtml(cur)}${Number(h.deduction || 0).toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 })}</td>
                                <td class="px-4 py-3 text-right mono font-extrabold text-emerald-700 dark:text-emerald-400">${escapeHtml(cur)}${Number(h.net_payout || 0).toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 })}</td>
                                <td class="px-4 py-3 whitespace-nowrap text-[11px] text-slate-500 dark:text-slate-400">
                                    <div>${escapeHtml(fmtHistDateTime(savedTs))}</div>
                                    ${h.generated_by ? `<div class="text-[10px] text-slate-400">by ${escapeHtml(h.generated_by)}</div>` : ''}
                                </td>
                                <td class="px-4 py-3 text-right whitespace-nowrap">
                                    <div class="inline-flex items-center gap-1.5">
                                        <button type="button" data-hist-action="open" data-hist-id="${h.id}"
                                            class="px-2.5 py-1.5 rounded-lg bg-indigo-50 hover:bg-indigo-100 text-indigo-700 border border-indigo-200/70 text-[11px] font-bold inline-flex items-center gap-1 transition"
                                            title="Open saved DTR">
                                            <i class="fa-regular fa-eye"></i> Open
                                        </button>
                                        <a href="${API_URL}?action=history_export_xlsx&id=${encodeURIComponent(h.id)}"
                                            class="px-2.5 py-1.5 rounded-lg bg-emerald-50 hover:bg-emerald-100 text-emerald-700 border border-emerald-200/70 text-[11px] font-bold inline-flex items-center gap-1 transition"
                                            title="Download this DTR as Excel (.xlsx)">
                                            <i class="fa-solid fa-file-excel text-xs"></i> Excel
                                        </a>
                                        <button type="button" data-hist-action="delete" data-hist-id="${h.id}"
                                            class="w-7 h-7 rounded-lg border border-slate-200 dark:border-slate-700 text-slate-400 hover:text-rose-600 hover:border-rose-200 hover:bg-rose-50 inline-flex items-center justify-center transition"
                                            title="Delete saved DTR">
                                            <i class="fa-solid fa-trash text-[11px]"></i>
                                        </button>
                                    </div>
                                </td>
                            </tr>`;
                    }).join('');
                } catch (err) {
                    historyTableBody.innerHTML = `
                        <tr>
                            <td colspan="8" class="px-4 py-8 text-center text-rose-500 font-semibold text-xs">
                                <i class="fa-solid fa-triangle-exclamation mr-1"></i>${escapeHtml(err.message)}
                            </td>
                        </tr>`;
                }
            }

            async function openSavedDtr(historyId, autoExportXlsx = false) {
                try {
                    const res = await fetch(`${API_URL}?action=history_get&id=${encodeURIComponent(historyId)}`, {
                        credentials: 'same-origin',
                        cache: 'no-store'
                    });
                    const json = await res.json();
                    if (!json.success || !json.data || !json.data.snapshot) {
                        throw new Error(json.error || 'Failed to open saved DTR.');
                    }

                    const snap = json.data.snapshot;
                    if (autoExportXlsx) {
                        const empUser = (snap.employee && snap.employee.username) ? snap.employee.username : 'employee';
                        const expPayload = {
                            username: empUser,
                            date_from: snap.date_from,
                            date_to: snap.date_to,
                            sheet_title: `DTR_${empUser}`,
                            rows: snap.rows || [],
                            summary: snap.summary || {},
                        };
                        const expRes = await fetch(`${API_URL}?action=export_xlsx`, {
                            method: 'POST',
                            credentials: 'same-origin',
                            headers: { 'Content-Type': 'application/json' },
                            body: JSON.stringify(expPayload),
                        });
                        const blob = await expRes.blob();
                        const url = URL.createObjectURL(blob);
                        const a = document.createElement('a');
                        a.href = url;
                        a.download = `DTR_${empUser}_${snap.date_from}_to_${snap.date_to}.xlsx`;
                        document.body.appendChild(a);
                        a.click();
                        a.remove();
                        setTimeout(() => URL.revokeObjectURL(url), 1000);
                        showToast('Exported saved DTR to Excel.');
                        return;
                    }

                    activeHistoryId = Number(json.data.id || 0);
                    currentEmployee = snap.employee || null;
                    currentTzName   = snap.tz_name || 'Asia/Manila';
                    dtrRows         = Array.isArray(snap.rows) ? snap.rows : [];

                    if (currentEmployee && currentEmployee.user_id) {
                        employeeSelectEl.value = String(currentEmployee.user_id);
                        employeeSelectEl.dispatchEvent(new Event('change'));
                    }
                    if (snap.date_from) dateFromEl.value = snap.date_from;
                    if (snap.date_to)   dateToEl.value   = snap.date_to;

                    const st = snap.settings || {};
                    if (st.allowed_break !== undefined) allowedBreakEl.value = String(st.allowed_break);
                    if (st.break_grace !== undefined)   breakGraceEl.value   = String(st.break_grace);
                    if (st.default_time_in !== undefined) defaultTimeInEl.value = String(st.default_time_in);
                    if (st.late_grace !== undefined)    lateGraceEl.value    = String(st.late_grace);
                    if (st.shift_hours !== undefined)   shiftHoursEl.value   = String(st.shift_hours);
                    if (st.currency)                    currencySelectEl.value = String(st.currency);
                    if (st.include_late_in_ded !== undefined) includeLateInDedEl.checked = Number(st.include_late_in_ded) === 1;

                    // Header info
                    const empName = (currentEmployee && (currentEmployee.full_name || currentEmployee.username)) || 'Employee';
                    const parts = empName.trim().split(/\s+/);
                    sheetEmpInitialsEl.textContent = ((parts[0]?.[0] || '') + (parts[1]?.[0] || parts[0]?.[1] || '')).toUpperCase() || 'U';
                    sheetEmpNameEl.textContent     = empName;
                    sheetEmpUsernameEl.textContent = '@' + ((currentEmployee && currentEmployee.username) || '');
                    sheetEmpDeptEl.textContent     = (currentEmployee && currentEmployee.dept_name) ? `· ${currentEmployee.dept_name}` : '';
                    const empBadges = [];
                    if (currentEmployee && Number(currentEmployee.is_part_time) === 1) {
                        empBadges.push('<span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-amber-50 text-amber-700 border border-amber-200/80">Part-Time</span>');
                    }
                    if (currentEmployee && Number(currentEmployee.is_flexible_time) === 1) {
                        empBadges.push('<span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-sky-50 text-sky-700 border border-sky-200/80">Flexible Time</span>');
                    }
                    sheetEmpBadgesEl.innerHTML = empBadges.join('');
                    sheetPeriodLabelEl.textContent = `Period: ${snap.date_from} to ${snap.date_to} (${currentTzName}) · Loaded from History #${activeHistoryId}`;
                    tzBadgeEl.innerHTML = `<i class="fa-solid fa-earth-americas text-[10px]"></i> ${escapeHtml(currentTzName)}`;

                    // Restore summary inputs
                    const sum = snap.summary || {};
                    manualDaysWorkOverride  = true;
                    manualDeductionOverride = true;
                    if (sum.no_of_days !== undefined)       sumNoOfDaysEl.value   = String(sum.no_of_days);
                    if (sum.days_work !== undefined)        sumDaysWorkEl.value   = String(sum.days_work);
                    if (sum.rate !== undefined)             sumRateEl.value       = Number(sum.rate || 0).toFixed(2);
                    if (sum.gross !== undefined)            sumGrossEl.value      = String(sum.gross);
                    if (sum.gross_deductions !== undefined) sumGrossDedEl.value   = String(sum.gross_deductions);
                    if (sum.deduction !== undefined)        sumDeductionEl.value  = Number(sum.deduction || 0).toFixed(2);
                    if (sum.share !== undefined)            sumShareEl.value      = String(sum.share);
                    if (sum.company_label)                  sumCompanyLabelEl.value = String(sum.company_label);

                    emptyStateEl.classList.add('hidden');
                    dtrWorkspaceEl.classList.remove('hidden');
                    exportXlsxBtn.disabled = false;
                    exportCsvBtn.disabled  = false;
                    printBtn.disabled      = false;

                    recomputeOverbreakAndSummary();
                    await loadDtrHistory();
                    dtrWorkspaceEl.scrollIntoView({ behavior: 'smooth', block: 'start' });
                    showToast(`Loaded saved DTR for ${empName}.`);
                } catch (err) {
                    showToast(err.message, 'error');
                }
            }

            generateBtn.addEventListener('click', generateDtr);
            if (saveHistoryBtn) {
                saveHistoryBtn.addEventListener('click', () => saveDtrToHistory(true, false));
            }
            if (exportHistoryListXlsxBtn) {
                exportHistoryListXlsxBtn.addEventListener('click', () => {
                    const q = historySearchInput ? historySearchInput.value.trim() : '';
                    const params = new URLSearchParams({ action: 'history_list_export_xlsx' });
                    if (q) params.set('q', q);
                    window.location.href = `${API_URL}?${params.toString()}`;
                });
            }
            if (refreshHistoryBtn) {
                refreshHistoryBtn.addEventListener('click', loadDtrHistory);
            }
            if (historySearchInput) {
                historySearchInput.addEventListener('input', () => {
                    clearTimeout(historySearchTimer);
                    historySearchTimer = setTimeout(loadDtrHistory, 220);
                });
            }
            if (historyTableBody) {
                historyTableBody.addEventListener('click', async (e) => {
                    const btn = e.target.closest('button[data-hist-action]');
                    if (!btn) return;
                    const act = btn.getAttribute('data-hist-action');
                    const id  = Number(btn.getAttribute('data-hist-id') || 0);
                    if (!id) return;

                    if (act === 'open') {
                        await openSavedDtr(id, false);
                    } else if (act === 'xlsx') {
                        await openSavedDtr(id, true);
                    } else if (act === 'delete') {
                        if (!confirm('Delete this saved DTR from history?')) return;
                        try {
                            const res = await fetch(`${API_URL}?action=history_delete`, {
                                method: 'POST',
                                credentials: 'same-origin',
                                headers: { 'Content-Type': 'application/json' },
                                body: JSON.stringify({ id }),
                            });
                            const json = await res.json();
                            if (!json.success) throw new Error(json.error || 'Failed to delete saved DTR.');
                            if (activeHistoryId === id) activeHistoryId = 0;
                            showToast('Saved DTR deleted from history.');
                            await loadDtrHistory();
                        } catch (err) {
                            showToast(err.message, 'error');
                        }
                    }
                });
            }
            exportXlsxBtn.addEventListener('click', () => triggerExport('export_xlsx', 'xlsx'));
            exportCsvBtn.addEventListener('click', () => triggerExport('export_csv', 'csv'));
            printBtn.addEventListener('click', () => window.print());

            // Live recalculation on input changes
            [allowedBreakEl, breakGraceEl, defaultTimeInEl, lateGraceEl, shiftHoursEl, currencySelectEl, includeLateInDedEl, sumNoOfDaysEl, sumRateEl, sumGrossEl, sumGrossDedEl, sumShareEl].forEach(el => {
                el.addEventListener('input', () => {
                    if (currentEmployee) recomputeOverbreakAndSummary();
                });
                el.addEventListener('change', () => {
                    if (currentEmployee) recomputeOverbreakAndSummary();
                });
            });

            sumDaysWorkEl.addEventListener('input', () => {
                manualDaysWorkOverride = true;
                if (currentEmployee) recomputeOverbreakAndSummary();
            });

            sumDeductionEl.addEventListener('input', () => {
                manualDeductionOverride = true;
                if (currentEmployee) recomputeOverbreakAndSummary();
            });

            recalcDeductionBtn.addEventListener('click', () => {
                manualDeductionOverride = false;
                manualDaysWorkOverride = false;
                if (currentEmployee) {
                    recomputeOverbreakAndSummary();
                    showToast('Reset Days Work & Deduction to automatic calculation.', 'info');
                }
            });

            // Remove row from DTR table
            dtrTbodyEl.addEventListener('click', (e) => {
                const btn = e.target.closest('button[data-remove-idx]');
                if (!btn) return;
                const idx = Number(btn.dataset.removeIdx);
                if (idx >= 0 && idx < dtrRows.length) {
                    dtrRows.splice(idx, 1);
                    recomputeOverbreakAndSummary();
                }
            });

            // Add Paid Holiday Modal
            addHolidayBtn.addEventListener('click', () => {
                holDateEl.value = dateToEl.value || new Date().toISOString().slice(0, 10);
                holLabelEl.value = '';
                holidayModal.classList.remove('hidden');
                setTimeout(() => holLabelEl.focus(), 50);
            });

            function closeHolidayModal() {
                holidayModal.classList.add('hidden');
            }
            closeHolModalBtn.addEventListener('click', closeHolidayModal);
            cancelHolBtn.addEventListener('click', closeHolidayModal);
            holidayModal.addEventListener('click', (e) => {
                if (e.target === holidayModal) closeHolidayModal();
            });

            holidayForm.addEventListener('submit', (e) => {
                e.preventDefault();
                if (!currentEmployee) return;
                const hDate = holDateEl.value;
                const hName = holLabelEl.value.trim().toUpperCase();
                if (!hDate || !hName) return;

                dtrRows.push({
                    type: 'holiday',
                    attendance_id: 0,
                    username: currentEmployee.username,
                    work_date: hDate,
                    time_in: '',
                    break_in: '',
                    break_out: '',
                    time_out: '',
                    worked_sec: 0,
                    worked_hms: '',
                    worked_min: 0,
                    break_sec: 0,
                    break_hms: '',
                    break_min: 0,
                    late_sec: 0,
                    late_min: 0,
                    sched_time_in: '',
                    is_sched_rest: 0,
                    time_in_sql: '',
                    overbreak_min: 0,
                    holiday_label: hName,
                });

                closeHolidayModal();
                recomputeOverbreakAndSummary();
                showToast(`Added "${hName}" to DTR.`);
            });

            // Init default month & period
            (async function init() {
                if (typeof window.enhanceSearchableSelect === 'function') {
                    window.enhanceSearchableSelect(employeeSelectEl, {
                        placeholder: '— Select an employee —',
                        searchPlaceholder: 'Search by name, @username, or department...',
                        emptyText: 'No matching employee found.'
                    });
                }
                const now = new Date();
                const y = now.getFullYear();
                const m = String(now.getMonth() + 1).padStart(2, '0');
                refMonthEl.value = `${y}-${m}`;
                applyPeriodDates(now.getDate() <= 15 ? 'first' : 'second');
                await Promise.all([loadEmployees(), loadDtrHistory()]);
            })();
        })();
    </script>
</body>

</html>
