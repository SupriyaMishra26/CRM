<?php
$item = $item ?? [];
$isEdit = $isEdit ?? ! empty($item['id']);
$action = $action ?? ($isEdit ? site_url('inventory/items/' . $item['id']) : site_url('inventory/items'));
$errors = session('errors') ?? [];
$itemPreferences = $itemPreferences ?? [];
$warehouses = $warehouses ?? [];
$formOptions = $formOptions ?? [];
$inventoryAccounts = $formOptions['inventoryAccounts'] ?? ['inventory_asset'];
$inventoryValuationMethods = $formOptions['inventoryValuationMethods'] ?? [
  'fifo' => 'FIFO (First In First Out)',
  'wac' => 'WAC (Weighted Average Costing)',
];
$tagSuggestions = $formOptions['tagSuggestions'] ?? [];
$unitOptions = [
  ['label' => 'BOX - box', 'value' => 'box'],
  ['label' => 'CMS - cm', 'value' => 'cm'],
  ['label' => 'DOZ - dz', 'value' => 'dz'],
  ['label' => 'FTS - ft', 'value' => 'ft'],
  ['label' => 'GMS - g', 'value' => 'g'],
  ['label' => 'INC - in', 'value' => 'in'],
  ['label' => 'KGS - kg', 'value' => 'kg'],
  ['label' => 'KME - km', 'value' => 'km'],
  ['label' => 'LBS - lb', 'value' => 'lb'],
  ['label' => 'MGS - mg', 'value' => 'mg'],
  ['label' => 'MLT - ml', 'value' => 'ml'],
  ['label' => 'MTR - m', 'value' => 'm'],
  ['label' => 'PCS - pcs', 'value' => 'pcs'],
];

$accountOptions = [
  'Other Current Asset' => [
    'Advance Tax',
    'Employee Advance',
    'TDS Receivable',
    'Prepaid Expenses',
    'Reverse Charge Tax Input but not due',
  ],
  'Input Tax Credits' => [
    'Input CGST',
    'Input IGST',
    'Input SGST',
  ],
  'Fixed Asset' => [
    'CAR (Used)',
    'Computers and laptop',
    'Depreciation reserve',
    'Furniture',
    'Furniture and Equipment',
  ],
  'Other Current Liability' => [
    'Audit Fee Payable',
    '[ Payroll-004 ] Deductions Payable',
    'Employee Reimbursements',
    'Expenses Payable',
    'GST Payable (Output CGST)',
    'GST Payable (Output IGST)',
    'GST Payable (Output SGST)',
    '[ Payroll-006 ] Hold Salary Payable',
    '[ Payroll-005 ] Net Salary Payable',
  ],
  'Opening & Provisions' => [
    'Opening Balance Adjustments',
    'PANCHIKA SINGH LOAN',
    '[ Payroll-002 ] Payroll Tax Payable',
    'Provision for Income tax',
    '[ Payroll-001 ] Reimbursements Payable',
    '[ Payroll-003 ] Statutory Deductions Payable',
    'Tax Payable',
    'TDS Payable',
    'Unearned Revenue',
  ],
  'Income' => [
    'Discount',
    'General Income',
    'Interest Income',
    'Late Fee Income',
    'Other Charges',
    'Sales',
    'Sales garments',
    'Shipping Charge',
  ],
  'Expense' => [
    'Advertising And Marketing',
    'Automobile Expense',
    'Bad Debt',
    'Bank Fees and Charges',
    'Cash Discount',
    'Commission Exp-Tata',
    'Consultant Expense',
    'Contract Assets',
    'Courier & Transportation charges',
    'Credit Card Charges',
    'Depreciation And Amortisation',
    'Electricity expenses',
    'IT and Internet Expenses',
    'Janitorial Expense',
    'Lodging',
    'Meals and Entertainment',
    'Merchandise',
    'Office Supplies',
    'Other Expenses',
    'Postage',
    'Printing and Stationery',
    'Professional fees',
    'Purchase Discounts',
    'Raw Materials And Consumables',
    'Rent Expense',
    'Repairs and Maintenance',
    'Salaries and Employee Wages',
    'SUSPENSE A/C',
    'Tax Paid Expense',
    'Telephone Expense',
    'Travel Expense',
    'Uncategorized',
  ],
  'Cost of Goods Sold' => [
    'Cost of Goods Sold',
    'Job Costing',
    'Labor',
    'Materials',
    'Subcontractor',
  ],
  'Other' => [
    'New Account',
  ],
];

