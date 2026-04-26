<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="icon" href="data:,">
    <title><?= esc($title ?? 'CMS Dashboard') ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-ENjdO4Dr2bkBIFxQpeoYz1HIcje39Wm4jDKdf19U8gI4ddQ3GYNS7NTKfAdVQSZe" crossorigin="anonymous">
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="https://unpkg.com/lucide@latest"></script>
    <style>
        .scrollbar-hide::-webkit-scrollbar { display: none; }
        .scrollbar-hide { scrollbar-width: none; -ms-overflow-style: none; }
        /* Safe area for notched phones */
        .safe-area-bottom { padding-bottom: env(safe-area-inset-bottom, 0px); }
    </style>
</head>
<body class="bg-gray-50 h-screen overflow-hidden">
    <div class="flex h-screen w-full overflow-hidden">
        <!-- SIDEBAR -->
        <?= view('layouts/Sidebar') ?>
        <!-- Mobile sidebar backdrop -->
        <div id="sidebar-backdrop" class="md:hidden fixed inset-0 bg-black/40 z-40 hidden"></div>

        <!-- MAIN CONTENT -->
        <div class="flex-1 flex flex-col h-full overflow-hidden min-w-0">
            <!-- TOPBAR -->
            <?= view('layouts/topbar') ?>

            <!-- PAGE CONTENT - extra bottom padding on mobile for bottom nav -->
            <main class="flex-1 overflow-auto p-3 sm:p-4 md:p-6 min-w-0 pb-20 md:pb-6">
                <?= $this->renderSection('content') ?>
            </main>
        </div>
    </div>

    <!-- MOBILE BOTTOM NAV - only on mobile -->
    <?= view('layouts/mobile-nav') ?>

    <script src="<?= base_url('assets/js/sidebar.js') ?>" defer></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js" integrity="sha384-qKJH9fQG6VYb1F1u6d6j8e3s5Yj1Z4r0X1z9a2b3c4d5e6f7g8h9i0j1k2l3m4n5" crossorigin="anonymous"></script>
    <script>
    // Profile dropdown
    const profileBtn = document.querySelector('#profile-dropdown-btn');
    const profileMenu = document.querySelector('#profile-dropdown-menu');
    if(profileBtn && profileMenu) {
        profileBtn.addEventListener('click', (e) => {
            e.stopPropagation();
            profileMenu.classList.toggle('hidden');
        });
        document.addEventListener('click', () => profileMenu.classList.add('hidden'));
    }

    // Mobile sidebar toggle
    const mobileSidebarBtn = document.querySelector('[data-mobile-sidebar-toggle]');
    const sidebar = document.getElementById('app-sidebar');
    const sidebarBackdrop = document.getElementById('sidebar-backdrop');
    const openSidebar = () => {
        if (!sidebar) return;
        sidebar.classList.remove('-translate-x-full');
        sidebar.classList.add('translate-x-0');
        sidebarBackdrop?.classList.remove('hidden');
    };
    const closeSidebar = () => {
        if (!sidebar) return;
        sidebar.classList.add('-translate-x-full');
        sidebar.classList.remove('translate-x-0');
        sidebarBackdrop?.classList.add('hidden');
    };
    mobileSidebarBtn?.addEventListener('click', (event) => {
        event.preventDefault();
        if (!sidebar) return;
        const isHidden = sidebar.classList.contains('-translate-x-full');
        if (isHidden) {
            openSidebar();
        } else {
            closeSidebar();
        }
    });
    sidebarBackdrop?.addEventListener('click', closeSidebar);
    window.addEventListener('resize', () => {
        if (window.innerWidth >= 768) {
            closeSidebar();
        }
    });
    </script>
</body>
</html>
