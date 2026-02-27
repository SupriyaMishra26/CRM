<?= $this->extend('layouts/main') ?>
<?= $this->section('content') ?>

<?php
$sidebarItems = is_array($sidebarItems ?? null) ? $sidebarItems : [];
$sidebarStatus = (string) ($sidebarStatus ?? 'all');
$sidebarSort = (string) ($sidebarSort ?? 'name');
$sidebarDir = (string) ($sidebarDir ?? 'asc');
$inventoryEnabled = (bool) ($inventoryEnabled ?? false);
$itemId = (int) ($item['id'] ?? 0);

$statusLabel = 'All Items';
if ($sidebarStatus === 'active') {
  $statusLabel = 'Active Items';
} elseif ($sidebarStatus === 'inactive') {
  $statusLabel = 'Inactive Items';
} elseif ($sidebarStatus === 'sales') {
  $statusLabel = 'Sales';
} elseif ($sidebarStatus === 'purchases') {
  $statusLabel = 'Purchases';
} elseif ($sidebarStatus === 'services') {
  $statusLabel = 'Services';
} elseif ($inventoryEnabled && $sidebarStatus === 'inventory') {
  $statusLabel = 'Inventory Items';
} elseif ($inventoryEnabled && $sidebarStatus === 'non_inventory') {
  $statusLabel = 'Non-Inventory Items';
}

$sortMenu = [
  ['field' => 'name', 'label' => 'Name', 'default_dir' => 'asc'],
  ['field' => 'purchase_rate', 'label' => 'Purchase Rate', 'default_dir' => 'asc'],
  ['field' => 'sales_rate', 'label' => 'Rate', 'default_dir' => 'asc'],
  ['field' => 'updated_at', 'label' => 'Last Modified Time', 'default_dir' => 'desc'],
  ['field' => 'created_at', 'label' => 'Created Time', 'default_dir' => 'desc'],
];

$itemTypeLabel = 'Service';
if (! empty($item['track_inventory'])) {
  $itemTypeLabel = 'Inventory Items';
} elseif (! empty($item['sales_enabled']) && ! empty($item['purchase_enabled'])) {
  $itemTypeLabel = 'Sales and Purchase Items';
} elseif (! empty($item['sales_enabled'])) {
  $itemTypeLabel = 'Sales Items';
} elseif (! empty($item['purchase_enabled'])) {
  $itemTypeLabel = 'Purchase Items';
} elseif (($item['type'] ?? 'goods') === 'goods') {
  $itemTypeLabel = 'Goods';
}
$inventoryValuationMethodRaw = strtolower((string) ($item['inventory_valuation_method'] ?? 'wac'));
if (! in_array($inventoryValuationMethodRaw, ['wac', 'fifo'], true)) {
  $inventoryValuationMethodRaw = 'wac';
}
$inventoryValuationMethodLabelMap = [
  'wac' => 'WAC (Weighted Average Costing)',
  'fifo' => 'FIFO (First In First Out)',
];
$inventoryValuationMethodLabel = $inventoryValuationMethodLabelMap[$inventoryValuationMethodRaw] ?? 'WAC (Weighted Average Costing)';

$request = service('request');
$selectedIdsInput = $request->getGet('selected_ids');
$selectedSidebarMap = [];
$selectedTokens = [];
if (is_array($selectedIdsInput)) {
  foreach ($selectedIdsInput as $rawToken) {
    $parts = preg_split('/\s*,\s*/', (string) $rawToken) ?: [];
    foreach ($parts as $part) {
      $selectedTokens[] = $part;
    }
  }
} else {
  $selectedTokens = preg_split('/\s*,\s*/', (string) $selectedIdsInput) ?: [];
}
foreach ($selectedTokens as $token) {
  $id = (int) $token;
  if ($id > 0) {
    $selectedSidebarMap[$id] = true;
  }
}
$selectedSidebarIds = array_map('intval', array_keys($selectedSidebarMap));
$selectedSidebarCsv = implode(',', $selectedSidebarIds);

$listParams = [
  'status' => $sidebarStatus,
  'sort' => $sidebarSort,
  'dir' => $sidebarDir,
];
$detailParams = $listParams;
if ($selectedSidebarCsv !== '') {
  $detailParams['selected_ids'] = $selectedSidebarCsv;
}
$listQuery = http_build_query($listParams);
$backToListUrl = site_url('inventory/items') . ($listQuery !== '' ? '?' . $listQuery : '');
$showBaseUrl = site_url('inventory/items/' . $itemId);

$buildShowUrl = static function (array $override = []) use ($showBaseUrl, $detailParams): string {
  $params = $detailParams;
  foreach ($override as $key => $value) {
    if ($value === null || $value === '') {
      unset($params[$key]);
      continue;
    }
    $params[$key] = $value;
  }

  $query = http_build_query($params);
  return $showBaseUrl . ($query !== '' ? '?' . $query : '');
};

$buildItemUrl = static function (int $targetItemId, array $override = []) use ($detailParams): string {
  $params = $detailParams;
  foreach ($override as $key => $value) {
    if ($value === null || $value === '') {
      unset($params[$key]);
      continue;
    }
    $params[$key] = $value;
  }

  $query = http_build_query($params);
  $url = site_url('inventory/items/' . $targetItemId);
  return $url . ($query !== '' ? '?' . $query : '');
};

$sortUrl = static function (string $field, string $defaultDir) use ($buildShowUrl, $sidebarSort, $sidebarDir): string {
  $nextDir = $defaultDir;
  if ($sidebarSort === $field) {
    $nextDir = $sidebarDir === 'asc' ? 'desc' : 'asc';
  }

  return $buildShowUrl([
    'sort' => $field,
    'dir' => $nextDir,
  ]);
};

$currentViewExportUrl = site_url('inventory/reports/items/download') . '?' . http_build_query([
  'scope' => 'current',
  'status' => $sidebarStatus,
  'sort' => $sidebarSort,
  'dir' => $sidebarDir,
  'file_format' => 'csv',
]);
$allItemsExportUrl = site_url('inventory/reports/items/download') . '?' . http_build_query([
  'scope' => 'all',
  'file_format' => 'csv',
]);

$reportingTags = trim((string) ($item['reporting_tags'] ?? ''));
$taxPreferenceValue = strtolower(trim((string) ($item['tax_preference'] ?? '')));
if ($taxPreferenceValue === '') {
  $taxPreferenceValue = ! empty($item['is_taxable']) ? 'taxable' : 'non_taxable';
}
$taxPreferenceLabels = [
  'taxable' => 'Taxable',
  'non_taxable' => 'Non-Taxable',
  'out_of_scope' => 'Out of Scope',
  'non_gst_supply' => 'Non-GST Supply',
];
$taxableLabel = $taxPreferenceLabels[$taxPreferenceValue] ?? 'Taxable';
$hsnOrSacLabel = (($item['type'] ?? 'goods') === 'service') ? 'SAC Code' : 'HSN Code';
$hsnOrSacValue = trim((string) ($item['hsn_or_sac'] ?? ''));
$taxRateDisplay = static function ($rateValue, string $prefix): string {
  if ($rateValue === null || $rateValue === '') {
    return '-';
  }

  $normalized = rtrim(rtrim(number_format((float) $rateValue, 2, '.', ''), '0'), '.');
  if ($normalized === '') {
    $normalized = '0';
  }

  return $prefix . $normalized . ' [' . $normalized . '%]';
};
$intraTaxDisplay = $taxRateDisplay($item['tax_rate_intra'] ?? null, 'GST');
$interTaxDisplay = $taxRateDisplay($item['tax_rate_inter'] ?? null, 'IGST');
$isInventoryItem = ! empty($item['track_inventory']);
$openingStock = (float) ($item['opening_stock'] ?? 0);
$openingStockRate = (float) ($item['opening_stock_rate'] ?? 0);
$stockOnHand = (float) ($current_stock ?? 0);
$committedStock = 0.0;
$availableForSale = $stockOnHand - $committedStock;
$itemPreferences = is_array($itemPreferences ?? null) ? $itemPreferences : [];
$notifyOnReorderEnabled = ! empty($itemPreferences['notify_on_reorder']);
$overviewGridClass = $isInventoryItem
  ? 'grid grid-cols-1 xl:grid-cols-[minmax(0,1fr)_380px] gap-6'
  : 'grid grid-cols-1 gap-6';
$adjustmentAccounts = is_array($adjustmentAccounts ?? null) ? $adjustmentAccounts : [];
$adjustmentReasons = is_array($adjustmentReasons ?? null) ? $adjustmentReasons : [];
$currentCostPrice = (float) ($item['purchase_rate'] ?? $item['opening_stock_rate'] ?? 0);
$currentStockValue = $stockOnHand * $currentCostPrice;
$adjustmentType = old('adjustment_type', 'quantity');
$adjustmentType = in_array($adjustmentType, ['quantity', 'value'], true) ? $adjustmentType : 'quantity';
$adjustmentDate = old('adjustment_date', date('Y-m-d'));
$adjustmentAccount = old('adjustment_account', 'Transportation Expense');
$hasAdjustmentAccount = false;
foreach ($adjustmentAccounts as $groupAccounts) {
  if (in_array($adjustmentAccount, (array) $groupAccounts, true)) {
    $hasAdjustmentAccount = true;
    break;
  }
}
if (! $hasAdjustmentAccount) {
  foreach ($adjustmentAccounts as $groupAccounts) {
    if ($groupAccounts !== []) {
      $adjustmentAccount = (string) $groupAccounts[0];
      break;
    }
  }
}
$adjustmentReason = old('reason', '');
$adjustmentReferenceNumber = old('reference_number', '');
$adjustmentDescription = old('description', '');
$newQuantityOnHandInput = old('new_quantity_on_hand', '');
$quantityAdjustedInput = old('quantity_adjusted', '');
$costPriceInput = old('cost_price', $currentCostPrice > 0 ? number_format($currentCostPrice, 2, '.', '') : '');
$changedValueInput = old('changed_value', '');
$adjustedValueInput = old('adjusted_value', '');
$adjustmentErrors = session('adjustment_errors');
if (! is_array($adjustmentErrors)) {
  $adjustmentErrors = [];
}
if ($adjustmentErrors === [] && old('adjustment_type') && session('adjustment_error')) {
  $adjustmentErrors = [(string) session('adjustment_error')];
}

$associatedSalesPriceLists = is_array($associatedSalesPriceLists ?? null) ? $associatedSalesPriceLists : [];
$associatedPurchasePriceLists = is_array($associatedPurchasePriceLists ?? null) ? $associatedPurchasePriceLists : [];
$availableAssociatePriceLists = is_array($availableAssociatePriceLists ?? null) ? $availableAssociatePriceLists : [];
$priceListsFeatureEnabled = ! empty($priceListsFeatureEnabled);
$priceListsFeatureAvailable = ! empty($priceListsFeatureAvailable);
$createSalesPriceListUrl = site_url('inventory/price-lists/new?type=sales');
$createPurchasePriceListUrl = site_url('inventory/price-lists/new?type=purchases');
$initialAssociatedTab = strtolower((string) $request->getGet('apl_tab'));
if (! in_array($initialAssociatedTab, ['sales', 'purchases'], true)) {
  $initialAssociatedTab = $associatedSalesPriceLists === [] && $associatedPurchasePriceLists !== []
    ? 'purchases'
    : 'sales';
}
?>

