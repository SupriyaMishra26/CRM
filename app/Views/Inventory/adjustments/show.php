<?= $this->extend('layouts/main') ?>
<?= $this->section('content') ?>

<?php
$adjustment = is_array($adjustment ?? null) ? $adjustment : [];
$adjustments = is_array($adjustments ?? null) ? $adjustments : [];
$adjustmentAccounts = is_array($adjustmentAccounts ?? null) ? $adjustmentAccounts : [];
$attachments = is_array($attachments ?? null) ? $attachments : [];
$listUrl = (string) ($listUrl ?? site_url('inventory/adjustments'));
$currentUser = (string) ($currentUser ?? 'User');
$filterType = (string) ($filterType ?? 'all');
$filterPeriod = (string) ($filterPeriod ?? 'all');
$searchQuery = (string) ($searchQuery ?? '');
$sortField = (string) ($sortField ?? 'date');
$sortDir = (string) ($sortDir ?? 'desc');
$currentId = (int) ($adjustment['id'] ?? 0);
$todayDate = date('Y-m-d');
$exportDefaultType = in_array($filterType, ['quantity', 'value'], true) ? $filterType : 'all';

$createdBy = trim((string) ($adjustment['created_by'] ?? $currentUser));
$updatedBy = trim((string) ($adjustment['updated_by'] ?? $currentUser));
if ($createdBy === '') {
  $createdBy = $currentUser;
}
if ($updatedBy === '') {
  $updatedBy = $currentUser;
}

$baseListParams = [
  'type' => $filterType,
  'period' => $filterPeriod,
  'q' => $searchQuery,
  'sort' => $sortField,
  'dir' => $sortDir,
];
$listQuery = http_build_query($baseListParams);
$listPath = '/inventory/adjustments' . ($listQuery !== '' ? '?' . $listQuery : '');

$request = service('request');
$selectedInput = $request->getGet('selected_ids');
$selectedMap = [];
$selectedTokens = [];
if (is_array($selectedInput)) {
  foreach ($selectedInput as $rawToken) {
    $parts = preg_split('/\s*,\s*/', (string) $rawToken) ?: [];
    foreach ($parts as $part) {
      $selectedTokens[] = $part;
    }
  }
} else {
  $selectedTokens = preg_split('/\s*,\s*/', (string) $selectedInput) ?: [];
}
foreach ($selectedTokens as $token) {
  $id = (int) $token;
  if ($id > 0) {
    $selectedMap[$id] = true;
  }
}

$currentShowParams = $baseListParams;
if ($selectedMap !== []) {
  $currentShowParams['selected_ids'] = implode(',', array_map('intval', array_keys($selectedMap)));
}
$currentShowQuery = http_build_query($currentShowParams);
$currentShowPath = '/inventory/adjustments/' . $currentId . ($currentShowQuery !== '' ? '?' . $currentShowQuery : '');

$buildListUrl = static function (array $override = []) use ($baseListParams): string {
  $params = $baseListParams;
  foreach ($override as $key => $value) {
    if ($value === null || $value === '') {
      unset($params[$key]);
      continue;
    }
    $params[$key] = $value;
  }
  $query = http_build_query($params);
  return site_url('inventory/adjustments') . ($query !== '' ? '?' . $query : '');
};

$buildShowUrl = static function (int $targetId, bool $includeSelection = true, array $override = []) use ($baseListParams, $selectedMap): string {
  $params = $baseListParams;
  if ($includeSelection && $selectedMap !== []) {
    $params['selected_ids'] = implode(',', array_map('intval', array_keys($selectedMap)));
  }
  foreach ($override as $key => $value) {
    if ($value === null || $value === '') {
      unset($params[$key]);
      continue;
    }
    $params[$key] = $value;
  }

  $query = http_build_query($params);
  $url = site_url('inventory/adjustments/' . $targetId);
  return $url . ($query !== '' ? '?' . $query : '');
};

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

$adjustmentType = strtolower((string) ($adjustment['adjustment_type'] ?? 'quantity'));
$isQuantity = $adjustmentType === 'quantity';
$status = strtoupper((string) ($adjustment['status'] ?? 'DRAFT'));
$isDraft = strtolower($status) === 'draft';
$statusLabel = $isDraft ? 'Draft' : 'Adjusted';
$pdfDownloadUrl = site_url('inventory/adjustments/' . $currentId . '/pdf');
$uploadAttachmentUrl = site_url('inventory/adjustments/' . $currentId . '/attachments');
?>

