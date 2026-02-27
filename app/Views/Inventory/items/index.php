<?= $this->extend('layouts/main') ?>
<?= $this->section('content') ?>

<?php
$sort = (string) ($sort ?? 'name');
$dir = (string) ($dir ?? 'asc');
$status = (string) ($status ?? 'all');
$inventoryEnabled = (bool) ($inventoryEnabled ?? false);
$items = $items ?? [];
$search = array_merge([
  'item_name' => '',
  'description' => '',
  'rate' => '',
  'purchase_rate' => '',
  'sales_account' => '',
  'purchase_account' => '',
  'unit' => '',
], is_array($search ?? null) ? $search : []);
$hasActiveSearch = false;
foreach ($search as $searchValue) {
  if (trim((string) $searchValue) !== '') {
    $hasActiveSearch = true;
    break;
  }
}

$itemsUrl = site_url('inventory/items');
$buildItemsUrl = static function (array $override = []) use ($itemsUrl, $sort, $dir, $status, $search): string {
  $params = [
    'sort' => $sort,
    'dir' => $dir,
    'status' => $status,
    'search_item_name' => (string) ($search['item_name'] ?? ''),
    'search_description' => (string) ($search['description'] ?? ''),
    'search_rate' => (string) ($search['rate'] ?? ''),
    'search_purchase_rate' => (string) ($search['purchase_rate'] ?? ''),
    'search_sales_account' => (string) ($search['sales_account'] ?? ''),
    'search_purchase_account' => (string) ($search['purchase_account'] ?? ''),
    'search_unit' => (string) ($search['unit'] ?? ''),
  ];

  foreach ($override as $key => $value) {
    if ($value === null || $value === '') {
      unset($params[$key]);
      continue;
    }
    $params[$key] = $value;
  }

  return $itemsUrl . '?' . http_build_query($params);
};

$sortMenu = [
  ['field' => 'name', 'label' => 'Name', 'default_dir' => 'asc'],
  ['field' => 'purchase_rate', 'label' => 'Purchase Rate', 'default_dir' => 'asc'],
  ['field' => 'sales_rate', 'label' => 'Rate', 'default_dir' => 'asc'],
  ['field' => 'updated_at', 'label' => 'Last Modified Time', 'default_dir' => 'desc'],
  ['field' => 'created_at', 'label' => 'Created Time', 'default_dir' => 'desc'],
];

$sortUrl = static function (string $field, string $defaultDir) use ($buildItemsUrl, $sort, $dir): string {
  $nextDir = $defaultDir;
  if ($sort === $field) {
    $nextDir = $dir === 'asc' ? 'desc' : 'asc';
  }

  return $buildItemsUrl([
    'sort' => $field,
    'dir' => $nextDir,
  ]);
};

$exportDownloadUrl = site_url('inventory/reports/items/download');
$todayDate = date('Y-m-d');

$statusLabel = 'All Items';
if ($status === 'active') {
  $statusLabel = 'Active Items';
} elseif ($status === 'inactive') {
  $statusLabel = 'Inactive Items';
} elseif ($status === 'sales') {
  $statusLabel = 'Sales';
} elseif ($status === 'purchases') {
  $statusLabel = 'Purchases';
} elseif ($status === 'services') {
  $statusLabel = 'Services';
} elseif ($inventoryEnabled && $status === 'inventory') {
  $statusLabel = 'Inventory Items';
} elseif ($inventoryEnabled && $status === 'non_inventory') {
  $statusLabel = 'Non-Inventory Items';
}
?>

