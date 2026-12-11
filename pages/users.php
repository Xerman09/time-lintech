<?php
$parent = '../';
require_once $parent . '/modules/auth.php';
include $parent . '/modules/function.php';
include_once $parent . 'assets/modules/nav_bar.php';
include_once $parent . 'assets/modules/sidebar.php';
include_once $parent . 'assets/modules/link_list.php';
include_once $parent . 'assets/modules/script_list.php';
require_login();
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <title>User Management</title>
    <?php app_favicon(); ?>

    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css" />
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" />
    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
    <!-- Client-side TensorFlow.js Face Recognition & Landmark Liveness (zero raw image server upload) -->
    <script defer src="https://cdn.jsdelivr.net/npm/@vladmandic/face-api@1.7.14/dist/face-api.js"></script>
    <!-- Google Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">

    <style>
        body { font-family: 'Outfit', sans-serif; }
        .main-body {
            max-height: calc(100vh - 4rem);
            overflow-y: auto;
        }

        .card {
            background: #fff;
            border: 1px solid #f1f5f9;
            border-radius: 20px;
            box-shadow: 0 10px 25px -5px rgba(0, 0, 0, 0.04), 0 8px 10px -6px rgba(0, 0, 0, 0.01);
        }

        .card-header {
            padding: 18px 24px;
            border-bottom: 1px solid #f1f5f9;
            font-weight: 700;
        }

        .card-body {
            padding: 20px 24px;
        }

        .input {
            border: 1px solid #e2e8f0;
            border-radius: 12px;
            padding: 9px 14px;
            width: 100%;
            transition: all 0.2s ease;
        }

        .input:focus {
            outline: none;
            border-color: #4f46e5;
            box-shadow: 0 0 0 3px rgba(79, 70, 229, .12);
        }

        .btn {
            border-radius: 12px;
            padding: 9px 16px;
            font-weight: 600;
            transition: all 0.2s ease;
        }

        .btn-primary {
            background: linear-gradient(135deg, #4f46e5 0%, #6366f1 100%);
            color: #fff;
            box-shadow: 0 4px 12px rgba(79, 70, 229, 0.25);
        }

        .btn-primary:hover {
            box-shadow: 0 6px 16px rgba(79, 70, 229, 0.35);
            transform: translateY(-1px);
        }

        .btn-light {
            background: #f8fafc;
            color: #334155;
            border: 1px solid #e2e8f0;
        }

        .table th {
            font-weight: 700;
            font-size: 11px;
            text-transform: uppercase;
            letter-spacing: 0.05em;
            color: #64748b;
            background: #f8fafc;
            padding: 14px 16px;
            border-bottom: 1px solid #edf2f7;
            user-select: none;
            white-space: nowrap;
        }

        .table td {
            padding: 14px 16px;
            border-bottom: 1px solid #f1f5f9;
            font-size: 13px;
            vertical-align: middle;
        }

        .table tbody tr {
            transition: background 0.15s ease;
        }

        .table tbody tr:hover {
            background: rgba(248, 250, 252, 0.85);
        }

        .pill {
            border-radius: 999px;
            padding: 3px 10px;
            font-size: 12px;
            display: inline-flex;
            align-items: center;
            gap: 4px;
            white-space: nowrap;
        }

        .badge-active {
            background: #dcfce7;
            color: #166534;
        }

        .badge-inactive {
            background: #fee2e2;
            color: #991b1b;
        }

        .badge-geo-on {
            background: #e0e7ff;
            color: #3730a3;
        }

        .badge-geo-off {
            background: #f1f5f9;
            color: #64748b;
        }

        .icon-btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            width: 38px;
            height: 38px;
            border-radius: 50%;
            transition: transform .12s ease, box-shadow .12s ease;
        }

        .icon-btn:hover {
            transform: scale(1.05);
            box-shadow: 0 4px 10px rgba(2, 6, 23, .08);
        }

        .modal-backdrop {
            background: rgba(15, 23, 42, .55);
        }

        .modal-enter {
            transform: translateY(10px) scale(.98);
            opacity: 0;
        }

        .modal-enter-active {
            transform: translateY(0) scale(1);
            opacity: 1;
            transition: transform .12s ease, opacity .12s ease;
        }

        .modal-exit {
            transform: translateY(0) scale(1);
            opacity: 1;
        }

        .modal-exit-active {
            transform: translateY(10px) scale(.98);
            opacity: 0;
            transition: transform .12s ease, opacity .12s ease;
        }

        .sort-btn {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            cursor: pointer;
        }

        .sort-arrow {
            opacity: .35;
        }

        .sort-active .sort-arrow {
            opacity: 1;
        }

        /* ===== Modal Segmented Tabs ===== */
        .tab-header {
            display: flex;
            gap: 0.375rem;
            padding: 0.25rem;
            background: rgba(241, 245, 249, 0.85);
            border-radius: 0.75rem;
            border: 1px solid rgba(226, 232, 240, 0.8);
            margin-bottom: 1.25rem;
        }

        .tab-btn {
            padding: 0.5rem 1rem;
            font-size: 0.8125rem;
            font-weight: 600;
            color: #64748b;
            cursor: pointer;
            border-radius: 0.625rem;
            transition: all 0.2s cubic-bezier(0.16, 1, 0.3, 1);
            background: transparent;
            border: 1px solid transparent;
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            outline: none;
        }

        .tab-btn:hover {
            color: #1e293b;
            background: rgba(255, 255, 255, 0.6);
        }

        .tab-btn-active {
            color: #4338ca !important;
            background: #ffffff !important;
            box-shadow: 0 1px 3px 0 rgba(0, 0, 0, 0.08), 0 1px 2px -1px rgba(0, 0, 0, 0.08);
            border-color: rgba(226, 232, 240, 0.9) !important;
        }

        .tab-icon {
            margin-right: 0.25rem;
        }

        #locationLogsMap {
            width: 100%;
            height: 320px;
            border-radius: 12px;
            border: 1px solid #e5e7eb;
            z-index: 1;
        }

        #geoMap {
            width: 100%;
            height: 280px;
            border-radius: 12px;
            border: 1px solid #e5e7eb;
            z-index: 1;
        }
    </style>
</head>

