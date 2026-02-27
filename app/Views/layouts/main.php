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
    </style>
</head>
<body class="bg-gray-50 h-screen overflow-hidden">
    <div class="flex h-screen w-full overflow-hidden">
        <!-- SIDEBAR -->
        <?= view('layouts/Sidebar') ?>

        <!-- MAIN CONTENT -->
        <div class="flex-1 flex flex-col h-full overflow-hidden">
            <!-- TOPBAR -->
            <?= view('layouts/topbar') ?>

            <!-- PAGE CONTENT -->
            <main class="flex-1 overflow-auto p-4 md:p-6">
                <?= $this->renderSection('content') ?>
            </main>
        </div>
    </div>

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
    </script>
</body>
</html>