<div class="max-w-[1700px] mx-auto space-y-3">
  <div id="items_toast_container" class="fixed top-4 right-4 z-[70] flex flex-col gap-2 pointer-events-none"></div>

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

  <div class="bg-white border border-gray-200 rounded-xl shadow-sm overflow-visible">
    <div class="h-12 px-4 border-b border-gray-200 flex items-center justify-between">
      <div id="items_status_menu" class="relative">
        <button id="items_status_btn" type="button" class="text-lg font-semibold text-gray-900 inline-flex items-center gap-1">
          <?= esc($statusLabel) ?>
          <i data-lucide="chevron-down" class="w-4 h-4 text-blue-600"></i>
        </button>
        <div id="items_status_dropdown" class="hidden absolute left-0 top-full mt-2 w-48 bg-white border border-gray-200 rounded-md shadow-lg py-1 z-20 text-xs">
          <a href="<?= esc($buildItemsUrl(['status' => 'all'])) ?>" class="block px-3 py-2 <?= $status === 'all' ? 'text-blue-700 bg-blue-50 font-medium' : 'text-gray-700 hover:bg-gray-50' ?>">All Items</a>
          <a href="<?= esc($buildItemsUrl(['status' => 'active'])) ?>" class="block px-3 py-2 <?= $status === 'active' ? 'text-blue-700 bg-blue-50 font-medium' : 'text-gray-700 hover:bg-gray-50' ?>">Active Items</a>
          <a href="<?= esc($buildItemsUrl(['status' => 'inactive'])) ?>" class="block px-3 py-2 <?= $status === 'inactive' ? 'text-blue-700 bg-blue-50 font-medium' : 'text-gray-700 hover:bg-gray-50' ?>">Inactive Items</a>
          <a href="<?= esc($buildItemsUrl(['status' => 'sales'])) ?>" class="block px-3 py-2 <?= $status === 'sales' ? 'text-blue-700 bg-blue-50 font-medium' : 'text-gray-700 hover:bg-gray-50' ?>">Sales</a>
          <a href="<?= esc($buildItemsUrl(['status' => 'purchases'])) ?>" class="block px-3 py-2 <?= $status === 'purchases' ? 'text-blue-700 bg-blue-50 font-medium' : 'text-gray-700 hover:bg-gray-50' ?>">Purchases</a>
          <a href="<?= esc($buildItemsUrl(['status' => 'services'])) ?>" class="block px-3 py-2 <?= $status === 'services' ? 'text-blue-700 bg-blue-50 font-medium' : 'text-gray-700 hover:bg-gray-50' ?>">Services</a>
          <?php if ($inventoryEnabled): ?>
            <a href="<?= esc($buildItemsUrl(['status' => 'inventory'])) ?>" class="block px-3 py-2 <?= $status === 'inventory' ? 'text-blue-700 bg-blue-50 font-medium' : 'text-gray-700 hover:bg-gray-50' ?>">Inventory Items</a>
            <a href="<?= esc($buildItemsUrl(['status' => 'non_inventory'])) ?>" class="block px-3 py-2 <?= $status === 'non_inventory' ? 'text-blue-700 bg-blue-50 font-medium' : 'text-gray-700 hover:bg-gray-50' ?>">Non-Inventory Items</a>
          <?php endif; ?>
        </div>
      </div>

      <div class="flex items-center gap-2">
        <a href="<?= site_url('inventory/items/new') ?>" class="h-8 px-3 rounded-md bg-blue-600 text-white text-sm inline-flex items-center gap-1 hover:bg-blue-700">
          <i data-lucide="plus" class="w-4 h-4"></i>
          New
        </a>

        <button type="button" id="open_items_search_btn" class="h-8 w-8 rounded-md border <?= $hasActiveSearch ? 'border-blue-300 bg-blue-50 text-blue-600' : 'border-gray-200 text-gray-600 hover:bg-gray-50' ?> inline-flex items-center justify-center" title="Search Items">
          <i data-lucide="search" class="w-4 h-4"></i>
        </button>

        <div id="items_more_menu" class="relative">
          <button type="button" id="items_more_btn" class="h-8 w-8 rounded-md border border-gray-200 text-gray-600 hover:bg-gray-50 inline-flex items-center justify-center" title="More">
            <i data-lucide="ellipsis" class="w-4 h-4"></i>
          </button>

          <div id="items_more_dropdown" class="hidden absolute right-0 top-full mt-2 w-56 bg-white border border-gray-200 rounded-lg shadow-lg z-20 py-1 text-sm">
            <button type="button" id="items_sort_toggle" class="w-full px-3 py-2 text-left text-gray-700 hover:bg-gray-50 inline-flex items-center justify-between">
              <span class="inline-flex items-center gap-2">
                <i data-lucide="arrow-up-down" class="w-4 h-4 text-blue-600"></i>
                Sort by
              </span>
              <i id="items_sort_chevron" data-lucide="chevron-right" class="w-4 h-4 text-gray-400 transition-transform"></i>
            </button>

            <div id="items_sort_submenu" class="hidden border-t border-gray-100 border-b border-gray-100 py-1">
              <?php foreach ($sortMenu as $entry): ?>
                <?php
                  $field = (string) $entry['field'];
                  $active = $sort === $field;
                  $activeArrow = $dir === 'asc' ? 'arrow-up' : 'arrow-down';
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

            <button type="button" id="items_export_toggle" class="w-full px-3 py-2 text-left text-gray-700 hover:bg-gray-50 inline-flex items-center justify-between">
              <span class="inline-flex items-center gap-2">
                <i data-lucide="upload" class="w-4 h-4 text-blue-600"></i>
                Export
              </span>
              <i id="items_export_chevron" data-lucide="chevron-right" class="w-4 h-4 text-gray-400 transition-transform"></i>
            </button>
            <div id="items_export_submenu" class="hidden border-t border-gray-100 border-b border-gray-100 py-1">
              <button type="button" id="open_export_items_btn" class="block w-full text-left px-3 py-1.5 text-xs text-gray-700 hover:bg-gray-50">Export Items</button>
              <button type="button" id="open_export_current_view_btn" class="block w-full text-left px-3 py-1.5 text-xs text-gray-700 hover:bg-gray-50">Export Current View</button>
            </div>

            <a href="<?= site_url('inventory/items/preferences') ?>" class="px-3 py-2 text-gray-700 hover:bg-gray-50 inline-flex items-center gap-2 w-full">
              <i data-lucide="settings" class="w-4 h-4 text-blue-600"></i>
              Preferences
            </a>
            <a href="<?= esc($buildItemsUrl()) ?>" id="items_refresh_list" class="px-3 py-2 text-gray-700 hover:bg-gray-50 inline-flex items-center gap-2 w-full">
              <i data-lucide="refresh-cw" class="w-4 h-4 text-blue-600"></i>
              Refresh List
            </a>
          </div>
        </div>
      </div>
    </div>

    <form id="bulk_action_form" action="<?= site_url('inventory/items/bulk-action') ?>" method="post">
      <?= csrf_field() ?>
      <input type="hidden" name="bulk_action" id="bulk_action_input" value="">

      <div id="bulk_action_bar" class="hidden border-b border-gray-200 bg-slate-50/70 px-3 py-2">
        <div class="flex items-center justify-between gap-3">
          <div class="flex flex-wrap items-center gap-2">
            <button type="button" id="bulk_update_btn" class="h-8 px-3 rounded-md border border-gray-300 bg-white text-xs font-medium text-gray-700 hover:bg-gray-50">Bulk Update</button>

            <div id="new_transaction_menu" class="relative">
              <button type="button" id="new_transaction_btn" class="h-8 px-3 rounded-md border border-gray-300 bg-white text-xs font-medium text-gray-700 hover:bg-gray-50 inline-flex items-center gap-1">
                New Transaction
                <i data-lucide="chevron-down" class="w-3.5 h-3.5"></i>
              </button>
              <div id="new_transaction_dropdown" class="hidden absolute left-0 top-full mt-1 w-40 bg-white border border-gray-200 rounded-md shadow-lg py-1 z-30 text-xs">
                <a href="<?= site_url('sales/quotes') ?>" class="block px-3 py-2 text-gray-700 hover:bg-gray-50">Quote</a>
                <a href="<?= site_url('sales/orders') ?>" class="block px-3 py-2 text-gray-700 hover:bg-gray-50">Sales Order</a>
                <a href="<?= site_url('sales/invoices/new') ?>" class="block px-3 py-2 text-gray-700 hover:bg-gray-50">Invoice</a>
                <a href="javascript:void(0)" class="block px-3 py-2 text-gray-400 cursor-not-allowed">Purchase Order</a>
                <a href="javascript:void(0)" class="block px-3 py-2 text-gray-400 cursor-not-allowed">Bill</a>
              </div>
            </div>

            <button type="button" data-bulk-action="mark_active" class="bulk-action-btn h-8 px-3 rounded-md border border-gray-300 bg-white text-xs font-medium text-gray-700 hover:bg-gray-50">Mark as Active</button>
            <button type="button" data-bulk-action="mark_inactive" class="bulk-action-btn h-8 px-3 rounded-md border border-gray-300 bg-white text-xs font-medium text-gray-700 hover:bg-gray-50">Mark as Inactive</button>
            <button type="button" data-bulk-action="delete" class="bulk-action-btn h-8 px-3 rounded-md border border-red-300 bg-white text-xs font-medium text-red-600 hover:bg-red-50">Delete</button>

            <span class="inline-flex items-center gap-2 text-xs text-gray-700 ml-1">
              <span id="selected_count_badge" class="h-5 min-w-5 px-1.5 rounded-full bg-blue-100 text-blue-700 inline-flex items-center justify-center font-semibold">0</span>
              Selected
            </span>
          </div>

          <button type="button" id="clear_selection_btn" class="text-xs text-gray-500 hover:text-red-600 inline-flex items-center gap-1">
            <span>Esc</span>
            <i data-lucide="x" class="w-3.5 h-3.5"></i>
          </button>
        </div>
      </div>

      <div class="overflow-hidden">
        <table class="w-full table-fixed text-[13px] sm:text-sm">
          <colgroup>
            <col class="w-9">
            <col class="w-[18%]">
            <col class="w-[17%]">
            <col class="w-[12%]">
            <col class="w-[30%]">
            <col class="w-[12%]">
            <col class="w-[11%]">
          </colgroup>
          <thead class="bg-gray-50 text-[10px] sm:text-[11px] uppercase tracking-wide text-gray-500 border-b border-gray-200">
            <tr>
              <th class="px-2 sm:px-3 py-3 w-9 text-left"><input id="select_all_items" type="checkbox" class="rounded border-gray-300"></th>
              <th class="px-2 sm:px-3 py-3 text-left">Name</th>
              <th class="px-2 sm:px-3 py-3 text-left">Purchase Description</th>
              <th class="px-2 sm:px-3 py-3 text-right">Purchase Rate</th>
              <th class="px-2 sm:px-3 py-3 text-left">Description</th>
              <th class="px-2 sm:px-3 py-3 text-right">Rate</th>
              <th class="px-2 sm:px-3 py-3 text-left">Usage Unit</th>
            </tr>
          </thead>
          <tbody id="items_table_body" class="divide-y divide-gray-100">
            <?php if (! empty($items)): ?>
              <?php foreach ($items as $item): ?>
                <?php
                  $inactive = (int) ($item['is_active'] ?? 1) === 0;
                  $itemDetailQuery = http_build_query([
                    'status' => $status,
                    'sort' => $sort,
                    'dir' => $dir,
                  ]);
                  $itemDetailUrl = site_url('inventory/items/' . (int) $item['id']) . ($itemDetailQuery !== '' ? '?' . $itemDetailQuery : '');
                ?>
                <tr
                  class="js-item-row hover:bg-gray-50 cursor-pointer"
                  data-item-id="<?= (int) $item['id'] ?>"
                  data-is-active="<?= $inactive ? '0' : '1' ?>"
                  data-detail-url="<?= esc($itemDetailUrl) ?>"
                  tabindex="0"
                >
                  <td class="px-2 sm:px-3 py-2.5 align-middle">
                    <input type="checkbox" class="js-item-check rounded border-gray-300" name="selected_ids[]" value="<?= (int) $item['id'] ?>">
                  </td>
                  <td class="px-2 sm:px-3 py-2.5 align-middle" data-col="name">
                    <span class="js-item-name-link block truncate <?= $inactive ? 'text-gray-400 line-through' : 'text-blue-700' ?>">
                      <?= esc((string) ($item['name'] ?? '-')) ?>
                    </span>
                  </td>
                  <td class="px-2 sm:px-3 py-2.5 align-middle text-gray-600" data-col="purchase_description">
                    <span class="block truncate"><?= esc((string) ($item['purchase_description'] ?? '-')) ?></span>
                  </td>
                  <td class="px-2 sm:px-3 py-2.5 align-middle text-right text-gray-800 whitespace-nowrap" data-col="purchase_rate">Rs <?= number_format((float) ($item['purchase_rate'] ?? 0), 2) ?></td>
                  <td class="px-2 sm:px-3 py-2.5 align-middle text-gray-600" data-col="description">
                    <span class="block truncate"><?= esc((string) ($item['description'] ?? '-')) ?></span>
                  </td>
                  <td class="px-2 sm:px-3 py-2.5 align-middle text-right text-gray-900 whitespace-nowrap" data-col="sales_rate">Rs <?= number_format((float) ($item['sales_rate'] ?? 0), 2) ?></td>
                  <td class="px-2 sm:px-3 py-2.5 align-middle text-gray-700 whitespace-nowrap" data-col="unit"><?= esc((string) ($item['unit'] ?? '-')) ?></td>
                </tr>
              <?php endforeach; ?>
            <?php else: ?>
              <tr id="items_empty_state">
                <td colspan="7" class="px-4 py-6 text-center text-sm text-gray-400">No items found.</td>
              </tr>
            <?php endif; ?>
          </tbody>
        </table>
      </div>
    </form>

    <div id="bulk_update_modal" class="hidden fixed inset-0 z-50">
      <div class="absolute inset-0 bg-slate-900/55" data-bulk-update-close></div>
      <div class="relative z-10 mx-auto mt-10 w-[96%] max-w-xl rounded-lg border border-gray-200 bg-white shadow-2xl">
        <div class="h-12 px-4 border-b border-gray-200 flex items-center justify-between">
          <h3 class="text-xl font-medium text-gray-900">Bulk Update Items</h3>
          <button type="button" data-bulk-update-close class="h-7 w-7 inline-flex items-center justify-center rounded text-gray-400 hover:text-red-600">
            <i data-lucide="x" class="w-4 h-4"></i>
          </button>
        </div>

        <div class="px-4 py-5 space-y-4">
          <p class="text-sm text-gray-600">Choose a field from the dropdown and update with new information.</p>
          <div class="grid grid-cols-2 gap-3">
            <div>
              <label for="bulk_update_field" class="sr-only">Select field</label>
              <select id="bulk_update_field" class="w-full h-10 rounded-md border border-gray-300 px-3 text-sm">
                <option value="">Select a field</option>
                <option value="sales_description">Sales Description</option>
                <option value="sales_rate">Selling Price</option>
                <option value="sales_account">Sales Account</option>
                <option value="purchase_rate">Purchase Price</option>
                <option value="purchase_account">Purchase Account</option>
                <option value="purchase_description">Purchase Description</option>
              </select>
            </div>
            <div>
              <label for="bulk_update_value" class="sr-only">New value</label>
              <input id="bulk_update_value" type="text" class="w-full h-10 rounded-md border border-blue-400 px-3 text-sm focus:border-blue-500 focus:ring-blue-500" placeholder="Enter value">
            </div>
          </div>
          <p class="text-sm text-slate-500">
            <span class="font-medium">Note:</span> All selected items will be updated with the new information and you cannot undo this action.
          </p>
        </div>

        <div class="h-14 px-4 border-t border-gray-200 flex items-center gap-2">
          <button type="button" id="bulk_update_save_btn" class="h-8 px-4 rounded-md bg-blue-600 text-white text-sm hover:bg-blue-700">Update</button>
          <button type="button" data-bulk-update-close class="h-8 px-4 rounded-md border border-gray-300 text-sm text-gray-700 hover:bg-gray-50">Cancel</button>
        </div>
      </div>
    </div>

    <div id="items_search_modal" class="hidden fixed inset-0 z-[60]">
      <div class="absolute inset-0 bg-slate-900/45" data-items-search-close></div>
      <div class="relative z-10 mx-auto mt-4 w-[96%] max-w-[900px] rounded-lg border border-gray-200 bg-white shadow-2xl">
        <div class="h-12 px-4 border-b border-gray-200 flex items-center justify-between">
          <h3 class="text-xl font-medium text-slate-800">Search</h3>
          <button type="button" data-items-search-close class="h-7 w-7 inline-flex items-center justify-center rounded text-gray-400 hover:text-red-600">
            <i data-lucide="x" class="w-4 h-4"></i>
          </button>
        </div>

        <form id="items_search_form" action="<?= esc($itemsUrl) ?>" method="get" class="px-4 py-4 space-y-4">
          <input type="hidden" name="sort" value="<?= esc($sort) ?>">
          <input type="hidden" name="dir" value="<?= esc($dir) ?>">

          <div class="grid grid-cols-1 md:grid-cols-12 gap-3">
            <div class="md:col-span-1 flex items-center text-sm text-gray-700">Search</div>
            <div class="md:col-span-5">
              <select class="w-full h-10 rounded-md border border-gray-300 px-3 text-sm bg-gray-50 text-gray-700" disabled>
                <option selected>Items</option>
              </select>
            </div>

            <div class="md:col-span-1 flex items-center text-sm text-gray-700">Filter</div>
            <div class="md:col-span-5">
              <select name="status" class="w-full h-10 rounded-md border border-gray-300 px-3 text-sm">
                <option value="all" <?= $status === 'all' ? 'selected' : '' ?>>All</option>
                <option value="active" <?= $status === 'active' ? 'selected' : '' ?>>Active</option>
                <option value="inactive" <?= $status === 'inactive' ? 'selected' : '' ?>>Inactive</option>
                <option value="sales" <?= $status === 'sales' ? 'selected' : '' ?>>Sales</option>
                <option value="purchases" <?= $status === 'purchases' ? 'selected' : '' ?>>Purchases</option>
                <option value="services" <?= $status === 'services' ? 'selected' : '' ?>>Services</option>
              </select>
            </div>
          </div>

          <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
            <div>
              <label class="block text-xs text-gray-700 mb-1">Item Name</label>
              <input type="text" name="search_item_name" value="<?= esc((string) ($search['item_name'] ?? '')) ?>" class="w-full h-10 rounded-md border border-gray-300 px-3 text-sm">
            </div>
            <div>
              <label class="block text-xs text-gray-700 mb-1">Description</label>
              <input type="text" name="search_description" value="<?= esc((string) ($search['description'] ?? '')) ?>" class="w-full h-10 rounded-md border border-gray-300 px-3 text-sm">
            </div>
            <div>
              <label class="block text-xs text-gray-700 mb-1">Rate</label>
              <input type="number" step="0.01" name="search_rate" value="<?= esc((string) ($search['rate'] ?? '')) ?>" class="w-full h-10 rounded-md border border-gray-300 px-3 text-sm">
            </div>
            <div>
              <label class="block text-xs text-gray-700 mb-1">Purchase Rate</label>
              <input type="number" step="0.01" name="search_purchase_rate" value="<?= esc((string) ($search['purchase_rate'] ?? '')) ?>" class="w-full h-10 rounded-md border border-gray-300 px-3 text-sm">
            </div>
            <div>
              <label class="block text-xs text-gray-700 mb-1">Sales Account</label>
              <input type="text" name="search_sales_account" value="<?= esc((string) ($search['sales_account'] ?? '')) ?>" class="w-full h-10 rounded-md border border-gray-300 px-3 text-sm">
            </div>
            <div>
              <label class="block text-xs text-gray-700 mb-1">Purchase Account</label>
              <input type="text" name="search_purchase_account" value="<?= esc((string) ($search['purchase_account'] ?? '')) ?>" class="w-full h-10 rounded-md border border-gray-300 px-3 text-sm">
            </div>
            <div>
              <label class="block text-xs text-gray-700 mb-1">Usage Unit</label>
              <input type="text" name="search_unit" value="<?= esc((string) ($search['unit'] ?? '')) ?>" class="w-full h-10 rounded-md border border-gray-300 px-3 text-sm">
            </div>
          </div>
        </form>

        <div class="h-14 px-4 border-t border-gray-200 flex items-center justify-center gap-2">
          <button type="submit" form="items_search_form" class="h-8 px-4 rounded-md bg-blue-600 text-white text-sm hover:bg-blue-700">Search</button>
          <a href="<?= esc($buildItemsUrl([
            'search_item_name' => '',
            'search_description' => '',
            'search_rate' => '',
            'search_purchase_rate' => '',
            'search_sales_account' => '',
            'search_purchase_account' => '',
            'search_unit' => '',
          ])) ?>" class="h-8 px-4 rounded-md border border-gray-300 text-sm text-gray-700 hover:bg-gray-50 inline-flex items-center">Clear</a>
          <button type="button" data-items-search-close class="h-8 px-4 rounded-md border border-gray-300 text-sm text-gray-700 hover:bg-gray-50">Cancel</button>
        </div>
      </div>
    </div>

    <div id="items_export_modal" class="hidden fixed inset-0 z-[60]">
      <div class="absolute inset-0 bg-slate-900/45" data-export-close></div>
      <div class="relative z-10 mx-auto mt-4 w-[96%] max-w-[980px] rounded-lg border border-gray-200 bg-white shadow-2xl">
        <div class="h-12 px-4 border-b border-gray-200 flex items-center justify-between">
          <h3 id="export_modal_title" class="text-2xl font-normal text-slate-800 leading-none">Export Items</h3>
          <button type="button" data-export-close class="h-7 w-7 inline-flex items-center justify-center rounded text-gray-400 hover:text-red-600">
            <i data-lucide="x" class="w-4 h-4"></i>
          </button>
        </div>

        <form id="items_export_form" method="get" action="<?= esc($exportDownloadUrl) ?>" class="px-4 py-3 space-y-3">
          <input type="hidden" name="scope" id="export_scope_input" value="all">
          <input type="hidden" name="status" value="<?= esc($status) ?>">
          <input type="hidden" name="sort" value="<?= esc($sort) ?>">
          <input type="hidden" name="dir" value="<?= esc($dir) ?>">

          <div class="rounded-md border border-blue-100 bg-blue-50 px-3 py-2 text-sm text-slate-700 inline-flex items-start gap-2 w-full">
            <i data-lucide="info" class="w-4 h-4 text-blue-600 mt-0.5 shrink-0"></i>
            <span id="export_modal_info">You can export your data in CSV, XLS or XLSX format.</span>
          </div>

          <div class="grid grid-cols-1 lg:grid-cols-2 gap-4">
            <div id="export_items_extended" class="space-y-3">
              <div>
                <label for="export_module" class="block text-sm text-red-500 mb-1">Module*</label>
                <select id="export_module" name="module" class="w-full h-10 rounded-md border border-gray-300 px-3 text-sm">
                  <option value="items" selected>Items</option>
                </select>
              </div>

              <div class="space-y-1">
                <label class="inline-flex items-center gap-2 text-sm text-slate-700">
                  <input type="radio" name="date_selection" value="all" class="border-gray-300 text-blue-600 focus:ring-blue-500" checked>
                  All Items
                </label>
                <label class="inline-flex items-center gap-2 text-sm text-slate-700">
                  <input type="radio" name="date_selection" value="period" class="border-gray-300 text-blue-600 focus:ring-blue-500">
                  Specific Period
                </label>
              </div>

              <div id="export_period_fields" class="hidden grid grid-cols-1 md:grid-cols-2 gap-2 pt-1">
                <div>
                  <label for="export_date_from" class="block text-xs text-slate-600 mb-1">From Date</label>
                  <input id="export_date_from" name="date_from" type="date" max="<?= esc($todayDate) ?>" class="w-full h-10 rounded-md border border-gray-300 px-3 text-sm">
                </div>
                <div>
                  <label for="export_date_to" class="block text-xs text-slate-600 mb-1">To Date</label>
                  <input id="export_date_to" name="date_to" type="date" max="<?= esc($todayDate) ?>" class="w-full h-10 rounded-md border border-gray-300 px-3 text-sm">
                </div>
              </div>

              <div>
                <label for="export_template" class="block text-sm text-slate-700 mb-1">Export Template <span class="text-slate-400" title="Choose column set for export">i</span></label>
                <select id="export_template" name="export_template" class="w-full h-10 rounded-md border border-gray-300 px-3 text-sm">
                  <option value="" selected>Select an Export Template</option>
                  <option value="default">Default</option>
                  <option value="detailed">Detailed</option>
                </select>
              </div>
            </div>

            <div>
              <div class="space-y-3">
                <div>
                  <label for="export_decimal_format" class="block text-sm text-red-500 mb-1">Decimal Format*</label>
                  <select id="export_decimal_format" name="decimal_format" class="w-full h-10 rounded-md border border-gray-300 px-3 text-sm">
                    <option value="1234567.89" selected>1234567.89</option>
                    <option value="1,234,567.89">1,234,567.89</option>
                    <option value="12,34,567.89">12,34,567.89</option>
                  </select>
                </div>

                <div class="space-y-1">
                  <div class="text-sm text-red-500">Export File Format*</div>
                  <label class="inline-flex items-center gap-2 text-sm text-slate-700 w-full">
                    <input type="radio" name="file_format" value="csv" class="border-gray-300 text-blue-600 focus:ring-blue-500" checked>
                    CSV (Comma Separated Value)
                  </label>
                  <label class="inline-flex items-center gap-2 text-sm text-slate-700 w-full">
                    <input type="radio" name="file_format" value="xls" class="border-gray-300 text-blue-600 focus:ring-blue-500">
                    XLS (Microsoft Excel 1997-2004 Compatible)
                  </label>
                  <label class="inline-flex items-center gap-2 text-sm text-slate-700 w-full">
                    <input type="radio" name="file_format" value="xlsx" class="border-gray-300 text-blue-600 focus:ring-blue-500">
                    XLSX (Microsoft Excel)
                  </label>
                </div>

                <label id="export_include_pii_row" class="inline-flex items-start gap-2 text-sm text-slate-700">
                  <input type="checkbox" name="include_pii" value="1" class="mt-0.5 border-gray-300 text-blue-600 focus:ring-blue-500">
                  Include Sensitive Personally Identifiable Information (PII) while exporting.
                </label>

                <div>
                  <label for="export_file_password" class="block text-sm text-slate-700 mb-1">File Protection Password</label>
                  <div class="relative">
                    <input id="export_file_password" name="file_password" type="password" class="w-full h-10 rounded-md border border-gray-300 px-3 pr-10 text-sm" autocomplete="new-password">
                    <button type="button" id="export_password_toggle" class="absolute right-2 top-1/2 -translate-y-1/2 text-slate-400 hover:text-slate-700">
                      <i data-lucide="eye" class="w-4 h-4"></i>
                    </button>
                  </div>
                  <p class="mt-1 text-[11px] text-slate-400">Your password must be at least 12 characters and include one uppercase letter, lowercase letter, number, and special character.</p>
                </div>
              </div>
            </div>
          </div>

          <p id="export_modal_note" class="text-sm text-slate-500 pt-1 border-t border-gray-200">
            Note: You can export only the first 25,000 rows. If you have more rows, please initiate a backup for your organization data and download it. <a href="javascript:void(0)" class="text-blue-600 hover:underline">Backup Your Data</a>
          </p>
        </form>

        <div class="h-14 px-4 border-t border-gray-200 flex items-center gap-2">
          <button type="submit" form="items_export_form" class="h-8 px-4 rounded-md bg-blue-600 text-white text-sm hover:bg-blue-700">Export</button>
          <button type="button" data-export-close class="h-8 px-4 rounded-md border border-gray-300 text-sm text-gray-700 hover:bg-gray-50">Cancel</button>
        </div>
      </div>
    </div>
  </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
  const setupDropdown = (menuId, buttonId, dropdownId) => {
    const menu = document.getElementById(menuId);
    const button = document.getElementById(buttonId);
    const dropdown = document.getElementById(dropdownId);
    if (!menu || !button || !dropdown) {
      return;
    }

    const close = () => dropdown.classList.add('hidden');

    button.addEventListener('click', function (event) {
      event.preventDefault();
      event.stopPropagation();
      dropdown.classList.toggle('hidden');
    });

    document.addEventListener('click', function (event) {
      if (menu.contains(event.target)) {
        return;
      }
      close();
    });

    document.addEventListener('keydown', function (event) {
      if (event.key === 'Escape') {
        close();
      }
    });
  };

  setupDropdown('items_more_menu', 'items_more_btn', 'items_more_dropdown');
  setupDropdown('items_status_menu', 'items_status_btn', 'items_status_dropdown');
  setupDropdown('new_transaction_menu', 'new_transaction_btn', 'new_transaction_dropdown');

  const sortToggle = document.getElementById('items_sort_toggle');
  const sortSubmenu = document.getElementById('items_sort_submenu');
  const sortChevron = document.getElementById('items_sort_chevron');
  const exportToggle = document.getElementById('items_export_toggle');
  const exportSubmenu = document.getElementById('items_export_submenu');
  const exportChevron = document.getElementById('items_export_chevron');
  const openItemsSearchBtn = document.getElementById('open_items_search_btn');
  const itemsSearchModal = document.getElementById('items_search_modal');
  const itemsSearchForm = document.getElementById('items_search_form');
  const openExportItemsBtn = document.getElementById('open_export_items_btn');
  const openExportCurrentViewBtn = document.getElementById('open_export_current_view_btn');
  const exportModal = document.getElementById('items_export_modal');
  const exportForm = document.getElementById('items_export_form');
  const exportScopeInput = document.getElementById('export_scope_input');
  const exportPeriodFields = document.getElementById('export_period_fields');
  const exportDateFrom = document.getElementById('export_date_from');
  const exportDateTo = document.getElementById('export_date_to');
  const exportPasswordInput = document.getElementById('export_file_password');
  const exportPasswordToggle = document.getElementById('export_password_toggle');
  const exportDateSelectionInputs = Array.from(document.querySelectorAll('input[name="date_selection"]'));
  const exportModalTitle = document.getElementById('export_modal_title');
  const exportModalInfo = document.getElementById('export_modal_info');
  const exportModalNote = document.getElementById('export_modal_note');
  const exportModuleInput = document.getElementById('export_module');
  const exportTemplateInput = document.getElementById('export_template');
  const exportItemsExtended = document.getElementById('export_items_extended');
  const exportIncludePiiRow = document.getElementById('export_include_pii_row');
  const exportIncludePiiInput = exportForm?.querySelector('input[name="include_pii"]') || null;
  const exportDecimalFormatInput = document.getElementById('export_decimal_format');
  let exportMode = 'all';

  const closeSubmenus = () => {
    sortSubmenu?.classList.add('hidden');
    sortChevron?.classList.remove('rotate-90');
    exportSubmenu?.classList.add('hidden');
    exportChevron?.classList.remove('rotate-90');
  };

  const toggleSubmenu = (target, chevron) => {
    const willOpen = target?.classList.contains('hidden');
    closeSubmenus();
    if (willOpen) {
      target?.classList.remove('hidden');
      chevron?.classList.add('rotate-90');
    }
  };

  sortToggle?.addEventListener('click', function (event) {
    event.preventDefault();
    event.stopPropagation();
    toggleSubmenu(sortSubmenu, sortChevron);
  });

  exportToggle?.addEventListener('click', function (event) {
    event.preventDefault();
    event.stopPropagation();
    toggleSubmenu(exportSubmenu, exportChevron);
  });

  document.addEventListener('click', function () {
    if (document.getElementById('items_more_dropdown')?.classList.contains('hidden')) {
      closeSubmenus();
    }
  });

  document.addEventListener('keydown', function (event) {
    if (event.key === 'Escape') {
      closeSubmenus();
    }
  });

  document.getElementById('items_refresh_list')?.addEventListener('click', closeSubmenus);
  document.querySelectorAll('#items_sort_submenu a, #items_export_submenu a, #items_export_submenu button').forEach((link) => {
    link.addEventListener('click', closeSubmenus);
  });

  const openItemsSearchModal = () => {
    if (!itemsSearchModal) {
      return;
    }
    closeSubmenus();
    itemsSearchModal.classList.remove('hidden');
    window.setTimeout(() => {
      itemsSearchForm?.querySelector('input[name="search_item_name"]')?.focus();
    }, 10);
  };

  const closeItemsSearchModal = () => {
    if (!itemsSearchModal) {
      return;
    }
    itemsSearchModal.classList.add('hidden');
  };

  openItemsSearchBtn?.addEventListener('click', openItemsSearchModal);
  document.querySelectorAll('[data-items-search-close]').forEach((button) => {
    button.addEventListener('click', closeItemsSearchModal);
  });

  const setExportModeUi = (mode) => {
    exportMode = mode === 'current' ? 'current' : 'all';
    const isCurrent = exportMode === 'current';

    if (exportModalTitle) {
      exportModalTitle.textContent = isCurrent ? 'Export Current View' : 'Export Items';
    }
    if (exportModalInfo) {
      exportModalInfo.textContent = isCurrent
        ? 'Only the current view with its visible columns will be exported in CSV or XLS format.'
        : 'You can export your data in CSV, XLS or XLSX format.';
    }
    if (exportModalNote) {
      exportModalNote.innerHTML = isCurrent
        ? 'Note: You can export only the first 10,000 rows. If you have more rows, please initiate a backup for your organization data and download it. <a href="javascript:void(0)" class="text-blue-600 hover:underline">Backup Your Data</a>'
        : 'Note: You can export only the first 25,000 rows. If you have more rows, please initiate a backup for your organization data and download it. <a href="javascript:void(0)" class="text-blue-600 hover:underline">Backup Your Data</a>';
    }

    if (exportItemsExtended) {
      exportItemsExtended.classList.toggle('hidden', isCurrent);
      exportItemsExtended.querySelectorAll('input, select, textarea').forEach((field) => {
        field.disabled = isCurrent;
      });
    }

    if (exportIncludePiiRow) {
      exportIncludePiiRow.classList.toggle('hidden', isCurrent);
    }
    if (exportIncludePiiInput) {
      exportIncludePiiInput.disabled = isCurrent;
      if (isCurrent) {
        exportIncludePiiInput.checked = false;
      }
    }

    if (isCurrent) {
      exportDateSelectionInputs.forEach((input) => {
        input.checked = input.value === 'all';
      });
      if (exportDateFrom) {
        exportDateFrom.value = '';
      }
      if (exportDateTo) {
        exportDateTo.value = '';
      }
      if (exportTemplateInput) {
        exportTemplateInput.value = '';
      }
    }
  };

  const syncPeriodInputs = () => {
    if (exportMode === 'current') {
      if (exportPeriodFields) {
        exportPeriodFields.classList.add('hidden');
      }
      if (exportDateFrom) {
        exportDateFrom.required = false;
      }
      if (exportDateTo) {
        exportDateTo.required = false;
      }
      return;
    }

    const isPeriod = exportDateSelectionInputs.some((input) => input.checked && input.value === 'period');
    if (exportPeriodFields) {
      exportPeriodFields.classList.toggle('hidden', !isPeriod);
    }
    if (exportDateFrom) {
      exportDateFrom.required = isPeriod;
      if (!isPeriod) {
        exportDateFrom.value = '';
      }
    }
    if (exportDateTo) {
      exportDateTo.required = isPeriod;
      if (!isPeriod) {
        exportDateTo.value = '';
      }
    }
  };

  const openExportModal = (scope) => {
    if (!exportModal) {
      return;
    }
    const resolvedScope = scope === 'current' ? 'current' : 'all';
    if (exportScopeInput) {
      exportScopeInput.value = resolvedScope;
    }
    setExportModeUi(resolvedScope);
    exportModal.classList.remove('hidden');
    syncPeriodInputs();
    window.setTimeout(() => {
      const focusTarget = resolvedScope === 'current' ? exportDecimalFormatInput : exportModuleInput;
      focusTarget?.focus();
    }, 10);
  };

  const closeExportModal = () => {
    if (!exportModal) {
      return;
    }
    exportModal.classList.add('hidden');
  };

  openExportItemsBtn?.addEventListener('click', function () {
    openExportModal('all');
  });

  openExportCurrentViewBtn?.addEventListener('click', function () {
    openExportModal('current');
  });

  document.querySelectorAll('[data-export-close]').forEach((button) => {
    button.addEventListener('click', closeExportModal);
  });

  exportDateSelectionInputs.forEach((input) => {
    input.addEventListener('change', syncPeriodInputs);
  });
  setExportModeUi('all');
  syncPeriodInputs();

  exportPasswordToggle?.addEventListener('click', function () {
    if (!exportPasswordInput) {
      return;
    }
    const show = exportPasswordInput.type === 'password';
    exportPasswordInput.type = show ? 'text' : 'password';
    const icon = exportPasswordToggle.querySelector('[data-lucide]');
    if (icon) {
      icon.setAttribute('data-lucide', show ? 'eye-off' : 'eye');
      if (window.lucide) {
        window.lucide.createIcons();
      }
    }
  });

  exportForm?.addEventListener('submit', function (event) {
    if ((exportScopeInput?.value || 'all') === 'current') {
      return;
    }

    const isPeriod = exportDateSelectionInputs.some((input) => input.checked && input.value === 'period');
    if (!isPeriod) {
      return;
    }

    const from = exportDateFrom?.value ?? '';
    const to = exportDateTo?.value ?? '';
    if (from === '' || to === '') {
      event.preventDefault();
      showToast('Please select From Date and To Date.', 'error');
      return;
    }
    if (from > to) {
      event.preventDefault();
      showToast('From Date cannot be after To Date.', 'error');
    }
  });

  const bulkForm = document.getElementById('bulk_action_form');
  const bulkBar = document.getElementById('bulk_action_bar');
  const selectAll = document.getElementById('select_all_items');
  const countBadge = document.getElementById('selected_count_badge');
  const clearSelectionBtn = document.getElementById('clear_selection_btn');
  const bulkActionButtons = document.querySelectorAll('.bulk-action-btn');
  const bulkUpdateBtn = document.getElementById('bulk_update_btn');
  const bulkUpdateModal = document.getElementById('bulk_update_modal');
  const bulkUpdateField = document.getElementById('bulk_update_field');
  const bulkUpdateValue = document.getElementById('bulk_update_value');
  const bulkUpdateSaveBtn = document.getElementById('bulk_update_save_btn');
  const tableBody = document.getElementById('items_table_body');
  const toastContainer = document.getElementById('items_toast_container');
  const currentStatus = <?= json_encode($status) ?>;
  let bulkRequestInProgress = false;

  const bulkUpdateFieldConfig = {
    sales_description: { type: 'text', placeholder: 'Enter sales description' },
    sales_rate: { type: 'number', step: '0.01', placeholder: 'Enter rate' },
    sales_account: { type: 'text', placeholder: 'Enter sales account' },
    purchase_rate: { type: 'number', step: '0.01', placeholder: 'Enter purchase price' },
    purchase_account: { type: 'text', placeholder: 'Enter purchase account' },
    purchase_description: { type: 'text', placeholder: 'Enter purchase description' },
  };

  const rowChecks = () => Array.from(document.querySelectorAll('.js-item-check'));
  const selectedIds = () => rowChecks()
    .filter((checkbox) => checkbox.checked)
    .map((checkbox) => Number(checkbox.value))
    .filter((id) => Number.isFinite(id) && id > 0);

  const formatCurrency = (value) => {
    const amount = Number(value);
    if (!Number.isFinite(amount)) {
      return 'Rs 0.00';
    }
    return `Rs ${amount.toLocaleString('en-IN', { minimumFractionDigits: 2, maximumFractionDigits: 2 })}`;
  };

  const escapeHtml = (value) => {
    return String(value)
      .replace(/&/g, '&amp;')
      .replace(/</g, '&lt;')
      .replace(/>/g, '&gt;')
      .replace(/"/g, '&quot;')
      .replace(/'/g, '&#39;');
  };

  const showToast = (message, variant = 'success') => {
    if (!toastContainer) {
      return;
    }

    const palette = variant === 'error'
      ? 'border-red-200 bg-red-50 text-red-700'
      : 'border-emerald-200 bg-emerald-50 text-emerald-700';

    const toast = document.createElement('div');
    toast.className = `min-w-[260px] max-w-sm rounded-md border px-3 py-2 text-sm shadow-lg pointer-events-auto transition-all duration-200 translate-y-[-8px] opacity-0 ${palette}`;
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

  const syncCsrfToken = (data) => {
    if (!bulkForm || !data || !data.csrf || !data.csrf.name || typeof data.csrf.hash !== 'string') {
      return;
    }

    let csrfInput = bulkForm.querySelector(`input[name="${data.csrf.name}"]`);
    if (!csrfInput) {
      csrfInput = document.createElement('input');
      csrfInput.type = 'hidden';
      csrfInput.name = data.csrf.name;
      bulkForm.prepend(csrfInput);
    }
    csrfInput.value = data.csrf.hash;
  };

  const ensureEmptyStateRow = () => {
    if (!tableBody) {
      return;
    }

    const hasRows = tableBody.querySelector('.js-item-row') !== null;
    const existingEmptyRow = document.getElementById('items_empty_state');

    if (!hasRows && !existingEmptyRow) {
      const tr = document.createElement('tr');
      tr.id = 'items_empty_state';
      tr.innerHTML = '<td colspan="7" class="px-4 py-6 text-center text-sm text-gray-400">No items found.</td>';
      tableBody.appendChild(tr);
    }

    if (hasRows && existingEmptyRow) {
      existingEmptyRow.remove();
    }
  };

  const setNameActiveState = (row, isActive) => {
    const nameLink = row.querySelector('.js-item-name-link');
    if (!nameLink) {
      return;
    }

    row.dataset.isActive = isActive ? '1' : '0';
    nameLink.classList.toggle('text-gray-400', !isActive);
    nameLink.classList.toggle('line-through', !isActive);
    nameLink.classList.toggle('text-blue-700', isActive);
  };

  const buildDetailUrlWithSelection = (row) => {
    const baseUrl = row?.dataset?.detailUrl || '';
    if (baseUrl === '') {
      return '';
    }

    const ids = selectedIds();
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

  const updateRowFieldCell = (row, field, value) => {
    if (!row) {
      return;
    }

    if (field === 'sales_rate') {
      const cell = row.querySelector('[data-col="sales_rate"]');
      if (cell) {
        cell.textContent = formatCurrency(value);
      }
      return;
    }

    if (field === 'purchase_rate') {
      const cell = row.querySelector('[data-col="purchase_rate"]');
      if (cell) {
        cell.textContent = formatCurrency(value);
      }
      return;
    }

    const printable = String(value ?? '').trim() === '' ? '-' : String(value);
    const targetField = field === 'unit'
      ? 'unit'
      : field === 'description'
        ? 'description'
        : field === 'purchase_description'
          ? 'purchase_description'
          : null;

    if (!targetField) {
      return;
    }

    const cell = row.querySelector(`[data-col="${targetField}"]`);
    if (cell) {
      cell.textContent = printable;
    }
  };

  const updateSelectionUi = () => {
    const allRows = rowChecks();
    const selectedRows = allRows.filter((checkbox) => checkbox.checked);
    const count = selectedRows.length;

    allRows.forEach((checkbox) => {
      const row = checkbox.closest('.js-item-row');
      if (row) {
        row.classList.toggle('bg-blue-50/50', checkbox.checked);
      }
    });

    if (countBadge) {
      countBadge.textContent = String(count);
    }
    if (bulkBar) {
      bulkBar.classList.toggle('hidden', count === 0);
    }
    if (selectAll) {
      selectAll.checked = allRows.length > 0 && count === allRows.length;
      selectAll.indeterminate = count > 0 && count < allRows.length;
    }
  };

  const clearSelection = () => {
    if (selectAll) {
      selectAll.checked = false;
      selectAll.indeterminate = false;
    }
    rowChecks().forEach((checkbox) => {
      checkbox.checked = false;
    });
    updateSelectionUi();
  };

  selectAll?.addEventListener('change', function () {
    rowChecks().forEach((checkbox) => {
      checkbox.checked = selectAll.checked;
    });
    updateSelectionUi();
  });

  rowChecks().forEach((checkbox) => {
    checkbox.addEventListener('change', updateSelectionUi);
  });

  tableBody?.addEventListener('click', function (event) {
    if (!(event.target instanceof Element)) {
      return;
    }
    if (event.target.closest('a, button, input, select, textarea, label')) {
      return;
    }

    const row = event.target.closest('.js-item-row');
    if (!(row instanceof HTMLElement)) {
      return;
    }

    const detailUrl = buildDetailUrlWithSelection(row);
    if (detailUrl !== '') {
      window.location.href = detailUrl;
    }
  });

  tableBody?.addEventListener('keydown', function (event) {
    if (event.key !== 'Enter' && event.key !== ' ') {
      return;
    }
    if (!(event.target instanceof HTMLElement) || !event.target.classList.contains('js-item-row')) {
      return;
    }
    event.preventDefault();

    const detailUrl = buildDetailUrlWithSelection(event.target);
    if (detailUrl !== '') {
      window.location.href = detailUrl;
    }
  });

  clearSelectionBtn?.addEventListener('click', clearSelection);

  const openBulkUpdateModal = () => {
    if (!bulkUpdateModal) {
      return;
    }
    bulkUpdateModal.classList.remove('hidden');
    syncBulkUpdateInputMeta();
    window.setTimeout(() => {
      bulkUpdateField?.focus();
    }, 10);
  };

  const closeBulkUpdateModal = () => {
    if (!bulkUpdateModal) {
      return;
    }
    bulkUpdateModal.classList.add('hidden');
    if (bulkUpdateField) {
      bulkUpdateField.value = '';
    }
    if (bulkUpdateValue) {
      bulkUpdateValue.value = '';
      bulkUpdateValue.type = 'text';
      bulkUpdateValue.removeAttribute('step');
      bulkUpdateValue.placeholder = 'Enter value';
    }
  };

  const syncBulkUpdateInputMeta = () => {
    if (!bulkUpdateField || !bulkUpdateValue) {
      return;
    }

    const field = bulkUpdateField.value;
    const meta = bulkUpdateFieldConfig[field] || { type: 'text', placeholder: 'Enter value' };
    bulkUpdateValue.type = meta.type || 'text';
    if (meta.step) {
      bulkUpdateValue.step = meta.step;
    } else {
      bulkUpdateValue.removeAttribute('step');
    }
    bulkUpdateValue.placeholder = meta.placeholder || 'Enter value';
  };

  const setBulkBusy = (isBusy) => {
    bulkRequestInProgress = isBusy;
    bulkActionButtons.forEach((button) => {
      button.disabled = isBusy;
      button.classList.toggle('opacity-60', isBusy);
      button.classList.toggle('cursor-not-allowed', isBusy);
    });

    if (bulkUpdateBtn) {
      bulkUpdateBtn.disabled = isBusy;
      bulkUpdateBtn.classList.toggle('opacity-60', isBusy);
      bulkUpdateBtn.classList.toggle('cursor-not-allowed', isBusy);
    }
    if (bulkUpdateSaveBtn) {
      bulkUpdateSaveBtn.disabled = isBusy;
      bulkUpdateSaveBtn.classList.toggle('opacity-60', isBusy);
      bulkUpdateSaveBtn.classList.toggle('cursor-not-allowed', isBusy);
    }
  };

  const shouldRemoveOnStatusChange = (action) => {
    if (action === 'mark_inactive' && currentStatus === 'active') {
      return true;
    }
    if (action === 'mark_active' && currentStatus === 'inactive') {
      return true;
    }
    return false;
  };

  const applyBulkActionResult = (action, payload) => {
    if (!tableBody) {
      return;
    }

    const affectedIds = Array.isArray(payload?.affected_ids)
      ? payload.affected_ids.map((id) => Number(id)).filter((id) => Number.isFinite(id) && id > 0)
      : selectedIds();

    const rows = affectedIds
      .map((id) => tableBody.querySelector(`.js-item-row[data-item-id="${id}"]`))
      .filter((row) => row instanceof HTMLElement);

    if (action === 'delete') {
      rows.forEach((row) => row.remove());
      ensureEmptyStateRow();
      clearSelection();
      return;
    }

    if (action === 'mark_active' || action === 'mark_inactive') {
      const makeActive = action === 'mark_active';
      rows.forEach((row) => {
        setNameActiveState(row, makeActive);
        if (shouldRemoveOnStatusChange(action)) {
          row.remove();
        }
      });
      ensureEmptyStateRow();
      clearSelection();
      return;
    }

    if (action === 'bulk_update') {
      const field = String(payload?.field || '');
      const value = payload?.display_value ?? '';
      rows.forEach((row) => updateRowFieldCell(row, field, value));
      clearSelection();
    }
  };

  const sendBulkAction = async (action, extraPayload = {}) => {
    if (!bulkForm || bulkRequestInProgress) {
      return false;
    }

    const ids = selectedIds();
    if (ids.length === 0) {
      showToast('Select at least one item first.', 'error');
      return false;
    }

    setBulkBusy(true);
    try {
      const formData = new FormData(bulkForm);
      formData.set('bulk_action', action);
      Object.entries(extraPayload).forEach(([key, value]) => {
        formData.set(key, value);
      });

      const response = await fetch(bulkForm.action, {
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

      syncCsrfToken(data);
      if (!response.ok || data.success !== true) {
        throw new Error(data.message || 'Unable to process this action.');
      }

      applyBulkActionResult(action, data);
      showToast(data.message || 'Action completed.');
      return true;
    } catch (error) {
      showToast(error instanceof Error ? error.message : 'Unable to process this action.', 'error');
      return false;
    } finally {
      setBulkBusy(false);
    }
  };

  document.addEventListener('keydown', function (event) {
    if (event.key === 'Escape') {
      if (itemsSearchModal && !itemsSearchModal.classList.contains('hidden')) {
        closeItemsSearchModal();
        return;
      }
      if (exportModal && !exportModal.classList.contains('hidden')) {
        closeExportModal();
        return;
      }
      if (bulkUpdateModal && !bulkUpdateModal.classList.contains('hidden')) {
        closeBulkUpdateModal();
        return;
      }
      clearSelection();
    }
  });

  bulkActionButtons.forEach((button) => {
    button.addEventListener('click', async function () {
      const action = button.getAttribute('data-bulk-action') || '';
      if (action === '') {
        return;
      }

      if (action === 'delete' && !window.confirm('Delete selected items?')) {
        return;
      }

      await sendBulkAction(action);
    });
  });

  bulkUpdateBtn?.addEventListener('click', function () {
    if (selectedIds().length === 0) {
      showToast('Select at least one item first.', 'error');
      return;
    }
    openBulkUpdateModal();
  });

  bulkUpdateField?.addEventListener('change', syncBulkUpdateInputMeta);
  document.querySelectorAll('[data-bulk-update-close]').forEach((button) => {
    button.addEventListener('click', closeBulkUpdateModal);
  });

  bulkUpdateSaveBtn?.addEventListener('click', async function () {
    const field = (bulkUpdateField?.value || '').trim();
    const value = bulkUpdateValue?.value ?? '';

    if (field === '') {
      showToast('Select a field to update.', 'error');
      return;
    }
    if (value.trim() === '') {
      showToast('Enter a value for update.', 'error');
      return;
    }

    const ok = await sendBulkAction('bulk_update', {
      bulk_field: field,
      bulk_value: value,
    });
    if (ok) {
      closeBulkUpdateModal();
    }
  });

  ensureEmptyStateRow();
  updateSelectionUi();
});
</script>

<?= $this->endSection() ?>
