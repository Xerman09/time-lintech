<?php
$parent = '../';
require_once $parent . 'modules/auth.php';
include_once $parent . 'modules/function.php';
include_once $parent . 'assets/modules/nav_bar.php';
include_once $parent . 'assets/modules/sidebar.php';
include_once $parent . 'assets/modules/link_list.php';
include_once $parent . 'assets/modules/script_list.php';
require_login();

if (!can_access_edit_attendance('all')) {
    header('Location: shifts.php');
    exit;
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <title>Edit Employee's Attendance · WorkSync</title>
    <?php app_favicon(); ?>

    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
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

        .dark .preset-btn {
            background: #1e293b;
            color: #cbd5e1;
            border-color: #334155;
        }

        .preset-btn:hover {
            background: #e2e8f0;
            color: #1e293b;
        }

        .dark .preset-btn:hover {
            background: #334155;
            color: #ffffff;
        }

        .preset-btn.active {
            background: #4f46e5;
            color: #ffffff;
            border-color: #4f46e5;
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

        .toast-enter {
            animation: toastSlideIn 0.25s ease-out forwards;
        }

        @keyframes toastSlideIn {
            from { opacity: 0; transform: translateY(12px); }
            to { opacity: 1; transform: translateY(0); }
        }
    </style>
</head>

<body class="bg-slate-50 dark:bg-slate-950 text-slate-800 dark:text-slate-100 transition-colors duration-200">
    <div class="min-h-screen w-full flex">
        <?php sidebar(''); ?>
        <div class="flex-1 flex flex-col min-w-0">
            <?php navbar(); ?>

            <main class="flex-1 main-body">
                <div class="mx-auto max-w-7xl px-4 sm:px-6 py-6 space-y-5">

                    <!-- Page Header -->
                    <div class="flex flex-col md:flex-row md:items-center justify-between gap-4">
                        <div>
                            <div class="flex items-center gap-2.5 flex-wrap">
                                <span class="w-9 h-9 rounded-xl bg-indigo-50 dark:bg-indigo-950/60 text-indigo-600 dark:text-indigo-400 border border-indigo-100 dark:border-indigo-900 flex items-center justify-center">
                                    <i class="fa-solid fa-users-gear"></i>
                                </span>
                                <h1 class="text-xl sm:text-2xl font-bold tracking-tight text-slate-900 dark:text-white">Edit Employee's Attendance</h1>
                                <span class="px-2.5 py-0.5 rounded-full text-[11px] font-semibold bg-amber-50 dark:bg-amber-950/50 text-amber-700 dark:text-amber-300 border border-amber-200/80 dark:border-amber-800">
                                    Direct Link
                                </span>
                            </div>
                            <p class="text-xs sm:text-sm text-slate-500 dark:text-slate-400 mt-1">
                                Select any employee to view, edit, add, or delete Time In, Break, and Time Out records.
                                <span id="tzBadge" class="ml-1 font-medium text-indigo-600 dark:text-indigo-400"></span>
                            </p>
                        </div>

                        <div class="flex flex-wrap items-center gap-2">
                            <button type="button" id="copyLinkBtn"
                                class="inline-flex items-center gap-2 px-3.5 py-2.5 rounded-xl text-xs sm:text-sm font-semibold border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-slate-700 dark:text-slate-200 hover:bg-slate-50 dark:hover:bg-slate-800 transition-all">
                                <i class="fa-solid fa-link text-slate-400"></i>
                                <span>Copy Link</span>
                            </button>
                            <button type="button" id="addRecordBtn"
                                class="btn-primary inline-flex items-center gap-2 px-4 py-2.5 rounded-xl text-xs sm:text-sm font-semibold transition-all">
                                <i class="fa-solid fa-plus"></i>
                                <span>Add Employee Attendance</span>
                            </button>
                        </div>
                    </div>

                    <!-- Filters Card -->
                    <section class="card p-4 sm:p-5 space-y-4">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <div class="flex flex-wrap items-center gap-1.5" id="datePresets">
                                <span class="text-xs font-semibold text-slate-400 uppercase tracking-wider mr-1">Quick Range:</span>
                                <button type="button" class="preset-btn" data-preset="today">Today</button>
                                <button type="button" class="preset-btn" data-preset="yesterday">Yesterday</button>
                                <button type="button" class="preset-btn active" data-preset="7d">Last 7 Days</button>
                                <button type="button" class="preset-btn" data-preset="this_month">This Month</button>
                                <button type="button" class="preset-btn" data-preset="last_month">Last Month</button>
                            </div>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-12 gap-3 items-end">
                            <div class="lg:col-span-2">
                                <label for="dateFrom" class="block text-xs font-semibold text-slate-500 dark:text-slate-400 mb-1">Date From</label>
                                <input type="date" id="dateFrom" class="input text-sm" />
                            </div>
                            <div class="lg:col-span-2">
                                <label for="dateTo" class="block text-xs font-semibold text-slate-500 dark:text-slate-400 mb-1">Date To</label>
                                <input type="date" id="dateTo" class="input text-sm" />
                            </div>
                            <div class="lg:col-span-3">
                                <label for="employeeFilter" class="block text-xs font-semibold text-slate-500 dark:text-slate-400 mb-1">Employee</label>
                                <select id="employeeFilter" class="input text-sm">
                                    <option value="">All Employees</option>
                                </select>
                            </div>
                            <div class="lg:col-span-3">
                                <label for="searchInput" class="block text-xs font-semibold text-slate-500 dark:text-slate-400 mb-1">Search Employee</label>
                                <div class="relative">
                                    <input type="text" id="searchInput" class="input text-sm pl-9" placeholder="Name, username, dept..." />
                                    <i class="fa-solid fa-magnifying-glass absolute left-3 top-1/2 -translate-y-1/2 text-slate-400 text-xs"></i>
                                </div>
                            </div>
                            <div class="lg:col-span-2 flex items-center gap-2">
                                <button type="button" id="applyBtn"
                                    class="btn-primary flex-1 inline-flex items-center justify-center gap-1.5 px-3.5 py-2.5 rounded-xl text-sm font-semibold transition-all">
                                    <i class="fa-solid fa-filter text-xs"></i>
                                    <span>Filter</span>
                                </button>
                                <button type="button" id="resetBtn" title="Reset filters"
                                    class="px-3 py-2.5 rounded-xl text-sm font-semibold border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 text-slate-600 dark:text-slate-300 hover:bg-slate-100 dark:hover:bg-slate-700 transition-colors">
                                    <i class="fa-solid fa-rotate-left"></i>
                                </button>
                            </div>
                        </div>
                    </section>

                    <!-- Summary Metrics -->
                    <section class="grid grid-cols-2 lg:grid-cols-4 gap-3 sm:gap-4">
                        <div class="card p-4">
                            <div class="text-xs font-semibold text-slate-400 uppercase tracking-wider">Total Records</div>
                            <div id="statTotal" class="text-2xl font-bold text-slate-900 dark:text-white mt-1 mono">0</div>
                        </div>
                        <div class="card p-4">
                            <div class="text-xs font-semibold text-slate-400 uppercase tracking-wider">Completed (Page)</div>
                            <div id="statCompleted" class="text-2xl font-bold text-emerald-600 dark:text-emerald-400 mt-1 mono">0</div>
                        </div>
                        <div class="card p-4">
                            <div class="text-xs font-semibold text-slate-400 uppercase tracking-wider">Incomplete (Page)</div>
                            <div id="statIncomplete" class="text-2xl font-bold text-amber-600 dark:text-amber-400 mt-1 mono">0</div>
                        </div>
                        <div class="card p-4">
                            <div class="text-xs font-semibold text-slate-400 uppercase tracking-wider">Worked Hours (Page)</div>
                            <div id="statWorked" class="text-2xl font-bold text-indigo-600 dark:text-indigo-400 mt-1 mono">00:00:00</div>
                        </div>
                    </section>

                    <!-- Attendance Records Table -->
                    <section class="card overflow-hidden">
                        <div class="px-5 py-3.5 border-b border-slate-100 dark:border-slate-800 flex flex-wrap items-center justify-between gap-2">
                            <div class="flex items-center gap-2">
                                <h2 class="font-bold text-sm text-slate-800 dark:text-slate-100">Employee Attendance Logs</h2>
                                <span id="rangeLabel" class="text-xs text-slate-400"></span>
                            </div>
                            <div class="flex items-center gap-2 text-xs text-slate-500 dark:text-slate-400">
                                <label for="pageSize">Rows:</label>
                                <select id="pageSize" class="input !w-auto !py-1 !px-2 text-xs">
                                    <option value="25">25</option>
                                    <option value="50">50</option>
                                    <option value="100">100</option>
                                </select>
                            </div>
                        </div>

                        <div class="overflow-x-auto">
                            <table class="min-w-full text-sm">
                                <thead>
                                    <tr class="text-left text-[11px] uppercase tracking-wider font-bold text-slate-500 dark:text-slate-400 bg-slate-50/80 dark:bg-slate-800/60 border-b border-slate-100 dark:border-slate-800">
                                        <th class="py-3 px-4 whitespace-nowrap">Work Date</th>
                                        <th class="py-3 px-4">Employee</th>
                                        <th class="py-3 px-4 whitespace-nowrap">Time In</th>
                                        <th class="py-3 px-4 whitespace-nowrap">Break In</th>
                                        <th class="py-3 px-4 whitespace-nowrap">Break Out</th>
                                        <th class="py-3 px-4 whitespace-nowrap">Time Out</th>
                                        <th class="py-3 px-4 whitespace-nowrap">Worked</th>
                                        <th class="py-3 px-4 whitespace-nowrap">Status</th>
                                        <th class="py-3 px-4 text-right whitespace-nowrap">Actions</th>
                                    </tr>
                                </thead>
                                <tbody id="tableBody" class="divide-y divide-slate-100 dark:divide-slate-800/80">
                                    <tr>
                                        <td colspan="9" class="py-12 text-center text-slate-400 text-sm">
                                            <i class="fa-solid fa-spinner fa-spin mr-2"></i>Loading attendance records...
                                        </td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>

                        <!-- Pagination Footer -->
                        <div class="px-5 py-3.5 border-t border-slate-100 dark:border-slate-800 flex flex-wrap items-center justify-between gap-3 bg-slate-50/40 dark:bg-slate-900/40">
                            <div id="pageInfo" class="text-xs text-slate-500 dark:text-slate-400">—</div>
                            <div class="flex items-center gap-2">
                                <button type="button" id="prevPageBtn"
                                    class="px-3 py-1.5 rounded-lg text-xs font-semibold border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-800 text-slate-700 dark:text-slate-200 hover:bg-slate-50 dark:hover:bg-slate-700 disabled:opacity-40 disabled:cursor-not-allowed">
                                    <i class="fa-solid fa-chevron-left mr-1"></i>Prev
                                </button>
                                <button type="button" id="nextPageBtn"
                                    class="px-3 py-1.5 rounded-lg text-xs font-semibold border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-800 text-slate-700 dark:text-slate-200 hover:bg-slate-50 dark:hover:bg-slate-700 disabled:opacity-40 disabled:cursor-not-allowed">
                                    Next<i class="fa-solid fa-chevron-right ml-1"></i>
                                </button>
                            </div>
                        </div>
                    </section>
                </div>
            </main>
        </div>
    </div>

    <!-- Edit / Add Attendance Modal -->
    <div id="editModal" class="fixed inset-0 z-50 hidden bg-slate-900/60 backdrop-blur-sm flex items-center justify-center p-3 sm:p-4 overflow-y-auto">
        <div class="bg-white dark:bg-slate-900 rounded-2xl shadow-2xl border border-slate-200 dark:border-slate-800 max-w-2xl w-full overflow-hidden my-auto">
            <!-- Modal Header -->
            <div class="px-5 py-4 border-b border-slate-100 dark:border-slate-800 flex items-center justify-between bg-slate-50/80 dark:bg-slate-800/40">
                <div class="flex items-center gap-2.5">
                    <span class="w-8 h-8 rounded-xl bg-indigo-100 dark:bg-indigo-950 text-indigo-600 dark:text-indigo-400 flex items-center justify-center text-sm">
                        <i class="fa-solid fa-clock"></i>
                    </span>
                    <div>
                        <h3 id="modalTitle" class="text-base font-bold text-slate-900 dark:text-white">Edit Employee Attendance</h3>
                        <p id="modalSubtitle" class="text-xs text-slate-500 dark:text-slate-400">Modify punch timestamps and save changes.</p>
                    </div>
                </div>
                <button type="button" id="modalCloseBtn" class="w-8 h-8 rounded-lg text-slate-400 hover:text-slate-600 dark:hover:text-slate-200 hover:bg-slate-100 dark:hover:bg-slate-800 flex items-center justify-center transition-colors">
                    <i class="fa-solid fa-xmark text-lg"></i>
                </button>
            </div>

            <!-- Modal Form -->
            <form id="editForm" class="p-5 space-y-4">
                <input type="hidden" id="editId" value="" />

                <!-- Error Banner -->
                <div id="modalError" class="hidden p-3 rounded-xl bg-rose-50 dark:bg-rose-950/50 border border-rose-200 dark:border-rose-900 text-rose-700 dark:text-rose-300 text-xs font-medium flex items-start gap-2">
                    <i class="fa-solid fa-circle-exclamation mt-0.5"></i>
                    <span id="modalErrorText"></span>
                </div>

                <!-- Employee & Work Date -->
                <div class="grid grid-cols-1 sm:grid-cols-12 gap-3">
                    <div class="sm:col-span-7">
                        <label for="editUserId" class="block text-xs font-semibold text-slate-600 dark:text-slate-300 mb-1">Employee <span class="text-rose-500">*</span></label>
                        <select id="editUserId" class="input text-sm" required>
                            <option value="">Select employee...</option>
                        </select>
                    </div>
                    <div class="sm:col-span-5">
                        <label for="editWorkDate" class="block text-xs font-semibold text-slate-600 dark:text-slate-300 mb-1">Work Date <span class="text-rose-500">*</span></label>
                        <input type="date" id="editWorkDate" class="input text-sm" required />
                    </div>
                </div>

                <!-- Quick Shift Presets -->
                <div class="flex flex-wrap items-center gap-1.5 pt-1">
                    <span class="text-[11px] font-semibold text-slate-400 uppercase tracking-wider mr-1">Quick Fill:</span>
                    <button type="button" class="shift-preset px-2.5 py-1 rounded-lg text-xs font-medium bg-slate-100 dark:bg-slate-800 hover:bg-indigo-50 dark:hover:bg-indigo-950 text-slate-600 dark:text-slate-300 hover:text-indigo-700 dark:hover:text-indigo-300 border border-slate-200 dark:border-slate-700 transition-colors"
                        data-in="08:00" data-bin="12:00" data-bout="13:00" data-out="17:00">
                        8:00 AM – 5:00 PM
                    </button>
                    <button type="button" class="shift-preset px-2.5 py-1 rounded-lg text-xs font-medium bg-slate-100 dark:bg-slate-800 hover:bg-indigo-50 dark:hover:bg-indigo-950 text-slate-600 dark:text-slate-300 hover:text-indigo-700 dark:hover:text-indigo-300 border border-slate-200 dark:border-slate-700 transition-colors"
                        data-in="09:00" data-bin="12:00" data-bout="13:00" data-out="18:00">
                        9:00 AM – 6:00 PM
                    </button>
                    <button type="button" id="clearAllTimesBtn"
                        class="px-2.5 py-1 rounded-lg text-xs font-medium bg-rose-50 dark:bg-rose-950/40 hover:bg-rose-100 dark:hover:bg-rose-900/50 text-rose-600 dark:text-rose-400 border border-rose-200/80 dark:border-rose-900 transition-colors ml-auto">
                        Clear All Times
                    </button>
                </div>

                <!-- Timestamps Grid -->
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5">
                    <div>
                        <div class="flex items-center justify-between mb-1">
                            <label for="editTimeIn" class="text-xs font-semibold text-slate-600 dark:text-slate-300">
                                <i class="fa-solid fa-right-to-bracket text-emerald-500 mr-1"></i>Time In
                            </label>
                            <button type="button" class="clear-field text-[11px] font-semibold text-slate-400 hover:text-rose-500" data-target="editTimeIn">Clear</button>
                        </div>
                        <input type="datetime-local" step="60" id="editTimeIn" class="input text-sm mono" />
                    </div>

                    <div>
                        <div class="flex items-center justify-between mb-1">
                            <label for="editTimeOut" class="text-xs font-semibold text-slate-600 dark:text-slate-300">
                                <i class="fa-solid fa-right-from-bracket text-indigo-500 mr-1"></i>Time Out
                            </label>
                            <button type="button" class="clear-field text-[11px] font-semibold text-slate-400 hover:text-rose-500" data-target="editTimeOut">Clear</button>
                        </div>
                        <input type="datetime-local" step="60" id="editTimeOut" class="input text-sm mono" />
                    </div>

                    <div>
                        <div class="flex items-center justify-between mb-1">
                            <label for="editBreakIn" class="text-xs font-semibold text-slate-600 dark:text-slate-300">
                                <i class="fa-solid fa-mug-hot text-amber-500 mr-1"></i>Break In
                            </label>
                            <button type="button" class="clear-field text-[11px] font-semibold text-slate-400 hover:text-rose-500" data-target="editBreakIn">Clear</button>
                        </div>
                        <input type="datetime-local" step="60" id="editBreakIn" class="input text-sm mono" />
                    </div>

                    <div>
                        <div class="flex items-center justify-between mb-1">
                            <label for="editBreakOut" class="text-xs font-semibold text-slate-600 dark:text-slate-300">
                                <i class="fa-solid fa-play text-teal-500 mr-1"></i>Break Out
                            </label>
                            <button type="button" class="clear-field text-[11px] font-semibold text-slate-400 hover:text-rose-500" data-target="editBreakOut">Clear</button>
                        </div>
                        <input type="datetime-local" step="60" id="editBreakOut" class="input text-sm mono" />
                    </div>
                </div>

                <!-- Live Duration Preview -->
                <div class="p-3.5 rounded-xl bg-slate-50 dark:bg-slate-800/70 border border-slate-200/80 dark:border-slate-700 flex flex-wrap items-center justify-between gap-3">
                    <div class="flex items-center gap-4">
                        <div>
                            <div class="text-[11px] font-semibold uppercase tracking-wider text-slate-400">Computed Worked</div>
                            <div id="previewWorked" class="text-lg font-bold text-indigo-600 dark:text-indigo-400 mono">00:00:00</div>
                        </div>
                        <div class="w-px h-8 bg-slate-200 dark:bg-slate-700"></div>
                        <div>
                            <div class="text-[11px] font-semibold uppercase tracking-wider text-slate-400">Break Duration</div>
                            <div id="previewBreak" class="text-lg font-bold text-amber-600 dark:text-amber-400 mono">00:00:00</div>
                        </div>
                    </div>
                    <div id="previewNote" class="text-xs text-slate-500 dark:text-slate-400">Supports overnight shifts across dates.</div>
                </div>

                <!-- Optional Location / Note -->
                <div>
                    <label for="editAddress" class="block text-xs font-semibold text-slate-600 dark:text-slate-300 mb-1">
                        Location / Remarks <span class="text-slate-400 font-normal">(optional)</span>
                    </label>
                    <input type="text" id="editAddress" maxlength="500" class="input text-sm" placeholder="e.g. Manual adjustment, Office HQ..." />
                </div>

                <!-- Modal Footer -->
                <div class="flex items-center justify-end gap-2 pt-3 border-t border-slate-100 dark:border-slate-800">
                    <button type="button" id="modalCancelBtn"
                        class="px-4 py-2 rounded-xl text-sm font-semibold border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-800 text-slate-700 dark:text-slate-200 hover:bg-slate-50 dark:hover:bg-slate-700 transition-colors">
                        Cancel
                    </button>
                    <button type="submit" id="modalSaveBtn"
                        class="btn-primary inline-flex items-center gap-2 px-5 py-2 rounded-xl text-sm font-semibold transition-all disabled:opacity-60">
                        <i class="fa-solid fa-floppy-disk"></i>
                        <span id="modalSaveText">Save Changes</span>
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- Delete Confirmation Modal -->
    <div id="deleteModal" class="fixed inset-0 z-50 hidden bg-slate-900/60 backdrop-blur-sm flex items-center justify-center p-4">
        <div class="bg-white dark:bg-slate-900 rounded-2xl shadow-2xl border border-slate-200 dark:border-slate-800 max-w-md w-full p-5 space-y-4">
            <div class="flex items-start gap-3">
                <span class="w-10 h-10 rounded-xl bg-rose-50 dark:bg-rose-950/60 text-rose-600 dark:text-rose-400 flex items-center justify-center shrink-0">
                    <i class="fa-solid fa-trash-can"></i>
                </span>
                <div>
                    <h3 class="text-base font-bold text-slate-900 dark:text-white">Delete Attendance Record?</h3>
                    <p id="deleteModalDesc" class="text-xs text-slate-500 dark:text-slate-400 mt-1">
                        This action cannot be undone.
                    </p>
                </div>
            </div>
            <div class="flex items-center justify-end gap-2 pt-2 border-t border-slate-100 dark:border-slate-800">
                <button type="button" id="deleteCancelBtn"
                    class="px-4 py-2 rounded-xl text-sm font-semibold border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-800 text-slate-700 dark:text-slate-200 hover:bg-slate-50 dark:hover:bg-slate-700">
                    Cancel
                </button>
                <button type="button" id="deleteConfirmBtn"
                    class="px-4 py-2 rounded-xl text-sm font-semibold bg-rose-600 hover:bg-rose-700 text-white shadow-sm transition-colors">
                    Delete Record
                </button>
            </div>
        </div>
    </div>

    <!-- Toast Container -->
    <div id="toastContainer" class="fixed bottom-5 right-5 z-[60] flex flex-col gap-2 max-w-sm"></div>

    <?= script_list() ?>

    <script>
        (function () {
            const API_URL = '../api/edit_attendance.php';
            const SCOPE   = 'all';

            // State
            let currentPage = 1;
            let totalPages = 1;
            let employeesList = [];
            let currentItems = [];
            let pendingDeleteId = null;

            // DOM Elements
            const dateFromEl       = document.getElementById('dateFrom');
            const dateToEl         = document.getElementById('dateTo');
            const employeeFilterEl = document.getElementById('employeeFilter');
            const searchInputEl    = document.getElementById('searchInput');
            const pageSizeEl       = document.getElementById('pageSize');
            const applyBtn         = document.getElementById('applyBtn');
            const resetBtn         = document.getElementById('resetBtn');
            const copyLinkBtn      = document.getElementById('copyLinkBtn');
            const addRecordBtn     = document.getElementById('addRecordBtn');

            const tzBadgeEl        = document.getElementById('tzBadge');
            const rangeLabelEl     = document.getElementById('rangeLabel');
            const statTotalEl      = document.getElementById('statTotal');
            const statCompletedEl  = document.getElementById('statCompleted');
            const statIncompleteEl = document.getElementById('statIncomplete');
            const statWorkedEl     = document.getElementById('statWorked');
            const tableBodyEl      = document.getElementById('tableBody');
            const pageInfoEl       = document.getElementById('pageInfo');
            const prevPageBtn      = document.getElementById('prevPageBtn');
            const nextPageBtn      = document.getElementById('nextPageBtn');

            // Edit Modal Elements
            const editModal        = document.getElementById('editModal');
            const editForm         = document.getElementById('editForm');
            const modalTitle       = document.getElementById('modalTitle');
            const modalSubtitle    = document.getElementById('modalSubtitle');
            const modalError       = document.getElementById('modalError');
            const modalErrorText   = document.getElementById('modalErrorText');
            const modalCloseBtn    = document.getElementById('modalCloseBtn');
            const modalCancelBtn   = document.getElementById('modalCancelBtn');
            const modalSaveBtn     = document.getElementById('modalSaveBtn');
            const modalSaveText    = document.getElementById('modalSaveText');

            const editIdEl         = document.getElementById('editId');
            const editUserIdEl     = document.getElementById('editUserId');
            const editWorkDateEl   = document.getElementById('editWorkDate');
            const editTimeInEl     = document.getElementById('editTimeIn');
            const editBreakInEl    = document.getElementById('editBreakIn');
            const editBreakOutEl   = document.getElementById('editBreakOut');
            const editTimeOutEl    = document.getElementById('editTimeOut');
            const editAddressEl    = document.getElementById('editAddress');
            const previewWorkedEl  = document.getElementById('previewWorked');
            const previewBreakEl   = document.getElementById('previewBreak');
            const previewNoteEl    = document.getElementById('previewNote');
            const clearAllTimesBtn = document.getElementById('clearAllTimesBtn');

            // Delete Modal Elements
            const deleteModal      = document.getElementById('deleteModal');
            const deleteModalDesc  = document.getElementById('deleteModalDesc');
            const deleteCancelBtn  = document.getElementById('deleteCancelBtn');
            const deleteConfirmBtn = document.getElementById('deleteConfirmBtn');

            // Helpers
            function escapeHtml(str) {
                return String(str ?? '').replace(/[&<>"']/g, m => ({
                    '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#039;'
                }[m]));
            }

            function formatLocalYMD(dateObj) {
                const y = dateObj.getFullYear();
                const m = String(dateObj.getMonth() + 1).padStart(2, '0');
                const d = String(dateObj.getDate()).padStart(2, '0');
                return `${y}-${m}-${d}`;
            }

            function sqlToDatetimeLocal(sqlStr) {
                if (!sqlStr) return '';
                const s = String(sqlStr).trim().replace(' ', 'T');
                return s.slice(0, 16);
            }

            function formatHumanDate(ymd, includeWeekday = true) {
                if (!ymd) return '—';
                const m = String(ymd).trim().match(/^(\d{4})-(\d{2})-(\d{2})/);
                if (!m) return String(ymd);
                const d = new Date(Number(m[1]), Number(m[2]) - 1, Number(m[3]));
                if (isNaN(d.getTime())) return String(ymd);
                const opts = includeWeekday
                    ? { weekday: 'short', month: 'short', day: 'numeric', year: 'numeric' }
                    : { month: 'short', day: 'numeric', year: 'numeric' };
                return d.toLocaleDateString('en-US', opts);
            }

            function formatShortMonthDay(ymd) {
                if (!ymd) return '';
                const m = String(ymd).trim().match(/^(\d{4})-(\d{2})-(\d{2})/);
                if (!m) return String(ymd);
                const d = new Date(Number(m[1]), Number(m[2]) - 1, Number(m[3]));
                if (isNaN(d.getTime())) return String(ymd);
                return d.toLocaleDateString('en-US', { month: 'short', day: 'numeric' });
            }

            function formatDisplayTime(sqlStr, workDate) {
                if (!sqlStr) return '<span class="text-slate-300 dark:text-slate-600">—</span>';
                const parts = String(sqlStr).trim().split(' ');
                if (parts.length < 2) return escapeHtml(sqlStr);
                const datePart = parts[0];
                const [hh, mm] = parts[1].split(':');
                let h = parseInt(hh, 10);
                const ampm = h >= 12 ? 'PM' : 'AM';
                h = h % 12 || 12;
                const timeStr = `${h}:${mm} ${ampm}`;
                const nextDayBadge = (workDate && datePart !== workDate)
                    ? `<span class="ml-1 px-1.5 py-0.5 rounded text-[10px] font-semibold bg-indigo-50 dark:bg-indigo-950 text-indigo-600 dark:text-indigo-300">${escapeHtml(formatShortMonthDay(datePart))}</span>`
                    : '';
                return `<span class="mono font-medium text-slate-700 dark:text-slate-200">${timeStr}</span>${nextDayBadge}`;
            }

            function formatHms(sec) {
                sec = Math.max(0, Math.floor(sec));
                const h = String(Math.floor(sec / 3600)).padStart(2, '0');
                const m = String(Math.floor((sec % 3600) / 60)).padStart(2, '0');
                const s = String(sec % 60).padStart(2, '0');
                return `${h}:${m}:${s}`;
            }

            function showToast(message, type = 'success') {
                const container = document.getElementById('toastContainer');
                const colors = type === 'error'
                    ? 'bg-rose-600 text-white'
                    : (type === 'info' ? 'bg-slate-800 dark:bg-slate-700 text-white' : 'bg-emerald-600 text-white');
                const icon = type === 'error'
                    ? 'fa-circle-exclamation'
                    : (type === 'info' ? 'fa-circle-info' : 'fa-circle-check');

                const toast = document.createElement('div');
                toast.className = `toast-enter flex items-center gap-2.5 px-4 py-3 rounded-xl shadow-lg text-sm font-medium ${colors}`;
                toast.innerHTML = `<i class="fa-solid ${icon}"></i><span>${escapeHtml(message)}</span>`;
                container.appendChild(toast);

                setTimeout(() => {
                    toast.style.opacity = '0';
                    toast.style.transition = 'opacity 0.25s ease';
                    setTimeout(() => toast.remove(), 260);
                }, 3200);
            }

            function statusBadgeHtml(status) {
                switch (status) {
                    case 'completed':
                        return '<span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-emerald-50 dark:bg-emerald-950/60 text-emerald-700 dark:text-emerald-300 border border-emerald-200/80 dark:border-emerald-800">Completed</span>';
                    case 'working':
                        return '<span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-blue-50 dark:bg-blue-950/60 text-blue-700 dark:text-blue-300 border border-blue-200/80 dark:border-blue-800">Working</span>';
                    case 'on_break':
                        return '<span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-amber-50 dark:bg-amber-950/60 text-amber-700 dark:text-amber-300 border border-amber-200/80 dark:border-amber-800">On Break</span>';
                    default:
                        return '<span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-slate-100 dark:bg-slate-800 text-slate-600 dark:text-slate-300 border border-slate-200 dark:border-slate-700">No Time In</span>';
                }
            }

            function applyDatePreset(preset) {
                const now = new Date();
                let from = new Date(now);
                let to = new Date(now);

                if (preset === 'yesterday') {
                    from.setDate(now.getDate() - 1);
                    to.setDate(now.getDate() - 1);
                } else if (preset === '7d') {
                    from.setDate(now.getDate() - 6);
                } else if (preset === 'this_month') {
                    from = new Date(now.getFullYear(), now.getMonth(), 1);
                } else if (preset === 'last_month') {
                    from = new Date(now.getFullYear(), now.getMonth() - 1, 1);
                    to = new Date(now.getFullYear(), now.getMonth(), 0);
                }

                dateFromEl.value = formatLocalYMD(from);
                dateToEl.value = formatLocalYMD(to);

                document.querySelectorAll('#datePresets .preset-btn').forEach(btn => {
                    btn.classList.toggle('active', btn.dataset.preset === preset);
                });
            }

            async function loadEmployees() {
                try {
                    const res = await fetch(`${API_URL}?action=employees&scope=${SCOPE}&_t=${Date.now()}`, {
                        credentials: 'same-origin',
                        cache: 'no-store',
                    });
                    const json = await res.json();
                    if (!json.success) return;

                    employeesList = json.data || [];
                    const filterSelected = employeeFilterEl.value;
                    const modalSelected = editUserIdEl.value;

                    let filterOpts = '<option value="">All Employees</option>';
                    let modalOpts = '<option value="">Select employee...</option>';

                    employeesList.forEach(emp => {
                        const dept = emp.dept_name ? ` · ${emp.dept_name}` : '';
                        const label = `${emp.full_name} (@${emp.username})${dept}`;
                        filterOpts += `<option value="${escapeHtml(emp.user_id)}">${escapeHtml(label)}</option>`;
                        modalOpts  += `<option value="${escapeHtml(emp.user_id)}">${escapeHtml(label)}</option>`;
                    });

                    employeeFilterEl.innerHTML = filterOpts;
                    editUserIdEl.innerHTML = modalOpts;

                    if (filterSelected) employeeFilterEl.value = filterSelected;
                    if (modalSelected) editUserIdEl.value = modalSelected;
                } catch (err) {
                    console.error('Failed to load employees:', err);
                }
            }

            async function loadAttendance(page = 1) {
                currentPage = page;
                tableBodyEl.innerHTML = `
                    <tr>
                        <td colspan="9" class="py-12 text-center text-slate-400 text-sm">
                            <i class="fa-solid fa-spinner fa-spin mr-2"></i>Loading attendance records...
                        </td>
                    </tr>`;

                const params = new URLSearchParams({
                    action: 'list',
                    scope: SCOPE,
                    date_from: dateFromEl.value,
                    date_to: dateToEl.value,
                    user_id: employeeFilterEl.value,
                    q: searchInputEl.value.trim(),
                    page: String(currentPage),
                    limit: pageSizeEl.value,
                    _t: String(Date.now()),
                });

                try {
                    const res = await fetch(`${API_URL}?${params.toString()}`, {
                        credentials: 'same-origin',
                        cache: 'no-store',
                    });
                    const json = await res.json();
                    if (!json.success) {
                        throw new Error(json.error || 'Failed to load attendance records.');
                    }

                    const data = json.data;
                    currentItems = data.items || [];

                    if (data.tz_name) {
                        tzBadgeEl.textContent = `(${data.tz_name})`;
                    }
                    rangeLabelEl.textContent = `${formatHumanDate(data.date_from, false)} – ${formatHumanDate(data.date_to, false)}`;

                    statTotalEl.textContent      = String(data.summary.total_records ?? 0);
                    statCompletedEl.textContent  = String(data.summary.page_completed ?? 0);
                    statIncompleteEl.textContent = String(data.summary.page_incomplete ?? 0);
                    statWorkedEl.textContent     = data.summary.page_worked_hms || '00:00:00';

                    const pg = data.pagination;
                    currentPage = pg.page;
                    totalPages = pg.pages;
                    pageInfoEl.textContent = `Page ${pg.page} of ${pg.pages} (${pg.total} total record${pg.total === 1 ? '' : 's'})`;
                    prevPageBtn.disabled = currentPage <= 1;
                    nextPageBtn.disabled = currentPage >= totalPages;

                    renderTable(currentItems);
                } catch (err) {
                    tableBodyEl.innerHTML = `
                        <tr>
                            <td colspan="9" class="py-12 text-center text-rose-500 text-sm">
                                <i class="fa-solid fa-triangle-exclamation mr-2"></i>${escapeHtml(err.message)}
                            </td>
                        </tr>`;
                }
            }

            function renderTable(items) {
                if (!items.length) {
                    tableBodyEl.innerHTML = `
                        <tr>
                            <td colspan="9" class="py-12 text-center text-slate-400 text-sm">
                                <i class="fa-regular fa-calendar-xmark text-2xl mb-2 block opacity-60"></i>
                                No attendance records found for the selected filters.
                            </td>
                        </tr>`;
                    return;
                }

                tableBodyEl.innerHTML = items.map(item => {
                    const deptHtml = item.dept_name
                        ? `<span class="text-slate-400"> · ${escapeHtml(item.dept_name)}</span>`
                        : '';
                    const updatedHint = item.updated_by_username
                        ? `<div class="text-[10px] text-slate-400 mt-0.5">Edited by @${escapeHtml(item.updated_by_username)}</div>`
                        : '';
                    return `
                        <tr class="hover:bg-slate-50/80 dark:hover:bg-slate-800/40 transition-colors">
                            <td class="py-3 px-4 whitespace-nowrap font-semibold text-slate-700 dark:text-slate-200" title="${escapeHtml(item.work_date)}">
                                ${escapeHtml(formatHumanDate(item.work_date))}
                            </td>
                            <td class="py-3 px-4">
                                <div class="font-semibold text-slate-900 dark:text-white">${escapeHtml(item.full_name)}</div>
                                <div class="text-xs text-slate-400">@${escapeHtml(item.username)}${deptHtml}</div>
                                ${updatedHint}
                            </td>
                            <td class="py-3 px-4 whitespace-nowrap">${formatDisplayTime(item.time_in, item.work_date)}</td>
                            <td class="py-3 px-4 whitespace-nowrap">${formatDisplayTime(item.break_in, item.work_date)}</td>
                            <td class="py-3 px-4 whitespace-nowrap">${formatDisplayTime(item.break_out, item.work_date)}</td>
                            <td class="py-3 px-4 whitespace-nowrap">${formatDisplayTime(item.time_out, item.work_date)}</td>
                            <td class="py-3 px-4 whitespace-nowrap mono font-bold text-indigo-600 dark:text-indigo-400">
                                ${escapeHtml(item.worked_hms)}
                            </td>
                            <td class="py-3 px-4 whitespace-nowrap">${statusBadgeHtml(item.status)}</td>
                            <td class="py-3 px-4 whitespace-nowrap text-right">
                                <div class="inline-flex items-center gap-1.5">
                                    <button type="button" data-action="edit" data-id="${item.id}"
                                        class="px-2.5 py-1.5 rounded-lg text-xs font-semibold bg-indigo-50 dark:bg-indigo-950/60 text-indigo-700 dark:text-indigo-300 hover:bg-indigo-100 dark:hover:bg-indigo-900/60 border border-indigo-200/70 dark:border-indigo-800 transition-colors">
                                        <i class="fa-solid fa-pen mr-1"></i>Edit
                                    </button>
                                    <button type="button" data-action="delete" data-id="${item.id}"
                                        class="px-2.5 py-1.5 rounded-lg text-xs font-semibold bg-rose-50 dark:bg-rose-950/50 text-rose-600 dark:text-rose-400 hover:bg-rose-100 dark:hover:bg-rose-900/50 border border-rose-200/70 dark:border-rose-900 transition-colors"
                                        title="Delete record">
                                        <i class="fa-solid fa-trash"></i>
                                    </button>
                                </div>
                            </td>
                        </tr>`;
                }).join('');
            }

            function updateDurationPreview() {
                const ti = editTimeInEl.value ? new Date(editTimeInEl.value).getTime() : null;
                const bi = editBreakInEl.value ? new Date(editBreakInEl.value).getTime() : null;
                const bo = editBreakOutEl.value ? new Date(editBreakOutEl.value).getTime() : null;
                const to = editTimeOutEl.value ? new Date(editTimeOutEl.value).getTime() : null;

                let warning = '';
                if (bo !== null && bi === null) warning = 'Break Out requires Break In.';
                else if (ti !== null && to !== null && to < ti) warning = 'Time Out is earlier than Time In.';
                else if (bi !== null && bo !== null && bo < bi) warning = 'Break Out is earlier than Break In.';
                else if (ti !== null && bi !== null && bi < ti) warning = 'Break In is earlier than Time In.';
                else if (bo !== null && to !== null && bo > to) warning = 'Break Out is after Time Out.';
                else if (bi !== null && to !== null && bi > to) warning = 'Break In is after Time Out.';

                let breakSec = 0;
                if (bi !== null) {
                    const endBreak = bo !== null ? bo : to;
                    if (endBreak !== null && endBreak > bi) {
                        breakSec = Math.floor((endBreak - bi) / 1000);
                    }
                }

                let workedSec = 0;
                if (ti !== null && to !== null && to >= ti) {
                    workedSec = Math.max(0, Math.floor((to - ti) / 1000) - breakSec);
                }

                previewWorkedEl.textContent = formatHms(workedSec);
                previewBreakEl.textContent  = formatHms(breakSec);

                if (warning) {
                    previewNoteEl.innerHTML = `<span class="text-rose-600 dark:text-rose-400 font-semibold"><i class="fa-solid fa-triangle-exclamation mr-1"></i>${escapeHtml(warning)}</span>`;
                } else {
                    previewNoteEl.textContent = 'Supports overnight shifts across dates.';
                }
            }

            function showModalError(msg) {
                modalErrorText.textContent = msg;
                modalError.classList.remove('hidden');
            }

            function clearModalError() {
                modalError.classList.add('hidden');
                modalErrorText.textContent = '';
            }

            function openAddModal() {
                clearModalError();
                editIdEl.value = '';
                modalTitle.textContent = 'Add Employee Attendance';
                modalSubtitle.textContent = 'Create a manual attendance entry for an employee.';
                modalSaveText.textContent = 'Add Record';

                editUserIdEl.disabled = false;
                editUserIdEl.value = employeeFilterEl.value || '';
                editWorkDateEl.value = dateToEl.value || formatLocalYMD(new Date());
                editTimeInEl.value = '';
                editBreakInEl.value = '';
                editBreakOutEl.value = '';
                editTimeOutEl.value = '';
                editAddressEl.value = '';

                updateDurationPreview();
                editModal.classList.remove('hidden');
            }

            function openEditModal(item) {
                clearModalError();
                editIdEl.value = String(item.id);
                modalTitle.textContent = `Edit Attendance · ${item.full_name}`;
                modalSubtitle.textContent = `Record #${item.id} (${formatHumanDate(item.work_date)})`;
                modalSaveText.textContent = 'Save Changes';

                if (item.user_id && !Array.from(editUserIdEl.options).some(o => o.value === item.user_id)) {
                    const opt = document.createElement('option');
                    opt.value = item.user_id;
                    opt.textContent = `${item.full_name} (@${item.username})`;
                    editUserIdEl.appendChild(opt);
                }

                editUserIdEl.value = item.user_id;
                editUserIdEl.disabled = false;
                editWorkDateEl.value = item.work_date;
                editTimeInEl.value = sqlToDatetimeLocal(item.time_in);
                editBreakInEl.value = sqlToDatetimeLocal(item.break_in);
                editBreakOutEl.value = sqlToDatetimeLocal(item.break_out);
                editTimeOutEl.value = sqlToDatetimeLocal(item.time_out);
                editAddressEl.value = item.time_in_address || '';

                updateDurationPreview();
                editModal.classList.remove('hidden');
            }

            function closeEditModal() {
                editModal.classList.add('hidden');
            }

            function openDeleteModal(item) {
                pendingDeleteId = item.id;
                deleteModalDesc.textContent = `You are about to permanently delete ${item.full_name}'s attendance record for ${formatHumanDate(item.work_date)}. This action cannot be undone.`;
                deleteModal.classList.remove('hidden');
            }

            function closeDeleteModal() {
                pendingDeleteId = null;
                deleteModal.classList.add('hidden');
            }

            // Events
            document.querySelectorAll('#datePresets .preset-btn').forEach(btn => {
                btn.addEventListener('click', () => {
                    applyDatePreset(btn.dataset.preset);
                    loadAttendance(1);
                });
            });

            [dateFromEl, dateToEl].forEach(el => {
                el.addEventListener('change', () => {
                    document.querySelectorAll('#datePresets .preset-btn').forEach(b => b.classList.remove('active'));
                });
            });

            applyBtn.addEventListener('click', () => loadAttendance(1));
            employeeFilterEl.addEventListener('change', () => loadAttendance(1));
            pageSizeEl.addEventListener('change', () => loadAttendance(1));

            searchInputEl.addEventListener('keydown', (e) => {
                if (e.key === 'Enter') {
                    e.preventDefault();
                    loadAttendance(1);
                }
            });

            resetBtn.addEventListener('click', () => {
                applyDatePreset('7d');
                employeeFilterEl.value = '';
                searchInputEl.value = '';
                pageSizeEl.value = '25';
                loadAttendance(1);
            });

            prevPageBtn.addEventListener('click', () => {
                if (currentPage > 1) loadAttendance(currentPage - 1);
            });
            nextPageBtn.addEventListener('click', () => {
                if (currentPage < totalPages) loadAttendance(currentPage + 1);
            });

            copyLinkBtn.addEventListener('click', async () => {
                const url = new URL(window.location.href);
                url.search = '';
                if (dateFromEl.value) url.searchParams.set('date_from', dateFromEl.value);
                if (dateToEl.value) url.searchParams.set('date_to', dateToEl.value);
                if (employeeFilterEl.value) url.searchParams.set('user_id', employeeFilterEl.value);
                if (searchInputEl.value.trim()) url.searchParams.set('q', searchInputEl.value.trim());

                try {
                    await navigator.clipboard.writeText(url.toString());
                    showToast('Direct link copied to clipboard!', 'info');
                } catch (err) {
                    window.prompt('Copy this direct link:', url.toString());
                }
            });

            addRecordBtn.addEventListener('click', openAddModal);
            modalCloseBtn.addEventListener('click', closeEditModal);
            modalCancelBtn.addEventListener('click', closeEditModal);

            tableBodyEl.addEventListener('click', (e) => {
                const btn = e.target.closest('button[data-action]');
                if (!btn) return;
                const id = Number(btn.dataset.id);
                const item = currentItems.find(x => x.id === id);
                if (!item) return;

                if (btn.dataset.action === 'edit') {
                    openEditModal(item);
                } else if (btn.dataset.action === 'delete') {
                    openDeleteModal(item);
                }
            });

            document.querySelectorAll('.shift-preset').forEach(btn => {
                btn.addEventListener('click', () => {
                    const wd = editWorkDateEl.value || formatLocalYMD(new Date());
                    editWorkDateEl.value = wd;
                    editTimeInEl.value   = `${wd}T${btn.dataset.in}`;
                    editBreakInEl.value  = `${wd}T${btn.dataset.bin}`;
                    editBreakOutEl.value = `${wd}T${btn.dataset.bout}`;
                    editTimeOutEl.value  = `${wd}T${btn.dataset.out}`;
                    updateDurationPreview();
                });
            });

            clearAllTimesBtn.addEventListener('click', () => {
                editTimeInEl.value = '';
                editBreakInEl.value = '';
                editBreakOutEl.value = '';
                editTimeOutEl.value = '';
                updateDurationPreview();
            });

            document.querySelectorAll('.clear-field').forEach(btn => {
                btn.addEventListener('click', () => {
                    const target = document.getElementById(btn.dataset.target);
                    if (target) {
                        target.value = '';
                        updateDurationPreview();
                    }
                });
            });

            [editTimeInEl, editBreakInEl, editBreakOutEl, editTimeOutEl].forEach(el => {
                el.addEventListener('input', updateDurationPreview);
                el.addEventListener('change', updateDurationPreview);
            });

            editForm.addEventListener('submit', async (e) => {
                e.preventDefault();
                clearModalError();

                const payload = {
                    scope: SCOPE,
                    id: editIdEl.value ? Number(editIdEl.value) : 0,
                    user_id: editUserIdEl.value,
                    work_date: editWorkDateEl.value,
                    time_in: editTimeInEl.value || null,
                    break_in: editBreakInEl.value || null,
                    break_out: editBreakOutEl.value || null,
                    time_out: editTimeOutEl.value || null,
                    time_in_address: editAddressEl.value.trim() || null,
                };

                modalSaveBtn.disabled = true;
                const origLabel = modalSaveText.textContent;
                modalSaveText.textContent = 'Saving...';

                try {
                    const res = await fetch(`${API_URL}?action=save&scope=${SCOPE}`, {
                        method: 'POST',
                        credentials: 'same-origin',
                        headers: { 'Content-Type': 'application/json' },
                        body: JSON.stringify(payload),
                    });
                    const json = await res.json();
                    if (!json.success) {
                        throw new Error(json.error || 'Could not save attendance record.');
                    }

                    closeEditModal();
                    showToast(payload.id > 0 ? 'Employee attendance updated.' : 'Employee attendance added.');

                    // Ensure the saved record is visible in the active filters
                    if (payload.work_date) {
                        if (dateFromEl.value && payload.work_date < dateFromEl.value) {
                            dateFromEl.value = payload.work_date;
                            document.querySelectorAll('#datePresets .preset-btn').forEach(b => b.classList.remove('active'));
                        }
                        if (dateToEl.value && payload.work_date > dateToEl.value) {
                            dateToEl.value = payload.work_date;
                            document.querySelectorAll('#datePresets .preset-btn').forEach(b => b.classList.remove('active'));
                        }
                    }
                    if (employeeFilterEl.value && payload.user_id && employeeFilterEl.value !== payload.user_id) {
                        employeeFilterEl.value = payload.user_id;
                    }
                    if (payload.id === 0 && searchInputEl.value.trim() !== '') {
                        searchInputEl.value = '';
                    }

                    await loadAttendance(payload.id > 0 ? currentPage : 1);
                } catch (err) {
                    showModalError(err.message);
                } finally {
                    modalSaveBtn.disabled = false;
                    modalSaveText.textContent = origLabel;
                }
            });

            deleteCancelBtn.addEventListener('click', closeDeleteModal);
            deleteConfirmBtn.addEventListener('click', async () => {
                if (!pendingDeleteId) return;
                deleteConfirmBtn.disabled = true;
                try {
                    const res = await fetch(`${API_URL}?action=delete&scope=${SCOPE}`, {
                        method: 'POST',
                        credentials: 'same-origin',
                        headers: { 'Content-Type': 'application/json' },
                        body: JSON.stringify({ id: pendingDeleteId, scope: SCOPE }),
                    });
                    const json = await res.json();
                    if (!json.success) {
                        throw new Error(json.error || 'Failed to delete record.');
                    }
                    closeDeleteModal();
                    showToast('Attendance record deleted.');
                    await loadAttendance(currentPage);
                } catch (err) {
                    showToast(err.message, 'error');
                } finally {
                    deleteConfirmBtn.disabled = false;
                }
            });

            document.addEventListener('keydown', (e) => {
                if (e.key === 'Escape') {
                    if (!editModal.classList.contains('hidden')) closeEditModal();
                    if (!deleteModal.classList.contains('hidden')) closeDeleteModal();
                }
            });
            editModal.addEventListener('click', (e) => {
                if (e.target === editModal) closeEditModal();
            });
            deleteModal.addEventListener('click', (e) => {
                if (e.target === deleteModal) closeDeleteModal();
            });

            (async function init() {
                const urlParams = new URLSearchParams(window.location.search);
                const paramDate     = urlParams.get('date');
                const paramDateFrom = urlParams.get('date_from');
                const paramDateTo   = urlParams.get('date_to');
                const paramUserId   = urlParams.get('user_id');
                const paramQ        = urlParams.get('q');

                if (paramDate && /^\d{4}-\d{2}-\d{2}$/.test(paramDate)) {
                    dateFromEl.value = paramDate;
                    dateToEl.value = paramDate;
                    document.querySelectorAll('#datePresets .preset-btn').forEach(b => b.classList.remove('active'));
                } else if (paramDateFrom && paramDateTo) {
                    dateFromEl.value = paramDateFrom;
                    dateToEl.value = paramDateTo;
                    document.querySelectorAll('#datePresets .preset-btn').forEach(b => b.classList.remove('active'));
                } else {
                    applyDatePreset('7d');
                }

                if (paramQ) searchInputEl.value = paramQ;

                await loadEmployees();
                if (paramUserId) {
                    employeeFilterEl.value = paramUserId;
                }

                await loadAttendance(1);
            })();
        })();
    </script>
</body>

</html>
