<?php
$nav = config('Navigation')->menu ?? [];

$inventoryEnabled = false;
$priceListsEnabled = false;
try {
    $db = db_connect();
    if ($db->tableExists('item_preferences')) {
        $prefModel = new \App\Models\Inventory\ItemPreferenceModel();
        $pref = $prefModel->first();
        if (is_array($pref)) {
            $inventoryEnabled = (int) ($pref['inventory_enabled'] ?? 0) === 1;
            $priceListsEnabled = (int) ($pref['price_lists_enabled'] ?? 0) === 1;
        }
    }
} catch (\Throwable $e) {
    $inventoryEnabled = false;
    $priceListsEnabled = false;
}

foreach ($nav as &$section) {
    if (! isset($section['items']) || ! is_array($section['items'])) {
        continue;
    }

    foreach ($section['items'] as &$item) {
        $submenu = $item['submenu'] ?? [];
        if (! is_array($submenu) || $submenu === []) {
            continue;
        }

        $itemTitle = strtolower(trim((string) ($item['title'] ?? '')));
        if ($itemTitle !== 'inventory') {
            continue;
        }

        $filteredSubmenu = [];
        foreach ($submenu as $sub) {
            $href = trim((string) ($sub['href'] ?? ''), '/');
            if ($href === 'inventory/adjustments' && ! $inventoryEnabled) {
                continue;
            }
            if ($href === 'inventory/price-lists' && ! $priceListsEnabled) {
                continue;
            }
            $filteredSubmenu[] = $sub;
        }
        $item['submenu'] = $filteredSubmenu;
    }
    unset($item);
}
unset($section);

$currentUri = trim(uri_string(), '/');
$currentUri = $currentUri === '' ? 'dashboard' : $currentUri;
$isCollapsed = (bool) (session('sidebar_collapsed') ?? false);
$is_collapsed = $isCollapsed;

$routeMatches = static function (string $target, string $current): bool {
    $target = trim($target, '/');
    if ($target === '') {
        return $current === 'dashboard';
    }

    // Prevent "Invoices" and "Recurring Invoices" from both appearing active.
    if ($target === 'sales/invoices' && ($current === 'sales/invoices/recurring' || str_starts_with($current, 'sales/invoices/recurring/'))) {
        return false;
    }
    // Prevent "Bills" and "Recurring Bills" from both appearing active.
    if ($target === 'purchase/bills' && ($current === 'purchase/bills/recurring' || str_starts_with($current, 'purchase/bills/recurring/'))) {
        return false;
    }

    return $current === $target || str_starts_with($current, $target . '/');
};
?>

<aside
    id="app-sidebar"
    data-sidebar
    data-collapsed="<?= $isCollapsed ? '1' : '0' ?>"
    data-toggle-url="<?= site_url('sidebar/toggle') ?>"
    class="fixed md:relative top-0 left-0 h-screen flex flex-col z-50 bg-slate-900 text-slate-300 border-r border-slate-800 transition-all duration-300 ease-in-out -translate-x-full md:translate-x-0 <?= $isCollapsed ? 'w-[50px]' : 'w-[210px]' ?>"
