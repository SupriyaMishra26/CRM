<?= $this->extend('layouts/main') ?>
<?= $this->section('content') ?>

<?php
$step = $step ?? 'upload';
$importMode = $importMode ?? 'skip';
$uniqueField = $uniqueField ?? 'sku';
$fileDelimiter = $fileDelimiter ?? 'comma';
$fileEncoding = $fileEncoding ?? 'utf-8';
$decimalFormat = (string) ($decimalFormat ?? '1234567.89');
$selectedFileName = trim((string) ($selectedFileName ?? ''));
$previewSummary = (array) ($previewSummary ?? []);
$previewRows = is_array($previewRows ?? null) ? $previewRows : [];
$unmappedFieldKeys = is_array($unmappedFieldKeys ?? null) ? $unmappedFieldKeys : [];
$systemFields = is_array($systemFields ?? null) ? $systemFields : [];
$saveMappingTemplate = ! empty($saveMappingTemplate) ? 1 : 0;

$isUploadStep = $step === 'upload';
$isMapStep = $step === 'map';
$isPreviewStep = $step === 'preview';
?>

<div class="max-w-5xl mx-auto">
  <div class="bg-white border border-gray-200 rounded-xl shadow-sm overflow-hidden">
    <div class="px-6 py-4 border-b border-gray-200 text-center">
      <h1 class="text-xl font-semibold text-gray-900">Items - Select File</h1>
      <div class="mt-4 flex items-center justify-center gap-6 text-sm">
        <div class="inline-flex items-center gap-2 <?= $isUploadStep ? 'text-blue-700' : 'text-gray-400' ?>">
          <span class="h-6 w-6 rounded-full inline-flex items-center justify-center text-xs <?= $isUploadStep ? 'bg-blue-600 text-white' : 'border border-gray-300' ?>">1</span>
          <span class="font-medium">Configure</span>
        </div>
        <div class="w-14 h-px bg-gray-200"></div>
        <div class="inline-flex items-center gap-2 <?= $isMapStep ? 'text-blue-700' : 'text-gray-400' ?>">
          <span class="h-6 w-6 rounded-full inline-flex items-center justify-center text-xs <?= $isMapStep ? 'bg-blue-600 text-white' : 'border border-gray-300' ?>">2</span>
          <span class="font-medium">Map Fields</span>
        </div>
        <div class="w-14 h-px bg-gray-200"></div>
        <div class="inline-flex items-center gap-2 <?= $isPreviewStep ? 'text-blue-700' : 'text-gray-400' ?>">
          <span class="h-6 w-6 rounded-full inline-flex items-center justify-center text-xs <?= $isPreviewStep ? 'bg-blue-600 text-white' : 'border border-gray-300' ?>">3</span>
          <span class="font-medium">Preview</span>
        </div>
      </div>
    </div>

    <div class="px-6 py-5 space-y-5">
      <?php if (session('import_error') || ! empty($import_error ?? '')): ?>
        <div class="rounded-md border border-red-200 bg-red-50 px-3 py-2 text-xs text-red-700"><?= esc($import_error ?? session('import_error')) ?></div>
      <?php endif; ?>
      <?php if (session('import_success')): ?>
        <div class="rounded-md border border-emerald-200 bg-emerald-50 px-3 py-2 text-xs text-emerald-700"><?= esc(session('import_success')) ?></div>
      <?php endif; ?>
      <?php $importErrors = session('import_errors') ?? []; ?>
      <?php if (! empty($importErrors)): ?>
        <div class="rounded-md border border-amber-200 bg-amber-50 px-3 py-2 text-xs text-amber-800 space-y-1">
          <?php foreach ($importErrors as $err): ?><div><?= esc($err) ?></div><?php endforeach; ?>
        </div>
      <?php endif; ?>

      <?php if ($isUploadStep): ?>
        <form action="<?= site_url('inventory/items/import') ?>" method="post" enctype="multipart/form-data" class="space-y-5" id="items_import_form">
          <?= csrf_field() ?>
          <input type="hidden" name="step" value="preview">
          <input type="hidden" name="decimal_format" value="<?= esc($decimalFormat) ?>">

          <div id="import_drop_area" class="rounded-lg border border-dashed border-gray-300 min-h-[220px] grid place-items-center text-center p-5 bg-gray-50/40">
            <div class="space-y-3">
              <div class="mx-auto h-14 w-14 rounded-full bg-white border border-gray-200 grid place-items-center text-gray-400">
                <i data-lucide="download" class="w-6 h-6"></i>
              </div>
              <p class="text-xl text-gray-800">Drag and drop file to import</p>

              <div>
                <input type="file" id="csv_file" name="csv_file" accept=".csv,.tsv,.txt,.xls" required class="hidden">
                <button type="button" id="choose_file_btn" class="h-10 px-4 rounded-md bg-blue-600 text-white text-sm hover:bg-blue-700 inline-flex items-center gap-1">
                  Choose File
                  <i data-lucide="chevron-down" class="w-4 h-4"></i>
                </button>
              </div>

              <p id="selected_file_name" class="text-xs text-gray-500">Maximum File Size: 25 MB • File Format: CSV or TSV or XLS</p>
            </div>
          </div>

          <p class="text-sm text-gray-600">
            Download a
            <a href="<?= site_url('inventory/items/import/sample') ?>" class="text-blue-600 hover:underline">sample file</a>
            and compare it to your import file.
          </p>

          <div class="grid grid-cols-1 md:grid-cols-[170px,1fr] gap-4">
            <div class="text-sm font-medium text-red-600 pt-1">Duplicate Handling: *</div>
            <div class="space-y-3">
              <label class="block rounded-md border border-gray-200 p-3 cursor-pointer hover:bg-gray-50">
                <div class="inline-flex items-center gap-2 text-sm text-gray-900">
                  <input type="radio" name="import_mode" value="skip" <?= $importMode === 'skip' ? 'checked' : '' ?>>
                  Skip Duplicates
                </div>
                <p class="text-xs text-gray-500 mt-1">Retains existing items and ignores duplicates in the import file.</p>
              </label>

              <label class="block rounded-md border border-gray-200 p-3 cursor-pointer hover:bg-gray-50">
                <div class="inline-flex items-center gap-2 text-sm text-gray-900">
                  <input type="radio" name="import_mode" value="overwrite" <?= $importMode === 'overwrite' ? 'checked' : '' ?>>
                  Overwrite items
                </div>
                <p class="text-xs text-gray-500 mt-1">Imports duplicate rows and overwrites matching existing items.</p>
              </label>

              <div id="unique_field_block" class="<?= $importMode === 'overwrite' ? '' : 'hidden' ?>">
                <label class="block text-xs font-medium text-gray-600 mb-1">Unique Field (for overwrite)</label>
                <select name="unique_field" class="w-full md:w-72 h-9 px-3 text-sm rounded-md border border-gray-300">
                  <option value="sku" <?= $uniqueField === 'sku' ? 'selected' : '' ?>>SKU</option>
                  <option value="name" <?= $uniqueField === 'name' ? 'selected' : '' ?>>Item Name</option>
                </select>
              </div>
            </div>
          </div>

          <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            <div>
              <label class="block text-sm font-medium text-gray-700 mb-1">Character Encoding</label>
              <select name="file_encoding" class="w-full h-10 px-3 text-sm rounded-md border border-gray-300">
                <option value="utf-8" <?= $fileEncoding === 'utf-8' ? 'selected' : '' ?>>UTF-8 (Unicode)</option>
                <option value="iso-8859-1" <?= $fileEncoding === 'iso-8859-1' ? 'selected' : '' ?>>ISO-8859-1</option>
                <option value="windows-1252" <?= $fileEncoding === 'windows-1252' ? 'selected' : '' ?>>Windows-1252</option>
              </select>
            </div>
            <div>
              <label class="block text-sm font-medium text-gray-700 mb-1">Field Delimiter</label>
              <select name="file_delimiter" class="w-full h-10 px-3 text-sm rounded-md border border-gray-300">
                <option value="comma" <?= $fileDelimiter === 'comma' ? 'selected' : '' ?>>Comma (,)</option>
                <option value="tab" <?= $fileDelimiter === 'tab' ? 'selected' : '' ?>>Tab</option>
                <option value="semicolon" <?= $fileDelimiter === 'semicolon' ? 'selected' : '' ?>>Semicolon (;)</option>
              </select>
            </div>
          </div>

          <div class="rounded-lg bg-gray-50 border border-gray-200 p-4">
            <p class="text-sm font-semibold text-gray-800 mb-2">Page Tips</p>
            <ul class="list-disc ml-5 text-xs text-gray-600 space-y-1">
              <li>Import data using the sample format.</li>
              <li>Ensure header row matches expected fields for easier mapping.</li>
              <li>You can save your mapping selections for future imports.</li>
            </ul>
          </div>

          <div class="pt-3 border-t border-gray-200 flex items-center justify-between">
            <button type="submit" class="h-9 px-4 text-sm rounded-md bg-blue-600 text-white hover:bg-blue-700 inline-flex items-center gap-1">
              Next
              <i data-lucide="chevron-right" class="w-4 h-4"></i>
            </button>
            <a href="<?= site_url('inventory/items') ?>" class="h-9 px-4 text-sm rounded-md border border-gray-300 text-gray-700 hover:bg-gray-50 inline-flex items-center">Cancel</a>
          </div>
        </form>
      <?php endif; ?>

      <?php if ($isMapStep): ?>
        <?php
        $fieldMapping = (array) ($fieldMapping ?? []);
        $itemFieldRows = [
          ['key' => 'name', 'label' => 'Item Name', 'required' => true],
          ['key' => 'sku', 'label' => 'SKU'],
          ['key' => 'description', 'label' => 'Description'],
          ['key' => 'sales_rate', 'label' => 'Rate'],
          ['key' => 'status', 'label' => 'Status'],
          ['key' => 'product_type', 'label' => 'Product Type'],
          ['key' => 'sales_account', 'label' => 'Account'],
          ['key' => 'unit', 'label' => 'Usage unit'],
          ['key' => 'purchase_description', 'label' => 'Purchase Description'],
          ['key' => 'purchase_rate', 'label' => 'Purchase Rate'],
          ['key' => 'item_type', 'label' => 'Item Type'],
          ['key' => 'sales_enabled', 'label' => 'Sellable'],
          ['key' => 'purchase_enabled', 'label' => 'Purchasable'],
          ['key' => 'track_inventory', 'label' => 'Track Inventory'],
          ['key' => 'purchase_account', 'label' => 'Purchase Account'],
          ['key' => 'inventory_account', 'label' => 'Inventory Account'],
          ['key' => 'inventory_valuation_method', 'label' => 'Inventory Valuation Method'],
          ['key' => 'reorder_point', 'label' => 'Reorder Point'],
          ['key' => 'preferred_vendor', 'label' => 'Vendor'],
          ['key' => 'opening_stock', 'label' => 'Initial Stock'],
          ['key' => 'opening_stock_rate', 'label' => 'Initial Stock Rate'],
        ];
        $taxFieldRows = [
          ['key' => 'tax_name', 'label' => 'Tax Name'],
          ['key' => 'tax_type', 'label' => 'Tax Type'],
          ['key' => 'tax_percentage', 'label' => 'Tax Percentage'],
        ];
        ?>
        <form action="<?= site_url('inventory/items/import') ?>" method="post" class="space-y-4">
          <?= csrf_field() ?>
          <input type="hidden" name="step" value="preview_mapped">
          <input type="hidden" name="import_token" value="<?= esc($token ?? '') ?>">
          <input type="hidden" name="decimal_format" id="items_import_decimal_format" value="<?= esc($decimalFormat) ?>">
          <?php if ($importMode !== 'overwrite'): ?>
            <input type="hidden" name="unique_field" value="<?= esc((string) ($uniqueField ?? 'sku')) ?>">
          <?php endif; ?>

          <div class="text-sm text-gray-700">
            <span class="font-medium">Your Selected File :</span>
            <span class="font-semibold text-gray-900"><?= esc($selectedFileName !== '' ? $selectedFileName : 'items.csv') ?></span>
          </div>

          <div class="rounded-md border border-blue-100 bg-blue-50 px-3 py-2 text-xs text-blue-800">
            The best match to each field on the selected file have been auto-selected.
          </div>

          <div class="rounded-lg border border-gray-200 bg-gray-50 px-4 py-3">
            <div class="flex items-center justify-between">
              <div class="text-sm font-semibold text-gray-800">Default Data Formats</div>
              <button type="button" id="items_import_decimal_edit_btn" class="text-xs text-blue-600 hover:underline inline-flex items-center gap-1">
                <i data-lucide="pencil" class="w-3 h-3"></i>
                Edit
              </button>
            </div>
            <div class="mt-3">
              <div class="text-[11px] uppercase tracking-wide text-gray-500">Decimal Format</div>
              <div id="items_import_decimal_label" class="text-sm font-medium text-gray-900"><?= esc($decimalFormat) ?></div>
            </div>
          </div>

          <div class="bg-white rounded-lg border border-gray-200 p-4 space-y-3">
            <div class="flex items-center justify-between gap-3">
              <h2 class="text-base font-semibold text-gray-900">Item Details</h2>
              <label class="inline-flex items-center gap-2 text-xs text-gray-600"><input type="checkbox" name="save_mapping_template" value="1">Save these selections for use during future imports.</label>
            </div>

            <?php if ($importMode === 'overwrite'): ?>
              <div class="rounded-md border border-amber-200 bg-amber-50 px-3 py-2 space-y-2">
                <p class="text-xs text-amber-900">Choose the field based on which duplicates have to be overwritten.</p>
                <div class="max-w-xs">
                  <select name="unique_field" class="w-full h-8 px-2 text-xs rounded-md border border-amber-300 bg-white">
                    <option value="name" <?= ($uniqueField ?? 'sku') === 'name' ? 'selected' : '' ?>>Item Name</option>
                    <option value="sku" <?= ($uniqueField ?? 'sku') === 'sku' ? 'selected' : '' ?>>SKU</option>
                  </select>
                </div>
              </div>
            <?php endif; ?>

            <div class="overflow-x-auto border border-gray-200 rounded-lg">
              <table class="min-w-full text-xs">
                <thead class="bg-gray-50 text-gray-500">
                  <tr>
                    <th class="px-3 py-2 text-left">System Field</th>
                    <th class="px-3 py-2 text-left">Imported File Headers</th>
                  </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                  <?php foreach ($itemFieldRows as $row): ?>
                    <tr>
                      <td class="px-3 py-2 text-gray-700"><?= esc($row['label']) ?><?= ! empty($row['required']) ? ' <span class="text-red-500">*</span>' : '' ?></td>
                      <td class="px-3 py-2">
                        <select name="field_mapping[<?= esc($row['key']) ?>]" class="w-full md:w-80 h-8 px-2 text-xs rounded-md border border-gray-300">
                          <option value="">Select</option>
                          <?php foreach (($headers ?? []) as $idx => $header): ?>
                            <option value="<?= (int) $idx ?>" <?= (string) (($fieldMapping[$row['key']] ?? '') === (string) $idx ? 'selected' : '') ?>><?= esc((string) $header) ?></option>
                          <?php endforeach; ?>
                        </select>
                      </td>
                    </tr>
                  <?php endforeach; ?>
                </tbody>
              </table>
            </div>
          </div>

          <div class="bg-white rounded-lg border border-gray-200 p-4 space-y-3">
            <h2 class="text-base font-semibold text-gray-900">Tax Details</h2>
            <div class="overflow-x-auto border border-gray-200 rounded-lg">
              <table class="min-w-full text-xs">
                <thead class="bg-gray-50 text-gray-500">
                  <tr>
                    <th class="px-3 py-2 text-left">System Field</th>
                    <th class="px-3 py-2 text-left">Imported File Headers</th>
                  </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                  <?php foreach ($taxFieldRows as $row): ?>
                    <tr>
                      <td class="px-3 py-2 text-gray-700"><?= esc($row['label']) ?></td>
                      <td class="px-3 py-2">
                        <select name="field_mapping[<?= esc($row['key']) ?>]" class="w-full md:w-80 h-8 px-2 text-xs rounded-md border border-gray-300">
                          <option value="">Select</option>
                          <?php foreach (($headers ?? []) as $idx => $header): ?>
                            <option value="<?= (int) $idx ?>" <?= (string) (($fieldMapping[$row['key']] ?? '') === (string) $idx ? 'selected' : '') ?>><?= esc((string) $header) ?></option>
                          <?php endforeach; ?>
                        </select>
                      </td>
                    </tr>
                  <?php endforeach; ?>
                </tbody>
              </table>
            </div>
          </div>

          <p class="text-[11px] text-gray-500">
            Required: Item Name, Product Type/Item Type, and at least one Rate (Sales or Purchase). In overwrite mode, map the selected unique field as well.
          </p>

          <div class="pt-3 border-t border-gray-200 flex items-center justify-between">
            <div class="flex items-center gap-2">
              <a href="<?= site_url('inventory/items/import') ?>" class="h-9 px-4 text-sm rounded-md border border-gray-300 text-gray-700 hover:bg-gray-50 inline-flex items-center">Previous</a>
              <button type="submit" class="h-9 px-4 text-sm rounded-md bg-blue-600 text-white hover:bg-blue-700">Next</button>
            </div>
            <a href="<?= site_url('inventory/items/import') ?>" class="h-9 px-4 text-sm rounded-md border border-gray-300 text-gray-700 hover:bg-gray-50 inline-flex items-center">Cancel</a>
          </div>
        </form>
      <?php endif; ?>

      <?php if ($isPreviewStep): ?>
        <?php
        $readyCount = (int) ($previewSummary['ready'] ?? 0);
        $skippedCount = (int) ($previewSummary['skipped'] ?? 0);
        $invalidCount = (int) ($previewSummary['invalid'] ?? 0);
        $totalCount = (int) ($previewSummary['total'] ?? 0);
        $unmappedCount = count($unmappedFieldKeys);
        $allReady = $totalCount > 0 && $readyCount === $totalCount && $invalidCount === 0 && $skippedCount === 0;
        ?>
        <form action="<?= site_url('inventory/items/import') ?>" method="post" class="space-y-4">
          <?= csrf_field() ?>
          <input type="hidden" name="step" value="import">
          <input type="hidden" name="import_token" value="<?= esc($token ?? '') ?>">
          <input type="hidden" name="decimal_format" value="<?= esc($decimalFormat) ?>">
          <?php if ($importMode === 'overwrite'): ?>
            <input type="hidden" name="unique_field" value="<?= esc((string) ($uniqueField ?? 'sku')) ?>">
          <?php endif; ?>
          <?php if ($saveMappingTemplate): ?>
            <input type="hidden" name="save_mapping_template" value="1">
          <?php endif; ?>
          <?php foreach (($fieldMapping ?? []) as $field => $headerIndex): ?>
            <input type="hidden" name="field_mapping[<?= esc((string) $field) ?>]" value="<?= esc((string) $headerIndex) ?>">
          <?php endforeach; ?>

          <div class="text-sm text-gray-700">
            <span class="font-medium">Your Selected File :</span>
            <span class="font-semibold text-gray-900"><?= esc($selectedFileName !== '' ? $selectedFileName : 'items.csv') ?></span>
          </div>

          <div class="max-w-xl border border-gray-200 rounded-lg overflow-hidden bg-white">
            <div class="px-4 py-3 border-b border-gray-200 text-2xl font-medium text-gray-800">Preview</div>
            <div class="p-4 space-y-3">
              <div class="rounded-md px-3 py-2 text-sm <?= $allReady ? 'bg-blue-50 text-blue-700 border border-blue-100' : 'bg-amber-50 text-amber-800 border border-amber-100' ?>">
                <?= $allReady ? 'All items in your file are ready to be imported' : 'Review rows before import. Some rows may be skipped or invalid.' ?>
              </div>

              <details open class="border border-gray-200 rounded-md">
                <summary class="px-3 py-2 cursor-pointer text-sm text-blue-700">Items that are ready to be imported (<?= $readyCount ?>)</summary>
              </details>
              <details class="border border-gray-200 rounded-md">
                <summary class="px-3 py-2 cursor-pointer text-sm text-gray-700">No. of Records skipped (<?= $skippedCount ?>)</summary>
                <?php
                $skippedRowsPreview = array_values(array_filter($previewRows, static function ($row): bool {
                  return (string) ($row['status'] ?? '') === 'skipped';
                }));
                ?>
                <?php if ($skippedRowsPreview !== []): ?>
                  <div class="px-3 pb-3">
                    <div class="overflow-x-auto border border-gray-200 rounded-md">
                      <table class="min-w-full text-xs">
                        <thead class="bg-gray-50 text-gray-500">
                          <tr>
                            <th class="px-2 py-1.5 text-left">Row</th>
                            <th class="px-2 py-1.5 text-left">Name</th>
                            <th class="px-2 py-1.5 text-left">Message</th>
                          </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100">
                          <?php foreach ($skippedRowsPreview as $row): ?>
                            <tr>
                              <td class="px-2 py-1.5 text-gray-700"><?= esc((string) ($row['row_number'] ?? '')) ?></td>
                              <td class="px-2 py-1.5 text-gray-800"><?= esc((string) ($row['name'] ?? '')) ?></td>
                              <td class="px-2 py-1.5 text-gray-600"><?= esc((string) ($row['message'] ?? '')) ?></td>
                            </tr>
                          <?php endforeach; ?>
                        </tbody>
                      </table>
                    </div>
                  </div>
                <?php endif; ?>
              </details>
              <details class="border border-gray-200 rounded-md">
                <summary class="px-3 py-2 cursor-pointer text-sm text-gray-700">Invalid Records (<?= $invalidCount ?>)</summary>
                <?php
                $invalidRowsPreview = array_values(array_filter($previewRows, static function ($row): bool {
                  return (string) ($row['status'] ?? '') === 'invalid';
                }));
                ?>
                <?php if ($invalidRowsPreview !== []): ?>
                  <div class="px-3 pb-3">
                    <div class="overflow-x-auto border border-gray-200 rounded-md">
                      <table class="min-w-full text-xs">
                        <thead class="bg-gray-50 text-gray-500">
                          <tr>
                            <th class="px-2 py-1.5 text-left">Row</th>
                            <th class="px-2 py-1.5 text-left">Name</th>
                            <th class="px-2 py-1.5 text-left">Message</th>
                          </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100">
                          <?php foreach ($invalidRowsPreview as $row): ?>
                            <tr>
                              <td class="px-2 py-1.5 text-gray-700"><?= esc((string) ($row['row_number'] ?? '')) ?></td>
                              <td class="px-2 py-1.5 text-gray-800"><?= esc((string) ($row['name'] ?? '')) ?></td>
                              <td class="px-2 py-1.5 text-gray-600"><?= esc((string) ($row['message'] ?? '')) ?></td>
                            </tr>
                          <?php endforeach; ?>
                        </tbody>
                      </table>
                    </div>
                  </div>
                <?php endif; ?>
              </details>
              <details class="border border-gray-200 rounded-md">
                <summary class="px-3 py-2 cursor-pointer text-sm text-gray-700">Unmapped Fields (<?= $unmappedCount ?>)</summary>
                <?php if ($unmappedCount > 0): ?>
                  <div class="px-3 pb-3 text-xs text-gray-600">
                    <div class="mb-1 text-[11px] text-gray-500">Optional fields can be left unmapped; required fields must be mapped.</div>
                    <?= esc(implode(', ', array_map(static fn($key): string => (string) ($systemFields[$key] ?? $key), $unmappedFieldKeys))) ?>
                  </div>
                <?php endif; ?>
              </details>
            </div>
          </div>

          <div class="bg-white rounded-lg border border-gray-200 overflow-hidden">
            <div class="px-4 py-3 border-b border-gray-200 text-sm font-semibold text-gray-800">
              Mapped Records Preview (<?= $totalCount ?>)
            </div>
            <div class="overflow-x-auto">
              <table class="min-w-full text-xs">
                <thead class="bg-gray-50 text-gray-500">
                  <tr>
                    <th class="px-3 py-2 text-left">Row</th>
                    <th class="px-3 py-2 text-left">Name</th>
                    <th class="px-3 py-2 text-left">SKU</th>
                    <th class="px-3 py-2 text-left">Type</th>
                    <th class="px-3 py-2 text-left">Rate</th>
                    <th class="px-3 py-2 text-left">Purchase Rate</th>
                    <th class="px-3 py-2 text-left">Action</th>
                    <th class="px-3 py-2 text-left">Message</th>
                  </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                  <?php foreach ($previewRows as $row): ?>
                    <tr>
                      <td class="px-3 py-2 text-gray-700"><?= esc((string) ($row['row_number'] ?? '')) ?></td>
                      <td class="px-3 py-2 text-gray-900"><?= esc((string) ($row['name'] ?? '')) ?></td>
                      <td class="px-3 py-2 text-gray-700"><?= esc((string) ($row['sku'] ?? '')) ?></td>
                      <td class="px-3 py-2 text-gray-700"><?= esc((string) ($row['type'] ?? '')) ?></td>
                      <td class="px-3 py-2 text-gray-700"><?= esc((string) ($row['sales_rate'] ?? '')) ?></td>
                      <td class="px-3 py-2 text-gray-700"><?= esc((string) ($row['purchase_rate'] ?? '')) ?></td>
                      <td class="px-3 py-2">
                        <?php
                        $status = (string) ($row['status'] ?? '');
                        $badgeClass = 'bg-gray-100 text-gray-700';
                        if ($status === 'ready') {
                            $badgeClass = 'bg-emerald-100 text-emerald-700';
                        } elseif ($status === 'skipped') {
                            $badgeClass = 'bg-amber-100 text-amber-700';
                        } elseif ($status === 'invalid') {
                            $badgeClass = 'bg-red-100 text-red-700';
                        }
                        ?>
                        <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[11px] <?= $badgeClass ?>"><?= esc((string) ($row['action'] ?? '')) ?></span>
                      </td>
                      <td class="px-3 py-2 text-gray-600"><?= esc((string) ($row['message'] ?? '')) ?></td>
                    </tr>
                  <?php endforeach; ?>
                  <?php if (empty($previewRows)): ?>
                    <tr>
                      <td colspan="8" class="px-3 py-4 text-center text-gray-400">No records available for preview.</td>
                    </tr>
                  <?php endif; ?>
                </tbody>
              </table>
            </div>
            <?php if (! empty($previewHasMoreRows)): ?>
              <div class="px-4 py-2 border-t border-gray-200 text-xs text-gray-500">
                Large file detected. Showing partial rows in preview; remaining rows will also be imported.
              </div>
            <?php endif; ?>
          </div>

          <div class="pt-3 border-t border-gray-200 flex items-center justify-between">
            <button type="button" onclick="history.back();" class="h-9 px-4 text-sm rounded-md border border-gray-300 text-gray-700 hover:bg-gray-50 inline-flex items-center">Previous</button>
            <div class="flex items-center gap-2">
              <button type="submit" class="h-9 px-4 text-sm rounded-md bg-red-600 text-white hover:bg-red-700">Import</button>
              <a href="<?= site_url('inventory/items/import') ?>" class="h-9 px-4 text-sm rounded-md border border-gray-300 text-gray-700 hover:bg-gray-50 inline-flex items-center">Cancel</a>
            </div>
          </div>
        </form>
      <?php endif; ?>
    </div>
  </div>
