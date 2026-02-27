<?= $this->extend('layouts/main') ?>
<?= $this->section('content') ?>

<?php
$preferences = $preferences ?? [];
$errors = session('errors') ?? [];
$quantityPrecision = (string) old('quantity_precision', (string) ($preferences['quantity_precision'] ?? 2));
if (! in_array($quantityPrecision, ['0', '1', '2', '3', '4'], true)) {
  $quantityPrecision = '2';
}

$allowDuplicateItemNames = (int) old('allow_duplicate_item_names', $preferences['allow_duplicate_item_names'] ?? 0) === 1;
$enhancedItemSearch = (int) old('enhanced_item_search', $preferences['enhanced_item_search'] ?? 0) === 1;
$priceListsEnabled = (int) old('price_lists_enabled', $preferences['price_lists_enabled'] ?? 0) === 1;
$lineItemPricebook = (int) old('line_item_pricebook', $preferences['line_item_pricebook'] ?? 0) === 1;
$hsnSacEnabled = (int) old('hsn_sac_enabled', $preferences['hsn_sac_enabled'] ?? 1) === 1;
$hsnSacMandate = (string) old('hsn_sac_mandate', (string) ($preferences['hsn_sac_mandate'] ?? 4));
if (! in_array($hsnSacMandate, ['4', '6'], true)) {
  $hsnSacMandate = '4';
}
$inventoryEnabled = (int) old('inventory_enabled', $preferences['inventory_enabled'] ?? 0) === 1;
$notifyOnReorder = (int) old('notify_on_reorder', $preferences['notify_on_reorder'] ?? 0) === 1;
$warningOutOfStock = (int) old('warning_out_of_stock', $preferences['warning_out_of_stock'] ?? 0) === 1;
$trackLandedCost = (int) old('track_landed_cost', $preferences['track_landed_cost'] ?? 0) === 1;
$inventoryTrackingLocked = ! empty($inventoryTrackingLocked);
$trackedInventoryItemCount = (int) ($trackedInventoryItemCount ?? 0);
?>

