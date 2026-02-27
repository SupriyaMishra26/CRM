<?= $this->extend('layouts/main') ?>
<?= $this->section('content') ?>

<?php
$priceLists = is_array($priceLists ?? null) ? $priceLists : [];
$itemCountByList = is_array($itemCountByList ?? null) ? $itemCountByList : [];
$filterType = (string) ($filterType ?? 'all');
$filterStatus = (string) ($filterStatus ?? 'all');
$searchQuery = (string) ($searchQuery ?? '');
$sortField = (string) ($sortField ?? 'created_time');
$sortDir = (string) ($sortDir ?? 'desc');
$hasActiveSearch = trim($searchQuery) !== '';
$typeTitle = 'All Price Lists';
if ($filterType === 'sales') {
  $typeTitle = 'Sales Price Lists';
} elseif ($filterType === 'purchases') {
  $typeTitle = 'Purchase Price Lists';
}

$buildIndexUrl = static function (array $override = []) use ($filterType, $filterStatus, $searchQuery, $sortField, $sortDir): string {
  $params = [
    'type' => $filterType,
    'status' => $filterStatus,
    'q' => $searchQuery,
    'sort' => $sortField,
    'dir' => $sortDir,
  ];
  foreach ($override as $key => $value) {
    if ($value === null || $value === '') {
      unset($params[$key]);
      continue;
    }
    $params[$key] = $value;
  }
  return site_url('inventory/price-lists') . '?' . http_build_query($params);
};

$sortUrl = static function (string $field, string $defaultDir) use ($buildIndexUrl, $sortField, $sortDir): string {
  $nextDir = $defaultDir;
  if ($sortField === $field) {
    $nextDir = $sortDir === 'asc' ? 'desc' : 'asc';
  }
  return $buildIndexUrl(['sort' => $field, 'dir' => $nextDir]);
};

$formatDateTime = static function (?string $value): string {
  if (! is_string($value) || trim($value) === '') {
    return '-';
  }
  try {
    return (new DateTime($value))->format('d/m/Y h:i A');
  } catch (Throwable $e) {
    return $value;
  }
};
?>