>
    <div class="flex items-center gap-2 h-11 px-3 shrink-0 border-b border-slate-800">
        <button
            id="sidebar-toggle"
            type="button"
            data-sidebar-toggle
            class="inline-flex items-center justify-center h-7 w-7 rounded-md text-slate-300 hover:bg-slate-800 shrink-0"
            aria-label="Toggle sidebar"
        >
            <i data-lucide="menu" class="h-4 w-4"></i>
        </button>
        <div id="sidebar-logo-container" class="flex items-center gap-2 overflow-hidden <?= $isCollapsed ? 'hidden' : '' ?>">
            <img
                src="https://img1.wsimg.com/private_label/521179/desktopLogo.89ae7a2ada5efa4f2255bf1b101fe41b.png"
                alt="Company Logo"
                class="h-6 w-auto object-contain"
            >
        </div>
    </div>

    <div id="sidebar-scroll-container" class="flex-1 overflow-y-auto max-h-[calc(100vh-100px)] scrollbar-hide">
        <div class="py-1 space-y-0">
            <?php foreach ($nav as $section): ?>
                <div class="px-1">
                    <div class="space-y-0">
                        <?php foreach (($section['items'] ?? []) as $item): ?>
                            <?php
                            $itemTitle = esc((string) ($item['title'] ?? ''));
                            $itemIcon = esc((string) ($item['icon'] ?? 'circle'));
                            $itemHref = trim((string) ($item['href'] ?? ''), '/');
                            $submenu = $item['submenu'] ?? [];

                            $isDirectActive = $itemHref !== '' && $routeMatches($itemHref, $currentUri);
                            $isParentActive = false;
                            foreach ($submenu as $sub) {
                                if ($routeMatches((string) ($sub['href'] ?? ''), $currentUri)) {
                                    $isParentActive = true;
                                    break;
                                }
                            }
                            $isOpen = $isParentActive;
                            $isAnyActive = $isDirectActive || $isParentActive;
                            ?>

                            <div class="mb-0.5">
                                <div class="nav-collapsed <?= $isCollapsed ? '' : 'hidden' ?>">
                                    <div class="relative group">
                                        <button
                                            type="button"
                                            class="w-full h-8 flex items-center justify-center rounded-md transition-all font-medium <?= $isAnyActive ? 'bg-white text-black font-semibold' : 'text-slate-500 hover:bg-slate-800/60 hover:text-slate-100' ?>"
                                        >
                                            <i data-lucide="<?= $itemIcon ?>" class="h-4 w-4"></i>
                                        </button>

                                        <div class="absolute left-full top-0 ml-2 z-50 opacity-0 invisible translate-x-2 group-hover:opacity-100 group-hover:visible group-hover:translate-x-0 transition-all duration-200 ease-out pointer-events-none group-hover:pointer-events-auto">
                                            <div class="min-w-[200px] bg-slate-900 border border-slate-800 rounded-lg shadow-2xl text-xs">
                                                <div class="px-3 py-2 font-semibold text-slate-100 border-b border-slate-800 bg-slate-800/70 rounded-t-lg">
                                                    <?= $itemTitle ?>
                                                </div>
                                                <div class="py-1">
                                                    <?php if (! empty($submenu)): ?>
                                                        <?php foreach ($submenu as $sub): ?>
                                                            <?php
                                                            $subTitle = esc((string) ($sub['title'] ?? ''));
                                                            $subHref = trim((string) ($sub['href'] ?? ''), '/');
                                                            $subActive = $routeMatches($subHref, $currentUri);
                                                            ?>
                                                            <a
                                                                href="<?= site_url($subHref) ?>"
                                                                class="block px-3 py-2 text-slate-400 hover:text-slate-100 hover:bg-slate-800/60 transition-colors font-medium <?= $subActive ? 'text-black bg-white font-semibold' : '' ?>"
                                                            >
                                                                <?= $subTitle ?>
                                                            </a>
                                                        <?php endforeach; ?>
                                                    <?php else: ?>
                                                        <a
                                                            href="<?= site_url($itemHref) ?>"
                                                            class="block px-3 py-2 text-slate-400 hover:text-slate-100 hover:bg-slate-800/60 transition-colors font-medium <?= $isDirectActive ? 'text-black bg-white font-semibold' : '' ?>"
                                                        >
                                                            Open <?= $itemTitle ?>
                                                        </a>
                                                    <?php endif; ?>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>

                                <div class="nav-expanded <?= $isCollapsed ? 'hidden' : '' ?>">
                                    <?php if (! empty($submenu)): ?>
                                        <div data-sidebar-module>
                                            <button
                                                type="button"
                                                class="module-toggle w-full flex items-center justify-between gap-2 px-2 py-1.5 text-xs font-medium rounded-md transition-all group <?= $isParentActive ? 'text-slate-100 bg-slate-800/60' : 'text-slate-400 hover:text-slate-100 hover:bg-slate-800/40' ?>"
                                                data-module-toggle
                                                aria-expanded="<?= $isOpen ? 'true' : 'false' ?>"
                                            >
                                                <span class="flex items-center gap-2 min-w-0">
                                                    <i data-lucide="<?= $itemIcon ?>" class="h-4 w-4 shrink-0 <?= $isParentActive ? 'text-slate-200' : 'text-slate-500 group-hover:text-slate-200' ?>"></i>
                                                    <span class="truncate"><?= $itemTitle ?></span>
                                                </span>
                                                <i
                                                    data-lucide="chevron-right"
                                                    data-sidebar-chevron
                                                    class="h-3.5 w-3.5 shrink-0 transition-transform duration-200 <?= $isOpen ? 'rotate-90' : '' ?> <?= $isParentActive ? 'text-slate-200' : 'text-slate-500 group-hover:text-slate-200' ?>"
                                                ></i>
                                            </button>

                                            <div class="submenu-container overflow-hidden transition-all duration-300 ease-in-out <?= $isOpen ? 'max-h-[500px] opacity-100' : 'max-h-0 opacity-0' ?>">
                                                <div class="pl-8 py-1 space-y-0.5 border-l border-slate-800 ml-4">
                                                    <?php foreach ($submenu as $sub): ?>
                                                        <?php
                                                        $subTitle = esc((string) ($sub['title'] ?? ''));
                                                        $subHref = trim((string) ($sub['href'] ?? ''), '/');
                                                        $subActive = $routeMatches($subHref, $currentUri);
                                                        ?>
                                                        <a
                                                            href="<?= site_url($subHref) ?>"
                                                            class="block px-2 py-1.5 text-xs font-medium rounded-md transition-colors truncate <?= $subActive ? 'bg-white text-black font-semibold active' : 'text-slate-400 hover:bg-slate-800/60 hover:text-slate-100' ?>"
                                                        >
                                                            <?= $subTitle ?>
                                                        </a>
                                                    <?php endforeach; ?>
                                                </div>
                                            </div>
                                        </div>
                                    <?php else: ?>
                                        <a
                                            href="<?= site_url($itemHref) ?>"
                                            class="w-full flex items-center justify-between gap-2 px-2 py-1.5 text-xs font-medium rounded-md transition-all group <?= $isDirectActive ? 'text-black bg-white font-semibold' : 'text-slate-400 hover:bg-slate-800/60 hover:text-slate-100' ?>"
                                        >
                                            <span class="flex items-center gap-2 min-w-0">
                                                <i data-lucide="<?= $itemIcon ?>" class="h-4 w-4 shrink-0 <?= $isDirectActive ? 'text-black' : 'text-slate-500 group-hover:text-slate-200' ?>"></i>
                                                <span class="truncate"><?= $itemTitle ?></span>
                                            </span>
                                            <i class="h-3.5 w-3.5 shrink-0 opacity-0"></i>
                                        </a>
                                    <?php endif; ?>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </div>

    <div class="p-2 border-t border-slate-800 mt-auto">
        <div class="profile-collapsed <?= $isCollapsed ? '' : 'hidden' ?>">
            <button type="button" class="w-full flex justify-center p-2 hover:bg-slate-800 rounded-md">
                <i data-lucide="user" class="h-4 w-4"></i>
            </button>
        </div>

        <div class="profile-expanded <?= $isCollapsed ? 'hidden' : '' ?>">
            <div class="flex items-center gap-3 p-2 rounded-md hover:bg-slate-800 cursor-pointer">
                <div class="h-8 w-8 rounded-full bg-slate-800 flex items-center justify-center text-slate-300 font-bold text-xs">JD</div>
                <div class="flex-1 min-w-0">
                    <p class="text-xs font-bold truncate text-slate-100">John Doe</p>
                    <p class="text-[10px] text-slate-500 truncate">Store Manager</p>
                </div>
            </div>
        </div>
    </div>
</aside>
