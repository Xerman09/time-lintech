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
  <meta charset="utf-8"/>
  <meta name="viewport" content="width=device-width, initial-scale=1" />
  <title>Attendance Report · All Employees</title>
    <?php app_favicon(); ?>

  <script src="https://cdn.tailwindcss.com"></script>
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css"/>

  <style>
    .card { background:#fff; border:1px solid #e5e7eb; border-radius:14px; }
    .card-header { padding:16px 18px; border-bottom:1px solid #eef0f3; font-weight:600; }
    .card-body { padding:18px 20px; }
    .input { border:1px solid #e5e7eb; border-radius:10px; padding:10px 12px; width:100%; }
    .btn { border-radius:12px; padding:10px 16px; font-weight:700; }
    .btn-primary { background:#4f46e5; color:#fff; }
    .btn-light { background:#f3f4f6; color:#111827; }
    .mono { font-variant-numeric: tabular-nums; font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, "Liberation Mono", "Courier New", monospace; }
    .badge { border-radius:999px; padding:3px 10px; font-size:12px; }
  </style>
</head>
<body class="bg-slate-50 text-slate-800">
  <div class="min-h-screen w-full flex">
    <?php sidebar('attendance.report'); ?>
    <div class="flex-1 flex flex-col min-w-0">
      <?php navbar(); ?>

      <main class="flex-1">
        <div class="mx-auto max-w-7xl px-4 py-6 space-y-6">
          <!-- Filters -->
          <section class="card">
            <div class="card-header">Filters</div>
            <div class="card-body grid md:grid-cols-5 gap-3 items-end">
              <div>
                <label class="text-sm text-slate-600">Date From</label>
                <input type="date" id="dateFrom" class="input"/>
              </div>
              <div>
                <label class="text-sm text-slate-600">Date To</label>
                <input type="date" id="dateTo" class="input"/>
              </div>
              <div class="md:col-span-2">
                <label class="text-sm text-slate-600">Search (name, username, email, department)</label>
                <input type="text" id="search" class="input" placeholder="e.g., Dela Cruz, HR, j.santos"/>
              </div>
              <div class="flex gap-2">
                <button id="applyBtn" class="btn btn-primary w-full md:w-auto"><i class="fa fa-filter mr-2"></i>Apply</button>
                <button id="exportBtn" class="btn btn-light w-full md:w-auto"><i class="fa fa-file-export mr-2"></i>Export CSV</button>
              </div>
            </div>
          </section>

          <!-- Totals -->
          <section class="grid md:grid-cols-3 gap-4">
            <div class="card">
              <div class="card-body">
                <div class="text-sm text-slate-500">Rows</div>
                <div id="rowsTotal" class="text-2xl font-semibold">0</div>
              </div>
            </div>
            <div class="card">
              <div class="card-body">
                <div class="text-sm text-slate-500">Worked (Grand Total)</div>
                <div id="grandWorked" class="text-2xl font-semibold mono">00:00:00</div>
              </div>
            </div>
            <div class="card">
              <div class="card-body">
                <div class="text-sm text-slate-500">Page Size</div>
                <div class="flex items-center gap-2">
                  <select id="pageSize" class="input w-24">
                    <option value="25">25</option>
                    <option value="50">50</option>
                    <option value="100">100</option>
                  </select>
                  <span id="pageInfo" class="text-sm text-slate-600">—</span>
                </div>
              </div>
            </div>
          </section>

          <!-- Table -->
          <section class="card">
            <div class="card-header flex items-center justify-between">
              <span>Attendance</span>
              <div class="flex items-center gap-2 text-sm">
                <label>Sort by</label>
                <select id="sortBy" class="input w-48">
                  <option value="work_date">Date</option>
                  <option value="last_name">Last Name</option>
                  <option value="first_name">First Name</option>
                  <option value="dept_name">Department</option>
                  <option value="worked_sec">Worked Seconds</option>
                </select>
                <select id="sortDir" class="input w-28">
                  <option value="desc">Desc</option>
                  <option value="asc">Asc</option>
                </select>
              </div>
            </div>

            <div class="card-body overflow-x-auto">
              <table class="min-w-full text-sm">
                <thead>
                  <tr class="text-left text-slate-600">
                    <th class="py-2 pr-4">Date</th>
                    <th class="py-2 pr-4">Employee</th>
                    <th class="py-2 pr-4">Department</th>
                    <th class="py-2 pr-4">Time In</th>
                    <th class="py-2 pr-4">Break In</th>
                    <th class="py-2 pr-4">Break Out</th>
                    <th class="py-2 pr-4">Time Out</th>
                    <th class="py-2 pr-4">Source</th>
                    <th class="py-2 pr-4">Worked</th>
                    <th class="py-2 pr-4">Status</th>
                  </tr>
                </thead>
                <tbody id="tbody">
                  <tr><td colspan="10" class="py-6 text-slate-500 text-center">Loading…</td></tr>
                </tbody>
              </table>

              <div class="mt-4 flex items-center justify-between">
                <button id="prevBtn" class="btn btn-light"><i class="fa fa-chevron-left mr-2"></i>Prev</button>
                <div id="paginLabel" class="text-sm text-slate-600">—</div>
                <button id="nextBtn" class="btn btn-light">Next<i class="fa fa-chevron-right ml-2"></i></button>
              </div>
            </div>
          </section>

          <!-- Per-user summary -->
          <section class="card">
            <div class="card-header">Per-Employee Totals (within filters)</div>
            <div class="card-body overflow-x-auto">
              <table class="min-w-full text-sm">
                <thead>
                  <tr class="text-left text-slate-600">
                    <th class="py-2 pr-4">Employee</th>
                    <th class="py-2 pr-4">Department</th>
                    <th class="py-2 pr-4">Worked Total</th>
                  </tr>
                </thead>
                <tbody id="sumBody">
                  <tr><td colspan="3" class="py-6 text-slate-500 text-center">Loading…</td></tr>
                </tbody>
              </table>
            </div>
          </section>
        </div>
      </main>
    </div>
  </div>

  <?= script_list() ?>

  <script>
    const API = '../api/attendance_report.php';

    // State
    let page = 1, pages = 1, total = 0, limit = 25;
    let dateFrom, dateTo, q = '';
    let sortBy = 'work_date', sortDir = 'desc';

    // DOM
    const dateFromEl = document.getElementById('dateFrom');
    const dateToEl   = document.getElementById('dateTo');
    const searchEl   = document.getElementById('search');
    const applyBtn   = document.getElementById('applyBtn');
    const exportBtn  = document.getElementById('exportBtn');

    const pageSizeEl = document.getElementById('pageSize');
    const pageInfoEl = document.getElementById('pageInfo');
    const prevBtn    = document.getElementById('prevBtn');
    const nextBtn    = document.getElementById('nextBtn');
    const paginLabel = document.getElementById('paginLabel');

    const sortByEl = document.getElementById('sortBy');
    const sortDirEl = document.getElementById('sortDir');

    const rowsTotalEl   = document.getElementById('rowsTotal');
    const grandWorkedEl = document.getElementById('grandWorked');

    const tbody   = document.getElementById('tbody');
    const sumBody = document.getElementById('sumBody');

    // Utils
    const pad = (n) => String(n).padStart(2,'0');
    function fmtHMS(sec) {
      sec = Math.max(0, Number(sec||0));
      const h = Math.floor(sec/3600);
      const m = Math.floor((sec%3600)/60);
      const s = sec%60;
      return `${pad(h)}:${pad(m)}:${pad(s)}`;
    }
    function escapeHtml(s) {
      return (s ?? '').toString().replace(/[&<>"']/g, m => ({
        '&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#039;'
      }[m]));
    }

    function renderSourceBadge(r) {
      const src = r.attendance_source || '';
      if (src === 'face_recognition') {
        return `<span class="badge bg-violet-100 text-violet-700 whitespace-nowrap" title="${escapeHtml(r.time_in_address || 'Face Recognition Kiosk')}"><i class="fa-solid fa-camera mr-1"></i>Face Recognition</span>`;
      }
      if (src === 'web_geotag') {
        return `<span class="badge bg-emerald-100 text-emerald-700 whitespace-nowrap" title="${escapeHtml(r.time_in_address || 'Geotagged Web Punch')}"><i class="fa-solid fa-location-dot mr-1"></i>Web (Geotag)</span>`;
      }
      if (src === 'web') {
        return `<span class="badge bg-sky-100 text-sky-700 whitespace-nowrap" title="Web Portal"><i class="fa-solid fa-globe mr-1"></i>Web</span>`;
      }
      return '—';
    }

    function makeQuery(params) {
      const usp = new URLSearchParams(params);
      return usp.toString();
    }

    async function loadList() {
      const url = `${API}?action=list&${makeQuery({
        date_from: dateFrom, date_to: dateTo, q,
        page, limit, sort_by: sortBy, sort_dir: sortDir
      })}`;
      tbody.innerHTML = `<tr><td colspan="10" class="py-6 text-slate-500 text-center">Loading…</td></tr>`;
      const res = await fetch(url, {cache:'no-store'});
      const json = await res.json();
      if (!json.success) throw new Error(json.error || 'Failed to load');

      const { items, page:pg, pages:pgs, total:tot, total_worked_sec } = json.data;
      page = pg; pages = pgs; total = tot;

      rowsTotalEl.textContent = String(tot);
      grandWorkedEl.textContent = fmtHMS(total_worked_sec);

      if (!items.length) {
        tbody.innerHTML = `<tr><td colspan="10" class="py-6 text-slate-500 text-center">No results.</td></tr>`;
      } else {
        tbody.innerHTML = items.map(r => {
          // status
          let status = 'Present';
          if (!r.time_in) status = 'No Time In';
          else if (!r.time_out) status = 'Incomplete';
          // pill color
          const pill = status === 'Present'
            ? `<span class="badge bg-green-100 text-green-700">${status}</span>`
            : (status === 'Incomplete'
              ? `<span class="badge bg-amber-100 text-amber-700">${status}</span>`
              : `<span class="badge bg-red-100 text-red-700">${status}</span>`);

          const fullName = `${escapeHtml(r.last_name || '')}, ${escapeHtml(r.first_name || '')} ${escapeHtml(r.middle_name || '')}`.trim();

          return `
            <tr class="border-b border-slate-100">
              <td class="py-2 pr-4">${r.work_date}</td>
              <td class="py-2 pr-4">${fullName}</td>
              <td class="py-2 pr-4">${escapeHtml(r.dept_name || '')}</td>
              <td class="py-2 pr-4 mono">${r.time_in ?? '—'}</td>
              <td class="py-2 pr-4 mono">${r.break_in ?? '—'}</td>
              <td class="py-2 pr-4 mono">${r.break_out ?? '—'}</td>
              <td class="py-2 pr-4 mono">${r.time_out ?? '—'}</td>
              <td class="py-2 pr-4">${renderSourceBadge(r)}</td>
              <td class="py-2 pr-4 mono">${fmtHMS(r.worked_sec)}</td>
              <td class="py-2 pr-4">${pill}</td>
            </tr>
          `;
        }).join('');
      }

      prevBtn.disabled = page <= 1;
      nextBtn.disabled = page >= pages;
      paginLabel.textContent = `Page ${page} of ${pages}`;
      pageInfoEl.textContent = `${(page-1)*limit+1}–${Math.min(page*limit, total)} of ${total}`;
    }

    async function loadSummary() {
      const url = `${API}?action=summary&${makeQuery({
        date_from: dateFrom, date_to: dateTo, q,
        sort_by: 'last_name', sort_dir: 'asc'
      })}`;
      sumBody.innerHTML = `<tr><td colspan="3" class="py-6 text-slate-500 text-center">Loading…</td></tr>`;
      const res = await fetch(url, {cache:'no-store'});
      const json = await res.json();
      if (!json.success) throw new Error(json.error || 'Failed to load summary');

      const rows = json.data.items || [];
      if (!rows.length) {
        sumBody.innerHTML = `<tr><td colspan="3" class="py-6 text-slate-500 text-center">No data.</td></tr>`;
        return;
      }
      sumBody.innerHTML = rows.map(r => {
        const fullName = `${escapeHtml(r.last_name || '')}, ${escapeHtml(r.first_name || '')} ${escapeHtml(r.middle_name || '')}`.trim();
        return `
          <tr class="border-b border-slate-100">
            <td class="py-2 pr-4">${fullName}</td>
            <td class="py-2 pr-4">${escapeHtml(r.dept_name || '')}</td>
            <td class="py-2 pr-4 mono">${fmtHMS(r.worked_sec)}</td>
          </tr>
        `;
      }).join('');
    }

    function applyFilters(resetPage=true) {
      dateFrom = dateFromEl.value || '';
      dateTo   = dateToEl.value   || '';
      q        = searchEl.value.trim();
      sortBy   = sortByEl.value;
      sortDir  = sortDirEl.value;
      limit    = Number(pageSizeEl.value || 25);
      if (resetPage) page = 1;
      Promise.all([loadList(), loadSummary()]).catch(e => alert(e.message));
    }

    // Export
    function exportCSV() {
      const url = `${API}?action=export&${makeQuery({
        date_from: dateFrom, date_to: dateTo, q, sort_by: sortBy, sort_dir: sortDir
      })}`;
      window.location.href = url;
    }

    // Events
    applyBtn.addEventListener('click', () => applyFilters(true));
    exportBtn.addEventListener('click', exportCSV);
    prevBtn.addEventListener('click', () => { if (page>1){ page--; loadList(); }});
    nextBtn.addEventListener('click', () => { if (page<pages){ page++; loadList(); }});
    pageSizeEl.addEventListener('change', () => applyFilters(true));
    sortByEl.addEventListener('change', () => applyFilters(true));
    sortDirEl.addEventListener('change', () => applyFilters(true));

    // Init defaults (last 7 days)
    (function initDates(){
      const today = new Date();
      const to = today.toISOString().slice(0,10);
      const from = new Date(today.getTime() - 6*24*3600*1000).toISOString().slice(0,10);
      dateFromEl.value = from;
      dateToEl.value = to;
      pageSizeEl.value = '25';
      sortByEl.value = 'work_date';
      sortDirEl.value = 'desc';
      applyFilters(true);
    })();
  </script>
</body>
</html>