$typeValue = (string) old('type', $item['type'] ?? 'goods');
$hsnSacEnabled = (int) ($itemPreferences['hsn_sac_enabled'] ?? 1) === 1;
$taxPreferenceOptions = [
  'taxable' => 'Taxable',
  'non_taxable' => 'Non-Taxable',
  'out_of_scope' => 'Out of Scope',
  'non_gst_supply' => 'Non-GST Supply',
];
$legacyTaxPreference = (string) ($item['tax_preference'] ?? '');
if ($legacyTaxPreference === '') {
  $legacyTaxPreference = ! empty($item['is_taxable']) ? 'taxable' : 'non_taxable';
}
$taxPreferenceValue = (string) old('tax_preference', $legacyTaxPreference);
if (! array_key_exists($taxPreferenceValue, $taxPreferenceOptions)) {
  $taxPreferenceValue = 'taxable';
}
$taxRateIntraOptions = [
  '' => 'Select tax rate',
  '0' => 'GST0 [0%]',
  '5' => 'GST5 [5%]',
  '12' => 'GST12 [12%]',
  '18' => 'GST18 [18%]',
  '28' => 'GST28 [28%]',
];
$taxRateInterOptions = [
  '' => 'Select tax rate',
  '0' => 'IGST0 [0%]',
  '5' => 'IGST5 [5%]',
  '12' => 'IGST12 [12%]',
  '18' => 'IGST18 [18%]',
  '28' => 'IGST28 [28%]',
];
$normalizeTaxRateOption = static function ($value): string {
  if ($value === null || $value === '') {
    return '';
  }

  $numeric = is_numeric((string) $value) ? (float) $value : 0.0;
  return rtrim(rtrim(number_format($numeric, 2, '.', ''), '0'), '.');
};
$taxRateIntraValue = $normalizeTaxRateOption(old('tax_rate_intra', $item['tax_rate_intra'] ?? ''));
$taxRateInterValue = $normalizeTaxRateOption(old('tax_rate_inter', $item['tax_rate_inter'] ?? ''));
if ($taxRateIntraValue === '' && ! $isEdit) {
  $taxRateIntraValue = '18';
}
if ($taxRateInterValue === '' && ! $isEdit) {
  $taxRateInterValue = '18';
}
if ($taxRateIntraValue !== '' && ! array_key_exists($taxRateIntraValue, $taxRateIntraOptions)) {
  $taxRateIntraOptions[$taxRateIntraValue] = 'Custom ' . $taxRateIntraValue . '%';
}
if ($taxRateInterValue !== '' && ! array_key_exists($taxRateInterValue, $taxRateInterOptions)) {
  $taxRateInterOptions[$taxRateInterValue] = 'Custom ' . $taxRateInterValue . '%';
}

$salesEnabled = (int) old('sales_enabled', $item['sales_enabled'] ?? 1) === 1;
$purchaseEnabled = (int) old('purchase_enabled', $item['purchase_enabled'] ?? 1) === 1;
$trackInventory = (int) old('track_inventory', $item['track_inventory'] ?? 0) === 1;
$inventoryEnabled = (int) ($itemPreferences['inventory_enabled'] ?? 0) === 1;
$showAdvancedFields = $isEdit || $inventoryEnabled;
$trackInventoryLocked = ! empty($trackInventoryLocked);
$existingImagePath = (string) old('existing_image', $item['image_path'] ?? '');
$openingStockValue = (string) old('opening_stock', (string) ($item['opening_stock'] ?? '0'));
$openingStockRateValue = (string) old('opening_stock_rate', (string) ($item['opening_stock_rate'] ?? '0'));
$inventoryValuationMethod = (string) old(
  'inventory_valuation_method',
  (string) ($item['inventory_valuation_method'] ?? 'wac')
);
if (! array_key_exists($inventoryValuationMethod, $inventoryValuationMethods)) {
  $inventoryValuationMethod = array_key_first($inventoryValuationMethods);
}
?>

