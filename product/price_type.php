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
    <title>Price Types · Management</title>
    <?php app_favicon(); ?>

    <!-- TailwindCSS CDN -->
    <script src="https://cdn.tailwindcss.com"></script>
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css" />

    <style>
        .sidebar {
            transition: width .25s ease;
        }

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

        .icon-btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            width: 38px;
            height: 38px;
            border-radius: 50%;
            transition: background .2s ease, transform .1s ease, box-shadow .2s ease;
        }

        .icon-btn:hover {
            transform: scale(1.05);
            box-shadow: 0 4px 10px rgba(2, 6, 23, .08);
        }

        .icon-btn i {
            font-size: 15px;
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
    </style>
</head>

<body class="bg-slate-50 text-slate-800">
    <div class="min-h-screen w-full flex">
        <?php sidebar('tables.data'); ?>
        <div class="flex-1 flex flex-col min-w-0">
            <?php navbar(); ?>

            <main class="flex-1 main-body">
                <div class="mx-auto max-w-7xl px-4 py-6">
                    <div class="flex items-center justify-between mb-4">
                        <h1 class="text-2xl font-semibold">Price Types</h1>
                        <button id="addBtn" class="btn btn-primary">
                            <i class="fa fa-plus mr-2"></i> Add Price Type
                        </button>
                    </div>

                    <section class="card">
                        <div class="card-header flex items-center justify-between">
                            <span>Data Table</span>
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
                                    <input id="searchInput" class="input pl-10" placeholder="Search price type name..." />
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
                                                <span id="sort-id" class="sort-btn"><span>ID</span>
                                                    <span class="sort-arrow"><i class="fa fa-sort"></i></span>
                                                </span>
                                            </th>
                                            <th>
                                                <span id="sort-name" class="sort-btn"><span>Price Type Name</span>
                                                    <span class="sort-arrow"><i class="fa fa-sort"></i></span>
                                                </span>
                                            </th>
                                            <th>Note</th>
                                            <th class="w-40 text-center">Actions</th>
                                        </tr>
                                    </thead>
                                    <tbody id="typesTbody">
                                        <tr>
                                            <td colspan="4" class="text-center text-slate-500 py-8">Loading…</td>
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

    <!-- =============== Modal (Add/Edit) =============== -->
    <div id="typeModal" class="fixed inset-0 z-50 hidden" aria-hidden="true">
        <div id="modalBackdrop" class="absolute inset-0 modal-backdrop"></div>

        <div class="absolute inset-0 flex items-start md:items-center justify-center p-4 md:p-6">
            <div id="modalPanel" class="w-full max-w-lg mx-auto bg-white rounded-2xl shadow-xl border border-slate-200 modal-enter">
                <div class="px-5 py-4 border-b border-slate-100 flex items-center justify-between">
                    <h3 id="modalTitle" class="text-lg font-semibold">Add Price Type</h3>
                    <button id="closeModalBtn" class="text-slate-500 hover:text-slate-700 p-2" title="Close">
                        <i class="fa fa-times"></i>
                    </button>
                </div>

                <form id="typeForm" class="p-5 space-y-4">
                    <input type="hidden" id="typeId" />
                    <div>
                        <label class="block text-sm mb-1">Price Type Name <span class="text-red-500">*</span></label>
                        <input id="typeName" class="input" placeholder="e.g., Retail, Wholesale, VIP" required />
                    </div>
                    <div>
                        <label class="block text-sm mb-1">Note</label>
                        <input id="note" class="input" maxlength="255" placeholder="(Optional) Short description" />
                    </div>

                    <div class="pt-2 grid grid-cols-2 gap-3">
                        <button type="submit" class="btn btn-primary">Save</button>
                        <button type="button" id="resetBtn" class="btn btn-light">Reset</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    <!-- =============== /Modal =============== -->

    <?= script_list() ?>

    <script>
        // ------- State -------
        let currentPage = 1;
        let totalPages = 1;
        let totalItems = 0;
        let pageSize = 10;
        let searchTerm = '';
        let sortBy = 'id'; // id | name
        let sortDir = 'desc'; // asc | desc

        const tbody = document.getElementById('typesTbody');
        const pageIndicator = document.getElementById('pageIndicator');
        const resultInfo = document.getElementById('resultInfo');
        const prevBtn = document.getElementById('prevBtn');
        const nextBtn = document.getElementById('nextBtn');
        const pageSizeSel = document.getElementById('pageSize');
        const searchInput = document.getElementById('searchInput');

        // Sort headers
        const hdrId = document.getElementById('sort-id');
        const hdrName = document.getElementById('sort-name');
        const allHdrs = [hdrId, hdrName];

        // Modal elements
        const modal = document.getElementById('typeModal');
        const modalBackdrop = document.getElementById('modalBackdrop');
        const modalPanel = document.getElementById('modalPanel');
        const modalTitle = document.getElementById('modalTitle');
        const addBtn = document.getElementById('addBtn');
        const closeModalBtn = document.getElementById('closeModalBtn');

        // Form
        const typeForm = document.getElementById('typeForm');
        const typeId = document.getElementById('typeId');
        const typeName = document.getElementById('typeName');
        const note = document.getElementById('note');
        const resetBtn = document.getElementById('resetBtn');

        // ------- Fetch & Render -------
        async function loadTypes() {
            const url = `../api/price_types.php?action=list&q=${encodeURIComponent(searchTerm)}&page=${currentPage}&limit=${pageSize}&sort_by=${encodeURIComponent(sortBy)}&sort_dir=${encodeURIComponent(sortDir)}`;
            tbody.innerHTML = `<tr><td colspan="4" class="text-center text-slate-500 py-8">Loading…</td></tr>`;
            try {
                const res = await fetch(url);
                const json = await res.json();
                if (!json.success) throw new Error(json.error || 'Failed to load');
                const {
                    items,
                    page,
                    pages,
                    total
                } = json.data;

                currentPage = page;
                totalPages = pages;
                totalItems = total;

                if (!items.length) {
                    tbody.innerHTML = `<tr><td colspan="4" class="text-center text-slate-500 py-8">No records found.</td></tr>`;
                } else {
                    tbody.innerHTML = items.map(row => {
                        return `
              <tr>
                <td class="text-slate-500">${row.id}</td>
                <td class="font-medium">${escapeHtml(row.name)}</td>
                <td class="text-slate-600">${escapeHtml(row.note ?? '')}</td>
                <td class="text-center">
                  <div class="inline-flex gap-2">
                    <button class="icon-btn bg-blue-500 hover:bg-blue-600 text-white" title="Edit" onclick="editType(${row.id})">
                      <i class="fa fa-pen"></i>
                    </button>
                    <button class="icon-btn bg-red-500 hover:bg-red-600 text-white" title="Delete" onclick="deleteType(${row.id})">
                      <i class="fa fa-trash"></i>
                    </button>
                  </div>
                </td>
              </tr>
            `;
                    }).join('');
                }

                pageIndicator.textContent = `${currentPage} / ${totalPages || 1}`;
                resultInfo.textContent = items.length ?
                    `Showing ${(page-1)*pageSize + 1}–${(page-1)*pageSize + items.length} of ${total} entries` :
                    `Showing 0 of ${total} entries`;

                prevBtn.disabled = currentPage <= 1;
                nextBtn.disabled = currentPage >= totalPages;

                updateSortHeaderStyles();

            } catch (e) {
                tbody.innerHTML = `<tr><td colspan="4" class="text-center text-red-600 py-8">${e.message}</td></tr>`;
                pageIndicator.textContent = `—`;
                resultInfo.textContent = '';
            }
        }

        // ------- Helpers -------
        function escapeHtml(s) {
            return (s ?? '').toString().replace(/[&<>"']/g, m => ({
                '&': '&amp;',
                '<': '&lt;',
                '>': '&gt;',
                '"': '&quot;',
                "'": '&#039;'
            } [m]));
        }

        function resetForm() {
            typeId.value = '';
            typeName.value = '';
            note.value = '';
            typeName.focus();
        }

        // ------- Sort controls -------
        function toggleSort(field) {
            if (sortBy === field) {
                sortDir = (sortDir === 'asc') ? 'desc' : 'asc';
            } else {
                sortBy = field;
                sortDir = 'asc';
            }
            currentPage = 1;
            loadTypes();
        }

        function updateSortHeaderStyles() {
            allHdrs.forEach(h => h.classList.remove('sort-active'));
            const active = (sortBy === 'id') ? hdrId : hdrName;
            if (active) active.classList.add('sort-active');

            [hdrId, hdrName].forEach(el => {
                const icon = el.querySelector('.sort-arrow i');
                if (!icon) return;
                if (el === active) {
                    icon.className = sortDir === 'asc' ? 'fa fa-sort-up' : 'fa fa-sort-down';
                } else {
                    icon.className = 'fa fa-sort';
                }
            });
        }

        hdrId.addEventListener('click', () => toggleSort('id'));
        hdrName.addEventListener('click', () => toggleSort('name'));

        // ------- Modal controls -------
        function openModal(titleText = 'Add Price Type') {
            modalTitle.textContent = titleText;
            modal.classList.remove('hidden');
            modalPanel.classList.remove('modal-exit', 'modal-exit-active');
            modalPanel.classList.add('modal-enter');
            requestAnimationFrame(() => {
                modalPanel.classList.add('modal-enter-active');
            });
            setTimeout(() => {
                modalPanel.classList.remove('modal-enter', 'modal-enter-active');
            }, 130);
            typeName.focus();
        }

        function closeModal() {
            modalPanel.classList.add('modal-exit');
            requestAnimationFrame(() => {
                modalPanel.classList.add('modal-exit-active');
            });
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
            openModal('Add Price Type');
        });

        // ------- Actions -------
        async function editType(id) {
            try {
                const res = await fetch(`../api/price_types.php?action=get&id=${id}`);
                const json = await res.json();
                if (!json.success) throw new Error(json.error || 'Failed');

                const row = json.data;
                typeId.value = row.id;
                typeName.value = row.name ?? '';
                note.value = row.note ?? '';
                openModal('Edit Price Type');
            } catch (e) {
                alert(e.message);
            }
        }
        window.editType = editType;

        async function deleteType(id) {
            if (!confirm('Delete this price type?')) return;
            try {
                const res = await fetch(`../api/price_types.php?action=delete&id=${id}`, {
                    method: 'POST'
                });
                const json = await res.json();
                if (!json.success) throw new Error(json.error || 'Delete failed');
                if (currentPage > 1 && ((totalItems - 1) <= (pageSize * (currentPage - 1)))) {
                    currentPage -= 1;
                }
                await loadTypes();
            } catch (e) {
                alert(e.message);
            }
        }
        window.deleteType = deleteType;

        typeForm.addEventListener('submit', async (ev) => {
            ev.preventDefault();
            const name = typeName.value.trim();
            const noteVal = note.value.trim();

            if (!name) {
                alert('Price type name is required.');
                return;
            }
            const payload = new FormData();
            payload.append('action', 'save');
            if (typeId.value) payload.append('id', typeId.value);
            payload.append('name', name);
            payload.append('note', noteVal);

            try {
                const res = await fetch(`../api/price_types.php?action=save`, {
                    method: 'POST',
                    body: payload
                });
                const json = await res.json();
                if (!json.success) throw new Error(json.error || 'Save failed');
                closeModal();
                await loadTypes();
            } catch (e) {
                alert(e.message);
            }
        });

        resetBtn.addEventListener('click', () => resetForm());
        prevBtn.addEventListener('click', () => {
            if (currentPage > 1) {
                currentPage -= 1;
                loadTypes();
            }
        });
        nextBtn.addEventListener('click', () => {
            if (currentPage < totalPages) {
                currentPage += 1;
                loadTypes();
            }
        });
        pageSizeSel.addEventListener('change', () => {
            pageSize = Number(pageSizeSel.value || 10);
            currentPage = 1;
            loadTypes();
        });

        let searchTimer = null;
        searchInput.addEventListener('input', () => {
            clearTimeout(searchTimer);
            searchTimer = setTimeout(() => {
                searchTerm = searchInput.value.trim();
                currentPage = 1;
                loadTypes();
            }, 250);
        });

        // init
        (async () => {
            pageSizeSel.value = '10';
            updateSortHeaderStyles();
            await loadTypes();
        })();
    </script>
</body>

</html>