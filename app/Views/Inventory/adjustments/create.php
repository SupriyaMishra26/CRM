<?= $this->extend('layouts/main') ?>
<?= $this->section('content') ?>

<?php
$items = is_array($items ?? null) ? $items : [];
$adjustmentAccounts = is_array($adjustmentAccounts ?? null) ? $adjustmentAccounts : [];
$adjustmentReasons = is_array($adjustmentReasons ?? null) ? $adjustmentReasons : [];
$editingAdjustment = is_array($editingAdjustment ?? null) ? $editingAdjustment : [];
$initialRows = is_array($initialRows ?? null) ? $initialRows : [];
$existingAttachments = is_array($existingAttachments ?? null) ? $existingAttachments : [];
$formMode = (string) ($formMode ?? 'create');
$isEditMode = $formMode === 'edit';
$pageHeading = (string) ($pageHeading ?? ($isEditMode ? 'Edit Adjustment' : 'New Adjustment'));
$formAction = (string) ($formAction ?? site_url('inventory/adjustments'));
$cancelUrl = (string) ($cancelUrl ?? site_url('inventory/adjustments'));

$defaultAdjustmentType = (string) ($editingAdjustment['adjustment_type'] ?? 'quantity');
$adjustmentType = old('adjustment_type', $defaultAdjustmentType);
$adjustmentType = in_array($adjustmentType, ['quantity', 'value'], true) ? $adjustmentType : 'quantity';
$defaultDate = (string) ($editingAdjustment['adjustment_date'] ?? date('Y-m-d'));
$adjustmentDate = old('adjustment_date', $defaultDate);
$defaultAccount = (string) ($editingAdjustment['adjustment_account'] ?? 'Transportation Expense');
$adjustmentAccount = old('adjustment_account', $defaultAccount);
$selectedReason = (string) old('reason', (string) ($editingAdjustment['reason'] ?? ''));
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

$adjustmentErrors = session('adjustment_errors');
if (! is_array($adjustmentErrors)) {
  $adjustmentErrors = [];
}
if ($adjustmentErrors === [] && session('adjustment_error')) {
  $adjustmentErrors = [(string) session('adjustment_error')];
}

$oldRows = old('rows');
if (! is_array($oldRows) || $oldRows === []) {
  if ($initialRows !== []) {
    $oldRows = $initialRows;
  } else {
    $oldRows = [[
      'item_id' => '',
      'new_quantity_on_hand' => '',
      'quantity_adjusted' => '',
      'changed_value' => '',
      'adjusted_value' => '',
      'line_description' => '',
    ]];
  }
}

$itemsForJs = [];
foreach ($items as $item) {
  $itemId = (int) ($item['id'] ?? 0);
  $itemsForJs[] = [
    'id' => $itemId,
    'name' => (string) ($item['name'] ?? ('Item #' . $itemId)),
    'sku' => (string) ($item['sku'] ?? ''),
    'description' => (string) ($item['description'] ?? ''),
    'stock' => (float) ($item['current_stock'] ?? 0),
    'cost' => (float) ($item['cost_price'] ?? 0),
    'current_value' => (float) ($item['current_value'] ?? 0),
    'unit' => (string) ($item['unit'] ?? 'pcs'),
    'sales_rate' => (float) ($item['sales_rate'] ?? 0),
    'sales_account' => (string) ($item['sales_account'] ?? ''),
    'purchase_rate' => (float) ($item['purchase_rate'] ?? 0),
    'purchase_account' => (string) ($item['purchase_account'] ?? ''),
    'inventory_account' => (string) ($item['inventory_account'] ?? 'Inventory Asset'),
    'track_inventory' => (int) ($item['track_inventory'] ?? 0),
  ];
}
?>

<div class="w-full">
  <div class="bg-white border border-gray-200 rounded-xl shadow-sm overflow-hidden">
    <div class="h-14 px-4 border-b border-gray-200 flex items-center justify-between">
      <h1 class="text-2xl font-medium text-gray-900"><?= esc($pageHeading) ?></h1>
      <a href="<?= esc($cancelUrl) ?>" class="h-8 w-8 rounded-md text-gray-500 hover:text-red-600 hover:bg-gray-100 inline-flex items-center justify-center">
        <i data-lucide="x" class="w-4 h-4"></i>
      </a>
    </div>

    <form id="new_adjustment_form" method="post" action="<?= esc($formAction) ?>" enctype="multipart/form-data">
      <?= csrf_field() ?>
      <input type="hidden" name="return_url" value="<?= esc($cancelUrl) ?>">

      <div class="p-4 space-y-4">
        <div id="new_adjustment_client_error" class="hidden rounded-md border border-red-200 bg-red-50 px-3 py-2 text-sm text-red-700"></div>
        <?php if ($adjustmentErrors !== []): ?>
          <div id="new_adjustment_server_error" class="rounded-md border border-red-200 bg-red-50 px-3 py-2 text-sm text-red-700">
            <div class="flex items-start justify-between gap-2">
              <ul class="list-disc pl-5 space-y-1">
                <?php foreach ($adjustmentErrors as $errorLine): ?>
                  <li><?= esc((string) $errorLine) ?></li>
                <?php endforeach; ?>
              </ul>
              <button type="button" id="new_adjustment_server_error_close" class="shrink-0 text-red-500 hover:text-red-700">x</button>
            </div>
          </div>
        <?php endif; ?>

        <div class="grid grid-cols-1 lg:grid-cols-[150px_1fr] gap-2 items-start">
          <label class="text-sm text-gray-800 mt-2">Mode of adjustment</label>
          <fieldset class="space-y-2">
            <label class="inline-flex items-center gap-2 text-sm text-gray-900 mr-6">
              <input type="radio" name="adjustment_type" value="quantity" <?= $adjustmentType === 'quantity' ? 'checked' : '' ?>>
              Quantity Adjustment
            </label>
            <label class="inline-flex items-center gap-2 text-sm text-gray-900">
              <input type="radio" name="adjustment_type" value="value" <?= $adjustmentType === 'value' ? 'checked' : '' ?>>
              Value Adjustment
            </label>
          </fieldset>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-3 gap-4 items-end">
          <div>
            <label for="adjustment_reference_number" class="text-sm text-gray-800 block mb-1">Reference Number</label>
            <input type="text" id="adjustment_reference_number" name="reference_number" value="<?= esc((string) old('reference_number', (string) ($editingAdjustment['reference_number'] ?? ''))) ?>" class="h-10 px-3 text-sm rounded-md border border-gray-300 w-full">
          </div>
          <div>
            <label for="adjustment_date" class="text-sm text-red-600 block mb-1">Date*</label>
            <input type="date" id="adjustment_date" name="adjustment_date" value="<?= esc((string) $adjustmentDate) ?>" class="h-10 px-3 text-sm rounded-md border border-gray-300 w-full">
          </div>
          <div>
            <label for="adjustment_account" class="text-sm text-red-600 block mb-1">Account*</label>
            <select id="adjustment_account" name="adjustment_account" class="h-10 px-3 text-sm rounded-md border border-gray-300 w-full">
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
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-[150px_380px] gap-2 items-center">
          <label for="adjustment_reason" class="text-sm text-red-600">Reason*</label>
          <select id="adjustment_reason" name="reason" class="h-10 px-3 text-sm rounded-md border border-gray-300">
            <option value="">Select a reason</option>
            <?php if ($selectedReason !== '' && ! in_array($selectedReason, $adjustmentReasons, true)): ?>
              <option value="<?= esc($selectedReason) ?>" selected><?= esc($selectedReason) ?></option>
            <?php endif; ?>
            <?php foreach ($adjustmentReasons as $reasonOption): ?>
              <option value="<?= esc((string) $reasonOption) ?>" <?= $selectedReason === (string) $reasonOption ? 'selected' : '' ?>>
                <?= esc((string) $reasonOption) ?>
              </option>
            <?php endforeach; ?>
          </select>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-[150px_1fr] gap-2 items-start">
          <label for="adjustment_description" class="text-sm text-gray-800 mt-2">Description</label>
          <textarea id="adjustment_description" name="description" rows="3" maxlength="500" placeholder="Max. 500 characters" class="px-3 py-2 text-sm rounded-md border border-gray-300 max-w-3xl"><?= esc((string) old('description', (string) ($editingAdjustment['description'] ?? ''))) ?></textarea>
        </div>

        <div class="rounded-md border border-gray-200">
          <div class="px-3 py-2 bg-gray-50 border-b border-gray-200 flex items-center justify-between">
            <h2 class="text-base font-medium text-gray-900">Item Table</h2>
            <div class="relative" id="bulk_actions_wrap">
              <button type="button" id="bulk_actions_btn" class="text-sm text-blue-600 hover:text-blue-700 inline-flex items-center gap-1">
                <i data-lucide="check-circle-2" class="w-4 h-4"></i>
                Bulk Actions
              </button>
              <div id="bulk_actions_menu" class="hidden absolute right-0 top-full mt-2 w-56 rounded-md border border-gray-200 bg-white shadow-lg z-20 py-1 text-xs">
                <button type="button" data-bulk-action="update-lines" class="w-full text-left px-3 py-2 text-gray-700 hover:bg-gray-50">Bulk Update Line Items</button>
                <button type="button" id="bulk_toggle_additional_info" data-bulk-action="toggle-additional-info" class="w-full text-left px-3 py-2 text-gray-700 hover:bg-gray-50">Show All Additional Information</button>
              </div>
            </div>
          </div>
          <div id="bulk_line_actions_bar" class="hidden border-b border-gray-200 bg-blue-50 px-3 py-2 flex items-center justify-between gap-3">
            <div class="flex items-center gap-2">
              <button type="button" id="bulk_open_project_modal" class="h-9 px-4 rounded-md bg-blue-600 text-white text-sm hover:bg-blue-700">Update Project</button>
              <button type="button" id="bulk_open_reporting_modal" class="h-9 px-4 rounded-md bg-blue-600 text-white text-sm hover:bg-blue-700">Update Reporting Tags</button>
            </div>
            <button type="button" id="bulk_line_actions_close" class="h-7 w-7 rounded text-blue-500 hover:bg-blue-100 inline-flex items-center justify-center">x</button>
          </div>
          <div class="overflow-visible">
            <table class="min-w-full text-sm">
              <thead class="bg-white text-gray-500 text-xs uppercase">
                <tr>
                  <th class="px-3 py-2 text-left font-medium border-b border-gray-200" style="min-width: 420px;">Item Details</th>
                  <th id="metric_col_header" class="px-3 py-2 text-left font-medium border-b border-gray-200" style="min-width: 170px;">Quantity Available</th>
                  <th id="new_col_header" class="px-3 py-2 text-left font-medium border-b border-gray-200" style="min-width: 170px;">New Quantity on Hand</th>
                  <th id="adjusted_col_header" class="px-3 py-2 text-left font-medium border-b border-gray-200" style="min-width: 170px;">Quantity Adjusted</th>
                  <th class="px-3 py-2 text-center font-medium border-b border-gray-200" style="width: 90px;"></th>
                </tr>
              </thead>
              <tbody id="adjustment_rows_tbody"></tbody>
            </table>
          </div>
          <div class="px-3 py-2 border-t border-gray-200 flex items-center gap-2">
            <button type="button" id="add_row_btn" class="h-8 px-3 text-sm rounded-md bg-blue-50 text-blue-700 hover:bg-blue-100 inline-flex items-center gap-1">
              <i data-lucide="plus-circle" class="w-4 h-4"></i>
              Add New Row
            </button>
            <button type="button" id="bulk_add_btn" class="h-8 px-3 text-sm rounded-md bg-blue-50 text-blue-700 hover:bg-blue-100 inline-flex items-center gap-1">
              <i data-lucide="list-plus" class="w-4 h-4"></i>
              Add Items in Bulk
            </button>
          </div>
        </div>

        <div class="pt-1 border-t border-gray-200 space-y-2">
          <label for="adjustment_attachments" class="text-sm text-gray-800 block">Attach File(s) to inventory adjustment</label>
          <?php if ($existingAttachments !== []): ?>
            <div class="rounded-md border border-gray-200 bg-gray-50 p-2">
              <div class="text-xs font-medium text-gray-700 mb-1">Existing Attachments</div>
              <ul class="space-y-1">
                <?php foreach ($existingAttachments as $attachment): ?>
                  <?php
                  $attachmentId = (int) ($attachment['id'] ?? 0);
                  $attachmentName = (string) ($attachment['file_name'] ?? 'Attachment');
                  ?>
                  <li class="text-xs">
                    <a href="<?= site_url('inventory/adjustments/' . ((int) ($editingAdjustment['id'] ?? 0)) . '/attachments/' . $attachmentId) ?>" class="text-blue-600 hover:underline"><?= esc($attachmentName) ?></a>
                  </li>
                <?php endforeach; ?>
              </ul>
            </div>
          <?php endif; ?>
          <input id="adjustment_attachments" type="file" name="attachments[]" multiple class="block text-sm text-gray-600">
          <p class="text-xs text-gray-500">You can upload a maximum of 5 files, 10MB each</p>
        </div>
      </div>

      <div class="px-4 py-3 border-t border-gray-200 flex items-center gap-2">
        <?php if ($isEditMode): ?>
          <button type="submit" class="h-9 px-4 text-sm rounded-md bg-blue-600 text-white hover:bg-blue-700">Save</button>
        <?php else: ?>
          <button type="submit" name="submit_action" value="draft" class="h-9 px-4 text-sm rounded-md bg-blue-600 text-white hover:bg-blue-700">Save as Draft</button>
          <button type="submit" name="submit_action" value="adjusted" class="h-9 px-4 text-sm rounded-md border border-gray-300 text-gray-700 hover:bg-gray-50">Convert to Adjusted</button>
        <?php endif; ?>
        <a href="<?= esc($cancelUrl) ?>" class="h-9 px-4 text-sm rounded-md border border-gray-300 text-gray-700 hover:bg-gray-50 inline-flex items-center">Cancel</a>
      </div>
    </form>
  </div>