<div class="w-full space-y-3">
  <div class="flex items-center justify-between pb-2 border-b border-gray-200">
    <h1 class="text-[34px] leading-none font-medium text-gray-900"><?= $isEdit ? 'Edit Item' : 'New Item' ?></h1>
    <a href="<?= site_url('inventory/items') ?>" class="h-7 w-7 rounded-md text-gray-500 hover:text-red-600 hover:bg-gray-100 inline-flex items-center justify-center" title="Close">
      <i data-lucide="x" class="w-4 h-4"></i>
    </a>
  </div>

  <?php if (! $inventoryEnabled): ?>
    <div class="rounded-lg border border-blue-100 bg-blue-50 px-4 py-3 text-[13px] text-blue-900">
      <p class="font-semibold inline-flex items-center gap-2">
        <i data-lucide="info" class="w-4 h-4 text-blue-600"></i>
        Do you want to keep track of this item?
      </p>
      <p class="mt-1 pl-6 text-[13px] leading-5">
        <a href="<?= site_url('inventory/items/preferences') ?>" class="text-blue-700 underline">Enable Inventory</a>
        to view its stock based on the sales and purchase transactions you record for it.
        Go to <span class="font-semibold">Settings &gt; Preferences &gt; Items</span> and enable inventory.
      </p>
    </div>
  <?php endif; ?>

  <?php if (! empty($errors)): ?>
    <div class="rounded-md border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700">Please fix highlighted fields.</div>
  <?php endif; ?>

  <form action="<?= $action ?>" method="post" enctype="multipart/form-data" class="space-y-4">
    <?= csrf_field() ?>
    <input type="hidden" name="existing_image" value="<?= esc($existingImagePath) ?>">

    <section class="bg-white border border-gray-200 rounded-xl p-4">
      <div class="grid grid-cols-1 xl:grid-cols-12 gap-4">
        <div class="xl:col-span-8 space-y-3">
          <div>
            <label class="block text-[12px] font-medium text-red-600 mb-1">Name *</label>
            <input type="text" name="name" required value="<?= esc(old('name', $item['name'] ?? '')) ?>" class="w-full h-9 px-3 text-[13px] rounded-md border border-gray-300">
            <?php if (isset($errors['name'])): ?><p class="text-xs text-red-600 mt-1"><?= esc($errors['name']) ?></p><?php endif; ?>
          </div>

          <div>
            <label class="block text-[12px] font-medium text-gray-700 mb-1">Type</label>
            <div class="flex items-center gap-5 pt-1">
              <label class="inline-flex items-center gap-2 text-[13px]"><input type="radio" name="type" value="goods" <?= $typeValue === 'goods' ? 'checked' : '' ?>>Goods</label>
              <label class="inline-flex items-center gap-2 text-[13px]"><input type="radio" name="type" value="service" <?= $typeValue === 'service' ? 'checked' : '' ?>>Service</label>
            </div>
          </div>

          <div>
            <label class="block text-[12px] font-medium text-gray-700 mb-1">Unit</label>
            <?php $unitValue = old('unit', $item['unit'] ?? ''); ?>
            <select name="unit" class="w-full h-9 px-3 text-[13px] rounded-md border border-gray-300">
              <option value="">Select Unit</option>
              <?php foreach ($unitOptions as $unit): ?>
                <option value="<?= esc((string) $unit['value']) ?>" <?= $unitValue === (string) $unit['value'] ? 'selected' : '' ?>>
                  <?= esc((string) $unit['label']) ?>
                </option>
              <?php endforeach; ?>
            </select>
          </div>

          <?php if ($hsnSacEnabled): ?>
            <div>
              <label id="hsn_or_sac_label" class="block text-[12px] font-medium text-gray-700 mb-1"><?= $typeValue === 'service' ? 'SAC Code' : 'HSN Code' ?></label>
              <div class="relative">
                <input
                  type="text"
                  id="hsn_or_sac"
                  name="hsn_or_sac"
                  value="<?= esc(old('hsn_or_sac', $item['hsn_or_sac'] ?? '')) ?>"
                  class="w-full h-9 px-3 pr-8 text-[13px] rounded-md border border-gray-300"
                  inputmode="numeric"
                  pattern="[0-9]*"
                >
                <i data-lucide="search" class="w-3.5 h-3.5 text-blue-600 absolute right-2 top-1/2 -translate-y-1/2 pointer-events-none"></i>
              </div>
              <?php if (isset($errors['hsn_or_sac'])): ?><p class="text-xs text-red-600 mt-1"><?= esc($errors['hsn_or_sac']) ?></p><?php endif; ?>
            </div>
          <?php else: ?>
            <input type="hidden" name="hsn_or_sac" value="<?= esc(old('hsn_or_sac', $item['hsn_or_sac'] ?? '')) ?>">
          <?php endif; ?>

          <div>
            <label class="block text-[12px] font-medium text-red-600 mb-1">Tax Preference *</label>
            <select name="tax_preference" id="tax_preference" class="w-full h-9 px-3 text-[13px] rounded-md border border-gray-300">
              <?php foreach ($taxPreferenceOptions as $key => $label): ?>
                <option value="<?= esc($key) ?>" <?= $taxPreferenceValue === $key ? 'selected' : '' ?>><?= esc($label) ?></option>
              <?php endforeach; ?>
            </select>
            <?php if (isset($errors['tax_preference'])): ?><p class="text-xs text-red-600 mt-1"><?= esc($errors['tax_preference']) ?></p><?php endif; ?>
          </div>

          <div>
            <label class="block text-[12px] font-medium text-gray-700 mb-1">SKU</label>
            <input type="text" name="sku" value="<?= esc(old('sku', $item['sku'] ?? '')) ?>" class="w-full h-9 px-3 text-[13px] rounded-md border border-gray-300">
          </div>
        </div>

        <div class="xl:col-span-4">
          <label class="block text-[12px] font-medium text-gray-700 mb-1">Item Image</label>
          <div class="h-44 w-full border border-dashed border-gray-300 rounded-lg bg-gray-50 grid place-items-center text-center text-xs text-gray-500 px-3 overflow-hidden">
            <?php if ($existingImagePath !== ''): ?>
              <img id="item_image_preview" src="<?= base_url($existingImagePath) ?>" alt="Item image" class="h-full w-full object-cover">
            <?php else: ?>
              <img id="item_image_preview" src="" alt="Item image preview" class="hidden h-full w-full object-cover">
              <span id="item_image_placeholder">Browse image</span>
            <?php endif; ?>
          </div>
          <div class="mt-2 space-y-2">
            <input type="file" id="item_image" name="item_image" accept=".jpg,.jpeg,.png,.webp,.gif" class="block w-full text-xs text-gray-600">
            <?php if ($existingImagePath !== ''): ?>
              <label class="inline-flex items-center gap-2 text-xs text-gray-700">
                <input type="checkbox" name="remove_image" value="1">
                Remove current image
              </label>
            <?php endif; ?>
            <p class="text-[11px] text-gray-500">Accepted: JPG, PNG, WEBP, GIF. Max size: 2 MB.</p>
            <?php if (isset($errors['item_image'])): ?><p class="text-xs text-red-600"><?= esc($errors['item_image']) ?></p><?php endif; ?>
          </div>
        </div>
      </div>
    </section>

    <div class="grid grid-cols-1 xl:grid-cols-2 gap-4">
      <section class="bg-white border border-gray-200 rounded-xl p-4">
        <label class="inline-flex items-center gap-2 text-[14px] font-medium text-gray-800 mb-3">
          <input type="checkbox" name="sales_enabled" id="sales_enabled" value="1" <?= $salesEnabled ? 'checked' : '' ?>> Sales Information
        </label>
        <div id="sales_block" class="grid grid-cols-1 md:grid-cols-2 gap-3">
          <div>
            <label class="block text-[12px] font-medium text-red-600 mb-1">Selling Price *</label>
            <input type="number" step="0.01" name="sales_rate" value="<?= esc(old('sales_rate', $item['sales_rate'] ?? '0')) ?>" class="w-full h-9 px-3 text-[13px] rounded-md border border-gray-300">
            <?php if (isset($errors['sales_rate'])): ?><p class="text-xs text-red-600 mt-1"><?= esc($errors['sales_rate']) ?></p><?php endif; ?>
          </div>
          <?php $salesAccountValue = old('sales_account', $item['sales_account'] ?? 'Sales'); ?>
          <div>
            <label class="block text-[12px] font-medium text-red-600 mb-1">Account *</label>
            <select name="sales_account" class="w-full h-9 px-3 text-[13px] rounded-md border border-gray-300">
              <?php foreach ($accountOptions as $groupLabel => $accounts): ?>
                <optgroup label="<?= esc($groupLabel) ?>">
                  <?php foreach ($accounts as $account): ?>
                    <option value="<?= esc($account) ?>" <?= $salesAccountValue === $account ? 'selected' : '' ?>><?= esc($account) ?></option>
                  <?php endforeach; ?>
                </optgroup>
              <?php endforeach; ?>
            </select>
            <?php if (isset($errors['sales_account'])): ?><p class="text-xs text-red-600 mt-1"><?= esc($errors['sales_account']) ?></p><?php endif; ?>
          </div>
          <div class="md:col-span-2">
            <label class="block text-[12px] font-medium text-gray-700 mb-1">Description</label>
            <textarea name="sales_description" rows="2" class="w-full px-3 py-2 text-[13px] rounded-md border border-gray-300"><?= esc(old('sales_description', $item['sales_description'] ?? '')) ?></textarea>
          </div>
        </div>
      </section>

      <section class="bg-white border border-gray-200 rounded-xl p-4">
        <label class="inline-flex items-center gap-2 text-[14px] font-medium text-gray-800 mb-3">
          <input type="checkbox" name="purchase_enabled" id="purchase_enabled" value="1" <?= $purchaseEnabled ? 'checked' : '' ?>> Purchase Information
        </label>
        <div id="purchase_block" class="grid grid-cols-1 md:grid-cols-2 gap-3">
          <div>
            <label class="block text-[12px] font-medium text-red-600 mb-1">Cost Price *</label>
            <input type="number" step="0.01" name="purchase_rate" value="<?= esc(old('purchase_rate', $item['purchase_rate'] ?? '0')) ?>" class="w-full h-9 px-3 text-[13px] rounded-md border border-gray-300">
            <?php if (isset($errors['purchase_rate'])): ?><p class="text-xs text-red-600 mt-1"><?= esc($errors['purchase_rate']) ?></p><?php endif; ?>
          </div>
          <?php $purchaseAccountValue = old('purchase_account', $item['purchase_account'] ?? 'Cost of Goods Sold'); ?>
          <div>
            <label class="block text-[12px] font-medium text-red-600 mb-1">Account *</label>
            <select name="purchase_account" class="w-full h-9 px-3 text-[13px] rounded-md border border-gray-300">
              <?php foreach ($accountOptions as $groupLabel => $accounts): ?>
                <optgroup label="<?= esc($groupLabel) ?>">
                  <?php foreach ($accounts as $account): ?>
                    <option value="<?= esc($account) ?>" <?= $purchaseAccountValue === $account ? 'selected' : '' ?>><?= esc($account) ?></option>
                  <?php endforeach; ?>
                </optgroup>
              <?php endforeach; ?>
            </select>
            <?php if (isset($errors['purchase_account'])): ?><p class="text-xs text-red-600 mt-1"><?= esc($errors['purchase_account']) ?></p><?php endif; ?>
          </div>
          <div>
            <label class="block text-[12px] font-medium text-gray-700 mb-1">Preferred Vendor</label>
            <input type="text" name="preferred_vendor" value="<?= esc(old('preferred_vendor', $item['preferred_vendor'] ?? '')) ?>" class="w-full h-9 px-3 text-[13px] rounded-md border border-gray-300" placeholder="Preferred Vendor">
          </div>
          <div class="md:col-span-2">
            <label class="block text-[12px] font-medium text-gray-700 mb-1">Description</label>
            <textarea name="purchase_description" rows="2" class="w-full px-3 py-2 text-[13px] rounded-md border border-gray-300"><?= esc(old('purchase_description', $item['purchase_description'] ?? '')) ?></textarea>
          </div>
        </div>
      </section>
    </div>

    <section id="default_tax_rates_section" class="bg-white border border-gray-200 rounded-xl p-4">
      <div class="flex items-center justify-between mb-3">
        <h2 class="text-base font-semibold text-gray-900">Default Tax Rates</h2>
        <button type="button" id="default_tax_edit_btn" class="text-sm text-blue-700 hover:text-blue-800 inline-flex items-center gap-1">
          <i data-lucide="pencil" class="w-3.5 h-3.5"></i>
          Edit
        </button>
      </div>
      <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
        <div>
          <label class="block text-xs font-medium text-gray-700 mb-1">Intra State Tax Rate</label>
          <select id="tax_rate_intra_select" name="tax_rate_intra" class="w-full h-9 px-3 text-[13px] rounded-md border border-gray-300">
            <?php foreach ($taxRateIntraOptions as $value => $label): ?>
              <option value="<?= esc($value) ?>" <?= $taxRateIntraValue === (string) $value ? 'selected' : '' ?>><?= esc($label) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div>
          <label class="block text-xs font-medium text-gray-700 mb-1">Inter State Tax Rate</label>
          <select id="tax_rate_inter_select" name="tax_rate_inter" class="w-full h-9 px-3 text-[13px] rounded-md border border-gray-300">
            <?php foreach ($taxRateInterOptions as $value => $label): ?>
              <option value="<?= esc($value) ?>" <?= $taxRateInterValue === (string) $value ? 'selected' : '' ?>><?= esc($label) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
      </div>
    </section>

    <?php if ($showAdvancedFields): ?>

      <section class="bg-white border border-gray-200 rounded-xl p-4">
        <label class="inline-flex items-center gap-2 text-sm font-medium text-gray-800 mb-1">
          <input
            type="checkbox"
            name="track_inventory"
            id="track_inventory"
            value="1"
            data-locked="<?= $trackInventoryLocked ? '1' : '0' ?>"
            data-initial="<?= $trackInventory ? '1' : '0' ?>"
            <?= $trackInventory ? 'checked' : '' ?>
          >
          Track Inventory for this item
        </label>
        <?php if ($trackInventoryLocked): ?>
          <p class="text-xs text-amber-700 mb-4">You cannot enable/disable inventory tracking once you've created transactions for this item.</p>
        <?php endif; ?>
        <?php if (isset($errors['track_inventory'])): ?><p class="text-xs text-red-600 mb-3"><?= esc($errors['track_inventory']) ?></p><?php endif; ?>
        <div id="inventory_block" class="grid grid-cols-1 md:grid-cols-2 gap-4">
          <div>
            <label class="block text-xs font-medium text-red-600 mb-1">Inventory Account*</label>
            <?php $inventoryAccount = old('inventory_account', $item['inventory_account'] ?? 'inventory_asset'); ?>
            <select name="inventory_account" id="inventory_account" class="w-full h-10 px-3 text-sm rounded-md border border-gray-300">
              <?php foreach ($inventoryAccounts as $account): ?>
                <option value="<?= esc($account) ?>" <?= $inventoryAccount === $account ? 'selected' : '' ?>><?= esc(ucwords(str_replace('_', ' ', $account))) ?></option>
              <?php endforeach; ?>
            </select>
            <?php if (isset($errors['inventory_account'])): ?><p class="text-xs text-red-600 mt-1"><?= esc($errors['inventory_account']) ?></p><?php endif; ?>
          </div>
          <div>
            <label class="block text-xs font-medium text-red-600 mb-1">Inventory Valuation Method*</label>
            <select id="inventory_valuation_method" name="inventory_valuation_method" class="w-full h-10 px-3 text-sm rounded-md border border-gray-300 text-gray-700">
              <?php foreach ($inventoryValuationMethods as $value => $label): ?>
                <option value="<?= esc((string) $value) ?>" <?= $inventoryValuationMethod === (string) $value ? 'selected' : '' ?>><?= esc((string) $label) ?></option>
              <?php endforeach; ?>
            </select>
            <?php if (isset($errors['inventory_valuation_method'])): ?><p class="text-xs text-red-600 mt-1"><?= esc($errors['inventory_valuation_method']) ?></p><?php endif; ?>
          </div>
          <?php if (! $isEdit): ?>
            <div>
              <label class="block text-xs font-medium text-gray-700 mb-1">Opening Stock</label>
              <input type="number" name="opening_stock" value="<?= esc($openingStockValue) ?>" class="w-full h-10 px-3 text-sm rounded-md border border-gray-300">
            </div>
            <div>
              <label class="block text-xs font-medium text-gray-700 mb-1">Opening Stock Rate / Unit</label>
              <input type="number" step="0.01" name="opening_stock_rate" value="<?= esc($openingStockRateValue) ?>" class="w-full h-10 px-3 text-sm rounded-md border border-gray-300">
            </div>
            <div>
              <label class="block text-xs font-medium text-gray-700 mb-1">Reorder Point</label>
              <input type="number" name="reorder_point" value="<?= esc(old('reorder_point', $item['reorder_point'] ?? '')) ?>" class="w-full h-10 px-3 text-sm rounded-md border border-gray-300">
            </div>
          <?php endif; ?>
        </div>
      </section>

      <section class="bg-white border border-gray-200 rounded-xl p-4">
        <label class="block text-xs font-medium text-gray-700 mb-1">Associate Tags</label>
        <input list="tag_list" name="reporting_tags" value="<?= esc(old('reporting_tags', $item['reporting_tags'] ?? '')) ?>" placeholder="example: retail, imported" class="w-full h-10 px-3 text-sm rounded-md border border-gray-300">
        <datalist id="tag_list">
          <?php foreach ($tagSuggestions as $tag): ?>
            <option value="<?= esc($tag) ?>"></option>
          <?php endforeach; ?>
        </datalist>
      </section>
    <?php else: ?>
      <input type="hidden" name="track_inventory" value="<?= $trackInventory ? '1' : '0' ?>">
      <input type="hidden" name="inventory_account" value="<?= esc(old('inventory_account', $item['inventory_account'] ?? 'inventory_asset')) ?>">
      <input type="hidden" name="opening_stock" value="<?= esc(old('opening_stock', $item['opening_stock'] ?? '0')) ?>">
      <input type="hidden" name="opening_stock_rate" value="<?= esc(old('opening_stock_rate', $item['opening_stock_rate'] ?? '0')) ?>">
      <input type="hidden" name="reorder_point" value="<?= esc(old('reorder_point', $item['reorder_point'] ?? '')) ?>">
      <input type="hidden" name="reporting_tags" value="<?= esc(old('reporting_tags', $item['reporting_tags'] ?? '')) ?>">
      <input type="hidden" name="inventory_valuation_method" value="<?= esc($inventoryValuationMethod) ?>">
    <?php endif; ?>

    <div class="bg-white border border-gray-200 rounded-xl px-4 py-3 flex items-center justify-start gap-2">
      <button type="submit" class="h-10 px-5 text-sm rounded-md bg-blue-600 text-white hover:bg-blue-700"><?= $isEdit ? 'Update Item' : 'Save Item' ?></button>
      <a href="<?= site_url('inventory/items') ?>" class="h-10 px-4 text-sm rounded-md border border-gray-300 text-gray-700 hover:bg-gray-50 inline-flex items-center">Cancel</a>
    </div>
  </form>