<div class="w-full space-y-3">
  <div id="item_detail_toast_container" class="fixed top-4 right-4 z-[80] flex flex-col gap-2 pointer-events-none"></div>
  <?php if (session('success')): ?>
    <div class="rounded-md border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-700">
      <?= esc(session('success')) ?>
    </div>
  <?php endif; ?>
  <?php if (session('error')): ?>
    <div class="rounded-md border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700">
      <?= esc(session('error')) ?>
    </div>
  <?php endif; ?>
  <?php if (session('adjustment_error') && $adjustmentErrors === [] && ! old('adjustment_type')): ?>
    <div class="rounded-md border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-700">
      <?= esc(session('adjustment_error')) ?>
    </div>
  <?php endif; ?>
  <?php if (session('opening_stock_error')): ?>
    <div class="rounded-md border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-700">
      <?= esc(session('opening_stock_error')) ?>
    </div>
  <?php endif; ?>

  <div class="bg-white border border-gray-200 rounded-xl shadow-sm overflow-hidden">
    <div class="grid grid-cols-1 xl:grid-cols-[300px_minmax(0,1fr)] min-h-[78vh]">
      <aside class="border-r border-gray-200 min-w-0">
        <div class="h-14 px-3 border-b border-gray-200 flex items-center justify-between">
          <div id="detail_status_menu" class="relative">
            <button id="detail_status_btn" type="button" class="text-2xl leading-none font-medium text-gray-900 inline-flex items-center gap-1">
              <?= esc($statusLabel) ?>
              <i data-lucide="chevron-down" class="w-4 h-4 text-blue-600"></i>
            </button>
            <div id="detail_status_dropdown" class="hidden absolute left-0 top-full mt-2 w-48 bg-white border border-gray-200 rounded-md shadow-lg py-1 z-30 text-xs">
              <a href="<?= esc($buildShowUrl(['status' => 'all'])) ?>" class="block px-3 py-2 <?= $sidebarStatus === 'all' ? 'text-blue-700 bg-blue-50 font-medium' : 'text-gray-700 hover:bg-gray-50' ?>">All Items</a>
              <a href="<?= esc($buildShowUrl(['status' => 'active'])) ?>" class="block px-3 py-2 <?= $sidebarStatus === 'active' ? 'text-blue-700 bg-blue-50 font-medium' : 'text-gray-700 hover:bg-gray-50' ?>">Active Items</a>
              <a href="<?= esc($buildShowUrl(['status' => 'inactive'])) ?>" class="block px-3 py-2 <?= $sidebarStatus === 'inactive' ? 'text-blue-700 bg-blue-50 font-medium' : 'text-gray-700 hover:bg-gray-50' ?>">Inactive Items</a>
              <a href="<?= esc($buildShowUrl(['status' => 'sales'])) ?>" class="block px-3 py-2 <?= $sidebarStatus === 'sales' ? 'text-blue-700 bg-blue-50 font-medium' : 'text-gray-700 hover:bg-gray-50' ?>">Sales</a>
              <a href="<?= esc($buildShowUrl(['status' => 'purchases'])) ?>" class="block px-3 py-2 <?= $sidebarStatus === 'purchases' ? 'text-blue-700 bg-blue-50 font-medium' : 'text-gray-700 hover:bg-gray-50' ?>">Purchases</a>
              <a href="<?= esc($buildShowUrl(['status' => 'services'])) ?>" class="block px-3 py-2 <?= $sidebarStatus === 'services' ? 'text-blue-700 bg-blue-50 font-medium' : 'text-gray-700 hover:bg-gray-50' ?>">Services</a>
              <?php if ($inventoryEnabled): ?>
                <a href="<?= esc($buildShowUrl(['status' => 'inventory'])) ?>" class="block px-3 py-2 <?= $sidebarStatus === 'inventory' ? 'text-blue-700 bg-blue-50 font-medium' : 'text-gray-700 hover:bg-gray-50' ?>">Inventory Items</a>
                <a href="<?= esc($buildShowUrl(['status' => 'non_inventory'])) ?>" class="block px-3 py-2 <?= $sidebarStatus === 'non_inventory' ? 'text-blue-700 bg-blue-50 font-medium' : 'text-gray-700 hover:bg-gray-50' ?>">Non-Inventory Items</a>
              <?php endif; ?>
            </div>
          </div>

          <div class="flex items-center gap-2">
            <a href="<?= site_url('inventory/items/new') ?>" class="h-8 w-8 rounded-md bg-blue-600 text-white inline-flex items-center justify-center hover:bg-blue-700" title="New Item">
              <i data-lucide="plus" class="w-4 h-4"></i>
            </a>

            <div id="detail_sidebar_more_menu" class="relative">
              <button type="button" id="detail_sidebar_more_btn" class="h-8 w-8 rounded-md border border-gray-200 text-gray-600 hover:bg-gray-50 inline-flex items-center justify-center" title="More">
                <i data-lucide="ellipsis" class="w-4 h-4"></i>
              </button>

              <div id="detail_sidebar_more_dropdown" class="hidden absolute right-0 top-full mt-2 w-56 bg-white border border-gray-200 rounded-lg shadow-lg py-1 z-30 text-sm">
                <button type="button" id="detail_sort_toggle" class="w-full px-3 py-2 text-left text-gray-700 hover:bg-gray-50 inline-flex items-center justify-between">
                  <span class="inline-flex items-center gap-2">
                    <i data-lucide="arrow-up-down" class="w-4 h-4 text-blue-600"></i>
                    Sort by
                  </span>
                  <i id="detail_sort_chevron" data-lucide="chevron-right" class="w-4 h-4 text-gray-400 transition-transform"></i>
                </button>
                <div id="detail_sort_submenu" class="hidden border-t border-gray-100 border-b border-gray-100 py-1">
                  <?php foreach ($sortMenu as $entry): ?>
                    <?php
                    $field = (string) $entry['field'];
                    $active = $sidebarSort === $field;
                    $activeArrow = $sidebarDir === 'asc' ? 'arrow-up' : 'arrow-down';
                    ?>
                    <a href="<?= esc($sortUrl($field, (string) $entry['default_dir'])) ?>" class="px-3 py-1.5 text-xs inline-flex items-center justify-between w-full <?= $active ? 'bg-blue-500 text-white font-medium' : 'text-gray-700 hover:bg-gray-50' ?>">
                      <span><?= esc((string) $entry['label']) ?></span>
                      <?php if ($active): ?><i data-lucide="<?= esc($activeArrow) ?>" class="w-3.5 h-3.5"></i><?php endif; ?>
                    </a>
                  <?php endforeach; ?>
                </div>

                <a href="<?= site_url('inventory/items/import') ?>" class="px-3 py-2 text-gray-700 hover:bg-gray-50 inline-flex items-center gap-2 w-full">
                  <i data-lucide="download" class="w-4 h-4 text-blue-600"></i>
                  Import Items
                </a>

                <button type="button" id="detail_export_toggle" class="w-full px-3 py-2 text-left text-gray-700 hover:bg-gray-50 inline-flex items-center justify-between">
                  <span class="inline-flex items-center gap-2">
                    <i data-lucide="upload" class="w-4 h-4 text-blue-600"></i>
                    Export
                  </span>
                  <i id="detail_export_chevron" data-lucide="chevron-right" class="w-4 h-4 text-gray-400 transition-transform"></i>
                </button>
                <div id="detail_export_submenu" class="hidden border-t border-gray-100 border-b border-gray-100 py-1">
                  <a href="<?= esc($allItemsExportUrl) ?>" class="block w-full text-left px-3 py-1.5 text-xs text-gray-700 hover:bg-gray-50">Export Items</a>
                  <a href="<?= esc($currentViewExportUrl) ?>" class="block w-full text-left px-3 py-1.5 text-xs text-gray-700 hover:bg-gray-50">Export Current View</a>
                </div>

                <a href="<?= site_url('inventory/items/preferences') ?>" class="px-3 py-2 text-gray-700 hover:bg-gray-50 inline-flex items-center gap-2 w-full">
                  <i data-lucide="settings" class="w-4 h-4 text-blue-600"></i>
                  Preferences
                </a>
                <a href="<?= esc($buildShowUrl()) ?>" class="px-3 py-2 text-gray-700 hover:bg-gray-50 inline-flex items-center gap-2 w-full">
                  <i data-lucide="refresh-cw" class="w-4 h-4 text-blue-600"></i>
                  Refresh List
                </a>
              </div>
            </div>
          </div>
        </div>

        <form id="sidebar_bulk_action_form" action="<?= site_url('inventory/items/bulk-action') ?>" method="post">
          <?= csrf_field() ?>
          <input type="hidden" name="bulk_action" id="sidebar_bulk_action_input" value="">

          <div id="sidebar_bulk_bar" class="hidden border-b border-gray-200 bg-slate-50/80 px-3 py-2">
            <div class="flex items-center justify-between gap-1">
              <div class="flex items-center gap-1 min-w-0">
                <select id="sidebar_bulk_action_select" class="h-8 w-36 rounded-md border border-gray-300 bg-white px-2 text-xs text-gray-700">
                  <option value="">Bulk Actions</option>
                  <option value="mark_active">Mark as Active</option>
                  <option value="mark_inactive">Mark as Inactive</option>
                  <option value="delete">Delete</option>
                </select>
              </div>
              <div class="flex items-center gap-1 text-xs text-gray-700 shrink-0">
                <span id="sidebar_selected_count_badge" class="h-6 min-w-6 px-1.5 rounded-full bg-blue-100 text-blue-700 inline-flex items-center justify-center font-semibold">0</span>
                <span>Selected</span>
                <button type="button" id="sidebar_clear_selection" class="inline-flex items-center justify-center h-7 w-7 rounded text-red-500 hover:bg-red-50" title="Clear selection">
                  <i data-lucide="x" class="w-4 h-4"></i>
                </button>
              </div>
            </div>
          </div>

          <div id="sidebar_item_list" class="max-h-[calc(78vh-56px)] overflow-y-auto">
            <?php if ($sidebarItems !== []): ?>
              <?php foreach ($sidebarItems as $sidebarItem): ?>
                <?php
                $sidebarItemId = (int) ($sidebarItem['id'] ?? 0);
                $isCurrent = $sidebarItemId === $itemId;
                $isInactive = (int) ($sidebarItem['is_active'] ?? 1) === 0;
                $isSelected = isset($selectedSidebarMap[$sidebarItemId]);
                ?>
                <div
                  class="js-sidebar-item-row border-b border-gray-100 cursor-pointer <?= $isSelected ? 'bg-blue-50/60' : ($isCurrent ? 'bg-slate-100' : 'hover:bg-gray-50') ?>"
                  data-item-id="<?= $sidebarItemId ?>"
                  data-item-url="<?= esc($buildItemUrl($sidebarItemId)) ?>"
                  data-current="<?= $isCurrent ? '1' : '0' ?>"
                  data-is-active="<?= $isInactive ? '0' : '1' ?>"
                  tabindex="0"
                >
                  <div class="px-3 py-3 flex items-center justify-between gap-3">
                    <div class="flex items-center gap-2 min-w-0">
                      <input
                        type="checkbox"
                        class="js-sidebar-item-check rounded border-gray-300"
                        name="selected_ids[]"
                        value="<?= $sidebarItemId ?>"
                        <?= $isSelected ? 'checked' : '' ?>
                      >
                      <span class="js-sidebar-item-name truncate text-sm <?= $isInactive ? 'text-gray-400 line-through' : 'text-gray-800' ?>"><?= esc((string) ($sidebarItem['name'] ?? '-')) ?></span>
                    </div>
                    <span class="js-sidebar-item-rate shrink-0 text-sm <?= $isInactive ? 'text-gray-400' : 'text-gray-800' ?>">Rs <?= number_format((float) ($sidebarItem['sales_rate'] ?? 0), 2) ?></span>
                  </div>
                </div>
              <?php endforeach; ?>
            <?php else: ?>
              <div class="px-4 py-6 text-sm text-gray-400">No items found.</div>
            <?php endif; ?>
          </div>
        </form>
      </aside>

      <section class="min-w-0 flex flex-col">
        <div class="h-14 px-4 border-b border-gray-200 flex items-center justify-between gap-3">
          <div class="min-w-0 flex items-center gap-3">
            <?php if (! empty($item['image_path'])): ?>
              <img src="<?= base_url($item['image_path']) ?>" alt="<?= esc($item['name']) ?>" class="h-8 w-8 rounded-md object-cover border border-gray-200">
            <?php endif; ?>
            <h1 class="text-2xl leading-none font-medium text-gray-900 truncate"><?= esc((string) ($item['name'] ?? 'Item')) ?></h1>
          </div>

          <div class="flex items-center gap-2">
            <a href="<?= site_url('inventory/items/' . $itemId . '/edit') ?>" class="h-8 w-8 rounded-md border border-gray-200 text-gray-700 hover:bg-gray-50 inline-flex items-center justify-center" title="Edit">
              <i data-lucide="pencil" class="w-4 h-4"></i>
            </a>
            <?php if ($isInventoryItem): ?>
              <button type="button" id="adjust_stock_btn" class="h-8 px-3 text-sm rounded-md bg-blue-600 text-white hover:bg-blue-700 inline-flex items-center">
                Adjust Stock
              </button>
            <?php endif; ?>

            <div id="item_detail_more_menu" class="relative">
              <button type="button" id="item_detail_more_btn" class="h-8 px-3 text-sm rounded-md border border-gray-200 text-gray-700 hover:bg-gray-50 inline-flex items-center gap-1">
                More
                <i data-lucide="chevron-down" class="w-3.5 h-3.5"></i>
              </button>

              <div id="item_detail_more_dropdown" class="hidden absolute right-0 top-full mt-2 w-44 bg-white border border-gray-200 rounded-lg shadow-lg z-30 py-1 text-sm">
                <form action="<?= site_url('inventory/items/' . $itemId . '/clone') ?>" method="post">
                  <?= csrf_field() ?>
                  <button type="submit" class="w-full px-3 py-2 text-left text-gray-700 hover:bg-gray-50">Clone Item</button>
                </form>

                <form action="<?= site_url('inventory/items/' . $itemId . '/set-active') ?>" method="post">
                  <?= csrf_field() ?>
                  <input type="hidden" name="is_active" value="<?= (int) ($item['is_active'] ?? 1) === 1 ? '0' : '1' ?>">
                  <button type="submit" class="w-full px-3 py-2 text-left text-gray-700 hover:bg-gray-50">
                    <?= (int) ($item['is_active'] ?? 1) === 1 ? 'Mark as Inactive' : 'Mark as Active' ?>
                  </button>
                </form>

                <form action="<?= site_url('inventory/items/' . $itemId . '/delete') ?>" method="post">
                  <?= csrf_field() ?>
                  <button type="submit" onclick="return confirm('Delete this item?')" class="w-full px-3 py-2 text-left text-red-600 hover:bg-red-50">Delete</button>
                </form>
              </div>
            </div>

            <a href="<?= esc($backToListUrl) ?>" class="h-8 w-8 rounded-md text-gray-500 hover:text-red-600 hover:bg-gray-100 inline-flex items-center justify-center" title="Close">
              <i data-lucide="x" class="w-4 h-4"></i>
            </a>
          </div>
        </div>

        <div class="border-b border-gray-200 px-4">
          <div class="h-11 inline-flex items-center border-b-2 border-blue-600 text-blue-700 text-sm font-medium">Overview</div>
        </div>

        <div class="p-4">
          <section class="space-y-6 text-sm">
            <div class="<?= esc($overviewGridClass) ?>">
              <div class="space-y-6">
                <div>
                  <h2 class="text-base font-semibold text-gray-900">General</h2>
                  <dl class="mt-3 grid grid-cols-[150px_1fr] gap-y-2.5">
                    <dt class="text-gray-500">Item Type</dt>
                    <dd class="text-gray-900"><?= esc($itemTypeLabel) ?></dd>

                    <dt class="text-gray-500">Unit</dt>
                    <dd class="text-gray-900"><?= esc((string) ($item['unit'] ?? '-')) ?></dd>

                    <dt class="text-gray-500">Created Source</dt>
                    <dd class="text-gray-900">User</dd>

                    <dt class="text-gray-500">Tax Preference</dt>
                    <dd class="text-gray-900"><?= esc($taxableLabel) ?></dd>

                    <dt class="text-gray-500"><?= esc($hsnOrSacLabel) ?></dt>
                    <dd class="text-gray-900"><?= $hsnOrSacValue !== '' ? esc($hsnOrSacValue) : '-' ?></dd>

                    <?php if (! empty($item['track_inventory'])): ?>
                      <dt class="text-gray-500">Inventory Account</dt>
                      <dd class="text-gray-900"><?= esc((string) ($item['inventory_account'] ?? 'inventory_asset')) ?></dd>

                      <dt class="text-gray-500">Inventory Valuation Method</dt>
                      <dd class="text-gray-900"><?= esc($inventoryValuationMethodLabel) ?></dd>
                    <?php endif; ?>
                  </dl>
                </div>

                <div>
                  <h2 class="text-base font-semibold text-gray-900">Default Tax Rates</h2>
                  <dl class="mt-3 grid grid-cols-[150px_1fr] gap-y-2.5">
                    <dt class="text-gray-500">Intra State Tax</dt>
                    <dd class="text-gray-900"><?= esc($intraTaxDisplay) ?></dd>

                    <dt class="text-gray-500">Inter State Tax</dt>
                    <dd class="text-gray-900"><?= esc($interTaxDisplay) ?></dd>
                  </dl>
                </div>

                <div>
                  <h2 class="text-base font-semibold text-gray-900">Purchase Information</h2>
                  <dl class="mt-3 grid grid-cols-[150px_1fr] gap-y-2.5">
                    <dt class="text-gray-500">Cost Price</dt>
                    <dd class="text-gray-900">Rs <?= number_format((float) ($item['purchase_rate'] ?? 0), 2) ?></dd>

                    <dt class="text-gray-500">Purchase Account</dt>
                    <dd class="text-gray-900"><?= esc((string) ($item['purchase_account'] ?? '-')) ?></dd>

                    <dt class="text-gray-500">Preferred Vendor</dt>
                    <dd class="text-gray-900"><?= esc((string) ($item['preferred_vendor'] ?? '-')) ?></dd>
                  </dl>
                </div>

                <div>
                  <h2 class="text-base font-semibold text-gray-900">Sales Information</h2>
                  <dl class="mt-3 grid grid-cols-[150px_1fr] gap-y-2.5">
                    <dt class="text-gray-500">Selling Price</dt>
                    <dd class="text-gray-900">Rs <?= number_format((float) ($item['sales_rate'] ?? 0), 2) ?></dd>

                    <dt class="text-gray-500">Sales Account</dt>
                    <dd class="text-gray-900"><?= esc((string) ($item['sales_account'] ?? '-')) ?></dd>
                  </dl>
                </div>

                <div>
                  <h2 class="text-base font-semibold text-gray-900">Reporting Tags</h2>
                  <?php if ($reportingTags !== ''): ?>
                    <p class="mt-3 text-gray-900"><?= esc($reportingTags) ?></p>
                  <?php else: ?>
                    <p class="mt-3 text-gray-500">No reporting tag has been associated with this item.</p>
                  <?php endif; ?>
                </div>

                <div class="rounded-lg border border-gray-200">
                  <button
                    type="button"
                    id="associated_price_lists_toggle_btn"
                    class="w-full px-4 py-3 text-left flex items-center justify-between gap-2"
                  >
                    <span class="text-sm font-semibold text-blue-700">Associated Price Lists</span>
                    <i id="associated_price_lists_toggle_icon" data-lucide="chevron-down" class="w-4 h-4 text-blue-700"></i>
                  </button>

                  <div id="associated_price_lists_body" class="border-t border-gray-200 px-4 py-3 space-y-3">
                    <?php if (! $priceListsFeatureAvailable): ?>
                      <div class="rounded-md border border-amber-200 bg-amber-50 px-3 py-2 text-sm text-amber-800">
                        Price List tables are missing. Run the latest inventory migrations to enable this section.
                      </div>
                    <?php elseif (! $priceListsFeatureEnabled): ?>
                      <div class="rounded-md border border-amber-200 bg-amber-50 px-3 py-2 text-sm text-amber-800">
                        Enable Price Lists in
                        <a href="<?= site_url('inventory/items/preferences') ?>" class="text-blue-700 hover:underline">Item Preferences</a>
                        to associate price lists with this item.
                      </div>
                    <?php else: ?>
                      <div class="flex items-center justify-end gap-2">
                        <div class="inline-flex rounded-md border border-blue-600 text-xs overflow-hidden">
                          <button
                            type="button"
                            id="associated_price_lists_sales_tab"
                            class="h-7 px-3 font-medium"
                          >
                            Sales
                          </button>
                          <button
                            type="button"
                            id="associated_price_lists_purchases_tab"
                            class="h-7 px-3 font-medium"
                          >
                            Purchase
                          </button>
                        </div>
                      </div>

                      <div id="associated_price_lists_sales_panel" class="overflow-x-auto">
                        <table class="min-w-full text-xs border border-gray-200">
                          <thead class="bg-gray-50 text-gray-500 uppercase tracking-wide">
                            <tr>
                              <th class="px-3 py-2 text-left font-semibold">Name</th>
                              <th class="px-3 py-2 text-left font-semibold">Price</th>
                              <th class="px-3 py-2 text-left font-semibold">Discount</th>
                            </tr>
                          </thead>
                          <tbody>
                            <?php if ($associatedSalesPriceLists !== []): ?>
                              <?php foreach ($associatedSalesPriceLists as $priceList): ?>
                                <tr class="border-t border-gray-200">
                                  <td class="px-3 py-2 text-gray-900"><?= esc((string) ($priceList['name'] ?? '-')) ?></td>
                                  <td class="px-3 py-2 text-gray-900"><?= esc((string) ($priceList['price_formatted'] ?? 'Rs 0.00')) ?></td>
                                  <td class="px-3 py-2 text-gray-700"><?= esc((string) ($priceList['discount'] ?? '-')) ?></td>
                                </tr>
                              <?php endforeach; ?>
                            <?php else: ?>
                              <tr class="border-t border-gray-200">
                                <td colspan="3" class="px-3 py-4 text-center text-gray-500">
                                  The sales price lists associated with this item will be displayed here.
                                  <a href="<?= esc($createSalesPriceListUrl) ?>" class="text-blue-700 hover:underline">Create Price List</a>
                                </td>
                              </tr>
                            <?php endif; ?>
                          </tbody>
                        </table>
                      </div>

                      <div id="associated_price_lists_purchases_panel" class="hidden overflow-x-auto">
                        <table class="min-w-full text-xs border border-gray-200">
                          <thead class="bg-gray-50 text-gray-500 uppercase tracking-wide">
                            <tr>
                              <th class="px-3 py-2 text-left font-semibold">Name</th>
                              <th class="px-3 py-2 text-left font-semibold">Price</th>
                            </tr>
                          </thead>
                          <tbody>
                            <?php if ($associatedPurchasePriceLists !== []): ?>
                              <?php foreach ($associatedPurchasePriceLists as $priceList): ?>
                                <tr class="border-t border-gray-200">
                                  <td class="px-3 py-2 text-gray-900"><?= esc((string) ($priceList['name'] ?? '-')) ?></td>
                                  <td class="px-3 py-2 text-gray-900"><?= esc((string) ($priceList['price_formatted'] ?? 'Rs 0.00')) ?></td>
                                </tr>
                              <?php endforeach; ?>
                            <?php else: ?>
                              <tr class="border-t border-gray-200">
                                <td colspan="2" class="px-3 py-4 text-center text-gray-500">
                                  The purchase price lists associated with this item will be displayed here.
                                  <a href="<?= esc($createPurchasePriceListUrl) ?>" class="text-blue-700 hover:underline">Create Price List</a>
                                </td>
                              </tr>
                            <?php endif; ?>
                          </tbody>
                        </table>
                      </div>

                      <button
                        type="button"
                        id="open_associate_price_list_modal"
                        class="text-sm text-blue-700 hover:text-blue-800 inline-flex items-center gap-1"
                      >
                        <i data-lucide="plus-circle" class="w-4 h-4"></i>
                        Associate Price List
                      </button>
                    <?php endif; ?>
                  </div>
                </div>
              </div>

              <?php if ($isInventoryItem): ?>
                <div class="space-y-4">
                  <div class="rounded-lg border border-gray-200 bg-gray-50 p-4 space-y-4">
                    <div class="flex items-start justify-between gap-3">
                      <div>
                        <p class="text-gray-700 text-sm">Opening Stock</p>
                        <p class="text-xl leading-none font-semibold text-gray-900 mt-1"><?= number_format($openingStock, 2) ?></p>
                      </div>
                      <button type="button" id="open_opening_stock_modal" class="text-blue-600 hover:text-blue-700 text-sm inline-flex items-center gap-1">
                        <i data-lucide="pencil" class="w-4 h-4"></i>
                        Edit
                      </button>
                    </div>

                    <div>
                      <p class="text-gray-700 text-sm">Stock on Hand</p>
                      <p class="text-xl leading-none font-semibold text-gray-900 mt-1"><?= number_format($stockOnHand, 2) ?></p>
                    </div>

                    <div>
                      <p class="text-gray-700 text-sm">Committed Stock</p>
                      <p class="text-xl leading-none font-semibold text-gray-900 mt-1"><?= number_format($committedStock, 2) ?></p>
                    </div>

                    <div>
                      <p class="text-gray-700 text-sm">Available for Sale</p>
                      <p class="text-xl leading-none font-semibold text-gray-900 mt-1"><?= number_format($availableForSale, 2) ?></p>
                    </div>

                    <div class="grid grid-cols-2 gap-2 pt-1">
                      <div class="rounded-md border border-gray-200 bg-white p-3">
                        <p class="text-2xl leading-none text-gray-900">0</p>
                        <p class="text-xs text-gray-500 mt-1">Qty</p>
                        <p class="text-sm text-gray-700">To be Invoiced</p>
                      </div>
                      <div class="rounded-md border border-gray-200 bg-white p-3">
                        <p class="text-2xl leading-none text-gray-900">0</p>
                        <p class="text-xs text-gray-500 mt-1">Qty</p>
                        <p class="text-sm text-gray-700">To be Billed</p>
                      </div>
                    </div>

                    <div class="pt-2 border-t border-gray-200">
                      <p class="text-gray-700 text-sm">Reorder Point</p>
                      <?php if ($notifyOnReorderEnabled): ?>
                        <p class="text-sm text-gray-900 mt-1">
                          <?= ($item['reorder_point'] ?? null) !== null ? esc((string) $item['reorder_point']) : '-' ?>
                        </p>
                      <?php else: ?>
                        <div class="mt-2 rounded-md border border-amber-200 bg-amber-50 px-3 py-2 text-sm text-amber-800">
                          You have to enable reorder notification before setting reorder point for items.
                          <a href="<?= site_url('inventory/items/preferences') ?>" class="text-blue-700 hover:underline">Click here</a>
                        </div>
                      <?php endif; ?>
                    </div>
                  </div>
                </div>
              <?php endif; ?>
            </div>
          </section>
        </div>
      </section>
    </div>
  </div>