</div>

<div id="bulk_items_modal" class="hidden fixed inset-0 z-40">
  <div class="absolute inset-0 bg-black/30" data-bulk-modal-close="1"></div>
  <div class="absolute left-1/2 top-1/2 -translate-x-1/2 -translate-y-1/2 bg-white border border-gray-200 rounded-md shadow-xl overflow-hidden" style="width: 95vw; max-width: 1100px; height: 80vh;">
    <div class="h-14 px-5 border-b border-gray-200 flex items-center justify-between">
      <h3 class="text-xl font-medium text-gray-900">Add Items in Bulk</h3>
      <button type="button" id="bulk_modal_close_btn" class="h-8 w-8 rounded-md text-gray-500 hover:text-red-600 hover:bg-gray-100 inline-flex items-center justify-center">x</button>
    </div>
    <div class="grid grid-cols-1 md:grid-cols-2" style="height: calc(100% - 7rem);">
      <div class="border-r border-gray-200 p-3">
        <input type="text" id="bulk_item_search_input" placeholder="Type to search or scan the barcode of the item" class="h-10 px-3 text-sm rounded-md border border-gray-300 w-full mb-3">
        <div id="bulk_items_available_list" class="overflow-auto space-y-1" style="height: calc(100% - 3.5rem);"></div>
      </div>
      <div class="p-3 flex flex-col">
        <div class="flex items-center justify-between mb-3">
          <div class="text-xl font-medium text-gray-800">Selected Items <span id="bulk_selected_count" class="ml-2 inline-flex items-center justify-center min-w-8 h-7 px-2 rounded-full border border-gray-300 text-sm">0</span></div>
          <div id="bulk_selected_total_qty" class="text-sm text-gray-600">Total Quantity: 0</div>
        </div>
        <div id="bulk_items_selected_list" class="flex-1 overflow-auto"></div>
      </div>
    </div>
    <div class="h-14 px-3 border-t border-gray-200 flex items-center gap-2">
      <button type="button" id="bulk_modal_add_items_btn" class="h-9 px-4 text-sm rounded-md bg-blue-600 text-white hover:bg-blue-700">Add Items</button>
      <button type="button" id="bulk_modal_cancel_btn" class="h-9 px-4 text-sm rounded-md border border-gray-300 text-gray-700 hover:bg-gray-50">Cancel</button>
    </div>
  </div>
</div>

<div id="bulk_project_modal" class="hidden fixed inset-0 z-50">
  <div class="absolute inset-0 bg-black/30" data-bulk-project-close="1"></div>
  <div class="absolute left-1/2 top-1/2 -translate-x-1/2 -translate-y-1/2 w-[95vw] max-w-3xl rounded-md border border-gray-200 bg-white shadow-xl overflow-hidden">
    <div class="h-14 px-5 border-b border-gray-200 flex items-center justify-between">
      <h3 class="text-2xl font-medium text-gray-900">Bulk Update Line Items</h3>
      <button type="button" id="bulk_project_modal_close" class="h-8 w-8 rounded text-red-500 hover:bg-red-50 inline-flex items-center justify-center">x</button>
    </div>
    <div class="p-5 space-y-4">
      <p class="text-sm text-gray-700">Select a project to update them for all the selected line items.</p>
      <div class="max-w-md">
        <label for="bulk_project_select" class="block text-sm text-gray-800 mb-1">Project</label>
        <select id="bulk_project_select" class="h-10 px-3 text-sm rounded-md border border-gray-300 w-full">
          <option value="">Select a project</option>
        </select>
      </div>
      <p class="text-sm italic text-gray-600">Note: The selected project will not be updated for timesheet entries and line items to which a project was associated in another transaction.</p>
    </div>
    <div class="px-5 py-3 border-t border-gray-200 flex items-center gap-2">
      <button type="button" id="bulk_project_modal_update" class="h-9 px-4 rounded-md bg-blue-600 text-white text-sm hover:bg-blue-700">Update</button>
      <button type="button" id="bulk_project_modal_cancel" class="h-9 px-4 rounded-md border border-gray-300 text-sm text-gray-700 hover:bg-gray-50">Cancel</button>
    </div>
  </div>
</div>

<div id="reporting_tags_modal" class="hidden fixed inset-0 z-50 items-start justify-center bg-slate-900/20 px-4 pt-24">
  <div class="w-full max-w-xl rounded-md border border-gray-200 bg-white shadow-xl overflow-hidden">
    <div class="px-4 py-3 border-b border-gray-200">
      <h3 class="text-lg font-medium text-gray-900">Reporting Tags</h3>
    </div>
    <div class="px-5 py-6 text-sm leading-relaxed text-gray-700">
      There are no active reporting tags, or no tags have been created for association at the item level. Kindly create or edit reporting tags from Settings.
    </div>
    <div class="px-5 py-3 border-t border-gray-200">
      <button type="button" id="reporting_tags_modal_ok" class="h-9 px-5 rounded-md border border-gray-300 text-sm text-gray-700 hover:bg-gray-50">OK</button>
    </div>
  </div>
