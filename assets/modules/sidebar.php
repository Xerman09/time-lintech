<?php

/**
 * TailAdmin-styled Sidebar with a tiny builder API + Role Restrictions
 *
 * Role usage (optional last param on main/sub/link):
 *   array|string $roles = null
 *   - null or empty => visible to all
 *   - array like ['admin','hr'] => visible only if $_SESSION['role'] is one of them
 *   - comma string 'admin,hr'   => same as above
 */

if (!function_exists('sidebar')):

  class SidebarBuilder
  {
    /** @var array<int, array{title:string, items:array<int,array>}> */
    public array $sections = [];

    public function __construct() {}

    /** Create or switch to a section */
    public function section(string $title): self
    {
      $this->sections[] = ['title' => $title, 'items' => []];
      return $this;
    }

    /**
     * Add a top-level item (accordion parent if it gains children via ->sub, or a link if $href provided and no children)
     * @param string      $key
     * @param string      $label
     * @param string      $iconClass
     * @param string|null $href
     * @param array|string|null $roles Allowed roles (optional)
     */
    public function main(string $key, string $label, string $iconClass, ?string $href = null, array|string|null $roles = null): self
    {
      $this->lastSection()['items'][] = [
        'type'     => 'main',
        'key'      => $key,
        'label'    => $label,
        'icon'     => $iconClass,
        'href'     => $href,
        'badge'    => null,
        'roles'    => $roles,
        'children' => [], // children will make it an accordion
      ];
      return $this;
    }

    /**
     * Add a child (submenu) under a main key
     * @param string           $parentKey
     * @param string           $key
     * @param string           $label
     * @param string           $href
     * @param string|null      $badge
     * @param array|string|null $roles Allowed roles (optional; if null, inherits parent's roles)
     */
    public function sub(string $parentKey, string $key, string $label, string $href, ?string $badge = null, array|string|null $roles = null): self
    {
      [$secIdx, $itemIdx] = $this->findMain($parentKey);
      if ($secIdx === -1) return $this; // silently ignore if parent not found

      $this->sections[$secIdx]['items'][$itemIdx]['children'][] = [
        'type'  => 'sub',
        'key'   => $key,
        'label' => $label,
        'href'  => $href,
        'badge' => $badge,
        'roles' => $roles, // may be null => inherit
      ];
      return $this;
    }

    /**
     * Add a single link (top-level)
     * @param string           $key
     * @param string           $label
     * @param string           $iconClass
     * @param string           $href
     * @param string|null      $badge
     * @param array|string|null $roles Allowed roles (optional)
     */
    public function link(string $key, string $label, string $iconClass, string $href, ?string $badge = null, array|string|null $roles = null): self
    {
      $this->lastSection()['items'][] = [
        'type'  => 'link',
        'key'   => $key,
        'label' => $label,
        'icon'  => $iconClass,
        'href'  => $href,
        'badge' => $badge,
        'roles' => $roles,
      ];
      return $this;
    }

    /** INTERNALS */

    /** @return array{title:string, items:array} */
    private function &lastSection(): array
    {
      $i = count($this->sections) - 1;
      if ($i < 0) {
        $this->sections[] = ['title' => 'Menu', 'items' => []];
        $i = 0;
      }
      return $this->sections[$i];
    }

    /** @return array{int,int} secIdx, itemIdx for the first main with given key */
    private function findMain(string $parentKey): array
    {
      foreach ($this->sections as $si => $sec) {
        foreach ($sec['items'] as $ii => $it) {
          if (($it['type'] ?? '') === 'main' && ($it['key'] ?? '') === $parentKey) {
            return [$si, $ii];
          }
        }
      }
      return [-1, -1];
    }
  }

  /**
   * Render the sidebar
   * @param string    $activePage e.g. 'dashboard.ecommerce' or 'calendar'
   * @param ?callable $builderFn function(SidebarBuilder $b, string $DIR): void
   * @param string    $brandTitle Brand text (default WorkSync)
   * @param string    $brandImg   Path to logo
   */
  function sidebar(string $activePage = '', ?callable $builderFn = null, string $brandTitle = 'WorkSync', string $brandImg = 'images/logo.png')
  {
    if (session_status() !== PHP_SESSION_ACTIVE) {
      @session_start();
    }

    $sessionRole = $_SESSION['role'] ?? 'guest';

    // helper: normalize roles and decide access
    $isAllowed = function (array|string|null $roles) use ($sessionRole): bool {
      if ($roles === null || $roles === '' || (is_array($roles) && count($roles) === 0)) return true;
      $list = is_array($roles) ? $roles : preg_split('/\s*,\s*/', (string)$roles, -1, PREG_SPLIT_NO_EMPTY);
      return in_array((string)$sessionRole, array_map('strval', $list), true);
    };

    // helper: inherit roles (child uses its own if set, else parent's)
    $inheritRoles = fn(array|string|null $child, array|string|null $parent) => ($child === null || $child === '') ? $parent : $child;

    global $parent;
    $DIR = $parent ?? './';

    $b = new SidebarBuilder();

    $pendingLeaveBadge = '';
    $pendingOvertimeBadge = '';
    if (in_array($sessionRole, ['admin', 'superadmin'], true) && !empty($_SESSION['acc_no'])) {
      try {
        if (!function_exists('getDatabaseConnection')) {
          require_once __DIR__ . '/../../modules/db_connect.php';
        }
        $sidebarDb = getDatabaseConnection();
        $pendingStmt = $sidebarDb->prepare("SELECT COUNT(*) AS c FROM leave_requests WHERE acc_no = ? AND status = 'pending'");
        $pendingStmt->bind_param('i', $_SESSION['acc_no']);
        $pendingStmt->execute();
        $pendingCount = (int)($pendingStmt->get_result()->fetch_assoc()['c'] ?? 0);
        $pendingStmt->close();
        if ($pendingCount > 0) {
          $pendingLeaveBadge = (string)$pendingCount;
        }
      } catch (\Throwable $e) {}
      try {
        if (isset($sidebarDb) && $sidebarDb instanceof mysqli) {
          $otStmt = $sidebarDb->prepare("SELECT COUNT(*) AS c FROM overtime_requests WHERE acc_no = ? AND status = 'pending'");
          if ($otStmt) {
            $otStmt->bind_param('i', $_SESSION['acc_no']);
            $otStmt->execute();
            $otPendingCount = (int)($otStmt->get_result()->fetch_assoc()['c'] ?? 0);
            $otStmt->close();
            if ($otPendingCount > 0) {
              $pendingOvertimeBadge = (string)$otPendingCount;
            }
          }
        }
      } catch (\Throwable $e) {}
    }

    // Default menu (no roles set => visible to all)
    if ($builderFn === null) {
      $canDtr = function_exists('can_access_dtr_generator')
        ? can_access_dtr_generator((string)$sessionRole)
        : in_array(strtolower(trim((string)$sessionRole)), ['superadmin', 'admin'], true);

      $builderFn = function (SidebarBuilder $b, string $DIR) use ($pendingLeaveBadge, $pendingOvertimeBadge, $canDtr) {
        // SELF-SERVICE (All employees)
        $b->section('SELF-SERVICE')
          ->link('shift', 'Shift', 'fa-solid fa-clock', 'pages/shifts.php')
          ->link('leave_requests', 'Leave Requests', 'fa-solid fa-calendar-check', 'pages/leave_requests.php')
          ->link('overtime_requests', 'Overtime Requests', 'fa-solid fa-business-time', 'pages/overtime_requests.php');

        // WORKFORCE & HR
        $b->section('WORKFORCE & HR')
          ->link('user', 'User Management', 'fa-solid fa-users', 'pages/users.php', '', ['superadmin', 'admin'])
          ->link('department', 'Department Management', 'fa-solid fa-building-user', 'pages/departments.php', '', ['superadmin', 'admin'])
          ->link('leave_approvals', 'Leave Approvals', 'fa-solid fa-clipboard-check', 'pages/leave_approvals.php', $pendingLeaveBadge, ['superadmin', 'admin'])
          ->link('overtime_approvals', 'Overtime Approvals', 'fa-solid fa-user-clock', 'pages/overtime_approvals.php', $pendingOvertimeBadge, ['superadmin', 'admin'])
          ->link('holidays', 'Holiday Registration', 'fa-solid fa-calendar-plus', 'pages/holidays.php', '', ['superadmin', 'admin']);

        // ATTENDANCE & REPORTS
        $b->section('ATTENDANCE & REPORTS')
          ->main('reports_group', 'Reports', 'fa-solid fa-chart-column', null, ['superadmin', 'admin'])
          ->sub('reports_group', 'report_today', "Today's Report", 'pages/attendance_report_today.php')
          ->sub('reports_group', 'report_days', 'Attendance Report', 'pages/attendance_report_days.php')
          ->sub('reports_group', 'report_record', 'Employee Record Report', 'pages/employee_report_record.php')
          ->sub('reports_group', 'report_leave', 'Leave Report', 'pages/leave_report.php')
          ->link('import_attendance', 'Import Attendance', 'fa-solid fa-file-import', 'pages/import_attendance.php', '', ['superadmin', 'admin']);

        if ($canDtr) {
          $b->link('dtr_generator', 'DTR Generator', 'fa-solid fa-file-excel', 'pages/dtr_generator.php');
        }

        // PAYROLL & BENEFITS
        $b->section('PAYROLL & BENEFITS')
          ->link('cooperative', 'Cooperative Management', 'fa-solid fa-hand-holding-dollar', 'pages/cooperative_management.php', '', ['superadmin', 'admin']);

        // ADMINISTRATION
        $b->section('ADMINISTRATION')
          ->link('companies', 'Companies Management', 'fa-solid fa-building', 'pages/companies.php', '', ['superadmin']);
      };
    }

    // Build structure
    $builderFn($b, $DIR);

    // Filter sections/items by role. Skip sections with zero visible items.
    $filteredSections = [];
    foreach ($b->sections as $section) {
      $visibleItems = [];

      foreach ($section['items'] as $item) {
        $type  = $item['type'] ?? 'link';
        $roles = $item['roles'] ?? null;

        if ($type === 'link') {
          if ($isAllowed($roles)) $visibleItems[] = $item;
          continue;
        }

        if ($type === 'main') {
          // If main is not allowed, skip whole group (including children)
          if (!$isAllowed($roles)) continue;

          // Filter children with inheritance
          $children = $item['children'] ?? [];
          $keptChildren = [];
          foreach ($children as $child) {
            $child['roles'] = $inheritRoles($child['roles'] ?? null, $roles);
            if ($isAllowed($child['roles'])) $keptChildren[] = $child;
          }
          $item['children'] = $keptChildren;

          // Show the main item: as accordion if it has children, or as single if it has href (kept either way)
          $visibleItems[] = $item;
          continue;
        }

        // Fallback: keep unknown types if allowed
        if ($isAllowed($roles)) $visibleItems[] = $item;
      }

      if (!empty($visibleItems)) {
        $filteredSections[] = ['title' => $section['title'], 'items' => $visibleItems];
      }
    }

    // Helpers for active state
    $isActive    = function (string $key) use ($activePage): bool {
      $a = strtolower(trim($activePage));
      $k = strtolower(trim($key));
      if ($a === $k) return true;
      if ($k === 'shift' && in_array($a, ['shift', 'shifts'])) return true;
      if ($k === 'user' && in_array($a, ['user', 'users', 'tables.data'])) return true;
      if ($k === 'department' && in_array($a, ['department', 'departments', 'department_settings'])) return true;
      if ($k === 'report_days' && in_array($a, ['report_days', 'attendance.report_days'])) return true;
      if ($k === 'report_record' && in_array($a, ['report_record', 'attendance.report_record'])) return true;
      if ($k === 'report_today' && in_array($a, ['report_today', 'attendance.report_today'])) return true;
      if ($k === 'leave_requests' && in_array($a, ['leave_requests', 'leave'])) return true;
      if ($k === 'leave_approvals' && in_array($a, ['leave_approvals', 'leave_approval', 'approvals'])) return true;
      if ($k === 'report_leave' && in_array($a, ['report_leave', 'leave_report'])) return true;
      if ($k === 'dtr_generator' && in_array($a, ['dtr_generator', 'dtr'])) return true;
      if ($k === 'import_attendance' && in_array($a, ['import_attendance', 'attendance_import'])) return true;
      if ($k === 'holidays' && in_array($a, ['holidays', 'holiday', 'holiday_registration'])) return true;
      return false;
    };
    $startsWith  = fn(string $prefix) => stripos($activePage, $prefix) === 0;

    $branding    = function_exists('get_system_branding') ? get_system_branding() : [
        'system_name'  => 'WorkSync',
        'company_name' => (isset($_ENV['COMPANY_NAME']) && $_ENV['COMPANY_NAME'] !== '' ? $_ENV['COMPANY_NAME'] : 'Lintech'),
        'partner_url'  => 'https://www.fis-ea.com/'
    ];
    $companyName = $branding['company_name'] ?? 'Lintech';

    // Render
?>
    <!-- Mobile overlay -->
    <div id="sidebarOverlay" class="fixed inset-0 bg-slate-900/50 z-40 hidden backdrop-blur-sm transition-opacity opacity-0 pointer-events-none lg:hidden"></div>

    <aside id="sidebar" class="sidebar fixed inset-y-0 left-0 z-50 w-72 bg-white border-r border-slate-200 transform -translate-x-full lg:translate-x-0 lg:sticky lg:top-0 lg:h-screen lg:flex shrink-0 flex-col transition-transform duration-300 ease-in-out h-screen">
      <!-- Brand -->
      <div class="h-16 px-6 flex items-center gap-3 border-b border-slate-200 dark:border-slate-800 shrink-0">
        <div class="w-9 h-9 flex items-center justify-center shrink-0">
          <img src="<?= htmlspecialchars(($DIR ?? './') . 'images/logo.png') ?>" alt="Logo" class="w-9 h-9 object-contain drop-shadow-sm dark:hidden">
          <img src="<?= htmlspecialchars(($DIR ?? './') . 'images/logo-dark-mode.png') ?>" alt="Logo" class="w-9 h-9 object-contain drop-shadow-sm hidden dark:block">
        </div>
        <div class="flex flex-col min-w-0">
          <span class="text-lg font-bold sidebar-text leading-tight text-slate-800 dark:text-white"><?= htmlspecialchars($brandTitle) ?></span>
          <span class="text-[11px] font-semibold text-teal-600 dark:text-teal-400 truncate sidebar-text flex items-center gap-1" title="<?= htmlspecialchars($companyName) ?>">
            <i class="fa-solid fa-building text-[10px]"></i> <?= htmlspecialchars($companyName) ?>
          </span>
        </div>
      </div>

      <!-- Scrollable Navigation Area -->
      <div class="flex-1 overflow-y-auto scroll-smooth min-h-0 sidebar-scroll" id="sidebar-scroll">
        <?php foreach ($filteredSections as $sIndex => $section): ?>
          <!-- Section title -->
          <div class="px-6 pt-3 pb-2 text-[11px] tracking-wider text-slate-400 uppercase sidebar-text <?= $sIndex === 0 ? 'border-b border-slate-100' : '' ?>">
            <?= htmlspecialchars($section['title']) ?>
          </div>

          <nav class="pt-2 pb-6">
            <?php foreach ($section['items'] as $item): ?>
              <?php
              $type   = $item['type'] ?? 'link';
              $label  = $item['label'] ?? '';
              $key    = $item['key']   ?? '';
              $href   = $item['href']  ?? '#';
              $icon   = $item['icon']  ?? '';
              $badge  = $item['badge'] ?? null;

              $hoverRow = 'hover:bg-indigo-50/50 hover:text-indigo-700 transition-colors';
              $activeRow = 'bg-indigo-50 text-indigo-700 font-semibold shadow-[inset_4px_0_0_0_#4f46e5]';
              $activeSub = 'bg-indigo-50 text-indigo-700 font-semibold shadow-[inset_3px_0_0_0_#4f46e5]';
              ?>

              <?php if ($type === 'link'): ?>
                <!-- Single link -->
                <a href="<?= $parent . htmlspecialchars($href) ?>"
                  class="flex items-center justify-between px-6 py-2.5 <?= $hoverRow ?> <?= $isActive($key) ? $activeRow : '' ?>">
                  <span class="flex items-center gap-3">
                    <?php if ($icon): ?><i class="<?= htmlspecialchars($icon) ?> w-5 text-center text-slate-500 text-sm shrink-0 transition-colors"></i><?php endif; ?>
                    <span class="font-medium sidebar-text"><?= htmlspecialchars($label) ?></span>
                  </span>
                  <?php if ($badge): ?>
                    <span class="menu-badge rounded-full bg-emerald-100 text-emerald-600 sidebar-text"><?= htmlspecialchars($badge) ?></span>
                  <?php endif; ?>
                </a>

              <?php elseif ($type === 'main'): ?>
                <?php
                $children      = $item['children'] ?? [];
                $hasChildren   = count($children) > 0;
                $isGroupActive = $isActive($key) || $startsWith($key . '.')
                  || array_reduce($children, fn($carry, $c) => $carry || $isActive($c['key']), false);
                $expanded      = $hasChildren && $isGroupActive;
                $targetId      = 'sub-' . preg_replace('/[^a-z0-9\-]/i', '-', $key);
                ?>

                <?php if ($hasChildren): ?>
                  <!-- Accordion header -->
                  <li class="list-none">
                    <button
                      class="js-accordion w-full flex items-center justify-between px-6 py-2.5 text-slate-700 <?= $hoverRow ?> <?= $expanded ? $activeRow : '' ?>"
                      aria-expanded="<?= $expanded ? 'true' : 'false' ?>"
                      data-target="#<?= $targetId ?>">
                      <span class="flex items-center gap-3">
                        <?php if ($icon): ?><i class="<?= htmlspecialchars($icon) ?> w-5 text-center text-slate-500 text-sm shrink-0 transition-colors"></i><?php endif; ?>
                        <span class="font-medium sidebar-text"><?= htmlspecialchars($label) ?></span>
                      </span>
                      <i class="js-caret fa-solid fa-angle-up text-slate-400 transition sidebar-text <?= $expanded ? 'rotate-180' : '' ?>"></i>
                    </button>

                    <!-- Submenu -->
                    <div id="<?= $targetId ?>" class="js-submenu mt-1 <?= $expanded ? '' : 'hidden' ?>">
                      <?php foreach ($children as $sub): ?>
                        <a href="<?= $parent . htmlspecialchars($sub['href']) ?>"
                          class="mx-4 my-1 block rounded-xl px-4 py-2.5 <?= $isActive($sub['key']) ? $activeSub : $hoverRow ?>">
                          <span class="sidebar-text"><?= htmlspecialchars($sub['label']) ?></span>
                          <?php if (!empty($sub['badge'])): ?>
                            <span class="menu-badge rounded-full bg-emerald-100 text-emerald-600 sidebar-text ml-2"><?= htmlspecialchars($sub['badge']) ?></span>
                          <?php endif; ?>
                        </a>
                      <?php endforeach; ?>
                    </div>
                  </li>
                <?php else: ?>
                  <!-- Behave like a single link if no children -->
                  <a href="<?= htmlspecialchars($href) ?>"
                    class="flex items-center gap-3 px-6 py-2.5 <?= $hoverRow ?> <?= $isActive($key) ? $activeRow : '' ?>">
                    <?php if ($icon): ?><i class="<?= htmlspecialchars($icon) ?> w-5 text-center text-slate-500 text-sm shrink-0 transition-colors"></i><?php endif; ?>
                    <span class="font-medium sidebar-text"><?= htmlspecialchars($label) ?></span>
                  </a>
                <?php endif; ?>

              <?php endif; ?>
            <?php endforeach; ?>
          </nav>
        <?php endforeach; ?>
      </div>

      <!-- Company In Use Tagging (pinned to bottom of sidebar) -->
      <div class="mt-auto p-3.5 border-t border-slate-200/80 bg-slate-50/70 shrink-0 sidebar-text">
        <div class="flex items-center justify-between mb-1.5">
          <span class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Company In Use</span>
          <span class="inline-flex items-center gap-1 text-[10px] text-teal-700 font-bold bg-teal-100/70 px-2 py-0.5 rounded-md">
            <span class="w-1.5 h-1.5 rounded-full bg-teal-500 animate-pulse"></span> Active
          </span>
        </div>
        <div class="text-xs font-bold text-slate-800 truncate flex items-center justify-between">
          <div class="flex items-center gap-1.5 truncate">
            <i class="fa-solid fa-building text-teal-600 text-[11px]"></i>
            <span class="truncate"><?= htmlspecialchars($companyName) ?></span>
          </div>
          <?php if (!empty($branding['company_url'])): ?>
            <a href="<?= htmlspecialchars($branding['company_url']) ?>" target="_blank" rel="noopener noreferrer" class="text-teal-600 hover:text-teal-700 ml-2 shrink-0" title="<?= htmlspecialchars($branding['company_url']) ?>">
              <i class="fa-solid fa-arrow-up-right-from-square text-[9px]"></i>
            </a>
          <?php endif; ?>
        </div>
      </div>
    </aside>
<?php
  }

endif; // function_exists