</div>

<?php if ($priceListsFeatureAvailable && $priceListsFeatureEnabled): ?>
  <div id="associate_price_list_modal" class="hidden fixed inset-0 z-[55]">
    <div class="absolute inset-0 bg-black/45"></div>
    <div class="relative h-full w-full flex items-center justify-center p-4">
      <div class="w-full max-w-2xl bg-white rounded-xl border border-gray-200 shadow-xl overflow-hidden">
        <div class="px-4 py-3 border-b border-gray-200 flex items-center justify-between">
          <h3 class="text-xl font-medium text-gray-900">Associate Price List</h3>
          <button type="button" id="associate_price_list_close" class="h-7 w-7 rounded-md text-gray-400 hover:text-red-600 hover:bg-gray-100 inline-flex items-center justify-center">
            <i data-lucide="x" class="w-4 h-4"></i>
          </button>
        </div>
        <form action="<?= site_url('inventory/items/' . $itemId . '/associate-price-list') ?>" method="post">
          <?= csrf_field() ?>
          <div class="px-4 py-5 grid grid-cols-1 md:grid-cols-[180px,1fr] gap-3 items-center">
            <label for="associate_price_list_select" class="text-sm text-gray-700">Select Price List</label>
            <select id="associate_price_list_select" name="price_list_id" class="w-full h-10 px-3 text-sm rounded-md border border-gray-300">
              <option value="">Select a Price List</option>
              <?php foreach ($availableAssociatePriceLists as $option): ?>
                <option
                  value="<?= (int) ($option['id'] ?? 0) ?>"
                  data-type="<?= esc((string) ($option['type'] ?? 'sales')) ?>"
                >
                  <?= esc((string) ($option['label'] ?? ($option['name'] ?? 'Price List'))) ?>
                </option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="px-4 pb-4">
            <p id="associate_price_list_empty_hint" class="hidden text-xs text-amber-700">
              No unassociated price list found for this tab. Create one and try again.
            </p>
          </div>
          <div class="px-4 py-3 border-t border-gray-200 flex items-center gap-2">
            <button type="submit" id="associate_price_list_submit" class="h-9 px-4 text-sm rounded-md bg-blue-600 text-white hover:bg-blue-700">Save</button>
            <button type="button" id="associate_price_list_cancel" class="h-9 px-4 text-sm rounded-md border border-gray-300 text-gray-700 hover:bg-gray-50">Cancel</button>
          </div>
        </form>
      </div>
    </div>
  </div>