<div class="w-full space-y-4">
  <?php if (session('success')): ?>
    <div class="rounded-md border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-700"><?= esc(session('success')) ?></div>
  <?php endif; ?>
  <?php if (session('error')): ?>
    <div class="rounded-md border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700"><?= esc(session('error')) ?></div>
  <?php endif; ?>

  <div class="bg-white rounded-xl border border-gray-200 shadow-sm overflow-visible">
    <div class="grid grid-cols-1 xl:grid-cols-[360px_minmax(0,1fr)] min-h-[78vh]">
      <aside class="border-r border-gray-200 min-w-0">
        <div class="h-14 px-3 border-b border-gray-200 flex items-center justify-between">
          <h1 class="text-xl font-semibold text-gray-900">Inventory Adjustments</h1>
          <div class="flex items-center gap-2">
            <a href="<?= site_url('inventory/adjustments/new') ?>" class="h-8 w-8 rounded-md bg-blue-600 text-white inline-flex items-center justify-center hover:bg-blue-700" title="New">
              <i data-lucide="plus" class="w-4 h-4"></i>
            </a>
            <div id="adjustments_sidebar_more_menu" class="relative">
              <button type="button" id="adjustments_sidebar_more_btn" class="h-8 w-8 rounded-md border border-gray-300 text-gray-600 hover:bg-gray-50 inline-flex items-center justify-center" title="More">
                <i data-lucide="more-horizontal" class="w-4 h-4"></i>
              </button>
              <div id="adjustments_sidebar_more_dropdown" class="hidden absolute right-0 top-full mt-2 w-64 bg-white border border-gray-200 rounded-lg shadow-lg z-40 py-1 text-sm">
                <button type="button" id="adjustments_sidebar_sort_toggle" class="w-full px-3 py-2 text-left text-gray-700 hover:bg-gray-50 inline-flex items-center justify-between">
                  <span class="inline-flex items-center gap-2">
                    <i data-lucide="arrow-up-down" class="w-4 h-4 text-blue-600"></i>
                    Sort by
                  </span>
                  <i data-lucide="chevron-right" class="w-4 h-4 text-gray-400"></i>
                </button>
                <button type="button" id="adjustments_sidebar_import_toggle" class="w-full px-3 py-2 text-left text-gray-700 hover:bg-gray-50 inline-flex items-center justify-between">
                  <span class="inline-flex items-center gap-2">
                    <i data-lucide="download" class="w-4 h-4 text-blue-600"></i>
                    Import
                  </span>
                  <i data-lucide="chevron-right" class="w-4 h-4 text-gray-400"></i>
                </button>
                <button
                  type="button"
                  id="adjustments_sidebar_export_toggle"
                  data-adjustments-export-open
                  data-adjustment-type="<?= esc($exportDefaultType) ?>"
                  class="w-full px-3 py-2 text-left text-gray-700 hover:bg-gray-50 inline-flex items-center gap-2"
                >
                  <i data-lucide="upload" class="w-4 h-4 text-blue-600"></i>
                  Export Inventory Adjustments
                </button>
                <a href="<?= esc($buildShowUrl($currentId, true)) ?>" class="px-3 py-2 text-gray-700 hover:bg-gray-50 inline-flex items-center gap-2 w-full">
                  <i data-lucide="refresh-cw" class="w-4 h-4 text-blue-600"></i>
                  Refresh List
                </a>
                <div id="adjustments_sidebar_sort_submenu" class="hidden absolute left-full top-0 ml-2 w-52 bg-white border border-gray-200 rounded-lg shadow-lg py-1 text-sm z-50">
                  <a href="<?= esc($buildShowUrl($currentId, true, ['sort' => 'date', 'dir' => $sortField === 'date' && $sortDir === 'asc' ? 'desc' : 'asc'])) ?>" class="block px-3 py-1.5 text-xs text-gray-700 hover:bg-gray-50">Date <?= $sortField === 'date' ? ($sortDir === 'asc' ? '(ASC)' : '(DESC)') : '' ?></a>
                  <a href="<?= esc($buildShowUrl($currentId, true, ['sort' => 'reason', 'dir' => $sortField === 'reason' && $sortDir === 'asc' ? 'desc' : 'asc'])) ?>" class="block px-3 py-1.5 text-xs text-gray-700 hover:bg-gray-50">Reason <?= $sortField === 'reason' ? ($sortDir === 'asc' ? '(ASC)' : '(DESC)') : '' ?></a>
                  <a href="<?= esc($buildShowUrl($currentId, true, ['sort' => 'created_time', 'dir' => $sortField === 'created_time' && $sortDir === 'asc' ? 'desc' : 'asc'])) ?>" class="block px-3 py-1.5 text-xs text-gray-700 hover:bg-gray-50">Created Time <?= $sortField === 'created_time' ? ($sortDir === 'asc' ? '(ASC)' : '(DESC)') : '' ?></a>
                  <a href="<?= esc($buildShowUrl($currentId, true, ['sort' => 'last_modified_time', 'dir' => $sortField === 'last_modified_time' && $sortDir === 'asc' ? 'desc' : 'asc'])) ?>" class="block px-3 py-1.5 text-xs text-gray-700 hover:bg-gray-50">Last Modified Time <?= $sortField === 'last_modified_time' ? ($sortDir === 'asc' ? '(ASC)' : '(DESC)') : '' ?></a>
                </div>
                <div id="adjustments_sidebar_import_submenu" class="hidden absolute left-full top-10 ml-2 w-56 bg-white border border-gray-200 rounded-lg shadow-lg py-1 text-sm z-50">
                  <a href="<?= esc(site_url('inventory/adjustments/import/quantity')) ?>" class="block px-3 py-1.5 text-xs text-gray-700 hover:bg-gray-50">Import Quantity Adjustments</a>
                  <a href="<?= esc(site_url('inventory/adjustments/import/value')) ?>" class="block px-3 py-1.5 text-xs text-gray-700 hover:bg-gray-50">Import Value Adjustments</a>
                </div>
              </div>
            </div>
          </div>
        </div>

        <form id="adjustments_sidebar_bulk_form" method="post" action="<?= site_url('inventory/adjustments/delete') ?>">
          <?= csrf_field() ?>
          <input type="hidden" name="return_url" value="<?= esc($listPath) ?>">

          <div id="adjustments_sidebar_bulk_bar" class="hidden border-b border-gray-200 bg-slate-50/80 px-3 py-2">
            <div class="flex items-center justify-between gap-2">
              <div class="flex items-center gap-2">
                <input type="checkbox" id="adjustments_sidebar_select_all" class="rounded border-gray-300" aria-label="Select all adjustments">
                <select id="adjustments_sidebar_bulk_action" class="h-8 w-36 rounded-md border border-gray-300 bg-white px-2 text-xs text-gray-700">
                  <option value="" selected disabled hidden>Bulk Actions</option>
                  <option value="delete">Delete</option>
                </select>
              </div>
              <div class="flex items-center gap-1 text-xs text-gray-700 shrink-0">
                <span id="adjustments_sidebar_selected_count" class="h-6 min-w-6 px-1.5 rounded-full bg-blue-100 text-blue-700 inline-flex items-center justify-center font-semibold">0</span>
                <span>Selected</span>
                <button type="button" id="adjustments_sidebar_clear" class="inline-flex items-center justify-center h-7 w-7 rounded text-red-500 hover:bg-red-50" title="Clear selection">
                  <i data-lucide="x" class="w-4 h-4"></i>
                </button>
              </div>
            </div>
          </div>

          <div class="px-3 py-2 border-b border-gray-200">
            <div class="flex items-center gap-2 text-xs">
              <select id="adjustments_sidebar_type" class="h-8 px-2 rounded-md border border-gray-300 text-xs">
                <option value="all" <?= $filterType === 'all' ? 'selected' : '' ?>>All</option>
                <option value="quantity" <?= $filterType === 'quantity' ? 'selected' : '' ?>>By Quantity</option>
                <option value="value" <?= $filterType === 'value' ? 'selected' : '' ?>>By Value</option>
              </select>
              <select id="adjustments_sidebar_period" class="h-8 px-2 rounded-md border border-gray-300 text-xs">
                <option value="all" <?= $filterPeriod === 'all' ? 'selected' : '' ?>>All</option>
                <option value="today" <?= $filterPeriod === 'today' ? 'selected' : '' ?>>Today</option>
                <option value="this_week" <?= $filterPeriod === 'this_week' ? 'selected' : '' ?>>This Week</option>
                <option value="this_month" <?= $filterPeriod === 'this_month' ? 'selected' : '' ?>>This Month</option>
                <option value="this_quarter" <?= $filterPeriod === 'this_quarter' ? 'selected' : '' ?>>This Quarter</option>
                <option value="this_year" <?= $filterPeriod === 'this_year' ? 'selected' : '' ?>>This Year</option>
              </select>
            </div>
          </div>

          <div id="adjustments_sidebar_list" class="max-h-[calc(78vh-106px)] overflow-y-auto">
            <?php if ($adjustments !== []): ?>
              <?php foreach ($adjustments as $row): ?>
                <?php
                $rowId = (int) ($row['id'] ?? 0);
                $isCurrent = $rowId === $currentId;
                $isSelected = isset($selectedMap[$rowId]);
                $rowStatus = strtolower((string) ($row['status'] ?? 'draft'));
                $rowStatusClass = $rowStatus === 'adjusted' ? 'text-blue-700' : 'text-gray-500';
                ?>
                <div
                  class="adjustment-sidebar-row border-b border-gray-100 cursor-pointer <?= $isSelected ? 'bg-blue-50/60' : ($isCurrent ? 'bg-slate-100' : 'hover:bg-gray-50') ?>"
                  data-show-url="<?= esc($buildShowUrl($rowId, false)) ?>"
                  data-current="<?= $isCurrent ? '1' : '0' ?>"
                  tabindex="0"
                >
                  <div class="px-3 py-2.5 flex items-start justify-between gap-2">
                    <div class="flex items-start gap-2 min-w-0">
                      <input
                        type="checkbox"
                        name="selected_ids[]"
                        value="<?= esc((string) $rowId) ?>"
                        class="adjustment-sidebar-check mt-1 rounded border-gray-300"
                        <?= $isSelected ? 'checked' : '' ?>
                      >
                      <div class="min-w-0">
                        <div class="text-sm font-medium text-blue-700 truncate"><?= esc((string) ($row['reference_number'] ?: ('ADJ-' . $rowId))) ?></div>
                        <div class="text-sm text-gray-700 truncate"><?= esc((string) ($row['reason'] ?? '-')) ?></div>
                        <div class="text-xs <?= esc($rowStatusClass) ?> uppercase tracking-wide"><?= esc($rowStatus) ?></div>
                      </div>
                    </div>
                    <div class="text-sm text-gray-700 whitespace-nowrap"><?= esc($formatDate((string) ($row['adjustment_date'] ?? null))) ?></div>
                  </div>
                </div>
              <?php endforeach; ?>
            <?php else: ?>
              <div class="px-4 py-6 text-sm text-gray-400">No inventory adjustments found.</div>
            <?php endif; ?>
          </div>
        </form>
      </aside>

      <section class="min-w-0 flex flex-col">
        <div class="h-14 px-4 border-b border-gray-200 flex items-center justify-between print:hidden">
          <h2 class="text-2xl leading-none font-semibold text-gray-900">Adjustment Details</h2>
          <div class="flex items-center gap-2 print:hidden">
            <button type="button" id="adjustment_attachment_btn" class="h-8 w-8 rounded-md border border-gray-300 text-gray-600 hover:bg-gray-50 inline-flex items-center justify-center" title="Attachments">
              <i data-lucide="paperclip" class="w-4 h-4"></i>
            </button>
            <span class="h-6 w-px bg-gray-200"></span>
            <a href="<?= esc($buildListUrl()) ?>" class="h-8 w-8 rounded-md text-red-500 hover:bg-red-50 inline-flex items-center justify-center" title="Close">
              <i data-lucide="x" class="w-4 h-4"></i>
            </a>
          </div>
        </div>

        <div class="h-12 px-4 border-b border-gray-200 bg-slate-50/50 print:hidden">
          <div class="h-full flex items-center gap-3 text-sm text-gray-700">
            <div id="adjustment_print_menu" class="relative">
              <button type="button" id="adjustment_print_btn" class="h-8 px-2.5 rounded-md border border-gray-300 bg-white hover:bg-gray-50 inline-flex items-center gap-1.5">
                <i data-lucide="file-text" class="w-3.5 h-3.5"></i>
                PDF/Print
                <i data-lucide="chevron-down" class="w-3.5 h-3.5"></i>
              </button>
              <div id="adjustment_print_dropdown" class="hidden absolute left-0 top-full mt-1 w-28 bg-white border border-gray-200 rounded-md shadow-lg z-30 py-1">
                <button type="button" data-print-action="pdf" class="w-full px-3 py-1.5 text-left text-sm text-gray-700 hover:bg-blue-50 hover:text-blue-700">PDF</button>
                <button type="button" data-print-action="print" class="w-full px-3 py-1.5 text-left text-sm text-gray-700 hover:bg-blue-50 hover:text-blue-700">Print</button>
              </div>
            </div>

            <?php if ($isDraft): ?>
              <form method="post" action="<?= site_url('inventory/adjustments/' . $currentId . '/convert') ?>">
                <?= csrf_field() ?>
                <input type="hidden" name="return_url" value="<?= esc($currentShowPath) ?>">
                <button type="submit" class="h-8 px-3 rounded-md border border-gray-300 bg-white hover:bg-gray-50 text-gray-700">Convert to Adjusted</button>
              </form>
            <?php else: ?>
              <a href="<?= site_url('inventory/adjustments/' . $currentId . '/edit') . '?return_url=' . rawurlencode($currentShowPath) ?>" class="h-8 px-3 rounded-md border border-gray-300 bg-white hover:bg-gray-50 inline-flex items-center gap-1.5 text-gray-700">
                <i data-lucide="pencil" class="w-3.5 h-3.5"></i>
                Edit
              </a>
              <span class="h-8 px-3 rounded-md border border-blue-200 bg-blue-50 text-blue-700 inline-flex items-center">Adjusted</span>
            <?php endif; ?>

            <div id="adjustment_more_menu" class="relative">
              <button type="button" id="adjustment_more_btn" class="h-8 w-8 rounded-md border border-gray-300 bg-white hover:bg-gray-50 inline-flex items-center justify-center">
                <i data-lucide="more-horizontal" class="w-4 h-4"></i>
              </button>
              <div id="adjustment_more_dropdown" class="hidden absolute left-0 top-full mt-1 w-28 bg-white border border-gray-200 rounded-md shadow-lg z-30 py-1">
                <form method="post" action="<?= site_url('inventory/adjustments/delete') ?>" onsubmit="return confirm('Delete this inventory adjustment?');">
                  <?= csrf_field() ?>
                  <input type="hidden" name="selected_ids[]" value="<?= esc((string) ((int) ($adjustment['id'] ?? 0))) ?>">
                  <input type="hidden" name="return_url" value="<?= esc($listPath) ?>">
                  <button type="submit" class="w-full px-3 py-1.5 text-left text-sm text-red-600 hover:bg-red-50">Delete</button>
                </form>
              </div>
            </div>
          </div>
        </div>

        <div class="p-4 sm:p-6 overflow-y-auto">
          <div class="flex items-center justify-end gap-2 mb-3 print:hidden">
            <span class="text-xl italic text-gray-800">Show PDF View</span>
            <button type="button" id="adjustment_pdf_toggle" class="relative h-6 w-12 rounded-full bg-blue-500 transition-colors">
              <span id="adjustment_pdf_toggle_thumb" class="absolute top-0.5 right-0.5 h-5 w-5 rounded-full bg-white shadow"></span>
            </button>
          </div>

          <div id="adjustment_pdf_view">
            <div id="adjustment_print_area" class="relative max-w-[1050px] mx-auto rounded-md border border-gray-200 bg-white p-6 sm:p-8">
              <div class="absolute top-0 left-0 w-24 h-24 overflow-hidden pointer-events-none">
                <span class="absolute -left-7 top-5 w-28 rotate-[-45deg] bg-slate-400 text-white text-sm font-medium text-center py-1.5"><?= esc($statusLabel) ?></span>
              </div>

              <div class="flex items-start justify-between gap-4 mb-5">
                <div class="text-[30px] font-medium tracking-wide text-gray-900">INVENTORY ADJUSTMENT</div>
                <div class="w-full max-w-sm">
                  <div class="grid grid-cols-[130px_16px_1fr] gap-y-1 text-sm text-gray-700">
                    <div class="text-right">Date</div><div class="text-center">:</div><div><?= esc($formatDate((string) ($adjustment['adjustment_date'] ?? null))) ?></div>
                    <div class="text-right">Ref#</div><div class="text-center">:</div><div><?= esc((string) ($adjustment['reference_number'] ?? '-')) ?></div>
                    <div class="text-right">Reason</div><div class="text-center">:</div><div><?= esc((string) ($adjustment['reason'] ?? '-')) ?></div>
                    <div class="text-right">Account</div><div class="text-center">:</div><div><?= esc((string) ($adjustment['adjustment_account'] ?? '-')) ?></div>
                    <div class="text-right">Adjustment Type</div><div class="text-center">:</div><div><?= esc(ucfirst($adjustmentType)) ?></div>
                    <div class="text-right">Created By</div><div class="text-center">:</div><div><?= esc($createdBy) ?></div>
                  </div>
                </div>
              </div>

              <div class="rounded-md border border-gray-200 overflow-hidden mb-4">
                <table class="min-w-full text-sm">
                  <thead class="bg-gray-800 text-white">
                    <tr>
                      <th class="px-3 py-2 text-left font-medium">#</th>
                      <th class="px-3 py-2 text-left font-medium">Item & Description</th>
                      <?php if ($isQuantity): ?>
                        <th class="px-3 py-2 text-right font-medium">Quantity Adjusted</th>
                        <th class="px-3 py-2 text-right font-medium">Cost Price</th>
                      <?php else: ?>
                        <th class="px-3 py-2 text-right font-medium">Adjusted Value</th>
                      <?php endif; ?>
                    </tr>
                  </thead>
                  <tbody>
                    <tr>
                      <td class="px-3 py-2 text-gray-700">1</td>
                      <td class="px-3 py-2 text-gray-800"><?= esc((string) ($adjustment['item_name'] ?? 'Item')) ?></td>
                      <?php if ($isQuantity): ?>
                        <td class="px-3 py-2 text-right text-gray-700">
                          <?= esc(number_format((float) ($adjustment['quantity_adjusted'] ?? 0), 2)) ?>
                          <?php if (! empty($adjustment['item_unit'])): ?><div class="text-xs text-gray-500"><?= esc((string) $adjustment['item_unit']) ?></div><?php endif; ?>
                        </td>
                        <td class="px-3 py-2 text-right text-gray-700">Rs <?= esc(number_format((float) ($adjustment['cost_price'] ?? 0), 2)) ?></td>
                      <?php else: ?>
                        <td class="px-3 py-2 text-right text-gray-700">Rs <?= esc(number_format((float) ($adjustment['adjusted_value'] ?? 0), 2)) ?></td>
                      <?php endif; ?>
                    </tr>
                  </tbody>
                </table>
              </div>
            </div>
          </div>

          <div id="adjustment_overview_view" class="hidden max-w-[980px] mx-auto">
            <div class="grid grid-cols-1 lg:grid-cols-[210px_1fr] gap-y-3 text-sm text-gray-800">
              <div>Date</div><div><?= esc($formatDate((string) ($adjustment['adjustment_date'] ?? null))) ?></div>
              <div>Reason</div><div><?= esc((string) ($adjustment['reason'] ?? '-')) ?></div>
              <div>Status</div>
              <div>
                <span class="inline-flex items-center rounded px-2 py-0.5 text-xs font-medium <?= $isDraft ? 'bg-gray-200 text-gray-700' : 'bg-blue-100 text-blue-700' ?>">
                  <?= esc($status) ?>
                </span>
              </div>
              <div>Account</div><div><?= esc((string) ($adjustment['adjustment_account'] ?? '-')) ?></div>
              <div>Adjustment Type</div><div><?= esc(ucfirst($adjustmentType)) ?></div>
              <div>Reference Number</div><div><?= esc((string) ($adjustment['reference_number'] ?? '-')) ?></div>
              <div>Adjusted By</div><div><?= esc($createdBy) ?></div>
              <div>Created Time</div><div><?= esc($formatDateTime((string) ($adjustment['created_at'] ?? null))) ?></div>
            </div>

            <div class="mt-6 border-t border-gray-200 pt-4">
              <h3 class="text-base font-semibold text-gray-900 mb-2">Adjusted Items</h3>
              <table class="min-w-full text-sm border border-gray-200 rounded-md overflow-hidden">
                <thead class="bg-gray-50 text-gray-600">
                  <tr>
                    <th class="px-3 py-2 text-left font-medium">Item Details</th>
                    <th class="px-3 py-2 text-right font-medium"><?= $isQuantity ? 'Quantity Adjusted' : 'Adjusted Value' ?></th>
                  </tr>
                </thead>
                <tbody>
                  <tr class="border-t border-gray-100">
                    <td class="px-3 py-2 text-gray-800"><?= esc((string) ($adjustment['item_name'] ?? 'Item')) ?></td>
                    <td class="px-3 py-2 text-right text-gray-700">
                      <?php if ($isQuantity): ?>
                        <?= esc(number_format((float) ($adjustment['quantity_adjusted'] ?? 0), 2)) ?>
                      <?php else: ?>
                        Rs <?= esc(number_format((float) ($adjustment['adjusted_value'] ?? 0), 2)) ?>
                      <?php endif; ?>
                    </td>
                  </tr>
                </tbody>
              </table>
            </div>

          </div>

          <div class="mt-8 border-t border-gray-200 pt-4">
            <div class="inline-flex items-center border-b-2 border-blue-600 pb-0.5 text-sm font-medium text-gray-900">Journal</div>
            <?php if ($isDraft): ?>
              <p class="mt-2 text-sm text-gray-500">Journal entries will not be available for Inventory Adjustments in the Draft state.</p>
            <?php else: ?>
              <?php
              $journalAmount = $isQuantity
                ? abs((float) ($adjustment['quantity_adjusted'] ?? 0) * (float) ($adjustment['cost_price'] ?? 0))
                : abs((float) ($adjustment['adjusted_value'] ?? 0));
              $journalTitle = $isQuantity ? 'Inventory Adjustment By Quantity' : 'Inventory Adjustment By Value';
              ?>
              <p class="mt-2 text-xs text-gray-500">Amount is displayed in your base currency INR</p>
              <h3 class="mt-2 text-lg font-semibold text-gray-900"><?= esc($journalTitle) ?></h3>

              <div class="mt-3 overflow-x-auto">
                <table class="min-w-full text-sm">
                  <thead class="text-gray-500 uppercase text-xs">
                    <tr class="border-b border-gray-200">
                      <th class="px-2 py-2 text-left font-medium">Account</th>
                      <th class="px-2 py-2 text-right font-medium">Debit</th>
                      <th class="px-2 py-2 text-right font-medium">Credit</th>
                    </tr>
                  </thead>
                  <tbody class="text-gray-800">
                    <tr>
                      <td class="px-2 py-1.5">Inventory Asset</td>
                      <td class="px-2 py-1.5 text-right"><?= esc(number_format($journalAmount, 2)) ?></td>
                      <td class="px-2 py-1.5 text-right">0.00</td>
                    </tr>
                    <tr>
                      <td class="px-2 py-1.5"><?= esc((string) ($adjustment['adjustment_account'] ?? '-')) ?></td>
                      <td class="px-2 py-1.5 text-right">0.00</td>
                      <td class="px-2 py-1.5 text-right"><?= esc(number_format($journalAmount, 2)) ?></td>
                    </tr>
                    <tr class="border-t border-gray-200 font-semibold">
                      <td class="px-2 py-2"></td>
                      <td class="px-2 py-2 text-right"><?= esc(number_format($journalAmount, 2)) ?></td>
                      <td class="px-2 py-2 text-right"><?= esc(number_format($journalAmount, 2)) ?></td>
                    </tr>
                  </tbody>
                </table>
              </div>
            <?php endif; ?>
          </div>
        </div>
      </section>
    </div>
  </div>