</div>

<div id="cost_price_popover" class="hidden fixed z-50 w-[360px] rounded-md border border-gray-200 bg-white shadow-xl overflow-hidden">
  <div class="px-4 py-3 border-b border-gray-200 flex items-center justify-between">
    <h3 class="text-lg font-medium text-gray-900">Cost Price</h3>
    <button type="button" id="cost_price_popover_close" class="h-7 w-7 rounded text-red-500 hover:bg-red-50 inline-flex items-center justify-center">x</button>
  </div>
  <div class="p-4 space-y-3">
    <div class="flex items-center rounded-md border border-gray-300 overflow-hidden h-10">
      <span class="px-3 text-gray-600 border-r border-gray-300">Rs</span>
      <input type="text" id="cost_price_popover_input" class="flex-1 h-10 px-3 text-sm outline-none" autocomplete="off">
    </div>
    <div class="text-sm text-gray-700">
      Recent Price: <span id="cost_price_popover_recent_value" class="font-medium">Rs 0.00</span>
      <button type="button" id="cost_price_popover_apply_recent" class="text-blue-600 hover:underline ml-1">Apply</button>
    </div>
    <button type="button" id="cost_price_popover_purchase_info" class="text-sm text-blue-600 hover:underline">View Purchase Information</button>
    <div class="pt-1 flex items-center gap-2">
      <button type="button" id="cost_price_popover_update" class="h-9 px-4 rounded-md bg-blue-600 text-white text-sm hover:bg-blue-700">Update</button>
      <button type="button" id="cost_price_popover_cancel" class="h-9 px-4 rounded-md border border-gray-300 text-sm text-gray-700 hover:bg-gray-50">Cancel</button>
    </div>
  </div>
</div>

<div id="item_details_drawer" class="hidden fixed inset-0 z-50">
  <div class="absolute inset-0 bg-slate-900/20" data-item-drawer-close="1"></div>
  <aside class="absolute right-0 top-0 h-full w-full max-w-[470px] bg-white border-l border-gray-200 shadow-2xl flex flex-col">
    <div class="h-14 px-5 border-b border-gray-200 flex items-center justify-between">
      <h3 class="text-2xl font-medium text-gray-900">Item Details</h3>
      <button type="button" id="item_details_drawer_close" class="h-8 w-8 rounded text-red-500 hover:bg-red-50 inline-flex items-center justify-center">x</button>
    </div>
    <div class="flex-1 overflow-y-auto p-4 space-y-4">
      <div class="rounded-md bg-slate-100 p-4">
        <div class="text-sm text-gray-500">Inventory Items</div>
        <div id="drawer_item_name" class="text-xl font-semibold text-blue-700">-</div>
        <div id="drawer_item_unit" class="text-sm text-gray-600">-</div>
      </div>

      <div class="border-b border-gray-200 pb-2">
        <div class="text-sm font-semibold text-gray-900">Stock Details</div>
      </div>
      <div class="space-y-2 text-sm">
        <div class="font-medium text-gray-800">Stock Summary</div>
        <div class="grid grid-cols-2 gap-y-2 text-gray-700">
          <div>Stock on Hand</div><div id="drawer_stock_on_hand">0.00</div>
          <div>Committed Stock</div><div id="drawer_committed_stock">0.00</div>
          <div>Available for Sale</div><div id="drawer_available_stock">0.00</div>
        </div>
      </div>

        <div class="border-t border-gray-200 pt-4 space-y-2 text-sm">
          <div class="text-base font-medium text-gray-900">Sales Information</div>
        <div class="grid grid-cols-2 gap-y-2 text-gray-700">
          <div>Price</div><div id="drawer_sales_price">Rs 0.00</div>
          <div>Account</div><div id="drawer_sales_account">-</div>
        </div>
      </div>

        <div class="border-t border-gray-200 pt-4 space-y-2 text-sm">
          <div class="text-base font-medium text-gray-900">Purchase Information</div>
        <div class="grid grid-cols-2 gap-y-2 text-gray-700">
          <div>Price</div><div id="drawer_purchase_price">Rs 0.00</div>
          <div>Account</div><div id="drawer_purchase_account">-</div>
        </div>
      </div>

      <div class="border-t border-gray-200 pt-4">
        <button type="button" id="drawer_other_details_toggle" class="text-blue-700 hover:text-blue-800 inline-flex items-center gap-1">
          Other Details
          <span id="drawer_other_details_chevron">></span>
        </button>
        <div id="drawer_other_details_body" class="hidden mt-3 grid grid-cols-2 gap-y-2 text-sm text-gray-700">
          <div>Inventory Account</div><div id="drawer_inventory_account">Inventory Asset</div>
          <div>Inventory Valuation Method</div><div id="drawer_inventory_valuation">WAC (Weighted Average Costing)</div>
        </div>
      </div>
    </div>
  </aside>
</div>

<div id="adjustment_toast_container" class="fixed right-4 top-4 z-[70] space-y-2 pointer-events-none"></div>