<?php endif; ?>

<?php if ($isInventoryItem): ?>
  <div id="opening_stock_modal" class="hidden fixed inset-0 z-50">
    <div class="absolute inset-0 bg-black/45"></div>
    <div class="relative h-full w-full flex items-center justify-center p-4">
      <div class="w-full max-w-2xl bg-white rounded-xl border border-gray-200 shadow-xl overflow-hidden">
        <div class="px-4 py-3 border-b border-gray-200 flex items-center justify-between">
          <h3 class="text-xl font-medium text-gray-900">Opening Stock Details</h3>
          <button type="button" id="opening_stock_modal_close" class="h-7 w-7 rounded-md text-gray-400 hover:text-red-600 hover:bg-gray-100 inline-flex items-center justify-center">
            <i data-lucide="x" class="w-4 h-4"></i>
          </button>
        </div>
        <form action="<?= site_url('inventory/items/' . $itemId . '/opening-stock') ?>" method="post">
          <?= csrf_field() ?>
          <div class="px-4 py-5 grid grid-cols-1 md:grid-cols-[220px,1fr] gap-3">
            <label for="opening_stock_input" class="text-sm text-gray-700">Opening Stock</label>
            <input type="number" min="0" name="opening_stock" id="opening_stock_input" value="<?= esc((string) ($item['opening_stock'] ?? '0')) ?>" required class="w-full h-10 px-3 text-sm rounded-md border border-gray-300">

            <label for="opening_stock_rate_input" class="text-sm text-gray-700">Opening Stock Rate per Unit</label>
            <input type="number" step="0.01" min="0" name="opening_stock_rate" id="opening_stock_rate_input" value="<?= esc((string) ($item['opening_stock_rate'] ?? '0')) ?>" required class="w-full h-10 px-3 text-sm rounded-md border border-gray-300">
          </div>
          <div class="px-4 py-3 border-t border-gray-200 flex items-center gap-2">
            <button type="submit" class="h-9 px-4 text-sm rounded-md bg-blue-600 text-white hover:bg-blue-700">Save</button>
            <button type="button" id="opening_stock_modal_cancel" class="h-9 px-4 text-sm rounded-md border border-gray-300 text-gray-700 hover:bg-gray-50">Cancel</button>
          </div>
        </form>
      </div>
    </div>
  </div>

  <div
    id="adjust_stock_modal"
    data-stock-on-hand="<?= esc((string) $stockOnHand) ?>"
    data-current-value="<?= esc((string) $currentStockValue) ?>"
    class="hidden fixed inset-0 z-50"
  >
    <div class="absolute inset-0 bg-black/45"></div>
    <div class="relative h-full w-full flex items-center justify-center p-4">
      <div class="w-full max-w-4xl bg-white rounded-xl border border-gray-200 shadow-xl overflow-hidden">
        <div class="px-4 py-3 border-b border-gray-200 flex items-center justify-between">
          <h3 class="text-xl leading-none font-medium text-gray-900">Adjust Stock - <?= esc((string) ($item['name'] ?? 'Item')) ?></h3>
          <button type="button" id="adjust_stock_modal_close" class="h-7 w-7 rounded-md text-gray-400 hover:text-red-600 hover:bg-gray-100 inline-flex items-center justify-center">
            <i data-lucide="x" class="w-4 h-4"></i>
          </button>
        </div>

        <form action="<?= site_url('inventory/items/' . $itemId . '/adjust-stock') ?>" method="post" class="space-y-4">
          <?= csrf_field() ?>
          <?php if ($adjustmentErrors !== []): ?>
            <div id="adjust_stock_error_alert" class="mx-4 mt-4 rounded-md border border-red-200 bg-red-50 px-3 py-2 text-sm text-red-700">
              <div class="flex items-start justify-between gap-2">
                <ul class="list-disc pl-5 space-y-1">
                  <?php foreach ($adjustmentErrors as $errorLine): ?>
                    <li><?= esc((string) $errorLine) ?></li>
                  <?php endforeach; ?>
                </ul>
                <button type="button" id="adjust_stock_error_close" class="shrink-0 text-red-500 hover:text-red-700">x</button>
              </div>
            </div>
          <?php endif; ?>

          <div class="px-4 pt-4 space-y-4 max-h-[75vh] overflow-y-auto">
            <fieldset class="space-y-2">
              <legend class="sr-only">Mode of adjustment</legend>
              <label class="inline-flex items-center gap-2 text-sm text-gray-900">
                <input type="radio" name="adjustment_type" value="quantity" <?= $adjustmentType === 'quantity' ? 'checked' : '' ?>>
                Quantity Adjustment
              </label>
              <label class="inline-flex items-center gap-2 text-sm text-gray-900 ml-6">
                <input type="radio" name="adjustment_type" value="value" <?= $adjustmentType === 'value' ? 'checked' : '' ?>>
                Value Adjustment
              </label>
            </fieldset>

            <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
              <div>
                <label for="adjustment_date" class="block text-sm font-medium text-red-600 mb-1">Date*</label>
                <input
                  type="date"
                  id="adjustment_date"
                  name="adjustment_date"
                  value="<?= esc((string) $adjustmentDate) ?>"
                  class="w-full h-10 px-3 text-sm rounded-md border border-gray-300"
                >
              </div>
              <div>
                <label for="adjustment_account" class="block text-sm font-medium text-red-600 mb-1">Account*</label>
                <select id="adjustment_account" name="adjustment_account" class="w-full h-10 px-3 text-sm rounded-md border border-gray-300">
                  <?php foreach ($adjustmentAccounts as $groupLabel => $groupAccounts): ?>
                    <optgroup label="<?= esc((string) $groupLabel) ?>">
                      <?php foreach ((array) $groupAccounts as $accountOption): ?>
                        <option value="<?= esc((string) $accountOption) ?>" <?= $adjustmentAccount === (string) $accountOption ? 'selected' : '' ?>>
                          <?= esc((string) $accountOption) ?>
                        </option>
                      <?php endforeach; ?>
                    </optgroup>
                  <?php endforeach; ?>
                </select>
              </div>
              <div>
                <label for="adjustment_reference_number" class="block text-sm font-medium text-gray-700 mb-1">Reference Number</label>
                <input type="text" id="adjustment_reference_number" name="reference_number" value="<?= esc((string) $adjustmentReferenceNumber) ?>" class="w-full h-10 px-3 text-sm rounded-md border border-gray-300">
              </div>
            </div>

            <div id="quantity_adjustment_fields" class="rounded-lg border border-gray-200">
              <div class="grid grid-cols-1 md:grid-cols-[1fr_200px] gap-2 md:gap-3 items-center border-b border-gray-200 px-3 py-2">
                <label for="quantity_available" class="text-sm text-gray-900">Quantity Available</label>
                <div class="text-right">
                  <input type="text" id="quantity_available" readonly value="<?= number_format($stockOnHand, 2, '.', '') ?>" class="w-full h-10 px-3 text-right text-sm rounded-md border border-gray-300 bg-gray-50">
                  <div class="text-xs text-gray-500 mt-1"><?= esc((string) ($item['unit'] ?? 'pcs')) ?></div>
                </div>
              </div>
              <div class="grid grid-cols-1 md:grid-cols-[1fr_200px] gap-2 md:gap-3 items-center border-b border-gray-200 px-3 py-2">
                <label for="new_quantity_on_hand" class="text-sm text-gray-900">New Quantity on hand</label>
                <input type="text" id="new_quantity_on_hand" name="new_quantity_on_hand" value="<?= esc((string) $newQuantityOnHandInput) ?>" placeholder="0.00" class="w-full h-10 px-3 text-right text-sm rounded-md border border-gray-300">
              </div>
              <div class="grid grid-cols-1 md:grid-cols-[1fr_200px] gap-2 md:gap-3 items-center border-b border-gray-200 px-3 py-2">
                <label for="quantity_adjusted" class="text-sm text-red-600">Quantity Adjusted*</label>
                <input type="text" id="quantity_adjusted" name="quantity_adjusted" value="<?= esc((string) $quantityAdjustedInput) ?>" placeholder="Eg. +10, -10" class="w-full h-10 px-3 text-right text-sm rounded-md border border-gray-300">
              </div>
              <div class="grid grid-cols-1 md:grid-cols-[1fr_200px] gap-2 md:gap-3 items-center px-3 py-2">
                <label for="cost_price" class="text-sm text-gray-900">Cost Price</label>
                <div>
                  <input type="text" id="cost_price" name="cost_price" value="<?= esc((string) $costPriceInput) ?>" class="w-full h-10 px-3 text-right text-sm rounded-md border border-gray-300">
                  <div class="text-xs text-gray-500 mt-1 text-right">Recent Price: <?= number_format($currentCostPrice, 2, '.', '') ?></div>
                </div>
              </div>
            </div>

            <div id="value_adjustment_fields" class="rounded-lg border border-gray-200">
              <div class="grid grid-cols-1 md:grid-cols-[1fr_200px] gap-2 md:gap-3 items-center border-b border-gray-200 px-3 py-2">
                <label for="current_value" class="text-sm text-gray-900">Current Value</label>
                <input type="text" id="current_value" readonly value="<?= number_format($currentStockValue, 2, '.', '') ?>" class="w-full h-10 px-3 text-right text-sm rounded-md border border-gray-300 bg-gray-50">
              </div>
              <div class="grid grid-cols-1 md:grid-cols-[1fr_200px] gap-2 md:gap-3 items-center border-b border-gray-200 px-3 py-2">
                <label for="changed_value" class="text-sm text-gray-900">Changed Value</label>
                <input type="text" id="changed_value" name="changed_value" value="<?= esc((string) $changedValueInput) ?>" placeholder="0.00" class="w-full h-10 px-3 text-right text-sm rounded-md border border-gray-300">
              </div>
              <div class="grid grid-cols-1 md:grid-cols-[1fr_200px] gap-2 md:gap-3 items-center px-3 py-2">
                <label for="adjusted_value" class="text-sm text-red-600">Adjusted Value*</label>
                <input type="text" id="adjusted_value" name="adjusted_value" value="<?= esc((string) $adjustedValueInput) ?>" placeholder="Eg. +10, -10" class="w-full h-10 px-3 text-right text-sm rounded-md border border-gray-300">
              </div>
            </div>

            <div id="value_adjustment_zero_stock_warning" class="hidden rounded-md border border-red-200 bg-red-50 px-3 py-2 text-sm text-red-700">
              Oops! Value Adjustment cannot be done if the stock level is zero.
            </div>

            <div>
              <div class="mb-1 flex items-center justify-between gap-2">
                <label for="adjustment_reason" class="block text-sm font-medium text-red-600">Reason*</label>
                <button
                  type="button"
                  id="open_manage_reasons_modal"
                  class="inline-flex items-center gap-1 text-xs font-medium text-blue-600 hover:text-blue-700"
                >
                  <i data-lucide="settings" class="w-3.5 h-3.5"></i>
                  Manage reasons
                </button>
              </div>
              <select
                id="adjustment_reason"
                name="reason"
                data-selected-reason="<?= esc((string) $adjustmentReason) ?>"
                class="w-full h-10 px-3 text-sm rounded-md border border-gray-300"
              >
                <option value="">Select a reason</option>
                <?php foreach ($adjustmentReasons as $reasonOption): ?>
                  <option value="<?= esc((string) $reasonOption) ?>" <?= $adjustmentReason === (string) $reasonOption ? 'selected' : '' ?>>
                    <?= esc((string) $reasonOption) ?>
                  </option>
                <?php endforeach; ?>
              </select>
            </div>

            <div>
              <label for="adjustment_description" class="block text-sm font-medium text-gray-700 mb-1">Description</label>
              <textarea id="adjustment_description" name="description" rows="3" maxlength="500" placeholder="Max 500 characters" class="w-full px-3 py-2 text-sm rounded-md border border-gray-300"><?= esc((string) $adjustmentDescription) ?></textarea>
            </div>
          </div>

          <div class="px-4 py-3 border-t border-gray-200 flex items-center gap-2">
            <button type="submit" id="adjust_stock_save_draft" name="submit_action" value="draft" class="h-9 px-4 text-sm rounded-md bg-blue-600 text-white hover:bg-blue-700">Save as Draft</button>
            <button type="submit" id="adjust_stock_apply" name="submit_action" value="adjusted" class="h-9 px-4 text-sm rounded-md border border-gray-300 text-gray-700 hover:bg-gray-50">Convert to Adjusted</button>
            <button type="button" id="adjust_stock_modal_cancel" class="h-9 px-4 text-sm rounded-md border border-gray-300 text-gray-700 hover:bg-gray-50">Cancel</button>
          </div>
        </form>
      </div>
    </div>
  </div>

  <div id="manage_reasons_modal" class="hidden fixed inset-0 z-[60]">
    <div class="absolute inset-0 bg-black/45"></div>
    <div class="relative h-full w-full flex items-center justify-center p-4">
      <div class="w-full max-w-3xl bg-white rounded-xl border border-gray-200 shadow-xl overflow-hidden">
        <div class="px-4 py-3 border-b border-gray-200 flex items-center justify-between">
          <h3 class="text-lg font-medium text-gray-900">Manage Reasons</h3>
          <button type="button" id="manage_reasons_modal_close" class="h-7 w-7 rounded-md text-gray-400 hover:text-red-600 hover:bg-gray-100 inline-flex items-center justify-center">
            <i data-lucide="x" class="w-4 h-4"></i>
          </button>
        </div>
        <div class="px-4 py-4 space-y-3 max-h-[70vh] overflow-y-auto">
          <button type="button" id="open_add_reason_modal" class="h-9 px-3 text-sm rounded-md bg-blue-600 text-white hover:bg-blue-700 inline-flex items-center gap-1">
            <i data-lucide="plus" class="w-3.5 h-3.5"></i>
            Add new reason
          </button>
          <div class="rounded-md border border-gray-200 overflow-hidden">
            <div class="px-3 py-2 text-xs font-semibold text-gray-500 bg-gray-50 border-b border-gray-200">REASON</div>
            <div id="manage_reasons_list" class="divide-y divide-gray-200"></div>
          </div>
        </div>
      </div>
    </div>
  </div>

  <div id="add_reason_modal" class="hidden fixed inset-0 z-[70]">
    <div class="absolute inset-0 bg-black/45"></div>
    <div class="relative h-full w-full flex items-center justify-center p-4">
      <div class="w-full max-w-xl bg-white rounded-xl border border-gray-200 shadow-xl overflow-hidden">
        <div class="px-4 py-3 border-b border-gray-200 flex items-center justify-between">
          <h3 class="text-base font-medium text-gray-900">Add New Reason</h3>
          <button type="button" id="add_reason_modal_close" class="h-7 w-7 rounded-md text-gray-400 hover:text-red-600 hover:bg-gray-100 inline-flex items-center justify-center">
            <i data-lucide="x" class="w-4 h-4"></i>
          </button>
        </div>
        <div class="px-4 py-4 space-y-3">
          <div>
            <label for="new_reason_input" class="block text-sm font-medium text-red-600 mb-1">Reason*</label>
            <input type="text" id="new_reason_input" maxlength="191" class="w-full h-10 px-3 text-sm rounded-md border border-gray-300">
            <p id="new_reason_error" class="hidden mt-1 text-xs text-red-600"></p>
          </div>
          <div class="flex items-center gap-2">
            <button type="button" id="save_and_select_reason" class="h-9 px-3 text-sm rounded-md bg-blue-600 text-white hover:bg-blue-700">Save and Select</button>
            <button type="button" id="cancel_add_reason" class="h-9 px-3 text-sm rounded-md border border-gray-300 text-gray-700 hover:bg-gray-50">Cancel</button>
          </div>
        </div>
      </div>
    </div>
  </div>