</div>

<div id="adjustment_attachment_modal" class="fixed inset-0 z-50 hidden items-start justify-center bg-slate-900/30 px-4 pt-24">
  <div class="w-full max-w-md rounded-lg border border-gray-200 bg-white shadow-xl">
    <div class="px-4 py-3 border-b border-gray-200 flex items-center justify-between">
      <h3 class="text-sm font-semibold text-gray-900">Attachments</h3>
      <button type="button" id="adjustment_attachment_close" class="h-6 w-6 rounded text-red-500 hover:bg-red-50 inline-flex items-center justify-center">
        <i data-lucide="x" class="w-4 h-4"></i>
      </button>
    </div>
    <div class="px-4 py-4 space-y-3">
      <?php if ($attachments === []): ?>
        <p class="text-center text-sm text-gray-500">No Files Attached</p>
      <?php else: ?>
        <ul class="space-y-1.5 max-h-44 overflow-y-auto">
          <?php foreach ($attachments as $attachment): ?>
            <?php
            $attachmentId = (int) ($attachment['id'] ?? 0);
            $attachmentName = trim((string) ($attachment['file_name'] ?? 'Attachment'));
            $attachmentSize = (int) ($attachment['file_size'] ?? 0);
            $attachmentSizeText = $attachmentSize > 0 ? number_format($attachmentSize / 1024, 1) . ' KB' : '-';
            ?>
            <li class="flex items-center justify-between gap-2 text-sm">
              <a href="<?= site_url('inventory/adjustments/' . $currentId . '/attachments/' . $attachmentId) ?>" class="text-blue-600 hover:underline truncate"><?= esc($attachmentName) ?></a>
              <span class="shrink-0 text-xs text-gray-500"><?= esc($attachmentSizeText) ?></span>
            </li>
          <?php endforeach; ?>
        </ul>
      <?php endif; ?>

      <form method="post" action="<?= esc($uploadAttachmentUrl) ?>" enctype="multipart/form-data" class="space-y-2">
        <?= csrf_field() ?>
        <input type="hidden" name="return_url" value="<?= esc($currentShowPath) ?>">
        <label for="adjustment_attachments_input" class="h-10 rounded-md border border-dashed border-gray-300 hover:border-blue-400 text-sm text-gray-700 inline-flex items-center justify-center gap-2 px-4 cursor-pointer">
          <i data-lucide="upload" class="w-4 h-4"></i>
          Upload your Files
        </label>
        <input id="adjustment_attachments_input" type="file" name="attachments[]" multiple class="hidden">
        <p class="text-xs text-gray-500">You can upload a maximum of 5 files, 10MB each</p>
        <div class="flex items-center justify-end gap-2">
          <button type="button" id="adjustment_attachment_cancel" class="h-8 px-3 rounded-md border border-gray-300 text-sm text-gray-700 hover:bg-gray-50">Cancel</button>
          <button type="submit" class="h-8 px-3 rounded-md bg-blue-600 text-sm text-white hover:bg-blue-700">Upload</button>
        </div>
      </form>
    </div>
  </div>
