<?php include_once 'assets/modules/link_list.php'; ?>
<?php
// demo data — replace with your DB rows
$rows = [
  ['id'=>'#323537','customer'=>'Abram Schleifer','email'=>'abram@example.com','amount'=>43999,'date'=>'2027-04-25','status'=>'Completed'],
  ['id'=>'#323544','customer'=>'Ava Smith','email'=>'ava.smith@example.com','amount'=>1200,'date'=>'2027-12-01','status'=>'Pending'],
  ['id'=>'#323538','customer'=>'Carla George','email'=>'carla65@example.com','amount'=>919,'date'=>'2027-05-11','status'=>'Completed'],
  ['id'=>'#323543','customer'=>'Ekstrom Bothman','email'=>'ekstrom@example.com','amount'=>679,'date'=>'2027-11-15','status'=>'Completed'],
  ['id'=>'#323552','customer'=>'Ella Davis','email'=>'ella.davis@example.com','amount'=>210,'date'=>'2028-03-01','status'=>'Failed'],
  ['id'=>'#323539','customer'=>'Emery Culhane','email'=>'emery09@example.com','amount'=>839,'date'=>'2027-06-29','status'=>'Completed'],
];
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8" />
<meta name="viewport" content="width=device-width, initial-scale=1" />
<title>Transactions — TailAdmin style</title>
    <?php app_favicon(); ?>
<script src="https://cdn.tailwindcss.com"></script>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css"/>

<style>
  .sidebar { transition: width .25s ease; }
  .menu-transition { transition: opacity .12s ease, transform .12s ease; }
  .sidebar-scroll{ max-height: calc(100vh - 4rem); overflow-y:auto; }
  .badge{ @apply text-xs font-medium px-2.5 py-0.5 rounded-full; }