</div>

<div id="items_import_decimal_modal" class="fixed inset-0 z-50 hidden items-center justify-center bg-slate-900/30 px-4">
  <div class="w-full max-w-lg rounded-lg border border-gray-200 bg-white shadow-xl">
    <div class="px-4 py-3 border-b border-gray-200 flex items-center justify-between">
      <h3 class="text-sm font-semibold text-gray-900">Default Data Formats</h3>
      <button type="button" id="items_import_decimal_modal_close" class="h-6 w-6 rounded text-red-500 hover:bg-red-50 inline-flex items-center justify-center">
        <i data-lucide="x" class="w-4 h-4"></i>
      </button>
    </div>
    <div class="p-4 space-y-4">
      <div class="overflow-x-auto border border-gray-200 rounded-md">
        <table class="min-w-full text-xs">
          <thead class="bg-gray-50 text-gray-500">
            <tr>
              <th class="px-3 py-2 text-left">Data Type</th>
              <th class="px-3 py-2 text-left">Select Format at Field Level</th>
              <th class="px-3 py-2 text-left">Default Format</th>
            </tr>
          </thead>
          <tbody class="divide-y divide-gray-100">
            <tr>
              <td class="px-3 py-2 text-gray-700">Decimal Format</td>
              <td class="px-3 py-2 text-gray-700">
                <input type="checkbox" id="items_import_decimal_field_level">
              </td>
              <td class="px-3 py-2">
                <select id="items_import_decimal_modal_select" class="w-full h-8 px-2 rounded-md border border-gray-300 text-xs">
                  <option value="1234567.89" <?= $decimalFormat === '1234567.89' ? 'selected' : '' ?>>1234567.89</option>
                  <option value="1234567,89" <?= $decimalFormat === '1234567,89' ? 'selected' : '' ?>>1234567,89</option>
                </select>
              </td>
            </tr>
          </tbody>
        </table>
      </div>
      <div class="flex items-center gap-2">
        <button type="button" id="items_import_decimal_modal_save" class="h-8 px-3 rounded-md bg-blue-600 text-sm text-white hover:bg-blue-700">Save</button>
        <button type="button" id="items_import_decimal_modal_cancel" class="h-8 px-3 rounded-md border border-gray-300 text-sm text-gray-700 hover:bg-gray-50">Cancel</button>
      </div>
    </div>
  </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
  const fileInput = document.getElementById('csv_file');
  const chooseBtn = document.getElementById('choose_file_btn');
  const dropArea = document.getElementById('import_drop_area');
  const fileNameText = document.getElementById('selected_file_name');
  const uniqueFieldBlock = document.getElementById('unique_field_block');
  const decimalEditBtn = document.getElementById('items_import_decimal_edit_btn');
  const decimalLabel = document.getElementById('items_import_decimal_label');
  const decimalHiddenInput = document.getElementById('items_import_decimal_format');
  const decimalModal = document.getElementById('items_import_decimal_modal');
  const decimalModalSelect = document.getElementById('items_import_decimal_modal_select');
  const decimalModalClose = document.getElementById('items_import_decimal_modal_close');
  const decimalModalCancel = document.getElementById('items_import_decimal_modal_cancel');
  const decimalModalSave = document.getElementById('items_import_decimal_modal_save');
  const decimalFieldLevelCheckbox = document.getElementById('items_import_decimal_field_level');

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

  const syncDecimalFieldLevelState = () => {
    if (!decimalModalSelect) {
      return;
    }
    decimalModalSelect.disabled = !!decimalFieldLevelCheckbox?.checked;
  };

  const updateFileLabel = (file) => {
    if (!fileNameText) {
      return;
    }

    if (!file) {
      fileNameText.textContent = 'Maximum File Size: 25 MB • File Format: CSV or TSV or XLS';
      return;
    }

    const cleanedName = (file.name || '').replace(/^_+|_+$/g, '');
    fileNameText.textContent = 'Selected file: ' + (cleanedName || file.name);
  };

  chooseBtn?.addEventListener('click', function () {
    fileInput?.click();
  });

  fileInput?.addEventListener('change', function () {
    const file = fileInput.files && fileInput.files[0] ? fileInput.files[0] : null;
    updateFileLabel(file);
  });

  ['dragenter', 'dragover'].forEach((eventName) => {
    dropArea?.addEventListener(eventName, function (event) {
      event.preventDefault();
      event.stopPropagation();
      dropArea.classList.add('border-blue-400', 'bg-blue-50/40');
    });
  });

  ['dragleave', 'drop'].forEach((eventName) => {
    dropArea?.addEventListener(eventName, function (event) {
      event.preventDefault();
      event.stopPropagation();
      dropArea.classList.remove('border-blue-400', 'bg-blue-50/40');
    });
  });

  dropArea?.addEventListener('drop', function (event) {
    const files = event.dataTransfer?.files;
    if (!fileInput || !files || files.length === 0) {
      return;
    }

    const dataTransfer = new DataTransfer();
    dataTransfer.items.add(files[0]);
    fileInput.files = dataTransfer.files;
    updateFileLabel(files[0]);
  });

  const syncImportMode = () => {
    const selected = document.querySelector('input[name="import_mode"]:checked');
    if (!uniqueFieldBlock) {
      return;
    }

    uniqueFieldBlock.classList.toggle('hidden', !selected || selected.value !== 'overwrite');
  };

  document.querySelectorAll('input[name="import_mode"]').forEach((radio) => {
    radio.addEventListener('change', syncImportMode);
  });
  syncImportMode();

  decimalEditBtn?.addEventListener('click', function () {
    if (decimalModalSelect && decimalHiddenInput) {
      decimalModalSelect.value = decimalHiddenInput.value || '1234567.89';
    }
    syncDecimalFieldLevelState();
    openModal(decimalModal);
  });

  decimalModalClose?.addEventListener('click', function () {
    closeModal(decimalModal);
  });

  decimalModalCancel?.addEventListener('click', function () {
    closeModal(decimalModal);
  });

  decimalModalSave?.addEventListener('click', function () {
    const selectedFormat = decimalModalSelect?.value || '1234567.89';
    if (decimalHiddenInput) {
      decimalHiddenInput.value = selectedFormat;
    }
    if (decimalLabel) {
      decimalLabel.textContent = selectedFormat;
    }
    closeModal(decimalModal);
  });

  decimalModal?.addEventListener('click', function (event) {
    if (event.target === decimalModal) {
      closeModal(decimalModal);
    }
  });

  decimalFieldLevelCheckbox?.addEventListener('change', syncDecimalFieldLevelState);
  syncDecimalFieldLevelState();
});
</script>

<?= $this->endSection() ?>

