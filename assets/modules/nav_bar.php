<?php function navbar()
{ 
    global $parent;
    $p = $parent ?? './';
    $navAvatar = $p . 'images/user.png';
    if (!empty($_SESSION['user_id_crm'])) {
        if (!array_key_exists('user_image', $_SESSION)) {
            $_SESSION['user_image'] = '';
            try {
                if (!function_exists('getDatabaseConnection')) {
                    require_once __DIR__ . '/../../modules/db_connect.php';
                }
                $navDb = getDatabaseConnection();
                $navUid = (string)$_SESSION['user_id_crm'];
                $navStmt = $navDb->prepare("SELECT image FROM user_information WHERE user_id = ? LIMIT 1");
                if ($navStmt) {
                    $navStmt->bind_param('s', $navUid);
                    $navStmt->execute();
                    if ($navRow = $navStmt->get_result()->fetch_assoc()) {
                        $_SESSION['user_image'] = trim((string)($navRow['image'] ?? ''));
                    }
                    $navStmt->close();
                }
            } catch (\Throwable $ignored) {}
        }
        if (!empty($_SESSION['user_image'])) {
            $navAvatar = function_exists('resolve_user_avatar_url')
                ? resolve_user_avatar_url($_SESSION['user_image'], $p)
                : ($p . ltrim((string)$_SESSION['user_image'], '/'));
        }
    }
    ?>
    <header class="h-[72px] bg-white/80 dark:bg-slate-900/80 backdrop-blur-xl border-b border-slate-200/60 dark:border-slate-800 flex items-center justify-between px-4 sm:px-8 sticky top-0 z-40 transition-colors duration-200">
        <!-- Left -->
        <div class="flex items-center gap-4">
            <button id="toggleSidebar" class="w-10 h-10 rounded-xl bg-slate-50 dark:bg-slate-800 border border-slate-200/60 dark:border-slate-700/60 flex items-center justify-center text-slate-600 dark:text-slate-300 hover:bg-white dark:hover:bg-slate-700 hover:text-teal-600 hover:border-teal-200 hover:shadow-sm transition-all" aria-label="Toggle sidebar">
                <i class="fa-solid fa-bars-staggered"></i>
            </button>
        </div>

        <!-- Right -->
        <div class="flex items-center gap-3">
            <!-- Theme Toggle Button -->
            <button id="themeToggleBtn" type="button" class="w-10 h-10 rounded-xl border border-slate-200/60 dark:border-slate-700/60 bg-white dark:bg-slate-800 hover:bg-slate-50 dark:hover:bg-slate-700 flex items-center justify-center text-slate-500 dark:text-amber-400 hover:text-teal-600 transition-colors" title="Toggle Theme" aria-label="Toggle Dark/Light Mode">
                <i id="themeToggleIcon" class="fa-regular fa-moon text-base"></i>
            </button>

            <!-- Notifications -->
            <button class="relative w-10 h-10 rounded-xl border border-slate-200/60 dark:border-slate-700/60 bg-white dark:bg-slate-800 hover:bg-slate-50 dark:hover:bg-slate-700 flex items-center justify-center text-slate-500 dark:text-slate-400 hover:text-teal-600 transition-colors" title="Notifications">
                <i class="fa-regular fa-bell"></i>
                <span class="absolute top-2.5 right-2.5 w-2 h-2 bg-rose-500 border-2 border-white dark:border-slate-900 rounded-full"></span>
            </button>

            <div class="w-px h-6 bg-slate-200 dark:bg-slate-800 mx-1"></div>

            <!-- User dropdown -->
            <div class="relative">
                <button id="userBtn" class="flex items-center gap-3 pl-2 pr-1 py-1 rounded-full hover:bg-slate-50 dark:hover:bg-slate-800 transition-colors focus:outline-none" aria-haspopup="true" aria-expanded="false" aria-controls="userMenu">
                    <div class="text-right hidden md:block">
                        <div class="text-sm font-bold text-slate-700 dark:text-slate-200"><?= htmlspecialchars($_SESSION['username'] ?? 'User') ?></div>
                        <div class="text-[11px] font-medium text-slate-400 uppercase tracking-wider"><?= htmlspecialchars($_SESSION['role'] ?? 'Admin') ?></div>
                    </div>
                    <img src="<?= htmlspecialchars($navAvatar) ?>" class="w-10 h-10 rounded-full border-2 border-teal-100 dark:border-teal-900/50 object-cover" alt="avatar" onerror="this.onerror=null;this.src='<?= htmlspecialchars($p . 'images/user.png') ?>'">
                    <i class="fa-solid fa-chevron-down text-slate-400 text-xs mr-2"></i>
                </button>

                <!-- Dropdown -->
                <div id="userMenu"
                    role="menu"
                    aria-labelledby="userBtn"
                    class="menu-transition origin-top-right absolute right-0 mt-3 w-64 rounded-2xl border border-slate-100 dark:border-slate-800 bg-white dark:bg-slate-900 shadow-[0_10px_40px_-10px_rgba(0,0,0,0.1)] dark:shadow-[0_10px_40px_-10px_rgba(0,0,0,0.5)] opacity-0 scale-95 invisible overflow-hidden z-50 transition-all duration-200">
                    
                    <!-- Theme selector in dropdown -->
                    <div class="p-3 border-b border-slate-100 dark:border-slate-800 bg-slate-50/50 dark:bg-slate-800/30">
                        <div class="flex items-center justify-between text-xs font-semibold text-slate-500 dark:text-slate-400 mb-2">
                            <span>Appearance</span>
                            <span id="themeCurrentLabel" class="text-[10px] font-bold text-teal-600 dark:text-teal-400 uppercase tracking-wider">Light</span>
                        </div>
                        <div class="grid grid-cols-2 gap-1 p-1 bg-slate-200/60 dark:bg-slate-800 rounded-xl">
                            <button type="button" onclick="setAppTheme('light')" id="themeBtnLight" class="flex items-center justify-center gap-1.5 py-1.5 px-2 text-xs font-medium rounded-lg transition-all text-slate-600 dark:text-slate-400 hover:text-slate-900 dark:hover:text-white">
                                <i class="fa-solid fa-sun text-amber-500 text-[11px]"></i> Light
                            </button>
                            <button type="button" onclick="setAppTheme('dark')" id="themeBtnDark" class="flex items-center justify-center gap-1.5 py-1.5 px-2 text-xs font-medium rounded-lg transition-all text-slate-600 dark:text-slate-400 hover:text-slate-900 dark:hover:text-white">
                                <i class="fa-solid fa-moon text-indigo-400 text-[11px]"></i> Dark
                            </button>
                        </div>
                    </div>

                    <div class="p-2">
                        <a href="<?= $p ?>pages/profile.php" class="menu-item flex items-center gap-3 px-4 py-2.5 text-sm font-medium text-slate-600 dark:text-slate-300 rounded-xl hover:bg-teal-50 dark:hover:bg-slate-800 hover:text-teal-700 dark:hover:text-teal-400 transition-colors">
                            <i class="fa-regular fa-user text-teal-600 dark:text-teal-400"></i> Profile
                        </a>
                        <a href="<?= $p ?>pages/change_password.php" class="menu-item flex items-center gap-3 px-4 py-2.5 text-sm font-medium text-slate-600 dark:text-slate-300 rounded-xl hover:bg-teal-50 dark:hover:bg-slate-800 hover:text-teal-700 dark:hover:text-teal-400 transition-colors">
                            <i class="fa-solid fa-key text-teal-600 dark:text-teal-400"></i> Change Password
                        </a>
                        <div class="my-2 border-t border-slate-100 dark:border-slate-800"></div>
                        <a href="<?= $p ?>logout.php" class="menu-item flex items-center gap-3 px-4 py-2.5 text-sm font-medium text-rose-600 rounded-xl hover:bg-rose-50 dark:hover:bg-rose-950/30 transition-colors">
                            <i class="fa-solid fa-arrow-right-from-bracket"></i> Log out
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </header>
    <script>
        // WorkSync Theme Management Engine
        function getAppTheme() {
            var saved = localStorage.getItem('worksync_theme');
            if (saved === 'dark' || saved === 'light') return saved;
            if (window.matchMedia && window.matchMedia('(prefers-color-scheme: dark)').matches) {
                return 'dark';
            }
            return 'light';
        }

        function updateThemeUI(theme) {
            var icon = document.getElementById('themeToggleIcon');
            var btnLight = document.getElementById('themeBtnLight');
            var btnDark = document.getElementById('themeBtnDark');
            var label = document.getElementById('themeCurrentLabel');

            if (theme === 'dark') {
                if (icon) {
                    icon.className = 'fa-solid fa-sun text-amber-400 text-base';
                }
                if (label) label.textContent = 'Dark';
                if (btnDark) {
                    btnDark.className = 'flex items-center justify-center gap-1.5 py-1.5 px-2 text-xs font-bold rounded-lg transition-all bg-white dark:bg-slate-700 text-slate-900 dark:text-white shadow-sm';
                }
                if (btnLight) {
                    btnLight.className = 'flex items-center justify-center gap-1.5 py-1.5 px-2 text-xs font-medium rounded-lg transition-all text-slate-500 dark:text-slate-400 hover:text-slate-900 dark:hover:text-white';
                }
            } else {
                if (icon) {
                    icon.className = 'fa-regular fa-moon text-slate-600 text-base';
                }
                if (label) label.textContent = 'Light';
                if (btnLight) {
                    btnLight.className = 'flex items-center justify-center gap-1.5 py-1.5 px-2 text-xs font-bold rounded-lg transition-all bg-white dark:bg-slate-700 text-slate-900 dark:text-white shadow-sm';
                }
                if (btnDark) {
                    btnDark.className = 'flex items-center justify-center gap-1.5 py-1.5 px-2 text-xs font-medium rounded-lg transition-all text-slate-500 dark:text-slate-400 hover:text-slate-900 dark:hover:text-white';
                }
            }
        }

        function setAppTheme(theme, persistToDb) {
            if (persistToDb === undefined) persistToDb = true;
            if (theme === 'dark') {
                document.documentElement.classList.add('dark');
                document.documentElement.setAttribute('data-theme', 'dark');
            } else {
                document.documentElement.classList.remove('dark');
                document.documentElement.setAttribute('data-theme', 'light');
            }
            try {
                localStorage.setItem('worksync_theme', theme);
            } catch (e) {}

            updateThemeUI(theme);

            if (persistToDb) {
                try {
                    var formData = new FormData();
                    formData.append('action', 'set_theme');
                    formData.append('theme', theme);
                    fetch('<?= $p ?>api/user_management.php', {
                        method: 'POST',
                        body: formData
                    }).catch(function() {});
                } catch (e) {}
            }
        }

        function toggleAppTheme() {
            var current = document.documentElement.classList.contains('dark') ? 'dark' : 'light';
            var next = current === 'dark' ? 'light' : 'dark';
            setAppTheme(next, true);
        }

        document.addEventListener('DOMContentLoaded', () => {
            // Apply current theme to UI components
            var initialTheme = document.documentElement.classList.contains('dark') ? 'dark' : 'light';
            updateThemeUI(initialTheme);

            const themeBtn = document.getElementById('themeToggleBtn');
            if (themeBtn) {
                themeBtn.addEventListener('click', toggleAppTheme);
            }

            // User dropdown toggling
            const userBtn = document.getElementById('userBtn');
            const userMenu = document.getElementById('userMenu');
            if (userBtn && userMenu) {
                userBtn.addEventListener('click', (e) => {
                    e.stopPropagation();
                    const isClosed = userMenu.classList.contains('invisible');
                    if (isClosed) {
                        userMenu.classList.remove('invisible', 'opacity-0', 'scale-95');
                        userMenu.classList.add('opacity-100', 'scale-100');
                        userBtn.setAttribute('aria-expanded', 'true');
                    } else {
                        userMenu.classList.add('invisible', 'opacity-0', 'scale-95');
                        userMenu.classList.remove('opacity-100', 'scale-100');
                        userBtn.setAttribute('aria-expanded', 'false');
                    }
                });

                document.addEventListener('click', (e) => {
                    if (!userMenu.contains(e.target) && !userBtn.contains(e.target)) {
                        userMenu.classList.add('invisible', 'opacity-0', 'scale-95');
                        userMenu.classList.remove('opacity-100', 'scale-100');
                        userBtn.setAttribute('aria-expanded', 'false');
                    }
                });
            }

            // Mobile sidebar toggle
            const toggleBtn = document.getElementById('toggleSidebar');
            const sidebar = document.getElementById('sidebar');
            const overlay = document.getElementById('sidebarOverlay');

            if (toggleBtn && sidebar && overlay) {
                const toggleMenu = () => {
                    const isOpen = !sidebar.classList.contains('-translate-x-full');
                    if (isOpen) {
                        sidebar.classList.add('-translate-x-full');
                        overlay.classList.remove('opacity-100', 'pointer-events-auto');
                        overlay.classList.add('opacity-0', 'pointer-events-none');
                        setTimeout(() => overlay.classList.add('hidden'), 300);
                    } else {
                        sidebar.classList.remove('-translate-x-full');
                        overlay.classList.remove('hidden');
                        setTimeout(() => {
                            overlay.classList.remove('opacity-0', 'pointer-events-none');
                            overlay.classList.add('opacity-100', 'pointer-events-auto');
                        }, 10);
                    }
                };

                toggleBtn.addEventListener('click', toggleMenu);
                overlay.addEventListener('click', toggleMenu);
            }
        });
    </script>
<?php }

if (!function_exists('nav_bar')) {
    function nav_bar()
    {
        navbar();
    }
}
?>