<?php endif; ?>

<script>
document.addEventListener('DOMContentLoaded', function () {
  const statusMenu = document.getElementById('detail_status_menu');
  const statusBtn = document.getElementById('detail_status_btn');
  const statusDropdown = document.getElementById('detail_status_dropdown');

  const sidebarMoreMenu = document.getElementById('detail_sidebar_more_menu');
  const sidebarMoreBtn = document.getElementById('detail_sidebar_more_btn');
  const sidebarMoreDropdown = document.getElementById('detail_sidebar_more_dropdown');
  const sortToggle = document.getElementById('detail_sort_toggle');
  const sortSubmenu = document.getElementById('detail_sort_submenu');
  const sortChevron = document.getElementById('detail_sort_chevron');
  const exportToggle = document.getElementById('detail_export_toggle');
  const exportSubmenu = document.getElementById('detail_export_submenu');
  const exportChevron = document.getElementById('detail_export_chevron');

  const detailMoreMenu = document.getElementById('item_detail_more_menu');
  const detailMoreBtn = document.getElementById('item_detail_more_btn');
  const detailMoreDropdown = document.getElementById('item_detail_more_dropdown');
  const sidebarBulkForm = document.getElementById('sidebar_bulk_action_form');
  const sidebarBulkBar = document.getElementById('sidebar_bulk_bar');
  const sidebarBulkActionInput = document.getElementById('sidebar_bulk_action_input');
  const sidebarBulkActionSelect = document.getElementById('sidebar_bulk_action_select');
  const sidebarSelectedCountBadge = document.getElementById('sidebar_selected_count_badge');
  const sidebarClearSelectionBtn = document.getElementById('sidebar_clear_selection');
  const sidebarItemList = document.getElementById('sidebar_item_list');
  const toastContainer = document.getElementById('item_detail_toast_container');
  const openingStockModal = document.getElementById('opening_stock_modal');
  const openOpeningStockBtn = document.getElementById('open_opening_stock_modal');
  const openingStockCloseBtn = document.getElementById('opening_stock_modal_close');
  const openingStockCancelBtn = document.getElementById('opening_stock_modal_cancel');
  const adjustStockBtn = document.getElementById('adjust_stock_btn');
  const adjustStockModal = document.getElementById('adjust_stock_modal');
  const adjustStockCloseBtn = document.getElementById('adjust_stock_modal_close');
  const adjustStockCancelBtn = document.getElementById('adjust_stock_modal_cancel');
  const adjustmentTypeInputs = document.querySelectorAll('input[name="adjustment_type"]');
  const quantityAdjustmentFields = document.getElementById('quantity_adjustment_fields');
  const valueAdjustmentFields = document.getElementById('value_adjustment_fields');
  const quantityAvailableInput = document.getElementById('quantity_available');
  const newQuantityOnHandInput = document.getElementById('new_quantity_on_hand');
  const quantityAdjustedInput = document.getElementById('quantity_adjusted');
  const currentValueInput = document.getElementById('current_value');
  const changedValueInput = document.getElementById('changed_value');
  const adjustedValueInput = document.getElementById('adjusted_value');
  const valueAdjustmentZeroStockWarning = document.getElementById('value_adjustment_zero_stock_warning');
  const adjustStockSaveDraftBtn = document.getElementById('adjust_stock_save_draft');
  const adjustStockApplyBtn = document.getElementById('adjust_stock_apply');
  const adjustStockErrorAlert = document.getElementById('adjust_stock_error_alert');
  const adjustStockErrorCloseBtn = document.getElementById('adjust_stock_error_close');
  const adjustmentReasonSelect = document.getElementById('adjustment_reason');
  const openManageReasonsBtn = document.getElementById('open_manage_reasons_modal');
  const manageReasonsModal = document.getElementById('manage_reasons_modal');
  const manageReasonsModalClose = document.getElementById('manage_reasons_modal_close');
  const manageReasonsList = document.getElementById('manage_reasons_list');
  const openAddReasonModalBtn = document.getElementById('open_add_reason_modal');
  const addReasonModal = document.getElementById('add_reason_modal');
  const addReasonModalClose = document.getElementById('add_reason_modal_close');
  const newReasonInput = document.getElementById('new_reason_input');
  const newReasonError = document.getElementById('new_reason_error');
  const saveAndSelectReasonBtn = document.getElementById('save_and_select_reason');
  const cancelAddReasonBtn = document.getElementById('cancel_add_reason');
  const associatedPriceListsToggleBtn = document.getElementById('associated_price_lists_toggle_btn');
  const associatedPriceListsToggleIcon = document.getElementById('associated_price_lists_toggle_icon');
  const associatedPriceListsBody = document.getElementById('associated_price_lists_body');
  const associatedSalesTabBtn = document.getElementById('associated_price_lists_sales_tab');
  const associatedPurchasesTabBtn = document.getElementById('associated_price_lists_purchases_tab');
  const associatedSalesPanel = document.getElementById('associated_price_lists_sales_panel');
  const associatedPurchasesPanel = document.getElementById('associated_price_lists_purchases_panel');
  const associatePriceListModal = document.getElementById('associate_price_list_modal');
  const openAssociatePriceListModalBtn = document.getElementById('open_associate_price_list_modal');
  const closeAssociatePriceListModalBtn = document.getElementById('associate_price_list_close');
  const cancelAssociatePriceListModalBtn = document.getElementById('associate_price_list_cancel');
  const associatePriceListSelect = document.getElementById('associate_price_list_select');
  const associatePriceListSubmitBtn = document.getElementById('associate_price_list_submit');
  const associatePriceListEmptyHint = document.getElementById('associate_price_list_empty_hint');
  const initialAssociatedTab = <?= json_encode($initialAssociatedTab) ?>;
  const defaultReasons = <?= json_encode(array_values($adjustmentReasons), JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) ?>;
  const reasonStorageKey = 'inventory_adjustment_reasons_v1';
  const currentItemId = Number(<?= json_encode($itemId) ?>);
  const sidebarStatusValue = <?= json_encode($sidebarStatus) ?>;
  const backToListUrl = <?= json_encode($backToListUrl) ?>;

  const showOpeningStockModal = () => openingStockModal?.classList.remove('hidden');
  const hideOpeningStockModal = () => openingStockModal?.classList.add('hidden');
  const showAdjustStockModal = () => adjustStockModal?.classList.remove('hidden');
  const hideAdjustStockModal = () => adjustStockModal?.classList.add('hidden');
  const showManageReasonsModal = () => manageReasonsModal?.classList.remove('hidden');
  const hideManageReasonsModal = () => manageReasonsModal?.classList.add('hidden');
  const showAddReasonModal = () => addReasonModal?.classList.remove('hidden');
  const hideAddReasonModal = () => addReasonModal?.classList.add('hidden');
  const showAssociatePriceListModal = () => associatePriceListModal?.classList.remove('hidden');
  const hideAssociatePriceListModal = () => associatePriceListModal?.classList.add('hidden');
  const sidebarRows = () => Array.from(document.querySelectorAll('.js-sidebar-item-row'));
  const sidebarChecks = () => Array.from(document.querySelectorAll('.js-sidebar-item-check'));
  let sidebarBulkBusy = false;
  let associatedActiveTab = initialAssociatedTab === 'purchases' ? 'purchases' : 'sales';

  const escapeHtml = (value) => String(value)
    .replace(/&/g, '&amp;')
    .replace(/</g, '&lt;')
    .replace(/>/g, '&gt;')
    .replace(/"/g, '&quot;')
    .replace(/'/g, '&#39;');

  const showToast = (message, variant = 'success') => {
    if (!toastContainer) {
      return;
    }

    const palette = variant === 'error'
      ? 'border-red-200 bg-red-50 text-red-700'
      : 'border-emerald-200 bg-emerald-50 text-emerald-700';

    const toast = document.createElement('div');
    toast.className = `min-w-[240px] max-w-sm rounded-md border px-3 py-2 text-sm shadow-lg pointer-events-auto transition-all duration-200 translate-y-[-8px] opacity-0 ${palette}`;
    toast.innerHTML = `<div class="font-medium">${escapeHtml(message)}</div>`;
    toastContainer.appendChild(toast);

    requestAnimationFrame(() => {
      toast.classList.remove('translate-y-[-8px]', 'opacity-0');
    });

    window.setTimeout(() => {
      toast.classList.add('translate-y-[-8px]', 'opacity-0');
      window.setTimeout(() => toast.remove(), 180);
    }, 2600);
  };

  const sidebarSelectedIds = () => sidebarChecks()
    .filter((checkbox) => checkbox.checked)
    .map((checkbox) => Number(checkbox.value))
    .filter((id) => Number.isFinite(id) && id > 0);

  const syncSidebarCsrf = (data) => {
    if (!sidebarBulkForm || !data || !data.csrf || !data.csrf.name || typeof data.csrf.hash !== 'string') {
      return;
    }

    let csrfInput = sidebarBulkForm.querySelector(`input[name="${data.csrf.name}"]`);
    if (!csrfInput) {
      csrfInput = document.createElement('input');
      csrfInput.type = 'hidden';
      csrfInput.name = data.csrf.name;
      sidebarBulkForm.prepend(csrfInput);
    }
    csrfInput.value = data.csrf.hash;
  };

  const setSidebarRowSelectionState = (row, isSelected) => {
    if (!(row instanceof HTMLElement)) {
      return;
    }
    const isCurrent = row.dataset.current === '1';
    row.classList.toggle('bg-blue-50/60', isSelected);
    row.classList.toggle('bg-slate-100', isCurrent && !isSelected);
    row.classList.toggle('hover:bg-gray-50', !isCurrent && !isSelected);
  };

  const updateSidebarSelectionUi = () => {
    const checks = sidebarChecks();
    const count = checks.filter((checkbox) => checkbox.checked).length;

    checks.forEach((checkbox) => {
      const row = checkbox.closest('.js-sidebar-item-row');
      setSidebarRowSelectionState(row, checkbox.checked);
    });

    if (sidebarSelectedCountBadge) {
      sidebarSelectedCountBadge.textContent = String(count);
    }
    sidebarBulkBar?.classList.toggle('hidden', count === 0);
  };

  const clearSidebarSelection = () => {
    sidebarChecks().forEach((checkbox) => {
      checkbox.checked = false;
    });
    if (sidebarBulkActionSelect) {
      sidebarBulkActionSelect.value = '';
    }
    updateSidebarSelectionUi();
  };

  const buildSidebarDetailUrl = (row) => {
    const baseUrl = row?.dataset?.itemUrl || '';
    if (baseUrl === '') {
      return '';
    }

    const ids = sidebarSelectedIds();
    try {
      const url = new URL(baseUrl, window.location.origin);
      if (ids.length > 0) {
        url.searchParams.set('selected_ids', ids.join(','));
      } else {
        url.searchParams.delete('selected_ids');
      }
      return url.toString();
    } catch (error) {
      return baseUrl;
    }
  };

  const setSidebarRowActiveState = (row, isActive) => {
    if (!(row instanceof HTMLElement)) {
      return;
    }
    row.dataset.isActive = isActive ? '1' : '0';

    const name = row.querySelector('.js-sidebar-item-name');
    const rate = row.querySelector('.js-sidebar-item-rate');
    if (name) {
      name.classList.toggle('text-gray-400', !isActive);
      name.classList.toggle('line-through', !isActive);
      name.classList.toggle('text-gray-800', isActive);
    }
    if (rate) {
      rate.classList.toggle('text-gray-400', !isActive);
      rate.classList.toggle('text-gray-800', isActive);
    }
  };

  const statusRemovesRow = (action) => {
    if (sidebarStatusValue === 'active' && action === 'mark_inactive') {
      return true;
    }
    if (sidebarStatusValue === 'inactive' && action === 'mark_active') {
      return true;
    }
    return false;
  };

  const redirectAfterCurrentRowRemoved = () => {
    const nextRow = sidebarRows().find((row) => Number(row.dataset.itemId || '0') !== currentItemId);
    if (nextRow) {
      const detailUrl = buildSidebarDetailUrl(nextRow);
      if (detailUrl !== '') {
        window.location.href = detailUrl;
        return;
      }
    }

    window.location.href = backToListUrl;
  };

  const setSidebarBulkBusy = (isBusy) => {
    sidebarBulkBusy = isBusy;
    if (sidebarBulkActionSelect) {
      sidebarBulkActionSelect.disabled = isBusy;
    }
    if (sidebarClearSelectionBtn) {
      sidebarClearSelectionBtn.disabled = isBusy;
    }
  };

  const applySidebarActionResult = (action, payload) => {
    const affectedIds = Array.isArray(payload?.affected_ids)
      ? payload.affected_ids.map((id) => Number(id)).filter((id) => Number.isFinite(id) && id > 0)
      : sidebarSelectedIds();
    const removedCurrent = affectedIds.includes(currentItemId) && (action === 'delete' || statusRemovesRow(action));

    const rows = affectedIds
      .map((id) => sidebarItemList?.querySelector(`.js-sidebar-item-row[data-item-id="${id}"]`))
      .filter((row) => row instanceof HTMLElement);

    if (action === 'delete') {
      rows.forEach((row) => row.remove());
      if (removedCurrent) {
        redirectAfterCurrentRowRemoved();
        return;
      }
      updateSidebarSelectionUi();
      return;
    }

    if (action === 'mark_active' || action === 'mark_inactive') {
      const makeActive = action === 'mark_active';
      rows.forEach((row) => {
        if (statusRemovesRow(action)) {
          row.remove();
          return;
        }
        setSidebarRowActiveState(row, makeActive);
      });
      if (removedCurrent) {
        redirectAfterCurrentRowRemoved();
        return;
      }
      updateSidebarSelectionUi();
    }
  };

  const sendSidebarBulkAction = async (action) => {
    if (!sidebarBulkForm || sidebarBulkBusy) {
      return false;
    }

    const ids = sidebarSelectedIds();
    if (ids.length === 0) {
      showToast('Select at least one item first.', 'error');
      return false;
    }

    setSidebarBulkBusy(true);
    try {
      const formData = new FormData(sidebarBulkForm);
      formData.set('bulk_action', action);

      const response = await fetch(sidebarBulkForm.action, {
        method: 'POST',
        body: formData,
        headers: {
          'X-Requested-With': 'XMLHttpRequest',
          'Accept': 'application/json',
        },
      });

      let data = {};
      try {
        data = await response.json();
      } catch (error) {
        data = {};
      }

      syncSidebarCsrf(data);
      if (!response.ok || data.success !== true) {
        throw new Error(data.message || 'Unable to process this action.');
      }

      applySidebarActionResult(action, data);
      showToast(data.message || 'Action completed.');
      return true;
    } catch (error) {
      showToast(error instanceof Error ? error.message : 'Unable to process this action.', 'error');
      return false;
    } finally {
      setSidebarBulkBusy(false);
    }
  };

  const stockOnHand = Number(adjustStockModal?.dataset.stockOnHand || '0');
  const currentValue = Number(adjustStockModal?.dataset.currentValue || '0');

  const getSelectedAdjustmentType = () => {
    const selected = document.querySelector('input[name="adjustment_type"]:checked');
    return selected ? selected.value : 'quantity';
  };

  const parseIntegerInput = (value) => {
    const text = String(value ?? '').trim();
    if (text === '') {
      return null;
    }
    if (!/^[+-]?\d+$/.test(text)) {
      return null;
    }
    return Number.parseInt(text, 10);
  };

  const parseDecimalInput = (value) => {
    const text = String(value ?? '').trim();
    if (text === '') {
      return null;
    }
    const parsed = Number.parseFloat(text);
    return Number.isFinite(parsed) ? parsed : null;
  };

  const formatSignedInteger = (value) => {
    if (!Number.isFinite(value)) {
      return '';
    }
    const rounded = Math.trunc(value);
    return rounded >= 0 ? `+${rounded}` : String(rounded);
  };

  const updateValueAdjustmentAvailability = () => {
    const isValue = getSelectedAdjustmentType() === 'value';
    const blocked = isValue && stockOnHand <= 0;
    valueAdjustmentZeroStockWarning?.classList.toggle('hidden', !blocked);
    if (adjustStockSaveDraftBtn) {
      adjustStockSaveDraftBtn.disabled = blocked;
      adjustStockSaveDraftBtn.classList.toggle('opacity-50', blocked);
      adjustStockSaveDraftBtn.classList.toggle('cursor-not-allowed', blocked);
    }
    if (adjustStockApplyBtn) {
      adjustStockApplyBtn.disabled = blocked;
      adjustStockApplyBtn.classList.toggle('opacity-50', blocked);
      adjustStockApplyBtn.classList.toggle('cursor-not-allowed', blocked);
    }
  };

  const updateAdjustmentMode = () => {
    const type = getSelectedAdjustmentType();
    quantityAdjustmentFields?.classList.toggle('hidden', type !== 'quantity');
    valueAdjustmentFields?.classList.toggle('hidden', type !== 'value');
    updateValueAdjustmentAvailability();
  };

  const syncNewQuantityFromAdjusted = () => {
    const adjusted = parseIntegerInput(quantityAdjustedInput?.value || '');
    if (adjusted === null) {
      return;
    }
    if (newQuantityOnHandInput) {
      newQuantityOnHandInput.value = String(stockOnHand + adjusted);
    }
  };

  const syncAdjustedFromNewQuantity = () => {
    const newQuantity = parseIntegerInput(newQuantityOnHandInput?.value || '');
    if (newQuantity === null) {
      return;
    }
    if (quantityAdjustedInput) {
      quantityAdjustedInput.value = formatSignedInteger(newQuantity - stockOnHand);
    }
  };

  const syncChangedValueFromAdjusted = () => {
    const adjusted = parseDecimalInput(adjustedValueInput?.value || '');
    if (adjusted === null) {
      return;
    }
    if (changedValueInput) {
      changedValueInput.value = (currentValue + adjusted).toFixed(2);
    }
  };

  const syncAdjustedFromChangedValue = () => {
    const changed = parseDecimalInput(changedValueInput?.value || '');
    if (changed === null) {
      return;
    }
    if (adjustedValueInput) {
      const adjusted = changed - currentValue;
      const prefix = adjusted >= 0 ? '+' : '';
      adjustedValueInput.value = prefix + adjusted.toFixed(2);
    }
  };

  const normalizeReasonName = (value) => String(value ?? '').trim();

  const loadReasonState = () => {
    let stored = [];
    try {
      const raw = localStorage.getItem(reasonStorageKey);
      const parsed = JSON.parse(raw || '[]');
      stored = Array.isArray(parsed) ? parsed : [];
    } catch (error) {
      stored = [];
    }

    const items = defaultReasons.map((reasonName) => ({
      name: normalizeReasonName(reasonName),
      active: true,
      system: true,
    })).filter((item) => item.name !== '');

    stored.forEach((entry) => {
      const name = normalizeReasonName(entry?.name);
      if (name === '') {
        return;
      }

      const index = items.findIndex((item) => item.name.toLowerCase() === name.toLowerCase());
      if (index >= 0) {
        items[index].active = entry?.active !== false;
        if (entry?.system === false) {
          items[index].system = false;
        }
        return;
      }

      items.push({
        name,
        active: entry?.active !== false,
        system: entry?.system === true,
      });
    });

    return items;
  };

  const persistReasonState = (state) => {
    try {
      localStorage.setItem(reasonStorageKey, JSON.stringify(state));
    } catch (error) {
      // Ignore storage failures to keep form usable.
    }
  };

  let reasonState = loadReasonState();

  const getActiveReasons = () => reasonState
    .filter((item) => item.active)
    .map((item) => item.name);

  const renderReasonSelect = (selectedReason = null) => {
    if (!adjustmentReasonSelect) {
      return;
    }

    const requested = normalizeReasonName(
      selectedReason
      ?? adjustmentReasonSelect.value
      ?? adjustmentReasonSelect.dataset.selectedReason
      ?? ''
    );
    const activeReasons = getActiveReasons();

    adjustmentReasonSelect.innerHTML = '';
    const placeholderOption = document.createElement('option');
    placeholderOption.value = '';
    placeholderOption.textContent = 'Select a reason';
    adjustmentReasonSelect.appendChild(placeholderOption);

    activeReasons.forEach((reasonName) => {
      const option = document.createElement('option');
      option.value = reasonName;
      option.textContent = reasonName;
      adjustmentReasonSelect.appendChild(option);
    });

    if (requested !== '' && activeReasons.includes(requested)) {
      adjustmentReasonSelect.value = requested;
    } else {
      adjustmentReasonSelect.value = '';
    }
  };

  const renderManageReasons = () => {
    if (!manageReasonsList) {
      return;
    }

    manageReasonsList.innerHTML = '';
    reasonState.forEach((reasonItem) => {
      const row = document.createElement('div');
      row.className = 'px-3 py-2 flex items-center justify-between gap-2 text-sm';

      const nameWrap = document.createElement('div');
      nameWrap.className = reasonItem.active ? 'text-gray-800' : 'text-gray-400 line-through';
      nameWrap.textContent = reasonItem.name;

      const actionBtn = document.createElement('button');
      actionBtn.type = 'button';
      actionBtn.dataset.reasonName = reasonItem.name;
      actionBtn.className = 'text-xs font-medium text-blue-600 hover:text-blue-700';
      actionBtn.textContent = reasonItem.active ? 'Mark as Inactive' : 'Mark as Active';

      row.appendChild(nameWrap);
      row.appendChild(actionBtn);
      manageReasonsList.appendChild(row);
    });
  };

  const closeSidebarMenus = () => {
    statusDropdown?.classList.add('hidden');
    sidebarMoreDropdown?.classList.add('hidden');
    sortSubmenu?.classList.add('hidden');
    exportSubmenu?.classList.add('hidden');
    sortChevron?.classList.remove('rotate-90');
    exportChevron?.classList.remove('rotate-90');
  };

  const closeDetailMenu = () => {
    detailMoreDropdown?.classList.add('hidden');
  };

  const syncAssociatePriceListOptions = () => {
    if (!associatePriceListSelect) {
      return;
    }

    const options = Array.from(associatePriceListSelect.options);
    let visibleCount = 0;
    options.forEach((option, index) => {
      if (index === 0) {
        option.hidden = false;
        return;
      }
      const type = String(option.dataset.type || '').toLowerCase();
      const visible = type === associatedActiveTab;
      option.hidden = !visible;
      if (visible) {
        visibleCount += 1;
      }
    });

    const current = associatePriceListSelect.selectedOptions[0];
    const currentHidden = current ? current.hidden : false;
    if (!current || currentHidden) {
      const firstVisible = options.find((option, index) => index > 0 && !option.hidden);
      associatePriceListSelect.value = firstVisible ? firstVisible.value : '';
    }

    const disableSubmit = visibleCount === 0;
    if (associatePriceListSubmitBtn) {
      associatePriceListSubmitBtn.disabled = disableSubmit;
      associatePriceListSubmitBtn.classList.toggle('opacity-50', disableSubmit);
      associatePriceListSubmitBtn.classList.toggle('cursor-not-allowed', disableSubmit);
    }
    associatePriceListEmptyHint?.classList.toggle('hidden', !disableSubmit);
  };

  const setAssociatedTab = (tab) => {
    associatedActiveTab = tab === 'purchases' ? 'purchases' : 'sales';

    const salesActive = associatedActiveTab === 'sales';
    associatedSalesTabBtn?.classList.toggle('bg-blue-600', salesActive);
    associatedSalesTabBtn?.classList.toggle('text-white', salesActive);
    associatedSalesTabBtn?.classList.toggle('text-blue-700', !salesActive);

    associatedPurchasesTabBtn?.classList.toggle('bg-blue-600', !salesActive);
    associatedPurchasesTabBtn?.classList.toggle('text-white', !salesActive);
    associatedPurchasesTabBtn?.classList.toggle('text-blue-700', salesActive);

    associatedSalesPanel?.classList.toggle('hidden', !salesActive);
    associatedPurchasesPanel?.classList.toggle('hidden', salesActive);
    syncAssociatePriceListOptions();
  };

  statusBtn?.addEventListener('click', function (event) {
    event.preventDefault();
    event.stopPropagation();
    const willShow = statusDropdown?.classList.contains('hidden');
    closeSidebarMenus();
    closeDetailMenu();
    if (willShow) {
      statusDropdown?.classList.remove('hidden');
    }
  });

  sidebarMoreBtn?.addEventListener('click', function (event) {
    event.preventDefault();
    event.stopPropagation();
    const willShow = sidebarMoreDropdown?.classList.contains('hidden');
    closeSidebarMenus();
    closeDetailMenu();
    if (willShow) {
      sidebarMoreDropdown?.classList.remove('hidden');
    }
  });

  sortToggle?.addEventListener('click', function (event) {
    event.preventDefault();
    event.stopPropagation();
    sortSubmenu?.classList.toggle('hidden');
    exportSubmenu?.classList.add('hidden');
    sortChevron?.classList.toggle('rotate-90', !sortSubmenu?.classList.contains('hidden'));
    exportChevron?.classList.remove('rotate-90');
  });

  exportToggle?.addEventListener('click', function (event) {
    event.preventDefault();
    event.stopPropagation();
    exportSubmenu?.classList.toggle('hidden');
    sortSubmenu?.classList.add('hidden');
    exportChevron?.classList.toggle('rotate-90', !exportSubmenu?.classList.contains('hidden'));
    sortChevron?.classList.remove('rotate-90');
  });

  detailMoreBtn?.addEventListener('click', function (event) {
    event.preventDefault();
    event.stopPropagation();
    const willShow = detailMoreDropdown?.classList.contains('hidden');
    closeSidebarMenus();
    closeDetailMenu();
    if (willShow) {
      detailMoreDropdown?.classList.remove('hidden');
    }
  });

  associatedPriceListsToggleBtn?.addEventListener('click', function () {
    const isHidden = associatedPriceListsBody?.classList.contains('hidden') ?? false;
    associatedPriceListsBody?.classList.toggle('hidden', !isHidden);
    associatedPriceListsToggleIcon?.classList.toggle('rotate-180', isHidden);
  });
  associatedSalesTabBtn?.addEventListener('click', function () {
    setAssociatedTab('sales');
  });
  associatedPurchasesTabBtn?.addEventListener('click', function () {
    setAssociatedTab('purchases');
  });
  openAssociatePriceListModalBtn?.addEventListener('click', function (event) {
    event.preventDefault();
    syncAssociatePriceListOptions();
    showAssociatePriceListModal();
  });
  closeAssociatePriceListModalBtn?.addEventListener('click', hideAssociatePriceListModal);
  cancelAssociatePriceListModalBtn?.addEventListener('click', hideAssociatePriceListModal);
  associatePriceListModal?.addEventListener('click', function (event) {
    if (event.target === associatePriceListModal || event.target === associatePriceListModal.firstElementChild) {
      hideAssociatePriceListModal();
    }
  });

  sidebarChecks().forEach((checkbox) => {
    checkbox.addEventListener('click', function (event) {
      event.stopPropagation();
    });
    checkbox.addEventListener('change', updateSidebarSelectionUi);
  });

  sidebarItemList?.addEventListener('click', function (event) {
    if (!(event.target instanceof Element)) {
      return;
    }
    if (event.target.closest('a, button, input, select, textarea, label')) {
      return;
    }

    const row = event.target.closest('.js-sidebar-item-row');
    if (!(row instanceof HTMLElement)) {
      return;
    }

    const detailUrl = buildSidebarDetailUrl(row);
    if (detailUrl !== '') {
      window.location.href = detailUrl;
    }
  });

  sidebarItemList?.addEventListener('keydown', function (event) {
    if (event.key !== 'Enter' && event.key !== ' ') {
      return;
    }
    if (!(event.target instanceof HTMLElement) || !event.target.classList.contains('js-sidebar-item-row')) {
      return;
    }

    event.preventDefault();
    const detailUrl = buildSidebarDetailUrl(event.target);
    if (detailUrl !== '') {
      window.location.href = detailUrl;
    }
  });

  sidebarClearSelectionBtn?.addEventListener('click', clearSidebarSelection);

  sidebarBulkActionSelect?.addEventListener('change', async function () {
    const action = (sidebarBulkActionSelect?.value || '').trim();
    if (action === '') {
      if (sidebarBulkActionInput) {
        sidebarBulkActionInput.value = '';
      }
      return;
    }

    if (sidebarSelectedIds().length === 0) {
      showToast('Select at least one item first.', 'error');
      sidebarBulkActionSelect.value = '';
      if (sidebarBulkActionInput) {
        sidebarBulkActionInput.value = '';
      }
      return;
    }

    if (action === 'delete' && !window.confirm('Delete selected items?')) {
      sidebarBulkActionSelect.value = '';
      if (sidebarBulkActionInput) {
        sidebarBulkActionInput.value = '';
      }
      return;
    }

    if (sidebarBulkActionInput) {
      sidebarBulkActionInput.value = action;
    }
    await sendSidebarBulkAction(action);
    if (sidebarBulkActionSelect) {
      sidebarBulkActionSelect.value = '';
    }
    if (sidebarBulkActionInput) {
      sidebarBulkActionInput.value = '';
    }
  });

  openOpeningStockBtn?.addEventListener('click', function (event) {
    event.preventDefault();
    event.stopPropagation();
    showOpeningStockModal();
  });
  openingStockCloseBtn?.addEventListener('click', hideOpeningStockModal);
  openingStockCancelBtn?.addEventListener('click', hideOpeningStockModal);
  openingStockModal?.addEventListener('click', function (event) {
    if (event.target === openingStockModal || event.target === openingStockModal.firstElementChild) {
      hideOpeningStockModal();
    }
  });
  adjustStockBtn?.addEventListener('click', function (event) {
    event.preventDefault();
    event.stopPropagation();
    showAdjustStockModal();
  });
  adjustStockCloseBtn?.addEventListener('click', hideAdjustStockModal);
  adjustStockCancelBtn?.addEventListener('click', hideAdjustStockModal);
  adjustStockModal?.addEventListener('click', function (event) {
    if (event.target === adjustStockModal || event.target === adjustStockModal.firstElementChild) {
      hideAdjustStockModal();
    }
  });

  adjustmentTypeInputs.forEach((input) => {
    input.addEventListener('change', updateAdjustmentMode);
  });
  quantityAdjustedInput?.addEventListener('input', syncNewQuantityFromAdjusted);
  newQuantityOnHandInput?.addEventListener('input', syncAdjustedFromNewQuantity);
  adjustedValueInput?.addEventListener('input', syncChangedValueFromAdjusted);
  changedValueInput?.addEventListener('input', syncAdjustedFromChangedValue);
  if (sidebarBulkActionInput && sidebarBulkActionSelect) {
    sidebarBulkActionInput.value = sidebarBulkActionSelect.value;
  }
  updateSidebarSelectionUi();
  updateAdjustmentMode();
  setAssociatedTab(initialAssociatedTab);
  renderReasonSelect();
  renderManageReasons();
  adjustStockErrorCloseBtn?.addEventListener('click', function () {
    adjustStockErrorAlert?.classList.add('hidden');
  });

  openManageReasonsBtn?.addEventListener('click', function () {
    renderManageReasons();
    showManageReasonsModal();
  });
  manageReasonsModalClose?.addEventListener('click', hideManageReasonsModal);
  manageReasonsModal?.addEventListener('click', function (event) {
    if (event.target === manageReasonsModal || event.target === manageReasonsModal.firstElementChild) {
      hideManageReasonsModal();
    }
  });

  openAddReasonModalBtn?.addEventListener('click', function () {
    if (newReasonInput) {
      newReasonInput.value = '';
      newReasonInput.focus();
    }
    newReasonError?.classList.add('hidden');
    newReasonError && (newReasonError.textContent = '');
    showAddReasonModal();
  });
  addReasonModalClose?.addEventListener('click', hideAddReasonModal);
  cancelAddReasonBtn?.addEventListener('click', hideAddReasonModal);
  addReasonModal?.addEventListener('click', function (event) {
    if (event.target === addReasonModal || event.target === addReasonModal.firstElementChild) {
      hideAddReasonModal();
    }
  });

  manageReasonsList?.addEventListener('click', function (event) {
    if (!(event.target instanceof Element)) {
      return;
    }

    const toggleBtn = event.target.closest('button[data-reason-name]');
    if (!toggleBtn) {
      return;
    }

    const reasonName = normalizeReasonName(toggleBtn.dataset.reasonName || '');
    if (reasonName === '') {
      return;
    }

    reasonState = reasonState.map((item) => {
      if (item.name.toLowerCase() !== reasonName.toLowerCase()) {
        return item;
      }
      return {
        ...item,
        active: !item.active,
      };
    });

    persistReasonState(reasonState);
    const selectedReason = adjustmentReasonSelect?.value || '';
    renderReasonSelect(selectedReason);
    renderManageReasons();
  });

  saveAndSelectReasonBtn?.addEventListener('click', function () {
    const reasonName = normalizeReasonName(newReasonInput?.value || '');
    if (reasonName === '') {
      if (newReasonError) {
        newReasonError.textContent = 'Reason is required.';
        newReasonError.classList.remove('hidden');
      }
      return;
    }

    if (reasonName.length > 191) {
      if (newReasonError) {
        newReasonError.textContent = 'Reason cannot exceed 191 characters.';
        newReasonError.classList.remove('hidden');
      }
      return;
    }

    newReasonError?.classList.add('hidden');
    if (newReasonError) {
      newReasonError.textContent = '';
    }

    const existingIndex = reasonState.findIndex((item) => item.name.toLowerCase() === reasonName.toLowerCase());
    if (existingIndex >= 0) {
      reasonState[existingIndex].active = true;
    } else {
      reasonState.push({
        name: reasonName,
        active: true,
        system: false,
      });
    }

    persistReasonState(reasonState);
    renderReasonSelect(reasonName);
    renderManageReasons();
    hideAddReasonModal();
    hideManageReasonsModal();
  });

  document.addEventListener('click', function (event) {
    if (!statusMenu || !statusMenu.contains(event.target)) {
      statusDropdown?.classList.add('hidden');
    }
    if (!sidebarMoreMenu || !sidebarMoreMenu.contains(event.target)) {
      sidebarMoreDropdown?.classList.add('hidden');
      sortSubmenu?.classList.add('hidden');
      exportSubmenu?.classList.add('hidden');
      sortChevron?.classList.remove('rotate-90');
      exportChevron?.classList.remove('rotate-90');
    }
    if (!detailMoreMenu || !detailMoreMenu.contains(event.target)) {
      detailMoreDropdown?.classList.add('hidden');
    }
  });

  document.addEventListener('keydown', function (event) {
    if (event.key === 'Escape') {
      clearSidebarSelection();
      closeSidebarMenus();
      closeDetailMenu();
      hideOpeningStockModal();
      hideAdjustStockModal();
      hideManageReasonsModal();
      hideAddReasonModal();
      hideAssociatePriceListModal();
    }
  });

  <?php if (session('opening_stock_error')): ?>
    showOpeningStockModal();
  <?php endif; ?>
  <?php if (session('adjustment_error') || session('adjustment_errors') || old('adjustment_type')): ?>
    showAdjustStockModal();
  <?php endif; ?>

});
</script>

<?= $this->endSection() ?>
