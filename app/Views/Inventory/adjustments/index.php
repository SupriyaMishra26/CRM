<?= $this->extend('layouts/main') ?>
<?= $this->section('content') ?>

<?php
$adjustments = is_array($adjustments ?? null) ? $adjustments : [];
$filterType = (string) ($filterType ?? 'all');
$filterPeriod = (string) ($filterPeriod ?? 'all');
$searchQuery = (string) ($searchQuery ?? '');
$searchFilters = is_array($searchFilters ?? null) ? $searchFilters : [];
$searchItems = is_array($searchItems ?? null) ? $searchItems : [];
$searchReasons = is_array($searchReasons ?? null) ? $searchReasons : [];
$searchItemId = (int) ($searchFilters['item_id'] ?? 0);
$searchItemDescription = (string) ($searchFilters['item_description'] ?? '');
$searchReference = (string) ($searchFilters['reference'] ?? '');
$searchReason = (string) ($searchFilters['reason'] ?? '');
$searchAdjustmentType = (string) ($searchFilters['adjustment_type'] ?? 'all');
$searchDateFrom = (string) ($searchFilters['date_from'] ?? '');
$searchDateTo = (string) ($searchFilters['date_to'] ?? '');
$sortField = (string) ($sortField ?? 'date');
$sortDir = (string) ($sortDir ?? 'desc');
$currentUser = (string) ($currentUser ?? 'User');
$todayDate = date('Y-m-d');
$exportDefaultType = in_array($filterType, ['quantity', 'value'], true) ? $filterType : 'all';
$hasSearchFilters = trim($searchQuery) !== ''
  || $searchItemId > 0
  || trim($searchItemDescription) !== ''
  || trim($searchReference) !== ''
  || trim($searchReason) !== ''
  || in_array($searchAdjustmentType, ['quantity', 'value'], true)
  || trim($searchDateFrom) !== ''
  || trim($searchDateTo) !== '';

$formatUiDate = static function (string $value): string {
  $value = trim($value);
  if ($value === '') {
    return '';
  }
  try {
    return (new DateTime($value))->format('d/m/Y');
  } catch (Throwable $e) {
    return $value;
  }
};
$searchDateFromInput = $formatUiDate($searchDateFrom);
$searchDateToInput = $formatUiDate($searchDateTo);

