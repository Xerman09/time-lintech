<?php
$parent = '../';
require_once $parent . '/modules/auth.php';
include $parent . '/modules/function.php';
include_once $parent . 'assets/modules/nav_bar.php';
include_once $parent . 'assets/modules/sidebar.php';
include_once $parent . 'assets/modules/link_list.php';
include_once $parent . 'assets/modules/script_list.php';
require_login();

// Restrict access to superadmin
if (($_SESSION['role'] ?? '') !== 'superadmin') {
    echo "<script>alert('Unauthorized access.'); window.location.href='shifts.php';</script>";
    exit;
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <title>Companies Management</title>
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
        }

        .btn-primary {
            background: #4f46e5;
            color: #fff;
        }

        .btn-primary:hover {
            background: #4338ca;
        }

        .btn-light {
            background: #f3f4f6;
            color: #111827;
        }

        .table th {
            font-weight: 600;
            color: #334155;
            background: #f8fafc;
            user-select: none;
        }

        .table th,
        .table td {
            padding: 12px 14px;
            border-bottom: 1px solid #eef0f3;
        }

        .pill {
            border-radius: 999px;
            padding: 3px 10px;
            font-size: 12px;
        }

        .badge-active { background: #dcfce7; color: #166534; }
        .badge-inactive { background: #ffedd5; color: #9a3412; }
        .badge-pending { background: #fef08a; color: #854d0e; }
        .badge-rejected { background: #fee2e2; color: #991b1b; }
        .badge-shutdown { background: #f1f5f9; color: #334155; }

        .icon-btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            width: 38px;
            height: 38px;
            border-radius: 50%;
        }

        .icon-btn:hover {
            transform: scale(1.05);
            box-shadow: 0 4px 10px rgba(2, 6, 23, .08);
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
    </style>
</head>

<body class="bg-slate-50 text-slate-800">
    <div class="min-h-screen w-full flex">
        <?php sidebar('companies'); ?>
        <div class="flex-1 flex flex-col min-w-0">
            <?php navbar(); ?>

            <main class="flex-1 main-body">
                <div class="mx-auto max-w-7xl px-4 py-6">
                    <div class="flex items-center justify-between mb-4">
                        <h1 class="text-2xl font-semibold">Companies Management</h1>
                    </div>

                    <section class="card">
                        <div class="card-header flex items-center justify-between">
                            <span>Registered Companies</span>
                            <div class="flex items-center gap-3">
                                <div class="hidden md:flex items-center gap-2">
                                    <label class="text-sm text-slate-500">Show</label>
                                    <select id="pageSize" class="input w-24">
                                        <option value="10">10</option>
                                        <option value="25">25</option>
                                        <option value="50">50</option>
                                    </select>
                                    <span class="text-sm text-slate-500">entries</span>
                                </div>
                                <div class="relative">
                                    <input id="searchInput" class="input pl-10" placeholder="Search company name, email..." />
                                    <i class="fa fa-search absolute left-3 top-1/2 -translate-y-1/2 text-slate-400"></i>
                                </div>
                            </div>
                        </div>

                        <div class="card-body">
                            <div class="overflow-x-auto">
                                <table class="table w-full">
                                    <thead>
                                        <tr>
                                            <th class="w-24">
                                                <span id="sort-acc_no" class="sort-btn">
                                                    Acc No <span class="sort-arrow"><i class="fa fa-sort"></i></span>
                                                </span>
                                            </th>
                                            <th class="w-16 text-center">Image</th>
                                            <th>
                                                <span id="sort-name" class="sort-btn">
                                                    Name <span class="sort-arrow"><i class="fa fa-sort"></i></span>
                                                </span>
                                            </th>
                                            <th>Email</th>
                                            <th>Phone</th>
                                            <th>Location</th>
                                            <th class="w-28">
                                                <span id="sort-status" class="sort-btn">
                                                    Status <span class="sort-arrow"><i class="fa fa-sort"></i></span>
                                                </span>
                                            </th>
                                            <th class="w-32 text-center">Actions</th>
                                        </tr>
                                    </thead>
                                    <tbody id="companiesTbody">
                                        <tr>
                                            <td colspan="8" class="text-center text-slate-500 py-8">Loading…</td>
                                        </tr>
                                    </tbody>
                                </table>
                            </div>

                            <div class="mt-4 flex items-center justify-between">
                                <p id="resultInfo" class="text-sm text-slate-500">—</p>
                                <div class="flex items-center gap-2">
                                    <button id="prevBtn" class="btn btn-light">
                                        <i class="fa fa-chevron-left mr-1"></i>Prev
                                    </button>
                                    <span id="pageIndicator" class="text-sm text-slate-600">1 / 1</span>
                                    <button id="nextBtn" class="btn btn-light">
                                        Next<i class="fa fa-chevron-right ml-1"></i>
                                    </button>
                                </div>
                            </div>
                        </div>
                    </section>
                </div>
            </main>
        </div>
    </div>

    <div id="manageModal" class="hidden fixed inset-0 z-[100] flex items-center justify-center bg-slate-900/50 backdrop-blur-sm">
        <div class="bg-white rounded-xl shadow-xl w-full max-w-2xl max-h-[90vh] overflow-y-auto m-4">
            <div class="flex items-center justify-between p-5 border-b border-slate-100">
                <h3 class="text-xl font-semibold text-slate-800">Manage Company</h3>
                <button class="text-slate-400 hover:text-slate-600 transition-colors" onclick="closeManageModal()">
                    <i class="fa fa-times text-xl"></i>
                </button>
            </div>
            <div class="p-6" id="manageModalBody">
                <!-- Details go here -->
            </div>
            <div class="p-5 border-t border-slate-100 bg-slate-50/80 rounded-b-xl flex justify-end gap-3" id="manageModalFooter">
                <!-- Status Action buttons go here -->
            </div>
        </div>
    </div>

    <?= script_list() ?>

    <!-- Include sweetalert for confirmations if available in the project, else we use standard confirm -->
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

    <script>
        // ------- State -------
        let currentPage = 1,
            totalPages = 1,
            totalItems = 0,
            pageSize = 10;
        let searchTerm = '',
            sortBy = 'acc_no',
            sortDir = 'desc';
        let companiesData = [];

        const tbody = document.getElementById('companiesTbody');
        const pageIndicator = document.getElementById('pageIndicator');
        const resultInfo = document.getElementById('resultInfo');
        const prevBtn = document.getElementById('prevBtn');
        const nextBtn = document.getElementById('nextBtn');
        const pageSizeSel = document.getElementById('pageSize');
        const searchInput = document.getElementById('searchInput');

        const hdrAccNo = document.getElementById('sort-acc_no');
        const hdrName = document.getElementById('sort-name');
        const hdrStatus = document.getElementById('sort-status');
        const allHdrs = [hdrAccNo, hdrName, hdrStatus];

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

        // Sorting
        function toggleSort(field) {
            if (sortBy === field) sortDir = (sortDir === 'asc' ? 'desc' : 'asc');
            else {
                sortBy = field;
                sortDir = 'asc';
            }
            currentPage = 1;
            loadCompanies();
        }

        function updateSortHeaderStyles() {
            allHdrs.forEach(h => h.classList.remove('sort-active'));
            const map = {
                'acc_no': hdrAccNo,
                'name': hdrName,
                'status': hdrStatus
            };
            const active = map[sortBy];
            if (active) active.classList.add('sort-active');
            allHdrs.forEach(el => {
                const icon = el.querySelector('.sort-arrow i');
                if (!icon) return;
                icon.className = (el === active)
                    ? (sortDir === 'asc' ? 'fa fa-sort-up' : 'fa fa-sort-down')
                    : 'fa fa-sort';
            });
        }
        hdrAccNo.addEventListener('click', () => toggleSort('acc_no'));
        hdrName.addEventListener('click', () => toggleSort('name'));
        hdrStatus.addEventListener('click', () => toggleSort('status'));

        function getBadgeHtml(status) {
            let badgeClass = 'badge-inactive';
            if (status === 'active') badgeClass = 'badge-active';
            else if (status === 'pending') badgeClass = 'badge-pending';
            else if (status === 'rejected') badgeClass = 'badge-rejected';
            else if (status === 'shutdown') badgeClass = 'badge-shutdown';
            return `<span class="pill ${badgeClass}">${escapeHtml((status || '').charAt(0).toUpperCase() + (status || '').slice(1))}</span>`;
        }

        function getActionsHtml(row) {
            const safeName = encodeURIComponent(row.name || '');
            const acc_no = row.acc_no;
            
            let html = '';
            
            if (row.status === 'pending') {
                html += `
                    <button class="btn bg-emerald-500 text-white hover:bg-emerald-600 transition-colors" onclick="updateStatus(${acc_no}, '${safeName}', 'active', 'approve')">
                        <i class="fa fa-check mr-2"></i>Approve
                    </button>
                    <button class="btn bg-rose-500 text-white hover:bg-rose-600 transition-colors" onclick="updateStatus(${acc_no}, '${safeName}', 'rejected', 'reject')">
                        <i class="fa fa-times mr-2"></i>Reject
                    </button>
                `;
            } else if (row.status === 'active') {
                html += `
                    <button class="btn bg-amber-500 text-white hover:bg-amber-600 transition-colors" onclick="updateStatus(${acc_no}, '${safeName}', 'inactive', 'stop the service for')">
                        <i class="fa fa-pause mr-2"></i>Stop Service
                    </button>
                    <button class="btn bg-slate-700 text-white hover:bg-slate-800 transition-colors" onclick="updateStatus(${acc_no}, '${safeName}', 'shutdown', 'shutdown')">
                        <i class="fa fa-power-off mr-2"></i>Shutdown
                    </button>
                `;
            } else if (row.status === 'inactive') {
                html += `
                    <button class="btn bg-emerald-500 text-white hover:bg-emerald-600 transition-colors" onclick="updateStatus(${acc_no}, '${safeName}', 'active', 'resume the service for')">
                        <i class="fa fa-play mr-2"></i>Resume Service
                    </button>
                    <button class="btn bg-slate-700 text-white hover:bg-slate-800 transition-colors" onclick="updateStatus(${acc_no}, '${safeName}', 'shutdown', 'shutdown')">
                        <i class="fa fa-power-off mr-2"></i>Shutdown
                    </button>
                `;
            } else {
                html += `
                    <button class="btn bg-emerald-500 text-white hover:bg-emerald-600 transition-colors" onclick="updateStatus(${acc_no}, '${safeName}', 'active', 'reactivate')">
                        <i class="fa fa-redo mr-2"></i>Reactivate
                    </button>
                `;
            }
            
            return `<div class="flex w-full gap-3 justify-end items-center">${html} <div class="flex-1"></div><button class="btn btn-light" onclick="closeManageModal()">Close</button></div>`;
        }

        function openManageModal(acc_no) {
            const company = companiesData.find(c => c.acc_no === acc_no);
            if (!company) return;

            const badgeHtml = getBadgeHtml(company.status);
            const imageHtml = company.image 
                ? `<img src="../images/uploaded/business_image/${escapeHtml(company.image)}" class="w-16 h-16 rounded object-cover shadow" alt="Logo" onerror="this.outerHTML='<div class=\\'w-16 h-16 rounded bg-slate-200 flex items-center justify-center text-slate-400 mx-auto\\'>Err</div>'" />`
                : `<div class="w-16 h-16 rounded bg-slate-200 flex items-center justify-center text-slate-400 mx-auto"><i class="fa fa-building text-2xl"></i></div>`;

            document.getElementById('manageModalBody').innerHTML = `
                <div class="flex gap-6 items-start">
                    <div class="shrink-0">${imageHtml}</div>
                    <div class="flex-1 space-y-4">
                        <div>
                            <h4 class="text-xl font-semibold text-slate-800">${escapeHtml(company.name)}</h4>
                            <div class="mt-2 flex items-center gap-2 text-sm text-slate-500">
                                <span>#${company.acc_no}</span>
                                <span>&bull;</span>
                                ${badgeHtml}
                            </div>
                        </div>
                        <div class="grid grid-cols-2 gap-6 pt-4 border-t border-slate-100">
                            <div>
                                <p class="text-[11px] text-slate-400 uppercase font-bold tracking-wider mb-2">Contact Info</p>
                                <p class="text-sm font-medium text-slate-700 flex items-center gap-2 mb-2"><i class="fa fa-envelope w-4 text-slate-400"></i> ${escapeHtml(company.email || '-')}</p>
                                <p class="text-sm font-medium text-slate-700 flex items-center gap-2"><i class="fa fa-phone w-4 text-slate-400"></i> ${escapeHtml(company.phone || '-')}</p>
                            </div>
                            <div>
                                <p class="text-[11px] text-slate-400 uppercase font-bold tracking-wider mb-2">Location Details</p>
                                <p class="text-sm font-medium text-slate-700 flex items-start gap-2 mb-2"><i class="fa fa-map-marker-alt w-4 text-slate-400 mt-1"></i> <span>${escapeHtml([company.street_add, company.city, company.state, company.zip].filter(Boolean).join(', ') || '-')}</span></p>
                            </div>
                        </div>
                        <div class="pt-4 border-t border-slate-100">
                            <p class="text-[11px] text-slate-400 uppercase font-bold tracking-wider mb-2">System Details</p>
                            <p class="text-sm font-medium text-slate-700 flex items-center gap-2"><i class="fa fa-calendar-alt w-4 text-slate-400"></i> Joined: ${escapeHtml(company.created_at || '-')}</p>
                        </div>
                    </div>
                </div>
            `;

            document.getElementById('manageModalFooter').innerHTML = getActionsHtml(company);
            document.getElementById('manageModal').classList.remove('hidden');
        }

        function closeManageModal() {
            document.getElementById('manageModal').classList.add('hidden');
        }

        // Data loaders
        async function loadCompanies() {
            updateSortHeaderStyles();
            const url =
                `../api/company_management.php?action=list&q=${encodeURIComponent(searchTerm)}&page=${currentPage}` +
                `&limit=${pageSize}&sort_by=${encodeURIComponent(sortBy)}&sort_dir=${encodeURIComponent(sortDir)}`;
            tbody.innerHTML =
                `<tr><td colspan="8" class="text-center text-slate-500 py-8">Loading…</td></tr>`;
            try {
                const res = await fetch(url);
                const json = await res.json();
                if (!json.success) throw new Error(json.error || 'Failed to load');

                const { items, page, pages, total } = json.data;
                companiesData = items;
                currentPage = page;
                totalPages = pages;
                totalItems = total;

                if (!items.length) {
                    tbody.innerHTML =
                        `<tr><td colspan="8" class="text-center text-slate-500 py-8">No companies found.</td></tr>`;
                } else {
                    tbody.innerHTML = items.map(row => {
                        const badge = getBadgeHtml(row.status);
                        const location = [row.city, row.state].filter(Boolean).join(', ');
                        
                        let imageHtml = '<div class="w-10 h-10 rounded bg-slate-200 flex items-center justify-center text-slate-400 text-xs mx-auto">No Img</div>';
                        if (row.image) {
                            imageHtml = `<img src="../images/uploaded/business_image/${escapeHtml(row.image)}" class="w-10 h-10 rounded object-cover mx-auto shadow-sm" alt="Logo" onerror="this.outerHTML='<div class=\\'w-10 h-10 rounded bg-slate-200 flex items-center justify-center text-slate-400 text-xs mx-auto\\'>Err</div>'" />`;
                        }

                        return `
            <tr>
              <td class="text-slate-500 font-medium">#${row.acc_no}</td>
              <td class="text-center align-middle">${imageHtml}</td>
              <td class="font-medium">${escapeHtml(row.name)}</td>
              <td>${escapeHtml(row.email || '')}</td>
              <td>${escapeHtml(row.phone || '')}</td>
              <td>${escapeHtml(location || '-')}</td>
              <td>${badge}</td>
              <td class="text-center whitespace-nowrap">
                <button title="Manage Company" class="btn btn-primary text-sm px-4 py-1.5 inline-flex items-center shadow-sm" onclick="openManageModal(${row.acc_no})">
                    <i class="fa fa-cog mr-1.5"></i> Manage
                </button>
              </td>
            </tr>`;
                    }).join('');
                }

                pageIndicator.textContent = `${currentPage} / ${totalPages}`;
                const start = (currentPage - 1) * pageSize + 1;
                const end = Math.min(currentPage * pageSize, totalItems);
                resultInfo.textContent = totalItems === 0
                    ? 'Showing 0 to 0 of 0 entries'
                    : `Showing ${start} to ${end} of ${totalItems} entries`;

                prevBtn.disabled = currentPage <= 1;
                nextBtn.disabled = currentPage >= totalPages;
                prevBtn.classList.toggle('opacity-50', prevBtn.disabled);
                nextBtn.classList.toggle('opacity-50', nextBtn.disabled);

            } catch (e) {
                tbody.innerHTML = `<tr><td colspan="8" class="text-center text-red-500 py-8"><i class="fa fa-exclamation-triangle mr-2"></i> ${e.message}</td></tr>`;
            }
        }

        async function updateStatus(acc_no, nameEnc, new_status, actionText) {
            const name = decodeURIComponent(nameEnc);
            if (typeof Swal !== 'undefined') {
                const result = await Swal.fire({
                    title: 'Confirm Action',
                    text: `Are you sure you want to ${actionText} ${name}?`,
                    icon: 'warning',
                    showCancelButton: true,
                    confirmButtonColor: '#4f46e5',
                    cancelButtonColor: '#cbd5e1',
                    confirmButtonText: 'Yes, proceed!'
                });
                if (!result.isConfirmed) return;
            } else {
                if (!confirm(`Are you sure you want to ${actionText} ${name}?`)) return;
            }

            try {
                const fd = new FormData();
                fd.append('action', 'update_status');
                fd.append('acc_no', acc_no);
                fd.append('new_status', new_status);

                const res = await fetch('../api/company_management.php', {
                    method: 'POST',
                    body: fd
                });
                const json = await res.json();
                if (!json.success) throw new Error(json.error || 'Failed to update status');
                
                if (typeof Swal !== 'undefined') {
                    Swal.fire('Updated!', `Company has been ${new_status === 'active' ? 'activated' : new_status}.`, 'success');
                }
                closeManageModal();
                loadCompanies();
            } catch (e) {
                if (typeof Swal !== 'undefined') {
                    Swal.fire('Error', e.message, 'error');
                } else {
                    alert('Error: ' + e.message);
                }
            }
        }

        // Event Listeners
        searchInput.addEventListener('input', () => {
            searchTerm = searchInput.value;
            currentPage = 1;
            loadCompanies();
        });

        pageSizeSel.addEventListener('change', () => {
            pageSize = Number(pageSizeSel.value);
            currentPage = 1;
            loadCompanies();
        });

        prevBtn.addEventListener('click', () => {
            if (currentPage > 1) {
                currentPage--;
                loadCompanies();
            }
        });

        nextBtn.addEventListener('click', () => {
            if (currentPage < totalPages) {
                currentPage++;
                loadCompanies();
            }
        });

        // Init
        loadCompanies();
    </script>
</body>

</html>