<div class="w-full space-y-4">
  <?php if (session('success')): ?>
    <div class="rounded-md border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-700"><?= esc(session('success')) ?></div>
  <?php endif; ?>
  <?php if (session('error')): ?>
    <div class="rounded-md border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700"><?= esc(session('error')) ?></div>
  <?php endif; ?>
  <?php if (session('errors')): ?>
    <div class="rounded-md border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700">
      <?php foreach ((array) session('errors') as $err): ?>
        <div><?= esc((string) $err) ?></div>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>

  <div class="bg-white rounded-xl border border-gray-200 shadow-sm overflow-visible">
    <div class="h-14 px-4 border-b border-gray-200 flex items-center justify-between gap-3">
      <div id="price_lists_type_menu" class="relative">
        <button id="price_lists_type_btn" type="button" class="text-xl font-semibold text-gray-900 inline-flex items-center gap-1">
          <?= esc($typeTitle) ?>
          <i data-lucide="chevron-down" class="w-4 h-4 text-blue-600"></i>
        </button>
        <div id="price_lists_type_dropdown" class="hidden absolute left-0 top-full mt-2 w-52 bg-white border border-gray-200 rounded-lg shadow-lg z-30 py-1 text-sm">
          <a href="<?= esc($buildIndexUrl(['type' => 'all'])) ?>" class="block px-3 py-2 <?= $filterType === 'all' ? 'bg-blue-500 text-white' : 'text-gray-700 hover:bg-gray-50' ?>">All Price Lists</a>
          <a href="<?= esc($buildIndexUrl(['type' => 'sales'])) ?>" class="block px-3 py-2 <?= $filterType === 'sales' ? 'bg-blue-500 text-white' : 'text-gray-700 hover:bg-gray-50' ?>">Sales Price Lists</a>
          <a href="<?= esc($buildIndexUrl(['type' => 'purchases'])) ?>" class="block px-3 py-2 <?= $filterType === 'purchases' ? 'bg-blue-500 text-white' : 'text-gray-700 hover:bg-gray-50' ?>">Purchase Price Lists</a>
        </div>
      </div>
      <div class="flex items-center gap-2">
        <a href="<?= site_url('inventory/price-lists/new') ?>" class="h-8 px-4 text-sm rounded-md bg-blue-600 text-white hover:bg-blue-700 inline-flex items-center">+ New</a>
        <div id="price_lists_more_menu" class="relative">
          <button id="price_lists_more_btn" type="button" class="h-8 w-8 rounded-md border border-gray-300 text-gray-600 hover:bg-gray-50 inline-flex items-center justify-center">...</button>
          <div id="price_lists_more_dropdown" class="hidden absolute right-0 top-full mt-2 w-64 bg-white border border-gray-200 rounded-lg shadow-lg z-30 py-1 text-sm">
            <button type="button" id="price_lists_sort_toggle" class="w-full px-3 py-2 text-left text-gray-700 hover:bg-gray-50 inline-flex items-center justify-between">
              <span class="inline-flex items-center gap-2">
                <i data-lucide="arrow-up-down" class="w-4 h-4 text-blue-600"></i>
                Sort by
              </span>
              <i data-lucide="chevron-right" class="w-4 h-4 text-gray-400"></i>
            </button>
            <button type="button" id="price_lists_import_toggle" class="w-full px-3 py-2 text-left text-gray-700 hover:bg-gray-50 inline-flex items-center justify-between">
              <span class="inline-flex items-center gap-2">
                <i data-lucide="download" class="w-4 h-4 text-blue-600"></i>
                Import
              </span>
              <i data-lucide="chevron-right" class="w-4 h-4 text-gray-400"></i>
            </button>
            <button type="button" id="price_lists_export_toggle" class="w-full px-3 py-2 text-left text-gray-700 hover:bg-gray-50 inline-flex items-center justify-between">
              <span class="inline-flex items-center gap-2">
                <i data-lucide="upload" class="w-4 h-4 text-blue-600"></i>
                Export
              </span>
              <i data-lucide="chevron-right" class="w-4 h-4 text-gray-400"></i>
            </button>
            <form method="post" action="<?= esc(site_url('inventory/price-lists/disable')) ?>" onsubmit="return confirm('Disable Price Lists from preferences?');" class="border-t border-gray-100">
              <?= csrf_field() ?>
              <button type="submit" class="w-full px-3 py-2 text-left text-gray-700 hover:bg-gray-50 inline-flex items-center gap-2">
                <i data-lucide="toggle-left" class="w-4 h-4 text-blue-600"></i>
                Disable Price Lists
              </button>
            </form>
            <a href="<?= esc($buildIndexUrl()) ?>" class="px-3 py-2 text-gray-700 hover:bg-gray-50 inline-flex items-center gap-2 w-full">
              <i data-lucide="refresh-cw" class="w-4 h-4 text-blue-600"></i>
              Refresh List
            </a>

            <div id="price_lists_sort_submenu" class="hidden absolute right-full top-0 mr-2 w-52 bg-white border border-gray-200 rounded-lg shadow-lg py-1 text-sm">
              <a href="<?= esc($sortUrl('name', 'asc')) ?>" class="block px-3 py-1.5 text-xs text-gray-700 hover:bg-gray-50">Name <?= $sortField === 'name' ? ($sortDir === 'asc' ? '(ASC)' : '(DESC)') : '' ?></a>
              <a href="<?= esc($sortUrl('type', 'asc')) ?>" class="block px-3 py-1.5 text-xs text-gray-700 hover:bg-gray-50">Type <?= $sortField === 'type' ? ($sortDir === 'asc' ? '(ASC)' : '(DESC)') : '' ?></a>
              <a href="<?= esc($sortUrl('status', 'asc')) ?>" class="block px-3 py-1.5 text-xs text-gray-700 hover:bg-gray-50">Status <?= $sortField === 'status' ? ($sortDir === 'asc' ? '(ASC)' : '(DESC)') : '' ?></a>
              <a href="<?= esc($sortUrl('created_time', 'desc')) ?>" class="block px-3 py-1.5 text-xs text-gray-700 hover:bg-gray-50">Created Time <?= $sortField === 'created_time' ? ($sortDir === 'asc' ? '(ASC)' : '(DESC)') : '' ?></a>
              <a href="<?= esc($sortUrl('last_modified_time', 'desc')) ?>" class="block px-3 py-1.5 text-xs text-gray-700 hover:bg-gray-50">Last Modified Time <?= $sortField === 'last_modified_time' ? ($sortDir === 'asc' ? '(ASC)' : '(DESC)') : '' ?></a>
            </div>

            <div id="price_lists_import_submenu" class="hidden absolute right-full top-10 mr-2 w-56 bg-white border border-gray-200 rounded-lg shadow-lg py-1 text-sm">
              <a href="<?= esc(site_url('inventory/price-lists/import/sales')) ?>" class="block px-3 py-1.5 text-xs text-gray-700 hover:bg-gray-50">Import Sales Price Lists</a>
              <a href="<?= esc(site_url('inventory/price-lists/import/purchases')) ?>" class="block px-3 py-1.5 text-xs text-gray-700 hover:bg-gray-50">Import Purchase Price Lists</a>
            </div>
            <div id="price_lists_export_submenu" class="hidden absolute right-full top-20 mr-2 w-56 bg-white border border-gray-200 rounded-lg shadow-lg py-1 text-sm">
              <button
                type="button"
                data-price-lists-export-open
                data-price-list-type="sales"
                class="w-full block px-3 py-1.5 text-left text-xs text-gray-700 hover:bg-gray-50"
              >
                Export Sales Price Lists
              </button>
              <button
                type="button"
                data-price-lists-export-open
                data-price-list-type="purchases"
                class="w-full block px-3 py-1.5 text-left text-xs text-gray-700 hover:bg-gray-50"
              >
                Export Purchase Price Lists
              </button>
            </div>
          </div>
        </div>
      </div>
    </div>

    <div class="px-4 py-2 border-b border-gray-200">
      <form id="price_lists_filter_form" method="get" action="<?= site_url('inventory/price-lists') ?>" class="flex items-center gap-2 text-xs">
        <span class="text-gray-600">Filter By :</span>
        <select name="status" class="h-8 px-2 rounded-md border border-gray-300 text-xs">
          <option value="all" <?= $filterStatus === 'all' ? 'selected' : '' ?>>Status: All</option>
          <option value="active" <?= $filterStatus === 'active' ? 'selected' : '' ?>>Active</option>
          <option value="inactive" <?= $filterStatus === 'inactive' ? 'selected' : '' ?>>Inactive</option>
        </select>
        <input type="hidden" name="type" value="<?= esc($filterType) ?>">
        <input type="hidden" name="sort" value="<?= esc($sortField) ?>">
        <input type="hidden" name="dir" value="<?= esc($sortDir) ?>">
        <input type="hidden" name="q" id="price_lists_filter_q" value="<?= esc($searchQuery) ?>">
        <div class="ml-auto flex items-center gap-2">
          <button
            type="button"
            id="price_lists_search_toggle"
            class="h-8 w-8 rounded-md border inline-flex items-center justify-center <?= $hasActiveSearch ? 'border-blue-300 bg-blue-50 text-blue-600' : 'border-gray-300 text-gray-600 hover:bg-gray-50' ?>"
            title="Search Price Lists"
          >
            <i data-lucide="search" class="w-4 h-4"></i>
          </button>
        </div>
      </form>
    </div>

    <div class="overflow-x-auto">
      <table class="min-w-full text-xs">
        <thead class="bg-gray-50 text-gray-500">
          <tr>
            <th class="px-3 py-2 text-left font-medium">NAME</th>
            <th class="px-3 py-2 text-left font-medium">TYPE</th>
            <th class="px-3 py-2 text-left font-medium">ITEM RATE</th>
            <th class="px-3 py-2 text-left font-medium">ITEMS</th>
            <th class="px-3 py-2 text-left font-medium">STATUS</th>
            <th class="px-3 py-2 text-left font-medium">DESCRIPTION</th>
            <th class="px-3 py-2 text-left font-medium">CREATED TIME</th>
            <th class="px-3 py-2 text-left font-medium">LAST MODIFIED TIME</th>
            <th class="px-3 py-2 text-left font-medium">ACTIONS</th>
          </tr>
        </thead>
        <tbody class="divide-y divide-gray-100">
          <?php if ($priceLists !== []): ?>
            <?php foreach ($priceLists as $row): ?>
              <?php
              $priceListId = (int) ($row['id'] ?? 0);
              $status = strtolower((string) ($row['status'] ?? 'active')) === 'inactive' ? 'inactive' : 'active';
              $itemMode = strtolower((string) ($row['item_rate_mode'] ?? 'percentage'));
              $itemRateLabel = $itemMode === 'individual'
                ? 'Enter rate individually'
                : ucfirst((string) ($row['percentage_type'] ?? 'markup')) . ' ' . rtrim(rtrim((string) number_format((float) ($row['percentage_value'] ?? 0), 4, '.', ''), '0'), '.') . '%';
              if ($itemMode !== 'individual' && str_ends_with($itemRateLabel, '.')) {
                $itemRateLabel = rtrim($itemRateLabel, '.');
              }
              ?>
              <tr class="hover:bg-gray-50">
                <td class="px-3 py-2 text-gray-900 font-medium"><?= esc((string) ($row['name'] ?? '-')) ?></td>
                <td class="px-3 py-2 text-gray-700"><?= esc(ucfirst((string) ($row['type'] ?? 'sales'))) ?></td>
                <td class="px-3 py-2 text-gray-700"><?= esc($itemRateLabel) ?></td>
                <td class="px-3 py-2 text-gray-700"><?= (int) ($itemCountByList[$priceListId] ?? 0) ?></td>
                <td class="px-3 py-2">
                  <span class="inline-flex rounded px-2 py-0.5 text-[11px] font-medium <?= $status === 'active' ? 'bg-emerald-100 text-emerald-700' : 'bg-gray-200 text-gray-700' ?>">
                    <?= strtoupper($status) ?>
                  </span>
                </td>
                <td class="px-3 py-2 text-gray-600"><?= esc((string) ($row['description'] ?? '-')) ?></td>
                <td class="px-3 py-2 text-gray-600"><?= esc($formatDateTime((string) ($row['created_at'] ?? null))) ?></td>
                <td class="px-3 py-2 text-gray-600"><?= esc($formatDateTime((string) ($row['updated_at'] ?? null))) ?></td>
                <td class="px-3 py-2">
                  <div class="flex items-center gap-1">
                    <a href="<?= esc(site_url('inventory/price-lists/' . $priceListId . '/edit')) ?>" class="h-7 px-2 rounded border border-gray-300 text-[11px] text-gray-700 hover:bg-gray-50">Edit</a>
                    <form action="<?= esc(site_url('inventory/price-lists/' . $priceListId . '/status')) ?>" method="post" class="inline">
                      <?= csrf_field() ?>
                      <input type="hidden" name="status" value="<?= $status === 'active' ? 'inactive' : 'active' ?>">
                      <button type="submit" class="h-7 px-2 rounded border border-gray-300 text-[11px] text-gray-700 hover:bg-gray-50"><?= $status === 'active' ? 'Mark Inactive' : 'Mark Active' ?></button>
                    </form>
                    <form action="<?= esc(site_url('inventory/price-lists/' . $priceListId . '/delete')) ?>" method="post" class="inline" onsubmit="return confirm('Delete this price list?');">
                      <?= csrf_field() ?>
                      <button type="submit" class="h-7 px-2 rounded border border-red-300 text-[11px] text-red-600 hover:bg-red-50">Delete</button>
                    </form>
                  </div>
                </td>
              </tr>
            <?php endforeach; ?>
          <?php else: ?>
            <tr>
              <td colspan="9" class="px-4 py-8 text-center text-xs text-gray-400">No price lists found.</td>
            </tr>
          <?php endif; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>