</div>

<div id="track_inventory_lock_modal" class="hidden fixed inset-0 z-50">
  <div class="absolute inset-0 bg-black/45"></div>
  <div class="relative h-full w-full flex items-center justify-center p-4">
    <div class="w-full max-w-lg bg-white rounded-xl border border-gray-200 shadow-xl overflow-hidden">
      <div class="px-4 py-3 border-b border-gray-200 flex items-center justify-between">
        <h3 class="text-lg font-medium text-gray-900">Track Inventory for this item</h3>
        <button type="button" id="track_inventory_lock_close" class="h-7 w-7 rounded-md text-gray-400 hover:text-red-600 hover:bg-gray-100 inline-flex items-center justify-center">
          <i data-lucide="x" class="w-4 h-4"></i>
        </button>
      </div>
      <div class="px-4 py-4 text-sm text-gray-700">
        You cannot enable/disable inventory tracking once you've created transactions for this item.
      </div>
      <div class="px-4 py-3 border-t border-gray-200 flex items-center justify-end">
        <button type="button" id="track_inventory_lock_ok" class="h-9 px-4 text-sm rounded-md bg-blue-600 text-white hover:bg-blue-700">OK</button>
      </div>
    </div>
  </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
  const toggle = (checkboxId, blockId) => {
    const cb = document.getElementById(checkboxId);
    const block = document.getElementById(blockId);
    if (!cb || !block) {
      return;
    }
    const apply = () => { block.style.display = cb.checked ? '' : 'none'; };
    cb.addEventListener('change', apply);
    apply();
  };

  toggle('sales_enabled', 'sales_block');
  toggle('purchase_enabled', 'purchase_block');
  toggle('track_inventory', 'inventory_block');

  const typeInputs = Array.from(document.querySelectorAll('input[name="type"]'));
  const hsnOrSacLabel = document.getElementById('hsn_or_sac_label');
  const applyHsnOrSacLabel = () => {
    if (!hsnOrSacLabel) {
      return;
    }
    const selectedType = typeInputs.find((input) => input.checked)?.value || 'goods';
    hsnOrSacLabel.textContent = selectedType === 'service' ? 'SAC Code' : 'HSN Code';
  };
  typeInputs.forEach((input) => input.addEventListener('change', applyHsnOrSacLabel));
  applyHsnOrSacLabel();

  const taxPreferenceSelect = document.getElementById('tax_preference');
  const defaultTaxRatesSection = document.getElementById('default_tax_rates_section');
  const taxRateIntraSelect = document.getElementById('tax_rate_intra_select');
  const taxRateInterSelect = document.getElementById('tax_rate_inter_select');
  const defaultTaxEditButton = document.getElementById('default_tax_edit_btn');
  let taxRatesEditable = false;
  const setSelectLockedState = (selectElement, locked) => {
    if (!selectElement) {
      return;
    }

    selectElement.classList.toggle('bg-gray-50', locked);
    selectElement.classList.toggle('text-gray-500', locked);
    selectElement.style.pointerEvents = locked ? 'none' : '';
    selectElement.tabIndex = locked ? -1 : 0;
  };
  const setTaxRateInputState = () => {
    const isTaxable = taxPreferenceSelect?.value === 'taxable';

    if (defaultTaxRatesSection) {
      defaultTaxRatesSection.style.display = isTaxable ? '' : 'none';
    }

    if (defaultTaxEditButton) {
      defaultTaxEditButton.disabled = !isTaxable;
      defaultTaxEditButton.classList.toggle('opacity-40', !isTaxable);
      defaultTaxEditButton.classList.toggle('cursor-not-allowed', !isTaxable);
    }

    const lockInputs = !isTaxable || !taxRatesEditable;
    setSelectLockedState(taxRateIntraSelect, lockInputs);
    setSelectLockedState(taxRateInterSelect, lockInputs);
  };
  taxPreferenceSelect?.addEventListener('change', function () {
    if (taxPreferenceSelect.value !== 'taxable') {
      taxRatesEditable = false;
    }
    setTaxRateInputState();
  });
  defaultTaxEditButton?.addEventListener('click', function () {
    if (taxPreferenceSelect?.value !== 'taxable') {
      return;
    }
    taxRatesEditable = !taxRatesEditable;
    setTaxRateInputState();
  });
  setTaxRateInputState();

  const trackInventoryToggle = document.getElementById('track_inventory');
  const inventoryAccountInput = document.getElementById('inventory_account');
  const inventoryValuationInput = document.getElementById('inventory_valuation_method');
  const applyInventoryRequired = () => {
    const required = !!trackInventoryToggle?.checked;
    if (inventoryAccountInput) {
      inventoryAccountInput.required = required;
    }
    if (inventoryValuationInput) {
      inventoryValuationInput.required = required;
    }
  };
  trackInventoryToggle?.addEventListener('change', applyInventoryRequired);
  applyInventoryRequired();

  const trackInventoryCheckbox = document.getElementById('track_inventory');
  const trackInventoryLockModal = document.getElementById('track_inventory_lock_modal');
  const showTrackInventoryLockModal = () => trackInventoryLockModal?.classList.remove('hidden');
  const hideTrackInventoryLockModal = () => trackInventoryLockModal?.classList.add('hidden');
  document.getElementById('track_inventory_lock_close')?.addEventListener('click', hideTrackInventoryLockModal);
  document.getElementById('track_inventory_lock_ok')?.addEventListener('click', hideTrackInventoryLockModal);

  if (trackInventoryCheckbox?.dataset.locked === '1') {
    trackInventoryCheckbox.addEventListener('change', function () {
      const initialState = trackInventoryCheckbox.dataset.initial === '1';
      if (trackInventoryCheckbox.checked !== initialState) {
        trackInventoryCheckbox.checked = initialState;
        showTrackInventoryLockModal();
      }
    });
  }

  const fileInput = document.getElementById('item_image');
  const preview = document.getElementById('item_image_preview');
  const placeholder = document.getElementById('item_image_placeholder');
  fileInput?.addEventListener('change', function () {
    const file = fileInput.files && fileInput.files[0] ? fileInput.files[0] : null;
    if (!file || !preview) {
      return;
    }
    const reader = new FileReader();
    reader.onload = function (event) {
      preview.src = event.target?.result || '';
      preview.classList.remove('hidden');
      placeholder?.classList.add('hidden');
    };
    reader.readAsDataURL(file);
  });
});
</script>
