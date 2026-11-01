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
    <title>Users · Management</title>
    <?php app_favicon(); ?>

    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css" />

    <!-- Leaflet (no SRI to avoid integrity mismatch) -->
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" />
    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>

    <style>
        :root {
            --ring: #4f46e5;
            --border: #e5e7eb;
            --muted: #64748b;
            --bg: #fff;
            --card: #ffffff;
        }

        .main-body {
            max-height: calc(100vh - 4rem);
            overflow-y: auto;
            background: #f8fafc;
        }

        .card {
            background: var(--card);
            border: 1px solid var(--border);
            border-radius: 16px;
        }

        .card-header {
            padding: 16px 18px;
            border-bottom: 1px solid #eef0f3;
            font-weight: 600;
        }

        .card-body {
            padding: 16px 18px;
        }

        .table th {
            font-weight: 600;
            color: #334155;
            background: #f8fafc;
            user-select: none;
            white-space: nowrap;
        }

        .table th,
        .table td {
            padding: 12px 14px;
            border-bottom: 1px solid #eef0f3;
            vertical-align: middle;
        }

        .cell-trunc {
            max-width: 240px;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }

        .badge {
            display: inline-block;
            padding: 4px 8px;
            border-radius: 8px;
            font-size: 12px;
            line-height: 1;
            font-weight: 600;
        }

        .badge.gray {
            background: #e5e7eb;
            color: #111827
        }

        .badge.green {
            background: #dcfce7;
            color: #065f46
        }

        .badge.red {
            background: #fee2e2;
            color: #991b1b
        }

        .badge.blue {
            background: #e0e7ff;
            color: #1e40af
        }

        .icon-btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            width: 38px;
            height: 38px;
            border-radius: 50%;
            transition: transform .1s, box-shadow .15s;
        }

        .icon-btn:hover {
            transform: scale(1.05);
            box-shadow: 0 4px 10px rgba(2, 6, 23, .08);
        }

        .icon-btn i {
            font-size: 15px;
        }

        /* Sections / form */
        .section {
            border: 1px solid #eef0f3;
            border-radius: 14px;
            background: #fff;
        }

        .section-h {
            display: flex;
            align-items: center;
            gap: .6rem;
            padding: 14px 16px;
            border-bottom: 1px solid #f1f5f9;
        }

        .section-h .dot {
            width: 8px;
            height: 8px;
            border-radius: 9999px;
            background: #4f46e5;
        }

        .section-b {
            padding: 16px;
        }

        .chip {
            font-size: .7rem;
            font-weight: 700;
            padding: 2px 8px;
            border-radius: 999px;
            background: #eef2ff;
            color: #3730a3;
        }

        .form-field label {
            display: flex;
            align-items: center;
            gap: .35rem;
            font-size: .875rem;
            color: #0f172a;
            margin-bottom: .375rem;
        }

        .req::after {
            content: "*";
            color: #ef4444;
            margin-left: .25rem;
            font-weight: 700;
        }

        .control {
            width: 100%;
            height: 2.75rem;
            border: 1px solid var(--border);
            border-radius: .75rem;
            background: #fff;
            padding: 0 .875rem;
            font-size: .95rem;
            line-height: 1;
            transition: box-shadow .15s ease, border-color .15s ease;
        }

        .control:focus {
            outline: 0;
            border-color: var(--ring);
            box-shadow: 0 0 0 2px rgb(79 70 229 / .25);
        }

        .control[disabled] {
            background: #f1f5f9;
            color: #64748b;
            cursor: not-allowed;
        }

        textarea.control {
            height: auto;
            padding-top: .625rem;
            padding-bottom: .625rem;
            line-height: 1.25rem;
        }

        .hint {
            font-size: .75rem;
            color: var(--muted);
            margin-top: .25rem;
        }

        .btn {
            border-radius: 12px;
            padding: 10px 16px;
            font-weight: 600;
        }

        .btn-primary {
            background: #4f46e5;
            color: #fff;
        }

        .btn-light {
            background: #f3f4f6;
            color: #111827;
        }

        .btn-ghost {
            background: #fff;
            color: #111827;
            border: 1px solid var(--border);
        }

        .modal-head {
            padding: 16px 20px;
            border-bottom: 1px solid #eef0f3;
        }

        .modal-foot {
            position: sticky;
            bottom: 0;
            padding: 12px 16px;
            border-top: 1px solid #eef0f3;
            background: #fff;
            display: flex;
            justify-content: flex-end;
            gap: 10px;
        }

        /* Map */
        #map {
            width: 100%;
            height: 320px;
            border-radius: 12px;
            border: 1px solid var(--border);
        }

        /* Avatar Uploader Tile */
        .uploader {
            position: relative;
            width: 220px;
            aspect-ratio: 1/1;
            background: #1f2937;
            border-radius: 16px;
            border: 1px dashed #4b5563;
            overflow: hidden;
            color: #fff;
            cursor: pointer;
            display: grid;
            place-items: center;
        }

        .uploader:hover {
            outline: 2px solid rgba(79, 70, 229, .35);
            outline-offset: 0;
        }

        .uploader-img {
            position: absolute;
            inset: 0;
            width: 100%;
            height: 100%;
            object-fit: cover;
            display: none;
        }

        .uploader.has-image .uploader-img {
            display: block;
        }

        .uploader-overlay {
            position: absolute;
            inset: 0;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            gap: 8px;
            pointer-events: none;
        }

        .uploader-overlay i {
            font-size: 36px;
            opacity: .9;
        }

        .uploader-overlay span {
            font-weight: 800;
            letter-spacing: .02em;
        }

        .uploader-overlay small {
            opacity: .9;
        }

        .uploader.has-image .uploader-overlay {
            justify-content: flex-end;
            background: linear-gradient(0deg, rgba(0, 0, 0, .55), rgba(0, 0, 0, .1));
            padding: 14px;
            gap: 4px;
            text-shadow: 0 1px 1px rgba(0, 0, 0, .35);
        }

        .uploader-remove {
            position: absolute;
            top: 8px;
            right: 8px;
            width: 32px;
            height: 32px;
            display: flex;
            align-items: center;
            justify-content: center;
            border-radius: 9999px;
            background: #111827aa;
            color: #fff;
            border: 1px solid #ffffff22;
            backdrop-filter: saturate(150%);
            display: none;
        }

        .uploader.has-image .uploader-remove {
            display: flex;
        }

        .uploader.drag {
            outline: 2px solid #4f46e5;
            background: #111827;
        }
    </style>