<body class="bg-slate-50 text-slate-800">
    <div class="min-h-screen w-full flex">
        <?php sidebar('user'); ?>
        <div class="flex-1 flex flex-col min-w-0">
            <?php navbar(); ?>

            <main class="flex-1 main-body">
                <div class="mx-auto max-w-7xl px-4 py-6">
                    <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-4 mb-6">
                        <div class="flex items-center gap-3.5">
                            <div class="w-11 h-11 rounded-2xl bg-indigo-50 border border-indigo-100/80 text-indigo-600 flex items-center justify-center font-bold text-lg shadow-sm shrink-0">
                                <i class="fa-solid fa-users"></i>
                            </div>
                            <div>
                                <div class="flex items-center gap-2.5 flex-wrap">
                                    <h1 class="text-2xl font-bold text-slate-800 tracking-tight">User Management</h1>
                                    <span id="geoGlobalStats" class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-bold bg-indigo-50 text-indigo-700 border border-indigo-200/70 shadow-sm">
                                        <i class="fa fa-location-dot text-indigo-500"></i> Location Check: —
                                    </span>
                                </div>
                                <p class="text-xs text-slate-500 mt-0.5">Manage workforce accounts, access roles, departments, and GPS geofence boundaries.</p>
                            </div>
                        </div>
                        <div class="flex flex-wrap items-center gap-2">
                            <button type="button" id="stopAllGeoBtn" class="btn bg-rose-50 hover:bg-rose-100 text-rose-700 border border-rose-200 text-xs font-semibold !py-2.5 !px-3.5 shadow-sm transition-all" title="Stop geolocation checking for ALL users">
                                <i class="fa fa-ban mr-1.5"></i> Stop All Location
                            </button>
                            <button type="button" id="enableAllGeoBtn" class="btn bg-indigo-50 hover:bg-indigo-100 text-indigo-700 border border-indigo-200 text-xs font-semibold !py-2.5 !px-3.5 shadow-sm transition-all" title="Enable geolocation checking for ALL users">
                                <i class="fa fa-location-dot mr-1.5"></i> Enable All Location
                            </button>
                            <button type="button" id="viewLocationLogsBtn" class="btn bg-white hover:bg-slate-50 text-slate-700 border border-slate-200 text-xs font-semibold !py-2.5 !px-3.5 shadow-sm transition-all" onclick="openLocationLogs()" title="View historical location logs of employee clock-ins">
                                <i class="fa fa-clock-rotate-left mr-1.5 text-teal-600"></i> Location Logs
                            </button>
                            <button id="addBtn" class="btn btn-primary text-xs font-bold !py-2.5 !px-4 shadow-md shadow-indigo-500/20 transition-all flex items-center gap-1.5">
                                <i class="fa fa-plus"></i> Add User
                            </button>
                        </div>
                    </div>

                    <!-- Selected Users Bulk Bar -->
                    <div id="selectedBulkBar" class="hidden mb-4 p-3 rounded-2xl bg-indigo-50 border border-indigo-200 flex flex-col sm:flex-row sm:items-center justify-between gap-3 shadow-sm">
                        <div class="flex items-center gap-2 text-sm font-semibold text-indigo-900">
                            <i class="fa fa-check-double text-indigo-600"></i>
                            <span id="selectedCountLabel">0 users selected</span>
                        </div>
                        <div class="flex flex-wrap items-center gap-2">
                            <button type="button" id="stopSelectedGeoBtn" class="px-3 py-1.5 rounded-lg bg-rose-600 hover:bg-rose-700 text-white text-xs font-semibold inline-flex items-center gap-1.5 shadow-sm transition-all">
                                <i class="fa fa-ban"></i> Stop Location Check
                            </button>
                            <button type="button" id="enableSelectedGeoBtn" class="px-3 py-1.5 rounded-lg bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-semibold inline-flex items-center gap-1.5 shadow-sm transition-all">
                                <i class="fa fa-location-dot"></i> Enable Location Check
                            </button>
                            <button type="button" id="clearSelectionBtn" class="px-2.5 py-1.5 rounded-lg bg-white hover:bg-slate-100 text-slate-600 border border-slate-200 text-xs font-medium transition-all">
                                Clear
                            </button>
                        </div>
                    </div>

                    <section class="card overflow-hidden">
                        <div class="card-header flex flex-col sm:flex-row sm:items-center justify-between gap-4 bg-white">
                            <div class="flex items-center gap-2">
                                <span class="text-base font-bold text-slate-800">Users Directory</span>
                                <span class="text-xs font-medium text-slate-400">Database Records</span>
                            </div>
                            <div class="flex flex-wrap items-center gap-3">
                                <div class="hidden sm:flex items-center gap-2 text-xs text-slate-500 font-medium">
                                    <span>Show</span>
                                    <select id="pageSize" class="input !w-20 !py-1.5 !px-2.5 text-xs font-semibold bg-slate-50 border-slate-200 rounded-lg">
                                        <option value="10">10</option>
                                        <option value="25">25</option>
                                        <option value="50">50</option>
                                    </select>
                                    <span>entries</span>
                                </div>
                                <div class="relative min-w-[240px] sm:w-72">
                                    <input id="searchInput" class="input pl-9 !py-2 text-xs border-slate-200 rounded-xl w-full" placeholder="Search user, email, dept..." />
                                    <i class="fa fa-search absolute left-3 top-1/2 -translate-y-1/2 text-slate-400 text-xs"></i>
                                </div>
                            </div>
                        </div>

                        <div class="card-body !p-0">
                            <div class="overflow-x-auto">
                                <table class="table w-full text-left">
                                    <thead>
                                        <tr>
                                            <th class="w-10 text-center">
                                                <input type="checkbox" id="selectAllUsers" class="h-4 w-4 rounded border-slate-300 cursor-pointer text-indigo-600 focus:ring-indigo-500" title="Select all on this page" />
                                            </th>
                                            <th class="w-20">
                                                <span id="sort-user_id" class="sort-btn">
                                                    ID <span class="sort-arrow"><i class="fa fa-sort"></i></span>
                                                </span>
                                            </th>
                                            <th>
                                                <div class="flex items-center gap-2">
                                                    <span id="sort-username" class="sort-btn" title="Sort by Username">
                                                        User / Account <span class="sort-arrow"><i class="fa fa-sort"></i></span>
                                                    </span>
                                                    <span id="sort-email" class="sort-btn text-[11px] font-semibold text-slate-400 hover:text-slate-600" title="Sort by Email">
                                                        (Email) <span class="sort-arrow"><i class="fa fa-sort"></i></span>
                                                    </span>
                                                </div>
                                            </th>
                                            <th class="w-28">Role</th>
                                            <th class="w-32">
                                                <span id="sort-dept_name" class="sort-btn">
                                                    Department <span class="sort-arrow"><i class="fa fa-sort"></i></span>
                                                </span>
                                            </th>
                                            <th class="w-24">
                                                <span id="sort-status" class="sort-btn">
                                                    Status <span class="sort-arrow"><i class="fa fa-sort"></i></span>
                                                </span>
                                            </th>
                                            <th class="w-48">
                                                <span id="sort-track_location" class="sort-btn">
                                                    Geolocation Area <span class="sort-arrow"><i class="fa fa-sort"></i></span>
                                                </span>
                                            </th>
                                            <th class="w-36 text-center">Actions</th>
                                        </tr>
                                    </thead>
                                    <tbody id="usersTbody">
                                        <tr>
                                            <td colspan="8" class="text-center text-slate-500 py-10">Loading users…</td>
                                        </tr>
                                    </tbody>
                                </table>
                            </div>

                            <div class="px-6 py-4 border-t border-slate-100 flex flex-col sm:flex-row sm:items-center justify-between gap-3 bg-slate-50/50">
                                <p id="resultInfo" class="text-xs font-medium text-slate-500">—</p>
                                <div class="flex items-center gap-2">
                                    <button id="prevBtn" class="btn !py-1.5 !px-3 text-xs font-semibold bg-white hover:bg-slate-100 text-slate-700 border border-slate-200 shadow-sm rounded-lg transition-all disabled:opacity-40 disabled:cursor-not-allowed">
                                        <i class="fa fa-chevron-left mr-1 text-[10px]"></i> Prev
                                    </button>
                                    <span id="pageIndicator" class="px-3 py-1 rounded-lg bg-indigo-50 text-indigo-700 font-bold text-xs border border-indigo-100">1 / 1</span>
                                    <button id="nextBtn" class="btn !py-1.5 !px-3 text-xs font-semibold bg-white hover:bg-slate-100 text-slate-700 border border-slate-200 shadow-sm rounded-lg transition-all disabled:opacity-40 disabled:cursor-not-allowed">
                                        Next <i class="fa fa-chevron-right ml-1 text-[10px]"></i>
                                    </button>
                                </div>
                            </div>
                        </div>
                    </section>
                </div>
            </main>
        </div>
    </div>

    <!-- Modal -->
    <div id="userModal" class="fixed inset-0 z-[100] hidden">
        <div id="modalBackdrop" class="absolute inset-0 modal-backdrop"></div>
        <div class="absolute inset-0 flex items-start md:items-center justify-center p-4 md:p-6 overflow-y-auto">
            <div id="modalPanel" class="w-full max-w-3xl mx-auto bg-white rounded-2xl shadow-2xl border border-slate-200/80 modal-enter my-auto overflow-hidden">
                <!-- Modal Header -->
                <div class="px-6 py-4 border-b border-slate-100 flex items-center justify-between bg-slate-50/50">
                    <div class="flex items-center gap-3">
                        <div class="w-10 h-10 rounded-xl bg-indigo-50 border border-indigo-100/80 text-indigo-600 flex items-center justify-center text-base shadow-xs shrink-0">
                            <i class="fa-solid fa-user-gear"></i>
                        </div>
                        <div>
                            <h3 id="modalTitle" class="text-base font-bold text-slate-800">Add User</h3>
                            <p class="text-xs text-slate-400">Configure workforce account credentials, schedule, and geofence area.</p>
                        </div>
                    </div>
                    <button id="closeModalBtn" type="button" class="w-8 h-8 rounded-full text-slate-400 hover:text-slate-600 hover:bg-slate-200/60 flex items-center justify-center transition-colors">
                        <i class="fa fa-times text-sm"></i>
                    </button>
                </div>

                <form id="userForm" class="p-6 space-y-5">
                    <input type="hidden" id="userId" />

                    <!-- Segmented Tabs -->
                    <div class="tab-header">
                        <button type="button" class="tab-btn tab-btn-active" data-tab="info">
                            <i class="fa fa-user"></i> User Information
                        </button>
                        <button type="button" class="tab-btn" data-tab="schedule">
                            <i class="fa fa-calendar-days"></i> Schedule
                        </button>
                        <button type="button" class="tab-btn" data-tab="location">
                            <i class="fa fa-location-dot"></i> Geolocation Area
                        </button>
                        <button type="button" class="tab-btn" data-tab="face">
                            <i class="fa-solid fa-user-shield"></i> Face Registration
                        </button>
                    </div>

                    <!-- Tab: User Information -->
                    <div id="tab-info" class="space-y-4">
                        <!-- Profile Photo Upload -->
                        <div class="flex flex-col sm:flex-row sm:items-center gap-4 p-3.5 rounded-2xl border border-slate-200/80 bg-slate-50/70">
                            <div class="relative shrink-0">
                                <div id="userAvatarWrap" class="w-16 h-16 rounded-2xl overflow-hidden bg-gradient-to-tr from-indigo-500 to-indigo-600 text-white flex items-center justify-center font-bold text-lg shadow-sm border-2 border-white">
                                    <img id="userAvatarPreviewImg" src="" alt="User Avatar" class="w-full h-full object-cover hidden" />
                                    <span id="userAvatarFallback"><i class="fa-solid fa-user text-xl opacity-90"></i></span>
                                </div>
                            </div>
                            <div class="flex-1 min-w-0">
                                <div class="text-xs font-bold text-slate-700 uppercase tracking-wider">Profile Photo</div>
                                <p id="userImageHint" class="text-xs text-slate-500 mt-0.5 truncate">JPG, PNG, WEBP, or GIF &middot; Max 5 MB</p>
                                <div class="flex flex-wrap items-center gap-2 mt-2">
                                    <input type="file" id="userImageFile" accept="image/jpeg,image/png,image/webp,image/gif" class="hidden" />
                                    <input type="hidden" id="currentUserImage" value="" />
                                    <input type="hidden" id="removeUserImage" value="0" />
                                    <button type="button" id="uploadUserImageBtn" class="px-3 py-1.5 rounded-xl text-xs font-semibold bg-white hover:bg-indigo-50 text-indigo-700 border border-indigo-200 shadow-2xs inline-flex items-center gap-1.5 transition-colors">
                                        <i class="fa-solid fa-cloud-arrow-up"></i>
                                        <span>Upload Image</span>
                                    </button>
                                    <button type="button" id="removeUserImageBtn" class="hidden px-3 py-1.5 rounded-xl text-xs font-semibold bg-white hover:bg-rose-50 text-rose-600 border border-rose-200 shadow-2xs inline-flex items-center gap-1.5 transition-colors">
                                        <i class="fa-solid fa-trash-can"></i>
                                        <span>Remove</span>
                                    </button>
                                </div>
                            </div>
                        </div>

                        <div class="grid md:grid-cols-3 gap-4">
                            <div>
                                <label class="block text-xs font-bold text-slate-600 uppercase tracking-wider mb-1.5">
                                    Username <span class="text-rose-500">*</span>
                                </label>
                                <input id="username" class="input !py-2 text-sm bg-slate-50/50 hover:bg-white focus:bg-white" maxlength="64" required placeholder="e.g. jdoe" />
                            </div>
                            <div>
                                <label class="block text-xs font-bold text-slate-600 uppercase tracking-wider mb-1.5">
                                    Email
                                </label>
                                <input id="email" type="email" class="input !py-2 text-sm bg-slate-50/50 hover:bg-white focus:bg-white" maxlength="120" placeholder="e.g. jdoe@company.com" />
                            </div>
                            <div>
                                <label class="block text-xs font-bold text-slate-600 uppercase tracking-wider mb-1.5">
                                    Password <span id="pwdReq" class="text-rose-500">*</span>
                                </label>
                                <div class="relative">
                                    <input id="password" type="password" class="input !py-2 pr-10 text-sm bg-slate-50/50 hover:bg-white focus:bg-white" placeholder="(blank = keep on edit)" />
                                    <button type="button" id="togglePwd" class="absolute right-3 top-1/2 -translate-y-1/2 text-slate-400 hover:text-slate-600 text-xs transition-colors">
                                        <i class="fa fa-eye"></i>
                                    </button>
                                </div>
                                <p class="text-[11px] text-slate-400 mt-1 flex items-center gap-1" id="pwdHint">
                                    <i class="fa-solid fa-circle-info text-slate-300"></i> Leave blank to keep current password.
                                </p>
                            </div>
                        </div>

                        <div class="grid md:grid-cols-3 gap-4">
                            <div>
                                <label class="block text-xs font-bold text-slate-600 uppercase tracking-wider mb-1.5">Last Name</label>
                                <input id="lastName" class="input !py-2 text-sm bg-slate-50/50 hover:bg-white focus:bg-white" maxlength="120" placeholder="e.g. Doe" />
                            </div>
                            <div>
                                <label class="block text-xs font-bold text-slate-600 uppercase tracking-wider mb-1.5">First Name</label>
                                <input id="firstName" class="input !py-2 text-sm bg-slate-50/50 hover:bg-white focus:bg-white" maxlength="120" placeholder="e.g. John" />
                            </div>
                            <div>
                                <label class="block text-xs font-bold text-slate-600 uppercase tracking-wider mb-1.5">Middle Name</label>
                                <input id="middleName" class="input !py-2 text-sm bg-slate-50/50 hover:bg-white focus:bg-white" maxlength="120" placeholder="e.g. Q" />
                            </div>
                        </div>

                        <div class="grid md:grid-cols-2 gap-4">
                            <div>
                                <label class="block text-xs font-bold text-slate-600 uppercase tracking-wider mb-1.5">Department</label>
                                <select id="departmentId" class="input !py-2 text-sm bg-slate-50/50 hover:bg-white focus:bg-white font-medium">
                                    <option value="">— No department —</option>
                                </select>
                            </div>
                            <div>
                                <label class="block text-xs font-bold text-slate-600 uppercase tracking-wider mb-1.5">Monthly Salary</label>
                                <div class="relative">
                                    <i class="fa-solid fa-money-bill-wave absolute left-3 top-1/2 -translate-y-1/2 text-slate-400 text-xs"></i>
                                    <input id="monthlySalary" type="number" min="0" step="0.01" class="input !py-2 !pl-9 text-sm bg-slate-50/50 hover:bg-white focus:bg-white font-mono" placeholder="e.g. 25000.00" />
                                </div>
                            </div>
                            <div>
                                <label class="block text-xs font-bold text-slate-600 uppercase tracking-wider mb-1.5">Status</label>
                                <select id="status" class="input !py-2 text-sm bg-slate-50/50 hover:bg-white focus:bg-white font-medium">
                                    <option value="1">Active</option>
                                    <option value="0">Inactive</option>
                                </select>
                            </div>
                            <div>
                                <label class="block text-xs font-bold text-slate-600 uppercase tracking-wider mb-1.5">Time-In Geolocation</label>
                                <button type="button" id="openGeoTabBtn" class="w-full flex items-center justify-between p-2 rounded-xl border border-indigo-100 bg-indigo-50/40 hover:bg-indigo-50 hover:border-indigo-300 text-slate-700 transition-all group">
                                    <span class="flex items-center gap-2 truncate">
                                        <span class="w-6 h-6 rounded-lg bg-white border border-indigo-100 text-indigo-600 flex items-center justify-center shrink-0 shadow-2xs group-hover:bg-indigo-600 group-hover:text-white transition-colors">
                                            <i id="infoGeoIcon" class="fa fa-location-dot text-[11px]"></i>
                                        </span>
                                        <span id="infoGeoSummary" class="text-xs font-bold text-slate-800 truncate">Configure Area</span>
                                    </span>
                                    <span id="infoGeoBadge" class="text-[11px] px-2 py-0.5 rounded-full bg-slate-200 text-slate-600 font-bold shrink-0">Off</span>
                                </button>
                                <p class="text-[11px] text-slate-400 mt-1 flex items-center gap-1">
                                    <i class="fa-solid fa-map-pin text-slate-300"></i> Click to configure allowed GPS boundaries.
                                </p>
                            </div>
                        </div>

                        <!-- Work Arrangement Checkboxes -->
                        <div class="pt-1">
                            <label class="block text-xs font-bold text-slate-600 uppercase tracking-wider mb-2">Work Arrangement</label>
                            <div class="grid sm:grid-cols-2 gap-3">
                                <label for="isPartTime" class="flex items-start gap-3 p-3 rounded-xl border border-slate-200/90 bg-slate-50/60 hover:border-indigo-300 hover:bg-indigo-50/30 cursor-pointer transition-all select-none">
                                    <input type="checkbox" id="isPartTime" class="mt-0.5 h-4 w-4 rounded border-slate-300 text-indigo-600 focus:ring-indigo-500 cursor-pointer" />
                                    <div class="min-w-0">
                                        <div class="text-xs font-bold text-slate-800 flex items-center gap-1.5">
                                            <i class="fa-solid fa-clock-rotate-left text-amber-500 text-[11px]"></i>
                                            <span>Part-Time Employee</span>
                                        </div>
                                        <p class="text-[11px] text-slate-500 mt-0.5">No late/break deductions; any day with Time In counts as 1 day.</p>
                                    </div>
                                </label>
                                <label for="isFlexibleTime" class="flex items-start gap-3 p-3 rounded-xl border border-slate-200/90 bg-slate-50/60 hover:border-indigo-300 hover:bg-indigo-50/30 cursor-pointer transition-all select-none">
                                    <input type="checkbox" id="isFlexibleTime" class="mt-0.5 h-4 w-4 rounded border-slate-300 text-indigo-600 focus:ring-indigo-500 cursor-pointer" />
                                    <div class="min-w-0">
                                        <div class="text-xs font-bold text-slate-800 flex items-center gap-1.5">
                                            <i class="fa-solid fa-sliders text-sky-500 text-[11px]"></i>
                                            <span>Flexible Time</span>
                                        </div>
                                        <p class="text-[11px] text-slate-500 mt-0.5">No fixed clock-in or late/break deductions; any day with Time In counts as 1 day.</p>
                                    </div>
                                </label>
                            </div>
                        </div>

                        <!-- Allowed Time-In Methods (Restrictions) -->
                        <div class="pt-1">
                            <label class="block text-xs font-bold text-slate-600 uppercase tracking-wider mb-2">Allowed Time-In Methods</label>
                            <div class="grid sm:grid-cols-2 gap-3">
                                <label for="allowWebTimeIn" class="flex items-start gap-3 p-3 rounded-xl border border-slate-200/90 bg-slate-50/60 hover:border-indigo-300 hover:bg-indigo-50/30 cursor-pointer transition-all select-none">
                                    <input type="checkbox" id="allowWebTimeIn" checked class="mt-0.5 h-4 w-4 rounded border-slate-300 text-indigo-600 focus:ring-indigo-500 cursor-pointer" />
                                    <div class="min-w-0">
                                        <div class="text-xs font-bold text-slate-800 flex items-center gap-1.5">
                                            <i class="fa-solid fa-globe text-sky-600 text-[11px]"></i>
                                            <span>Web Portal Time-In</span>
                                        </div>
                                        <p class="text-[11px] text-slate-500 mt-0.5">Allow employee to punch in/out via the web portal (and mobile app).</p>
                                    </div>
                                </label>
                                <label for="allowFaceTimeIn" class="flex items-start gap-3 p-3 rounded-xl border border-slate-200/90 bg-slate-50/60 hover:border-violet-300 hover:bg-violet-50/30 cursor-pointer transition-all select-none">
                                    <input type="checkbox" id="allowFaceTimeIn" checked class="mt-0.5 h-4 w-4 rounded border-slate-300 text-violet-600 focus:ring-violet-500 cursor-pointer" />
                                    <div class="min-w-0">
                                        <div class="text-xs font-bold text-slate-800 flex items-center gap-1.5">
                                            <i class="fa-solid fa-camera text-violet-600 text-[11px]"></i>
                                            <span>Face Recognition Kiosk</span>
                                        </div>
                                        <p class="text-[11px] text-slate-500 mt-0.5">Allow employee to punch in/out using the Face Recognition terminal.</p>
                                    </div>
                                </label>
                            </div>
                            <p class="text-[11px] text-slate-400 mt-1.5">
                                <i class="fa-solid fa-shield-halved text-indigo-400 mr-1"></i>
                                Uncheck <strong>Web Portal</strong> to enforce Face Recognition only, or uncheck <strong>Face Recognition</strong> to enforce Web Portal only.
                            </p>
                        </div>
                    </div>

                    <!-- Tab: Schedule -->
                    <div id="tab-schedule" class="space-y-3 hidden">
                        <div class="flex items-center justify-between">
                            <div>
                                <h4 class="font-semibold text-sm">Weekly Schedule</h4>
                                <p class="text-xs text-slate-500">
                                    Set Time In / Break / Time Out per day. Mark Rest Day when applicable.
                                </p>
                            </div>
                        </div>
                        <div class="overflow-x-auto rounded-xl border border-slate-200">
                            <table class="w-full text-xs md:text-sm">
                                <thead>
                                    <tr class="text-slate-500 bg-slate-50">
                                        <th class="text-left py-2 px-3">Day</th>
                                        <th class="text-center py-2 px-3">Rest Day</th>
                                        <th class="text-left py-2 px-3">Time In</th>
                                        <th class="text-left py-2 px-3">Break In</th>
                                        <th class="text-left py-2 px-3">Break Out</th>
                                        <th class="text-left py-2 px-3">Time Out</th>
                                        <th class="text-left py-2 px-3 whitespace-nowrap">Location Requirement</th>
                                    </tr>
                                </thead>
                                <tbody class="align-middle">
                                    <tr>
                                        <td class="py-1 px-3 font-medium">Monday</td>
                                        <td class="py-1 px-3 text-center">
                                            <label class="inline-flex items-center gap-1 text-xs text-slate-600 cursor-pointer">
                                                <input type="checkbox" id="sched-mon-rest" class="h-4 w-4 rounded">
                                                <span>RD</span>
                                            </label>
                                        </td>
                                        <td class="py-1 px-3"><input type="time" id="sched-mon-time-in" class="input !py-1 !px-2" /></td>
                                        <td class="py-1 px-3"><input type="time" id="sched-mon-break-in" class="input !py-1 !px-2" /></td>
                                        <td class="py-1 px-3"><input type="time" id="sched-mon-break-out" class="input !py-1 !px-2" /></td>
                                        <td class="py-1 px-3"><input type="time" id="sched-mon-time-out" class="input !py-1 !px-2" /></td>
                                        <td class="py-1 px-3">
                                            <div class="flex items-center gap-1.5 min-w-[210px]">
                                                <select id="sched-mon-loc-mode" class="input !py-1 !px-2 text-xs !w-auto">
                                                    <option value="default">Default Location</option>
                                                    <option value="custom">Custom Area...</option>
                                                    <option value="off">Off (No GPS / WFH)</option>
                                                </select>
                                                <button type="button" id="sched-mon-loc-btn" class="px-2 py-1 rounded text-xs border border-indigo-200 bg-indigo-50 text-indigo-700 hover:bg-indigo-100 hidden flex items-center gap-1 whitespace-nowrap" title="Set or edit custom location for Monday">
                                                    <i class="fa fa-location-dot text-indigo-600"></i>
                                                    <span id="sched-mon-loc-badge">Set Pin</span>
                                                </button>
                                                <input type="hidden" id="sched-mon-geo-lat" />
                                                <input type="hidden" id="sched-mon-geo-lng" />
                                                <input type="hidden" id="sched-mon-geo-radius" value="100" />
                                                <input type="hidden" id="sched-mon-geo-address" />
                                            </div>
                                        </td>
                                    </tr>
                                    <tr>
                                        <td class="py-1 px-3 font-medium">Tuesday</td>
                                        <td class="py-1 px-3 text-center">
                                            <label class="inline-flex items-center gap-1 text-xs text-slate-600 cursor-pointer">
                                                <input type="checkbox" id="sched-tue-rest" class="h-4 w-4 rounded">
                                                <span>RD</span>
                                            </label>
                                        </td>
                                        <td class="py-1 px-3"><input type="time" id="sched-tue-time-in" class="input !py-1 !px-2" /></td>
                                        <td class="py-1 px-3"><input type="time" id="sched-tue-break-in" class="input !py-1 !px-2" /></td>
                                        <td class="py-1 px-3"><input type="time" id="sched-tue-break-out" class="input !py-1 !px-2" /></td>
                                        <td class="py-1 px-3"><input type="time" id="sched-tue-time-out" class="input !py-1 !px-2" /></td>
                                        <td class="py-1 px-3">
                                            <div class="flex items-center gap-1.5 min-w-[210px]">
                                                <select id="sched-tue-loc-mode" class="input !py-1 !px-2 text-xs !w-auto">
                                                    <option value="default">Default Location</option>
                                                    <option value="custom">Custom Area...</option>
                                                    <option value="off">Off (No GPS / WFH)</option>
                                                </select>
                                                <button type="button" id="sched-tue-loc-btn" class="px-2 py-1 rounded text-xs border border-indigo-200 bg-indigo-50 text-indigo-700 hover:bg-indigo-100 hidden flex items-center gap-1 whitespace-nowrap" title="Set or edit custom location for Tuesday">
                                                    <i class="fa fa-location-dot text-indigo-600"></i>
                                                    <span id="sched-tue-loc-badge">Set Pin</span>
                                                </button>
                                                <input type="hidden" id="sched-tue-geo-lat" />
                                                <input type="hidden" id="sched-tue-geo-lng" />
                                                <input type="hidden" id="sched-tue-geo-radius" value="100" />
                                                <input type="hidden" id="sched-tue-geo-address" />
                                            </div>
                                        </td>
                                    </tr>
                                    <tr>
                                        <td class="py-1 px-3 font-medium">Wednesday</td>
                                        <td class="py-1 px-3 text-center">
                                            <label class="inline-flex items-center gap-1 text-xs text-slate-600 cursor-pointer">
                                                <input type="checkbox" id="sched-wed-rest" class="h-4 w-4 rounded">
                                                <span>RD</span>
                                            </label>
                                        </td>
                                        <td class="py-1 px-3"><input type="time" id="sched-wed-time-in" class="input !py-1 !px-2" /></td>
                                        <td class="py-1 px-3"><input type="time" id="sched-wed-break-in" class="input !py-1 !px-2" /></td>
                                        <td class="py-1 px-3"><input type="time" id="sched-wed-break-out" class="input !py-1 !px-2" /></td>
                                        <td class="py-1 px-3"><input type="time" id="sched-wed-time-out" class="input !py-1 !px-2" /></td>
                                        <td class="py-1 px-3">
                                            <div class="flex items-center gap-1.5 min-w-[210px]">
                                                <select id="sched-wed-loc-mode" class="input !py-1 !px-2 text-xs !w-auto">
                                                    <option value="default">Default Location</option>
                                                    <option value="custom">Custom Area...</option>
                                                    <option value="off">Off (No GPS / WFH)</option>
                                                </select>
                                                <button type="button" id="sched-wed-loc-btn" class="px-2 py-1 rounded text-xs border border-indigo-200 bg-indigo-50 text-indigo-700 hover:bg-indigo-100 hidden flex items-center gap-1 whitespace-nowrap" title="Set or edit custom location for Wednesday">
                                                    <i class="fa fa-location-dot text-indigo-600"></i>
                                                    <span id="sched-wed-loc-badge">Set Pin</span>
                                                </button>
                                                <input type="hidden" id="sched-wed-geo-lat" />
                                                <input type="hidden" id="sched-wed-geo-lng" />
                                                <input type="hidden" id="sched-wed-geo-radius" value="100" />
                                                <input type="hidden" id="sched-wed-geo-address" />
                                            </div>
                                        </td>
                                    </tr>
                                    <tr>
                                        <td class="py-1 px-3 font-medium">Thursday</td>
                                        <td class="py-1 px-3 text-center">
                                            <label class="inline-flex items-center gap-1 text-xs text-slate-600 cursor-pointer">
                                                <input type="checkbox" id="sched-thu-rest" class="h-4 w-4 rounded">
                                                <span>RD</span>
                                            </label>
                                        </td>
                                        <td class="py-1 px-3"><input type="time" id="sched-thu-time-in" class="input !py-1 !px-2" /></td>
                                        <td class="py-1 px-3"><input type="time" id="sched-thu-break-in" class="input !py-1 !px-2" /></td>
                                        <td class="py-1 px-3"><input type="time" id="sched-thu-break-out" class="input !py-1 !px-2" /></td>
                                        <td class="py-1 px-3"><input type="time" id="sched-thu-time-out" class="input !py-1 !px-2" /></td>
                                        <td class="py-1 px-3">
                                            <div class="flex items-center gap-1.5 min-w-[210px]">
                                                <select id="sched-thu-loc-mode" class="input !py-1 !px-2 text-xs !w-auto">
                                                    <option value="default">Default Location</option>
                                                    <option value="custom">Custom Area...</option>
                                                    <option value="off">Off (No GPS / WFH)</option>
                                                </select>
                                                <button type="button" id="sched-thu-loc-btn" class="px-2 py-1 rounded text-xs border border-indigo-200 bg-indigo-50 text-indigo-700 hover:bg-indigo-100 hidden flex items-center gap-1 whitespace-nowrap" title="Set or edit custom location for Thursday">
                                                    <i class="fa fa-location-dot text-indigo-600"></i>
                                                    <span id="sched-thu-loc-badge">Set Pin</span>
                                                </button>
                                                <input type="hidden" id="sched-thu-geo-lat" />
                                                <input type="hidden" id="sched-thu-geo-lng" />
                                                <input type="hidden" id="sched-thu-geo-radius" value="100" />
                                                <input type="hidden" id="sched-thu-geo-address" />
                                            </div>
                                        </td>
                                    </tr>
                                    <tr>
                                        <td class="py-1 px-3 font-medium">Friday</td>
                                        <td class="py-1 px-3 text-center">
                                            <label class="inline-flex items-center gap-1 text-xs text-slate-600 cursor-pointer">
                                                <input type="checkbox" id="sched-fri-rest" class="h-4 w-4 rounded">
                                                <span>RD</span>
                                            </label>
                                        </td>
                                        <td class="py-1 px-3"><input type="time" id="sched-fri-time-in" class="input !py-1 !px-2" /></td>
                                        <td class="py-1 px-3"><input type="time" id="sched-fri-break-in" class="input !py-1 !px-2" /></td>
                                        <td class="py-1 px-3"><input type="time" id="sched-fri-break-out" class="input !py-1 !px-2" /></td>
                                        <td class="py-1 px-3"><input type="time" id="sched-fri-time-out" class="input !py-1 !px-2" /></td>
                                        <td class="py-1 px-3">
                                            <div class="flex items-center gap-1.5 min-w-[210px]">
                                                <select id="sched-fri-loc-mode" class="input !py-1 !px-2 text-xs !w-auto">
                                                    <option value="default">Default Location</option>
                                                    <option value="custom">Custom Area...</option>
                                                    <option value="off">Off (No GPS / WFH)</option>
                                                </select>
                                                <button type="button" id="sched-fri-loc-btn" class="px-2 py-1 rounded text-xs border border-indigo-200 bg-indigo-50 text-indigo-700 hover:bg-indigo-100 hidden flex items-center gap-1 whitespace-nowrap" title="Set or edit custom location for Friday">
                                                    <i class="fa fa-location-dot text-indigo-600"></i>
                                                    <span id="sched-fri-loc-badge">Set Pin</span>
                                                </button>
                                                <input type="hidden" id="sched-fri-geo-lat" />
                                                <input type="hidden" id="sched-fri-geo-lng" />
                                                <input type="hidden" id="sched-fri-geo-radius" value="100" />
                                                <input type="hidden" id="sched-fri-geo-address" />
                                            </div>
                                        </td>
                                    </tr>
                                    <tr>
                                        <td class="py-1 px-3 font-medium">Saturday</td>
                                        <td class="py-1 px-3 text-center">
                                            <label class="inline-flex items-center gap-1 text-xs text-slate-600 cursor-pointer">
                                                <input type="checkbox" id="sched-sat-rest" class="h-4 w-4 rounded">
                                                <span>RD</span>
                                            </label>
                                        </td>
                                        <td class="py-1 px-3"><input type="time" id="sched-sat-time-in" class="input !py-1 !px-2" /></td>
                                        <td class="py-1 px-3"><input type="time" id="sched-sat-break-in" class="input !py-1 !px-2" /></td>
                                        <td class="py-1 px-3"><input type="time" id="sched-sat-break-out" class="input !py-1 !px-2" /></td>
                                        <td class="py-1 px-3"><input type="time" id="sched-sat-time-out" class="input !py-1 !px-2" /></td>
                                        <td class="py-1 px-3">
                                            <div class="flex items-center gap-1.5 min-w-[210px]">
                                                <select id="sched-sat-loc-mode" class="input !py-1 !px-2 text-xs !w-auto">
                                                    <option value="default">Default Location</option>
                                                    <option value="custom">Custom Area...</option>
                                                    <option value="off">Off (No GPS / WFH)</option>
                                                </select>
                                                <button type="button" id="sched-sat-loc-btn" class="px-2 py-1 rounded text-xs border border-indigo-200 bg-indigo-50 text-indigo-700 hover:bg-indigo-100 hidden flex items-center gap-1 whitespace-nowrap" title="Set or edit custom location for Saturday">
                                                    <i class="fa fa-location-dot text-indigo-600"></i>
                                                    <span id="sched-sat-loc-badge">Set Pin</span>
                                                </button>
                                                <input type="hidden" id="sched-sat-geo-lat" />
                                                <input type="hidden" id="sched-sat-geo-lng" />
                                                <input type="hidden" id="sched-sat-geo-radius" value="100" />
                                                <input type="hidden" id="sched-sat-geo-address" />
                                            </div>
                                        </td>
                                    </tr>
                                    <tr>
                                        <td class="py-1 px-3 font-medium">Sunday</td>
                                        <td class="py-1 px-3 text-center">
                                            <label class="inline-flex items-center gap-1 text-xs text-slate-600 cursor-pointer">
                                                <input type="checkbox" id="sched-sun-rest" class="h-4 w-4 rounded">
                                                <span>RD</span>
                                            </label>
                                        </td>
                                        <td class="py-1 px-3"><input type="time" id="sched-sun-time-in" class="input !py-1 !px-2" /></td>
                                        <td class="py-1 px-3"><input type="time" id="sched-sun-break-in" class="input !py-1 !px-2" /></td>
                                        <td class="py-1 px-3"><input type="time" id="sched-sun-break-out" class="input !py-1 !px-2" /></td>
                                        <td class="py-1 px-3"><input type="time" id="sched-sun-time-out" class="input !py-1 !px-2" /></td>
                                        <td class="py-1 px-3">
                                            <div class="flex items-center gap-1.5 min-w-[210px]">
                                                <select id="sched-sun-loc-mode" class="input !py-1 !px-2 text-xs !w-auto">
                                                    <option value="default">Default Location</option>
                                                    <option value="custom">Custom Area...</option>
                                                    <option value="off">Off (No GPS / WFH)</option>
                                                </select>
                                                <button type="button" id="sched-sun-loc-btn" class="px-2 py-1 rounded text-xs border border-indigo-200 bg-indigo-50 text-indigo-700 hover:bg-indigo-100 hidden flex items-center gap-1 whitespace-nowrap" title="Set or edit custom location for Sunday">
                                                    <i class="fa fa-location-dot text-indigo-600"></i>
                                                    <span id="sched-sun-loc-badge">Set Pin</span>
                                                </button>
                                                <input type="hidden" id="sched-sun-geo-lat" />
                                                <input type="hidden" id="sched-sun-geo-lng" />
                                                <input type="hidden" id="sched-sun-geo-radius" value="100" />
                                                <input type="hidden" id="sched-sun-geo-address" />
                                            </div>
                                        </td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                    </div>

                    <!-- Tab: Geolocation Area -->
                    <div id="tab-location" class="space-y-4 hidden">
                        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 p-3.5 rounded-xl border border-slate-200 bg-slate-50">
                            <div>
                                <h4 class="font-semibold text-sm text-slate-800">Require Geolocation Area Before Time In</h4>
                                <p class="text-xs text-slate-500">
                                    When enabled, the user must be within the selected map area &amp; radius to Time In.
                                </p>
                            </div>
                            <div>
                                <input type="hidden" id="trackLocation" value="0" />
                                <button type="button" id="trackLocationBtn" class="px-4 py-2 rounded-xl border text-sm font-semibold transition-colors flex items-center gap-2">
                                    <i id="trackLocationIcon" class="fa fa-location-dot"></i>
                                    <span id="trackLocationLabel">Track Location: OFF</span>
                                </button>
                            </div>
                        </div>

                        <!-- Search / Current GPS bar -->
                        <div class="flex flex-col sm:flex-row gap-2">
                            <div class="relative flex-1">
                                <input type="text" id="geoSearchInput" class="input pl-9 !py-2 text-sm" placeholder="Search address, paste Google Maps link (maps.app.goo.gl), or lat, lng..." />
                                <i class="fa fa-search absolute left-3 top-1/2 -translate-y-1/2 text-slate-400 text-sm"></i>
                            </div>
                            <button type="button" id="geoSearchBtn" class="btn btn-light !py-2 text-sm">
                                Search Area
                            </button>
                            <button type="button" id="geoMyLocBtn" class="btn btn-light !py-2 text-sm inline-flex items-center justify-center gap-1.5" title="Center map on your current GPS location">
                                <i class="fa fa-location-crosshairs text-indigo-600"></i> My Location
                            </button>
                        </div>

                        <!-- Map -->
                        <div>
                            <div id="geoMap"></div>
                            <p class="text-xs text-slate-500 mt-1.5">
                                <i class="fa fa-circle-info text-indigo-500 mr-1"></i>
                                Click anywhere on the map or drag the pin to select the allowed Time-In area. The blue circle shows the allowed radius.
                            </p>
                        </div>

                        <!-- Area details & Radius -->
                        <div class="grid md:grid-cols-12 gap-3">
                            <div class="md:col-span-6">
                                <label class="block text-xs font-semibold text-slate-600 mb-1">Selected Area Name / Address</label>
                                <input type="text" id="geoAddress" class="input !py-2 text-sm" placeholder="e.g., Main Office, Chicago IL" />
                            </div>
                            <div class="md:col-span-3">
                                <label class="block text-xs font-semibold text-slate-600 mb-1">Latitude</label>
                                <input type="number" step="any" id="geoLat" class="input !py-2 text-sm" placeholder="e.g. 41.8781" />
                            </div>
                            <div class="md:col-span-3">
                                <label class="block text-xs font-semibold text-slate-600 mb-1">Longitude</label>
                                <input type="number" step="any" id="geoLng" class="input !py-2 text-sm" placeholder="e.g. -87.6298" />
                            </div>
                        </div>

                        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 pt-1">
                            <div class="flex items-center gap-2">
                                <label class="text-xs font-semibold text-slate-600 whitespace-nowrap">Allowed Radius (meters):</label>
                                <input type="number" id="geoRadius" min="10" max="50000" step="10" value="100" class="input !py-1.5 !px-3 w-28 text-sm font-semibold" />
                            </div>
                            <div class="flex flex-wrap items-center gap-1.5">
                                <span class="text-xs text-slate-400 mr-1">Presets:</span>
                                <button type="button" class="radius-preset px-2.5 py-1 rounded-lg text-xs font-medium bg-slate-100 hover:bg-indigo-50 hover:text-indigo-700 border border-slate-200" data-radius="50">50m</button>
                                <button type="button" class="radius-preset px-2.5 py-1 rounded-lg text-xs font-medium bg-slate-100 hover:bg-indigo-50 hover:text-indigo-700 border border-slate-200" data-radius="100">100m</button>
                                <button type="button" class="radius-preset px-2.5 py-1 rounded-lg text-xs font-medium bg-slate-100 hover:bg-indigo-50 hover:text-indigo-700 border border-slate-200" data-radius="250">250m</button>
                                <button type="button" class="radius-preset px-2.5 py-1 rounded-lg text-xs font-medium bg-slate-100 hover:bg-indigo-50 hover:text-indigo-700 border border-slate-200" data-radius="500">500m</button>
                                <button type="button" class="radius-preset px-2.5 py-1 rounded-lg text-xs font-medium bg-slate-100 hover:bg-indigo-50 hover:text-indigo-700 border border-slate-200" data-radius="1000">1km</button>
                            </div>
                        </div>
                    </div>

                    <!-- Tab: Face Registration (Anti-Spoofing Biometrics) -->
                    <div id="tab-face" class="space-y-4 hidden">
                        <!-- Shown when adding a brand new unsaved user -->
                        <div id="faceUnsavedNotice" class="hidden p-5 rounded-2xl border border-amber-200 bg-amber-50/70 text-amber-800 text-xs flex items-start gap-3">
                            <i class="fa-solid fa-circle-info text-base mt-0.5 shrink-0"></i>
                            <div>
                                <div class="font-bold text-sm">Save User Account First</div>
                                <p class="mt-0.5 text-amber-700">
                                    Please click <strong>Save User</strong> to create the employee account first, then open <strong>Edit User &rarr; Face Registration</strong> to enroll their encrypted Face ID biometric vector.
                                </p>
                            </div>
                        </div>

                        <!-- Main Face Registration Workspace -->
                        <div id="faceMainPanel" class="space-y-4">
                            <!-- Status & Security Guarantees Header -->
                            <div class="p-4 rounded-2xl border border-slate-200/90 bg-slate-50/70 space-y-3">
                                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2.5">
                                    <div>
                                        <h4 class="font-bold text-sm text-slate-800 flex items-center gap-2">
                                            <i class="fa-solid fa-shield-halved text-indigo-600"></i>
                                            <span>Anti-Spoofing Face Biometric Enrollment</span>
                                        </h4>
                                        <p class="text-xs text-slate-500 mt-0.5">
                                            Active + passive liveness verified locally. Only an AES-256-GCM encrypted 128-D vector is stored (zero raw images).
                                        </p>
                                    </div>
                                    <span id="faceStatusBadge" class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-xs font-semibold bg-slate-100 text-slate-600 border border-slate-200 shrink-0">
                                        <i class="fa-solid fa-user-shield"></i> Not Registered
                                    </span>
                                </div>

                                <div class="flex flex-wrap items-center gap-1.5 text-[10px] font-bold">
                                    <span class="px-2 py-0.5 rounded-md bg-indigo-50 text-indigo-700 border border-indigo-200/70"><i class="fa-solid fa-eye mr-1"></i>Randomized Active Liveness</span>
                                    <span class="px-2 py-0.5 rounded-md bg-teal-50 text-teal-700 border border-teal-200/70"><i class="fa-solid fa-wave-square mr-1"></i>Passive Anti-Spoof</span>
                                    <span class="px-2 py-0.5 rounded-md bg-emerald-50 text-emerald-700 border border-emerald-200/70"><i class="fa-solid fa-lock mr-1"></i>AES-256-GCM Vectors Only</span>
                                    <span class="px-2 py-0.5 rounded-md bg-purple-50 text-purple-700 border border-purple-200/70"><i class="fa-solid fa-fingerprint mr-1"></i>1:N Duplicate Guard</span>
                                </div>

                                <!-- Stored Biometric Metadata (when registered) -->
                                <div id="faceRegisteredMeta" class="hidden pt-1"></div>
                            </div>

                            <!-- Live Status / Feedback Banner -->
                            <div id="faceFeedbackBox" class="p-3 rounded-xl border border-slate-200 bg-slate-100 text-slate-700 text-xs font-medium space-y-2 transition-colors">
                                <div class="flex items-center gap-2.5">
                                    <i id="faceFeedbackIcon" class="fa-solid fa-circle-info shrink-0"></i>
                                    <span id="faceFeedbackText">Click Start Face Registration to begin liveness-verified enrollment.</span>
                                </div>
                                <div id="faceModelProgressWrap" class="hidden w-full h-1.5 rounded-full bg-indigo-100 overflow-hidden">
                                    <div id="faceModelProgressBar" class="h-full bg-indigo-600 rounded-full transition-all duration-300" style="width: 10%;"></div>
                                </div>
                            </div>

                            <!-- Action Controls -->
                            <div class="flex flex-wrap items-center gap-2.5">
                                <button type="button" id="startFaceRegBtn" class="btn btn-primary text-xs font-bold !py-2.5 !px-4 inline-flex items-center gap-2 shadow-sm disabled:opacity-65 disabled:cursor-not-allowed transition-all">
                                    <i id="startFaceRegBtnIcon" class="fa-solid fa-camera"></i>
                                    <span id="startFaceRegBtnLabel">Start Face Registration</span>
                                </button>
                                <button type="button" id="revokeFaceRegBtn" class="hidden px-3.5 py-2.5 rounded-xl text-xs font-semibold bg-rose-50 hover:bg-rose-100 text-rose-700 border border-rose-200 inline-flex items-center gap-1.5 disabled:opacity-65 disabled:cursor-not-allowed transition-colors">
                                    <i id="revokeFaceRegBtnIcon" class="fa-solid fa-trash-can"></i>
                                    <span id="revokeFaceRegBtnLabel">Remove Face Data</span>
                                </button>
                            </div>

                            <!-- Live Camera Capture Stage -->
                            <div id="faceCaptureStage" class="hidden space-y-3 p-4 rounded-2xl border border-indigo-200/80 bg-slate-900/5">
                                <div class="flex flex-wrap items-center justify-between gap-2">
                                    <div class="flex flex-wrap items-center gap-1.5">
                                        <span id="faceMetricCount" class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[11px] font-semibold bg-amber-50 text-amber-700 border border-amber-200">
                                            <i class="fa-solid fa-circle-exclamation text-[9px]"></i> Scanning...
                                        </span>
                                        <span id="faceMetricLight" class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[11px] font-semibold bg-amber-50 text-amber-700 border border-amber-200">
                                            <i class="fa-solid fa-sun text-[9px]"></i> Lighting
                                        </span>
                                        <span id="faceMetricSharp" class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[11px] font-semibold bg-amber-50 text-amber-700 border border-amber-200">
                                            <i class="fa-solid fa-eye text-[9px]"></i> Clarity
                                        </span>
                                    </div>
                                    <div class="flex items-center gap-2">
                                        <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md bg-slate-800 text-white text-[11px] font-mono font-bold">
                                            <i class="fa-regular fa-clock text-[10px] text-amber-400"></i>
                                            <span id="faceTimerBadge">120s</span>
                                        </span>
                                        <button type="button" id="cancelFaceRegBtn" class="px-2.5 py-1 rounded-lg text-xs font-semibold bg-white hover:bg-rose-50 text-rose-600 border border-rose-200 transition-colors">
                                            <i class="fa-solid fa-xmark mr-1"></i>Stop
                                        </button>
                                    </div>
                                </div>

                                <!-- Mirrored Video Stream + Oval Alignment Overlay -->
                                <div class="relative mx-auto max-w-md aspect-[4/3] rounded-2xl overflow-hidden bg-slate-950 border-2 border-slate-700 shadow-inner">
                                    <video id="faceVideo" autoplay playsinline muted class="w-full h-full object-cover" style="transform: scaleX(-1);"></video>
                                    <div class="absolute inset-0 pointer-events-none flex items-center justify-center">
                                        <div id="faceOvalRing" class="w-44 h-56 sm:w-48 sm:h-60 rounded-[50%] border-[3px] border-dashed border-indigo-400 shadow-[0_0_0_9999px_rgba(15,23,42,0.45)] transition-colors duration-200"></div>
                                    </div>
                                    <div class="absolute bottom-2.5 inset-x-3 pointer-events-none">
                                        <div class="bg-slate-950/80 backdrop-blur-sm text-white rounded-xl px-3.5 py-2 text-center border border-white/10">
                                            <div id="faceOverlayPrompt" class="text-xs sm:text-sm font-bold">Initializing camera...</div>
                                            <div id="faceOverlaySub" class="text-[11px] text-slate-300 mt-0.5">Look directly into the camera</div>
                                        </div>
                                    </div>
                                </div>

                                <!-- 3 Randomized Active Liveness Challenge Steps -->
                                <div id="faceChallengeSteps" class="grid grid-cols-1 sm:grid-cols-3 gap-2"></div>
                            </div>
                        </div>
                    </div>

                    <!-- Modal Footer -->
                    <div class="pt-4 border-t border-slate-100 flex items-center justify-between mt-6">
                        <button type="button" id="resetBtn" class="px-4 py-2 rounded-xl text-xs font-semibold text-slate-500 hover:text-slate-800 hover:bg-slate-100 transition-all inline-flex items-center gap-1.5">
                            <i class="fa fa-rotate-left text-[11px]"></i> Reset
                        </button>
                        <div class="flex items-center gap-2">
                            <button type="button" onclick="document.getElementById('closeModalBtn').click()" class="px-4 py-2 rounded-xl text-xs font-semibold text-slate-600 bg-slate-100 hover:bg-slate-200 transition-all">
                                Cancel
                            </button>
                            <button type="submit" class="btn btn-primary text-xs font-bold !py-2 !px-5 shadow-md shadow-indigo-500/20 inline-flex items-center gap-1.5 transition-all">
                                <i class="fa fa-check"></i> Save User
                            </button>
                        </div>
                    </div>
                </form>
            </div>
        </div>
    </div>

    
    <!-- Location History Logs Modal -->
    <div id="locationLogsModal" class="fixed inset-0 z-[100] hidden">
        <div id="locationLogsBackdrop" class="absolute inset-0 modal-backdrop"></div>
        <div class="absolute inset-0 flex items-start md:items-center justify-center p-3 md:p-6 overflow-y-auto">
            <div id="locationLogsPanel" class="w-full max-w-6xl mx-auto bg-white rounded-2xl shadow-2xl border border-slate-200 modal-enter my-auto flex flex-col max-h-[92vh]">
                <!-- Modal Header -->
                <div class="px-6 py-4 border-b border-slate-100 flex items-center justify-between shrink-0 bg-slate-50/60 rounded-t-2xl">
                    <div class="flex items-center gap-3">
                        <div class="w-10 h-10 rounded-xl bg-teal-50 border border-teal-200 text-teal-600 flex items-center justify-center text-lg">
                            <i class="fa fa-clock-rotate-left"></i>
                        </div>
                        <div>
                            <h3 class="text-lg font-bold text-slate-800">Time-In Geolocation Historical Logs</h3>
                            <p class="text-xs text-slate-500">Historical records of where employees clocked in, coordinates, geofence compliance, and map</p>
                        </div>
                    </div>
                    <div class="flex items-center gap-2">
                        <button type="button" id="exportLogsCsvBtn" class="px-3 py-1.5 rounded-lg bg-emerald-50 hover:bg-emerald-100 text-emerald-700 border border-emerald-200 text-xs font-semibold inline-flex items-center gap-1.5 transition">
                            <i class="fa fa-file-csv"></i> Export CSV
                        </button>
                        <button type="button" id="closeLocationLogsBtn" class="text-slate-400 hover:text-slate-600 p-2 rounded-lg hover:bg-slate-100 transition">
                            <i class="fa fa-times text-lg"></i>
                        </button>
                    </div>
                </div>

                <!-- Modal Body (Scrollable) -->
                <div class="p-5 overflow-y-auto space-y-4 flex-1">
                    <!-- Filters Toolbar -->
                    <div class="p-3.5 bg-slate-50 rounded-xl border border-slate-200/80 flex flex-wrap items-center gap-3 text-sm">
                        <div class="flex-1 min-w-[180px]">
                            <label class="block text-xs font-semibold text-slate-600 mb-1">Employee</label>
                            <select id="logUserFilter" class="input !py-1.5 text-xs bg-white">
                                <option value="">All Employees</option>
                            </select>
                        </div>
                        <div class="w-36">
                            <label class="block text-xs font-semibold text-slate-600 mb-1">From Date</label>
                            <input type="date" id="logDateFrom" class="input !py-1.5 text-xs bg-white" />
                        </div>
                        <div class="w-36">
                            <label class="block text-xs font-semibold text-slate-600 mb-1">To Date</label>
                            <input type="date" id="logDateTo" class="input !py-1.5 text-xs bg-white" />
                        </div>
                        <div class="flex-1 min-w-[160px]">
                            <label class="block text-xs font-semibold text-slate-600 mb-1">Search Keyword</label>
                            <div class="relative">
                                <input type="text" id="logSearchInput" placeholder="Name, address, coords..." class="input !py-1.5 pl-8 text-xs bg-white" />
                                <i class="fa fa-search absolute left-2.5 top-1/2 -translate-y-1/2 text-slate-400 text-xs"></i>
                            </div>
                        </div>
                        <div class="flex items-center gap-2 pt-5">
                            <label class="inline-flex items-center gap-1.5 text-xs font-medium text-slate-700 cursor-pointer">
                                <input type="checkbox" id="logOnlyWithGps" class="rounded border-slate-300 text-teal-600 focus:ring-teal-500" checked />
                                <span>With GPS Only</span>
                            </label>
                        </div>
                        <div class="flex items-center gap-2 pt-5">
                            <button type="button" id="logApplyFiltersBtn" class="px-3.5 py-1.5 rounded-lg bg-teal-600 hover:bg-teal-700 text-white text-xs font-semibold inline-flex items-center gap-1.5 shadow-sm transition">
                                <i class="fa fa-filter"></i> Filter
                            </button>
                            <button type="button" id="logResetFiltersBtn" class="px-3 py-1.5 rounded-lg bg-white hover:bg-slate-100 text-slate-600 border border-slate-200 text-xs font-medium transition">
                                Reset
                            </button>
                        </div>
                    </div>

                    <!-- Map Container -->
                    <div class="rounded-xl border border-slate-200 overflow-hidden shadow-sm relative">
                        <div class="bg-slate-100 px-3.5 py-2 border-b border-slate-200 flex items-center justify-between text-xs font-medium text-slate-700">
                            <span class="inline-flex items-center gap-1.5">
                                <i class="fa fa-map-location-dot text-teal-600"></i> Interactive Clock-In History Map
                            </span>
                            <div class="flex items-center gap-3 text-[11px] text-slate-500">
                                <span class="inline-flex items-center gap-1"><span class="w-2.5 h-2.5 rounded-full bg-emerald-500 inline-block"></span> Inside Geofence</span>
                                <span class="inline-flex items-center gap-1"><span class="w-2.5 h-2.5 rounded-full bg-rose-500 inline-block"></span> Outside Geofence</span>
                                <span class="inline-flex items-center gap-1"><span class="w-2.5 h-2.5 rounded-full bg-indigo-500 inline-block"></span> Standard Punch</span>
                            </div>
                        </div>
                        <div id="locationLogsMap"></div>
                    </div>

                    <!-- Logs Table -->
                    <div class="rounded-xl border border-slate-200 overflow-hidden">
                        <div class="overflow-x-auto">
                            <table class="table w-full text-xs">
                                <thead class="bg-slate-50 text-slate-600 border-b border-slate-200 font-semibold">
                                    <tr>
                                        <th class="py-2.5 px-3">Date / Time In</th>
                                        <th class="py-2.5 px-3">Employee</th>
                                        <th class="py-2.5 px-3">Punch Location & Address</th>
                                        <th class="py-2.5 px-3">Target Geofence Area</th>
                                        <th class="py-2.5 px-3">Status / Distance</th>
                                        <th class="py-2.5 px-3 text-center">Action</th>
                                    </tr>
                                </thead>
                                <tbody id="locationLogsTbody" class="divide-y divide-slate-100">
                                    <tr>
                                        <td colspan="6" class="text-center py-8 text-slate-400">Loading location history…</td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>

                        <!-- Pagination Footer -->
                        <div class="p-3 bg-slate-50 border-t border-slate-200 flex items-center justify-between text-xs text-slate-600">
                            <span id="logSummaryText">Showing 0 logs</span>
                            <div class="flex items-center gap-2">
                                <button type="button" id="logPrevBtn" class="btn btn-light !py-1 !px-2.5 text-xs">
                                    <i class="fa fa-chevron-left mr-1"></i> Prev
                                </button>
                                <span id="logPageIndicator" class="font-medium text-slate-700">1 / 1</span>
                                <button type="button" id="logNextBtn" class="btn btn-light !py-1 !px-2.5 text-xs">
                                    Next <i class="fa fa-chevron-right ml-1"></i>
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <?= script_list() ?>
    <script src="../assets/js/face_registration.js?v=20261211_v3"></script>

    <script>
        // ------- State -------
        let currentPage = 1,
            totalPages = 1,
            totalItems = 0,
            pageSize = 10;
        let searchTerm = '',
            sortBy = 'user_id',
            sortDir = 'desc';

        const tbody = document.getElementById('usersTbody');
        const pageIndicator = document.getElementById('pageIndicator');
        const resultInfo = document.getElementById('resultInfo');
        const prevBtn = document.getElementById('prevBtn');
        const nextBtn = document.getElementById('nextBtn');
        const pageSizeSel = document.getElementById('pageSize');
        const searchInput = document.getElementById('searchInput');

        const hdrId = document.getElementById('sort-user_id');
        const hdrUsername = document.getElementById('sort-username');
        const hdrEmail = document.getElementById('sort-email');
        const hdrDept = document.getElementById('sort-dept_name');
        const hdrStatus = document.getElementById('sort-status');
        const hdrGeo = document.getElementById('sort-track_location');
        const allHdrs = [hdrId, hdrUsername, hdrEmail, hdrDept, hdrStatus, hdrGeo];

        // Modal + form
        const modal = document.getElementById('userModal');
        const modalBackdrop = document.getElementById('modalBackdrop');
        const modalPanel = document.getElementById('modalPanel');
        const modalTitle = document.getElementById('modalTitle');
        const addBtn = document.getElementById('addBtn');
        const closeModalBtn = document.getElementById('closeModalBtn');

        const userForm = document.getElementById('userForm');
        const userId = document.getElementById('userId');
        const username = document.getElementById('username');
        const email = document.getElementById('email');
        const password = document.getElementById('password');
        const lastName = document.getElementById('lastName');
        const firstName = document.getElementById('firstName');
        const middleName = document.getElementById('middleName');
        const departmentId = document.getElementById('departmentId');
        const monthlySalary = document.getElementById('monthlySalary');
        const isPartTime = document.getElementById('isPartTime');
        const isFlexibleTime = document.getElementById('isFlexibleTime');
        const allowWebTimeIn = document.getElementById('allowWebTimeIn');
        const allowFaceTimeIn = document.getElementById('allowFaceTimeIn');
        const status = document.getElementById('status');

        // Avatar upload elements
        const userImageFile = document.getElementById('userImageFile');
        const currentUserImage = document.getElementById('currentUserImage');
        const removeUserImage = document.getElementById('removeUserImage');
        const uploadUserImageBtn = document.getElementById('uploadUserImageBtn');
        const removeUserImageBtn = document.getElementById('removeUserImageBtn');
        const userAvatarPreviewImg = document.getElementById('userAvatarPreviewImg');
        const userAvatarFallback = document.getElementById('userAvatarFallback');
        const userImageHint = document.getElementById('userImageHint');
        let avatarObjectUrl = null;

        function resolveUserImgSrc(path) {
            if (!path) return '';
            const p = String(path).trim();
            if (!p) return '';
            if (/^(https?:\/\/|blob:|data:|\/)/i.test(p)) return p;
            return '../' + p.replace(/^\/+/, '');
        }

        function setAvatarPreview(src, labelText = '') {
            if (src) {
                userAvatarPreviewImg.src = src;
                userAvatarPreviewImg.classList.remove('hidden');
                userAvatarFallback.classList.add('hidden');
                removeUserImageBtn.classList.remove('hidden');
                userImageHint.textContent = labelText || 'Current profile photo loaded.';
            } else {
                userAvatarPreviewImg.src = '';
                userAvatarPreviewImg.classList.add('hidden');
                userAvatarFallback.classList.remove('hidden');
                removeUserImageBtn.classList.add('hidden');
                userImageHint.textContent = 'JPG, PNG, WEBP, or GIF · Max 5 MB';
            }
        }

        userAvatarPreviewImg.addEventListener('error', () => {
            userAvatarPreviewImg.classList.add('hidden');
            userAvatarFallback.classList.remove('hidden');
        });

        uploadUserImageBtn.addEventListener('click', () => userImageFile.click());

        userImageFile.addEventListener('change', () => {
            const file = userImageFile.files && userImageFile.files[0];
            if (!file) return;
            const allowed = ['image/jpeg', 'image/png', 'image/webp', 'image/gif'];
            if (!allowed.includes(file.type)) {
                alert('Unsupported image format. Please choose a JPG, PNG, WEBP, or GIF file.');
                userImageFile.value = '';
                return;
            }
            if (file.size > 5 * 1024 * 1024) {
                alert('Image is too large. Maximum allowed size is 5 MB.');
                userImageFile.value = '';
                return;
            }
            if (avatarObjectUrl) URL.revokeObjectURL(avatarObjectUrl);
            avatarObjectUrl = URL.createObjectURL(file);
            removeUserImage.value = '0';
            setAvatarPreview(avatarObjectUrl, `Selected: ${file.name}`);
        });

        removeUserImageBtn.addEventListener('click', () => {
            if (avatarObjectUrl) {
                URL.revokeObjectURL(avatarObjectUrl);
                avatarObjectUrl = null;
            }
            userImageFile.value = '';
            currentUserImage.value = '';
            removeUserImage.value = '1';
            setAvatarPreview('');
        });

        // Geolocation elements
        const trackLocation = document.getElementById('trackLocation');
        const trackLocationBtn = document.getElementById('trackLocationBtn');
        const trackLocationIcon = document.getElementById('trackLocationIcon');
        const trackLocationLabel = document.getElementById('trackLocationLabel');
        const openGeoTabBtn = document.getElementById('openGeoTabBtn');
        const infoGeoIcon = document.getElementById('infoGeoIcon');
        const infoGeoSummary = document.getElementById('infoGeoSummary');
        const infoGeoBadge = document.getElementById('infoGeoBadge');

        const geoSearchInput = document.getElementById('geoSearchInput');
        const geoSearchBtn = document.getElementById('geoSearchBtn');
        const geoMyLocBtn = document.getElementById('geoMyLocBtn');
        const geoAddress = document.getElementById('geoAddress');
        const geoLat = document.getElementById('geoLat');
        const geoLng = document.getElementById('geoLng');
        const geoRadius = document.getElementById('geoRadius');
        const radiusPresets = document.querySelectorAll('.radius-preset');

        const resetBtn = document.getElementById('resetBtn');
        const togglePwd = document.getElementById('togglePwd');
        const pwdReq = document.getElementById('pwdReq');
        const pwdHint = document.getElementById('pwdHint');

        // Default map coordinates (Chicago, IL / configurable)
        const DEFAULT_LAT = 41.878113;
        const DEFAULT_LNG = -87.629799;

        let geoMap = null;
        let geoMarker = null;
        let geoCircle = null;

        function initGeoMap() {
            if (geoMap) return;
            geoMap = L.map('geoMap', { zoomControl: true }).setView([DEFAULT_LAT, DEFAULT_LNG], 15);
            L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
                maxZoom: 19,
                attribution: '&copy; OpenStreetMap'
            }).addTo(geoMap);

            geoMarker = L.marker([DEFAULT_LAT, DEFAULT_LNG], { draggable: true }).addTo(geoMap);
            geoCircle = L.circle([DEFAULT_LAT, DEFAULT_LNG], {
                radius: Number(geoRadius.value || 100),
                color: '#4f46e5',
                fillColor: '#6366f1',
                fillOpacity: 0.18,
                weight: 2
            }).addTo(geoMap);

            geoMap.on('click', (e) => {
                setGeoPin(e.latlng.lat, e.latlng.lng, true, true);
            });

            geoMarker.on('dragend', () => {
                const pos = geoMarker.getLatLng();
                setGeoPin(pos.lat, pos.lng, false, true);
            });
        }

        async function reverseGeocodeArea(lat, lng) {
            try {
                const res = await fetch(`https://nominatim.openstreetmap.org/reverse?format=jsonv2&lat=${encodeURIComponent(lat)}&lon=${encodeURIComponent(lng)}&zoom=17&addressdetails=1`, {
                    headers: { 'Accept-Language': 'en' }
                });
                if (!res.ok) return;
                const j = await res.json();
                if (j && j.display_name) {
                    geoAddress.value = j.display_name;
                    updateInfoGeoSummary();
                }
            } catch (e) {
                console.warn('Reverse geocode error:', e);
            }
        }

        function setGeoPin(lat, lng, pan = true, fetchAddress = false) {
            initGeoMap();
            const nLat = Number(lat);
            const nLng = Number(lng);
            if (isNaN(nLat) || isNaN(nLng)) return;

            geoLat.value = nLat.toFixed(6);
            geoLng.value = nLng.toFixed(6);
            geoMarker.setLatLng([nLat, nLng]);
            geoCircle.setLatLng([nLat, nLng]);
            geoCircle.setRadius(Number(geoRadius.value || 100));

            if (pan) {
                geoMap.setView([nLat, nLng], Math.max(geoMap.getZoom(), 15));
            }
            if (fetchAddress) {
                reverseGeocodeArea(nLat, nLng);
            }
            updateInfoGeoSummary();
        }

        function updateInfoGeoSummary() {
            const isOn = trackLocation.value === '1';
            const r = Number(geoRadius.value || 100);
            const addr = geoAddress.value.trim();
            const hasCoords = geoLat.value !== '' && geoLng.value !== '';

            if (isOn) {
                trackLocationBtn.className = 'px-4 py-2 rounded-xl border border-indigo-300 bg-indigo-600 text-white text-sm font-semibold transition-colors flex items-center gap-2 shadow-sm';
                trackLocationIcon.className = 'fa fa-location-dot text-white';
                trackLocationLabel.textContent = 'Track Location: ON';

                infoGeoIcon.className = 'fa fa-location-dot text-indigo-600';
                infoGeoSummary.textContent = addr ? addr : (hasCoords ? `${Number(geoLat.value).toFixed(4)}, ${Number(geoLng.value).toFixed(4)}` : 'Select Area on Map');
                infoGeoBadge.className = 'text-xs px-2 py-0.5 rounded-full bg-indigo-600 text-white font-semibold shrink-0';
                infoGeoBadge.textContent = `${r}m`;
            } else {
                trackLocationBtn.className = 'px-4 py-2 rounded-xl border border-slate-300 bg-white text-slate-700 text-sm font-semibold transition-colors flex items-center gap-2';
                trackLocationIcon.className = 'fa fa-location-dot text-slate-400';
                trackLocationLabel.textContent = 'Track Location: OFF';

                infoGeoIcon.className = 'fa fa-location-dot text-slate-400';
                infoGeoSummary.textContent = addr ? addr : 'Configure Area';
                infoGeoBadge.className = 'text-xs px-2 py-0.5 rounded-full bg-slate-200 text-slate-600 font-semibold shrink-0';
                infoGeoBadge.textContent = 'Off';
            }
        }

        function setTrackLocationUI(enabled) {
            const isOn = Number(enabled) === 1;
            trackLocation.value = isOn ? '1' : '0';
            if (isOn && (geoLat.value === '' || geoLng.value === '')) {
                setGeoPin(DEFAULT_LAT, DEFAULT_LNG, true, true);
            }
            updateInfoGeoSummary();
        }

        trackLocationBtn.addEventListener('click', () => {
            const next = trackLocation.value === '1' ? 0 : 1;
            setTrackLocationUI(next);
        });

        openGeoTabBtn.addEventListener('click', () => {
            activateTab('location');
        });

        geoRadius.addEventListener('input', () => {
            const r = Math.max(10, Number(geoRadius.value || 100));
            if (geoCircle) geoCircle.setRadius(r);
            updateInfoGeoSummary();
        });

        geoAddress.addEventListener('input', updateInfoGeoSummary);

        [geoLat, geoLng].forEach(inp => {
            inp.addEventListener('change', () => {
                const lat = parseFloat(geoLat.value);
                const lng = parseFloat(geoLng.value);
                if (!isNaN(lat) && !isNaN(lng)) {
                    setGeoPin(lat, lng, true, false);
                }
            });
        });

        radiusPresets.forEach(btn => {
            btn.addEventListener('click', () => {
                const r = Number(btn.dataset.radius || 100);
                geoRadius.value = String(r);
                if (geoCircle) geoCircle.setRadius(r);
                updateInfoGeoSummary();
            });
        });

        function looksLikeMapLinkOrCoords(raw) {
            const s = (raw || '').trim();
            if (!s) return false;
            if (/^\s*-?\d{1,2}(?:\.\d+)?\s*[,\s]+\s*-?\d{1,3}(?:\.\d+)?\s*$/.test(s)) return true;
            if (/https?:\/\/(?:maps\.app\.goo\.gl|goo\.gl\/maps|g\.co\/|(?:www\.|maps\.)?google\.[a-z]{2,3}(?:\.[a-z]{2})?\/maps)/i.test(s)) return true;
            return false;
        }

        async function resolveMapQueryToCoords(q) {
            const trimmed = (q || '').trim();
            if (!trimmed) return null;

            // 1. Direct lat, lng coordinates
            const directMatch = trimmed.match(/^\s*(-?\d{1,2}(?:\.\d+)?)\s*[,\s]+\s*(-?\d{1,3}(?:\.\d+)?)\s*$/);
            if (directMatch) {
                const lat = parseFloat(directMatch[1]);
                const lng = parseFloat(directMatch[2]);
                if (isFinite(lat) && isFinite(lng) && lat >= -90 && lat <= 90 && lng >= -180 && lng <= 180) {
                    return { lat, lng, displayName: null, reverseGeocode: true };
                }
            }

            // 2. Google Maps URL or shortened link (maps.app.goo.gl, goo.gl/maps, google.com/maps)
            if (/https?:\/\/(?:maps\.app\.goo\.gl|goo\.gl|g\.co|(?:www\.|maps\.)?google\.[a-z]{2,3}(?:\.[a-z]{2})?)/i.test(trimmed)) {
                const res = await fetch('../api/resolve_map_link.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    credentials: 'same-origin',
                    body: JSON.stringify({ input: trimmed })
                });
                const json = await res.json();
                if (!json.success || !json.data) {
                    throw new Error(json.error || 'Could not resolve coordinates from that Google Maps link.');
                }
                return {
                    lat: Number(json.data.lat),
                    lng: Number(json.data.lng),
                    displayName: json.data.label || null,
                    reverseGeocode: !json.data.label
                };
            }

            // 3. Fallback: Nominatim address search
            const res = await fetch(`https://nominatim.openstreetmap.org/search?format=jsonv2&limit=1&q=${encodeURIComponent(trimmed)}`, {
                headers: { 'Accept-Language': 'en' }
            });
            const list = await res.json();
            if (!Array.isArray(list) || !list.length) {
                return null;
            }
            return {
                lat: parseFloat(list[0].lat),
                lng: parseFloat(list[0].lon),
                displayName: list[0].display_name || trimmed,
                reverseGeocode: false
            };
        }

        async function searchLocationOnMap() {
            const q = geoSearchInput.value.trim();
            if (!q) return;
            geoSearchBtn.disabled = true;
            geoSearchBtn.textContent = 'Locating…';
            try {
                const hit = await resolveMapQueryToCoords(q);
                if (!hit) {
                    alert('No matching location found. Try a more specific address, Google Maps link, or lat, lng coordinates.');
                    return;
                }
                if (hit.displayName) {
                    geoAddress.value = hit.displayName;
                }
                setGeoPin(hit.lat, hit.lng, true, Boolean(hit.reverseGeocode));
                if (trackLocation.value !== '1') {
                    setTrackLocationUI(1);
                }
            } catch (e) {
                alert(e.message || 'Failed to locate address or map link.');
            } finally {
                geoSearchBtn.disabled = false;
                geoSearchBtn.textContent = 'Search Area';
            }
        }

        geoSearchBtn.addEventListener('click', searchLocationOnMap);
        geoSearchInput.addEventListener('keydown', (e) => {
            if (e.key === 'Enter') {
                e.preventDefault();
                searchLocationOnMap();
            }
        });
        geoSearchInput.addEventListener('paste', (e) => {
            const pasted = (e.clipboardData && e.clipboardData.getData('text')) || '';
            if (looksLikeMapLinkOrCoords(pasted)) {
                setTimeout(() => searchLocationOnMap(), 50);
            }
        });

        geoMyLocBtn.addEventListener('click', () => {
            if (!navigator.geolocation) {
                alert('Geolocation is not supported by your browser.');
                return;
            }
            geoMyLocBtn.disabled = true;
            navigator.geolocation.getCurrentPosition(
                (pos) => {
                    geoMyLocBtn.disabled = false;
                    setGeoPin(pos.coords.latitude, pos.coords.longitude, true, true);
                    if (trackLocation.value !== '1') {
                        setTrackLocationUI(1);
                    }
                },
                (err) => {
                    geoMyLocBtn.disabled = false;
                    alert('Could not get your current location: ' + (err.message || 'Permission denied'));
                },
                { enableHighAccuracy: true, timeout: 10000 }
            );
        });

        // Tabs
        const tabButtons = document.querySelectorAll('.tab-btn');
        const tabInfo = document.getElementById('tab-info');
        const tabSchedule = document.getElementById('tab-schedule');
        const tabLocation = document.getElementById('tab-location');
        const tabFace = document.getElementById('tab-face');

        function activateTab(name) {
            tabButtons.forEach(btn => {
                const isActive = btn.dataset.tab === name;
                btn.classList.toggle('tab-btn-active', isActive);
            });
            tabInfo.classList.toggle('hidden', name !== 'info');
            tabSchedule.classList.toggle('hidden', name !== 'schedule');
            tabLocation.classList.toggle('hidden', name !== 'location');
            if (tabFace) tabFace.classList.toggle('hidden', name !== 'face');

            if (name !== 'face' && window.WorkSyncFaceReg) {
                window.WorkSyncFaceReg.stopCameraAndPurge();
            }

            if (name === 'face' && window.WorkSyncFaceReg) {
                window.WorkSyncFaceReg.loadStatus(userId.value);
            }

            if (name === 'location') {
                initGeoMap();
                setTimeout(() => {
                    geoMap.invalidateSize();
                    const lat = parseFloat(geoLat.value);
                    const lng = parseFloat(geoLng.value);
                    if (!isNaN(lat) && !isNaN(lng)) {
                        geoMap.setView([lat, lng], Math.max(geoMap.getZoom(), 15));
                    }
                }, 150);
            }
        }

        tabButtons.forEach(btn => {
            btn.addEventListener('click', () => {
                const name = btn.dataset.tab || 'info';
                activateTab(name);
            });
        });

        // ===== Weekly schedule controls =====
        const scheduleRows = [
            { dow: 1, key: 'mon' },
            { dow: 2, key: 'tue' },
            { dow: 3, key: 'wed' },
            { dow: 4, key: 'thu' },
            { dow: 5, key: 'fri' },
            { dow: 6, key: 'sat' },
            { dow: 7, key: 'sun' },
        ];

        const scheduleInputs = scheduleRows.map(row => ({
            dow: row.dow,
            key: row.key,
            rest: document.getElementById(`sched-${row.key}-rest`),
            timeIn: document.getElementById(`sched-${row.key}-time-in`),
            breakIn: document.getElementById(`sched-${row.key}-break-in`),
            breakOut: document.getElementById(`sched-${row.key}-break-out`),
            timeOut: document.getElementById(`sched-${row.key}-time-out`),
            locMode: document.getElementById(`sched-${row.key}-loc-mode`),
            locBtn: document.getElementById(`sched-${row.key}-loc-btn`),
            locBadge: document.getElementById(`sched-${row.key}-loc-badge`),
            geoLat: document.getElementById(`sched-${row.key}-geo-lat`),
            geoLng: document.getElementById(`sched-${row.key}-geo-lng`),
            geoRadius: document.getElementById(`sched-${row.key}-geo-radius`),
            geoAddress: document.getElementById(`sched-${row.key}-geo-address`),
        }));

        function updateDayLocUI(r) {
            if (!r.locMode) return;
            const mode = r.locMode.value;
            if (mode === 'custom') {
                if (r.locBtn) r.locBtn.classList.remove('hidden');
                const hasCoord = r.geoLat && r.geoLat.value && r.geoLng && r.geoLng.value;
                const label = r.geoAddress && r.geoAddress.value
                    ? r.geoAddress.value.substring(0, 16) + (r.geoAddress.value.length > 16 ? '...' : '')
                    : (hasCoord ? `${Number(r.geoLat.value).toFixed(2)}, ${Number(r.geoLng.value).toFixed(2)}` : 'Set Pin');
                if (r.locBadge) r.locBadge.textContent = label;
                if (r.locBtn) {
                    r.locBtn.classList.toggle('border-emerald-300', !!hasCoord);
                    r.locBtn.classList.toggle('bg-emerald-50', !!hasCoord);
                    r.locBtn.classList.toggle('text-emerald-700', !!hasCoord);
                }
            } else {
                if (r.locBtn) r.locBtn.classList.add('hidden');
            }
        }

        function clearScheduleForm() {
            scheduleInputs.forEach(r => {
                if (r.rest) r.rest.checked = false;
                if (r.timeIn) r.timeIn.value = '';
                if (r.breakIn) r.breakIn.value = '';
                if (r.breakOut) r.breakOut.value = '';
                if (r.timeOut) r.timeOut.value = '';
                if (r.locMode) r.locMode.value = 'default';
                if (r.geoLat) r.geoLat.value = '';
                if (r.geoLng) r.geoLng.value = '';
                if (r.geoRadius) r.geoRadius.value = '100';
                if (r.geoAddress) r.geoAddress.value = '';
                updateDayLocUI(r);
            });
        }

        function applyScheduleToForm(scheduleArray) {
            clearScheduleForm();
            if (!Array.isArray(scheduleArray)) return;
            scheduleArray.forEach(item => {
                const dow = Number(item.day_of_week ?? item.dow ?? 0);
                const row = scheduleInputs.find(r => r.dow === dow);
                if (!row) return;

                const isRest = Number(item.is_rest_day ?? item.rest_day ?? item.is_rest ?? 0) === 1;
                if (row.rest) row.rest.checked = isRest;
                if (row.timeIn) row.timeIn.value = item.time_in || '';
                if (row.breakIn) row.breakIn.value = item.break_in || '';
                if (row.breakOut) row.breakOut.value = item.break_out || '';
                if (row.timeOut) row.timeOut.value = item.time_out || '';

                const track = Number(item.track_location ?? 0);
                const mode = item.location_mode || (track === 0 ? 'off' : 'default');
                if (row.locMode) {
                    row.locMode.value = (track === 0) ? 'off' : (mode === 'custom' ? 'custom' : 'default');
                }
                if (row.geoLat) row.geoLat.value = item.geo_lat != null ? item.geo_lat : '';
                if (row.geoLng) row.geoLng.value = item.geo_lng != null ? item.geo_lng : '';
                if (row.geoRadius) row.geoRadius.value = item.geo_radius != null ? item.geo_radius : '100';
                if (row.geoAddress) row.geoAddress.value = item.geo_address || '';

                updateDayLocUI(row);
            });
        }

        function buildSchedulePayload() {
            return scheduleInputs.map(r => {
                const mode = r.locMode ? r.locMode.value : 'default';
                const track = mode === 'off' ? 0 : 1;
                return {
                    day_of_week: r.dow,
                    is_rest_day: r.rest && r.rest.checked ? 1 : 0,
                    time_in: r.timeIn && r.timeIn.value ? r.timeIn.value : '',
                    break_in: r.breakIn && r.breakIn.value ? r.breakIn.value : '',
                    break_out: r.breakOut && r.breakOut.value ? r.breakOut.value : '',
                    time_out: r.timeOut && r.timeOut.value ? r.timeOut.value : '',
                    track_location: track,
                    location_mode: mode,
                    geo_lat: r.geoLat && r.geoLat.value !== '' ? Number(r.geoLat.value) : null,
                    geo_lng: r.geoLng && r.geoLng.value !== '' ? Number(r.geoLng.value) : null,
                    geo_radius: r.geoRadius && r.geoRadius.value !== '' ? Number(r.geoRadius.value) : 100,
                    geo_address: r.geoAddress && r.geoAddress.value ? r.geoAddress.value : null,
                };
            });
        }

        // Setup Day Location Modal
        let activeDayLocRow = null;
        let dayLocMapInstance = null;
        let dayLocMarker = null;
        let dayLocCircle = null;

        const dayLocModal = document.getElementById('dayLocationModal');
        const dayLocModalTitle = document.getElementById('dayLocModalTitle');
        const dayLocSearchInput = document.getElementById('dayLocSearchInput');
        const dayLocSearchBtn = document.getElementById('dayLocSearchBtn');
        const dayLocAddress = document.getElementById('dayLocAddress');
        const dayLocLat = document.getElementById('dayLocLat');
        const dayLocLng = document.getElementById('dayLocLng');
        const dayLocRadius = document.getElementById('dayLocRadius');
        const dayLocModalClose = document.getElementById('dayLocModalClose');
        const dayLocModalCancel = document.getElementById('dayLocModalCancel');
        const dayLocModalSave = document.getElementById('dayLocModalSave');

        function openDayLocModal(r) {
            activeDayLocRow = r;
            const dayNames = { 1: 'Monday', 2: 'Tuesday', 3: 'Wednesday', 4: 'Thursday', 5: 'Friday', 6: 'Saturday', 7: 'Sunday' };
            dayLocModalTitle.textContent = `Custom Location for ${dayNames[r.dow] || 'Day'}`;

            // Initialize values from row or fall back to main geo or Manila
            const initialLat = r.geoLat.value !== '' ? Number(r.geoLat.value) : (geoLat.value !== '' ? Number(geoLat.value) : 14.5995);
            const initialLng = r.geoLng.value !== '' ? Number(r.geoLng.value) : (geoLng.value !== '' ? Number(geoLng.value) : 120.9842);
            const initialRadius = r.geoRadius.value !== '' ? Number(r.geoRadius.value) : 100;
            const initialAddr = r.geoAddress.value || geoAddress.value || '';

            dayLocLat.value = initialLat.toFixed(6);
            dayLocLng.value = initialLng.toFixed(6);
            dayLocRadius.value = initialRadius;
            dayLocAddress.value = initialAddr;
            dayLocSearchInput.value = '';

            dayLocModal.classList.remove('hidden');

            setTimeout(() => {
                if (!dayLocMapInstance) {
                    dayLocMapInstance = L.map('dayLocMap').setView([initialLat, initialLng], 15);
                    L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
                        attribution: '&copy; OpenStreetMap contributors',
                        maxZoom: 19
                    }).addTo(dayLocMapInstance);

                    dayLocMarker = L.marker([initialLat, initialLng], { draggable: true }).addTo(dayLocMapInstance);
                    dayLocCircle = L.circle([initialLat, initialLng], {
                        radius: initialRadius,
                        color: '#6366f1',
                        fillColor: '#818cf8',
                        fillOpacity: 0.2
                    }).addTo(dayLocMapInstance);

                    dayLocMapInstance.on('click', (e) => {
                        setDayLocCoords(e.latlng.lat, e.latlng.lng, true);
                    });

                    dayLocMarker.on('dragend', () => {
                        const pos = dayLocMarker.getLatLng();
                        setDayLocCoords(pos.lat, pos.lng, true);
                    });
                } else {
                    dayLocMapInstance.invalidateSize();
                    dayLocMapInstance.setView([initialLat, initialLng], 15);
                    dayLocMarker.setLatLng([initialLat, initialLng]);
                    dayLocCircle.setLatLng([initialLat, initialLng]);
                    dayLocCircle.setRadius(initialRadius);
                }
            }, 200);
        }

        function setDayLocCoords(lat, lng, fetchAddr = false) {
            dayLocLat.value = Number(lat).toFixed(6);
            dayLocLng.value = Number(lng).toFixed(6);
            const rad = Math.max(10, Number(dayLocRadius.value) || 100);
            if (dayLocMarker) dayLocMarker.setLatLng([lat, lng]);
            if (dayLocCircle) {
                dayLocCircle.setLatLng([lat, lng]);
                dayLocCircle.setRadius(rad);
            }
            if (dayLocMapInstance) dayLocMapInstance.panTo([lat, lng]);

            if (fetchAddr) {
                fetch(`https://nominatim.openstreetmap.org/reverse?format=jsonv2&lat=${lat}&lon=${lng}`)
                    .then(res => res.json())
                    .then(data => {
                        if (data && data.display_name) {
                            dayLocAddress.value = data.display_name;
                        }
                    })
                    .catch(() => {});
            }
        }

        if (dayLocRadius) {
            dayLocRadius.addEventListener('input', () => {
                const rad = Math.max(10, Number(dayLocRadius.value) || 100);
                if (dayLocCircle) dayLocCircle.setRadius(rad);
            });
        }

        async function searchDayLocationOnMap() {
            const q = dayLocSearchInput.value.trim();
            if (!q) return;
            try {
                dayLocSearchBtn.disabled = true;
                dayLocSearchBtn.textContent = '...';
                const hit = await resolveMapQueryToCoords(q);
                if (hit) {
                    if (hit.displayName) {
                        dayLocAddress.value = hit.displayName;
                    }
                    setDayLocCoords(hit.lat, hit.lng, Boolean(hit.reverseGeocode));
                } else {
                    alert('Location not found. Try a landmark, Google Maps link, or lat, lng coordinates.');
                }
            } catch (e) {
                alert(e.message || 'Geocoding service unavailable.');
            } finally {
                dayLocSearchBtn.disabled = false;
                dayLocSearchBtn.textContent = 'Search';
            }
        }

        if (dayLocSearchBtn) {
            dayLocSearchBtn.addEventListener('click', searchDayLocationOnMap);
        }
        if (dayLocSearchInput) {
            dayLocSearchInput.addEventListener('keydown', (e) => {
                if (e.key === 'Enter') {
                    e.preventDefault();
                    searchDayLocationOnMap();
                }
            });
            dayLocSearchInput.addEventListener('paste', (e) => {
                const pasted = (e.clipboardData && e.clipboardData.getData('text')) || '';
                if (looksLikeMapLinkOrCoords(pasted)) {
                    setTimeout(() => searchDayLocationOnMap(), 50);
                }
            });
        }

        function closeDayLocModal() {
            dayLocModal.classList.add('hidden');
            activeDayLocRow = null;
        }

        if (dayLocModalClose) dayLocModalClose.addEventListener('click', closeDayLocModal);
        if (dayLocModalCancel) dayLocModalCancel.addEventListener('click', closeDayLocModal);

        if (dayLocModalSave) {
            dayLocModalSave.addEventListener('click', () => {
                if (!activeDayLocRow) return;
                activeDayLocRow.geoLat.value = dayLocLat.value;
                activeDayLocRow.geoLng.value = dayLocLng.value;
                activeDayLocRow.geoRadius.value = dayLocRadius.value;
                activeDayLocRow.geoAddress.value = dayLocAddress.value;
                updateDayLocUI(activeDayLocRow);
                closeDayLocModal();
            });
        }

        // Wire change listeners on schedule inputs
        scheduleInputs.forEach(r => {
            if (r.locMode) {
                r.locMode.addEventListener('change', () => {
                    updateDayLocUI(r);
                    if (r.locMode.value === 'custom') {
                        openDayLocModal(r);
                    }
                });
            }
            if (r.locBtn) {
                r.locBtn.addEventListener('click', () => {
                    openDayLocModal(r);
                });
            }
        });

        // Helpers
        function escapeHtml(s) {
            return (s ?? '').toString().replace(/[&<>"']/g, m => ({
                '&': '&amp;',
                '<': '&lt;',
                '>': '&gt;',
                '"': '&quot;',
                "'": '&#039;'
            }[m]));
        }

        function resetForm() {
            userId.value = '';
            username.value = '';
            email.value = '';
            password.value = '';
            lastName.value = '';
            firstName.value = '';
            middleName.value = '';
            departmentId.value = '';
            monthlySalary.value = '';
            isPartTime.checked = false;
            isFlexibleTime.checked = false;
            allowWebTimeIn.checked = true;
            allowFaceTimeIn.checked = true;
            status.value = '1';
            if (avatarObjectUrl) {
                URL.revokeObjectURL(avatarObjectUrl);
                avatarObjectUrl = null;
            }
            userImageFile.value = '';
            currentUserImage.value = '';
            removeUserImage.value = '0';
            setAvatarPreview('');
            geoSearchInput.value = '';
            geoAddress.value = '';
            geoLat.value = '';
            geoLng.value = '';
            geoRadius.value = '100';
            setTrackLocationUI(0);
            pwdReq.classList.remove('hidden');
            clearScheduleForm();
            activateTab('info');
            username.focus();
        }

        function openModal(titleText, initialTab = 'info') {
            modalTitle.textContent = titleText;
            modal.classList.remove('hidden');
            modalPanel.classList.remove('modal-exit', 'modal-exit-active');
            modalPanel.classList.add('modal-enter');
            requestAnimationFrame(() => modalPanel.classList.add('modal-enter-active'));
            setTimeout(() => modalPanel.classList.remove('modal-enter', 'modal-enter-active'), 130);
            const isEdit = !!userId.value;
            pwdReq.classList.toggle('hidden', isEdit);
            pwdHint.textContent = isEdit ? 'Leave blank to keep current password.' : 'Required for new users.';
            activateTab(initialTab);
        }

        function closeModal() {
            if (window.WorkSyncFaceReg) {
                window.WorkSyncFaceReg.stopCameraAndPurge();
            }
            modalPanel.classList.add('modal-exit');
            requestAnimationFrame(() => modalPanel.classList.add('modal-exit-active'));
            setTimeout(() => {
                modalPanel.classList.remove('modal-exit', 'modal-exit-active');
                modal.classList.add('hidden');
            }, 130);
        }
        modalBackdrop.addEventListener('click', closeModal);
        closeModalBtn.addEventListener('click', closeModal);
        document.addEventListener('keydown', (e) => {
            if (!modal.classList.contains('hidden') && e.key === 'Escape') closeModal();
        });
        addBtn.addEventListener('click', () => {
            resetForm();
            openModal('Add User', 'info');
        });
        togglePwd.addEventListener('click', () => {
            const isPw = password.getAttribute('type') === 'password';
            password.setAttribute('type', isPw ? 'text' : 'password');
            togglePwd.innerHTML = isPw ? '<i class="fa fa-eye-slash"></i>' : '<i class="fa fa-eye"></i>';
        });
        resetBtn.addEventListener('click', resetForm);

        // Sorting
        function toggleSort(field) {
            if (sortBy === field) sortDir = (sortDir === 'asc' ? 'desc' : 'asc');
            else {
                sortBy = field;
                sortDir = 'asc';
            }
            currentPage = 1;
            loadUsers();
        }

        function updateSortHeaderStyles() {
            allHdrs.forEach(h => h && h.classList.remove('sort-active'));
            const map = {
                'user_id': hdrId,
                'username': hdrUsername,
                'email': hdrEmail,
                'dept_name': hdrDept,
                'status': hdrStatus,
                'track_location': hdrGeo
            };
            const active = map[sortBy];
            if (active) active.classList.add('sort-active');
            allHdrs.forEach(el => {
                if (!el) return;
                const icon = el.querySelector('.sort-arrow i');
                if (!icon) return;
                icon.className = (el === active)
                    ? (sortDir === 'asc' ? 'fa fa-sort-up' : 'fa fa-sort-down')
                    : 'fa fa-sort';
            });
        }
        hdrId.addEventListener('click', () => toggleSort('user_id'));
        hdrUsername.addEventListener('click', () => toggleSort('username'));
        hdrEmail.addEventListener('click', () => toggleSort('email'));
        hdrDept.addEventListener('click', () => toggleSort('dept_name'));
        hdrStatus.addEventListener('click', () => toggleSort('status'));
        hdrGeo.addEventListener('click', () => toggleSort('track_location'));

        // Data loaders
        async function loadDepartments() {
            try {
                const res = await fetch(`../api/user_management.php?action=departments`);
                const json = await res.json();
                if (!json.success) throw new Error(json.error || 'Failed departments');
                const list = json.data || [];
                departmentId.innerHTML =
                    `<option value="">— No department —</option>` +
                    list.map(d => `<option value="${d.id}">${escapeHtml(d.dept_name)}</option>`).join('');
            } catch (e) {
                departmentId.innerHTML = `<option value="">— No department —</option>`;
                console.error(e);
            }
        }

        async function loadUsers() {
            const url =
                `../api/user_management.php?action=list&q=${encodeURIComponent(searchTerm)}&page=${currentPage}` +
                `&limit=${pageSize}&sort_by=${encodeURIComponent(sortBy)}&sort_dir=${encodeURIComponent(sortDir)}`;
            tbody.innerHTML =
                `<tr><td colspan="8" class="text-center text-slate-500 py-8">Loading…</td></tr>`;
            try {
                const res = await fetch(url);
                const json = await res.json();
                if (!json.success) throw new Error(json.error || 'Failed to load');

                const { items, page, pages, total, geo_enabled_count } = json.data;
                currentPage = page;
                totalPages = pages;
                totalItems = total;

                const geoStatsEl = document.getElementById('geoGlobalStats');
                if (geoStatsEl) {
                    const gCount = Number(geo_enabled_count ?? 0);
                    geoStatsEl.className = gCount > 0 ? 'pill badge-geo-on text-xs font-semibold' : 'pill badge-geo-off text-xs font-semibold';
                    geoStatsEl.innerHTML = `<i class="fa fa-location-dot"></i> Location Check Active: ${gCount} / ${total}`;
                }

                if (!items.length) {
                    tbody.innerHTML =
                        `<tr><td colspan="8" class="text-center text-slate-500 py-10">No users found.</td></tr>`;
                } else {
                    tbody.innerHTML = items.map(row => {
                        const uidStr = String(row.user_id);
                        const isChecked = selectedUserIds.has(uidStr) ? 'checked' : '';
                        const fullName = [row.last_name, row.first_name, row.middle_name].filter(Boolean).join(', ');
                        const displayName = fullName || row.username;
                        const initial1 = (row.first_name ? row.first_name[0] : (row.username ? row.username[0] : 'U')).toUpperCase();
                        const initial2 = (row.last_name ? row.last_name[0] : (row.username && row.username.length > 1 ? row.username[1] : '')).toUpperCase();
                        const initials = initial1 + initial2;
                        
                        // ID formatting
                        const shortId = uidStr.length > 8 ? `#${uidStr.slice(-6)}` : `#${uidStr}`;
                        
                        // Role & Work Arrangement badges
                        const roleLower = String(row.role || 'employee').toLowerCase();
                        let roleBadge = `<span class="inline-flex items-center px-2 py-0.5 rounded-md text-[11px] font-semibold bg-slate-100 text-slate-700 border border-slate-200">Employee</span>`;
                        if (roleLower === 'superadmin') {
                            roleBadge = `<span class="inline-flex items-center px-2 py-0.5 rounded-md text-[11px] font-bold bg-purple-50 text-purple-700 border border-purple-200/80">Superadmin</span>`;
                        } else if (roleLower === 'admin') {
                            roleBadge = `<span class="inline-flex items-center px-2 py-0.5 rounded-md text-[11px] font-bold bg-indigo-50 text-indigo-700 border border-indigo-200/80">Admin</span>`;
                        }
                        const workTags = [];
                        if (Number(row.is_part_time ?? 0) === 1) {
                            workTags.push(`<span class="inline-flex items-center px-1.5 py-0.5 rounded-md text-[10px] font-bold bg-amber-50 text-amber-700 border border-amber-200/80">Part-Time</span>`);
                        }
                        if (Number(row.is_flexible_time ?? 0) === 1) {
                            workTags.push(`<span class="inline-flex items-center px-1.5 py-0.5 rounded-md text-[10px] font-bold bg-sky-50 text-sky-700 border border-sky-200/80">Flexible</span>`);
                        }
                        const webOk = Number(row.allow_web_timein ?? 1) === 1;
                        const faceOk = Number(row.allow_face_timein ?? 1) === 1;
                        if (!webOk && faceOk) {
                            workTags.push(`<span class="inline-flex items-center gap-1 px-1.5 py-0.5 rounded-md text-[10px] font-bold bg-violet-50 text-violet-700 border border-violet-200/80" title="Restricted to Face Recognition Kiosk only"><i class="fa-solid fa-camera text-[9px]"></i>Face Only</span>`);
                        } else if (webOk && !faceOk) {
                            workTags.push(`<span class="inline-flex items-center gap-1 px-1.5 py-0.5 rounded-md text-[10px] font-bold bg-emerald-50 text-emerald-700 border border-emerald-200/80" title="Restricted to Web Portal only"><i class="fa-solid fa-globe text-[9px]"></i>Web Only</span>`);
                        } else if (!webOk && !faceOk) {
                            workTags.push(`<span class="inline-flex items-center gap-1 px-1.5 py-0.5 rounded-md text-[10px] font-bold bg-rose-50 text-rose-700 border border-rose-200/80" title="All time-in methods disabled"><i class="fa-solid fa-ban text-[9px]"></i>Time-In Blocked</span>`);
                        }
                        if (workTags.length) {
                            roleBadge = `<div class="flex flex-col items-start gap-1">${roleBadge}<div class="flex flex-wrap gap-1">${workTags.join('')}</div></div>`;
                        }

                        // Status badge
                        const statusBadge = row.status === '1'
                            ? `<span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-xs font-semibold bg-emerald-50 text-emerald-700 border border-emerald-200"><span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span> Active</span>`
                            : `<span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-xs font-semibold bg-slate-100 text-slate-500 border border-slate-200"><span class="w-1.5 h-1.5 rounded-full bg-slate-400"></span> Inactive</span>`;
                        
                        // Geolocation
                        const geoOn = Number(row.track_location ?? 0) === 1;
                        const radius = Number(row.geo_radius || 100);
                        const hasArea = row.geo_lat != null && row.geo_lng != null && row.geo_lat !== '' && row.geo_lng !== '';
                        const areaText = row.geo_address
                            ? row.geo_address
                            : (hasArea ? `${Number(row.geo_lat).toFixed(4)}, ${Number(row.geo_lng).toFixed(4)}` : 'No boundary set');
                        
                        const geoBadge = geoOn
                            ? `<div class="flex flex-col gap-0.5">
                                 <div class="flex items-center gap-1.5">
                                   <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md text-[11px] font-bold bg-teal-50 text-teal-700 border border-teal-200/80">
                                     <i class="fa fa-location-dot text-teal-500 text-[10px]"></i> ${radius}m
                                   </span>
                                   <button type="button" class="text-[11px] font-bold text-rose-600 hover:text-rose-700 inline-flex items-center gap-0.5 transition-colors" title="Stop location check for this user" onclick="toggleUserLocation('${uidStr}', 0)">
                                     <i class="fa fa-ban text-[9px]"></i> Stop
                                   </button>
                                 </div>
                                 <span class="text-[11px] text-slate-400 truncate max-w-[170px]" title="${escapeHtml(areaText)}">${escapeHtml(areaText)}</span>
                               </div>`
                            : `<div class="flex items-center gap-1.5">
                                 <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md text-[11px] font-semibold bg-slate-100 text-slate-500 border border-slate-200/60">
                                   <i class="fa fa-location-dot opacity-40 text-[10px]"></i> Disabled
                                 </span>
                                 <button type="button" class="text-[11px] font-bold text-indigo-600 hover:text-indigo-700 inline-flex items-center gap-0.5 transition-colors" title="Enable location check for this user" onclick="toggleUserLocation('${uidStr}', 1)">
                                   <i class="fa fa-check text-[9px]"></i> Enable
                                 </button>
                               </div>`;

                        const faceRegistered = Number(row.has_face_registered ?? 0) === 1;
                        const faceBtnClass = faceRegistered
                            ? 'bg-emerald-50 hover:bg-emerald-100 text-emerald-600 border border-emerald-200/80'
                            : 'bg-slate-100 hover:bg-slate-200 text-slate-500 border border-slate-200';
                        const faceBtnTitle = faceRegistered
                            ? 'Face ID Registered (AES-256-GCM) — Click to view or re-register'
                            : 'Register Face ID (Anti-Spoofing Biometrics)';

                        const geoBtnClass = geoOn
                            ? 'bg-indigo-50 hover:bg-indigo-100 text-indigo-600 border border-indigo-200/70'
                            : 'bg-slate-100 hover:bg-slate-200 text-slate-500 border border-slate-200';
                        const geoBtnTitle = geoOn
                            ? `Geofence Area: ${areaText} (${radius}m) — Click to view/edit on map`
                            : 'Configure Geolocation Boundary on Map';
                        
                        const dept = row.department_name
                            ? `<span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-lg text-xs font-medium bg-slate-100 text-slate-700"><i class="fa-solid fa-building-user text-[10px] text-slate-400"></i> ${escapeHtml(row.department_name)}</span>`
                            : '<span class="text-slate-400 text-xs italic">—</span>';


                        return `
            <tr class="hover:bg-slate-50/70 transition-colors">
              <td class="text-center">
                <input type="checkbox" class="user-row-check h-4 w-4 rounded border-slate-300 cursor-pointer text-indigo-600 focus:ring-indigo-500" data-uid="${uidStr}" ${isChecked} />
              </td>
              <td class="font-mono text-xs text-slate-500 font-semibold" title="User ID: ${row.user_id}">${shortId}</td>
              <td>
                <div class="flex items-center gap-3">
                  ${row.image
                    ? `<div class="w-8 h-8 rounded-xl overflow-hidden bg-gradient-to-tr from-indigo-500 to-indigo-600 text-white flex items-center justify-center font-bold text-[11px] shadow-sm shrink-0 relative">
                         <img src="${escapeHtml(resolveUserImgSrc(row.image))}" alt="${escapeHtml(displayName)}" class="w-full h-full object-cover" onerror="this.style.display='none';this.nextElementSibling.style.display='flex';" />
                         <span style="display:none" class="w-full h-full items-center justify-center">${initials}</span>
                       </div>`
                    : `<div class="w-8 h-8 rounded-xl bg-gradient-to-tr from-indigo-500 to-indigo-600 text-white flex items-center justify-center font-bold text-[11px] shadow-sm shrink-0">
                         ${initials}
                       </div>`}
                  <div class="min-w-0">
                    <div class="font-semibold text-slate-800 text-sm truncate" title="${escapeHtml(displayName)}">${escapeHtml(displayName)}</div>
                    <div class="text-[11px] text-slate-400 truncate flex items-center gap-1.5">
                      <span class="text-indigo-600 font-medium">@${escapeHtml(row.username)}</span>
                      ${row.email ? `<span class="text-slate-300">•</span><span class="truncate" title="${escapeHtml(row.email)}">${escapeHtml(row.email)}</span>` : ''}
                    </div>
                  </div>
                </div>
              </td>
              <td>${roleBadge}</td>
              <td>${dept}</td>
              <td>${statusBadge}</td>
              <td>${geoBadge}</td>
              <td class="text-center">
                <div class="inline-flex items-center justify-center gap-1.5">
                  <button type="button" class="w-8 h-8 rounded-lg ${faceBtnClass} flex items-center justify-center transition-colors shadow-sm" title="${escapeHtml(faceBtnTitle)}" onclick="editUser('${row.user_id}', 'face')">
                    <i class="fa-solid fa-user-shield text-xs"></i>
                  </button>
                  <button type="button" class="w-8 h-8 rounded-lg ${geoBtnClass} flex items-center justify-center transition-colors shadow-sm" title="${escapeHtml(geoBtnTitle)}" onclick="editUser('${row.user_id}', 'location')">
                    <i class="fa fa-location-dot text-xs"></i>
                  </button>
                  <button type="button" class="w-8 h-8 rounded-lg bg-blue-50 hover:bg-blue-100 text-blue-600 border border-blue-200/70 flex items-center justify-center transition-colors shadow-sm" title="Edit User Information" onclick="editUser('${row.user_id}', 'info')">
                    <i class="fa fa-pen text-xs"></i>
                  </button>
                  <button type="button" class="w-8 h-8 rounded-lg ${row.status === '1' ? 'bg-amber-50 hover:bg-amber-100 text-amber-600 border border-amber-200/70' : 'bg-emerald-50 hover:bg-emerald-100 text-emerald-600 border border-emerald-200/70'} flex items-center justify-center transition-colors shadow-sm" title="Toggle User Active Status" onclick="toggleStatus('${row.user_id}')">
                    <i class="fa fa-toggle-on text-xs"></i>
                  </button>
                  <button type="button" class="w-8 h-8 rounded-lg bg-rose-50 hover:bg-rose-100 text-rose-600 border border-rose-200/70 flex items-center justify-center transition-colors shadow-sm" title="Delete User" onclick="deleteUser('${row.user_id}')">
                    <i class="fa fa-trash text-xs"></i>
                  </button>
                </div>
              </td>
            </tr>
          `;
                    }).join('');
                }

                bindRowSelectionEvents();
                pageIndicator.textContent = `${currentPage} / ${totalPages || 1}`;
                resultInfo.textContent = items.length
                    ? `Showing ${(page - 1) * pageSize + 1}–${(page - 1) * pageSize + items.length} of ${total} entries`
                    : `Showing 0 of ${total} entries`;
                prevBtn.disabled = currentPage <= 1;
                nextBtn.disabled = currentPage >= totalPages;
                updateSortHeaderStyles();
            } catch (e) {
                tbody.innerHTML =
                    `<tr><td colspan="8" class="text-center text-red-600 py-8">${e.message}</td></tr>`;
                pageIndicator.textContent = '—';
                resultInfo.textContent = '';
            }
        }
        window.loadUsers = loadUsers;

        // Selection & Bulk Location Controls
        const selectedUserIds = new Set();
        const selectAllUsersEl = document.getElementById('selectAllUsers');
        const selectedBulkBar = document.getElementById('selectedBulkBar');
        const selectedCountLabel = document.getElementById('selectedCountLabel');
        const stopSelectedGeoBtn = document.getElementById('stopSelectedGeoBtn');
        const enableSelectedGeoBtn = document.getElementById('enableSelectedGeoBtn');
        const clearSelectionBtn = document.getElementById('clearSelectionBtn');
        const stopAllGeoBtn = document.getElementById('stopAllGeoBtn');
        const enableAllGeoBtn = document.getElementById('enableAllGeoBtn');

        function updateSelectionBarUI() {
            const count = selectedUserIds.size;
            if (count > 0) {
                selectedBulkBar.classList.remove('hidden');
                selectedCountLabel.textContent = `${count} user${count === 1 ? '' : 's'} selected`;
            } else {
                selectedBulkBar.classList.add('hidden');
            }
            const pageChecks = [...document.querySelectorAll('.user-row-check')];
            if (selectAllUsersEl) {
                selectAllUsersEl.checked = pageChecks.length > 0 && pageChecks.every(c => c.checked);
            }
        }

        function bindRowSelectionEvents() {
            document.querySelectorAll('.user-row-check').forEach(chk => {
                chk.addEventListener('change', () => {
                    const uid = chk.dataset.uid;
                    if (!uid) return;
                    if (chk.checked) selectedUserIds.add(uid);
                    else selectedUserIds.delete(uid);
                    updateSelectionBarUI();
                });
            });
            updateSelectionBarUI();
        }

        if (selectAllUsersEl) {
            selectAllUsersEl.addEventListener('change', () => {
                const checked = selectAllUsersEl.checked;
                document.querySelectorAll('.user-row-check').forEach(chk => {
                    chk.checked = checked;
                    const uid = chk.dataset.uid;
                    if (!uid) return;
                    if (checked) selectedUserIds.add(uid);
                    else selectedUserIds.delete(uid);
                });
                updateSelectionBarUI();
            });
        }

        if (clearSelectionBtn) {
            clearSelectionBtn.addEventListener('click', () => {
                selectedUserIds.clear();
                document.querySelectorAll('.user-row-check').forEach(c => c.checked = false);
                updateSelectionBarUI();
            });
        }

        async function toggleUserLocation(id, state) {
            try {
                const fd = new FormData();
                fd.append('action', 'toggle_location');
                fd.append('id', id);
                if (state !== undefined && state !== null) {
                    fd.append('state', String(state));
                }
                const res = await fetch(`../api/user_management.php?action=toggle_location`, {
                    method: 'POST',
                    body: fd
                });
                const json = await res.json();
                if (!json.success) throw new Error(json.error || 'Failed to update location check');
                await loadUsers();
            } catch (e) {
                alert(e.message);
            }
        }
        window.toggleUserLocation = toggleUserLocation;

        async function bulkUpdateLocation(mode, newState) {
            if (mode === 'all') {
                const msg = newState === 0
                    ? 'Stop geolocation checking before Time In for ALL users?'
                    : 'Enable geolocation checking before Time In for ALL users?';
                if (!confirm(msg)) return;
            } else if (mode === 'selected') {
                if (selectedUserIds.size === 0) return alert('Please select at least one user.');
                const msg = newState === 0
                    ? `Stop geolocation checking for ${selectedUserIds.size} selected user(s)?`
                    : `Enable geolocation checking for ${selectedUserIds.size} selected user(s)?`;
                if (!confirm(msg)) return;
            }

            try {
                const fd = new FormData();
                fd.append('action', 'bulk_location');
                fd.append('mode', mode);
                fd.append('track_location', String(newState));
                if (mode === 'selected') {
                    fd.append('user_ids', JSON.stringify([...selectedUserIds]));
                }
                const res = await fetch(`../api/user_management.php?action=bulk_location`, {
                    method: 'POST',
                    body: fd
                });
                const json = await res.json();
                if (!json.success) throw new Error(json.error || 'Bulk update failed');
                if (mode === 'selected') {
                    selectedUserIds.clear();
                }
                await loadUsers();
            } catch (e) {
                alert(e.message);
            }
        }

        if (stopAllGeoBtn) stopAllGeoBtn.addEventListener('click', () => bulkUpdateLocation('all', 0));
        if (enableAllGeoBtn) enableAllGeoBtn.addEventListener('click', () => bulkUpdateLocation('all', 1));
        if (stopSelectedGeoBtn) stopSelectedGeoBtn.addEventListener('click', () => bulkUpdateLocation('selected', 0));
        if (enableSelectedGeoBtn) enableSelectedGeoBtn.addEventListener('click', () => bulkUpdateLocation('selected', 1));

        // Actions
        async function editUser(id, initialTab = 'info') {
            try {
                const res = await fetch(`../api/user_management.php?action=get&id=${encodeURIComponent(id)}`);
                const json = await res.json();
                if (!json.success) throw new Error(json.error || 'Failed');

                const row = json.data;
                userId.value = row.user_id;
                username.value = row.username ?? '';
                email.value = row.email ?? '';
                lastName.value = row.last_name ?? '';
                firstName.value = row.first_name ?? '';
                middleName.value = row.middle_name ?? '';
                status.value = row.status ?? '1';
                departmentId.value = row.department_id ?? '';
                monthlySalary.value = (row.monthly_salary !== null && row.monthly_salary !== undefined && row.monthly_salary !== '')
                    ? Number(row.monthly_salary).toFixed(2)
                    : '';
                isPartTime.checked = Number(row.is_part_time ?? 0) === 1;
                isFlexibleTime.checked = Number(row.is_flexible_time ?? 0) === 1;
                allowWebTimeIn.checked = Number(row.allow_web_timein ?? 1) === 1;
                allowFaceTimeIn.checked = Number(row.allow_face_timein ?? 1) === 1;
                password.value = '';

                if (avatarObjectUrl) {
                    URL.revokeObjectURL(avatarObjectUrl);
                    avatarObjectUrl = null;
                }
                userImageFile.value = '';
                currentUserImage.value = row.image || '';
                removeUserImage.value = '0';
                setAvatarPreview(resolveUserImgSrc(row.image || ''));

                geoRadius.value = row.geo_radius ? String(row.geo_radius) : '100';
                geoAddress.value = row.geo_address ?? '';

                const hasCoords = row.geo_lat != null && row.geo_lng != null && row.geo_lat !== '' && row.geo_lng !== '';
                if (hasCoords) {
                    setGeoPin(parseFloat(row.geo_lat), parseFloat(row.geo_lng), true, false);
                } else {
                    setGeoPin(DEFAULT_LAT, DEFAULT_LNG, true, false);
                }
                setTrackLocationUI(row.track_location ?? 0);

                applyScheduleToForm(row.schedule || []);

                openModal('Edit User', initialTab);
            } catch (e) {
                alert(e.message);
            }
        }
        window.editUser = editUser;

        async function deleteUser(id) {
            if (!confirm('Set this user to Inactive?')) return;
            try {
                const fd = new FormData();
                fd.append('action', 'delete');
                fd.append('id', id);
                const res = await fetch(`../api/user_management.php?action=delete&id=${encodeURIComponent(id)}`, {
                    method: 'POST',
                    body: fd
                });
                const json = await res.json();
                if (!json.success) throw new Error(json.error || 'Delete failed');
                if (
                    currentPage > 1 &&
                    ((totalItems - 1) <= (pageSize * (currentPage - 1)))
                ) currentPage -= 1;
                await loadUsers();
            } catch (e) {
                alert(e.message);
            }
        }
        window.deleteUser = deleteUser;

        async function toggleStatus(id) {
            try {
                const fd = new FormData();
                fd.append('action', 'toggle_status');
                fd.append('id', id);
                const res = await fetch(`../api/user_management.php?action=toggle_status`, {
                    method: 'POST',
                    body: fd
                });
                const json = await res.json();
                if (!json.success) throw new Error(json.error || 'Toggle failed');
                await loadUsers();
            } catch (e) {
                alert(e.message);
            }
        }
        window.toggleStatus = toggleStatus;

        userForm.addEventListener('submit', async (ev) => {
            ev.preventDefault();

            const uid = userId.value ? String(userId.value) : '';
            const pl = new FormData();
            pl.append('action', 'save');
            if (uid) pl.append('user_id', uid);

            const _username = username.value.trim();
            const _email = email.value.trim();
            const _password = password.value;
            const _last = lastName.value.trim();
            const _first = firstName.value.trim();
            const _middle = middleName.value.trim();
            const _status = status.value;
            const _trackLoc = trackLocation.value === '1' ? '1' : '0';
            const _dept = departmentId.value;

            if (!_username) {
                alert('Username is required.');
                activateTab('info');
                return;
            }
            if (!uid && _password.trim() === '') {
                alert('Password is required for new users.');
                activateTab('info');
                return;
            }
            if (_trackLoc === '1' && (geoLat.value.trim() === '' || geoLng.value.trim() === '')) {
                alert('Please select a target area on the map for Geolocation Tracking.');
                activateTab('location');
                return;
            }

            pl.append('username', _username);
            pl.append('email', _email);
            if (_password.trim() !== '') pl.append('password', _password);

            pl.append('last_name', _last);
            pl.append('first_name', _first);
            pl.append('middle_name', _middle);
            pl.append('status', _status);
            pl.append('track_location', _trackLoc);
            pl.append('geo_lat', geoLat.value.trim());
            pl.append('geo_lng', geoLng.value.trim());
            pl.append('geo_radius', geoRadius.value.trim() || '100');
            pl.append('geo_address', geoAddress.value.trim());
            if (_dept !== '') pl.append('department_id', _dept);
            pl.append('monthly_salary', monthlySalary.value.trim());
            pl.append('is_part_time', isPartTime.checked ? '1' : '0');
            pl.append('is_flexible_time', isFlexibleTime.checked ? '1' : '0');
            pl.append('allow_web_timein', allowWebTimeIn.checked ? '1' : '0');
            pl.append('allow_face_timein', allowFaceTimeIn.checked ? '1' : '0');

            // Profile photo upload / removal
            if (userImageFile.files && userImageFile.files[0]) {
                pl.append('image_file', userImageFile.files[0]);
            } else if (removeUserImage.value === '1') {
                pl.append('remove_image', '1');
            } else if (currentUserImage.value) {
                pl.append('image', currentUserImage.value);
            }

            // Weekly schedule
            const schedulePayload = buildSchedulePayload();
            pl.append('schedule_json', JSON.stringify(schedulePayload));

            try {
                const res = await fetch(`../api/user_management.php?action=save`, {
                    method: 'POST',
                    body: pl
                });
                const json = await res.json();
                if (!json.success) throw new Error(json.error || 'Save failed');
                closeModal();
                await loadUsers();
            } catch (e) {
                alert(e.message);
            }
        });

        // paging / search
        prevBtn.addEventListener('click', () => {
            if (currentPage > 1) {
                currentPage -= 1;
                loadUsers();
            }
        });
        nextBtn.addEventListener('click', () => {
            if (currentPage < totalPages) {
                currentPage += 1;
                loadUsers();
            }
        });
        pageSizeSel.addEventListener('change', () => {
            pageSize = Number(pageSizeSel.value || 10);
            currentPage = 1;
            loadUsers();
        });

        let searchTimer = null;
        searchInput.addEventListener('input', () => {
            clearTimeout(searchTimer);
            searchTimer = setTimeout(() => {
                searchTerm = searchInput.value.trim();
                currentPage = 1;
                loadUsers();
            }, 250);
        });

        
        // ======= Location History Logs Modal Logic =======
        const locationLogsModal = document.getElementById('locationLogsModal');
        const locationLogsBackdrop = document.getElementById('locationLogsBackdrop');
        const locationLogsPanel = document.getElementById('locationLogsPanel');
        const closeLocationLogsBtn = document.getElementById('closeLocationLogsBtn');
        const exportLogsCsvBtn = document.getElementById('exportLogsCsvBtn');
        const logUserFilter = document.getElementById('logUserFilter');
        const logDateFrom = document.getElementById('logDateFrom');
        const logDateTo = document.getElementById('logDateTo');
        const logSearchInput = document.getElementById('logSearchInput');
        const logOnlyWithGps = document.getElementById('logOnlyWithGps');
        const logApplyFiltersBtn = document.getElementById('logApplyFiltersBtn');
        const logResetFiltersBtn = document.getElementById('logResetFiltersBtn');
        const locationLogsTbody = document.getElementById('locationLogsTbody');
        const logSummaryText = document.getElementById('logSummaryText');
        const logPageIndicator = document.getElementById('logPageIndicator');
        const logPrevBtn = document.getElementById('logPrevBtn');
        const logNextBtn = document.getElementById('logNextBtn');

        let logsCurrentPage = 1;
        let logsTotalPages = 1;
        let logsLimit = 15;
        let logsMap = null;
        let logsMarkerLayer = null;
        let logsTargetCircleLayer = null;
        let cachedLogItems = [];

        function initLogsMap() {
            if (logsMap) return;
            const container = document.getElementById('locationLogsMap');
            if (!container) return;
            logsMap = L.map('locationLogsMap').setView([DEFAULT_LAT, DEFAULT_LNG], 12);
            L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
                maxZoom: 19,
                attribution: '&copy; OpenStreetMap contributors'
            }).addTo(logsMap);
            logsMarkerLayer = L.layerGroup().addTo(logsMap);
            logsTargetCircleLayer = L.layerGroup().addTo(logsMap);
        }

        async function populateLogUserDropdown() {
            try {
                if (logUserFilter.options.length > 1) return;
                const res = await fetch(`../api/user_management.php?action=list&page=1&limit=500`);
                const json = await res.json();
                if (json.success && Array.isArray(json.data.items)) {
                    json.data.items.forEach(u => {
                        const opt = document.createElement('option');
                        opt.value = u.user_id;
                        const name = [u.first_name, u.last_name].filter(Boolean).join(' ') || u.username;
                        opt.textContent = `${name} (@${u.username}) [ID: ${u.user_id}]`;
                        logUserFilter.appendChild(opt);
                    });
                }
            } catch (e) {
                console.error('Error populating user filter', e);
            }
        }

        async function openLocationLogs(userId = '') {
            await populateLogUserDropdown();
            if (userId) {
                logUserFilter.value = String(userId);
            }
            locationLogsModal.classList.remove('hidden');
            locationLogsPanel.classList.remove('modal-exit', 'modal-exit-active');
            locationLogsPanel.classList.add('modal-enter');
            requestAnimationFrame(() => locationLogsPanel.classList.add('modal-enter-active'));
            setTimeout(() => locationLogsPanel.classList.remove('modal-enter', 'modal-enter-active'), 130);

            initLogsMap();
            setTimeout(() => {
                if (logsMap) logsMap.invalidateSize();
            }, 250);

            logsCurrentPage = 1;
            await fetchLocationLogs(1);
        }
        window.openLocationLogs = openLocationLogs;

        function closeLocationLogs() {
            locationLogsPanel.classList.add('modal-exit');
            requestAnimationFrame(() => locationLogsPanel.classList.add('modal-exit-active'));
            setTimeout(() => {
                locationLogsPanel.classList.remove('modal-exit', 'modal-exit-active');
                locationLogsModal.classList.add('hidden');
            }, 130);
        }
        if (locationLogsBackdrop) locationLogsBackdrop.addEventListener('click', closeLocationLogs);
        if (closeLocationLogsBtn) closeLocationLogsBtn.addEventListener('click', closeLocationLogs);

        function buildLogQueryParams(page = 1, format = 'json') {
            const params = new URLSearchParams();
            params.set('action', 'location_logs');
            params.set('page', String(page));
            params.set('limit', String(logsLimit));
            params.set('format', format);

            const uid = logUserFilter.value.trim();
            if (uid) params.set('user_id', uid);
            const from = logDateFrom.value.trim();
            if (from) params.set('from', from);
            const to = logDateTo.value.trim();
            if (to) params.set('to', to);
            const q = logSearchInput.value.trim();
            if (q) params.set('q', q);
            if (logOnlyWithGps.checked) params.set('with_location', '1');
            return params;
        }

        async function fetchLocationLogs(page = 1) {
            logsCurrentPage = page;
            locationLogsTbody.innerHTML = `<tr><td colspan="6" class="text-center py-8 text-slate-400"><i class="fa fa-spinner fa-spin mr-2"></i>Loading location history…</td></tr>`;

            try {
                const params = buildLogQueryParams(page, 'json');
                const res = await fetch(`../api/user_management.php?${params.toString()}`);
                const json = await res.json();
                if (!json.success) throw new Error(json.error || 'Failed to load location logs');

                const data = json.data || {};
                cachedLogItems = data.items || [];
                logsTotalPages = data.pages || 1;
                renderLocationLogsTable(cachedLogItems);
                renderLocationLogsMap(cachedLogItems);

                const total = data.total || 0;
                logPageIndicator.textContent = `${logsCurrentPage} / ${logsTotalPages || 1}`;
                logSummaryText.textContent = cachedLogItems.length
                    ? `Showing ${(logsCurrentPage - 1) * logsLimit + 1}–${(logsCurrentPage - 1) * logsLimit + cachedLogItems.length} of ${total} logs`
                    : `Showing 0 of ${total} logs`;

                logPrevBtn.disabled = logsCurrentPage <= 1;
                logNextBtn.disabled = logsCurrentPage >= logsTotalPages;
            } catch (e) {
                locationLogsTbody.innerHTML = `<tr><td colspan="6" class="text-center py-6 text-rose-600">${escapeHtml(e.message)}</td></tr>`;
                logSummaryText.textContent = 'Error loading logs';
            }
        }

        function renderLocationLogsTable(items) {
            if (!items.length) {
                locationLogsTbody.innerHTML = `<tr><td colspan="6" class="text-center py-8 text-slate-400">No clock-in location logs found matching current filters.</td></tr>`;
                return;
            }

            locationLogsTbody.innerHTML = items.map((r, idx) => {
                const hasGps = r.time_in_lat != null && r.time_in_lng != null;
                const lat = hasGps ? Number(r.time_in_lat).toFixed(5) : null;
                const lng = hasGps ? Number(r.time_in_lng).toFixed(5) : null;
                const acc = r.time_in_accuracy ? `±${Math.round(r.time_in_accuracy)}m` : '';

                let statusBadge = '';
                if (r.within_area === true) {
                    statusBadge = `<span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[11px] font-semibold bg-emerald-100 text-emerald-800">
                        <i class="fa fa-circle-check text-emerald-600"></i> Inside (${r.distance_meters != null ? r.distance_meters + 'm' : 'OK'})
                    </span>`;
                } else if (r.within_area === false) {
                    statusBadge = `<span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[11px] font-semibold bg-rose-100 text-rose-800">
                        <i class="fa fa-circle-xmark text-rose-600"></i> Outside (${r.distance_meters != null ? r.distance_meters + 'm' : 'Alert'})
                    </span>`;
                } else if (hasGps) {
                    statusBadge = `<span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[11px] font-medium bg-slate-100 text-slate-700">
                        <i class="fa fa-location-dot text-slate-500"></i> Recorded (No geofence)
                    </span>`;
                } else {
                    statusBadge = `<span class="text-slate-400 text-[11px]">No GPS</span>`;
                }

                const targetInfo = (r.target_lat != null && r.target_lng != null)
                    ? `<div class="text-[11px] text-slate-600">
                         <div class="font-medium truncate max-w-[200px]" title="${escapeHtml(r.target_address || '')}">${escapeHtml(r.target_address || `${Number(r.target_lat).toFixed(4)}, ${Number(r.target_lng).toFixed(4)}`)}</div>
                         <div class="text-slate-400 text-[10px]">Radius: ${r.target_radius || 100}m</div>
                       </div>`
                    : `<span class="text-slate-400 text-[11px]">—</span>`;

                const locText = hasGps
                    ? `<div class="text-[11px]">
                         <div class="font-medium text-slate-800 truncate max-w-[220px]" title="${escapeHtml(r.time_in_address || '')}">${escapeHtml(r.time_in_address || `${lat}, ${lng}`)}</div>
                         <div class="text-slate-500 text-[10px] mono">${lat}, ${lng} ${acc ? `<span class="text-slate-400">(${acc})</span>` : ''}</div>
                       </div>`
                    : `<span class="text-slate-400 text-[11px]">No GPS coordinates captured</span>`;

                const actionBtns = hasGps
                    ? `<div class="inline-flex items-center gap-1.5">
                         <button type="button" class="px-2 py-1 rounded bg-teal-50 hover:bg-teal-100 text-teal-700 border border-teal-200 text-[11px] font-medium inline-flex items-center gap-1 transition" onclick="focusLogOnMap(${idx})">
                           <i class="fa fa-location-crosshairs"></i> Map
                         </button>
                         <a href="https://www.google.com/maps?q=${r.time_in_lat},${r.time_in_lng}" target="_blank" rel="noopener noreferrer" class="px-2 py-1 rounded bg-slate-50 hover:bg-slate-100 text-slate-600 border border-slate-200 text-[11px] inline-flex items-center gap-1 transition" title="Open Google Maps">
                           <i class="fa fa-arrow-up-right-from-square text-[10px]"></i>
                         </a>
                       </div>`
                    : `<span class="text-slate-300 text-xs">—</span>`;

                return `
                    <tr class="hover:bg-slate-50/80 transition-colors">
                        <td class="py-2.5 px-3">
                            <div class="font-medium text-slate-800">${escapeHtml(r.work_date)}</div>
                            <div class="text-slate-500 text-[11px] mono">${escapeHtml(r.time_in || '—')}</div>
                        </td>
                        <td class="py-2.5 px-3">
                            <div class="font-semibold text-slate-800">${escapeHtml(r.full_name)}</div>
                            <div class="text-slate-400 text-[11px]">@${escapeHtml(r.username)} &bull; ${escapeHtml(r.role || 'user')}</div>
                        </td>
                        <td class="py-2.5 px-3">${locText}</td>
                        <td class="py-2.5 px-3">${targetInfo}</td>
                        <td class="py-2.5 px-3">${statusBadge}</td>
                        <td class="py-2.5 px-3 text-center">${actionBtns}</td>
                    </tr>
                `;
            }).join('');
        }

        function renderLocationLogsMap(items) {
            if (!logsMap || !logsMarkerLayer) return;
            logsMarkerLayer.clearLayers();
            logsTargetCircleLayer.clearLayers();

            const validCoords = [];

            items.forEach((r, idx) => {
                if (r.time_in_lat == null || r.time_in_lng == null) return;
                const lat = Number(r.time_in_lat);
                const lng = Number(r.time_in_lng);
                validCoords.push([lat, lng]);

                let markerColor = '#4f46e5'; // indigo
                let statusText = 'Clock-In Recorded';
                if (r.within_area === true) {
                    markerColor = '#10b981'; // emerald
                    statusText = `Inside Target Geofence (${r.distance_meters != null ? r.distance_meters + 'm away' : 'Compliant'})`;
                } else if (r.within_area === false) {
                    markerColor = '#ef4444'; // rose
                    statusText = `Outside Target Geofence (${r.distance_meters != null ? r.distance_meters + 'm away' : 'Breach'})`;
                }

                // If user has a target area, draw subtle circle
                if (r.target_lat != null && r.target_lng != null) {
                    L.circle([Number(r.target_lat), Number(r.target_lng)], {
                        radius: Number(r.target_radius || 100),
                        color: '#6366f1',
                        fillColor: '#818cf8',
                        fillOpacity: 0.12,
                        weight: 1.5,
                        dashArray: '3, 4'
                    }).addTo(logsTargetCircleLayer);
                }

                const marker = L.circleMarker([lat, lng], {
                    radius: 7,
                    fillColor: markerColor,
                    color: '#ffffff',
                    weight: 2,
                    opacity: 1,
                    fillOpacity: 0.9
                }).addTo(logsMarkerLayer);

                const popupHtml = `
                    <div class="text-xs p-1 space-y-1.5" style="min-width: 200px;">
                        <div class="font-bold text-slate-800 text-sm">${escapeHtml(r.full_name)} (@${escapeHtml(r.username)})</div>
                        <div class="text-slate-600"><i class="fa fa-calendar-day mr-1 text-slate-400"></i> ${escapeHtml(r.work_date)} at <b>${escapeHtml(r.time_in)}</b></div>
                        <div class="text-slate-600"><i class="fa fa-location-dot mr-1 text-slate-400"></i> ${escapeHtml(r.time_in_address || `${lat.toFixed(5)}, ${lng.toFixed(5)}`)}</div>
                        <div class="pt-1 border-t border-slate-100 flex items-center justify-between text-[11px]">
                            <span class="font-semibold" style="color:${markerColor};">${statusText}</span>
                            <a href="https://www.google.com/maps?q=${lat},${lng}" target="_blank" rel="noopener noreferrer" class="text-indigo-600 hover:underline">Google Maps</a>
                        </div>
                    </div>
                `;
                marker.bindPopup(popupHtml);
                r._marker = marker;
            });

            if (validCoords.length > 0) {
                const bounds = L.latLngBounds(validCoords);
                logsMap.fitBounds(bounds, { padding: [40, 40], maxZoom: 16 });
            }
        }

        function focusLogOnMap(itemIndex) {
            const r = cachedLogItems[itemIndex];
            if (!r || r.time_in_lat == null || r.time_in_lng == null || !logsMap) return;
            const lat = Number(r.time_in_lat);
            const lng = Number(r.time_in_lng);
            logsMap.setView([lat, lng], 16, { animate: true });
            if (r._marker) {
                r._marker.openPopup();
            }
        }
        window.focusLogOnMap = focusLogOnMap;

        // Filter event listeners
        if (logApplyFiltersBtn) {
            logApplyFiltersBtn.addEventListener('click', () => fetchLocationLogs(1));
        }
        if (logResetFiltersBtn) {
            logResetFiltersBtn.addEventListener('click', () => {
                logUserFilter.value = '';
                logDateFrom.value = '';
                logDateTo.value = '';
                logSearchInput.value = '';
                logOnlyWithGps.checked = true;
                fetchLocationLogs(1);
            });
        }
        if (logPrevBtn) {
            logPrevBtn.addEventListener('click', () => {
                if (logsCurrentPage > 1) fetchLocationLogs(logsCurrentPage - 1);
            });
        }
        if (logNextBtn) {
            logNextBtn.addEventListener('click', () => {
                if (logsCurrentPage < logsTotalPages) fetchLocationLogs(logsCurrentPage + 1);
            });
        }
        if (exportLogsCsvBtn) {
            exportLogsCsvBtn.addEventListener('click', () => {
                const params = buildLogQueryParams(1, 'csv');
                window.location.href = `../api/user_management.php?${params.toString()}`;
            });
        }


        // init
        (async () => {
            pageSizeSel.value = '10';
            activateTab('info');
            await loadDepartments();
            updateSortHeaderStyles();
            await loadUsers();
        })();
    </script>
    <!-- Day-Specific Location Modal -->
    <div id="dayLocationModal" class="fixed inset-0 z-[60] hidden bg-slate-900/50 backdrop-blur-sm flex items-center justify-center p-3">
        <div class="bg-white rounded-2xl shadow-2xl border border-slate-200 max-w-lg w-full p-4 sm:p-5 space-y-3">
            <div class="flex items-center justify-between pb-2 border-b border-slate-100">
                <div>
                    <h3 class="text-sm font-bold text-slate-800" id="dayLocModalTitle">Custom Location</h3>
                    <p class="text-xs text-slate-500">Search address or click on the map to set coordinates for this day.</p>
                </div>
                <button type="button" id="dayLocModalClose" class="text-slate-400 hover:text-slate-600 text-xl leading-none p-1 font-bold">&times;</button>
            </div>

            <div class="flex gap-2">
                <input type="text" id="dayLocSearchInput" class="input !py-1.5 !px-2.5 text-xs flex-1" placeholder="Search address, paste Google Maps link, or lat, lng..." />
                <button type="button" id="dayLocSearchBtn" class="btn btn-light !py-1.5 !px-3 text-xs">Search</button>
            </div>

            <div id="dayLocMap" class="w-full h-48 rounded-xl border border-slate-200 bg-slate-100"></div>

            <div class="space-y-2">
                <div>
                    <label class="block text-xs font-semibold text-slate-600 mb-0.5">Area Label / Address</label>
                    <input type="text" id="dayLocAddress" class="input !py-1.5 !px-2.5 text-xs" placeholder="e.g. Branch 2, Client Site BGC, Field Office" />
                </div>
                <div class="grid grid-cols-3 gap-2">
                    <div>
                        <label class="block text-xs font-semibold text-slate-600 mb-0.5">Latitude</label>
                        <input type="number" step="any" id="dayLocLat" class="input !py-1.5 !px-2 text-xs" placeholder="Lat" />
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-600 mb-0.5">Longitude</label>
                        <input type="number" step="any" id="dayLocLng" class="input !py-1.5 !px-2 text-xs" placeholder="Lng" />
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-600 mb-0.5">Radius (m)</label>
                        <input type="number" min="10" max="50000" step="10" id="dayLocRadius" class="input !py-1.5 !px-2 text-xs font-semibold" value="100" />
                    </div>
                </div>
            </div>

            <div class="flex items-center justify-end gap-2 pt-2 border-t border-slate-100">
                <button type="button" id="dayLocModalCancel" class="btn btn-light !py-1.5 !px-3 text-xs">Cancel</button>
                <button type="button" id="dayLocModalSave" class="btn btn-primary !py-1.5 !px-4 text-xs font-semibold">Apply to Day</button>
            </div>
        </div>
    </div>
</body>

</html>
