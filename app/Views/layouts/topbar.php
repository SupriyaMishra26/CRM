<header class="h-14 border-b border-gray-100 flex items-center justify-between px-4 md:px-8 bg-white sticky top-0 z-30 dark:bg-slate-900 dark:border-slate-800 dark:text-white">
    <div class="flex items-center gap-2 flex-1">
        <!-- Mobile: sidebar toggle + search -->
        <button
            class="md:hidden flex items-center justify-center h-9 w-9 rounded-lg hover:bg-gray-50 text-gray-500 dark:text-gray-400 dark:hover:bg-slate-800"
            data-mobile-sidebar-toggle
            aria-label="Open menu"
        >
            <i data-lucide="menu" class="h-4 w-4"></i>
        </button>
        <button class="md:hidden flex items-center justify-center h-9 w-9 rounded-lg hover:bg-gray-50 text-gray-500 dark:text-gray-400 dark:hover:bg-slate-800">
            <i data-lucide="search" class="h-4 w-4"></i>
        </button>

        <!-- Search — desktop only -->
        <div class="relative w-full max-w-md hidden md:block">
            <i data-lucide="search" class="absolute left-3 top-1/2 -translate-y-1/2 h-4 w-4 text-gray-400 pointer-events-none"></i>
            <input type="text" placeholder="Search inventory, tickets, customers…" 
                   class="h-9 pl-10 pr-3 text-xs w-full bg-gray-100/40 border border-gray-200 rounded-md transition-all focus:bg-white focus:border-blue-500 focus:ring-2 focus:ring-blue-500/15 hover:bg-gray-100/60 dark:bg-slate-800/50 dark:border-slate-700 dark:text-white dark:focus:bg-slate-900">
        </div>
    </div>

    <div class="flex items-center gap-2 md:gap-4">
        <!-- Fullscreen -->
        <button id="fullscreen-btn" class="hidden sm:flex items-center justify-center h-9 w-9 rounded-lg hover:bg-gray-50 text-gray-500 dark:text-gray-400 dark:hover:bg-slate-800" title="Full Screen">
            <i data-lucide="maximize-2" class="h-4 w-4"></i>
        </button>

        <!-- Settings -->
        <button class="flex items-center justify-center h-9 w-9 rounded-lg hover:bg-gray-50 text-gray-500 dark:text-gray-400 dark:hover:bg-slate-800">
            <i data-lucide="settings" class="h-4 w-4"></i>
        </button>

        <!-- Notifications -->
        <button class="relative flex items-center justify-center h-9 w-9 rounded-lg hover:bg-gray-50 text-gray-500 dark:text-gray-400 dark:hover:bg-slate-800">
            <i data-lucide="bell" class="h-4 w-4"></i>
            <span class="absolute -top-1 -right-1 w-3 h-3 bg-blue-600 rounded-full border-2 border-white dark:border-slate-900"></span>
        </button>

        <div class="h-6 w-px bg-gray-100 mx-1 hidden sm:block dark:bg-slate-700"></div>

        <!-- Profile Dropdown -->
        <div class="relative">
            <button id="profile-dropdown-btn" class="flex items-center gap-2.5 px-1.5 py-1 h-auto rounded-lg hover:bg-gray-50 transition-all border border-transparent hover:border-gray-100 dark:hover:bg-slate-800 dark:hover:border-slate-700">
                <div class="h-8 w-8 rounded-full overflow-hidden border border-gray-100 dark:border-slate-700">
                    <img src="https://images.unsplash.com/photo-1535713875002-d1d0cf377fde?w=80&h=80&fit=crop" alt="User" class="h-full w-full object-cover">
                </div>
                <div class="text-left hidden lg:block">
                    <p class="text-xs font-bold text-gray-900 leading-none dark:text-white">John Doe</p>
                    <p class="text-[10px] text-gray-400 mt-1 font-medium tracking-tight">Store Manager</p>
                </div>
                <i data-lucide="chevron-down" class="w-3.5 h-3.5 text-gray-400 hidden sm:block"></i>
            </button>
            
            <div id="profile-dropdown-menu" class="hidden absolute right-0 mt-2 w-56 rounded-xl bg-white border border-gray-100 shadow-lg p-1 z-50 dark:bg-slate-900 dark:border-slate-800">
                <div class="px-3 py-2 text-[10px] font-bold text-gray-400 uppercase tracking-widest">My Account</div>
                <div class="h-px bg-gray-50 my-1 dark:bg-slate-800"></div>
                <a href="#" class="flex items-center gap-3 px-3 py-2 rounded-lg text-gray-700 text-xs hover:bg-blue-50 hover:text-blue-600 dark:text-gray-300 dark:hover:bg-slate-800">
                    <i data-lucide="user" class="h-3.5 w-3.5"></i>
                    <span class="font-semibold">Profile</span>
                </a>
                <a href="#" class="flex items-center gap-3 px-3 py-2 rounded-lg text-gray-700 text-xs hover:bg-blue-50 hover:text-blue-600 dark:text-gray-300 dark:hover:bg-slate-800">
                    <i data-lucide="settings" class="h-3.5 w-3.5"></i>
                    <span class="font-semibold">Settings</span>
                </a>
                <div class="h-px bg-gray-50 my-1 dark:bg-slate-800"></div>
                <a href="#" class="flex items-center gap-3 px-3 py-2 rounded-lg text-rose-600 text-xs hover:bg-rose-50 hover:text-rose-700 dark:text-rose-400 dark:hover:bg-slate-800">
                    <i data-lucide="log-out" class="h-3.5 w-3.5"></i>
                    <span class="font-semibold">Logout</span>
                </a>
            </div>
        </div>
    </div>
</header>