</style>
</head>
<body class="bg-slate-50 text-slate-800">
<div class="min-h-screen w-full flex">

  <!-- Sidebar (TailAdmin look) -->
  <aside id="sidebar" class="sidebar w-72 bg-white border-r border-slate-200 shrink-0 flex flex-col">
    <div class="h-16 px-6 flex items-center gap-3 border-b border-slate-200">
      <div class="w-9 h-9 rounded-xl bg-indigo-600 flex items-center justify-center text-white">
        <i class="fa-solid fa-chart-simple"></i>
      </div>
      <span class="text-xl font-semibold sidebar-text">TailAdmin</span>
    </div>

    <div class="flex-1 overflow-y-auto sidebar-scroll">
      <nav class="py-4">
        <div class="px-6 text-[11px] tracking-wider text-slate-400 uppercase">Invoices</div>
        <a class="block px-6 py-2.5 hover:bg-slate-100">Single Invoice</a>
        <a class="block px-6 py-2.5 hover:bg-slate-100">Create Invoice</a>
        <a class="block px-6 py-2.5 bg-indigo-50 text-indigo-700 font-medium rounded-r-full">Transactions</a>
        <a class="block px-6 py-2.5 hover:bg-slate-100">Single Transaction</a>

        <div class="px-6 mt-4 text-[11px] tracking-wider text-slate-400 uppercase">Main</div>
        <a class="flex items-center gap-3 px-6 py-2.5 hover:bg-slate-100"><i class="fa-regular fa-calendar-days text-slate-500"></i>Calendar</a>
        <a class="flex items-center gap-3 px-6 py-2.5 hover:bg-slate-100"><i class="fa-regular fa-user text-slate-500"></i>User Profile</a>

        <a class="flex items-center gap-3 px-6 py-2.5 hover:bg-slate-100"><i class="fa-regular fa-square-check text-slate-500"></i>Task</a>
        <a class="flex items-center gap-3 px-6 py-2.5 hover:bg-slate-100"><i class="fa-regular fa-file-lines text-slate-500"></i>Forms</a>
        <a class="flex items-center gap-3 px-6 py-2.5 hover:bg-slate-100"><i class="fa-solid fa-table text-slate-500"></i>Tables</a>
        <a class="flex items-center gap-3 px-6 py-2.5 hover:bg-slate-100"><i class="fa-regular fa-file text-slate-500"></i>Pages</a>

        <div class="px-6 mt-4 text-[11px] tracking-wider text-slate-400 uppercase">Support</div>
        <a class="block px-6 py-2.5 hover:bg-slate-100">Chat</a>
      </nav>
    </div>
  </aside>

  <!-- Main -->
  <div class="flex-1 flex flex-col min-w-0">

    <!-- Topbar -->
    <header class="h-16 bg-white border-b border-slate-200 flex items-center justify-between px-4 sm:px-6">
      <div class="flex items-center gap-3">
        <button id="toggleSidebar" class="text-slate-600 hover:text-slate-900 text-lg" aria-label="Toggle sidebar">
          <i class="fa-solid fa-bars"></i>
        </button>
        <div class="hidden md:flex items-center relative w-[560px]">
          <i class="fa-solid fa-magnifying-glass absolute left-3 top-1/2 -translate-y-1/2 text-slate-400"></i>
          <input id="globalSearch" type="text" placeholder="Search or type command…" class="w-full rounded-xl border border-slate-200 pl-10 pr-10 py-2.5 text-sm outline-none focus:ring-2 focus:ring-indigo-500">
          <kbd class="absolute right-3 top-1/2 -translate-y-1/2 text-[11px] text-slate-400">⌘ K</kbd>
        </div>
      </div>
      <div class="flex items-center gap-2 sm:gap-4">
        <button class="w-10 h-10 rounded-full border border-slate-200 hover:bg-slate-50 flex items-center justify-center"><i class="fa-regular fa-moon text-slate-600"></i></button>
        <button class="relative w-10 h-10 rounded-full border border-slate-200 hover:bg-slate-50 flex items-center justify-center"><i class="fa-regular fa-bell text-slate-600"></i><span class="absolute -top-0.5 -right-0.5 w-2.5 h-2.5 bg-orange-400 rounded-full"></span></button>
        <div class="relative">
          <button id="userBtn" class="flex items-center gap-2">
            <img src="https://i.pravatar.cc/80?img=5" class="w-9 h-9 rounded-full border border-slate-200" alt="avatar">
            <span class="hidden md:block text-sm text-slate-700">Musharof</span>
            <i class="fa-solid fa-chevron-down text-slate-400 text-xs hidden md:block"></i>
          </button>
          <div id="userMenu" class="menu-transition origin-top-right absolute right-0 mt-2 w-64 rounded-xl border border-slate-200 bg-white shadow-lg opacity-0 scale-95 invisible">
            <div class="py-2">
              <a class="flex items-center gap-3 px-4 py-2.5 hover:bg-slate-50"><i class="fa-regular fa-user text-slate-500"></i><span class="font-medium">Profile</span></a>
              <a class="flex items-center gap-3 px-4 py-2.5 hover:bg-slate-50"><i class="fa-solid fa-gear text-slate-500"></i><span class="font-medium">Settings</span></a>
              <div class="my-2 border-t border-slate-200"></div>
              <a class="flex items-center gap-3 px-4 py-2.5 text-rose-600 hover:bg-rose-50"><i class="fa-solid fa-arrow-right-from-bracket"></i><span class="font-medium">Log out</span></a>
            </div>
          </div>
        </div>
      </div>
    </header>

    <!-- Page -->
    <main class="flex-1 p-4 sm:p-6">
      <div class="flex items-center justify-between mb-6">
        <div>
          <h1 class="text-2xl font-semibold">Transactions</h1>
          <p class="text-slate-500 text-sm">Your most recent transactions list</p>
        </div>
        <nav class="hidden md:flex items-center text-sm text-slate-500 gap-2">
          <a href="#" class="hover:text-slate-700">Home</a>
          <i class="fa-solid fa-chevron-right text-[10px]"></i>
          <span class="text-slate-700 font-medium">Transactions</span>
        </nav>
      </div>

      <!-- Card -->
      <div class="bg-white rounded-2xl border border-slate-200 shadow-sm">
        <!-- Card toolbar -->
        <div class="flex flex-col gap-3 md:flex-row md:items-center md:justify-between p-4">
          <div class="relative w-full md:w-80">
            <i class="fa-solid fa-magnifying-glass absolute left-3 top-1/2 -translate-y-1/2 text-slate-400"></i>
            <input id="tableSearch" type="text" placeholder="Search…" class="w-full rounded-xl border border-slate-200 pl-10 pr-3 py-2.5 text-sm outline-none focus:ring-2 focus:ring-indigo-500">
          </div>

          <div class="flex items-center gap-2">
            <!-- Date filter -->
            <div class="relative">
              <button id="rangeBtn" class="inline-flex items-center gap-2 rounded-xl border border-slate-200 px-3.5 py-2 text-sm hover:bg-slate-50">
                Last 7 Days <i class="fa-solid fa-chevron-down text-xs text-slate-400"></i>
              </button>
              <div id="rangeMenu" class="menu-transition absolute right-0 mt-2 w-40 rounded-xl border border-slate-200 bg-white shadow-lg opacity-0 scale-95 invisible">
                <div class="py-1 text-sm">
                  <button data-range="7"  class="w-full text-left px-3 py-2 hover:bg-slate-50">Last 7 days</button>
                  <button data-range="30" class="w-full text-left px-3 py-2 hover:bg-slate-50">Last 30 days</button>
                  <button data-range="90" class="w-full text-left px-3 py-2 hover:bg-slate-50">Last 90 days</button>
                  <button data-range="mtd" class="w-full text-left px-3 py-2 hover:bg-slate-50">This month</button>
                </div>
              </div>
            </div>

            <!-- Export -->
            <button id="exportBtn" class="inline-flex items-center gap-2 rounded-xl border border-slate-200 px-3.5 py-2 text-sm hover:bg-slate-50">
              <i class="fa-solid fa-arrow-up-from-bracket"></i> Export CSV
            </button>
          </div>
        </div>

        <!-- Table -->
        <div class="overflow-x-auto">
          <table id="trxTable" class="min-w-full text-sm">
            <thead class="text-slate-500">
              <tr class="border-t border-b border-slate-200 bg-slate-50/60">
                <th class="px-4 py-3 w-10"><input type="checkbox" id="chkAll" class="rounded border-slate-300"></th>
                <th class="px-4 py-3 text-left font-medium">Order ID</th>
                <th class="px-4 py-3 text-left font-medium">Customer</th>
                <th class="px-4 py-3 text-left font-medium">Email</th>
                <th class="px-4 py-3 text-left font-medium">Total Amount</th>
                <th class="px-4 py-3 text-left font-medium">Due Date</th>
                <th class="px-4 py-3 text-left font-medium">Status</th>
                <th class="px-4 py-3 text-right w-10"></th>
              </tr>
            </thead>
            <tbody class="divide-y divide-slate-100 bg-white" id="tableBody">
              <?php foreach ($rows as $r): ?>
                <?php
                  $status = $r['status'];
                  $badge = [
                    'Completed' => 'bg-emerald-50 text-emerald-700 ring-1 ring-emerald-200',
                    'Pending'   => 'bg-amber-50 text-amber-700 ring-1 ring-amber-200',
                    'Failed'    => 'bg-rose-50 text-rose-700 ring-1 ring-rose-200',
                  ][$status] ?? 'bg-slate-100 text-slate-700';
                  $amount = '$' . number_format($r['amount'], 0);
                  $date   = date('d M, Y', strtotime($r['date']));
                ?>
                <tr class="hover:bg-slate-50">
                  <td class="px-4 py-3"><input type="checkbox" class="rowChk rounded border-slate-300"></td>
                  <td class="px-4 py-3">
                    <a href="#" class="text-indigo-600 hover:text-indigo-700 font-medium"><?= htmlspecialchars($r['id']) ?></a>
                  </td>
                  <td class="px-4 py-3 font-medium"><?= htmlspecialchars($r['customer']) ?></td>
                  <td class="px-4 py-3 text-slate-600"><?= htmlspecialchars($r['email']) ?></td>
                  <td class="px-4 py-3 font-semibold"><?= $amount ?></td>
                  <td class="px-4 py-3"><?= $date ?></td>
                  <td class="px-4 py-3">
                    <span class="badge <?= $badge ?>"><?= htmlspecialchars($status) ?></span>
                  </td>
                  <td class="px-4 py-3 text-right">
                    <button class="p-2 rounded-lg hover:bg-slate-100"><i class="fa-solid fa-ellipsis"></i></button>
                  </td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>

      </div>
    </main>
  </div>