<div class="max-w-[1100px] mx-auto space-y-4">
  <div class="flex items-center justify-between border-b border-gray-200 pb-3">
    <div>
      <h1 class="text-2xl font-semibold text-gray-900">Items</h1>
      <p class="text-xs text-gray-500 mt-1">Preferences</p>
    </div>
    <a href="<?= site_url('inventory/items') ?>" class="h-8 px-3 text-xs rounded-md border border-gray-200 text-gray-700 hover:bg-gray-50 inline-flex items-center">Back To Items</a>
  </div>

  <div class="bg-white border border-gray-200 rounded-xl shadow-sm">
    <div class="px-4 pt-3 border-b border-gray-200">
      <ul class="flex flex-wrap items-center gap-2 text-sm">
        <li><a href="javascript:void(0)" class="inline-flex px-3 py-2 border-b-2 border-blue-600 text-blue-700 font-medium">General</a></li>
        <li><a href="javascript:void(0)" class="inline-flex px-3 py-2 text-gray-500 hover:text-gray-700">Field Customization</a></li>
        <li><a href="javascript:void(0)" class="inline-flex px-3 py-2 text-gray-500 hover:text-gray-700">Record Locking</a></li>
        <li><a href="javascript:void(0)" class="inline-flex px-3 py-2 text-gray-500 hover:text-gray-700">Custom Buttons</a></li>
        <li><a href="javascript:void(0)" class="inline-flex px-3 py-2 text-gray-500 hover:text-gray-700">Related Lists</a></li>
      </ul>
    </div>

    <form action="<?= site_url('inventory/items/preferences') ?>" method="post" class="px-4 py-4 space-y-4">
      <?= csrf_field() ?>

  <?php if (session('success')): ?>
    <div class="rounded-md border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-700"><?= esc(session('success')) ?></div>
  <?php endif; ?>
  <?php if (session('error')): ?>
    <div class="rounded-md border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700"><?= esc(session('error')) ?></div>
  <?php endif; ?>
  <?php if (! empty($errors)): ?>
    <div class="rounded-md border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700">Please fix highlighted fields.</div>
  <?php endif; ?>

      <section class="space-y-4">
        <div class="grid grid-cols-1 md:grid-cols-12 gap-3 items-start">
          <label for="quantity_precision" class="md:col-span-6 text-sm text-gray-800">Set a decimal rate for your item quantity</label>
          <div class="md:col-span-2">
            <select id="quantity_precision" name="quantity_precision" class="w-full h-10 px-3 text-sm rounded-md border border-gray-300">
              <?php foreach (['0', '1', '2', '3', '4'] as $precision): ?>
                <option value="<?= esc($precision) ?>" <?= $quantityPrecision === $precision ? 'selected' : '' ?>><?= esc($precision) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
        </div>

        <hr class="border-gray-200">

        <div class="space-y-3">
          <h3 class="text-base font-semibold text-gray-900">HSN Code or SAC</h3>
          <label class="inline-flex items-center gap-2 text-sm text-gray-800">
            <input type="checkbox" name="hsn_sac_enabled" id="hsn_sac_enabled" value="1" <?= $hsnSacEnabled ? 'checked' : '' ?>>
            Enable the HSN Code or SAC field
          </label>

          <div id="hsn_sac_preferences_block" class="ml-5 rounded-md border border-gray-200 bg-gray-50 px-4 py-3 space-y-3">
            <p class="text-sm text-red-600">Mandatory HSN Code or SAC Preference</p>
            <label class="flex items-start gap-2 text-sm text-gray-800 rounded-md border border-gray-200 bg-white px-3 py-3">
              <input type="radio" name="hsn_sac_mandate" value="4" class="mt-1" <?= $hsnSacMandate === '4' ? 'checked' : '' ?>>
              <span>
                <span class="font-medium text-gray-900">4-digit HSN Code or SAC</span>
                <span class="block text-xs text-gray-500 mt-1">Use this if your business requires minimum 4-digit HSN/SAC.</span>
              </span>
            </label>
            <label class="flex items-start gap-2 text-sm text-gray-800 rounded-md border border-blue-200 bg-white px-3 py-3">
              <input type="radio" name="hsn_sac_mandate" value="6" class="mt-1" <?= $hsnSacMandate === '6' ? 'checked' : '' ?>>
              <span>
                <span class="font-medium text-gray-900">6-digit HSN Code or SAC</span>
                <span class="block text-xs text-gray-500 mt-1">Use this if your business requires minimum 6-digit HSN/SAC.</span>
              </span>
            </label>
            <?php if (isset($errors['hsn_sac_mandate'])): ?><p class="text-xs text-red-600"><?= esc($errors['hsn_sac_mandate']) ?></p><?php endif; ?>
          </div>
        </div>

        <hr class="border-gray-200">

        <div class="space-y-2">
          <h3 class="text-base font-semibold text-gray-900">Duplicate Item Name</h3>
          <label class="inline-flex items-center gap-2 text-sm text-gray-800">
            <input type="checkbox" name="allow_duplicate_item_names" id="allow_duplicate_item_names" value="1" <?= $allowDuplicateItemNames ? 'checked' : '' ?>>
            Allow duplicate item names
          </label>
          <p class="text-xs text-gray-500">If you allow duplicate item names, imports will use SKU as the primary field for mapping.</p>
          <div id="duplicate_item_warning" class="rounded-md border border-amber-300 bg-amber-50 px-4 py-3 text-sm text-amber-900">
            Before you enable this option, make the SKU field active and mandatory.
          </div>
        </div>

        <hr class="border-gray-200">

        <div class="space-y-2">
          <h3 class="text-base font-semibold text-gray-900">Enhanced Item Search</h3>
          <label class="inline-flex items-center gap-2 text-sm text-gray-800">
            <input type="checkbox" name="enhanced_item_search" id="enhanced_item_search" value="1" <?= $enhancedItemSearch ? 'checked' : '' ?>>
            Enable Enhanced Item Search
          </label>
          <div id="enhanced_search_info" class="rounded-md border border-blue-200 bg-blue-50 px-4 py-3 text-sm text-blue-900">
            Enabling this option makes it easier to find any item using relevant keywords in any order.
          </div>
        </div>

        <hr class="border-gray-200">

        <div class="space-y-2">
          <h3 class="text-base font-semibold text-gray-900">Price Lists</h3>
          <label class="inline-flex items-center gap-2 text-sm text-gray-800">
            <input type="checkbox" name="price_lists_enabled" id="price_lists_enabled" value="1" <?= $priceListsEnabled ? 'checked' : '' ?>>
            Enable Price Lists
          </label>
          <p class="text-xs text-gray-500">Price Lists enables you to customise item rates in sales and purchase transactions.</p>
          <div id="price_list_options" class="ml-5 rounded-md border border-gray-200 bg-gray-50 px-4 py-3">
            <label class="inline-flex items-center gap-2 text-sm text-gray-800">
              <input type="checkbox" name="line_item_pricebook" id="line_item_pricebook" value="1" <?= $lineItemPricebook ? 'checked' : '' ?>>
              Apply price list at line item level
            </label>
            <p class="text-xs text-gray-500 mt-1">Select this option if you want to apply different price lists for each line item.</p>
          </div>
        </div>

        <hr class="border-gray-200">

        <div class="space-y-3">
          <h3 class="text-base font-semibold text-gray-900">Inventory</h3>
          <label class="flex items-center gap-2 text-sm text-gray-800">
            <input type="checkbox" name="inventory_enabled" id="inventory_enabled" value="1" <?= $inventoryEnabled ? 'checked' : '' ?>>
            Enable Inventory Tracking
          </label>
          <?php if ($inventoryTrackingLocked): ?>
            <p class="text-xs text-amber-700">
              Inventory tracking cannot be disabled as inventory item(s) exist!
              <?php if ($trackedInventoryItemCount > 0): ?>
                (<?= $trackedInventoryItemCount ?> tracked item<?= $trackedInventoryItemCount > 1 ? 's' : '' ?>)
              <?php endif; ?>
            </p>
          <?php endif; ?>

          <div id="inventory_preferences_block" class="space-y-3 pl-6 border-l border-gray-200">
            <div class="max-w-sm">
              <label class="block text-xs font-medium text-gray-700 mb-1">Inventory Start Date *</label>
              <input type="date" name="inventory_start_date" value="<?= esc(old('inventory_start_date', $preferences['inventory_start_date'] ?? '')) ?>" class="w-full h-10 px-3 text-sm rounded-md border border-gray-300">
              <?php if (isset($errors['inventory_start_date'])): ?><p class="text-xs text-red-600 mt-1"><?= esc($errors['inventory_start_date']) ?></p><?php endif; ?>
            </div>

            <label class="flex items-start gap-2 text-sm text-gray-800">
              <input type="checkbox" name="warning_out_of_stock" id="warning_out_of_stock" value="1" class="mt-0.5" <?= $warningOutOfStock ? 'checked' : '' ?>>
              Show an Out of Stock warning when an item's stock drops below zero
            </label>

            <label class="flex items-start gap-2 text-sm text-gray-800">
              <input type="checkbox" name="notify_on_reorder" id="notify_on_reorder" value="1" class="mt-0.5" <?= $notifyOnReorder ? 'checked' : '' ?>>
              Notify me if an item's quantity reaches the reorder point
            </label>

            <div id="notify_preferences_block" class="max-w-md">
              <label class="block text-xs font-medium text-gray-700 mb-1">Notify To *</label>
              <input type="text" name="notify_user" placeholder="example: stock-manager@company.com" value="<?= esc(old('notify_user', $preferences['notify_user'] ?? '')) ?>" class="w-full h-10 px-3 text-sm rounded-md border border-gray-300">
              <?php if (isset($errors['notify_user'])): ?><p class="text-xs text-red-600 mt-1"><?= esc($errors['notify_user']) ?></p><?php endif; ?>
            </div>

            <label class="flex items-start gap-2 text-sm text-gray-800">
              <input type="checkbox" name="track_landed_cost" id="track_landed_cost" value="1" class="mt-0.5" <?= $trackLandedCost ? 'checked' : '' ?>>
              Track landed cost on items
            </label>

            <p class="text-sm text-gray-600">If you are looking for advanced inventory management, contact your administrator to enable advanced inventory integration.</p>
          </div>
        </div>

      </section>

      <div class="pt-2 border-t border-gray-200 flex items-center justify-end gap-2">
        <a href="<?= site_url('inventory/items') ?>" class="h-10 px-4 text-sm rounded-md border border-gray-300 text-gray-700 hover:bg-gray-50 inline-flex items-center">Cancel</a>
        <button type="submit" class="h-10 px-5 text-sm rounded-md bg-blue-600 text-white hover:bg-blue-700">Save</button>
      </div>
    </form>
  </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
  const showBlock = (checkboxId, blockId) => {
    const checkbox = document.getElementById(checkboxId);
    const block = document.getElementById(blockId);
    if (!checkbox || !block) {
      return;
    }
    const apply = () => {
      block.style.display = checkbox.checked ? '' : 'none';
    };
    checkbox.addEventListener('change', apply);
    apply();
  };

  showBlock('allow_duplicate_item_names', 'duplicate_item_warning');
  showBlock('enhanced_item_search', 'enhanced_search_info');
  showBlock('price_lists_enabled', 'price_list_options');
  showBlock('hsn_sac_enabled', 'hsn_sac_preferences_block');
  showBlock('inventory_enabled', 'inventory_preferences_block');
  showBlock('notify_on_reorder', 'notify_preferences_block');
});
</script>

<?= $this->endSection() ?>
