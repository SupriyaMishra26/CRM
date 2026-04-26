<?php
/**
 * mobile-nav.php
 * ─────────────────────────────────────────────────────────
 * Visible ONLY on mobile (md:hidden).
 * Shows first 4 nav items as bottom tabs + "More" button.
 * Tapping "More" slides up a full sheet with remaining items.
 *
 * NO routes, NO controllers, NO logic changed.
 * ─────────────────────────────────────────────────────────
 */

// Re-use the same $nav + $currentUri already computed in Sidebar.php
// (This view is included AFTER Sidebar.php in main.php, so vars exist)
$allItems = [];
foreach (($nav ?? []) as $section) {
    foreach (($section['items'] ?? []) as $item) {
        $allItems[] = $item;
    }
}

$primaryItems  = array_slice($allItems, 0, 4);   // first 4 → bottom bar
$moreItems     = array_slice($allItems, 4);        // rest   → "More" sheet

$routeMatches = static function (string $target, string $current): bool {
    $target = trim($target, '/');
    if ($target === '') return $current === 'dashboard';

    // Prevent "Invoices" and "Recurring Invoices" from both appearing active.
    if ($target === 'sales/invoices' && ($current === 'sales/invoices/recurring' || str_starts_with($current, 'sales/invoices/recurring/'))) {
        return false;
    }

    return $current === $target || str_starts_with($current, $target . '/');
};

$currentUri = trim(uri_string(), '/');
$currentUri = $currentUri === '' ? 'dashboard' : $currentUri;

$isItemActive = function(array $item) use ($currentUri, $routeMatches): bool {
    $href    = trim((string)($item['href'] ?? ''), '/');
    $submenu = $item['submenu'] ?? [];
    if ($href !== '' && $routeMatches($href, $currentUri)) return true;
    foreach ($submenu as $sub) {
        if ($routeMatches((string)($sub['href'] ?? ''), $currentUri)) return true;
    }
    return false;
};
?>

<nav id="mobile-bottom-nav"
     class="md:hidden fixed bottom-0 left-0 right-0 z-[60] bg-white border-t border-gray-200 dark:bg-slate-900 dark:border-slate-800 safe-area-bottom">

    <div class="flex items-stretch h-16">

        <?php foreach ($primaryItems as $item):
            $icon    = esc((string)($item['icon']  ?? 'circle'));
            $title   = esc((string)($item['title'] ?? ''));
            $href    = trim((string)($item['href']  ?? ''), '/');
            $submenu = $item['submenu'] ?? [];
            $active  = $isItemActive($item);

            // If item has submenu, clicking opens a bottom sheet instead of navigating
            $hasSubmenu = !empty($submenu);
            $dataAttr   = $hasSubmenu ? 'data-mobile-sheet="' . htmlspecialchars($title) . '"' : '';
            $navHref    = $hasSubmenu ? '#' : site_url($href);
        ?>
            <a
                href="<?= $navHref ?>"
                <?= $dataAttr ?>
                data-mobile-nav-item
                class="flex-1 flex flex-col items-center justify-center gap-0.5 px-1 py-2 md:py-1.5 transition-colors
                       <?= $active ? 'text-blue-600 dark:text-blue-400' : 'text-gray-500 dark:text-gray-400' ?>"
            >
                <div class="relative">
                    <i data-lucide="<?= $icon ?>" class="h-5 w-5"></i>
                    <?php if ($active): ?>
                        <span class="absolute -top-0.5 -right-0.5 w-1.5 h-1.5 rounded-full bg-blue-600 dark:bg-blue-400"></span>
                    <?php endif; ?>
                </div>
                <span class="text-[10px] font-semibold leading-none truncate max-w-[56px] text-center"><?= $title ?></span>
            </a>
        <?php endforeach; ?>


        <?php if (!empty($moreItems)): ?>
            <button
                type="button"
                id="mobile-more-btn"
                class="flex-1 flex flex-col items-center justify-center gap-0.5 px-1 py-2 md:py-1.5 text-gray-500 dark:text-gray-400 hover:text-blue-600 transition-colors"
            >
                <i data-lucide="grid-3x3" class="h-5 w-5"></i>
                <span class="text-[10px] font-semibold leading-none">More</span>
            </button>
        <?php endif; ?>
    </div>