</div>

<?= view('Inventory/adjustments/_export_modal', ['todayDate' => $todayDate]) ?>

<style>
@media print {
  body {
    background: #fff;
  }
  .print\:hidden,
  aside {
    display: none !important;
  }
  #adjustment_print_area {
    padding: 0;
  }
}
</style>

<script>
document.addEventListener('DOMContentLoaded', function () {
  const printMenu = document.getElementById('adjustment_print_menu');
  const printBtn = document.getElementById('adjustment_print_btn');
  const printDropdown = document.getElementById('adjustment_print_dropdown');
  const printActionButtons = Array.from(document.querySelectorAll('[data-print-action]'));
  const moreMenu = document.getElementById('adjustment_more_menu');
  const moreBtn = document.getElementById('adjustment_more_btn');
  const moreDropdown = document.getElementById('adjustment_more_dropdown');
  const sidebarMoreMenu = document.getElementById('adjustments_sidebar_more_menu');
  const sidebarMoreBtn = document.getElementById('adjustments_sidebar_more_btn');
  const sidebarMoreDropdown = document.getElementById('adjustments_sidebar_more_dropdown');
  const sidebarSortToggle = document.getElementById('adjustments_sidebar_sort_toggle');
  const sidebarSortSubmenu = document.getElementById('adjustments_sidebar_sort_submenu');
  const sidebarImportToggle = document.getElementById('adjustments_sidebar_import_toggle');
  const sidebarImportSubmenu = document.getElementById('adjustments_sidebar_import_submenu');
  const sidebarExportToggle = document.getElementById('adjustments_sidebar_export_toggle');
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
  const pdfToggle = document.getElementById('adjustment_pdf_toggle');
  const pdfToggleThumb = document.getElementById('adjustment_pdf_toggle_thumb');
  const pdfView = document.getElementById('adjustment_pdf_view');
  const overviewView = document.getElementById('adjustment_overview_view');
  const attachmentBtn = document.getElementById('adjustment_attachment_btn');
  const attachmentModal = document.getElementById('adjustment_attachment_modal');
  const attachmentClose = document.getElementById('adjustment_attachment_close');
  const attachmentCancel = document.getElementById('adjustment_attachment_cancel');
  const bulkForm = document.getElementById('adjustments_sidebar_bulk_form');
  const bulkBar = document.getElementById('adjustments_sidebar_bulk_bar');
  const bulkSelectAll = document.getElementById('adjustments_sidebar_select_all');
  const bulkActionSelect = document.getElementById('adjustments_sidebar_bulk_action');
  const clearSelectionBtn = document.getElementById('adjustments_sidebar_clear');
  const selectedCount = document.getElementById('adjustments_sidebar_selected_count');
  const typeFilter = document.getElementById('adjustments_sidebar_type');
  const periodFilter = document.getElementById('adjustments_sidebar_period');
  const currentShowBaseUrl = <?= json_encode(site_url('inventory/adjustments/' . $currentId)) ?>;
  const searchQuery = <?= json_encode($searchQuery) ?>;
  const sortField = <?= json_encode($sortField) ?>;
  const sortDir = <?= json_encode($sortDir) ?>;
  const pdfDownloadUrl = <?= json_encode($pdfDownloadUrl) ?>;
  let pdfMode = true;

  const rowChecks = () => Array.from(document.querySelectorAll('.adjustment-sidebar-check'));
  const selectedIds = () => rowChecks()
    .filter((checkbox) => checkbox.checked)
    .map((checkbox) => Number(checkbox.value))
    .filter((id) => Number.isFinite(id) && id > 0);

  const setPdfMode = (enabled) => {
    pdfMode = !!enabled;
    pdfView?.classList.toggle('hidden', !pdfMode);
    overviewView?.classList.toggle('hidden', pdfMode);
    pdfToggle?.classList.toggle('bg-blue-500', pdfMode);
    pdfToggle?.classList.toggle('bg-gray-300', !pdfMode);
    if (pdfToggleThumb) {
      pdfToggleThumb.classList.toggle('left-0.5', !pdfMode);
      pdfToggleThumb.classList.toggle('right-0.5', pdfMode);
    }
  };

  const closeDetailMenus = () => {
    printDropdown?.classList.add('hidden');
    moreDropdown?.classList.add('hidden');
  };

  const openSidebarSubmenu = (name) => {
    sidebarSortSubmenu?.classList.add('hidden');
    sidebarImportSubmenu?.classList.add('hidden');
    if (name === 'sort') {
      sidebarSortSubmenu?.classList.remove('hidden');
    }
    if (name === 'import') {
      sidebarImportSubmenu?.classList.remove('hidden');
    }
  };

  const closeSidebarMoreMenu = () => {
    sidebarMoreDropdown?.classList.add('hidden');
    sidebarSortSubmenu?.classList.add('hidden');
    sidebarImportSubmenu?.classList.add('hidden');
  };

  const closeExportModal = () => {
    exportModal?.classList.add('hidden');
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

  const openModal = (modal) => {
    if (!(modal instanceof HTMLElement)) {
      return;
    }
    modal.classList.remove('hidden');
    modal.classList.add('flex');
  };

  const closeModal = (modal) => {
    if (!(modal instanceof HTMLElement)) {
      return;
    }
    modal.classList.add('hidden');
    modal.classList.remove('flex');
  };

  const setRowSelectionUi = (row, checked) => {
    if (!(row instanceof HTMLElement)) {
      return;
    }
    const isCurrent = row.dataset.current === '1';
    row.classList.toggle('bg-blue-50/60', checked);
    row.classList.toggle('bg-slate-100', isCurrent && !checked);
    row.classList.toggle('hover:bg-gray-50', !isCurrent && !checked);
  };

  const updateSelectionUi = () => {
    const checkboxes = rowChecks();
    const total = checkboxes.length;
    const count = checkboxes.filter((checkbox) => checkbox.checked).length;
    if (selectedCount) {
      selectedCount.textContent = String(count);
    }
    bulkBar?.classList.toggle('hidden', count === 0);
    if (bulkSelectAll) {
      bulkSelectAll.checked = total > 0 && count === total;
      bulkSelectAll.indeterminate = count > 0 && count < total;
    }
    checkboxes.forEach((checkbox) => {
      const row = checkbox.closest('.adjustment-sidebar-row');
      setRowSelectionUi(row, checkbox.checked);
    });
  };

  const clearSelection = () => {
    rowChecks().forEach((checkbox) => {
      checkbox.checked = false;
    });
    if (bulkActionSelect) {
      bulkActionSelect.value = '';
    }
    updateSelectionUi();
  };

  const buildRowUrl = (row) => {
    const baseUrl = row?.dataset?.showUrl || '';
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

  printBtn?.addEventListener('click', function (event) {
    event.preventDefault();
    event.stopPropagation();
    printDropdown?.classList.toggle('hidden');
    moreDropdown?.classList.add('hidden');
  });

  moreBtn?.addEventListener('click', function (event) {
    event.preventDefault();
    event.stopPropagation();
    moreDropdown?.classList.toggle('hidden');
    printDropdown?.classList.add('hidden');
  });

  sidebarMoreBtn?.addEventListener('click', function (event) {
    event.preventDefault();
    event.stopPropagation();
    const willShow = sidebarMoreDropdown?.classList.contains('hidden');
    closeSidebarMoreMenu();
    if (willShow) {
      sidebarMoreDropdown?.classList.remove('hidden');
    }
  });

  sidebarSortToggle?.addEventListener('click', function (event) {
    event.preventDefault();
    event.stopPropagation();
    openSidebarSubmenu(sidebarSortSubmenu?.classList.contains('hidden') ? 'sort' : '');
  });

  sidebarSortToggle?.addEventListener('mouseenter', function () {
    openSidebarSubmenu('sort');
  });

  sidebarImportToggle?.addEventListener('click', function (event) {
    event.preventDefault();
    event.stopPropagation();
    openSidebarSubmenu(sidebarImportSubmenu?.classList.contains('hidden') ? 'import' : '');
  });

  sidebarImportToggle?.addEventListener('mouseenter', function () {
    openSidebarSubmenu('import');
  });

  sidebarExportToggle?.addEventListener('click', function (event) {
    event.preventDefault();
    event.stopPropagation();
    closeSidebarMoreMenu();
    openExportModal(String(sidebarExportToggle.getAttribute('data-adjustment-type') || 'all'));
  });

  exportOpenButtons.forEach((button) => {
    button.addEventListener('click', function (event) {
      event.preventDefault();
      event.stopPropagation();
      closeSidebarMoreMenu();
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

  printActionButtons.forEach((button) => {
    button.addEventListener('click', function () {
      const action = button.getAttribute('data-print-action') || '';
      if (action === 'pdf') {
        window.location.href = pdfDownloadUrl;
      } else if (action === 'print') {
        setPdfMode(true);
        window.print();
      }
      printDropdown?.classList.add('hidden');
    });
  });

  pdfToggle?.addEventListener('click', function () {
    setPdfMode(!pdfMode);
  });

  attachmentBtn?.addEventListener('click', function () {
    openModal(attachmentModal);
  });

  attachmentClose?.addEventListener('click', function () {
    closeModal(attachmentModal);
  });

  attachmentCancel?.addEventListener('click', function () {
    closeModal(attachmentModal);
  });

  rowChecks().forEach((checkbox) => {
    checkbox.addEventListener('click', function (event) {
      event.stopPropagation();
    });
    checkbox.addEventListener('change', updateSelectionUi);
  });

  bulkSelectAll?.addEventListener('change', function () {
    rowChecks().forEach((checkbox) => {
      checkbox.checked = !!bulkSelectAll.checked;
    });
    updateSelectionUi();
  });

  document.querySelectorAll('.adjustment-sidebar-row').forEach((row) => {
    row.addEventListener('click', function (event) {
      if (!(event.target instanceof Element)) {
        return;
      }
      if (event.target.closest('a, button, input, select, textarea, label')) {
        return;
      }
      const targetUrl = buildRowUrl(row);
      if (targetUrl !== '') {
        window.location.href = targetUrl;
      }
    });

    row.addEventListener('keydown', function (event) {
      if (event.key !== 'Enter' && event.key !== ' ') {
        return;
      }
      event.preventDefault();
      const targetUrl = buildRowUrl(row);
      if (targetUrl !== '') {
        window.location.href = targetUrl;
      }
    });
  });

  clearSelectionBtn?.addEventListener('click', clearSelection);

  bulkActionSelect?.addEventListener('change', function () {
    const action = bulkActionSelect.value;
    if (action === '') {
      return;
    }
    const count = selectedIds().length;
    if (count === 0) {
      window.alert('Select at least one adjustment first.');
      bulkActionSelect.value = '';
      return;
    }
    if (action === 'delete') {
      if (!window.confirm('Delete selected inventory adjustments?')) {
        bulkActionSelect.value = '';
        return;
      }
      bulkForm?.submit();
    }
    bulkActionSelect.value = '';
  });

  bulkForm?.addEventListener('submit', function (event) {
    const count = selectedIds().length;
    if (count === 0) {
      event.preventDefault();
      return;
    }
  });

  const onFilterChange = () => {
    const params = new URLSearchParams();
    params.set('type', typeFilter?.value || 'all');
    params.set('period', periodFilter?.value || 'all');
    if (String(searchQuery).trim() !== '') {
      params.set('q', String(searchQuery));
    }
    params.set('sort', String(sortField || 'date'));
    params.set('dir', String(sortDir || 'desc'));
    window.location.href = `${currentShowBaseUrl}?${params.toString()}`;
  };

  typeFilter?.addEventListener('change', onFilterChange);
  periodFilter?.addEventListener('change', onFilterChange);

  document.addEventListener('click', function (event) {
    if (!(event.target instanceof Element)) {
      return;
    }
    if (!printMenu || !printMenu.contains(event.target)) {
      printDropdown?.classList.add('hidden');
    }
    if (!moreMenu || !moreMenu.contains(event.target)) {
      moreDropdown?.classList.add('hidden');
    }
    if (!sidebarMoreMenu || !sidebarMoreMenu.contains(event.target)) {
      closeSidebarMoreMenu();
    }
    if (attachmentModal && event.target === attachmentModal) {
      closeModal(attachmentModal);
    }
    if (exportModal && event.target.hasAttribute('data-adjustments-export-close')) {
      closeExportModal();
    }
  });

  document.addEventListener('keydown', function (event) {
    if (event.key === 'Escape') {
      closeDetailMenus();
      closeSidebarMoreMenu();
      closeModal(attachmentModal);
      closeExportModal();
      clearSelection();
    }
  });

  syncExportPeriodFields();
  setPdfMode(true);
  updateSelectionUi();
});
</script>

<?= $this->endSection() ?>