</div>

<script>
// Sidebar collapse (80px <-> 18rem)
const toggleSidebar = document.getElementById('toggleSidebar');
const sidebar = document.getElementById('sidebar');
toggleSidebar?.addEventListener('click', () => {
  const collapsed = sidebar.style.width && sidebar.style.width !== '18rem';
  sidebar.style.width = collapsed ? '18rem' : '5rem';
});

// User dropdown
const userBtn = document.getElementById('userBtn');
const userMenu = document.getElementById('userMenu');
const open = (el)=>{el.classList.remove('invisible','opacity-0','scale-95'); el.classList.add('opacity-100','scale-100');};
const close = (el)=>{el.classList.add('invisible','opacity-0','scale-95'); el.classList.remove('opacity-100','scale-100');};
userBtn?.addEventListener('click', (e)=>{e.stopPropagation(); userMenu.classList.contains('invisible')?open(userMenu):close(userMenu);});
document.addEventListener('click', (e)=>{ if(userMenu && !userMenu.contains(e.target) && !userBtn.contains(e.target)) close(userMenu); });

// Range dropdown
const rangeBtn = document.getElementById('rangeBtn');
const rangeMenu = document.getElementById('rangeMenu');
rangeBtn.addEventListener('click', (e)=>{e.stopPropagation(); rangeMenu.classList.contains('invisible')?open(rangeMenu):close(rangeMenu);});
rangeMenu.querySelectorAll('[data-range]').forEach(b=>b.addEventListener('click',()=>{rangeBtn.firstChild.textContent = b.textContent; close(rangeMenu);} ));
document.addEventListener('click', (e)=>{ if(!rangeMenu.contains(e.target) && !rangeBtn.contains(e.target)) close(rangeMenu); });