</nav>


<div id="mobile-more-sheet"
     class="md:hidden fixed inset-0 z-[70] pointer-events-none">

  
    <div id="mobile-sheet-backdrop"
         class="absolute inset-0 bg-black/40 opacity-0 transition-opacity duration-300">
    </div>

    <div id="mobile-sheet-panel"
         class="absolute bottom-0 left-0 right-0 bg-white dark:bg-slate-900 rounded-t-2xl
                translate-y-full transition-transform duration-300 ease-out
                max-h-[75vh] flex flex-col shadow-2xl">

     
        <div class="flex justify-center pt-3 pb-1 shrink-0">
            <div class="w-10 h-1 rounded-full bg-gray-300 dark:bg-slate-700"></div>
        </div>

        <div class="flex items-center justify-between px-4 py-2 md:py-2.5 border-b border-gray-100 dark:border-slate-800 shrink-0">
            <span class="text-sm font-bold text-gray-800 dark:text-white">All Modules</span>
            <button id="mobile-sheet-close" type="button"
                    class="h-8 w-8 md:h-8 md:w-8 rounded-full bg-gray-100 dark:bg-slate-800 flex items-center justify-center text-gray-500 dark:text-gray-400 touch-action-manipulation">
                <i data-lucide="x" class="h-4 w-4"></i>
            </button>
        </div>

        <div class="overflow-y-auto flex-1 p-4">
            <div class="grid grid-cols-4 gap-3">
                <?php foreach ($moreItems as $item):
                    $icon    = esc((string)($item['icon']  ?? 'circle'));
                    $title   = esc((string)($item['title'] ?? ''));
                    $href    = trim((string)($item['href']  ?? ''), '/');
                    $submenu = $item['submenu'] ?? [];
                    $active  = $isItemActive($item);
                    $hasSubmenu = !empty($submenu);
                ?>
                    <?php if ($hasSubmenu): ?>
                        <button
                            type="button"
                            data-mobile-sheet="<?= htmlspecialchars($title) ?>"
                            class="flex flex-col items-center gap-1.5 p-3 md:p-2 rounded-xl transition-colors
                                   <?= $active ? 'bg-blue-50 dark:bg-blue-900/30' : 'bg-gray-50 dark:bg-slate-800' ?>"
                        >
                            <div class="h-10 w-10 rounded-xl flex items-center justify-center
                                        <?= $active ? 'bg-blue-600 text-white' : 'bg-white dark:bg-slate-700 text-gray-600 dark:text-gray-300' ?>
                                        shadow-sm">
                                <i data-lucide="<?= $icon ?>" class="h-5 w-5"></i>
                            </div>
                            <span class="text-[10px] font-semibold text-center leading-tight text-gray-700 dark:text-gray-300 line-clamp-2"><?= $title ?></span>
                        </button>
                    <?php else: ?>
                        <a
                            href="<?= site_url($href) ?>"
                            class="flex flex-col items-center gap-1.5 p-3 md:p-2 rounded-xl transition-colors
                                   <?= $active ? 'bg-blue-50 dark:bg-blue-900/30' : 'bg-gray-50 dark:bg-slate-800' ?>"
                        >
                            <div class="h-10 w-10 rounded-xl flex items-center justify-center
                                        <?= $active ? 'bg-blue-600 text-white' : 'bg-white dark:bg-slate-700 text-gray-600 dark:text-gray-300' ?>
                                        shadow-sm">
                                <i data-lucide="<?= $icon ?>" class="h-5 w-5"></i>
                            </div>
                            <span class="text-[10px] font-semibold text-center leading-tight text-gray-700 dark:text-gray-300 line-clamp-2"><?= $title ?></span>
                        </a>
                    <?php endif; ?>
                <?php endforeach; ?>
            </div>
        </div>
    </div>