<script>
document.addEventListener('DOMContentLoaded', function () {
  const items = <?= json_encode($itemsForJs, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) ?>;
  const oldRows = <?= json_encode(array_values($oldRows), JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) ?>;
  const form = document.getElementById('new_adjustment_form');
  const typeInputs = document.querySelectorAll('input[name="adjustment_type"]');
  const tbody = document.getElementById('adjustment_rows_tbody');
  const addRowBtn = document.getElementById('add_row_btn');
  const bulkAddBtn = document.getElementById('bulk_add_btn');
  const metricColHeader = document.getElementById('metric_col_header');
  const newColHeader = document.getElementById('new_col_header');
  const adjustedColHeader = document.getElementById('adjusted_col_header');
  const clientErrorBox = document.getElementById('new_adjustment_client_error');
  const serverErrorBox = document.getElementById('new_adjustment_server_error');
  const serverErrorClose = document.getElementById('new_adjustment_server_error_close');
  const bulkActionsWrap = document.getElementById('bulk_actions_wrap');
  const bulkActionsBtn = document.getElementById('bulk_actions_btn');
  const bulkActionsMenu = document.getElementById('bulk_actions_menu');
  const bulkToggleAdditionalInfoBtn = document.getElementById('bulk_toggle_additional_info');

  const bulkModal = document.getElementById('bulk_items_modal');
  const bulkModalCloseBtn = document.getElementById('bulk_modal_close_btn');
  const bulkModalCancelBtn = document.getElementById('bulk_modal_cancel_btn');
  const bulkModalAddItemsBtn = document.getElementById('bulk_modal_add_items_btn');
  const bulkItemSearchInput = document.getElementById('bulk_item_search_input');
  const bulkItemsAvailableList = document.getElementById('bulk_items_available_list');
  const bulkItemsSelectedList = document.getElementById('bulk_items_selected_list');
  const bulkSelectedCount = document.getElementById('bulk_selected_count');
  const bulkSelectedTotalQty = document.getElementById('bulk_selected_total_qty');
  const bulkLineActionsBar = document.getElementById('bulk_line_actions_bar');
  const bulkOpenProjectModalBtn = document.getElementById('bulk_open_project_modal');
  const bulkOpenReportingModalBtn = document.getElementById('bulk_open_reporting_modal');
  const bulkLineActionsCloseBtn = document.getElementById('bulk_line_actions_close');
  const bulkProjectModal = document.getElementById('bulk_project_modal');
  const bulkProjectModalCloseBtn = document.getElementById('bulk_project_modal_close');
  const bulkProjectModalCancelBtn = document.getElementById('bulk_project_modal_cancel');
  const bulkProjectModalUpdateBtn = document.getElementById('bulk_project_modal_update');
  const bulkProjectSelect = document.getElementById('bulk_project_select');
  const reportingTagsModal = document.getElementById('reporting_tags_modal');
  const reportingTagsModalOk = document.getElementById('reporting_tags_modal_ok');
  const costPricePopover = document.getElementById('cost_price_popover');
  const costPricePopoverInput = document.getElementById('cost_price_popover_input');
  const costPricePopoverRecentValue = document.getElementById('cost_price_popover_recent_value');
  const costPricePopoverClose = document.getElementById('cost_price_popover_close');
  const costPricePopoverApplyRecent = document.getElementById('cost_price_popover_apply_recent');
  const costPricePopoverPurchaseInfo = document.getElementById('cost_price_popover_purchase_info');
  const costPricePopoverUpdate = document.getElementById('cost_price_popover_update');
  const costPricePopoverCancel = document.getElementById('cost_price_popover_cancel');
  const itemDetailsDrawer = document.getElementById('item_details_drawer');
  const itemDetailsDrawerClose = document.getElementById('item_details_drawer_close');
  const drawerItemName = document.getElementById('drawer_item_name');
  const drawerItemUnit = document.getElementById('drawer_item_unit');
  const drawerStockOnHand = document.getElementById('drawer_stock_on_hand');
  const drawerCommittedStock = document.getElementById('drawer_committed_stock');
  const drawerAvailableStock = document.getElementById('drawer_available_stock');
  const drawerSalesPrice = document.getElementById('drawer_sales_price');
  const drawerSalesAccount = document.getElementById('drawer_sales_account');
  const drawerPurchasePrice = document.getElementById('drawer_purchase_price');
  const drawerPurchaseAccount = document.getElementById('drawer_purchase_account');
  const drawerInventoryAccount = document.getElementById('drawer_inventory_account');
  const drawerInventoryValuation = document.getElementById('drawer_inventory_valuation');
  const drawerOtherDetailsToggle = document.getElementById('drawer_other_details_toggle');
  const drawerOtherDetailsBody = document.getElementById('drawer_other_details_body');
  const drawerOtherDetailsChevron = document.getElementById('drawer_other_details_chevron');
  const toastContainer = document.getElementById('adjustment_toast_container');

  let rowCounter = 0;
  let showAllAdditionalInfo = false;
  let draggedRow = null;
  let activeCostRow = null;
  let activeCostRecentPrice = 0;
  const bulkSelectedItems = new Map();

  const itemsById = {};
  items.forEach((item) => {
    itemsById[String(item.id)] = item;
  });

  const escapeHtml = (value) => String(value ?? '')
    .replace(/&/g, '&amp;')
    .replace(/</g, '&lt;')
    .replace(/>/g, '&gt;')
    .replace(/"/g, '&quot;')
    .replace(/'/g, '&#039;');

  const getType = () => {
    const selected = document.querySelector('input[name="adjustment_type"]:checked');
    return selected ? selected.value : 'quantity';
  };

  const parseIntSafe = (value) => {
    const text = String(value ?? '').trim();
    if (text === '' || !/^[+-]?\d+$/.test(text)) {
      return null;
    }
    return Number.parseInt(text, 10);
  };

  const parseFloatSafe = (value) => {
    const text = String(value ?? '').trim();
    if (text === '') {
      return null;
    }
    const parsed = Number.parseFloat(text);
    return Number.isFinite(parsed) ? parsed : null;
  };

  const formatSignedInteger = (value) => {
    const parsed = parseIntSafe(value);
    if (parsed === null) {
      return '';
    }
    return parsed >= 0 ? `+${parsed}` : `${parsed}`;
  };

  const formatSignedDecimal = (value, precision = 2) => {
    const parsed = parseFloatSafe(value);
    if (parsed === null) {
      return '';
    }
    const fixed = parsed.toFixed(precision);
    return parsed >= 0 ? `+${fixed}` : fixed;
  };

  const formatMoney = (value) => {
    const parsed = Number(value || 0);
    if (!Number.isFinite(parsed)) {
      return '0.00';
    }
    return parsed.toFixed(2);
  };

  const moneyLabel = (value) => `Rs ${formatMoney(value)}`;

  const getRowItemId = (rowEl) => String(rowEl.querySelector('.row-item-id')?.value || '').trim();

  const setRowItemById = (rowEl, itemId) => {
    const normalizedId = String(itemId || '').trim();
    const item = itemsById[normalizedId] || null;
    const itemIdInput = rowEl.querySelector('.row-item-id');
    const itemInput = rowEl.querySelector('.row-item-select');
    if (itemIdInput) {
      itemIdInput.value = item ? String(item.id) : '';
    }
    if (itemInput) {
      itemInput.value = item ? String(item.name || '') : '';
    }
  };

  const closeAllRowItemMenus = () => {
    tbody.querySelectorAll('.row-item-menu').forEach((menuEl) => menuEl.classList.add('hidden'));
  };

  const renderRowItemMenu = (rowEl, queryText = '') => {
    const menuEl = rowEl.querySelector('.row-item-menu');
    if (!menuEl) {
      return;
    }
    const selectedId = getRowItemId(rowEl);
    const query = String(queryText || '').trim().toLowerCase();
    const filteredItems = items.filter((item) => {
      if (query === '') {
        return true;
      }
      const name = String(item.name || '').toLowerCase();
      const sku = String(item.sku || '').toLowerCase();
      return name.includes(query) || sku.includes(query);
    });

    if (filteredItems.length === 0) {
      menuEl.innerHTML = '<div class="px-3 py-2 text-xs text-gray-500">No items found.</div>';
      return;
    }

    menuEl.innerHTML = filteredItems.map((item) => {
      const isSelected = selectedId !== '' && String(item.id) === selectedId;
      return `
        <button type="button" class="row-item-option w-full px-3 py-2 text-left text-sm hover:bg-gray-50 ${isSelected ? 'bg-blue-50 text-blue-700' : 'text-gray-700'}" data-item-id="${item.id}">
          <div class="font-medium">${escapeHtml(item.name)}</div>
          <div class="text-xs text-gray-500">${escapeHtml(item.sku ? `SKU: ${item.sku}` : '')}</div>
        </button>
      `;
    }).join('');
  };

  const openRowItemMenu = (rowEl) => {
    const itemInput = rowEl.querySelector('.row-item-select');
    closeAllRowItemMenus();
    renderRowItemMenu(rowEl, itemInput?.value || '');
    rowEl.querySelector('.row-item-menu')?.classList.remove('hidden');
  };

  const showToast = (message, variant = 'success') => {
    if (!toastContainer) {
      return;
    }
    const toast = document.createElement('div');
    toast.className = `pointer-events-auto rounded-md px-3 py-2 text-sm shadow-lg border ${variant === 'error'
      ? 'bg-red-50 text-red-700 border-red-200'
      : 'bg-emerald-50 text-emerald-700 border-emerald-200'}`;
    toast.textContent = message;
    toastContainer.appendChild(toast);
    window.setTimeout(() => {
      toast.remove();
    }, 2200);
  };

  const showClientError = (text) => {
    if (!clientErrorBox) {
      return;
    }
    clientErrorBox.textContent = text;
    clientErrorBox.classList.remove('hidden');
  };

  const hideClientError = () => {
    if (!clientErrorBox) {
      return;
    }
    clientErrorBox.textContent = '';
    clientErrorBox.classList.add('hidden');
  };

  const rowTemplate = (index, rowData = {}) => {
    const selectedId = String(rowData.item_id ?? '');
    const item = itemsById[selectedId] || null;
    const selectedName = item ? String(item.name || '') : '';
    const stock = item ? Number(item.stock || 0) : 0;
    const currentValue = item ? Number(item.current_value || 0) : 0;
    const cost = item ? Number(item.cost || 0) : 0;
    const lineDescription = String(rowData.line_description ?? '');
    const showLineDescription = showAllAdditionalInfo || lineDescription.trim() !== '' || selectedId !== '';
    const projectName = String(rowData.project_name ?? '');

    const newQty = String(rowData.new_quantity_on_hand ?? '');
    const qtyAdjusted = String(rowData.quantity_adjusted ?? '');
    const changedValue = String(rowData.changed_value ?? '');
    const adjustedValue = String(rowData.adjusted_value ?? '');

    return `
      <tr class="adjustment-row border-b border-gray-200" data-row-index="${index}" data-extra-info="${showLineDescription ? '1' : '0'}" draggable="true">
        <td class="px-2 py-2 align-top">
          <div class="flex items-start gap-2">
            <span class="row-drag-handle mt-2 text-gray-400 hover:text-gray-600 cursor-move select-none" title="Drag to reorder">::</span>
            <div class="flex-1">
              <div class="relative z-20">
                <input type="hidden" name="rows[${index}][item_id]" class="row-item-id" value="${escapeHtml(selectedId)}">
                <input type="text" class="row-item-select w-full h-9 px-2 pr-16 text-sm rounded-md border border-gray-300" placeholder="Type or click to select an item." value="${escapeHtml(selectedName)}" autocomplete="off">
                <button type="button" class="row-clear-item-btn ${selectedId !== '' ? '' : 'hidden'} absolute right-8 top-1/2 -translate-y-1/2 h-6 w-6 rounded text-gray-400 hover:text-red-500 hover:bg-red-50 inline-flex items-center justify-center" title="Clear item">x</button>
                <button type="button" class="row-item-open-btn absolute right-1 top-1/2 -translate-y-1/2 h-6 w-6 rounded text-gray-500 hover:bg-gray-100 inline-flex items-center justify-center" title="Show items">&#9662;</button>
                <div class="row-item-menu hidden absolute left-0 right-0 top-full mt-1 max-h-56 overflow-y-auto rounded-md border border-gray-200 bg-white shadow-lg z-[80]"></div>
              </div>
              <textarea name="rows[${index}][line_description]" rows="2" maxlength="500" placeholder="Add a description for your items" class="row-line-description mt-2 w-full px-2 py-2 text-sm rounded-md border border-gray-300 ${showLineDescription ? '' : 'hidden'}">${escapeHtml(lineDescription)}</textarea>
              <div class="row-meta-strip mt-2 flex flex-wrap items-center gap-2 text-xs text-gray-700">
                <select name="rows[${index}][project_name]" class="row-project-select h-8 px-2 rounded-md border border-gray-300 text-xs text-gray-600" style="min-width: 150px;">
                  <option value="">Select a project</option>
                  ${projectName !== '' ? `<option value="${escapeHtml(projectName)}" selected>${escapeHtml(projectName)}</option>` : ''}
                </select>
                <button type="button" class="row-reporting-tags-btn h-8 px-2 rounded-md border border-gray-300 text-xs text-gray-700 hover:bg-gray-50 inline-flex items-center gap-1">
                  Reporting Tags
                  <span class="text-[10px]">&#9662;</span>
                </button>
                <div class="row-cost-wrap ${selectedId !== '' ? '' : 'hidden'} inline-flex items-center gap-1 text-sm text-gray-800">
                  <span>Cost Price: </span>
                  <span class="row-cost-price-display">${moneyLabel(cost)}</span>
                  <button type="button" class="row-cost-edit-btn text-blue-600 hover:underline">Edit</button>
                </div>
              </div>
            </div>
          </div>
        </td>
        <td class="px-3 py-2 align-top">
          <input type="text" class="row-metric-qty w-full h-9 px-2 text-right text-sm rounded-md border border-gray-300 bg-gray-50" readonly value="${stock.toFixed(2)}">
          <input type="text" class="row-metric-value hidden w-full h-9 px-2 text-right text-sm rounded-md border border-gray-300 bg-gray-50" readonly value="${currentValue.toFixed(2)}">
          <div class="row-zero-stock-warning hidden mt-1 text-xs text-red-500">Oops! Value Adjustment cannot be done if the stock level is zero.</div>
          <input type="hidden" name="rows[${index}][cost_price]" class="row-cost-price" value="${cost.toFixed(2)}">
          <input type="hidden" name="rows[${index}][current_value]" class="row-current-value-hidden" value="${currentValue.toFixed(2)}">
        </td>
        <td class="px-3 py-2 align-top">
          <input type="text" name="rows[${index}][new_quantity_on_hand]" class="row-new-qty w-full h-9 px-2 text-right text-sm rounded-md border border-gray-300" placeholder="0.00" value="${escapeHtml(newQty)}">
          <input type="text" name="rows[${index}][changed_value]" class="row-changed-value hidden w-full h-9 px-2 text-right text-sm rounded-md border border-gray-300" placeholder="0.00" value="${escapeHtml(changedValue)}">
        </td>
        <td class="px-3 py-2 align-top">
          <input type="text" name="rows[${index}][quantity_adjusted]" class="row-adjusted-qty w-full h-9 px-2 text-right text-sm rounded-md border border-gray-300" placeholder="Eg. +10, -10" value="${escapeHtml(qtyAdjusted)}">
          <input type="text" name="rows[${index}][adjusted_value]" class="row-adjusted-value hidden w-full h-9 px-2 text-right text-sm rounded-md border border-gray-300" placeholder="Eg. +10, -10" value="${escapeHtml(adjustedValue)}">
        </td>
        <td class="px-2 py-2 align-top text-center">
          <div class="relative inline-flex items-center gap-2">
            <button type="button" class="row-more-btn h-7 w-7 rounded text-gray-500 hover:bg-gray-100">...</button>
            <button type="button" class="remove-row-btn h-7 w-7 rounded text-red-500 hover:bg-red-50">x</button>
            <div class="row-more-menu hidden absolute right-full mr-2 top-0 w-44 rounded-md border border-gray-200 bg-white shadow-lg py-1 text-xs text-left z-20">
              <button type="button" class="row-show-extra-btn w-full px-3 py-2 text-left text-gray-700 hover:bg-gray-50">Show Additional Info</button>
              <button type="button" class="row-insert-below-btn w-full px-3 py-2 text-left text-gray-700 hover:bg-gray-50">Insert New Row</button>
            </div>
          </div>
        </td>
      </tr>
    `;
  };

  const closeAllRowMenus = () => {
    tbody.querySelectorAll('.row-more-menu').forEach((menu) => menu.classList.add('hidden'));
  };

  const updateRowDescriptionVisibility = (rowEl) => {
    const descriptionField = rowEl.querySelector('.row-line-description');
    if (!descriptionField) {
      return;
    }
    const hasItem = getRowItemId(rowEl) !== '';
    const hasText = String(descriptionField.value || '').trim() !== '';
    const shouldShow = showAllAdditionalInfo || rowEl.dataset.extraInfo === '1' || hasItem || hasText;
    descriptionField.classList.toggle('hidden', !shouldShow);
  };

  const setRowAdditionalInfo = (rowEl, visible) => {
    rowEl.dataset.extraInfo = visible ? '1' : '0';
    updateRowDescriptionVisibility(rowEl);
  };

  const updateBulkAdditionalInfoLabel = () => {
    if (!bulkToggleAdditionalInfoBtn) {
      return;
    }
    bulkToggleAdditionalInfoBtn.textContent = showAllAdditionalInfo
      ? 'Hide All Additional Information'
      : 'Show All Additional Information';
  };

  const updateRowMode = (rowEl) => {
    const type = getType();
    const qtyMetric = rowEl.querySelector('.row-metric-qty');
    const valueMetric = rowEl.querySelector('.row-metric-value');
    const newQtyInput = rowEl.querySelector('.row-new-qty');
    const changedValueInput = rowEl.querySelector('.row-changed-value');
    const adjustedQtyInput = rowEl.querySelector('.row-adjusted-qty');
    const adjustedValueInput = rowEl.querySelector('.row-adjusted-value');
    const zeroStockWarning = rowEl.querySelector('.row-zero-stock-warning');

    const isQuantity = type === 'quantity';
    qtyMetric?.classList.toggle('hidden', !isQuantity);
    newQtyInput?.classList.toggle('hidden', !isQuantity);
    adjustedQtyInput?.classList.toggle('hidden', !isQuantity);

    valueMetric?.classList.toggle('hidden', isQuantity);
    changedValueInput?.classList.toggle('hidden', isQuantity);
    adjustedValueInput?.classList.toggle('hidden', isQuantity);

    const currentStock = parseFloatSafe(qtyMetric?.value);
    const showWarning = !isQuantity && currentStock !== null && currentStock <= 0;
    zeroStockWarning?.classList.toggle('hidden', !showWarning);
  };

  const updateHeaders = () => {
    if (getType() === 'quantity') {
      metricColHeader.textContent = 'Quantity Available';
      newColHeader.textContent = 'New Quantity on Hand';
      adjustedColHeader.textContent = 'Quantity Adjusted';
    } else {
      metricColHeader.textContent = 'Current Value';
      newColHeader.textContent = 'Changed Value';
      adjustedColHeader.textContent = 'Adjusted Value';
    }
  };

  const syncRowValues = (rowEl) => {
    const itemInput = rowEl.querySelector('.row-item-select');
    const selectedId = getRowItemId(rowEl);
    const previousSelectedId = String(rowEl.dataset.selectedItemId || '');
    const selected = itemsById[selectedId] || null;
    const stock = selected ? Number(selected.stock || 0) : 0;
    const currentValue = selected ? Number(selected.current_value || 0) : 0;
    const selectedCost = selected ? Number(selected.cost || 0) : 0;
    const hasSelectedItem = selected !== null;

    const qtyMetric = rowEl.querySelector('.row-metric-qty');
    const valueMetric = rowEl.querySelector('.row-metric-value');
    const costInput = rowEl.querySelector('.row-cost-price');
    const currentValueHidden = rowEl.querySelector('.row-current-value-hidden');
    const costWrap = rowEl.querySelector('.row-cost-wrap');
    const costDisplay = rowEl.querySelector('.row-cost-price-display');
    const clearBtn = rowEl.querySelector('.row-clear-item-btn');
    const descriptionField = rowEl.querySelector('.row-line-description');
    const projectSelect = rowEl.querySelector('.row-project-select');

    if (qtyMetric) {
      qtyMetric.value = stock.toFixed(2);
    }
    if (valueMetric) {
      valueMetric.value = currentValue.toFixed(2);
    }
    if (itemInput) {
      itemInput.value = selected ? String(selected.name || '') : '';
    }
    const existingCost = parseFloatSafe(costInput?.value);
    const resolvedCost = selected
      ? (selectedId === previousSelectedId && existingCost !== null ? existingCost : selectedCost)
      : 0;
    if (costInput) {
      costInput.value = resolvedCost.toFixed(2);
    }
    if (currentValueHidden) {
      const computedCurrentValue = stock * resolvedCost;
      currentValueHidden.value = computedCurrentValue.toFixed(2);
    }
    if (valueMetric) {
      const computedCurrentValue = stock * resolvedCost;
      valueMetric.value = computedCurrentValue.toFixed(2);
    }
    if (costDisplay) {
      costDisplay.textContent = moneyLabel(resolvedCost);
    }
    costWrap?.classList.toggle('hidden', !hasSelectedItem);
    clearBtn?.classList.toggle('hidden', !hasSelectedItem);
    if (projectSelect && !hasSelectedItem) {
      projectSelect.value = '';
    }
    rowEl.dataset.selectedItemId = selectedId;
    updateRowDescriptionVisibility(rowEl);

    updateRowMode(rowEl);
  };

  const updateRowCostPrice = (rowEl, nextCost) => {
    const cost = Math.max(0, Number(nextCost || 0));
    const costInput = rowEl.querySelector('.row-cost-price');
    const costDisplay = rowEl.querySelector('.row-cost-price-display');
    const stockValue = parseFloatSafe(rowEl.querySelector('.row-metric-qty')?.value) || 0;
    const currentValueHidden = rowEl.querySelector('.row-current-value-hidden');
    const metricValueInput = rowEl.querySelector('.row-metric-value');

    if (costInput) {
      costInput.value = cost.toFixed(2);
    }
    if (costDisplay) {
      costDisplay.textContent = moneyLabel(cost);
    }
    const computedCurrentValue = stockValue * cost;
    if (currentValueHidden) {
      currentValueHidden.value = computedCurrentValue.toFixed(2);
    }
    if (metricValueInput) {
      metricValueInput.value = computedCurrentValue.toFixed(2);
    }
  };

  const closeReportingTagsModal = () => {
    reportingTagsModal?.classList.add('hidden');
    reportingTagsModal?.classList.remove('flex');
  };

  const openReportingTagsModal = () => {
    reportingTagsModal?.classList.remove('hidden');
    reportingTagsModal?.classList.add('flex');
  };

  const closeCostPopover = () => {
    costPricePopover?.classList.add('hidden');
    activeCostRow = null;
    activeCostRecentPrice = 0;
  };

  const openCostPopover = (rowEl, anchorEl) => {
    if (!costPricePopover || !costPricePopoverInput || !anchorEl) {
      return;
    }
    activeCostRow = rowEl;
    const selected = itemsById[getRowItemId(rowEl)] || null;
    const currentCost = parseFloatSafe(rowEl.querySelector('.row-cost-price')?.value) || 0;
    activeCostRecentPrice = selected ? Number(selected.purchase_rate || selected.cost || 0) : currentCost;
    costPricePopoverInput.value = currentCost.toFixed(2);
    if (costPricePopoverRecentValue) {
      costPricePopoverRecentValue.textContent = moneyLabel(activeCostRecentPrice);
    }

    const rect = anchorEl.getBoundingClientRect();
    const width = 360;
    const left = Math.max(8, Math.min(window.innerWidth - width - 8, rect.left - 30));
    const top = Math.min(window.innerHeight - 260, rect.bottom + 8);
    costPricePopover.style.left = `${left}px`;
    costPricePopover.style.top = `${Math.max(8, top)}px`;
    costPricePopover.classList.remove('hidden');
  };

  const openItemDetailsDrawer = (rowEl) => {
    const selected = itemsById[getRowItemId(rowEl)] || null;
    if (!selected) {
      showToast('Select an item first.', 'error');
      return;
    }

    if (drawerItemName) drawerItemName.textContent = String(selected.name || '-');
    if (drawerItemUnit) drawerItemUnit.textContent = String(selected.unit || '-');
    if (drawerStockOnHand) drawerStockOnHand.textContent = Number(selected.stock || 0).toFixed(2);
    if (drawerCommittedStock) drawerCommittedStock.textContent = '0.00';
    if (drawerAvailableStock) drawerAvailableStock.textContent = Number(selected.stock || 0).toFixed(2);
    if (drawerSalesPrice) drawerSalesPrice.textContent = moneyLabel(selected.sales_rate || 0);
    if (drawerSalesAccount) drawerSalesAccount.textContent = String(selected.sales_account || '-');
    if (drawerPurchasePrice) drawerPurchasePrice.textContent = moneyLabel(selected.purchase_rate || 0);
    if (drawerPurchaseAccount) drawerPurchaseAccount.textContent = String(selected.purchase_account || '-');
    if (drawerInventoryAccount) drawerInventoryAccount.textContent = String(selected.inventory_account || 'Inventory Asset');
    if (drawerInventoryValuation) {
      drawerInventoryValuation.textContent = selected.track_inventory ? 'WAC (Weighted Average Costing)' : '-';
    }

    itemDetailsDrawer?.classList.remove('hidden');
  };

  const closeItemDetailsDrawer = () => {
    itemDetailsDrawer?.classList.add('hidden');
  };

  const recalculateQuantityInputs = (rowEl, sourceField) => {
    const stock = parseFloatSafe(rowEl.querySelector('.row-metric-qty')?.value);
    const newQtyInput = rowEl.querySelector('.row-new-qty');
    const adjustedQtyInput = rowEl.querySelector('.row-adjusted-qty');
    if (stock === null || !newQtyInput || !adjustedQtyInput) {
      return;
    }

    if (sourceField === 'adjusted') {
      const adjusted = parseIntSafe(adjustedQtyInput.value);
      if (adjusted === null) {
        return;
      }
      newQtyInput.value = String(stock + adjusted);
      return;
    }

    const newQty = parseIntSafe(newQtyInput.value);
    if (newQty === null) {
      return;
    }
    adjustedQtyInput.value = formatSignedInteger(newQty - stock);
  };

  const recalculateValueInputs = (rowEl, sourceField) => {
    const currentValue = parseFloatSafe(rowEl.querySelector('.row-current-value-hidden')?.value);
    const changedValueInput = rowEl.querySelector('.row-changed-value');
    const adjustedValueInput = rowEl.querySelector('.row-adjusted-value');
    if (currentValue === null || !changedValueInput || !adjustedValueInput) {
      return;
    }

    if (sourceField === 'adjusted') {
      const adjustedValue = parseFloatSafe(adjustedValueInput.value);
      if (adjustedValue === null) {
        return;
      }
      changedValueInput.value = (currentValue + adjustedValue).toFixed(2);
      return;
    }

    const changedValue = parseFloatSafe(changedValueInput.value);
    if (changedValue === null) {
      return;
    }
    adjustedValueInput.value = formatSignedDecimal(changedValue - currentValue, 2);
  };

  const bindRowEvents = (rowEl) => {
    const select = rowEl.querySelector('.row-item-select');
    const itemIdInput = rowEl.querySelector('.row-item-id');
    const itemOpenBtn = rowEl.querySelector('.row-item-open-btn');
    const itemMenu = rowEl.querySelector('.row-item-menu');
    const adjustedQtyInput = rowEl.querySelector('.row-adjusted-qty');
    const newQtyInput = rowEl.querySelector('.row-new-qty');
    const adjustedValueInput = rowEl.querySelector('.row-adjusted-value');
    const changedValueInput = rowEl.querySelector('.row-changed-value');
    const removeBtn = rowEl.querySelector('.remove-row-btn');
    const rowMoreBtn = rowEl.querySelector('.row-more-btn');
    const rowMoreMenu = rowEl.querySelector('.row-more-menu');
    const rowShowExtraBtn = rowEl.querySelector('.row-show-extra-btn');
    const rowInsertBelowBtn = rowEl.querySelector('.row-insert-below-btn');
    const clearItemBtn = rowEl.querySelector('.row-clear-item-btn');
    const reportingTagsBtn = rowEl.querySelector('.row-reporting-tags-btn');
    const costEditBtn = rowEl.querySelector('.row-cost-edit-btn');

    const applyTypedSelection = () => {
      if (!select) {
        return;
      }
      const typedValue = String(select.value || '').trim();
      if (typedValue === '') {
        setRowItemById(rowEl, '');
        syncRowValues(rowEl);
        return;
      }
      const match = items.find((item) => {
        const name = String(item.name || '').toLowerCase();
        const sku = String(item.sku || '').toLowerCase();
        const typed = typedValue.toLowerCase();
        return name === typed || (sku !== '' && sku === typed);
      });
      if (match) {
        setRowItemById(rowEl, String(match.id));
      } else if (itemIdInput) {
        itemIdInput.value = '';
      }
      syncRowValues(rowEl);
    };

    select?.addEventListener('focus', function () {
      openRowItemMenu(rowEl);
    });

    select?.addEventListener('input', function () {
      hideClientError();
      if (itemIdInput && itemIdInput.value !== '') {
        const selected = itemsById[String(itemIdInput.value)] || null;
        if (!selected || String(selected.name || '') !== String(select.value || '')) {
          itemIdInput.value = '';
        }
      }
      renderRowItemMenu(rowEl, select?.value || '');
      itemMenu?.classList.remove('hidden');
      updateRowDescriptionVisibility(rowEl);
    });

    select?.addEventListener('keydown', function (event) {
      if (event.key === 'ArrowDown') {
        event.preventDefault();
        openRowItemMenu(rowEl);
        return;
      }
      if (event.key === 'Escape') {
        itemMenu?.classList.add('hidden');
        return;
      }
      if (event.key === 'Enter') {
        event.preventDefault();
        const firstOption = itemMenu?.querySelector('.row-item-option');
        if (firstOption) {
          setRowItemById(rowEl, String(firstOption.getAttribute('data-item-id') || ''));
          itemMenu?.classList.add('hidden');
          syncRowValues(rowEl);
          return;
        }
        applyTypedSelection();
      }
    });

    select?.addEventListener('blur', function () {
      window.setTimeout(() => {
        applyTypedSelection();
        itemMenu?.classList.add('hidden');
      }, 120);
    });

    itemOpenBtn?.addEventListener('click', function (event) {
      event.preventDefault();
      event.stopPropagation();
      openRowItemMenu(rowEl);
      select?.focus();
    });

    itemMenu?.addEventListener('mousedown', function (event) {
      event.preventDefault();
    });

    itemMenu?.addEventListener('click', function (event) {
      const optionBtn = event.target.closest('.row-item-option');
      if (!optionBtn) {
        return;
      }
      const itemId = String(optionBtn.getAttribute('data-item-id') || '');
      setRowItemById(rowEl, itemId);
      itemMenu.classList.add('hidden');
      syncRowValues(rowEl);
    });

    clearItemBtn?.addEventListener('click', function () {
      setRowItemById(rowEl, '');
      itemMenu?.classList.add('hidden');
      syncRowValues(rowEl);
      select?.focus();
    });

    reportingTagsBtn?.addEventListener('click', function () {
      openReportingTagsModal();
    });

    costEditBtn?.addEventListener('click', function (event) {
      event.preventDefault();
      openCostPopover(rowEl, costEditBtn);
    });

    adjustedQtyInput?.addEventListener('input', function () {
      recalculateQuantityInputs(rowEl, 'adjusted');
    });
    newQtyInput?.addEventListener('input', function () {
      recalculateQuantityInputs(rowEl, 'new');
    });

    adjustedValueInput?.addEventListener('input', function () {
      recalculateValueInputs(rowEl, 'adjusted');
    });
    changedValueInput?.addEventListener('input', function () {
      recalculateValueInputs(rowEl, 'changed');
    });

    removeBtn?.addEventListener('click', function () {
      const rows = tbody.querySelectorAll('.adjustment-row');
      if (rows.length <= 1) {
        showClientError('At least one row is required.');
        return;
      }
      rowEl.remove();
    });

    rowMoreBtn?.addEventListener('click', function (event) {
      event.preventDefault();
      event.stopPropagation();
      const shouldOpen = rowMoreMenu?.classList.contains('hidden');
      closeAllRowMenus();
      if (shouldOpen) {
        rowMoreMenu?.classList.remove('hidden');
      }
    });

    rowShowExtraBtn?.addEventListener('click', function () {
      const isVisible = rowEl.dataset.extraInfo === '1';
      setRowAdditionalInfo(rowEl, !isVisible);
      rowMoreMenu?.classList.add('hidden');
    });

    rowInsertBelowBtn?.addEventListener('click', function () {
      addRow({}, rowEl);
      rowMoreMenu?.classList.add('hidden');
    });

    rowEl.addEventListener('dragstart', function () {
      draggedRow = rowEl;
      rowEl.classList.add('opacity-60');
    });
    rowEl.addEventListener('dragend', function () {
      draggedRow = null;
      rowEl.classList.remove('opacity-60');
    });
  };

  const addRow = (rowData = {}, insertAfterRowEl = null) => {
    const rowIndex = rowCounter++;
    const html = rowTemplate(rowIndex, rowData);
    if (insertAfterRowEl && insertAfterRowEl.parentNode === tbody) {
      insertAfterRowEl.insertAdjacentHTML('afterend', html);
    } else {
      tbody.insertAdjacentHTML('beforeend', html);
    }
    const rowEl = tbody.querySelector(`.adjustment-row[data-row-index="${rowIndex}"]`);
    if (rowEl) {
      bindRowEvents(rowEl);
      syncRowValues(rowEl);
      updateRowMode(rowEl);
      recalculateQuantityInputs(rowEl, 'adjusted');
      recalculateValueInputs(rowEl, 'adjusted');
    }
    return rowEl;
  };

  const normalizeRowFieldNames = () => {
    const rows = Array.from(tbody.querySelectorAll('.adjustment-row'));
    rows.forEach((rowEl, idx) => {
      rowEl.dataset.rowIndex = String(idx);
      rowEl.querySelectorAll('[name^="rows["]').forEach((field) => {
        const match = field.name.match(/^rows\[\d+\]\[(.+)\]$/);
        if (match && match[1]) {
          field.name = `rows[${idx}][${match[1]}]`;
        }
      });
    });
  };

  const getDragAfterElement = (container, y) => {
    const draggableElements = [...container.querySelectorAll('.adjustment-row:not(.opacity-60)')];
    let closest = { offset: Number.NEGATIVE_INFINITY, element: null };

    draggableElements.forEach((child) => {
      const box = child.getBoundingClientRect();
      const offset = y - box.top - box.height / 2;
      if (offset < 0 && offset > closest.offset) {
        closest = { offset, element: child };
      }
    });

    return closest.element;
  };

  const updateAllRowsMode = () => {
    updateHeaders();
    tbody.querySelectorAll('.adjustment-row').forEach((rowEl) => {
      updateRowMode(rowEl);
      syncRowValues(rowEl);
    });
  };

  const openBulkModal = () => {
    bulkModal?.classList.remove('hidden');
    renderBulkAvailableList();
    renderBulkSelectedList();
    bulkItemSearchInput?.focus();
  };

  const closeBulkModal = (resetState = false) => {
    bulkModal?.classList.add('hidden');
    if (resetState) {
      bulkSelectedItems.clear();
      if (bulkItemSearchInput) {
        bulkItemSearchInput.value = '';
      }
      renderBulkAvailableList();
      renderBulkSelectedList();
    }
  };

  const renderBulkAvailableList = () => {
    if (!bulkItemsAvailableList) {
      return;
    }
    const search = String(bulkItemSearchInput?.value || '').trim().toLowerCase();
    const filtered = items.filter((item) => search === '' || String(item.name).toLowerCase().includes(search));

    if (filtered.length === 0) {
      bulkItemsAvailableList.innerHTML = '<div class="text-xs text-gray-500 px-2 py-2">No items found.</div>';
      return;
    }

    bulkItemsAvailableList.innerHTML = filtered.map((item) => {
      const selected = bulkSelectedItems.has(String(item.id));
      const markerClass = selected ? 'bg-green-500 text-white border-green-500' : 'bg-white text-gray-300 border-gray-300';
      return `
        <button type="button" data-bulk-item-id="${item.id}" class="w-full flex items-center justify-between rounded-md border border-gray-200 px-3 py-2 text-left hover:bg-gray-50">
          <span class="text-sm text-blue-600">${escapeHtml(item.name)}</span>
          <span class="text-xs text-blue-600 text-right">Stock on Hand<br>${Number(item.stock || 0).toFixed(2)} ${escapeHtml(item.unit || 'pcs')}</span>
          <span class="inline-flex items-center justify-center h-5 w-5 rounded-full border ${markerClass}">ok</span>
        </button>
      `;
    }).join('');
  };

  const renderBulkSelectedList = () => {
    if (!bulkItemsSelectedList || !bulkSelectedCount || !bulkSelectedTotalQty) {
      return;
    }

    const selectedEntries = Array.from(bulkSelectedItems.entries());
    const selectedCount = selectedEntries.length;
    const totalQuantity = selectedEntries.reduce((sum, [, qty]) => sum + (Number(qty) || 0), 0);

    bulkSelectedCount.textContent = String(selectedCount);
    bulkSelectedTotalQty.textContent = `Total Quantity: ${totalQuantity}`;

    if (selectedEntries.length === 0) {
      bulkItemsSelectedList.innerHTML = '<div class="h-full flex items-center justify-center text-center text-gray-500 text-sm">Click the item names from the left pane to select them</div>';
      return;
    }

    bulkItemsSelectedList.innerHTML = selectedEntries.map(([itemId, qty]) => {
      const item = itemsById[String(itemId)];
      if (!item) {
        return '';
      }
      return `
        <div class="flex items-center justify-between gap-2 border-b border-gray-100 py-2">
          <div class="text-sm text-gray-700">${escapeHtml(item.name)}</div>
          <div class="flex items-center gap-2">
            <div class="inline-flex items-center border border-blue-400 rounded-md overflow-hidden h-8">
              <button type="button" class="bulk-selected-minus h-8 w-8 text-blue-600 hover:bg-blue-50" data-bulk-item-id="${item.id}">-</button>
              <span class="inline-flex items-center justify-center w-10 text-sm text-gray-800">${qty}</span>
              <button type="button" class="bulk-selected-plus h-8 w-8 text-blue-600 hover:bg-blue-50" data-bulk-item-id="${item.id}">+</button>
            </div>
            <button type="button" class="bulk-selected-remove h-7 w-7 text-red-500 hover:bg-red-50 rounded" data-bulk-item-id="${item.id}">x</button>
          </div>
        </div>
      `;
    }).join('');
  };

  const getRowsWithSelectedItem = () => Array.from(tbody.querySelectorAll('.adjustment-row')).filter((rowEl) => {
    const itemId = getRowItemId(rowEl);
    return itemId !== '';
  });

  const closeBulkLineActions = () => {
    bulkLineActionsBar?.classList.add('hidden');
  };

  const openBulkLineActions = () => {
    const eligibleRows = getRowsWithSelectedItem();
    if (eligibleRows.length === 0) {
      showClientError('Please select at least one item row.');
      return;
    }
    hideClientError();
    bulkLineActionsBar?.classList.remove('hidden');
  };

  const closeBulkProjectModal = () => {
    bulkProjectModal?.classList.add('hidden');
  };

  const populateBulkProjectSelect = () => {
    if (!bulkProjectSelect) {
      return;
    }
    const seen = new Set();
    const options = ['<option value="">Select a project</option>'];

    tbody.querySelectorAll('.row-project-select').forEach((selectEl) => {
      Array.from(selectEl.options).forEach((optionEl) => {
        const value = String(optionEl.value || '').trim();
        if (value === '' || seen.has(value)) {
          return;
        }
        seen.add(value);
        options.push(`<option value="${escapeHtml(value)}">${escapeHtml(optionEl.textContent || value)}</option>`);
      });
      const selectedValue = String(selectEl.value || '').trim();
      if (selectedValue !== '' && !seen.has(selectedValue)) {
        seen.add(selectedValue);
        options.push(`<option value="${escapeHtml(selectedValue)}">${escapeHtml(selectedValue)}</option>`);
      }
    });

    bulkProjectSelect.innerHTML = options.join('');
    bulkProjectSelect.value = '';
  };

  const openBulkProjectModal = () => {
    populateBulkProjectSelect();
    bulkProjectModal?.classList.remove('hidden');
  };

  const applyBulkProjectUpdate = () => {
    if (!bulkProjectSelect) {
      return;
    }
    const projectName = String(bulkProjectSelect.value || '').trim();
    if (projectName === '') {
      showToast('Please select a project.', 'error');
      return;
    }

    const rows = getRowsWithSelectedItem();
    if (rows.length === 0) {
      showToast('No selected line item available.', 'error');
      return;
    }

    rows.forEach((rowEl) => {
      const projectSelect = rowEl.querySelector('.row-project-select');
      if (!projectSelect) {
        return;
      }
      let projectOption = Array.from(projectSelect.options).find((optionEl) => String(optionEl.value) === projectName);
      if (!projectOption) {
        projectOption = document.createElement('option');
        projectOption.value = projectName;
        projectOption.textContent = projectName;
        projectSelect.appendChild(projectOption);
      }
      projectSelect.value = projectName;
    });

    closeBulkProjectModal();
    showToast('Project updated for selected line items.');
  };

  const applyBulkUpdateLineItems = () => {
    openBulkLineActions();
  };

  serverErrorClose?.addEventListener('click', function () {
    serverErrorBox?.classList.add('hidden');
  });

  addRowBtn?.addEventListener('click', function () {
    hideClientError();
    addRow();
  });

  bulkAddBtn?.addEventListener('click', function () {
    hideClientError();
    openBulkModal();
  });

  bulkActionsBtn?.addEventListener('click', function (event) {
    event.preventDefault();
    event.stopPropagation();
    const willShow = bulkActionsMenu?.classList.contains('hidden');
    bulkActionsMenu?.classList.toggle('hidden', !willShow);
  });

  bulkActionsMenu?.addEventListener('click', function (event) {
    const button = event.target.closest('button[data-bulk-action]');
    if (!button) {
      return;
    }
    const action = button.getAttribute('data-bulk-action');
    if (action === 'update-lines') {
      applyBulkUpdateLineItems();
      bulkActionsMenu.classList.add('hidden');
      return;
    }
    if (action === 'toggle-additional-info') {
      showAllAdditionalInfo = !showAllAdditionalInfo;
      tbody.querySelectorAll('.adjustment-row').forEach((rowEl) => {
        setRowAdditionalInfo(rowEl, showAllAdditionalInfo);
      });
      updateBulkAdditionalInfoLabel();
      bulkActionsMenu.classList.add('hidden');
    }
  });

  bulkLineActionsCloseBtn?.addEventListener('click', function () {
    closeBulkLineActions();
  });

  bulkOpenProjectModalBtn?.addEventListener('click', function () {
    openBulkProjectModal();
  });

  bulkOpenReportingModalBtn?.addEventListener('click', function () {
    openReportingTagsModal();
  });

  bulkProjectModalCloseBtn?.addEventListener('click', closeBulkProjectModal);
  bulkProjectModalCancelBtn?.addEventListener('click', closeBulkProjectModal);
  bulkProjectModal?.querySelectorAll('[data-bulk-project-close="1"]').forEach((el) => {
    el.addEventListener('click', closeBulkProjectModal);
  });
  bulkProjectModalUpdateBtn?.addEventListener('click', function () {
    applyBulkProjectUpdate();
  });

  typeInputs.forEach((input) => {
    input.addEventListener('change', updateAllRowsMode);
  });

  tbody.addEventListener('dragover', function (event) {
    event.preventDefault();
    if (!draggedRow) {
      return;
    }
    const afterElement = getDragAfterElement(tbody, event.clientY);
    if (afterElement == null) {
      tbody.appendChild(draggedRow);
    } else {
      tbody.insertBefore(draggedRow, afterElement);
    }
  });

  bulkItemsAvailableList?.addEventListener('click', function (event) {
    const availableItemBtn = event.target.closest('button[data-bulk-item-id]');
    if (!availableItemBtn) {
      return;
    }
    const itemId = String(availableItemBtn.getAttribute('data-bulk-item-id') || '');
    if (itemId === '') {
      return;
    }
    if (bulkSelectedItems.has(itemId)) {
      bulkSelectedItems.delete(itemId);
    } else {
      bulkSelectedItems.set(itemId, 1);
    }
    renderBulkAvailableList();
    renderBulkSelectedList();
  });

  bulkItemsSelectedList?.addEventListener('click', function (event) {
    const plusBtn = event.target.closest('.bulk-selected-plus');
    const minusBtn = event.target.closest('.bulk-selected-minus');
    const removeBtn = event.target.closest('.bulk-selected-remove');
    const itemId = String((plusBtn || minusBtn || removeBtn)?.getAttribute('data-bulk-item-id') || '');
    if (itemId === '' || !bulkSelectedItems.has(itemId)) {
      return;
    }

    if (plusBtn) {
      bulkSelectedItems.set(itemId, (bulkSelectedItems.get(itemId) || 1) + 1);
    } else if (minusBtn) {
      const nextQty = (bulkSelectedItems.get(itemId) || 1) - 1;
      if (nextQty <= 0) {
        bulkSelectedItems.delete(itemId);
      } else {
        bulkSelectedItems.set(itemId, nextQty);
      }
    } else if (removeBtn) {
      bulkSelectedItems.delete(itemId);
    }

    renderBulkAvailableList();
    renderBulkSelectedList();
  });

  bulkItemSearchInput?.addEventListener('input', function () {
    renderBulkAvailableList();
  });

  const bulkCloseHandler = () => closeBulkModal(true);
  bulkModalCloseBtn?.addEventListener('click', bulkCloseHandler);
  bulkModalCancelBtn?.addEventListener('click', bulkCloseHandler);
  bulkModal?.querySelectorAll('[data-bulk-modal-close="1"]').forEach((el) => {
    el.addEventListener('click', bulkCloseHandler);
  });

  bulkModalAddItemsBtn?.addEventListener('click', function () {
    if (bulkSelectedItems.size === 0) {
      showClientError('Please select at least one item in bulk popup.');
      return;
    }

    hideClientError();
    const mode = getType();
    bulkSelectedItems.forEach((qty, itemId) => {
      const payload = { item_id: itemId, line_description: '' };
      if (mode === 'quantity') {
        payload.quantity_adjusted = formatSignedInteger(qty);
      }
      addRow(payload);
    });
    closeBulkModal(true);
  });

  reportingTagsModalOk?.addEventListener('click', closeReportingTagsModal);
  reportingTagsModal?.addEventListener('click', function (event) {
    if (event.target === reportingTagsModal) {
      closeReportingTagsModal();
    }
  });

  costPricePopoverClose?.addEventListener('click', closeCostPopover);
  costPricePopoverCancel?.addEventListener('click', closeCostPopover);
  costPricePopoverApplyRecent?.addEventListener('click', function () {
    if (!costPricePopoverInput) {
      return;
    }
    costPricePopoverInput.value = Number(activeCostRecentPrice || 0).toFixed(2);
  });
  costPricePopoverUpdate?.addEventListener('click', function () {
    if (!activeCostRow || !costPricePopoverInput) {
      closeCostPopover();
      return;
    }
    const parsed = parseFloatSafe(costPricePopoverInput.value);
    if (parsed === null || parsed < 0) {
      showToast('Enter a valid cost price.', 'error');
      return;
    }
    updateRowCostPrice(activeCostRow, parsed);
    closeCostPopover();
    showToast('Cost price updated.');
  });
  costPricePopoverPurchaseInfo?.addEventListener('click', function () {
    if (!activeCostRow) {
      showToast('Select an item first.', 'error');
      return;
    }
    openItemDetailsDrawer(activeCostRow);
  });

  itemDetailsDrawerClose?.addEventListener('click', closeItemDetailsDrawer);
  itemDetailsDrawer?.querySelectorAll('[data-item-drawer-close="1"]').forEach((el) => {
    el.addEventListener('click', closeItemDetailsDrawer);
  });
  drawerOtherDetailsToggle?.addEventListener('click', function () {
    const nextHidden = !drawerOtherDetailsBody || !drawerOtherDetailsBody.classList.contains('hidden');
    drawerOtherDetailsBody?.classList.toggle('hidden', nextHidden);
    if (drawerOtherDetailsChevron) {
      drawerOtherDetailsChevron.textContent = nextHidden ? '>' : 'v';
    }
  });

  form?.addEventListener('submit', function (event) {
    hideClientError();
    const hasItem = Array.from(tbody.querySelectorAll('.adjustment-row')).some((rowEl) => getRowItemId(rowEl) !== '');
    if (!hasItem) {
      event.preventDefault();
      showClientError('Please select at least one item row.');
      return;
    }

    normalizeRowFieldNames();
  });

  document.addEventListener('click', function (event) {
    if (bulkActionsWrap && !bulkActionsWrap.contains(event.target)) {
      bulkActionsMenu?.classList.add('hidden');
    }
    if (!event.target.closest('.row-more-btn') && !event.target.closest('.row-more-menu')) {
      closeAllRowMenus();
    }
    if (
      !event.target.closest('.row-item-select') &&
      !event.target.closest('.row-item-open-btn') &&
      !event.target.closest('.row-item-menu')
    ) {
      closeAllRowItemMenus();
    }
    if (
      costPricePopover &&
      !costPricePopover.classList.contains('hidden') &&
      !event.target.closest('.row-cost-edit-btn') &&
      !costPricePopover.contains(event.target)
    ) {
      closeCostPopover();
    }
  });

  document.addEventListener('keydown', function (event) {
    if (event.key !== 'Escape') {
      return;
    }
    closeReportingTagsModal();
    closeCostPopover();
    closeItemDetailsDrawer();
    closeAllRowItemMenus();
    closeBulkProjectModal();
    closeBulkLineActions();
    closeBulkModal(false);
  });

  oldRows.forEach((row) => addRow(row));
  updateBulkAdditionalInfoLabel();
  updateAllRowsMode();
});
</script>

<?= $this->endSection() ?>