// Table search (client-side)
const searchInput = document.getElementById('tableSearch');
searchInput.addEventListener('input', () => {
  const q = searchInput.value.toLowerCase().trim();
  document.querySelectorAll('#tableBody tr').forEach(tr=>{
    const text = tr.innerText.toLowerCase();
    tr.style.display = text.includes(q) ? '' : 'none';
  });
});

// Master checkbox
document.getElementById('chkAll')?.addEventListener('change', (e)=>{
  document.querySelectorAll('.rowChk').forEach(c=>{ c.checked = e.target.checked; });
});

// Export CSV
document.getElementById('exportBtn').addEventListener('click', ()=>{
  const rows = [['Order ID','Customer','Email','Total Amount','Due Date','Status']];
  document.querySelectorAll('#tableBody tr').forEach(tr=>{
    if (tr.style.display==='none') return; // only visible rows
    const tds = tr.querySelectorAll('td');
    rows.push([
      tds[1].innerText.trim(), tds[2].innerText.trim(), tds[3].innerText.trim(),
      tds[4].innerText.replace(/[, $]/g,'').trim(), tds[5].innerText.trim(), tds[6].innerText.trim()
    ]);
  });
  const csv = rows.map(r=>r.map(v=>`"${v.replace(/"/g,'""')}"`).join(',')).join('\n');
  const blob = new Blob([csv], {type:'text/csv;charset=utf-8;'});
  const a = document.createElement('a');
  a.href = URL.createObjectURL(blob);
  a.download = 'transactions.csv';
  document.body.appendChild(a); a.click(); a.remove();
});
</script>
</body>
</html>