</div>



<div id="mobile-sub-sheet"
     class="md:hidden fixed inset-0 z-[80] pointer-events-none">

    <div id="mobile-sub-backdrop"
         class="absolute inset-0 bg-black/50 opacity-0 transition-opacity duration-300">
    </div>

    <div id="mobile-sub-panel"
         class="absolute bottom-0 left-0 right-0 bg-white dark:bg-slate-900 rounded-t-2xl
                translate-y-full transition-transform duration-300 ease-out
                max-h-[70vh] flex flex-col shadow-2xl">

        <div class="flex justify-center pt-3 pb-1 shrink-0">
            <div class="w-10 h-1 rounded-full bg-gray-300 dark:bg-slate-700"></div>
        </div>

        <div class="flex items-center gap-3 px-4 py-2.5 border-b border-gray-100 dark:border-slate-800 shrink-0">
            <div id="sub-sheet-icon"
                 class="h-8 w-8 rounded-lg bg-blue-600 flex items-center justify-center text-white shrink-0">
                <i data-lucide="circle" class="h-4 w-4" id="sub-sheet-lucide"></i>
            </div>
            <span id="sub-sheet-title" class="text-sm font-bold text-gray-800 dark:text-white flex-1"></span>
            <button id="mobile-sub-close" type="button"
                    class="h-8 w-8 md:h-8 md:w-8 rounded-full bg-gray-100 dark:bg-slate-800 flex items-center justify-center text-gray-500 dark:text-gray-400 touch-action-manipulation">
                <i data-lucide="x" class="h-4 w-4"></i>
            </button>
        </div>

        <div id="sub-sheet-links" class="overflow-y-auto flex-1 py-2"></div>
    </div>
</div>



<?php foreach ($allItems as $item):
    $submenu = $item['submenu'] ?? [];
    if (empty($submenu)) continue;

    $title = (string)($item['title'] ?? '');
    $icon  = (string)($item['icon']  ?? 'circle');

    $subData = [];
    foreach ($submenu as $sub) {
        $subHref   = trim((string)($sub['href'] ?? ''), '/');
        $subActive = $routeMatches($subHref, $currentUri);
        $subData[] = [
            'title'  => (string)($sub['title'] ?? ''),
            'href'   => site_url($subHref),
            'active' => $subActive,
        ];
    }
?>
<script type="application/json" data-mobile-nav-data><?= json_encode([
    'title'   => $title,
    'icon'    => $icon,
    'submenu' => $subData,
], JSON_HEX_TAG) ?></script>
<?php endforeach; ?>

