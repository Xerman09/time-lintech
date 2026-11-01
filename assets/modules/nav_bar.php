<?php function navbar()
{ 
    global $parent;
    ?>
    <header class="h-[72px] bg-white/80 backdrop-blur-xl border-b border-slate-200/60 flex items-center justify-between px-4 sm:px-8 sticky top-0 z-40">
        <!-- Left -->
        <div class="flex items-center gap-4">
            <button id="toggleSidebar" class="w-10 h-10 rounded-xl bg-slate-50 border border-slate-200/60 flex items-center justify-center text-slate-600 hover:bg-white hover:text-teal-600 hover:border-teal-200 hover:shadow-sm transition-all" aria-label="Toggle sidebar">
                <i class="fa-solid fa-bars-staggered"></i>
            </button>
            <!-- Partnership Tagging -->
            <div class="hidden md:flex items-center gap-2 pl-3 border-l border-slate-200 text-xs text-slate-500">
                <span class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Partners:</span>
                <span class="font-semibold text-slate-700 bg-slate-100 px-2 py-0.5 rounded-md border border-slate-200/60">Lintech</span>
                <span class="text-slate-300">•</span>
                <span class="font-semibold text-slate-700 bg-slate-100 px-2 py-0.5 rounded-md border border-slate-200/60">Usintellix</span>
                <span class="text-slate-300">•</span>
                <a href="https://www.fis-ea.com/" target="_blank" rel="noopener noreferrer" class="font-semibold text-teal-700 bg-teal-50 hover:bg-teal-100 px-2 py-0.5 rounded-md border border-teal-200/60 inline-flex items-center gap-1 transition-colors" title="FIS East Africa (https://www.fis-ea.com/)">
                    <span>FIS</span>
                    <i class="fa-solid fa-arrow-up-right-from-square text-[9px] text-teal-500"></i>
                </a>
            </div>
            <!-- Company In Use Tagging -->
            <?php 
                $curCompany = function_exists('get_system_company_name') ? get_system_company_name() : ($_ENV['COMPANY_NAME'] ?? 'Lintech');
                $curUrl     = function_exists('get_system_company_url') ? get_system_company_url() : ($_ENV['COMPANY_URL'] ?? '');
            ?>
            <div class="hidden sm:flex items-center gap-2 pl-3 border-l border-slate-200 text-xs text-slate-500">
                <div class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg bg-teal-50 border border-teal-200/80 text-teal-800 font-bold text-xs" title="Company currently using this system">
                    <i class="fa-solid fa-building text-[10px] text-teal-600"></i>
                    <span><?= htmlspecialchars($curCompany) ?></span>
                    <?php if (!empty($curUrl)): ?>
                      <a href="<?= htmlspecialchars($curUrl) ?>" target="_blank" rel="noopener noreferrer" class="text-teal-600 hover:text-teal-800 ml-0.5" title="<?= htmlspecialchars($curUrl) ?>">
                        <i class="fa-solid fa-arrow-up-right-from-square text-[8px]"></i>
                      </a>
                    <?php endif; ?>
                </div>
                <span class="text-slate-300">•</span>
                <span class="text-[11px] font-medium text-slate-400">WorkSync</span>
            </div>
        </div>

        <!-- Right -->
        <div class="flex items-center gap-3">
            <button class="w-10 h-10 rounded-xl border border-slate-200/60 hover:bg-slate-50 flex items-center justify-center text-slate-500 hover:text-indigo-600 transition-colors" title="Theme">
                <i class="fa-regular fa-moon"></i>
            </button>
            <!-- Partnership Tagging -->
            <div class="hidden sm:flex items-center gap-2 pl-3 border-l border-slate-200 text-xs text-slate-500">
                <span class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Partners:</span>
                <span class="font-semibold text-slate-700 bg-slate-100 px-2 py-0.5 rounded-md border border-slate-200/60">Lintech</span>
                <span class="text-slate-300">•</span>
                <span class="font-semibold text-slate-700 bg-slate-100 px-2 py-0.5 rounded-md border border-slate-200/60">Usintellix</span>
                <span class="text-slate-300">•</span>
                <a href="https://www.fis-ea.com/" target="_blank" rel="noopener noreferrer" class="font-semibold text-teal-700 bg-teal-50 hover:bg-teal-100 px-2 py-0.5 rounded-md border border-teal-200/60 inline-flex items-center gap-1 transition-colors" title="FIS East Africa (https://www.fis-ea.com/)">
                    <span>FIS</span>
                    <i class="fa-solid fa-arrow-up-right-from-square text-[9px] text-teal-500"></i>
                </a>
            </div>
            <button class="relative w-10 h-10 rounded-xl border border-slate-200/60 hover:bg-slate-50 flex items-center justify-center text-slate-500 hover:text-indigo-600 transition-colors" title="Notifications">
                <i class="fa-regular fa-bell"></i>
                <span class="absolute top-2.5 right-2.5 w-2 h-2 bg-rose-500 border-2 border-white rounded-full"></span>
            </button>
            <!-- Partnership Tagging -->
            <div class="hidden sm:flex items-center gap-2 pl-3 border-l border-slate-200 text-xs text-slate-500">
                <span class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Partners:</span>
                <span class="font-semibold text-slate-700 bg-slate-100 px-2 py-0.5 rounded-md border border-slate-200/60">Lintech</span>
                <span class="text-slate-300">•</span>
                <span class="font-semibold text-slate-700 bg-slate-100 px-2 py-0.5 rounded-md border border-slate-200/60">Usintellix</span>
                <span class="text-slate-300">•</span>
                <a href="https://www.fis-ea.com/" target="_blank" rel="noopener noreferrer" class="font-semibold text-teal-700 bg-teal-50 hover:bg-teal-100 px-2 py-0.5 rounded-md border border-teal-200/60 inline-flex items-center gap-1 transition-colors" title="FIS East Africa (https://www.fis-ea.com/)">
                    <span>FIS</span>
                    <i class="fa-solid fa-arrow-up-right-from-square text-[9px] text-teal-500"></i>
                </a>
            </div>

            <div class="w-px h-6 bg-slate-200 mx-1"></div>

            <!-- User dropdown -->
            <div class="relative">
                <button id="userBtn" class="flex items-center gap-3 pl-2 pr-1 py-1 rounded-full hover:bg-slate-50 transition-colors focus:outline-none" aria-haspopup="true" aria-expanded="false" aria-controls="userMenu">
                    <div class="text-right hidden md:block">
                        <div class="text-sm font-bold text-slate-700"><?= $_SESSION['username'] ?></div>
                        <div class="text-[11px] font-medium text-slate-400 uppercase tracking-wider">Admin</div>
                    </div>
                    <img src="https://time.lintech.pro/images/user.png" class="w-10 h-10 rounded-full border-2 border-indigo-100 object-cover" alt="avatar">
                    <i class="fa-solid fa-chevron-down text-slate-400 text-xs mr-2"></i>
                </button>
            <!-- Partnership Tagging -->
            <div class="hidden sm:flex items-center gap-2 pl-3 border-l border-slate-200 text-xs text-slate-500">
                <span class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Partners:</span>
                <span class="font-semibold text-slate-700 bg-slate-100 px-2 py-0.5 rounded-md border border-slate-200/60">Lintech</span>
                <span class="text-slate-300">•</span>
                <span class="font-semibold text-slate-700 bg-slate-100 px-2 py-0.5 rounded-md border border-slate-200/60">Usintellix</span>
                <span class="text-slate-300">•</span>
                <a href="https://www.fis-ea.com/" target="_blank" rel="noopener noreferrer" class="font-semibold text-teal-700 bg-teal-50 hover:bg-teal-100 px-2 py-0.5 rounded-md border border-teal-200/60 inline-flex items-center gap-1 transition-colors" title="FIS East Africa (https://www.fis-ea.com/)">
                    <span>FIS</span>
                    <i class="fa-solid fa-arrow-up-right-from-square text-[9px] text-teal-500"></i>
                </a>
            </div>

                <!-- Dropdown -->
                <div id="userMenu"
                    role="menu"
                    aria-labelledby="userBtn"
                    class="menu-transition origin-top-right absolute right-0 mt-3 w-64 rounded-2xl border border-slate-100 bg-white shadow-[0_10px_40px_-10px_rgba(0,0,0,0.1)] opacity-0 scale-95 invisible overflow-hidden">
                    <div class="p-2">
                        <a href="<?= $parent ?>pages/profile.php" class="menu-item flex items-center gap-3 px-4 py-2.5 text-sm font-medium text-slate-600 rounded-xl hover:bg-indigo-50 hover:text-indigo-700 transition-colors">
                            <i class="fa-regular fa-user text-indigo-500"></i> Profile
                        </a>
                        <a href="<?= $parent ?>pages/change_password.php" class="menu-item flex items-center gap-3 px-4 py-2.5 text-sm font-medium text-slate-600 rounded-xl hover:bg-indigo-50 hover:text-indigo-700 transition-colors">
                            <i class="fa-solid fa-key text-indigo-500"></i> Change Password
                        </a>
                        <div class="my-2 border-t border-slate-100"></div>
                        <a href="<?= $parent ?>logout.php" class="menu-item flex items-center gap-3 px-4 py-2.5 text-sm font-medium text-rose-600 rounded-xl hover:bg-rose-50 transition-colors">
                            <i class="fa-solid fa-arrow-right-from-bracket"></i> Log out
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </header>
    <script>
        document.addEventListener('DOMContentLoaded', () => {
            const toggleBtn = document.getElementById('toggleSidebar');
            const sidebar = document.getElementById('sidebar');
            const overlay = document.getElementById('sidebarOverlay');

            if (toggleBtn && sidebar && overlay) {
                const toggleMenu = () => {
                    const isOpen = !sidebar.classList.contains('-translate-x-full');
                    if (isOpen) {
                        // Close sidebar
                        sidebar.classList.add('-translate-x-full');
                        overlay.classList.remove('opacity-100', 'pointer-events-auto');
                        overlay.classList.add('opacity-0', 'pointer-events-none');
                        setTimeout(() => overlay.classList.add('hidden'), 300); // Wait for transition
                    } else {
                        // Open sidebar
                        sidebar.classList.remove('-translate-x-full');
                        overlay.classList.remove('hidden');
                        // Small delay to allow display:block to apply before animating opacity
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
<?php } ?>