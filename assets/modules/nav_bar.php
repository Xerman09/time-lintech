<?php function navbar()
{ 
    global $parent;
    ?>
    <header class="h-16 bg-white border-b border-slate-200 flex items-center justify-between px-4 sm:px-6">
        <!-- Left -->
        <div class="flex items-center gap-3">
            <button id="toggleSidebar" class="text-slate-600 hover:text-slate-900 text-lg" aria-label="Toggle sidebar">
                <i class="fa-solid fa-bars"></i>
            </button>

            <!-- Search -->
            <div class="hidden md:flex items-center">
                <div class="relative">
                </div>
            </div>
        </div>

        <!-- Right -->
        <div class="flex items-center gap-2 sm:gap-4">
            <button class="w-10 h-10 rounded-full border border-slate-200 hover:bg-slate-50 flex items-center justify-center" title="Theme">
                <i class="fa-regular fa-moon text-slate-600"></i>
            </button>
            <button class="relative w-10 h-10 rounded-full border border-slate-200 hover:bg-slate-50 flex items-center justify-center" title="Notifications">
                <i class="fa-regular fa-bell text-slate-600"></i>
                <span class="absolute -top-0.5 -right-0.5 w-2.5 h-2.5 bg-orange-400 rounded-full"></span>
            </button>

            <!-- User dropdown -->
            <div class="relative">
                <button id="userBtn" class="flex items-center gap-2 focus:outline-none" aria-haspopup="true" aria-expanded="false" aria-controls="userMenu">
                    <img src="https://time.lintech.pro/images/user.png" class="w-9 h-9 rounded-full border border-slate-200" alt="avatar">
                    <span class="hidden md:block text-sm text-slate-700"><?= $_SESSION['username'] ?></span>
                    <i class="fa-solid fa-chevron-down text-slate-400 text-xs hidden md:block"></i>
                </button>

                <!-- Dropdown -->
                <div id="userMenu"
                    role="menu"
                    aria-labelledby="userBtn"
                    class="menu-transition origin-top-right absolute right-0 mt-2 w-64 rounded-xl border border-slate-200 bg-white shadow-lg opacity-0 scale-95 invisible">
                    <div class="py-2">
                        <a href="#" class="menu-item flex items-center gap-3 px-4 py-2.5 hover:bg-slate-50">
                            <i class="fa-regular fa-user text-slate-500"></i><span class="font-medium">Profile</span>
                        </a>
                        <a href="#" class="menu-item flex items-center gap-3 px-4 py-2.5 hover:bg-slate-50">
                            <i class="fa-solid fa-chart-line text-slate-500"></i><span class="font-medium">Analytics</span>
                        </a>
                        <a href="#" class="menu-item flex items-center gap-3 px-4 py-2.5 hover:bg-slate-50">
                            <i class="fa-solid fa-gear text-slate-500"></i><span class="font-medium">Settings & Privacy</span>
                        </a>
                        <a href="#" class="menu-item flex items-center gap-3 px-4 py-2.5 hover:bg-slate-50">
                            <i class="fa-regular fa-circle-question text-slate-500"></i><span class="font-medium">Help Center</span>
                        </a>
                        <div class="my-2 border-t border-slate-200"></div>
                        <a href="<?= $parent ?>logout.php" class="menu-item flex items-center gap-3 px-4 py-2.5 text-rose-600 hover:bg-rose-50">
                            <i class="fa-solid fa-arrow-right-from-bracket"></i><span class="font-medium">Log out</span>
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </header>
<?php } ?>