<div id="price_lists_search_modal" class="hidden fixed inset-0 z-[70]">
  <div class="absolute inset-0 bg-slate-900/45" data-price-lists-search-close></div>
  <div class="relative z-10 mx-auto mt-4 w-[96%] max-w-[860px] rounded-lg border border-gray-200 bg-white shadow-2xl">
    <div class="h-12 px-4 border-b border-gray-200 flex items-center justify-between">
      <h3 class="text-xl font-medium text-slate-800">Search</h3>
      <button type="button" data-price-lists-search-close class="h-7 w-7 inline-flex items-center justify-center rounded text-gray-400 hover:text-red-600">
        <i data-lucide="x" class="w-4 h-4"></i>
      </button>
    </div>

    <form id="price_lists_search_form" method="get" action="<?= site_url('inventory/price-lists') ?>" class="px-4 py-4 space-y-4">
      <input type="hidden" name="type" value="<?= esc($filterType) ?>">
      <input type="hidden" name="status" value="<?= esc($filterStatus) ?>">
      <input type="hidden" name="sort" value="<?= esc($sortField) ?>">
      <input type="hidden" name="dir" value="<?= esc($sortDir) ?>">

      <div class="grid grid-cols-1 md:grid-cols-12 gap-3">
        <div class="md:col-span-2 flex items-center text-sm text-gray-700">Search</div>
        <div class="md:col-span-10">
          <select name="module" class="w-full h-10 rounded-md border border-gray-300 px-3 text-sm">
            <option value="price_lists" selected>Price Lists</option>
          </select>
        </div>
      </div>

      <div class="grid grid-cols-1 md:grid-cols-12 gap-3">
        <div class="md:col-span-2 flex items-center text-sm text-gray-700">Name</div>
        <div class="md:col-span-10">
          <input
            type="text"
            id="price_lists_search_name"
            name="q"
            value="<?= esc($searchQuery) ?>"
            class="w-full h-10 rounded-md border border-gray-300 px-3 text-sm"
          >
        </div>
      </div>
    </form>

    <div class="h-14 px-4 border-t border-gray-200 flex items-center justify-center gap-2">
      <button type="submit" form="price_lists_search_form" class="h-8 px-4 rounded-md bg-blue-600 text-white text-sm hover:bg-blue-700">Search</button>
      <button type="button" data-price-lists-search-close class="h-8 px-4 rounded-md border border-gray-300 text-sm text-gray-700 hover:bg-gray-50">Cancel</button>
    </div>
  </div>
