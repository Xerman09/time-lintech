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
    <title>Import Attendance · WorkSync</title>
    <?php app_favicon(); ?>

    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css" />

    <style>
        body { font-family: 'Outfit', sans-serif; }
        .main-body { max-height: calc(100vh - 4rem); overflow-y: auto; overflow-x: hidden; }
        .card {
            background: #ffffff;
            border: 1px solid rgba(226, 232, 240, 0.9);
            border-radius: 1rem;
            box-shadow: 0 1px 3px rgba(15, 23, 42, 0.04);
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
            box-shadow: 0 4px 12px rgba(79, 70, 229, 0.22);
        }
        .btn-primary:hover:not(:disabled) {
            box-shadow: 0 6px 18px rgba(79, 70, 229, 0.34);
            transform: translateY(-1px);
        }
        .dropzone {
            border: 1.5px dashed #cbd5e1;
            border-radius: 0.9rem;
            background: linear-gradient(180deg, #f8fafc 0%, #ffffff 100%);
            transition: border-color 0.2s ease, background 0.2s ease, box-shadow 0.2s ease;
        }
        .dropzone:hover {
            border-color: #818cf8;
            background: #f5f7ff;
        }
        .dark .dropzone {
            border-color: #334155;
            background: rgba(30, 41, 59, 0.45);
        }
        .dark .dropzone:hover {
            border-color: #6366f1;
            background: rgba(49, 46, 129, 0.25);
        }
        .dropzone.drag-over {
            border-color: #4f46e5;
            background: rgba(79, 70, 229, 0.08);
            box-shadow: 0 0 0 4px rgba(79, 70, 229, 0.12);
        }
        .filter-tab {
            padding: 0.35rem 0.8rem;
            border-radius: 0.55rem;
            font-size: 0.75rem;
            font-weight: 600;
            background: #f1f5f9;
            color: #475569;
            border: 1px solid #e2e8f0;
            transition: all 0.15s;
        }
        .dark .filter-tab {
            background: #1e293b;
            color: #cbd5e1;
            border-color: #334155;
        }
        .filter-tab.active {
            background: #4f46e5;
            color: #ffffff;
            border-color: #4f46e5;
        }
        .preview-table th {
            font-size: 11px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.03em;
            white-space: nowrap;
            padding: 0.65rem 0.75rem;
        }
        .preview-table td {
            padding: 0.6rem 0.75rem;
            font-size: 12.5px;
            white-space: nowrap;
        }
    </style>
</head>

<body class="bg-slate-50 text-slate-800 antialiased">
    <div class="min-h-screen w-full flex">
        <?php sidebar('import_attendance'); ?>
        <div class="flex-1 flex flex-col min-w-0">
            <?php navbar(); ?>

            <main class="flex-1 main-body min-w-0">
                <div class="mx-auto w-full max-w-[1360px] px-4 sm:px-6 py-6 space-y-5">

                    <!-- Page Header -->
                    <div class="flex flex-col xl:flex-row xl:items-center justify-between gap-4">
                        <div class="flex items-start sm:items-center gap-3.5 min-w-0">
                            <div class="w-11 h-11 rounded-2xl bg-indigo-50 dark:bg-indigo-950/60 border border-indigo-200/70 dark:border-indigo-800/60 text-indigo-600 dark:text-indigo-400 flex items-center justify-center text-lg shadow-xs shrink-0">
                                <i class="fa-solid fa-file-import"></i>
                            </div>
                            <div class="min-w-0">
                                <div class="flex items-center gap-2.5 flex-wrap">
                                    <h1 class="text-2xl font-bold text-slate-900 dark:text-white tracking-tight">Import Attendance</h1>
                                    <span id="tzBadge" class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-xs font-semibold bg-indigo-50 dark:bg-indigo-950/60 text-indigo-700 dark:text-indigo-300 border border-indigo-200/70 dark:border-indigo-800/60">
                                        <i class="fa-solid fa-earth-americas text-[10px]"></i> —
                                    </span>
                                </div>
                                <p class="text-xs sm:text-sm text-slate-500 dark:text-slate-400 mt-0.5">
                                    Bulk upload employee attendance logs from Excel (.xlsx) or CSV (.csv) with full validation preview before saving.
                                </p>
                            </div>
                        </div>

                        <div class="flex flex-wrap items-center gap-2 shrink-0">
                            <a href="../api/import_attendance.php?action=template_xlsx"
                                class="px-3.5 py-2 rounded-xl text-xs sm:text-sm font-bold bg-emerald-600 hover:bg-emerald-700 text-white shadow-xs inline-flex items-center gap-2 transition-all">
                                <i class="fa-solid fa-file-excel"></i>
                                <span>Excel Template (.xlsx)</span>
                            </a>
                            <a href="../api/import_attendance.php?action=template_csv"
                                class="px-3.5 py-2 rounded-xl text-xs sm:text-sm font-semibold bg-white dark:bg-slate-800 hover:bg-slate-50 dark:hover:bg-slate-700 text-slate-700 dark:text-slate-200 border border-slate-200 dark:border-slate-700 shadow-2xs inline-flex items-center gap-2 transition-all">
                                <i class="fa-solid fa-file-csv text-teal-600 dark:text-teal-400"></i>
                                <span>CSV Template</span>
                            </a>
                        </div>
                    </div>

                    <!-- Compact Workflow Strip -->
                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-2.5">
                        <div class="card px-3.5 py-2.5 flex items-center gap-3">
                            <span class="w-6 h-6 rounded-full bg-emerald-100 dark:bg-emerald-950/70 text-emerald-700 dark:text-emerald-300 text-xs font-extrabold inline-flex items-center justify-center shrink-0">1</span>
                            <div class="min-w-0">
                                <div class="text-xs font-bold text-slate-800 dark:text-slate-100 truncate">Download Template</div>
                                <div class="text-[11px] text-slate-400 truncate">Fill in employee punches &amp; dates</div>
                            </div>
                        </div>
                        <div class="card px-3.5 py-2.5 flex items-center gap-3">
                            <span class="w-6 h-6 rounded-full bg-indigo-100 dark:bg-indigo-950/70 text-indigo-700 dark:text-indigo-300 text-xs font-extrabold inline-flex items-center justify-center shrink-0">2</span>
                            <div class="min-w-0">
                                <div class="text-xs font-bold text-slate-800 dark:text-slate-100 truncate">Upload &amp; Validate</div>
                                <div class="text-[11px] text-slate-400 truncate">Check rows for errors or duplicates</div>
                            </div>
                        </div>
                        <div class="card px-3.5 py-2.5 flex items-center gap-3">
                            <span class="w-6 h-6 rounded-full bg-slate-100 dark:bg-slate-800 text-slate-600 dark:text-slate-300 text-xs font-extrabold inline-flex items-center justify-center shrink-0">3</span>
                            <div class="min-w-0">
                                <div class="text-xs font-bold text-slate-800 dark:text-slate-100 truncate">Confirm Import</div>
                                <div class="text-[11px] text-slate-400 truncate">Save verified logs to attendance</div>
                            </div>
                        </div>
                    </div>

                    <!-- Upload & Template Guide -->
                    <div class="grid grid-cols-1 xl:grid-cols-12 gap-5 items-start">

                        <!-- Upload Card -->
                        <section class="xl:col-span-7 min-w-0 card p-5 sm:p-6 space-y-5">
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <div class="flex items-center gap-2.5">
                                    <span class="w-7 h-7 rounded-lg bg-indigo-600 text-white text-xs font-bold inline-flex items-center justify-center shadow-xs">
                                        <i class="fa-solid fa-cloud-arrow-up text-[11px]"></i>
                                    </span>
                                    <div>
                                        <h2 class="text-base font-bold text-slate-800 dark:text-white leading-tight">Upload Attendance File</h2>
                                        <p class="text-[11px] text-slate-400">Up to 2,000 rows per upload</p>
                                    </div>
                                </div>
                                <div class="flex items-center gap-1.5">
                                    <span class="px-2 py-0.5 rounded-md text-[11px] font-semibold bg-slate-100 dark:bg-slate-800 text-slate-600 dark:text-slate-300">.xlsx</span>
                                    <span class="px-2 py-0.5 rounded-md text-[11px] font-semibold bg-slate-100 dark:bg-slate-800 text-slate-600 dark:text-slate-300">.csv</span>
                                    <span class="px-2 py-0.5 rounded-md text-[11px] font-semibold bg-slate-100 dark:bg-slate-800 text-slate-500 dark:text-slate-400">Max 5 MB</span>
                                </div>
                            </div>

                            <!-- Drag & Drop Zone -->
                            <div id="dropzone" class="dropzone px-5 py-8 text-center cursor-pointer select-none">
                                <input type="file" id="fileInput" accept=".xlsx,.csv" class="hidden" />
                                <div id="dropzoneEmpty" class="space-y-2.5">
                                    <div class="w-12 h-12 mx-auto rounded-2xl bg-indigo-50 dark:bg-indigo-950/60 text-indigo-600 dark:text-indigo-400 border border-indigo-100 dark:border-indigo-800/60 flex items-center justify-center text-xl">
                                        <i class="fa-solid fa-cloud-arrow-up"></i>
                                    </div>
                                    <div class="text-sm font-semibold text-slate-700 dark:text-slate-200">
                                        Drag &amp; drop your file here, or <span class="text-indigo-600 dark:text-indigo-400 underline underline-offset-2">browse files</span>
                                    </div>
                                    <p class="text-xs text-slate-400 max-w-md mx-auto">
                                        Use the standard Excel or CSV template so all columns map automatically.
                                    </p>
                                </div>

                                <div id="dropzoneSelected" class="hidden flex items-center justify-between gap-3 bg-white dark:bg-slate-800/90 border border-slate-200 dark:border-slate-700 rounded-xl px-4 py-3 text-left shadow-2xs">
                                    <div class="flex items-center gap-3 min-w-0">
                                        <div class="w-10 h-10 rounded-xl bg-emerald-50 dark:bg-emerald-950/60 text-emerald-600 dark:text-emerald-400 border border-emerald-200/70 dark:border-emerald-800/60 flex items-center justify-center shrink-0">
                                            <i id="selectedFileIcon" class="fa-solid fa-file-excel text-lg"></i>
                                        </div>
                                        <div class="min-w-0">
                                            <div id="selectedFileName" class="text-sm font-bold text-slate-800 dark:text-white truncate">—</div>
                                            <div id="selectedFileSize" class="text-xs text-slate-400 mono">—</div>
                                        </div>
                                    </div>
                                    <button type="button" id="clearFileBtn"
                                        class="px-2.5 py-1.5 rounded-lg text-xs font-semibold text-rose-600 hover:bg-rose-50 dark:hover:bg-rose-950/50 transition-colors shrink-0">
                                        <i class="fa-solid fa-xmark mr-1"></i>Remove
                                    </button>
                                </div>
                            </div>

                            <!-- Import Options & Action Row -->
                            <div class="pt-1 space-y-3 sm:space-y-0 sm:grid sm:grid-cols-12 sm:gap-3 sm:items-end">
                                <div class="sm:col-span-7 min-w-0">
                                    <label for="duplicateMode" class="block text-[11px] font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400 mb-1.5">
                                        Duplicate Record Handling
                                    </label>
                                    <select id="duplicateMode" class="input text-sm font-medium">
                                        <option value="skip" selected>Skip existing records (keep database untouched)</option>
                                        <option value="overwrite">Overwrite existing records with uploaded times</option>
                                    </select>
                                </div>
                                <div class="sm:col-span-5">
                                    <button type="button" id="previewBtn" disabled
                                        class="btn-primary w-full py-2.5 px-4 rounded-xl text-sm font-bold inline-flex items-center justify-center gap-2 transition-all disabled:opacity-45 disabled:cursor-not-allowed">
                                        <i class="fa-solid fa-magnifying-glass-chart text-xs"></i>
                                        <span>Validate &amp; Preview</span>
                                    </button>
                                </div>
                            </div>
                        </section>

                        <!-- Template Format Guide Card -->
                        <section class="xl:col-span-5 min-w-0 card p-5 sm:p-6 space-y-4">
                            <div class="flex items-center justify-between gap-2">
                                <div class="flex items-center gap-2.5 min-w-0">
                                    <span class="w-7 h-7 rounded-lg bg-emerald-600 text-white text-xs font-bold inline-flex items-center justify-center shrink-0">
                                        <i class="fa-solid fa-list-check text-[11px]"></i>
                                    </span>
                                    <div class="min-w-0">
                                        <h2 class="text-base font-bold text-slate-800 dark:text-white leading-tight truncate">Template Columns</h2>
                                        <p class="text-[11px] text-slate-400">Expected column structure</p>
                                    </div>
                                </div>
                                <button type="button" id="toggleEmpDirBtn"
                                    class="px-2.5 py-1.5 rounded-lg bg-indigo-50 dark:bg-indigo-950/60 hover:bg-indigo-100 dark:hover:bg-indigo-900/60 text-xs font-semibold text-indigo-700 dark:text-indigo-300 inline-flex items-center gap-1.5 transition shrink-0">
                                    <i class="fa-solid fa-users text-[11px]"></i>
                                    <span id="empCountLabel">Employees</span>
                                </button>
                            </div>

                            <div class="divide-y divide-slate-100 dark:divide-slate-800 rounded-xl border border-slate-200/80 dark:border-slate-700/80 overflow-hidden bg-slate-50/40 dark:bg-slate-800/30">
                                <div class="px-3.5 py-2.5 flex items-center justify-between gap-3">
                                    <div class="min-w-0">
                                        <div class="text-xs font-bold text-slate-800 dark:text-slate-100 flex items-center gap-1.5">
                                            <span>Username</span>
                                            <span class="px-1.5 py-0.5 rounded bg-rose-50 dark:bg-rose-950/60 text-rose-600 dark:text-rose-400 font-bold text-[10px]">Required</span>
                                        </div>
                                        <div class="text-[11px] text-slate-500 dark:text-slate-400">Username, User ID, or Email</div>
                                    </div>
                                    <span class="mono text-[11px] text-slate-500 dark:text-slate-400 shrink-0">jdoe</span>
                                </div>
                                <div class="px-3.5 py-2.5 flex items-center justify-between gap-3">
                                    <div class="min-w-0">
                                        <div class="text-xs font-bold text-slate-800 dark:text-slate-100 flex items-center gap-1.5">
                                            <span>Work Date</span>
                                            <span class="px-1.5 py-0.5 rounded bg-rose-50 dark:bg-rose-950/60 text-rose-600 dark:text-rose-400 font-bold text-[10px]">Required</span>
                                        </div>
                                        <div class="text-[11px] text-slate-500 dark:text-slate-400">ISO date format</div>
                                    </div>
                                    <span class="mono text-[11px] text-slate-500 dark:text-slate-400 shrink-0">2026-12-01</span>
                                </div>
                                <div class="px-3.5 py-2.5 flex items-center justify-between gap-3">
                                    <div class="min-w-0">
                                        <div class="text-xs font-bold text-slate-800 dark:text-slate-100 flex items-center gap-1.5">
                                            <span>Time In</span>
                                            <span class="px-1.5 py-0.5 rounded bg-rose-50 dark:bg-rose-950/60 text-rose-600 dark:text-rose-400 font-bold text-[10px]">Required</span>
                                        </div>
                                        <div class="text-[11px] text-slate-500 dark:text-slate-400">24-hour time</div>
                                    </div>
                                    <span class="mono text-[11px] text-slate-500 dark:text-slate-400 shrink-0">09:00</span>
                                </div>
                                <div class="px-3.5 py-2.5 flex items-center justify-between gap-3">
                                    <div class="min-w-0">
                                        <div class="text-xs font-semibold text-slate-700 dark:text-slate-200 flex items-center gap-1.5">
                                            <span>Break In / Out</span>
                                            <span class="px-1.5 py-0.5 rounded bg-slate-100 dark:bg-slate-800 text-slate-500 dark:text-slate-400 font-semibold text-[10px]">Optional</span>
                                        </div>
                                        <div class="text-[11px] text-slate-500 dark:text-slate-400">Break start &amp; end</div>
                                    </div>
                                    <span class="mono text-[11px] text-slate-500 dark:text-slate-400 shrink-0">12:00 / 13:00</span>
                                </div>
                                <div class="px-3.5 py-2.5 flex items-center justify-between gap-3">
                                    <div class="min-w-0">
                                        <div class="text-xs font-semibold text-slate-700 dark:text-slate-200 flex items-center gap-1.5">
                                            <span>Time Out</span>
                                            <span class="px-1.5 py-0.5 rounded bg-slate-100 dark:bg-slate-800 text-slate-500 dark:text-slate-400 font-semibold text-[10px]">Optional</span>
                                        </div>
                                        <div class="text-[11px] text-slate-500 dark:text-slate-400">Auto-rolls overnight shifts</div>
                                    </div>
                                    <span class="mono text-[11px] text-slate-500 dark:text-slate-400 shrink-0">18:00</span>
                                </div>
                                <div class="px-3.5 py-2.5 flex items-center justify-between gap-3">
                                    <div class="min-w-0">
                                        <div class="text-xs font-semibold text-slate-700 dark:text-slate-200 flex items-center gap-1.5">
                                            <span>Location / Notes</span>
                                            <span class="px-1.5 py-0.5 rounded bg-slate-100 dark:bg-slate-800 text-slate-500 dark:text-slate-400 font-semibold text-[10px]">Optional</span>
                                        </div>
                                        <div class="text-[11px] text-slate-500 dark:text-slate-400">Site label or remark</div>
                                    </div>
                                    <span class="text-[11px] text-slate-500 dark:text-slate-400 shrink-0">Office HQ</span>
                                </div>
                            </div>

                            <div class="rounded-xl bg-indigo-50/70 dark:bg-indigo-950/40 border border-indigo-100 dark:border-indigo-900/60 px-3.5 py-2.5 text-xs text-indigo-700 dark:text-indigo-300 flex items-start gap-2">
                                <i class="fa-solid fa-circle-info mt-0.5 shrink-0"></i>
                                <span>
                                    The <strong>Excel (.xlsx) template</strong> includes a second sheet (<strong>Instructions &amp; Employees</strong>) pre-filled with all employee usernames in this branch.
                                </span>
                            </div>
                        </section>
                    </div>

                    <!-- Import Completed Result Banner -->
                    <section id="resultBanner" class="hidden card p-5 border-emerald-200 bg-emerald-50/50">
                        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                            <div class="flex items-start gap-3">
                                <div class="w-10 h-10 rounded-xl bg-emerald-600 text-white flex items-center justify-center text-lg shrink-0">
                                    <i class="fa-solid fa-circle-check"></i>
                                </div>
                                <div>
                                    <h3 class="text-base font-bold text-slate-800">Attendance Import Completed</h3>
                                    <p id="resultSummaryText" class="text-sm text-slate-600 mt-0.5">—</p>
                                </div>
                            </div>
                            <div class="flex flex-wrap items-center gap-2 shrink-0">
                                <a href="attendance_report_days.php"
                                    class="px-3.5 py-2 rounded-xl text-xs font-bold bg-white hover:bg-slate-50 text-slate-700 border border-slate-200 inline-flex items-center gap-1.5">
                                    <i class="fa-solid fa-chart-column text-indigo-600"></i>
                                    <span>View Attendance Report</span>
                                </a>
                                <a href="dtr_generator.php"
                                    class="px-3.5 py-2 rounded-xl text-xs font-bold bg-indigo-600 hover:bg-indigo-700 text-white inline-flex items-center gap-1.5">
                                    <i class="fa-solid fa-file-excel"></i>
                                    <span>Open DTR Generator</span>
                                </a>
                            </div>
                        </div>
                    </section>

                    <!-- Step 2: Validation Preview Section -->
                    <section id="previewSection" class="hidden space-y-4">

                        <!-- KPI Summary Cards -->
                        <div class="grid grid-cols-2 sm:grid-cols-5 gap-3">
                            <div class="card p-3.5">
                                <div class="text-[11px] font-bold uppercase tracking-wider text-slate-400">Total Rows</div>
                                <div id="kpiTotal" class="text-2xl font-extrabold text-slate-800 mono mt-1">0</div>
                            </div>
                            <div class="card p-3.5">
                                <div class="text-[11px] font-bold uppercase tracking-wider text-emerald-600">Ready to Insert</div>
                                <div id="kpiInsert" class="text-2xl font-extrabold text-emerald-600 mono mt-1">0</div>
                            </div>
                            <div class="card p-3.5">
                                <div class="text-[11px] font-bold uppercase tracking-wider text-amber-600">Will Overwrite</div>
                                <div id="kpiUpdate" class="text-2xl font-extrabold text-amber-600 mono mt-1">0</div>
                            </div>
                            <div class="card p-3.5">
                                <div class="text-[11px] font-bold uppercase tracking-wider text-slate-500">Will Skip</div>
                                <div id="kpiSkip" class="text-2xl font-extrabold text-slate-500 mono mt-1">0</div>
                            </div>
                            <div class="card p-3.5">
                                <div class="text-[11px] font-bold uppercase tracking-wider text-rose-600">Errors</div>
                                <div id="kpiError" class="text-2xl font-extrabold text-rose-600 mono mt-1">0</div>
                            </div>
                        </div>

                        <!-- Preview Table Card -->
                        <div class="card overflow-hidden">
                            <div class="px-5 py-3.5 border-b border-slate-100 flex flex-col md:flex-row md:items-center justify-between gap-3">
                                <div class="flex flex-wrap items-center gap-2">
                                    <span class="w-6 h-6 rounded-full bg-indigo-600 text-white text-xs font-bold inline-flex items-center justify-center">2</span>
                                    <h2 class="text-base font-bold text-slate-800 mr-2">Validation Preview</h2>
                                    <div class="flex flex-wrap items-center gap-1.5" id="statusFilterTabs">
                                        <button type="button" class="filter-tab active" data-filter="all">All</button>
                                        <button type="button" class="filter-tab" data-filter="ready">Ready</button>
                                        <button type="button" class="filter-tab" data-filter="skip">Skipped</button>
                                        <button type="button" class="filter-tab" data-filter="error">Errors</button>
                                    </div>
                                </div>

                                <div class="flex flex-wrap items-center gap-2">
                                    <button type="button" id="resetPreviewBtn"
                                        class="px-3.5 py-2 rounded-xl text-xs font-semibold bg-slate-100 hover:bg-slate-200 text-slate-700 border border-slate-200 inline-flex items-center gap-1.5 transition-colors">
                                        <i class="fa-solid fa-rotate-left"></i>
                                        <span>Clear</span>
                                    </button>
                                    <button type="button" id="commitImportBtn" disabled
                                        class="btn-primary px-4 py-2 rounded-xl text-xs sm:text-sm font-bold inline-flex items-center gap-2 transition-all disabled:opacity-40 disabled:cursor-not-allowed">
                                        <i class="fa-solid fa-check-double"></i>
                                        <span id="commitBtnLabel">Import Valid Rows</span>
                                    </button>
                                </div>
                            </div>

                            <div class="overflow-x-auto">
                                <table class="min-w-full preview-table">
                                    <thead>
                                        <tr class="bg-slate-50 text-slate-500 border-b border-slate-200/80 text-left">
                                            <th class="text-center">Row</th>
                                            <th>Status</th>
                                            <th>Employee</th>
                                            <th>Work Date</th>
                                            <th class="text-center">Time In</th>
                                            <th class="text-center">Break In</th>
                                            <th class="text-center">Break Out</th>
                                            <th class="text-center">Time Out</th>
                                            <th class="text-center">Worked</th>
                                            <th>Message / Notes</th>
                                        </tr>
                                    </thead>
                                    <tbody id="previewTbody" class="divide-y divide-slate-100"></tbody>
                                </table>
                            </div>
                        </div>
                    </section>

                </div>
            </main>
        </div>
    </div>

    <!-- Branch Employee Directory Modal -->
    <div id="empDirModal" class="fixed inset-0 z-50 hidden bg-slate-900/60 backdrop-blur-sm flex items-center justify-center p-4">
        <div class="bg-white dark:bg-slate-900 rounded-2xl shadow-2xl border border-slate-200 dark:border-slate-700 max-w-2xl w-full max-h-[82vh] flex flex-col overflow-hidden">
            <div class="px-5 py-4 border-b border-slate-100 dark:border-slate-800 flex items-center justify-between">
                <div class="flex items-center gap-2.5">
                    <span class="w-8 h-8 rounded-xl bg-indigo-50 text-indigo-600 border border-indigo-200 flex items-center justify-center">
                        <i class="fa-solid fa-users"></i>
                    </span>
                    <div>
                        <h3 class="text-base font-bold text-slate-800">Branch Employee Usernames</h3>
                        <p class="text-xs text-slate-500">Click any username to copy it for your import sheet.</p>
                    </div>
                </div>
                <button type="button" id="closeEmpDirBtn" class="text-slate-400 hover:text-slate-600 text-xl leading-none px-1">&times;</button>
            </div>
            <div class="px-5 py-3 border-b border-slate-100 dark:border-slate-800">
                <input type="text" id="empDirSearch" class="input text-sm" placeholder="Search by name, username, user ID, or department..." />
            </div>
            <div class="flex-1 overflow-y-auto">
                <table class="min-w-full text-xs">
                    <thead class="sticky top-0 bg-slate-50 dark:bg-slate-800 text-slate-500 border-b border-slate-200 dark:border-slate-700 text-left">
                        <tr>
                            <th class="px-4 py-2.5 font-bold">Username</th>
                            <th class="px-4 py-2.5 font-bold">Employee Name</th>
                            <th class="px-4 py-2.5 font-bold">User ID</th>
                            <th class="px-4 py-2.5 font-bold">Department</th>
                        </tr>
                    </thead>
                    <tbody id="empDirTbody" class="divide-y divide-slate-100 dark:divide-slate-800"></tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- Toast Container -->
    <div id="toastContainer" class="fixed bottom-5 right-5 z-[60] flex flex-col gap-2 max-w-sm"></div>

    <?= script_list() ?>

    <script>
        (function () {
            const API_URL = '../api/import_attendance.php';

            let selectedFile = null;
            let previewData = null;
            let activeFilter = 'all';
            let branchEmployees = [];

            // DOM
            const tzBadgeEl         = document.getElementById('tzBadge');
            const empCountLabelEl   = document.getElementById('empCountLabel');
            const dropzoneEl        = document.getElementById('dropzone');
            const fileInputEl       = document.getElementById('fileInput');
            const dropzoneEmptyEl   = document.getElementById('dropzoneEmpty');
            const dropzoneSelEl     = document.getElementById('dropzoneSelected');
            const selectedIconEl    = document.getElementById('selectedFileIcon');
            const selectedNameEl    = document.getElementById('selectedFileName');
            const selectedSizeEl    = document.getElementById('selectedFileSize');
            const clearFileBtn      = document.getElementById('clearFileBtn');
            const duplicateModeEl   = document.getElementById('duplicateMode');
            const previewBtn        = document.getElementById('previewBtn');

            const resultBannerEl    = document.getElementById('resultBanner');
            const resultSummaryEl   = document.getElementById('resultSummaryText');
            const previewSectionEl  = document.getElementById('previewSection');
            const kpiTotalEl        = document.getElementById('kpiTotal');
            const kpiInsertEl       = document.getElementById('kpiInsert');
            const kpiUpdateEl       = document.getElementById('kpiUpdate');
            const kpiSkipEl         = document.getElementById('kpiSkip');
            const kpiErrorEl        = document.getElementById('kpiError');
            const previewTbodyEl    = document.getElementById('previewTbody');
            const resetPreviewBtn   = document.getElementById('resetPreviewBtn');
            const commitImportBtn   = document.getElementById('commitImportBtn');
            const commitBtnLabelEl  = document.getElementById('commitBtnLabel');

            const toggleEmpDirBtn   = document.getElementById('toggleEmpDirBtn');
            const empDirModal       = document.getElementById('empDirModal');
            const closeEmpDirBtn    = document.getElementById('closeEmpDirBtn');
            const empDirSearchEl    = document.getElementById('empDirSearch');
            const empDirTbodyEl     = document.getElementById('empDirTbody');

            function escapeHtml(s) {
                return String(s ?? '').replace(/[&<>"']/g, m => ({
                    '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#039;'
                }[m]));
            }

            function fmtBytes(bytes) {
                if (bytes < 1024) return bytes + ' B';
                if (bytes < 1024 * 1024) return (bytes / 1024).toFixed(1) + ' KB';
                return (bytes / (1024 * 1024)).toFixed(2) + ' MB';
            }

            function fmtWorkDate(ymd) {
                if (!/^\d{4}-\d{2}-\d{2}$/.test(String(ymd || ''))) return ymd || '—';
                const [y, m, d] = ymd.split('-').map(Number);
                const dt = new Date(y, m - 1, d);
                return dt.toLocaleDateString('en-US', { month: 'short', day: '2-digit', year: 'numeric' });
            }

            function fmtTimeCell(dtStr, workDate) {
                if (!dtStr) return '<span class="text-slate-300">—</span>';
                const parts = String(dtStr).split(' ');
                if (parts.length === 2) {
                    const nextDayTag = (workDate && parts[0] !== workDate)
                        ? ' <span class="text-[10px] font-bold text-indigo-500">(+1d)</span>'
                        : '';
                    return `<span class="mono">${escapeHtml(parts[1])}</span>${nextDayTag}`;
                }
                return `<span class="mono">${escapeHtml(dtStr)}</span>`;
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
                }, 3200);
            }

            function setSelectedFile(file) {
                if (!file) {
                    selectedFile = null;
                    fileInputEl.value = '';
                    dropzoneEmptyEl.classList.remove('hidden');
                    dropzoneSelEl.classList.add('hidden');
                    previewBtn.disabled = true;
                    return;
                }

                const ext = (file.name.split('.').pop() || '').toLowerCase();
                if (ext !== 'xlsx' && ext !== 'csv') {
                    showToast('Please select an .xlsx or .csv file.', 'error');
                    return;
                }
                if (file.size > 5 * 1024 * 1024) {
                    showToast('File exceeds the 5 MB limit.', 'error');
                    return;
                }

                selectedFile = file;
                selectedNameEl.textContent = file.name;
                selectedSizeEl.textContent = fmtBytes(file.size) + ' · ' + ext.toUpperCase();
                selectedIconEl.className = ext === 'csv' ? 'fa-solid fa-file-csv text-lg' : 'fa-solid fa-file-excel text-lg';
                dropzoneEmptyEl.classList.add('hidden');
                dropzoneSelEl.classList.remove('hidden');
                previewBtn.disabled = false;
                resultBannerEl.classList.add('hidden');
            }

            function statusBadge(status) {
                if (status === 'insert') {
                    return '<span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[11px] font-bold bg-emerald-50 text-emerald-700 border border-emerald-200/70"><i class="fa-solid fa-plus text-[9px]"></i> New</span>';
                }
                if (status === 'update') {
                    return '<span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[11px] font-bold bg-amber-50 text-amber-700 border border-amber-200/70"><i class="fa-solid fa-pen text-[9px]"></i> Overwrite</span>';
                }
                if (status === 'skip') {
                    return '<span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[11px] font-bold bg-slate-100 text-slate-600 border border-slate-200"><i class="fa-solid fa-forward text-[9px]"></i> Skip</span>';
                }
                return '<span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[11px] font-bold bg-rose-50 text-rose-700 border border-rose-200/70"><i class="fa-solid fa-triangle-exclamation text-[9px]"></i> Error</span>';
            }

            function renderPreviewTable() {
                if (!previewData || !Array.isArray(previewData.rows)) return;

                const filtered = previewData.rows.filter(r => {
                    if (activeFilter === 'all') return true;
                    if (activeFilter === 'ready') return r.status === 'insert' || r.status === 'update';
                    return r.status === activeFilter;
                });

                if (!filtered.length) {
                    previewTbodyEl.innerHTML = `
                        <tr>
                            <td colspan="10" class="py-10 text-center text-slate-400 text-sm">
                                No rows match this filter.
                            </td>
                        </tr>`;
                    return;
                }

                previewTbodyEl.innerHTML = filtered.map(r => {
                    const rowBg = r.status === 'error' ? 'bg-rose-50/40' : '';
                    const empCell = r.full_name
                        ? `<div class="font-semibold text-slate-800">${escapeHtml(r.full_name)}</div><div class="text-[11px] text-indigo-600 font-medium">@${escapeHtml(r.username)}</div>`
                        : `<div class="font-semibold text-rose-600">${escapeHtml(r.employee_key || '—')}</div>`;
                    const msgColor = r.status === 'error'
                        ? 'text-rose-600 font-semibold'
                        : (r.status === 'update' ? 'text-amber-700 font-medium' : 'text-slate-500');
                    const locNote = r.time_in_address ? `<div class="text-[11px] text-slate-400 truncate max-w-[240px]" title="${escapeHtml(r.time_in_address)}"><i class="fa-solid fa-location-dot text-[10px] mr-1"></i>${escapeHtml(r.time_in_address)}</div>` : '';

                    return `
                        <tr class="hover:bg-slate-50/70 transition-colors ${rowBg}">
                            <td class="text-center mono font-semibold text-slate-400">#${r.row_num}</td>
                            <td>${statusBadge(r.status)}</td>
                            <td>${empCell}</td>
                            <td class="font-medium text-slate-700">${escapeHtml(fmtWorkDate(r.work_date))}</td>
                            <td class="text-center">${fmtTimeCell(r.time_in, r.work_date)}</td>
                            <td class="text-center">${fmtTimeCell(r.break_in, r.work_date)}</td>
                            <td class="text-center">${fmtTimeCell(r.break_out, r.work_date)}</td>
                            <td class="text-center">${fmtTimeCell(r.time_out, r.work_date)}</td>
                            <td class="text-center mono font-semibold text-indigo-600">${escapeHtml(r.worked_hms || '00:00:00')}</td>
                            <td class="whitespace-normal max-w-xs">
                                <div class="text-xs ${msgColor}">${escapeHtml(r.message)}</div>
                                ${locNote}
                            </td>
                        </tr>`;
                }).join('');
            }

            async function runPreview() {
                if (!selectedFile) return;

                previewBtn.disabled = true;
                const origHtml = previewBtn.innerHTML;
                previewBtn.innerHTML = '<i class="fa-solid fa-spinner fa-spin text-xs"></i><span>Validating...</span>';

                try {
                    const fd = new FormData();
                    fd.append('file', selectedFile);
                    fd.append('duplicate_mode', duplicateModeEl.value);

                    const res = await fetch(`${API_URL}?action=preview&_t=${Date.now()}`, {
                        method: 'POST',
                        credentials: 'same-origin',
                        body: fd,
                    });
                    const json = await res.json();
                    if (!json.success) throw new Error(json.error || 'Failed to parse attendance file.');

                    previewData = json.data;
                    const s = previewData.summary;

                    kpiTotalEl.textContent  = String(s.total_rows);
                    kpiInsertEl.textContent = String(s.ready_insert);
                    kpiUpdateEl.textContent = String(s.ready_update);
                    kpiSkipEl.textContent   = String(s.skipped);
                    kpiErrorEl.textContent  = String(s.errors);

                    const actionable = s.ready_insert + s.ready_update;
                    commitImportBtn.disabled = actionable <= 0;
                    commitBtnLabelEl.textContent = actionable > 0
                        ? `Import ${actionable} Record${actionable === 1 ? '' : 's'}`
                        : 'No Valid Rows to Import';

                    activeFilter = 'all';
                    document.querySelectorAll('#statusFilterTabs .filter-tab').forEach(b => {
                        b.classList.toggle('active', b.dataset.filter === 'all');
                    });

                    resultBannerEl.classList.add('hidden');
                    previewSectionEl.classList.remove('hidden');
                    renderPreviewTable();

                    showToast(`Validated ${s.total_rows} row(s): ${actionable} ready, ${s.errors} error(s).`, s.errors > 0 ? 'info' : 'success');
                } catch (err) {
                    showToast(err.message, 'error');
                } finally {
                    previewBtn.disabled = !selectedFile;
                    previewBtn.innerHTML = origHtml;
                }
            }

            async function commitImport() {
                if (!previewData || !Array.isArray(previewData.rows)) return;
                const rowsToCommit = previewData.rows.filter(r => r.status === 'insert' || r.status === 'update');
                if (!rowsToCommit.length) {
                    showToast('There are no valid rows to import.', 'error');
                    return;
                }

                commitImportBtn.disabled = true;
                const origHtml = commitImportBtn.innerHTML;
                commitImportBtn.innerHTML = '<i class="fa-solid fa-spinner fa-spin text-xs"></i><span>Importing...</span>';

                try {
                    const res = await fetch(`${API_URL}?action=commit&_t=${Date.now()}`, {
                        method: 'POST',
                        credentials: 'same-origin',
                        headers: { 'Content-Type': 'application/json' },
                        body: JSON.stringify({
                            duplicate_mode: previewData.duplicate_mode,
                            rows: rowsToCommit,
                        }),
                    });
                    const json = await res.json();
                    if (!json.success) throw new Error(json.error || 'Import commit failed.');

                    const d = json.data;
                    resultSummaryEl.textContent =
                        `Inserted ${d.inserted} new record(s), updated ${d.updated} existing record(s), skipped ${d.skipped}, and encountered ${d.errors} error(s).`;
                    resultBannerEl.classList.remove('hidden');
                    previewSectionEl.classList.add('hidden');
                    previewData = null;
                    setSelectedFile(null);

                    showToast(`Successfully imported ${d.inserted + d.updated} attendance record(s)!`);
                } catch (err) {
                    showToast(err.message, 'error');
                    commitImportBtn.disabled = false;
                } finally {
                    commitImportBtn.innerHTML = origHtml;
                }
            }

            function renderEmployeeDirectory() {
                const q = (empDirSearchEl.value || '').trim().toLowerCase();
                const list = branchEmployees.filter(e => {
                    if (!q) return true;
                    return (
                        (e.username || '').toLowerCase().includes(q) ||
                        (e.full_name || '').toLowerCase().includes(q) ||
                        (e.user_id || '').toLowerCase().includes(q) ||
                        (e.dept_name || '').toLowerCase().includes(q)
                    );
                });

                if (!list.length) {
                    empDirTbodyEl.innerHTML = '<tr><td colspan="4" class="px-4 py-8 text-center text-slate-400">No matching employees found.</td></tr>';
                    return;
                }

                empDirTbodyEl.innerHTML = list.map(e => `
                    <tr class="hover:bg-slate-50 dark:hover:bg-slate-800/70 transition-colors">
                        <td class="px-4 py-2.5">
                            <button type="button" data-copy-user="${escapeHtml(e.username)}"
                                class="inline-flex items-center gap-1.5 px-2 py-0.5 rounded-md bg-indigo-50 text-indigo-700 hover:bg-indigo-100 font-bold mono text-[11px]"
                                title="Click to copy username">
                                <span>${escapeHtml(e.username)}</span>
                                <i class="fa-regular fa-copy text-[10px]"></i>
                            </button>
                        </td>
                        <td class="px-4 py-2.5 font-semibold text-slate-800">${escapeHtml(e.full_name)}</td>
                        <td class="px-4 py-2.5 mono text-slate-500">${escapeHtml(e.user_id)}</td>
                        <td class="px-4 py-2.5 text-slate-500">${escapeHtml(e.dept_name || '—')}</td>
                    </tr>
                `).join('');
            }

            async function loadMeta() {
                try {
                    const res = await fetch(`${API_URL}?action=meta&_t=${Date.now()}`, {
                        credentials: 'same-origin',
                        cache: 'no-store',
                    });
                    const json = await res.json();
                    if (!json.success) return;
                    const d = json.data;
                    tzBadgeEl.innerHTML = `<i class="fa-solid fa-earth-americas text-[10px]"></i> ${escapeHtml(d.tz_name)}`;
                    branchEmployees = d.employees || [];
                    empCountLabelEl.textContent = `View ${d.employee_count} Employee${d.employee_count === 1 ? '' : 's'}`;
                } catch (e) {}
            }

            // Events
            dropzoneEl.addEventListener('click', (e) => {
                if (e.target.closest('#clearFileBtn')) return;
                fileInputEl.click();
            });
            fileInputEl.addEventListener('change', () => {
                if (fileInputEl.files && fileInputEl.files[0]) {
                    setSelectedFile(fileInputEl.files[0]);
                }
            });
            dropzoneEl.addEventListener('dragover', (e) => {
                e.preventDefault();
                dropzoneEl.classList.add('drag-over');
            });
            dropzoneEl.addEventListener('dragleave', () => dropzoneEl.classList.remove('drag-over'));
            dropzoneEl.addEventListener('drop', (e) => {
                e.preventDefault();
                dropzoneEl.classList.remove('drag-over');
                if (e.dataTransfer.files && e.dataTransfer.files[0]) {
                    setSelectedFile(e.dataTransfer.files[0]);
                }
            });

            clearFileBtn.addEventListener('click', (e) => {
                e.stopPropagation();
                setSelectedFile(null);
            });

            previewBtn.addEventListener('click', runPreview);
            commitImportBtn.addEventListener('click', commitImport);

            resetPreviewBtn.addEventListener('click', () => {
                previewData = null;
                previewSectionEl.classList.add('hidden');
                setSelectedFile(null);
            });

            duplicateModeEl.addEventListener('change', () => {
                if (selectedFile && previewData) {
                    runPreview();
                }
            });

            document.querySelectorAll('#statusFilterTabs .filter-tab').forEach(btn => {
                btn.addEventListener('click', () => {
                    activeFilter = btn.dataset.filter;
                    document.querySelectorAll('#statusFilterTabs .filter-tab').forEach(b => {
                        b.classList.toggle('active', b.dataset.filter === activeFilter);
                    });
                    renderPreviewTable();
                });
            });

            // Employee Directory Modal
            toggleEmpDirBtn.addEventListener('click', () => {
                empDirSearchEl.value = '';
                renderEmployeeDirectory();
                empDirModal.classList.remove('hidden');
                setTimeout(() => empDirSearchEl.focus(), 50);
            });
            closeEmpDirBtn.addEventListener('click', () => empDirModal.classList.add('hidden'));
            empDirModal.addEventListener('click', (e) => {
                if (e.target === empDirModal) empDirModal.classList.add('hidden');
            });
            empDirSearchEl.addEventListener('input', renderEmployeeDirectory);
            empDirTbodyEl.addEventListener('click', (e) => {
                const btn = e.target.closest('button[data-copy-user]');
                if (!btn) return;
                const u = btn.dataset.copyUser || '';
                if (navigator.clipboard && u) {
                    navigator.clipboard.writeText(u).then(() => showToast(`Copied "${u}" to clipboard.`, 'info'));
                }
            });

            loadMeta();
        })();
    </script>
</body>

</html>
