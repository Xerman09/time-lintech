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
  <title>Daily Attendance Report</title>
    <?php app_favicon(); ?>

  <script src="https://cdn.tailwindcss.com"></script>
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css" />
  <style>
    .card{background:#fff;border:1px solid #e5e7eb;border-radius:14px}
    .card-header{padding:16px 18px;border-bottom:1px solid #eef0f3;font-weight:600}
    .card-body{padding:18px 20px}
    .btn{border-radius:12px;padding:10px 14px;font-weight:700}
    .btn-primary{background:#4f46e5;color:#fff}
    .btn-outline{border:1px solid #cbd5e1;background:#fff}
    .mono{font-variant-numeric:tabular-nums;font-family:ui-monospace,SFMono-Regular,Menlo,Monaco,Consolas,"Liberation Mono","Courier New",monospace}
    .badge{display:inline-block;border-radius:999px;padding:4px 10px;font-weight:700;font-size:12px}
    .b-gray{background:#f1f5f9;color:#334155}
    .b-green{background:#dcfce7;color:#166534}
    .b-yellow{background:#fef9c3;color:#854d0e}
    .b-blue{background:#dbeafe;color:#1e3a8a}
    .b-slate{background:#e2e8f0;color:#0f172a}

    .table th{white-space:nowrap}
  </style>
</head>
<body class="bg-slate-50 text-slate-800">
  <div class="min-h-screen w-full flex">
    <?php sidebar('report_today'); ?>
    <div class="flex-1 flex flex-col min-w-0">
      <?php navbar(); ?>

      <main class="flex-1">
        <div class="mx-auto max-w-7xl px-4 py-6 space-y-6">

          <!-- Header / Filters -->
          <section class="card">
            <div class="card-header flex items-center justify-between">
              <h1 class="text-xl">Daily Attendance Report</h1>
              <div id="tzLabel" class="text-sm text-slate-500">—</div>
            </div>
            <div class="card-body space-y-4">
              <div class="grid grid-cols-1 md:grid-cols-12 gap-3 items-end">
                <div class="md:col-span-3">
                  <label class="text-xs text-slate-500 block mb-1">Date</label>
                  <input id="date" type="date" class="border border-slate-300 rounded-lg px-3 py-2 bg-white w-full"/>
                </div>
                <div class="md:col-span-3">
                  <label class="text-xs text-slate-500 block mb-1">Timezone</label>
                  <select id="tz" class="border border-slate-300 rounded-lg px-3 py-2 bg-white w-full">
                    <option value="America/Chicago">America/Chicago (Illinois)</option>
                    <option value="Asia/Manila">Asia/Manila (Philippines)</option>
                  </select>
                </div>
                <div class="md:col-span-3">
                  <label class="text-xs text-slate-500 block mb-1">Search (name/username)</label>
                  <input id="q" type="text" class="border border-slate-300 rounded-lg px-3 py-2 bg-white w-full" placeholder="e.g. raymond"/>
                </div>
                <div class="md:col-span-3 flex items-center gap-2">
                  <button id="btnSearch" class="btn btn-primary flex-1"><i class="fa fa-search mr-1.5"></i>Search</button>
                  <button id="btnReset" class="btn btn-outline" title="Reset filters"><i class="fa fa-eraser mr-1"></i>Reset</button>
                  <button id="btnCSV" class="btn btn-outline" title="Export to CSV"><i class="fa fa-file-csv mr-1"></i>CSV</button>
                </div>
              </div>

              <!-- KPIs -->
              <div id="kpis" class="grid grid-cols-2 md:grid-cols-5 gap-3">
                <div class="p-3 border rounded-xl">
                  <div class="text-xs text-slate-500">Absent</div>
                  <div id="kAbsent" class="mono text-2xl font-semibold">0</div>
                </div>
                <div class="p-3 border rounded-xl">
                  <div class="text-xs text-slate-500">Present</div>
                  <div id="kPresent" class="mono text-2xl font-semibold">0</div>
                </div>
                <div class="p-3 border rounded-xl">
                  <div class="text-xs text-slate-500">Working</div>
                  <div id="kWorking" class="mono text-2xl font-semibold">0</div>
                </div>
                <div class="p-3 border rounded-xl">
                  <div class="text-xs text-slate-500">On Break</div>
                  <div id="kBreak" class="mono text-2xl font-semibold">0</div>
                </div>
                <div class="p-3 border rounded-xl">
                  <div class="text-xs text-slate-500">Completed</div>
                  <div id="kDone" class="mono text-2xl font-semibold">0</div>
                </div>
              </div>

              <!-- Table -->
              <div class="overflow-x-auto">
                <table class="min-w-full text-sm table">
                  <thead>
                    <tr class="text-left text-slate-600 border-b border-slate-100">
                      <th class="py-2 pr-4">Name</th>
                      <th class="py-2 pr-4">Username</th>
                      <th class="py-2 pr-4">Position</th>
                      <th class="py-2 pr-4">Status</th>
                      <th class="py-2 pr-4">Source</th>
                      <th class="py-2 pr-4">Time In</th>
                      <th class="py-2 pr-4">Break In</th>
                      <th class="py-2 pr-4">Break Out</th>
                      <th class="py-2 pr-4">Time Out</th>
                      <th class="py-2 pr-4">Worked</th>
                    </tr>
                  </thead>
                  <tbody id="rows">
                    <tr><td colspan="10" class="py-6 text-center text-slate-500">Loading…</td></tr>
                  </tbody>
                </table>
              </div>

              <!-- Pagination -->
              <div class="flex items-center justify-between">
                <div id="count" class="text-sm text-slate-500">—</div>
                <div class="flex gap-2">
                  <button id="prev" class="btn btn-outline">&laquo; Prev</button>
                  <button id="next" class="btn btn-outline">Next &raquo;</button>
                </div>
              </div>
            </div>
          </section>

        </div>
      </main>
    </div>
  </div>

  <?= script_list() ?>
  <script>
    const API = '../api/daily_attendance_report.php';

    // Helpers
    function pad(n){ return String(n).padStart(2,'0'); }
    function todayISO(){
      const t = new Date();
      return `${t.getFullYear()}-${pad(t.getMonth()+1)}-${pad(t.getDate())}`;
    }
    // "YYYY-MM-DD HH:MM:SS" -> "HH:MM AM/PM"
    function fmtTimeOnly(ymdhms) {
      if (!ymdhms) return '—';
      const parts = String(ymdhms).trim().split(' ');
      if (parts.length < 2) return '—';
      const [hh, mm] = parts[1].split(':').map(x => parseInt(x,10));
      if (Number.isNaN(hh) || Number.isNaN(mm)) return '—';
      const ampm = hh >= 12 ? 'PM' : 'AM';
      const h12  = (hh % 12) || 12;
      return `${pad(h12)}:${pad(mm)} ${ampm}`;
    }
    function statusBadge(s){
      const map = {
        'Absent':'b-slate',
        'Present':'b-gray',
        'Working':'b-blue',
        'On Break':'b-yellow',
        'Completed':'b-green'
      };
      const cls = map[s] || 'b-gray';
      return `<span class="badge ${cls}">${s}</span>`;
    }
    function escapeHtml(s){
      return (s ?? '').toString().replace(/[&<>"']/g, m => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#039;'}[m]));
    }
    function sourceBadge(it){
      const src = it.attendance_source || '';
      if (src === 'face_recognition') {
        return `<span class="badge bg-violet-100 text-violet-700 whitespace-nowrap" title="${escapeHtml(it.time_in_address || 'Face Recognition Kiosk')}"><i class="fa-solid fa-camera mr-1"></i>Face Recognition</span>`;
      }
      if (src === 'web_geotag') {
        return `<span class="badge bg-emerald-100 text-emerald-700 whitespace-nowrap" title="${escapeHtml(it.time_in_address || 'Geotagged Web Punch')}"><i class="fa-solid fa-location-dot mr-1"></i>Web (Geotag)</span>`;
      }
      if (src === 'web') {
        return `<span class="badge bg-sky-100 text-sky-700 whitespace-nowrap" title="Web Portal"><i class="fa-solid fa-globe mr-1"></i>Web</span>`;
      }
      return '<span class="text-slate-300">—</span>';
    }

    // Elements
    const tz = document.getElementById('tz');
    const dateEl = document.getElementById('date');
    const q = document.getElementById('q');
    const btnSearch = document.getElementById('btnSearch');
    const btnReset  = document.getElementById('btnReset');
    const btnCSV    = document.getElementById('btnCSV');
    const tzLabel   = document.getElementById('tzLabel');
    const rowsEl    = document.getElementById('rows');
    const countEl   = document.getElementById('count');
    const prevBtn   = document.getElementById('prev');
    const nextBtn   = document.getElementById('next');

    const kAbsent = document.getElementById('kAbsent');
    const kPresent= document.getElementById('kPresent');
    const kWorking= document.getElementById('kWorking');
    const kBreak  = document.getElementById('kBreak');
    const kDone   = document.getElementById('kDone');

    // Defaults
    tz.value = 'America/Chicago';
    dateEl.value = todayISO();

    // Paging
    let page = 1, pages = 1, lastTZ = 'America/Chicago';

    async function loadList(){
      rowsEl.innerHTML = `<tr><td colspan="10" class="py-6 text-center text-slate-500">Loading…</td></tr>`;
      const params = new URLSearchParams({
        action:'list',
        date: dateEl.value || todayISO(),
        tz: tz.value,
        q: q.value || '',
        page: String(page),
        limit: '20'
      });
      const res = await fetch(`${API}?${params.toString()}`, { cache:'no-store' });
      const json = await res.json();
      if (!json.success) {
        rowsEl.innerHTML = `<tr><td colspan="10" class="py-6 text-center text-rose-600">${json.error || 'Failed to load'}</td></tr>`;
        return;
      }

      const d = json.data;
      lastTZ = d.tz_name || tz.value;
      tzLabel.textContent = `Timezone: ${lastTZ} • Date: ${d.date}`;

      // KPIs
      const s = d.summary || {};
      kAbsent.textContent = s['Absent'] || 0;
      kPresent.textContent= s['Present'] || 0;
      kWorking.textContent= s['Working'] || 0;
      kBreak.textContent  = s['On Break'] || 0;
      kDone.textContent   = s['Completed'] || 0;

      pages = d.pages || 1;
      countEl.textContent = `Showing page ${page} of ${pages} • ${d.total} employees`;

      const items = d.items || [];
      if (items.length === 0) {
        rowsEl.innerHTML = `<tr><td colspan="10" class="py-6 text-center text-slate-500">No records.</td></tr>`;
        return;
      }
      rowsEl.innerHTML = items.map(it => `
        <tr class="border-b border-slate-100">
          <td class="py-2 pr-4">
            <div class="font-medium">${it.name}</div>
            ${it.email ? `<div class="text-xs text-slate-500">${it.email}</div>` : ''}
          </td>
          <td class="py-2 pr-4">${it.username || '—'}</td>
          <td class="py-2 pr-4">${it.position || '—'}</td>
          <td class="py-2 pr-4">${statusBadge(it.status)}</td>
          <td class="py-2 pr-4">${sourceBadge(it)}</td>
          <td class="py-2 pr-4 mono">${fmtTimeOnly(it.time_in)}</td>
          <td class="py-2 pr-4 mono">${fmtTimeOnly(it.break_in)}</td>
          <td class="py-2 pr-4 mono">${fmtTimeOnly(it.break_out)}</td>
          <td class="py-2 pr-4 mono">${fmtTimeOnly(it.time_out)}</td>
          <td class="py-2 pr-4 mono">${it.worked_hms}</td>
        </tr>
      `).join('');
    }

    // Events
    btnSearch.addEventListener('click', ()=>{ page=1; loadList().catch(console.error); });
    btnReset.addEventListener('click', ()=>{ q.value=''; page=1; loadList().catch(console.error); });
    tz.addEventListener('change', ()=>{ page=1; loadList().catch(console.error); });
    dateEl.addEventListener('change', ()=>{ page=1; loadList().catch(console.error); });
    prevBtn.addEventListener('click', ()=>{ if(page>1){ page--; loadList().catch(console.error); }});
    nextBtn.addEventListener('click', ()=>{ if(page<pages){ page++; loadList().catch(console.error); }});
    btnCSV.addEventListener('click', ()=>{
      const params = new URLSearchParams({
        action:'csv',
        date: dateEl.value || todayISO(),
        tz: lastTZ,
        q: q.value || '',
        page: '1',
        limit: '10000' // export all matches
      });
      window.location.href = `${API}?${params.toString()}`;
    });

    // Initial load
    loadList().catch(console.error);
  </script>
</body>
</html>