</div>

<?= view('Inventory/price_lists/_export_modal') ?>

<script>
document.addEventListener('DOMContentLoaded', function () {
  const typeMenu = document.getElementById('price_lists_type_menu');
  const typeBtn = document.getElementById('price_lists_type_btn');
  const typeDropdown = document.getElementById('price_lists_type_dropdown');
  const moreMenu = document.getElementById('price_lists_more_menu');
  const moreBtn = document.getElementById('price_lists_more_btn');
  const moreDropdown = document.getElementById('price_lists_more_dropdown');
  const sortToggle = document.getElementById('price_lists_sort_toggle');
  const sortSubmenu = document.getElementById('price_lists_sort_submenu');
  const importToggle = document.getElementById('price_lists_import_toggle');
  const importSubmenu = document.getElementById('price_lists_import_submenu');
  const exportToggle = document.getElementById('price_lists_export_toggle');
  const exportSubmenu = document.getElementById('price_lists_export_submenu');
  const exportModal = document.getElementById('price_lists_export_modal');
  const exportForm = document.getElementById('price_lists_export_form');
  const exportTitle = document.getElementById('price_lists_export_title');
  const exportModuleSelect = document.getElementById('price_lists_export_module');
  const exportTypeInput = document.getElementById('price_lists_export_type');
  const exportOpenButtons = Array.from(document.querySelectorAll('[data-price-lists-export-open]'));
  const exportCloseButtons = Array.from(document.querySelectorAll('[data-price-lists-export-close]'));
  const exportPasswordInput = document.getElementById('price_lists_export_password');
  const exportPasswordToggle = document.getElementById('price_lists_export_password_toggle');
  const searchToggle = document.getElementById('price_lists_search_toggle');
  const searchModal = document.getElementById('price_lists_search_modal');
  const searchForm = document.getElementById('price_lists_search_form');
  const searchNameInput = document.getElementById('price_lists_search_name');
  const searchCloseButtons = Array.from(document.querySelectorAll('[data-price-lists-search-close]'));
  const filterForm = document.getElementById('price_lists_filter_form');
  const filterQueryInput = document.getElementById('price_lists_filter_q');
  const statusFilter = filterForm?.querySelector('select[name="status"]');
  const exportBaseUrl = exportForm?.dataset?.exportBase || '';

  const closeMoreMenu = () => {
    moreDropdown?.classList.add('hidden');
    sortSubmenu?.classList.add('hidden');
    importSubmenu?.classList.add('hidden');
    exportSubmenu?.classList.add('hidden');
  };

  const normalizeExportType = (value) => {
    if (value === 'sales' || value === 'purchases') {
      return value;
    }
    return 'sales';
  };

  const syncExportHeading = (type) => {
    if (!exportTitle) {
      return;
    }
    exportTitle.textContent = type === 'purchases'
      ? 'Export Purchase Price Lists'
      : 'Export Sales Price Lists';
  };

  const setExportType = (rawType) => {
    const type = normalizeExportType(rawType);
    if (exportTypeInput) {
      exportTypeInput.value = type;
    }
    if (exportModuleSelect) {
      exportModuleSelect.value = type === 'purchases' ? 'purchase_price_lists' : 'sales_price_lists';
    }
    syncExportHeading(type);
  };

  const closeExportModal = () => {
    exportModal?.classList.add('hidden');
  };

  const openExportModal = (rawType) => {
    if (!exportModal || !exportForm || exportBaseUrl === '') {
      return;
    }
    setExportType(rawType);
    exportForm.action = exportBaseUrl;
    exportModal.classList.remove('hidden');
  };

  const openSubmenu = (name) => {
    sortSubmenu?.classList.add('hidden');
    importSubmenu?.classList.add('hidden');
    exportSubmenu?.classList.add('hidden');
    if (name === 'sort') sortSubmenu?.classList.remove('hidden');
    if (name === 'import') importSubmenu?.classList.remove('hidden');
    if (name === 'export') exportSubmenu?.classList.remove('hidden');
  };

  const closeSearchModal = () => {
    searchModal?.classList.add('hidden');
  };

  const openSearchModal = () => {
    if (!searchModal) {
      return;
    }
    closeMoreMenu();
    searchModal.classList.remove('hidden');
    window.setTimeout(() => {
      searchNameInput?.focus();
      searchNameInput?.select();
    }, 10);
  };

  typeBtn?.addEventListener('click', function (event) {
    event.preventDefault();
    event.stopPropagation();
    const willShow = typeDropdown?.classList.contains('hidden');
    typeDropdown?.classList.add('hidden');
    closeMoreMenu();
    if (willShow) {
      typeDropdown?.classList.remove('hidden');
    }
  });

  moreBtn?.addEventListener('click', function (event) {
    event.preventDefault();
    event.stopPropagation();
    const willShow = moreDropdown?.classList.contains('hidden');
    closeMoreMenu();
    if (willShow) {
      moreDropdown?.classList.remove('hidden');
    }
  });

  sortToggle?.addEventListener('click', function (event) {
    event.preventDefault();
    event.stopPropagation();
    openSubmenu(sortSubmenu?.classList.contains('hidden') ? 'sort' : '');
  });

  importToggle?.addEventListener('click', function (event) {
    event.preventDefault();
    event.stopPropagation();
    openSubmenu(importSubmenu?.classList.contains('hidden') ? 'import' : '');
  });

  exportToggle?.addEventListener('click', function (event) {
    event.preventDefault();
    event.stopPropagation();
    openSubmenu(exportSubmenu?.classList.contains('hidden') ? 'export' : '');
  });

  exportOpenButtons.forEach((button) => {
    button.addEventListener('click', function (event) {
      event.preventDefault();
      event.stopPropagation();
      closeMoreMenu();
      openExportModal(String(button.getAttribute('data-price-list-type') || 'sales'));
    });
  });

  exportCloseButtons.forEach((button) => {
    button.addEventListener('click', function () {
      closeExportModal();
    });
  });

  exportModuleSelect?.addEventListener('change', function () {
    const moduleValue = String(exportModuleSelect.value || '');
    setExportType(moduleValue === 'purchase_price_lists' ? 'purchases' : 'sales');
  });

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

  searchToggle?.addEventListener('click', function (event) {
    event.preventDefault();
    event.stopPropagation();
    openSearchModal();
  });

  searchCloseButtons.forEach((button) => {
    button.addEventListener('click', function () {
      closeSearchModal();
    });
  });

  searchForm?.addEventListener('submit', function () {
    if (!filterQueryInput || !searchNameInput) {
      return;
    }
    filterQueryInput.value = searchNameInput.value.trim();
  });

  statusFilter?.addEventListener('change', function () {
    filterForm?.requestSubmit();
  });

  document.addEventListener('click', function (event) {
    if (!typeMenu || !typeMenu.contains(event.target)) {
      typeDropdown?.classList.add('hidden');
    }
    if (!moreMenu || !moreMenu.contains(event.target)) {
      closeMoreMenu();
    }
    if (exportModal && event.target instanceof Element && event.target.hasAttribute('data-price-lists-export-close')) {
      closeExportModal();
    }
  });

  document.addEventListener('keydown', function (event) {
    if (event.key === 'Escape') {
      closeExportModal();
      closeSearchModal();
      closeMoreMenu();
    }
  });

  setExportType('<?= esc($filterType === 'purchases' ? 'purchases' : 'sales') ?>');
});
</script>

<?= $this->endSection() ?>