<script>
(function () {
    /* ── elements ── */
    const moreSheet    = document.getElementById('mobile-more-sheet');
    const morePanel    = document.getElementById('mobile-sheet-panel');
    const moreBackdrop = document.getElementById('mobile-sheet-backdrop');
    const subSheet     = document.getElementById('mobile-sub-sheet');
    const subPanel     = document.getElementById('mobile-sub-panel');
    const subBackdrop  = document.getElementById('mobile-sub-backdrop');

    function openSheet(sheet, panel, backdrop) {
        sheet.classList.remove('pointer-events-none');
        backdrop.classList.remove('opacity-0');
        backdrop.classList.add('opacity-100');
        panel.classList.remove('translate-y-full');
        panel.classList.add('translate-y-0');
        document.body.style.overflow = 'hidden';
        if (window.lucide) window.lucide.createIcons();
    }

    function closeSheet(sheet, panel, backdrop, cb) {
        backdrop.classList.remove('opacity-100');
        backdrop.classList.add('opacity-0');
        panel.classList.remove('translate-y-0');
        panel.classList.add('translate-y-full');
        setTimeout(() => {
            sheet.classList.add('pointer-events-none');
            document.body.style.overflow = '';
            if (cb) cb();
        }, 300);
    }

    /* ── "More" button open ── */
    const moreBtn = document.getElementById('mobile-more-btn');
    if (moreBtn) {
        moreBtn.addEventListener('click', () => openSheet(moreSheet, morePanel, moreBackdrop));
    }

    /* ── Close buttons & backdrops ── */
    document.getElementById('mobile-sheet-close')?.addEventListener('click', () =>
        closeSheet(moreSheet, morePanel, moreBackdrop)
    );
    moreBackdrop?.addEventListener('click', () =>
        closeSheet(moreSheet, morePanel, moreBackdrop)
    );
    document.getElementById('mobile-sub-close')?.addEventListener('click', () =>
        closeSheet(subSheet, subPanel, subBackdrop)
    );
    subBackdrop?.addEventListener('click', () =>
        closeSheet(subSheet, subPanel, subBackdrop)
    );

    /* ── Build nav data map from JSON script tags ── */
    const navDataMap = {};
    document.querySelectorAll('script[data-mobile-nav-data]').forEach(el => {
        try {
            const d = JSON.parse(el.textContent);
            if (d.title) navDataMap[d.title] = d;
        } catch (e) {}
    });

    /* ── Open submenu sheet ── */
    function openSubSheet(title) {
        const data = navDataMap[title];
        if (!data) return;

        const iconEl  = document.getElementById('sub-sheet-lucide');
        const titleEl = document.getElementById('sub-sheet-title');
        if (iconEl)  iconEl.setAttribute('data-lucide', data.icon);
        if (titleEl) titleEl.textContent = data.title;

        const linksEl = document.getElementById('sub-sheet-links');
        if (linksEl) {
            linksEl.innerHTML = data.submenu.map(sub => `
                <a href="${sub.href}"
                   class="flex items-center gap-3 px-5 py-3.5 text-sm font-medium transition-colors border-b border-gray-50 last:border-0 dark:border-slate-800
                          ${sub.active
                              ? 'text-blue-600 bg-blue-50 dark:text-blue-400 dark:bg-blue-900/20'
                              : 'text-gray-700 hover:bg-gray-50 dark:text-gray-300 dark:hover:bg-slate-800'}">
                    <span class="w-2 h-2 rounded-full shrink-0 ${sub.active ? 'bg-blue-600 dark:bg-blue-400' : 'bg-gray-200 dark:bg-slate-600'}"></span>
                    <span>${sub.title}</span>
                    ${sub.active ? '<i data-lucide="check" class="h-3.5 w-3.5 ml-auto text-blue-600 dark:text-blue-400"></i>' : ''}
                </a>
            `).join('');
        }

        const moreOpen = !moreSheet.classList.contains('pointer-events-none');
        if (moreOpen) {
            closeSheet(moreSheet, morePanel, moreBackdrop, () => {
                openSheet(subSheet, subPanel, subBackdrop);
                if (window.lucide) window.lucide.createIcons();
            });
        } else {
            openSheet(subSheet, subPanel, subBackdrop);
            if (window.lucide) window.lucide.createIcons();
        }
    }

    /* ── Delegate clicks for [data-mobile-sheet] ── */
    document.addEventListener('click', e => {
        const trigger = e.target.closest('[data-mobile-sheet]');
        if (!trigger) return;
        e.preventDefault();
        openSubSheet(trigger.dataset.mobileSheet);
    });

    /* ── Swipe-down gesture to close ── */
    [
        { panel: morePanel, sheet: moreSheet, backdrop: moreBackdrop },
        { panel: subPanel,  sheet: subSheet,  backdrop: subBackdrop  },
    ].forEach(({ panel, sheet, backdrop }) => {
        let startY = 0;
        panel.addEventListener('touchstart', e => { startY = e.touches[0].clientY; }, { passive: true });
        panel.addEventListener('touchend',   e => {
            if (e.changedTouches[0].clientY - startY > 80) closeSheet(sheet, panel, backdrop);
        }, { passive: true });
    });

    if (window.lucide) window.lucide.createIcons();
})();
</script>