</head>

<body class="text-slate-800">
    <div class="min-h-screen w-full flex">
        <?php sidebar('users'); ?>
        <div class="flex-1 flex flex-col min-w-0">
            <?php navbar(); ?>

            <main class="flex-1 main-body">
                <div class="mx-auto max-w-7xl px-4 py-6">
                    <div class="flex items-center justify-between mb-4">
                        <h1 class="text-2xl font-semibold">Users</h1>
                        <button id="addBtn" class="btn btn-primary"><i class="fa fa-plus mr-2"></i> Add User</button>
                    </div>

                    <section class="card">
                        <div class="card-header flex items-center justify-between">
                            <span>Data Table</span>
                            <div class="flex items-center gap-3">
                                <div class="hidden md:flex items-center gap-2">
                                    <label class="text-sm text-slate-500">Show</label>
                                    <select id="pageSize" class="control w-24">
                                        <option value="10">10</option>
                                        <option value="25">25</option>
                                        <option value="50">50</option>
                                    </select>
                                    <span class="text-sm text-slate-500">entries</span>
                                </div>
                                <div class="relative">
                                    <input id="searchInput" class="control pl-10" placeholder="Search name, username, email, role..." />
                                    <i class="fa fa-search absolute left-3 top-1/2 -translate-y-1/2 text-slate-400"></i>
                                </div>
                            </div>
                        </div>

                        <div class="card-body">
                            <div class="overflow-x-auto">
                                <table class="table w-full">
                                    <thead>
                                        <tr>
                                            <th id="sort-user_id" class="cursor-pointer">User ID</th>
                                            <th>Avatar</th>
                                            <th id="sort-name" class="cursor-pointer">Name</th>
                                            <th id="sort-username" class="cursor-pointer">Username</th>
                                            <th id="sort-email" class="cursor-pointer">Email</th>
                                            <th>Role / Position</th>
                                            <th>Status</th>
                                            <th id="sort-last_login" class="cursor-pointer whitespace-nowrap">Last Login</th>
                                            <th class="w-40 text-center">Actions</th>
                                        </tr>
                                    </thead>
                                    <tbody id="userTbody">
                                        <tr>
                                            <td colspan="9" class="text-center text-slate-500 py-8">Loading…</td>
                                        </tr>
                                    </tbody>
                                </table>
                            </div>

                            <div class="mt-4 flex items-center justify-between">
                                <p id="resultInfo" class="text-sm text-slate-500">—</p>
                                <div class="flex items-center gap-2">
                                    <button id="prevBtn" class="btn btn-light"><i class="fa fa-chevron-left mr-1"></i>Prev</button>
                                    <span id="pageIndicator" class="text-sm text-slate-600">1 / 1</span>
                                    <button id="nextBtn" class="btn btn-light">Next<i class="fa fa-chevron-right ml-1"></i></button>
                                </div>
                            </div>
                        </div>
                    </section>
                </div>
            </main>
        </div>
    </div>

    <!-- Modal -->
    <div id="userModal" class="fixed inset-0 z-50 hidden" aria-hidden="true">
        <div id="modalBackdrop" class="absolute inset-0 bg-[rgba(15,23,42,.55)]"></div>

        <div class="absolute inset-0 flex items-start md:items-center justify-center p-4 md:p-6">
            <div id="modalPanel" class="w-full max-w-6xl mx-auto bg-white rounded-2xl shadow-xl border border-slate-200 max-h-[calc(100vh-2rem)] md:max-h-[calc(100vh-3rem)] overflow-hidden">

                <!-- Header -->
                <div class="modal-head flex items-center justify-between bg-white z-10">
                    <div class="flex items-center gap-3">
                        <h3 id="modalTitle" class="text-xl font-semibold">Add User</h3>
                        <span class="chip">User Management</span>
                    </div>
                    <div class="flex items-center gap-2">
                        <button id="resetPwdBtn" class="btn btn-ghost hidden" title="Reset password = Last Name"><i class="fa fa-key mr-2"></i>Reset Password</button>
                        <button id="closeModalBtn" class="btn btn-ghost"><i class="fa fa-times mr-2"></i>Close</button>
                    </div>
                </div>

                <!-- Form -->
                <form id="userForm" class="p-5 grid grid-cols-12 gap-5 overflow-y-auto max-h-[calc(100vh-10.5rem)]" enctype="multipart/form-data">
                    <input type="hidden" id="user_id" />
                    <input type="hidden" id="latitude" />
                    <input type="hidden" id="longitude" />
                    <input type="hidden" id="location" />

                    <!-- Account -->
                    <div class="col-span-12 section">
                        <div class="section-h"><span class="dot"></span><span>Account</span></div>
                        <div class="section-b grid grid-cols-12 gap-4">
                            <div class="col-span-12 md:col-span-6 lg:col-span-4">
                                <div class="form-field">
                                    <label class="req">Username</label>
                                    <input id="username" class="control" placeholder="e.g., andrei" required />
                                </div>
                            </div>
                            <div class="col-span-12 md:col-span-6 lg:col-span-4">
                                <div class="form-field">
                                    <label>Email</label>
                                    <input id="email" type="email" class="control" placeholder="name@company.com" />
                                </div>
                            </div>
                            <div class="col-span-12 md:col-span-6 lg:col-span-4">
                                <div class="form-field">
                                    <label>RFID</label>
                                    <input id="rfid" class="control" placeholder="scan or type RFID" />
                                </div>
                            </div>

                            <!-- Avatar uploader tile -->
                            <div class="col-span-12 md:col-span-6">
                                <div class="form-field">
                                    <label>Avatar</label>
                                    <input id="image" type="file" accept="image/*" class="hidden" />
                                    <div id="avatarDrop" class="uploader" role="button" tabindex="0" aria-label="Upload avatar">
                                        <img id="avatarPreview" class="uploader-img" alt="avatar preview" />
                                        <div class="uploader-overlay">
                                            <i class="fa fa-image"></i>
                                            <span>UPLOAD PICTURE</span>
                                            <small>PNG / JPG / WebP • 256×256+</small>
                                        </div>
                                        <button type="button" id="avatarRemove" class="uploader-remove" title="Remove image">
                                            <i class="fa fa-times"></i>
                                        </button>
                                    </div>
                                </div>
                            </div>

                            <div class="col-span-12 md:col-span-3">
                                <div class="form-field">
                                    <label>Role</label>
                                    <select id="role" class="control">
                                        <option value="">— Select —</option>
                                        <option value="Admin">Admin</option>
                                        <option value="User">User</option>
                                    </select>
                                </div>
                            </div>
                            <div class="col-span-12 md:col-span-3">
                                <div class="form-field">
                                    <label>Position</label>
                                    <select id="position" class="control">
                                        <option value="">— Select —</option>
                                        <option value="Accounting">Accounting</option>
                                        <option value="HR">HR</option>
                                        <option value="Sales">Sales</option>
                                    </select>
                                </div>
                            </div>
                            <div class="col-span-12 md:col-span-3">
                                <div class="form-field">
                                    <label>Status</label>
                                    <select id="status" class="control">
                                        <option value="active">Active</option>
                                        <option value="inactive">Inactive</option>
                                        <option value="archived">Archived</option>
                                    </select>
                                </div>
                            </div>
                            <div class="col-span-12 md:col-span-3">
                                <div class="form-field">
                                    <label>Theme</label>
                                    <select id="theme" class="control">
                                        <option value="">System</option>
                                        <option value="light">Light</option>
                                        <option value="dark">Dark</option>
                                    </select>
                                </div>
                            </div>
                            <!-- Restriction field removed -->
                        </div>
                    </div>

                    <!-- Personal Info -->
                    <div class="col-span-12 section">
                        <div class="section-h"><span class="dot"></span><span>Personal Info</span></div>
                        <div class="section-b grid grid-cols-12 gap-4">
                            <div class="col-span-12 md:col-span-3">
                                <div class="form-field">
                                    <label class="req">Last Name</label>
                                    <input id="last_name" class="control" required />
                                    <p class="hint">Default password = last name (hashed)</p>
                                </div>
                            </div>
                            <div class="col-span-12 md:col-span-3">
                                <div class="form-field"><label class="req">First Name</label><input id="first_name" class="control" required /></div>
                            </div>
                            <div class="col-span-12 md:col-span-3">
                                <div class="form-field"><label>Middle Name</label><input id="middle_name" class="control" /></div>
                            </div>
                            <div class="col-span-12 md:col-span-3">
                                <div class="form-field"><label>Suffix</label><input id="suffix" class="control" placeholder="Jr., III, etc." /></div>
                            </div>
                            <div class="col-span-12 md:col-span-3">
                                <div class="form-field"><label>Sex</label><select id="sex" class="control">
                                        <option value="">— Select —</option>
                                        <option>Male</option>
                                        <option>Female</option>
                                    </select></div>
                            </div>
                            <div class="col-span-12 md:col-span-3">
                                <div class="form-field"><label>Birthday</label><input id="birthday" type="date" class="control" /></div>
                            </div>
                            <div class="col-span-12 md:col-span-3">
                                <div class="form-field"><label>Civil Status</label><select id="civil_status" class="control">
                                        <option value="">— Select —</option>
                                        <option>Single</option>
                                        <option>Married</option>
                                        <option>Widowed</option>
                                        <option>Separated</option>
                                    </select></div>
                            </div>
                            <div class="col-span-12 md:col-span-3">
                                <div class="form-field"><label>Birthplace</label><input id="birthplace" class="control" /></div>
                            </div>
                        </div>
                    </div>

                    <!-- Contact & Address (Leaflet) -->
                    <div class="col-span-12 section">
                        <div class="section-h"><span class="dot"></span><span>Contact & Address</span></div>
                        <div class="section-b grid grid-cols-12 gap-4">
                            <div class="col-span-12">
                                <div id="map"></div>
                                <p class="hint mt-2">Drop the pin to set location. We’ll auto-fill latitude, longitude, and address.</p>
                            </div>
                            <div class="col-span-12">
                                <div class="form-field">
                                    <label>Address (auto from pin)</label>
                                    <input id="address" class="control" placeholder="House/Street, Barangay, City/Municipality, Province" />
                                </div>
                            </div>
                            <div class="col-span-12 md:col-span-6">
                                <div class="form-field"><label>Contact Number</label><input id="contact_number" class="control" placeholder="09xxxxxxxxx" /></div>
                            </div>
                        </div>
                    </div>

                    <!-- Employment & App -->
                    <div class="col-span-12 section">
                        <div class="section-h"><span class="dot"></span><span>Employment & App</span></div>
                        <div class="section-b grid grid-cols-12 gap-4">
                            <div class="col-span-12 md:col-span-3">
                                <div class="form-field"><label>TIN</label><input id="tin" class="control" /></div>
                            </div>
                            <div class="col-span-12 md:col-span-3">
                                <div class="form-field"><label>Occupation</label><input id="occupation" class="control" /></div>
                            </div>
                        </div>
                    </div>
                </form>

                <div class="modal-foot">
                    <button type="button" id="resetBtn" class="btn btn-ghost"><i class="fa fa-rotate-left mr-2"></i>Reset</button>
                    <button type="submit" form="userForm" class="btn btn-primary"><i class="fa fa-save mr-2"></i>Save</button>
                </div>
            </div>
        </div>
    </div>

    <?= script_list() ?>

    <script>
        /* Utilities */
        function escapeHtml(s) {
            return (s ?? '').toString().replace(/[&<>"']/g, m => ({
                '&': '&amp;',
                '<': '&lt;',
                '>': '&gt;',
                '"': '&quot;',
                "'": '&#039;'
            } [m]));
        }

        function badgeStatus(s) {
            if (s === 'active') return '<span class="badge green">Active</span>';
            if (s === 'inactive') return '<span class="badge gray">Inactive</span>';
            if (s === 'archived') return '<span class="badge red">Archived</span>';
            return '<span class="badge blue">' + escapeHtml(s || '—') + '</span>';
        }

        let currentPage = 1,
            totalPages = 1,
            totalItems = 0,
            pageSize = 10,
            searchTerm = '',
            sortBy = 'user_id',
            sortDir = 'desc';
        const tbody = document.getElementById('userTbody'),
            pageIndicator = document.getElementById('pageIndicator'),
            resultInfo = document.getElementById('resultInfo');
        const prevBtn = document.getElementById('prevBtn'),
            nextBtn = document.getElementById('nextBtn'),
            pageSizeSel = document.getElementById('pageSize'),
            searchInput = document.getElementById('searchInput');

        const modal = document.getElementById('userModal'),
            modalBackdrop = document.getElementById('modalBackdrop'),
            modalPanel = document.getElementById('modalPanel'),
            modalTitle = document.getElementById('modalTitle');
        const addBtn = document.getElementById('addBtn'),
            closeModalBtn = document.getElementById('closeModalBtn'),
            resetPwdBtn = document.getElementById('resetPwdBtn');

        const form = document.getElementById('userForm');
        const user_id = document.getElementById('user_id'),
            username = document.getElementById('username'),
            email = document.getElementById('email'),
            rfid = document.getElementById('rfid');
        const last_name = document.getElementById('last_name'),
            first_name = document.getElementById('first_name'),
            middle_name = document.getElementById('middle_name'),
            suffix = document.getElementById('suffix');
        const sex = document.getElementById('sex'),
            birthday = document.getElementById('birthday'),
            civil_status = document.getElementById('civil_status'),
            birthplace = document.getElementById('birthplace');
        const address = document.getElementById('address'),
            contact_number = document.getElementById('contact_number'),
            tin = document.getElementById('tin'),
            occupation = document.getElementById('occupation');
        const roleEl = document.getElementById('role'),
            positionEl = document.getElementById('position'),
            statusEl = document.getElementById('status'),
            themeEl = document.getElementById('theme');
        const image = document.getElementById('image');

        const latitudeEl = document.getElementById('latitude'),
            longitudeEl = document.getElementById('longitude'),
            locationEl = document.getElementById('location');

        async function loadUsers() {
                const url = `../api/users.php?action=list&q=${encodeURIComponent(searchTerm)}&page=${currentPage}&limit=${pageSize}&sort_by=${encodeURIComponent(sortBy)}&sort_dir=${encodeURIComponent(sortDir)}`;
                tbody.innerHTML = `<tr><td colspan="9" class="text-center text-slate-500 py-8">Loading…</td></tr>`;
                try {
                    const res = await fetch(url);
                    const json = await res.json();
                    if (!json.success) throw new Error(json.error || 'Load failed');
                    const {
                        items,
                        page,
                        pages,
                        total
                    } = json.data;
                    currentPage = page;
                    totalPages = pages;
                    totalItems = total;
                    tbody.innerHTML = items.length ? items.map(r => `
        <tr>
          <td class="text-slate-500">${r.user_id}</td>
          <td>${r.image ? `<img src="../${escapeHtml(r.image)}" class="w-10 h-10 rounded-full object-cover border" />` : `<span class="text-xs text-slate-400">—</span>`}</td>
          <td class="cell-trunc font-medium" title="${escapeHtml(r.last_name+', '+r.first_name+(r.middle_name?(' '+r.middle_name):''))}">
            ${escapeHtml(r.last_name)}, ${escapeHtml(r.first_name)} ${escapeHtml(r.middle_name||'')}
          </td>
          <td>${escapeHtml(r.username||'')}</td>
          <td class="cell-trunc" title="${escapeHtml(r.email||'')}">${escapeHtml(r.email||'')}</td>
          <td class="cell-trunc" title="${escapeHtml((r.role||'') + (r.position?(' / '+r.position):''))}">
            ${escapeHtml(r.role||'')} ${r.position?(' / '+escapeHtml(r.position)) : ''}
          </td>
          <td>${badgeStatus(r.status)}</td>
          <td class="whitespace-nowrap">${escapeHtml(r.last_login||'')}</td>
          <td class="text-center">
            <div class="inline-flex gap-2">
              <button class="icon-btn bg-blue-500 hover:bg-blue-600 text-white" title="Edit" onclick="editUser(${r.user_id})"><i class="fa fa-pen"></i></button>
              <button class="icon-btn bg-amber-500 hover:bg-amber-600 text-white" title="Reset Password" onclick="resetPassword(${r.user_id})"><i class="fa fa-key"></i></button>
              <button class="icon-btn bg-red-500 hover:bg-red-600 text-white" title="Archive" onclick="archiveUser(${r.user_id})"><i class="fa fa-box-archive"></i></button>
            </div>
          </td>
        </tr>`).join('') : `<tr><td colspan="9" class="text-center text-slate-500 py-8">No records found.</td></tr>`;
                    pageIndicator.textContent = `${currentPage} / ${totalPages || 1}`;
                    resultInfo.textContent = items.length ? `Showing ${(page-1)*pageSize + 1}–${(page-1)*pageSize + items.length} of ${total} entries` : `Showing 0 of ${total} entries`;
                    prevBtn.disabled = currentPage <= 1;
                    nextBtn.disabled = currentPage >= totalPages;
                } catch (e) {
                    tbody.innerHTML = `<tr><td colspan="9" class="text-center text-red-600 py-8">${e.message}</td></tr>`;
                }
            }
            ['sort-user_id', 'sort-name', 'sort-username', 'sort-email', 'sort-last_login'].forEach((id, i) => {
                const fields = ['user_id', 'name', 'username', 'email', 'last_login'];
                document.getElementById(id)?.addEventListener('click', () => {
                    sortBy === fields[i] ? sortDir = (sortDir === 'asc' ? 'desc' : 'asc') : (sortBy = fields[i], sortDir = 'asc');
                    currentPage = 1;
                    loadUsers();
                });
            });
        prevBtn.addEventListener('click', () => {
            if (currentPage > 1) {
                currentPage--;
                loadUsers();
            }
        });
        nextBtn.addEventListener('click', () => {
            if (currentPage < totalPages) {
                currentPage++;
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

        function openModal(title = 'Add User') {
            modalTitle.textContent = title;
            modal.classList.remove('hidden');
            document.documentElement.classList.add('overflow-hidden');
            setTimeout(() => map.invalidateSize(), 200);
        }

        function closeModal() {
            modal.classList.add('hidden');
            document.documentElement.classList.remove('overflow-hidden');
        }
        document.getElementById('closeModalBtn').addEventListener('click', closeModal);
        modalBackdrop.addEventListener('click', closeModal);
        document.addEventListener('keydown', (e) => {
            if (!modal.classList.contains('hidden') && e.key === 'Escape') closeModal();
        });

        document.getElementById('addBtn').addEventListener('click', async () => {
            resetForm();
            resetPwdBtn.classList.add('hidden');
            setMarkerAndCenter(16.038, 120.33);
            openModal('Add User');
        });

        /* Avatar uploader logic */
        const drop = document.getElementById('avatarDrop');
        const preview = document.getElementById('avatarPreview');
        const removeBtn = document.getElementById('avatarRemove');

        function setPreview(url) {
            preview.src = url;
            drop.classList.add('has-image');
            removeBtn.style.display = 'flex';
        }

        function clearPreview() {
            image.value = '';
            preview.removeAttribute('src');
            drop.classList.remove('has-image');
            removeBtn.style.display = 'none';
        }

        drop.addEventListener('click', () => image.click());
        drop.addEventListener('keydown', (e) => {
            if (e.key === 'Enter' || e.key === ' ') {
                e.preventDefault();
                image.click();
            }
        });
        removeBtn.addEventListener('click', (e) => {
            e.stopPropagation();
            clearPreview();
        });

        image.addEventListener('change', () => {
            if (image.files?.[0]) setPreview(URL.createObjectURL(image.files[0]));
            else clearPreview();
        });

        ['dragenter', 'dragover'].forEach(ev => drop.addEventListener(ev, (e) => {
            e.preventDefault();
            e.stopPropagation();
            drop.classList.add('drag');
        }));
        ['dragleave', 'dragend', 'drop'].forEach(ev => drop.addEventListener(ev, (e) => {
            drop.classList.remove('drag');
        }));
        drop.addEventListener('drop', (e) => {
            e.preventDefault();
            const f = e.dataTransfer.files?.[0];
            if (!f) return;
            if (!f.type.startsWith('image/')) return alert('Please drop an image.');
            const dt = new DataTransfer();
            dt.items.add(f);
            image.files = dt.files;
            setPreview(URL.createObjectURL(f));
        });

        /* Leaflet map & reverse geocoding */
        const map = L.map('map', {
            zoomControl: true
        });
        L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
            maxZoom: 19,
            attribution: '&copy; OpenStreetMap'
        }).addTo(map);
        let marker = L.marker([16.038, 120.33], {
            draggable: true
        }).addTo(map);
        map.setView([16.038, 120.33], 13);

        function setMarkerAndCenter(lat, lng) {
            marker.setLatLng([lat, lng]);
            map.setView([lat, lng], 15);
            fillCoords(lat, lng);
            reverseGeocode(lat, lng);
        }

        function fillCoords(lat, lng) {
            latitudeEl.value = lat.toFixed(6);
            longitudeEl.value = lng.toFixed(6);
            locationEl.value = `${lat.toFixed(6)},${lng.toFixed(6)}`;
        }
        async function reverseGeocode(lat, lng) {
            try {
                const res = await fetch(`https://nominatim.openstreetmap.org/reverse?format=jsonv2&lat=${lat}&lon=${lng}&zoom=16&addressdetails=1`, {
                    headers: {
                        'Accept-Language': 'en'
                    }
                });
                const j = await res.json();
                const a = j.address || {};
                const parts = [j.name || '', a.road || a.residential || a.neighbourhood || '', a.suburb || '', a.village || a.barangay || '', a.city || a.town || a.municipality || a.county || '', a.state || '', a.postcode || ''].filter(Boolean);
                address.value = parts.join(', ');
            } catch (e) {
                console.warn(e);
            }
        }
        map.on('click', (e) => setMarkerAndCenter(e.latlng.lat, e.latlng.lng));
        marker.on('dragend', () => {
            const {
                lat,
                lng
            } = marker.getLatLng();
            fillCoords(lat, lng);
            reverseGeocode(lat, lng);
        });

        /* CRUD */
        function positionSafeSelect(value) {
            if (!value) {
                positionEl.value = '';
                return;
            }
            const opts = [...positionEl.options].map(o => o.value);
            if (!opts.includes(value)) {
                const o = document.createElement('option');
                o.value = value;
                o.textContent = value;
                positionEl.appendChild(o);
            }
            positionEl.value = value;
        }

        async function editUser(id) {
            try {
                const res = await fetch(`../api/users.php?action=get&id=${id}`);
                const js = await res.json();
                if (!js.success) throw new Error(js.error || 'Failed');
                const r = js.data;
                user_id.value = r.user_id;
                username.value = r.username || '';
                email.value = r.email || '';
                rfid.value = r.rfid || '';
                roleEl.value = r.role || '';
                positionSafeSelect(r.position || '');
                statusEl.value = r.status || 'active';
                themeEl.value = r.theme || '';
                last_name.value = r.last_name || '';
                first_name.value = r.first_name || '';
                middle_name.value = r.middle_name || '';
                suffix.value = r.suffix || '';
                sex.value = r.sex || '';
                birthday.value = r.birthday || '';
                civil_status.value = r.civil_status || '';
                birthplace.value = r.birthplace || '';
                address.value = r.address || '';
                contact_number.value = r.contact_number || '';
                tin.value = r.tin || '';
                occupation.value = r.occupation || '';

                const lat = parseFloat(r.latitude || (r.location?.split(',')[0] ?? ''));
                const lng = parseFloat(r.longitude || (r.location?.split(',')[1] ?? ''));
                if (!isNaN(lat) && !isNaN(lng)) setMarkerAndCenter(lat, lng);
                else setMarkerAndCenter(16.038, 120.33);

                if (r.image) {
                    setPreview(`../${r.image}`);
                } else {
                    clearPreview();
                }

                resetPwdBtn.classList.remove('hidden');
                openModal('Edit User');
            } catch (e) {
                alert(e.message);
            }
        }
        window.editUser = editUser;

        async function archiveUser(id) {
            if (!confirm('Archive this user?')) return;
            try {
                const res = await fetch(`../api/users.php?action=archive&id=${id}`, {
                    method: 'POST'
                });
                const js = await res.json();
                if (!js.success) throw new Error(js.error || 'Archive failed');
                await loadUsers();
            } catch (e) {
                alert(e.message);
            }
        }
        window.archiveUser = archiveUser;

        async function resetPassword(id) {
            if (!confirm('Reset password to LAST NAME (hashed)?')) return;
            try {
                const res = await fetch(`../api/users.php?action=reset_password&id=${id}`, {
                    method: 'POST'
                });
                const js = await res.json();
                if (!js.success) throw new Error(js.error || 'Reset failed');
                alert('Password has been reset to last name (hashed).');
            } catch (e) {
                alert(e.message);
            }
        }
        window.resetPassword = resetPassword;

        form.addEventListener('submit', async (ev) => {
            ev.preventDefault();
            const uname = username.value.trim();
            if (!uname) return alert('Username is required.');
            const lname = last_name.value.trim();
            if (!lname) return alert('Last Name is required.');
            const fname = first_name.value.trim();
            if (!fname) return alert('First Name is required.');
            if (email.value.trim() && !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email.value.trim())) return alert('Invalid email.');

            const fd = new FormData();
            fd.append('action', 'save');
            if (user_id.value) fd.append('user_id', user_id.value);
            fd.append('username', uname);
            fd.append('email', email.value.trim());
            fd.append('rfid', rfid.value.trim());
            fd.append('role', roleEl.value);
            fd.append('position', positionEl.value);
            fd.append('status', statusEl.value);
            fd.append('theme', themeEl.value);
            fd.append('last_name', lname);
            fd.append('first_name', fname);
            fd.append('middle_name', middle_name.value.trim());
            fd.append('suffix', suffix.value.trim());
            fd.append('sex', sex.value);
            fd.append('birthday', birthday.value);
            fd.append('civil_status', civil_status.value);
            fd.append('birthplace', birthplace.value.trim());
            fd.append('address', address.value.trim());
            fd.append('contact_number', contact_number.value.trim());
            fd.append('tin', tin.value.trim());
            fd.append('occupation', occupation.value.trim());
            fd.append('latitude', latitudeEl.value);
            fd.append('longitude', longitudeEl.value);
            fd.append('location', locationEl.value);
            if (image.files?.[0]) fd.append('image', image.files[0]);

            try {
                const res = await fetch(`../api/users.php?action=save`, {
                    method: 'POST',
                    body: fd
                });
                const js = await res.json();
                if (!js.success) throw new Error(js.error || 'Save failed');
                closeModal();
                await loadUsers();
            } catch (e) {
                alert(e.message);
            }
        });

        function resetForm() {
            user_id.value = '';
            username.value = '';
            email.value = '';
            rfid.value = '';
            last_name.value = '';
            first_name.value = '';
            middle_name.value = '';
            suffix.value = '';
            sex.value = '';
            birthday.value = '';
            civil_status.value = '';
            birthplace.value = '';
            address.value = '';
            contact_number.value = '';
            tin.value = '';
            occupation.value = '';
            roleEl.value = '';
            positionEl.value = '';
            statusEl.value = 'active';
            themeEl.value = '';
            clearPreview();
            latitudeEl.value = '';
            longitudeEl.value = '';
            locationEl.value = '';
        }
        document.getElementById('resetBtn').addEventListener('click', resetForm);

        (async () => {
            pageSizeSel.value = '10';
            await loadUsers();
        })();
    </script>
</body>

</html>