$buildIndexUrl = static function (array $override = []) use ($filterType, $filterPeriod, $searchQuery, $searchItemId, $searchItemDescription, $searchReference, $searchReason, $searchAdjustmentType, $searchDateFrom, $searchDateTo, $sortField, $sortDir): string {
  $params = [
    'type' => $filterType,
    'period' => $filterPeriod,
    'q' => $searchQuery,
    'search_item_id' => $searchItemId > 0 ? (string) $searchItemId : '',
    'search_item_description' => $searchItemDescription,
    'search_reference' => $searchReference,
    'search_reason' => $searchReason,
    'search_adjustment_type' => $searchAdjustmentType,
    'search_date_from' => $searchDateFrom,
    'search_date_to' => $searchDateTo,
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
  return site_url('inventory/adjustments') . '?' . http_build_query($params);
};

$requestUri = service('request')->getUri();
$returnPath = '/' . trim((string) $requestUri->getPath(), '/');
if ($returnPath === '/') {
  $returnPath = '/inventory/adjustments';
}
$queryString = (string) $requestUri->getQuery();
if ($queryString !== '') {
  $returnPath .= '?' . $queryString;
}

$formatDate = static function (?string $value): string {
  if (! is_string($value) || trim($value) === '') {
    return '-';
  }
  try {
    return (new DateTime($value))->format('d/m/Y');
  } catch (Throwable $e) {
    return $value;
  }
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

  <div class="bg-white rounded-xl border border-gray-200 shadow-sm overflow-visible">
    <div class="h-14 px-4 border-b border-gray-200 flex items-center justify-between gap-3">
      <h1 class="text-xl font-semibold text-gray-900">Inventory Adjustments</h1>
      <div class="flex items-center gap-2">
        <a href="#" class="text-sm text-blue-600 hover:underline inline-flex items-center gap-1">
          <i data-lucide="bar-chart-3" class="w-4 h-4"></i>
          FIFO Cost Lot Tracking Report
        </a>
        <a href="<?= site_url('inventory/adjustments/new') ?>" class="h-8 px-4 text-sm rounded-md bg-blue-600 text-white hover:bg-blue-700 inline-flex items-center">+ New</a>
        <div id="adjustments_more_menu" class="relative">
          <button id="adjustments_more_btn" type="button" class="h-8 w-8 rounded-md border border-gray-300 text-gray-600 hover:bg-gray-50 inline-flex items-center justify-center">...</button>
          <div id="adjustments_more_dropdown" class="hidden absolute right-0 top-full mt-2 w-64 bg-white border border-gray-200 rounded-lg shadow-lg z-30 py-1 text-sm">
            <button type="button" id="adjustments_sort_toggle" class="w-full px-3 py-2 text-left text-gray-700 hover:bg-gray-50 inline-flex items-center justify-between">
              <span class="inline-flex items-center gap-2">
                <i data-lucide="arrow-up-down" class="w-4 h-4 text-blue-600"></i>
                Sort by
              </span>
              <i data-lucide="chevron-right" class="w-4 h-4 text-gray-400"></i>
            </button>
            <button type="button" id="adjustments_import_toggle" class="w-full px-3 py-2 text-left text-gray-700 hover:bg-gray-50 inline-flex items-center justify-between">
              <span class="inline-flex items-center gap-2">
                <i data-lucide="download" class="w-4 h-4 text-blue-600"></i>
                Import
              </span>
              <i data-lucide="chevron-right" class="w-4 h-4 text-gray-400"></i>
            </button>
            <button
              type="button"
              id="adjustments_export_toggle"
              data-adjustments-export-open
              data-adjustment-type="<?= esc($exportDefaultType) ?>"
              class="w-full px-3 py-2 text-left text-gray-700 hover:bg-gray-50 inline-flex items-center gap-2"
            >
              <i data-lucide="upload" class="w-4 h-4 text-blue-600"></i>
              Export Inventory Adjustments
            </button>
            <a href="<?= esc($buildIndexUrl()) ?>" class="px-3 py-2 text-gray-700 hover:bg-gray-50 inline-flex items-center gap-2 w-full">
              <i data-lucide="refresh-cw" class="w-4 h-4 text-blue-600"></i>
              Refresh List
            </a>
            <div id="adjustments_sort_submenu" class="hidden absolute right-full top-0 mr-2 w-48 bg-white border border-gray-200 rounded-lg shadow-lg py-1 text-sm">
              <a href="<?= esc($buildIndexUrl(['sort' => 'date', 'dir' => $sortField === 'date' && $sortDir === 'asc' ? 'desc' : 'asc'])) ?>" class="block px-3 py-1.5 text-xs text-gray-700 hover:bg-gray-50">Date <?= $sortField === 'date' ? ($sortDir === 'asc' ? '(ASC)' : '(DESC)') : '' ?></a>
              <a href="<?= esc($buildIndexUrl(['sort' => 'reason', 'dir' => $sortField === 'reason' && $sortDir === 'asc' ? 'desc' : 'asc'])) ?>" class="block px-3 py-1.5 text-xs text-gray-700 hover:bg-gray-50">Reason <?= $sortField === 'reason' ? ($sortDir === 'asc' ? '(ASC)' : '(DESC)') : '' ?></a>
              <a href="<?= esc($buildIndexUrl(['sort' => 'created_time', 'dir' => $sortField === 'created_time' && $sortDir === 'asc' ? 'desc' : 'asc'])) ?>" class="block px-3 py-1.5 text-xs text-gray-700 hover:bg-gray-50">Created Time <?= $sortField === 'created_time' ? ($sortDir === 'asc' ? '(ASC)' : '(DESC)') : '' ?></a>
              <a href="<?= esc($buildIndexUrl(['sort' => 'last_modified_time', 'dir' => $sortField === 'last_modified_time' && $sortDir === 'asc' ? 'desc' : 'asc'])) ?>" class="block px-3 py-1.5 text-xs text-gray-700 hover:bg-gray-50">Last Modified Time <?= $sortField === 'last_modified_time' ? ($sortDir === 'asc' ? '(ASC)' : '(DESC)') : '' ?></a>
            </div>
            <div id="adjustments_import_submenu" class="hidden absolute right-full top-10 mr-2 w-56 bg-white border border-gray-200 rounded-lg shadow-lg py-1 text-sm">
              <a href="<?= esc(site_url('inventory/adjustments/import/quantity')) ?>" class="block px-3 py-1.5 text-xs text-gray-700 hover:bg-gray-50">Import Quantity Adjustments</a>
              <a href="<?= esc(site_url('inventory/adjustments/import/value')) ?>" class="block px-3 py-1.5 text-xs text-gray-700 hover:bg-gray-50">Import Value Adjustments</a>
            </div>
          </div>
        </div>
      </div>
    </div>

    <div id="adjustments_bulk_bar" class="hidden px-4 py-2 border-b border-gray-200 bg-gray-50">
      <div class="flex items-center gap-3">
        <input type="checkbox" id="adjustments_bulk_select_all" class="rounded border-gray-300" aria-label="Select all adjustments">
        <select id="adjustments_bulk_action" class="h-8 px-2 rounded-md border border-gray-300 text-xs bg-white text-gray-700">
          <option value="" selected disabled hidden>Bulk Actions</option>
          <option value="delete">Delete</option>
        </select>
        <span class="inline-flex items-center justify-center min-w-7 h-7 px-2 rounded-full bg-blue-100 text-blue-700 text-xs font-medium" id="adjustments_selected_count">0</span>
        <span class="text-sm text-gray-700">Selected</span>
        <button type="button" id="adjustments_clear_selection" class="ml-auto text-xs text-gray-500 hover:text-gray-700">Esc x</button>
      </div>
    </div>

    <div class="px-4 py-2 border-b border-gray-200">
      <form id="adjustments_filter_form" method="get" action="<?= site_url('inventory/adjustments') ?>" class="flex items-center gap-2 text-xs">
        <span class="text-gray-600">Filter By :</span>
        <select name="type" class="h-8 px-2 rounded-md border border-gray-300 text-xs">
          <option value="all" <?= $filterType === 'all' ? 'selected' : '' ?>>All</option>
          <option value="quantity" <?= $filterType === 'quantity' ? 'selected' : '' ?>>By Quantity</option>
          <option value="value" <?= $filterType === 'value' ? 'selected' : '' ?>>By Value</option>
        </select>
        <select name="period" class="h-8 px-2 rounded-md border border-gray-300 text-xs">
          <option value="all" <?= $filterPeriod === 'all' ? 'selected' : '' ?>>All</option>
          <option value="today" <?= $filterPeriod === 'today' ? 'selected' : '' ?>>Today</option>
          <option value="this_week" <?= $filterPeriod === 'this_week' ? 'selected' : '' ?>>This Week</option>
          <option value="this_month" <?= $filterPeriod === 'this_month' ? 'selected' : '' ?>>This Month</option>
          <option value="this_quarter" <?= $filterPeriod === 'this_quarter' ? 'selected' : '' ?>>This Quarter</option>
          <option value="this_year" <?= $filterPeriod === 'this_year' ? 'selected' : '' ?>>This Year</option>
        </select>
        <input type="hidden" name="q" value="<?= esc($searchQuery) ?>">
        <input type="hidden" name="search_item_id" value="<?= $searchItemId > 0 ? esc((string) $searchItemId) : '' ?>">
        <input type="hidden" name="search_item_description" value="<?= esc($searchItemDescription) ?>">
        <input type="hidden" name="search_reference" value="<?= esc($searchReference) ?>">
        <input type="hidden" name="search_reason" value="<?= esc($searchReason) ?>">
        <input type="hidden" name="search_adjustment_type" value="<?= esc($searchAdjustmentType) ?>">
        <input type="hidden" name="search_date_from" value="<?= esc($searchDateFrom) ?>">
        <input type="hidden" name="search_date_to" value="<?= esc($searchDateTo) ?>">
        <input type="hidden" name="sort" value="<?= esc($sortField) ?>">
        <input type="hidden" name="dir" value="<?= esc($sortDir) ?>">
        <div id="adjustments_search_wrap" class="ml-auto flex items-center gap-2">
          <button
            type="button"
            id="adjustments_search_toggle"
            class="h-8 w-8 rounded-md border inline-flex items-center justify-center <?= $hasSearchFilters ? 'border-blue-300 bg-blue-50 text-blue-600' : 'border-gray-300 text-gray-600 hover:bg-gray-50' ?>"
            title="Search"
          >
            <i data-lucide="search" class="w-4 h-4"></i>
          </button>
        </div>
      </form>
    </div>

    <form id="adjustments_bulk_form" method="post" action="<?= site_url('inventory/adjustments/delete') ?>">
      <?= csrf_field() ?>
      <input type="hidden" name="return_url" value="<?= esc($returnPath) ?>">

      <div class="overflow-x-auto">
        <table class="min-w-full text-xs">
          <thead class="bg-gray-50 text-gray-500">
            <tr>
              <th class="px-3 py-2 text-left font-medium"><input type="checkbox" id="adjustments_select_all" class="rounded border-gray-300"></th>
              <th class="px-3 py-2 text-left font-medium">DATE</th>
              <th class="px-3 py-2 text-left font-medium">REASON</th>
              <th class="px-3 py-2 text-left font-medium">DESCRIPTION</th>
              <th class="px-3 py-2 text-left font-medium">STATUS</th>
              <th class="px-3 py-2 text-left font-medium">REFERENCE NUMBER</th>
              <th class="px-3 py-2 text-left font-medium">TYPE</th>
              <th class="px-3 py-2 text-left font-medium">CREATED BY</th>
              <th class="px-3 py-2 text-left font-medium">CREATED TIME</th>
              <th class="px-3 py-2 text-left font-medium">LAST MODIFIED BY</th>
              <th class="px-3 py-2 text-left font-medium">LAST MODIFIED TIME</th>
            </tr>
          </thead>
          <tbody class="divide-y divide-gray-100">
            <?php if ($adjustments !== []): ?>
              <?php foreach ($adjustments as $row): ?>
                <?php
                $status = strtolower((string) ($row['status'] ?? 'draft'));
                $statusClass = $status === 'adjusted' ? 'text-blue-700' : 'text-gray-600';
                $createdBy = trim((string) ($row['created_by'] ?? $currentUser));
                $updatedBy = trim((string) ($row['updated_by'] ?? $currentUser));
                if ($createdBy === '') {
                  $createdBy = $currentUser;
                }
                if ($updatedBy === '') {
                  $updatedBy = $currentUser;
                }
                ?>
                <tr class="adjustment-row cursor-pointer hover:bg-gray-50" data-show-url="<?= esc(site_url('inventory/adjustments/' . (int) ($row['id'] ?? 0))) ?>">
                  <td class="px-3 py-2">
                    <input type="checkbox" name="selected_ids[]" value="<?= esc((string) ((int) ($row['id'] ?? 0))) ?>" class="adjustment-select-checkbox rounded border-gray-300">
                  </td>
                  <td class="px-3 py-2 text-gray-700"><?= esc($formatDate((string) ($row['adjustment_date'] ?? null))) ?></td>
                  <td class="px-3 py-2 text-gray-900"><?= esc((string) ($row['reason'] ?? '-')) ?></td>
                  <td class="px-3 py-2 text-gray-600"><?= esc((string) ($row['description'] ?? '-')) ?></td>
                  <td class="px-3 py-2 font-medium <?= $statusClass ?>"><?= esc(strtoupper($status)) ?></td>
                  <td class="px-3 py-2 text-gray-700"><?= esc((string) ($row['reference_number'] ?? '-')) ?></td>
                  <td class="px-3 py-2 text-gray-700"><?= esc(ucfirst((string) ($row['adjustment_type'] ?? 'quantity'))) ?></td>
                  <td class="px-3 py-2 text-gray-700"><?= esc($createdBy) ?></td>
                  <td class="px-3 py-2 text-gray-600"><?= esc($formatDateTime((string) ($row['created_at'] ?? null))) ?></td>
                  <td class="px-3 py-2 text-gray-700"><?= esc($updatedBy) ?></td>
                  <td class="px-3 py-2 text-gray-600"><?= esc($formatDateTime((string) ($row['updated_at'] ?? null))) ?></td>
                </tr>
              <?php endforeach; ?>
            <?php else: ?>
              <tr>
                <td colspan="11" class="px-4 py-8 text-center text-xs text-gray-400">No inventory adjustments found.</td>
              </tr>
            <?php endif; ?>
          </tbody>
        </table>
      </div>
    </form>
  </div>
</div>

<div id="adjustments_search_modal" class="hidden fixed inset-0 z-[70]">
  <div class="absolute inset-0 bg-slate-900/45" data-adjustments-search-close></div>
  <div class="relative z-10 mx-auto mt-4 w-[96%] max-w-[900px] rounded-lg border border-gray-200 bg-white shadow-2xl">
    <div class="h-12 px-4 border-b border-gray-200 flex items-center justify-between">
      <h3 class="text-xl font-medium text-slate-800">Search</h3>
      <button type="button" data-adjustments-search-close class="h-7 w-7 inline-flex items-center justify-center rounded text-gray-400 hover:text-red-600">
        <i data-lucide="x" class="w-4 h-4"></i>
      </button>
    </div>

    <form id="adjustments_search_form" method="get" action="<?= site_url('inventory/adjustments') ?>" class="px-4 py-4 space-y-4">
      <input type="hidden" name="sort" value="<?= esc($sortField) ?>">
      <input type="hidden" name="dir" value="<?= esc($sortDir) ?>">
      <input type="hidden" name="period" value="<?= esc($filterPeriod) ?>">
      <input type="hidden" name="q" value="<?= esc($searchQuery) ?>">

      <div class="grid grid-cols-1 md:grid-cols-12 gap-3 items-center">
        <div class="md:col-span-2 text-sm text-gray-700">Search</div>
        <div class="md:col-span-4">
          <select name="module" class="w-full h-10 rounded-md border border-gray-300 px-3 text-sm bg-gray-50">
            <option value="inventory_adjustments" selected>Inventory Adjustments</option>
          </select>
        </div>
        <div class="md:col-span-2 text-sm text-gray-700">Filter</div>
        <div class="md:col-span-4">
          <select name="type" class="w-full h-10 rounded-md border border-gray-300 px-3 text-sm">
            <option value="all" <?= $filterType === 'all' ? 'selected' : '' ?>>All</option>
            <option value="quantity" <?= $filterType === 'quantity' ? 'selected' : '' ?>>By Quantity</option>
            <option value="value" <?= $filterType === 'value' ? 'selected' : '' ?>>By Value</option>
          </select>
        </div>
      </div>

      <div class="grid grid-cols-1 md:grid-cols-12 gap-3 items-center">
        <div class="md:col-span-2 text-sm text-gray-700">Item Name</div>
        <div class="md:col-span-4">
          <select id="adjustments_search_item_id" name="search_item_id" class="w-full h-10 rounded-md border border-gray-300 px-3 text-sm">
            <option value="">All</option>
            <?php foreach ($searchItems as $searchItem): ?>
              <?php $searchItemIdOption = (int) ($searchItem['id'] ?? 0); ?>
              <?php if ($searchItemIdOption <= 0) continue; ?>
              <option value="<?= esc((string) $searchItemIdOption) ?>" <?= $searchItemId === $searchItemIdOption ? 'selected' : '' ?>>
                <?= esc((string) ($searchItem['name'] ?? '')) ?>
              </option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="md:col-span-2 text-sm text-gray-700">Item Description</div>
        <div class="md:col-span-4">
          <input type="text" name="search_item_description" value="<?= esc($searchItemDescription) ?>" class="w-full h-10 rounded-md border border-gray-300 px-3 text-sm">
        </div>
      </div>

      <div class="grid grid-cols-1 md:grid-cols-12 gap-3 items-center">
        <div class="md:col-span-2 text-sm text-gray-700">Reference#</div>
        <div class="md:col-span-4">
          <input type="text" name="search_reference" value="<?= esc($searchReference) ?>" class="w-full h-10 rounded-md border border-gray-300 px-3 text-sm">
        </div>
        <div class="md:col-span-2 text-sm text-gray-700">Adjustment Type</div>
        <div class="md:col-span-4">
          <select name="search_adjustment_type" class="w-full h-10 rounded-md border border-gray-300 px-3 text-sm">
            <option value="all" <?= $searchAdjustmentType === 'all' ? 'selected' : '' ?>>All</option>
            <option value="quantity" <?= $searchAdjustmentType === 'quantity' ? 'selected' : '' ?>>By Quantity</option>
            <option value="value" <?= $searchAdjustmentType === 'value' ? 'selected' : '' ?>>By Value</option>
          </select>
        </div>
      </div>

      <div class="grid grid-cols-1 md:grid-cols-12 gap-3 items-center">
        <div class="md:col-span-2 text-sm text-gray-700">Reason</div>
        <div class="md:col-span-4">
          <select name="search_reason" class="w-full h-10 rounded-md border border-gray-300 px-3 text-sm">
            <option value="">All</option>
            <?php foreach ($searchReasons as $reasonOption): ?>
              <?php $reasonOption = (string) $reasonOption; ?>
              <option value="<?= esc($reasonOption) ?>" <?= $searchReason === $reasonOption ? 'selected' : '' ?>><?= esc($reasonOption) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="md:col-span-2 text-sm text-gray-700">Date Range</div>
        <div class="md:col-span-4 grid grid-cols-[1fr_auto_1fr] gap-2 items-center">
          <input id="adjustments_search_date_from" type="text" name="search_date_from" value="<?= esc($searchDateFromInput) ?>" placeholder="dd/MM/yyyy" class="w-full h-10 rounded-md border border-gray-300 px-3 text-sm">
          <span class="text-gray-400">-</span>
          <input id="adjustments_search_date_to" type="text" name="search_date_to" value="<?= esc($searchDateToInput) ?>" placeholder="dd/MM/yyyy" class="w-full h-10 rounded-md border border-gray-300 px-3 text-sm">
        </div>
      </div>
    </form>

    <div class="h-14 px-4 border-t border-gray-200 flex items-center justify-center gap-2">
      <button type="submit" form="adjustments_search_form" class="h-8 px-4 rounded-md bg-blue-600 text-white text-sm hover:bg-blue-700">Search</button>
      <button type="button" data-adjustments-search-close class="h-8 px-4 rounded-md border border-gray-300 text-sm text-gray-700 hover:bg-gray-50">Cancel</button>
    </div>
  </div>
</div>

<?= view('Inventory/adjustments/_export_modal', ['todayDate' => $todayDate]) ?>

<script>
document.addEventListener('DOMContentLoaded', function () {
  const moreMenu = document.getElementById('adjustments_more_menu');
  const moreBtn = document.getElementById('adjustments_more_btn');
  const moreDropdown = document.getElementById('adjustments_more_dropdown');
  const sortToggle = document.getElementById('adjustments_sort_toggle');
  const sortSubmenu = document.getElementById('adjustments_sort_submenu');
  const importToggle = document.getElementById('adjustments_import_toggle');
  const importSubmenu = document.getElementById('adjustments_import_submenu');
  const exportToggle = document.getElementById('adjustments_export_toggle');
  const searchToggle = document.getElementById('adjustments_search_toggle');
  const searchModal = document.getElementById('adjustments_search_modal');
  const searchForm = document.getElementById('adjustments_search_form');
  const searchItemSelect = document.getElementById('adjustments_search_item_id');
  const searchDateFrom = document.getElementById('adjustments_search_date_from');
  const searchDateTo = document.getElementById('adjustments_search_date_to');
  const searchCloseButtons = Array.from(document.querySelectorAll('[data-adjustments-search-close]'));
  const filterForm = document.getElementById('adjustments_filter_form');
  const typeFilter = filterForm?.querySelector('select[name="type"]');
  const periodFilter = filterForm?.querySelector('select[name="period"]');
  const exportModal = document.getElementById('adjustments_export_modal');
  const exportForm = document.getElementById('adjustments_export_form');
  const exportTitle = document.getElementById('adjustments_export_title');
  const exportTypeInput = document.getElementById('adjustments_export_type');
  const exportDateSelectionInputs = Array.from(document.querySelectorAll('#adjustments_export_form input[name="date_selection"]'));
  const exportPeriodWrap = document.getElementById('adjustments_export_period_wrap');
  const exportDateFrom = document.getElementById('adjustments_export_date_from');
  const exportDateTo = document.getElementById('adjustments_export_date_to');
  const exportOpenButtons = Array.from(document.querySelectorAll('[data-adjustments-export-open]'));
  const exportCloseButtons = Array.from(document.querySelectorAll('[data-adjustments-export-close]'));
  const exportPasswordInput = document.getElementById('adjustments_export_password');
  const exportPasswordToggle = document.getElementById('adjustments_export_password_toggle');
  const exportBaseUrl = exportForm?.dataset?.exportBase || '';

  const selectAll = document.getElementById('adjustments_select_all');
  const bulkSelectAll = document.getElementById('adjustments_bulk_select_all');
  const bulkForm = document.getElementById('adjustments_bulk_form');
  const bulkBar = document.getElementById('adjustments_bulk_bar');
  const bulkActionSelect = document.getElementById('adjustments_bulk_action');
  const selectedCount = document.getElementById('adjustments_selected_count');
  const clearSelection = document.getElementById('adjustments_clear_selection');

  const rowCheckboxes = () => Array.from(document.querySelectorAll('.adjustment-select-checkbox'));

  const updateSelectionState = () => {
    const checkboxes = rowCheckboxes();
    const total = checkboxes.length;
    const checked = checkboxes.filter((cb) => cb.checked).length;
    if (selectedCount) {
      selectedCount.textContent = String(checked);
    }
    bulkBar?.classList.toggle('hidden', checked === 0);
    if (selectAll) {
      selectAll.checked = total > 0 && checked === total;
      selectAll.indeterminate = checked > 0 && checked < total;
    }
    if (bulkSelectAll) {
      bulkSelectAll.checked = total > 0 && checked === total;
      bulkSelectAll.indeterminate = checked > 0 && checked < total;
    }
    checkboxes.forEach((cb) => {
      const row = cb.closest('.adjustment-row');
      row?.classList.toggle('bg-blue-50', cb.checked);
    });
  };

  const openSubmenu = (menuName) => {
    sortSubmenu?.classList.add('hidden');
    importSubmenu?.classList.add('hidden');
    if (menuName === 'sort') sortSubmenu?.classList.remove('hidden');
    if (menuName === 'import') importSubmenu?.classList.remove('hidden');
  };

  const closeMoreMenu = () => {
    moreDropdown?.classList.add('hidden');
    sortSubmenu?.classList.add('hidden');
    importSubmenu?.classList.add('hidden');
  };

  const closeExportModal = () => {
    exportModal?.classList.add('hidden');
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
      searchItemSelect?.focus();
    }, 10);
  };

  const syncExportPeriodFields = () => {
    const isPeriod = exportDateSelectionInputs.some((input) => input.checked && input.value === 'period');
    exportPeriodWrap?.classList.toggle('hidden', !isPeriod);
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

  const openExportModal = (adjustmentType) => {
    if (!exportModal || !exportForm || exportBaseUrl === '') {
      return;
    }
    const type = ['quantity', 'value', 'all'].includes(adjustmentType) ? adjustmentType : 'all';
    exportTypeInput.value = type;
    exportForm.action = `${exportBaseUrl}/${type}`;
    if (exportTitle) {
      exportTitle.textContent = 'Export Inventory Adjustments';
    }
    exportDateSelectionInputs.forEach((input) => {
      input.checked = input.value === 'all';
    });
    if (exportDateFrom) {
      exportDateFrom.value = '';
    }
    if (exportDateTo) {
      exportDateTo.value = '';
    }
    exportModal.classList.remove('hidden');
    syncExportPeriodFields();
  };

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
  sortToggle?.addEventListener('mouseenter', function () { openSubmenu('sort'); });

  importToggle?.addEventListener('click', function (event) {
    event.preventDefault();
    event.stopPropagation();
    openSubmenu(importSubmenu?.classList.contains('hidden') ? 'import' : '');
  });
  importToggle?.addEventListener('mouseenter', function () { openSubmenu('import'); });
  exportToggle?.addEventListener('click', function (event) {
    event.preventDefault();
    event.stopPropagation();
    closeMoreMenu();
    openExportModal(String(exportToggle.getAttribute('data-adjustment-type') || 'all'));
  });

  exportOpenButtons.forEach((button) => {
    button.addEventListener('click', function (event) {
      event.preventDefault();
      event.stopPropagation();
      closeMoreMenu();
      openExportModal(String(button.getAttribute('data-adjustment-type') || 'all'));
    });
  });

  exportCloseButtons.forEach((button) => {
    button.addEventListener('click', function () {
      closeExportModal();
    });
  });

  exportDateSelectionInputs.forEach((input) => {
    input.addEventListener('change', syncExportPeriodFields);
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

  exportForm?.addEventListener('submit', function (event) {
    const isPeriod = exportDateSelectionInputs.some((input) => input.checked && input.value === 'period');
    if (!isPeriod) {
      return;
    }

    const from = exportDateFrom?.value ?? '';
    const to = exportDateTo?.value ?? '';
    if (from === '' || to === '') {
      event.preventDefault();
      window.alert('Please select From Date and To Date.');
      return;
    }

    if (from > to) {
      event.preventDefault();
      window.alert('From Date cannot be after To Date.');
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

  const parseUiDate = (raw) => {
    const value = String(raw || '').trim();
    if (value === '') {
      return '';
    }

    const ymd = /^(\d{4})-(\d{2})-(\d{2})$/.exec(value);
    if (ymd) {
      const y = Number(ymd[1]);
      const m = Number(ymd[2]);
      const d = Number(ymd[3]);
      const date = new Date(y, m - 1, d);
      if (date.getFullYear() === y && (date.getMonth() + 1) === m && date.getDate() === d) {
        return `${ymd[1]}-${ymd[2]}-${ymd[3]}`;
      }
      return null;
    }

    const dmy = /^(\d{2})[\/\-.](\d{2})[\/\-.](\d{4})$/.exec(value);
    if (!dmy) {
      return null;
    }
    const d = Number(dmy[1]);
    const m = Number(dmy[2]);
    const y = Number(dmy[3]);
    const date = new Date(y, m - 1, d);
    if (date.getFullYear() !== y || (date.getMonth() + 1) !== m || date.getDate() !== d) {
      return null;
    }
    return `${String(y).padStart(4, '0')}-${String(m).padStart(2, '0')}-${String(d).padStart(2, '0')}`;
  };

  searchForm?.addEventListener('submit', function (event) {
    const fromRaw = searchDateFrom?.value ?? '';
    const toRaw = searchDateTo?.value ?? '';
    const fromParsed = parseUiDate(fromRaw);
    const toParsed = parseUiDate(toRaw);

    if (fromRaw.trim() !== '' && fromParsed === null) {
      event.preventDefault();
      window.alert('Invalid From date. Use dd/MM/yyyy.');
      searchDateFrom?.focus();
      return;
    }
    if (toRaw.trim() !== '' && toParsed === null) {
      event.preventDefault();
      window.alert('Invalid To date. Use dd/MM/yyyy.');
      searchDateTo?.focus();
      return;
    }

    if (fromParsed !== '' && toParsed !== '' && fromParsed !== null && toParsed !== null && fromParsed > toParsed) {
      event.preventDefault();
      window.alert('From date cannot be after To date.');
      searchDateFrom?.focus();
    }
  });

  typeFilter?.addEventListener('change', function () {
    filterForm?.requestSubmit();
  });

  periodFilter?.addEventListener('change', function () {
    filterForm?.requestSubmit();
  });

  selectAll?.addEventListener('change', function () {
    rowCheckboxes().forEach((cb) => { cb.checked = !!selectAll.checked; });
    updateSelectionState();
  });
  bulkSelectAll?.addEventListener('change', function () {
    rowCheckboxes().forEach((cb) => { cb.checked = !!bulkSelectAll.checked; });
    updateSelectionState();
  });

  rowCheckboxes().forEach((checkbox) => {
    checkbox.addEventListener('click', function (event) {
      event.stopPropagation();
    });
    checkbox.addEventListener('change', updateSelectionState);
  });

  clearSelection?.addEventListener('click', function () {
    rowCheckboxes().forEach((cb) => { cb.checked = false; });
    if (bulkActionSelect) {
      bulkActionSelect.value = '';
    }
    updateSelectionState();
  });

  bulkActionSelect?.addEventListener('change', function () {
    const action = bulkActionSelect.value;
    if (action === '') {
      return;
    }
    const count = rowCheckboxes().filter((cb) => cb.checked).length;
    if (count === 0) {
      window.alert('Select at least one adjustment first.');
      bulkActionSelect.value = '';
      return;
    }
    if (action === 'delete') {
      bulkForm?.requestSubmit();
    }
    bulkActionSelect.value = '';
  });

  bulkForm?.addEventListener('submit', function (event) {
    const count = rowCheckboxes().filter((cb) => cb.checked).length;
    if (count === 0) {
      event.preventDefault();
      return;
    }
    if (!window.confirm('Delete selected inventory adjustments?')) {
      event.preventDefault();
    }
  });

  document.querySelectorAll('.adjustment-row').forEach((row) => {
    row.addEventListener('click', function (event) {
      if (event.target.closest('a, button, input, select, textarea, label')) {
        return;
      }
      const showUrl = row.getAttribute('data-show-url');
      if (showUrl) {
        window.location.href = showUrl;
      }
    });
  });

  document.addEventListener('click', function (event) {
    if (!moreMenu || !moreMenu.contains(event.target)) {
      closeMoreMenu();
    }
    if (exportModal && event.target instanceof Element && event.target.hasAttribute('data-adjustments-export-close')) {
      closeExportModal();
    }
    if (searchModal && event.target instanceof Element && event.target.hasAttribute('data-adjustments-search-close')) {
      closeSearchModal();
    }
  });

  document.addEventListener('keydown', function (event) {
    if (event.key === 'Escape') {
      closeExportModal();
      closeSearchModal();
      closeMoreMenu();
    }
  });

  syncExportPeriodFields();
  updateSelectionState();
});
</script>

<?= $this->endSection() ?>
