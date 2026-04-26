<?php $this->extend('layouts/main'); ?>
<?php $this->section('content'); ?>

<?php
$step = (string) ($step ?? 'configure');
$isConfigure = $step === 'configure';
$isMap = $step === 'map';
$isPreview = $step === 'preview';
$context = is_array($context ?? null) ? $context : [];
$headers = is_array($headers ?? null) ? $headers : [];
$mapping = is_array($mapping ?? null) ? $mapping : [];
$fieldDefs = is_array($fieldDefs ?? null) ? $fieldDefs : [];
$previewRows = is_array($previewRows ?? null) ? $previewRows : [];
$previewTotals = is_array($previewTotals ?? null) ? $previewTotals : ['total' => 0, 'ready' => 0, 'invalid' => 0];
$baseUrl = (string) ($baseUrl ?? site_url('sales/invoices/import'));
$listUrl = (string) ($listUrl ?? site_url('sales/invoices'));
$importType = (string) ($importType ?? 'invoice');
$importTitle = (string) ($importTitle ?? 'Invoices');
$selectedDelimiter = (string) (($context['options']['file_delimiter'] ?? 'comma'));
$selectedEncoding = (string) (($context['options']['character_encoding'] ?? 'UTF-8'));
$selectedFileName = (string) ($context['original_name'] ?? '');
$defaultDateFieldLevel = (string) (($context['options']['default_date_field_level'] ?? '1'));
$defaultDecimalFieldLevel = (string) (($context['options']['default_decimal_field_level'] ?? '0'));
$useDateFieldLevel = $defaultDateFieldLevel === '1';
$defaultDateFormat = (string) (($context['options']['default_date_format'] ?? 'Select format at field level'));
$defaultDecimalFormat = (string) (($context['options']['decimal_format'] ?? '1234567.89'));
$displayDateFormat = $useDateFieldLevel ? 'Select format at field level' : $defaultDateFormat;
$displayDecimalFormat = $defaultDecimalFieldLevel === '1' ? 'Select format at field level' : $defaultDecimalFormat;
$documentLabel = match ($importType) {
    'debit_note' => 'Debit Note',
    'credit_note' => 'Credit Note',
    'bill' => 'Bill',
    'vendor_credit' => 'Vendor Credit',
    'recurring_bill' => 'Recurring Bill',
    'payment' => 'Payment',
    default => 'Invoice',
};
$documentLabelPlural = $documentLabel . 's';
$sectionFallback = match ($importType) {
    'recurring' => 'Recurring Details',
    'recurring_bill' => 'Recurring Bill Details',
    'debit_note' => 'Debit Note Details',
    'credit_note' => 'Credit Note Details',
    'bill' => 'Bill Details',
    'vendor_credit' => 'Vendor Credit Details',
    'payment' => 'Payment Details',
    default => 'Invoice Details',
};
$groupedFieldDefs = [];
foreach ($fieldDefs as $def) {
    $section = (string) ($def['section'] ?? $sectionFallback);
    if (! isset($groupedFieldDefs[$section])) {
        $groupedFieldDefs[$section] = [];
    }
    $groupedFieldDefs[$section][] = $def;
}
$dateFormatOptions = ['yyyy-MM-dd', 'dd/MM/yyyy', 'MM/dd/yyyy', 'dd-MM-yyyy'];
$defaultDateFormatOptions = ['Select format at field level', 'yyyy-MM-dd', 'dd/MM/yyyy', 'MM/dd/yyyy', 'dd-MM-yyyy', 'MM-dd-yyyy', 'yyyy/MM/dd'];
$decimalFormatOptions = ['1234567.89', '1234567,89', '1,234,567.89', '1.234.567,89'];
$maxFileSizeMb = in_array($importType, ['bill', 'recurring_bill', 'vendor_credit', 'payment'], true) ? 25 : 10;
?>

<div class="max-w-5xl mx-auto px-4 py-6">
  <div class="flex items-center justify-between mb-4">
    <h2 class="text-xl font-semibold text-gray-800"><?= esc($importTitle) ?> - <?= $isConfigure ? 'Select File' : ($isMap ? 'Map Fields' : 'Preview') ?></h2>
    <a href="<?= esc($listUrl, 'attr') ?>" class="text-sm text-blue-600 hover:underline">Back to <?= esc($importTitle) ?></a>
  </div>

  <?php if (session()->getFlashdata('error')): ?>
    <div class="mb-4 rounded-md bg-red-50 border border-red-200 px-4 py-3 text-sm text-red-700">
      <?= esc((string) session()->getFlashdata('error')) ?>
    </div>
  <?php endif; ?>

  <?php if (! empty($importError)): ?>
    <div class="mb-4 rounded-md bg-red-50 border border-red-200 px-4 py-3 text-sm text-red-700">
      <?= esc((string) $importError) ?>
    </div>
  <?php endif; ?>

  <div class="bg-white border border-gray-200 rounded-lg p-4">
    <div class="flex items-center gap-4 text-sm mb-5">
      <div class="<?= $isConfigure ? 'text-blue-700' : 'text-gray-500' ?>">
        <span class="inline-flex items-center justify-center w-6 h-6 rounded-full <?= $isConfigure ? 'bg-blue-600 text-white' : 'border border-gray-300' ?>">1</span>
        <span class="ml-2 font-medium">Configure</span>
      </div>
      <div class="flex-1 border-t border-gray-200"></div>
      <div class="<?= $isMap ? 'text-blue-700' : (($isPreview || $isConfigure) ? 'text-gray-500' : 'text-gray-500') ?>">
        <span class="inline-flex items-center justify-center w-6 h-6 rounded-full <?= $isMap ? 'bg-blue-600 text-white' : 'border border-gray-300' ?>">2</span>
        <span class="ml-2 font-medium">Map Fields</span>
      </div>
      <div class="flex-1 border-t border-gray-200"></div>
      <div class="<?= $isPreview ? 'text-blue-700' : 'text-gray-500' ?>">
        <span class="inline-flex items-center justify-center w-6 h-6 rounded-full <?= $isPreview ? 'bg-blue-600 text-white' : 'border border-gray-300' ?>">3</span>
        <span class="ml-2 font-medium">Preview</span>
      </div>
    </div>

    <?php if ($isConfigure): ?>
      <form method="post" action="<?= esc($baseUrl) ?>" enctype="multipart/form-data" class="space-y-5">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="upload_config">
        <input type="hidden" name="default_date_field_level" value="<?= esc($defaultDateFieldLevel) ?>">
        <input type="hidden" name="default_date_format" value="<?= esc($defaultDateFormat) ?>">
        <input type="hidden" name="default_decimal_field_level" value="<?= esc($defaultDecimalFieldLevel) ?>">
        <input type="hidden" name="decimal_format" value="<?= esc($defaultDecimalFormat) ?>">

        <div id="config_selected_file_box" class="rounded-md border border-blue-200 bg-blue-50 px-3 py-2 text-sm text-blue-900 <?= $selectedFileName !== '' ? '' : 'hidden' ?>">
          <?php if ($selectedFileName !== ''): ?>
            <strong>Your Selected File:</strong> <?= esc($selectedFileName) ?>
          <?php else: ?>
            <strong>Your Selected File:</strong> <span id="config_selected_file_name"></span>
          <?php endif; ?>
        </div>

        <div class="border border-dashed border-gray-300 rounded-lg p-8 text-center">
          <div class="text-2xl text-gray-400 mb-2"><i class="fas fa-cloud-upload-alt"></i></div>
          <p class="text-sm text-gray-700 mb-3">Drag and drop file to import</p>
          <label class="inline-flex items-center px-4 py-2 rounded bg-blue-600 text-white text-sm cursor-pointer hover:bg-blue-700">
            <span id="config_file_btn_text"><?= $selectedFileName !== '' ? 'Replace File' : 'Choose File' ?></span>
            <input type="file" id="config_import_file" name="import_file" accept=".csv,.tsv,.xls" class="hidden">
          </label>
          <p class="text-xs text-gray-500 mt-2">Maximum file size: <?= (int) $maxFileSizeMb ?>MB | File format: CSV, TSV or XLS</p>
        </div>

        <p class="text-sm text-gray-600">
          Download a <a href="<?= esc($sampleCsvUrl) ?>" class="text-blue-600 hover:underline">sample csv file</a> and compare it to your import file.
        </p>

        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
          <div>
            <label class="block text-sm text-gray-700 mb-1">Character Encoding</label>
            <select name="character_encoding" class="w-full border border-gray-300 rounded-md px-3 py-2 text-sm">
              <option value="UTF-8" <?= $selectedEncoding === 'UTF-8' ? 'selected' : '' ?>>UTF-8 (Unicode)</option>
              <option value="ISO-8859-1" <?= $selectedEncoding === 'ISO-8859-1' ? 'selected' : '' ?>>ISO-8859-1</option>
              <option value="WINDOWS-1252" <?= $selectedEncoding === 'WINDOWS-1252' ? 'selected' : '' ?>>Windows-1252</option>
            </select>
          </div>
          <div>
            <label class="block text-sm text-gray-700 mb-1">File Delimiter</label>
            <select name="file_delimiter" class="w-full border border-gray-300 rounded-md px-3 py-2 text-sm">
              <option value="comma" <?= $selectedDelimiter === 'comma' ? 'selected' : '' ?>>Comma (,)</option>
              <option value="tab" <?= $selectedDelimiter === 'tab' ? 'selected' : '' ?>>Tab</option>
              <option value="semicolon" <?= $selectedDelimiter === 'semicolon' ? 'selected' : '' ?>>Semicolon (;)</option>
            </select>
          </div>
        </div>

        <?php if (in_array($importType, ['invoice', 'debit_note', 'credit_note'], true)): ?>
          <div class="space-y-3">
            <label class="flex items-start gap-2 text-sm text-gray-700">
              <input type="checkbox" name="auto_generate_invoice_numbers" value="1" class="mt-1" <?= (string) (($context['options']['auto_generate_invoice_numbers'] ?? '0')) === '1' ? 'checked' : '' ?>>
              <span><strong>Auto-Generate <?= esc($documentLabelPlural) ?> Numbers</strong><br><span class="text-xs text-gray-500"><?= esc($documentLabelPlural) ?> numbers in file will be ignored and generated from settings.</span></span>
            </label>
            <label class="flex items-start gap-2 text-sm text-gray-700">
              <input type="checkbox" name="link_sales_orders" value="1" class="mt-1" <?= (string) (($context['options']['link_sales_orders'] ?? '0')) === '1' ? 'checked' : '' ?>>
              <span><strong>Link <?= esc($documentLabelPlural) ?> to corresponding Sales Orders</strong></span>
            </label>
            <label class="flex items-start gap-2 text-sm text-gray-700">
              <input type="checkbox" name="map_customer_addresses" value="1" class="mt-1" <?= (string) (($context['options']['map_customer_addresses'] ?? '0')) === '1' ? 'checked' : '' ?>>
              <span><strong>Map customer addresses to customer records</strong></span>
            </label>
          </div>
        <?php elseif ($importType === 'bill'): ?>
          <div class="space-y-3">
            <label class="flex items-start gap-2 text-sm text-gray-700">
              <input type="checkbox" name="link_purchase_orders" value="1" class="mt-1" <?= (string) (($context['options']['link_purchase_orders'] ?? '0')) === '1' ? 'checked' : '' ?>>
              <span><strong>Link Bills to its corresponding Purchase Orders.</strong></span>
            </label>
          </div>
        <?php elseif ($importType === 'payment'): ?>
          <div class="space-y-3">
            <label class="flex items-start gap-2 text-sm text-gray-700">
              <input type="checkbox" name="auto_generate_payment_numbers" value="1" class="mt-1" <?= (string) (($context['options']['auto_generate_payment_numbers'] ?? '0')) === '1' ? 'checked' : '' ?>>
              <span><strong>Auto-Generate Payment Numbers</strong><br><span class="text-xs text-gray-500">Payment numbers in file will be ignored and generated from settings.</span></span>
            </label>
          </div>
        <?php endif; ?>

        <div class="bg-amber-50 border border-amber-100 rounded-md p-3">
          <p class="text-sm font-medium text-gray-700 mb-1">Page Tips</p>
          <ul class="list-disc pl-5 text-xs text-gray-600 space-y-1">
            <li>Use sample format before import for best mapping results.</li>
            <li>Map all required fields in next step before preview/import.</li>
            <li>Re-run import with same mapping for faster bulk operations.</li>
          </ul>
        </div>

        <div class="flex justify-end">
          <button type="submit" id="config_next_btn" class="px-4 py-2 rounded bg-blue-600 text-white text-sm hover:bg-blue-700 <?= $selectedFileName === '' ? 'opacity-60 cursor-not-allowed' : '' ?>" <?= $selectedFileName === '' ? 'disabled' : '' ?>>Next</button>
        </div>
      </form>
    <?php elseif ($isMap): ?>
      <form method="post" action="<?= esc($baseUrl) ?>" class="space-y-4">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="map_preview">
        <input type="hidden" name="default_date_field_level" id="default_date_field_level_input" value="<?= esc($defaultDateFieldLevel) ?>">
        <input type="hidden" name="default_date_format" id="default_date_format_input" value="<?= esc($defaultDateFormat) ?>">
        <input type="hidden" name="default_decimal_field_level" id="default_decimal_field_level_input" value="<?= esc($defaultDecimalFieldLevel) ?>">
        <input type="hidden" name="decimal_format" id="decimal_format_input" value="<?= esc($defaultDecimalFormat) ?>">

        <div class="space-y-2">
          <div class="text-sm text-gray-700">
            <strong>Your Selected File :</strong> <?= esc($selectedFileName !== '' ? $selectedFileName : '-') ?>
            <a href="<?= esc($baseUrl) ?>" class="ml-3 text-blue-600 hover:underline">Replace File</a>
          </div>
          <div class="rounded-md bg-blue-50 border border-blue-100 px-3 py-2 text-sm text-blue-900">
            <i class="fas fa-info-circle mr-1"></i>
            The best match to each field on the selected file have been auto-selected.
            <?php if (! empty($context['saved_mapping_loaded'])): ?>
              <span class="ml-1">(Saved mapping applied)</span>
            <?php endif; ?>
          </div>
        </div>

        <div class="rounded-md border border-gray-200 bg-gray-50 px-4 py-3">
          <div class="flex items-center justify-between">
            <div class="text-lg font-semibold text-gray-800">Default Data Formats</div>
            <button type="button" class="text-sm text-blue-600 hover:underline js-open-format-modal">Edit</button>
          </div>
          <div class="grid grid-cols-1 md:grid-cols-2 gap-4 mt-3 text-sm">
            <div>
              <div class="text-gray-500">Date</div>
              <div class="font-medium text-gray-800" id="default_date_format_text"><?= esc($displayDateFormat) ?></div>
            </div>
            <div>
              <div class="text-gray-500">Decimal Format</div>
              <div class="font-medium text-gray-800" id="default_decimal_format_text"><?= esc($displayDecimalFormat) ?></div>
            </div>
          </div>
        </div>

        <?php foreach ($groupedFieldDefs as $section => $defs): ?>
          <?php $isAddressSection = strtolower($section) === 'customer address details'; ?>
          <?php if ($isAddressSection): ?>
            <details class="rounded-md border border-gray-200 bg-white" open>
              <summary class="cursor-pointer list-none px-3 py-2 text-lg font-semibold text-gray-800 border-b border-gray-100">
                <?= esc($section) ?>
              </summary>
              <div class="p-3">
          <?php else: ?>
            <div>
              <h3 class="text-lg font-semibold text-gray-800 mb-2"><?= esc($section) ?></h3>
              <?php if (in_array($importType, ['recurring', 'recurring_bill'], true) && strtolower($section) === 'contact details'): ?>
                <?php if ($importType === 'recurring_bill'): ?>
                  <p class="text-xs text-gray-500 mb-2">The Vendor Number will take priority over the Vendor Name when mapping records in Zoho Books.</p>
                <?php else: ?>
                  <p class="text-xs text-gray-500 mb-2">The Customer Number will take priority over the Customer Name when mapping records in Zoho Books.</p>
                <?php endif; ?>
              <?php endif; ?>
          <?php endif; ?>

              <div class="overflow-x-auto border border-gray-200 rounded-md bg-white">
                <table class="min-w-full text-sm">
                  <thead>
                    <tr class="bg-gray-50">
                      <th class="px-3 py-2 text-left uppercase text-xs tracking-wide text-gray-500">Zoho Books Field</th>
                      <th class="px-3 py-2 text-left uppercase text-xs tracking-wide text-gray-500">Imported File Headers</th>
                    </tr>
                  </thead>
                  <tbody>
                    <?php foreach ($defs as $def): ?>
                      <?php $key = (string) $def['key']; ?>
                      <?php $isDateField = ! empty($def['date_field']); ?>
                      <?php $selectId = 'field_map_' . preg_replace('/[^a-z0-9_]+/i', '_', $key); ?>
                      <?php $hasMapping = array_key_exists($key, $mapping) && (int) $mapping[$key] >= 0; ?>
                      <tr class="border-t border-gray-100">
                        <td class="px-3 py-2 align-top">
                          <?= esc((string) $def['label']) ?>
                          <?php if (! empty($def['required'])): ?><span class="text-red-600">*</span><?php endif; ?>
                        </td>
                        <td class="px-3 py-2">
                          <div class="grid grid-cols-1 <?= ($isDateField && $useDateFieldLevel) ? 'md:grid-cols-2' : '' ?> gap-2">
                            <div class="map-select-wrap">
                              <select id="<?= esc($selectId) ?>" name="field_map[<?= esc($key) ?>]" class="w-full border border-gray-300 rounded-md px-2 py-1 text-sm map-field-select">
                                <option value="-1">Select</option>
                                <?php foreach ($headers as $idx => $header): ?>
                                  <option value="<?= (int) $idx ?>" <?= array_key_exists($key, $mapping) && (int) $mapping[$key] === (int) $idx ? 'selected' : '' ?>>
                                    <?= esc((string) $header) ?>
                                  </option>
                                <?php endforeach; ?>
                              </select>
                              <button type="button" class="map-clear-btn" data-select-id="<?= esc($selectId, 'attr') ?>" title="Clear mapping" <?= $hasMapping ? '' : 'disabled' ?>>×</button>
                              <button type="button" class="map-help-btn js-field-help" data-label="<?= esc((string) $def['label'], 'attr') ?>" title="Field Help">?</button>
                            </div>
                            <?php if ($isDateField): ?>
                              <?php $selectedFieldDateFormat = (string) (($context['field_date_formats'][$key] ?? 'yyyy-MM-dd')); ?>
                              <div class="date-field-format-wrap <?= $useDateFieldLevel ? '' : 'hidden' ?>">
                                <select name="field_date_format[<?= esc($key) ?>]" class="w-full border border-gray-300 rounded-md px-2 py-1 text-sm date-field-format-select" <?= $useDateFieldLevel ? '' : 'disabled' ?>>
                                  <?php foreach ($dateFormatOptions as $fmt): ?>
                                    <option value="<?= esc($fmt) ?>" <?= $selectedFieldDateFormat === $fmt ? 'selected' : '' ?>><?= esc($fmt) ?></option>
                                  <?php endforeach; ?>
                                </select>
                              </div>
                            <?php endif; ?>
                          </div>
                        </td>
                      </tr>
                    <?php endforeach; ?>
                  </tbody>
                </table>
              </div>

          <?php if ($isAddressSection): ?>
              </div>
            </details>
          <?php else: ?>
            </div>
          <?php endif; ?>
        <?php endforeach; ?>

        <label class="inline-flex items-center gap-2 text-sm text-gray-700">
          <input type="checkbox" name="save_mapping" value="1" <?= (string) ($context['save_mapping'] ?? '') === '1' ? 'checked' : '' ?>>
          <span>Save these selections for use during future imports.</span>
        </label>

        <div class="flex items-center justify-between pt-1">
          <a href="<?= esc($baseUrl) ?>" class="text-sm text-gray-600 hover:text-gray-800">Previous</a>
          <button type="submit" class="px-4 py-2 rounded bg-blue-600 text-white text-sm hover:bg-blue-700">Next</button>
        </div>
      </form>
    <?php else: ?>
      <div class="space-y-4">
        <div class="grid grid-cols-3 gap-3 text-sm">
          <div class="rounded-md border border-gray-200 p-3 bg-green-50 text-green-700">Ready: <strong><?= (int) ($previewTotals['ready'] ?? 0) ?></strong></div>
          <div class="rounded-md border border-gray-200 p-3 bg-red-50 text-red-700">Invalid: <strong><?= (int) ($previewTotals['invalid'] ?? 0) ?></strong></div>
          <div class="rounded-md border border-gray-200 p-3 bg-gray-50 text-gray-700">Total Preview: <strong><?= (int) ($previewTotals['total'] ?? 0) ?></strong></div>
        </div>

        <div class="overflow-x-auto border border-gray-200 rounded-md max-h-[420px]">
          <table class="min-w-full text-xs">
            <thead class="bg-gray-50 sticky top-0">
              <tr>
                <th class="px-2 py-2 text-left">S.No</th>
                <?php foreach ($fieldDefs as $def): ?>
                  <?php $fieldKey = (string) $def['key']; ?>
                  <?php if (array_key_exists($fieldKey, $mapping)): ?>
                    <th class="px-2 py-2 text-left"><?= esc((string) $def['label']) ?></th>
                  <?php endif; ?>
                <?php endforeach; ?>
                <th class="px-2 py-2 text-left">Status</th>
              </tr>
            </thead>
            <tbody>
              <?php if ($previewRows === []): ?>
                <tr><td colspan="20" class="px-3 py-4 text-gray-500 text-center">No mapped rows found.</td></tr>
              <?php else: ?>
                <?php foreach ($previewRows as $row): ?>
                  <tr class="border-t border-gray-100">
                    <td class="px-2 py-2"><?= (int) ($row['row_number'] ?? 0) ?></td>
                    <?php foreach ($fieldDefs as $def): ?>
                      <?php $fieldKey = (string) $def['key']; ?>
                      <?php if (array_key_exists($fieldKey, $mapping)): ?>
                        <td class="px-2 py-2"><?= esc((string) (($row['mapped'][$fieldKey] ?? ''))) ?></td>
                      <?php endif; ?>
                    <?php endforeach; ?>
                    <td class="px-2 py-2">
                      <?php if (! empty($row['errors'])): ?>
                        <span class="text-red-600"><?= esc(implode('; ', (array) $row['errors'])) ?></span>
                      <?php else: ?>
                        <span class="text-green-600">Ready</span>
                      <?php endif; ?>
                    </td>
                  </tr>
                <?php endforeach; ?>
              <?php endif; ?>
            </tbody>
          </table>
        </div>

        <form method="post" action="<?= esc($baseUrl) ?>" class="flex items-center justify-between">
          <?= csrf_field() ?>
          <input type="hidden" name="action" value="commit_import">
          <a href="<?= esc($baseUrl . '?step=map') ?>" class="text-sm text-gray-600 hover:text-gray-800">Back to mapping</a>
          <button type="submit" class="px-4 py-2 rounded bg-blue-600 text-white text-sm hover:bg-blue-700">Import</button>
        </form>
      </div>
    <?php endif; ?>
  </div>
</div>

<?php if ($isMap): ?>
<div id="import_format_modal" class="import-format-modal hidden">
  <div class="import-format-backdrop js-close-format-modal"></div>
  <div class="import-format-dialog" role="dialog" aria-modal="true" aria-labelledby="import_format_modal_title">
    <div class="import-format-header">
      <h3 id="import_format_modal_title">Default Data Formats</h3>
      <button type="button" class="import-format-close js-close-format-modal" aria-label="Close">&times;</button>
    </div>
    <div class="import-format-body">
      <table class="import-format-table">
        <thead>
          <tr>
            <th>Data Type</th>
            <th>Select Format At Field Level</th>
            <th>Default Format</th>
          </tr>
        </thead>
        <tbody>
          <tr>
            <td>Date</td>
            <td class="text-center">
              <input type="checkbox" id="format_date_field_level" <?= $defaultDateFieldLevel === '1' ? 'checked' : '' ?>>
            </td>
            <td>
              <select id="format_date_default" class="w-full border border-gray-300 rounded-md px-2 py-1 text-sm">
                <?php foreach ($defaultDateFormatOptions as $fmt): ?>
                  <option value="<?= esc($fmt) ?>" <?= $defaultDateFormat === $fmt ? 'selected' : '' ?>><?= esc($fmt) ?></option>
                <?php endforeach; ?>
              </select>
            </td>
          </tr>
          <tr>
            <td>Decimal Format</td>
            <td class="text-center">
              <input type="checkbox" id="format_decimal_field_level" <?= $defaultDecimalFieldLevel === '1' ? 'checked' : '' ?>>
            </td>
            <td>
              <select id="format_decimal_default" class="w-full border border-gray-300 rounded-md px-2 py-1 text-sm">
                <?php foreach ($decimalFormatOptions as $fmt): ?>
                  <option value="<?= esc($fmt) ?>" <?= $defaultDecimalFormat === $fmt ? 'selected' : '' ?>><?= esc($fmt) ?></option>
                <?php endforeach; ?>
              </select>
            </td>
          </tr>
        </tbody>
      </table>
    </div>
    <div class="import-format-footer">
      <button type="button" id="format_modal_save_btn" class="px-4 py-2 rounded bg-green-600 text-white text-sm hover:bg-green-700">Save</button>
      <button type="button" class="px-4 py-2 rounded border border-gray-300 bg-white text-sm text-gray-700 js-close-format-modal">Cancel</button>
    </div>
  </div>
</div>
<?php endif; ?>

<script>
const configImportFileInput = document.getElementById('config_import_file');
const configFileBtnText = document.getElementById('config_file_btn_text');
const configSelectedFileBox = document.getElementById('config_selected_file_box');
const configSelectedFileName = document.getElementById('config_selected_file_name');
const configNextBtn = document.getElementById('config_next_btn');
const configHasSessionFile = <?= $selectedFileName !== '' ? 'true' : 'false' ?>;

configImportFileInput?.addEventListener('change', function () {
  const file = configImportFileInput.files && configImportFileInput.files.length > 0
    ? configImportFileInput.files[0]
    : null;

  if (!file) {
    if (configFileBtnText) {
      configFileBtnText.textContent = 'Choose File';
    }
    if (configSelectedFileBox && !configSelectedFileBox.textContent?.trim()) {
      configSelectedFileBox.classList.add('hidden');
    }
    if (configNextBtn && !configHasSessionFile) {
      configNextBtn.disabled = true;
      configNextBtn.classList.add('opacity-60', 'cursor-not-allowed');
    }
    return;
  }

  if (configFileBtnText) {
    configFileBtnText.textContent = 'Replace File';
  }
  if (configSelectedFileBox) {
    configSelectedFileBox.classList.remove('hidden');
    if (configSelectedFileName) {
      configSelectedFileName.textContent = file.name;
    } else {
      configSelectedFileBox.innerHTML = '<strong>Your Selected File:</strong> ' + file.name;
    }
  }
  if (configNextBtn) {
    configNextBtn.disabled = false;
    configNextBtn.classList.remove('opacity-60', 'cursor-not-allowed');
  }
});

const formatModal = document.getElementById('import_format_modal');
const formatOpenBtn = document.querySelector('.js-open-format-modal');
const formatCloseBtns = document.querySelectorAll('.js-close-format-modal');
const formatSaveBtn = document.getElementById('format_modal_save_btn');
const formatDateFieldLevel = document.getElementById('format_date_field_level');
const formatDateDefault = document.getElementById('format_date_default');
const formatDecimalFieldLevel = document.getElementById('format_decimal_field_level');
const formatDecimalDefault = document.getElementById('format_decimal_default');
const dateFieldLevelInput = document.getElementById('default_date_field_level_input');
const dateFormatInput = document.getElementById('default_date_format_input');
const decimalFieldLevelInput = document.getElementById('default_decimal_field_level_input');
const decimalFormatInput = document.getElementById('decimal_format_input');
const defaultDateFormatText = document.getElementById('default_date_format_text');
const defaultDecimalFormatText = document.getElementById('default_decimal_format_text');

function syncFormatModalState() {
  if (formatDateFieldLevel && formatDateDefault) {
    formatDateDefault.disabled = formatDateFieldLevel.checked;
  }
  if (formatDecimalFieldLevel && formatDecimalDefault) {
    formatDecimalDefault.disabled = formatDecimalFieldLevel.checked;
  }
}

function applyDateFieldLevelVisibility(useFieldLevel) {
  document.querySelectorAll('.date-field-format-wrap').forEach((wrap) => {
    wrap.classList.toggle('hidden', !useFieldLevel);
    const select = wrap.querySelector('select');
    if (select) {
      select.disabled = !useFieldLevel;
    }
  });
}

function closeFormatModal() {
  if (!formatModal) {
    return;
  }
  formatModal.classList.add('hidden');
}

formatOpenBtn?.addEventListener('click', function () {
  if (!formatModal) {
    return;
  }
  formatModal.classList.remove('hidden');
  syncFormatModalState();
});

formatCloseBtns.forEach((btn) => {
  btn.addEventListener('click', function () {
    closeFormatModal();
  });
});

formatDateFieldLevel?.addEventListener('change', syncFormatModalState);
formatDecimalFieldLevel?.addEventListener('change', syncFormatModalState);

formatSaveBtn?.addEventListener('click', function () {
  if (!dateFieldLevelInput || !dateFormatInput || !decimalFieldLevelInput || !decimalFormatInput) {
    closeFormatModal();
    return;
  }

  const dateFieldLevelChecked = !!formatDateFieldLevel?.checked;
  const decimalFieldLevelChecked = !!formatDecimalFieldLevel?.checked;
  const selectedDateFormat = formatDateDefault?.value || 'Select format at field level';
  const selectedDecimalFormat = formatDecimalDefault?.value || '1234567.89';

  dateFieldLevelInput.value = dateFieldLevelChecked ? '1' : '0';
  dateFormatInput.value = selectedDateFormat;
  decimalFieldLevelInput.value = decimalFieldLevelChecked ? '1' : '0';
  decimalFormatInput.value = selectedDecimalFormat;

  if (defaultDateFormatText) {
    defaultDateFormatText.textContent = dateFieldLevelChecked ? 'Select format at field level' : selectedDateFormat;
  }
  if (defaultDecimalFormatText) {
    defaultDecimalFormatText.textContent = decimalFieldLevelChecked ? 'Select format at field level' : selectedDecimalFormat;
  }

  applyDateFieldLevelVisibility(dateFieldLevelChecked);
  closeFormatModal();
});

syncFormatModalState();
applyDateFieldLevelVisibility((dateFieldLevelInput?.value || '1') === '1');

document.querySelectorAll('.map-clear-btn').forEach((btn) => {
  btn.addEventListener('click', function () {
    const selectId = String(btn.getAttribute('data-select-id') || '').trim();
    const select = selectId !== '' ? document.getElementById(selectId) : null;
    if (!select) {
      return;
    }
    select.value = '-1';
    select.dispatchEvent(new Event('change'));
  });
});

document.querySelectorAll('.map-field-select').forEach((select) => {
  const wrap = select.closest('.map-select-wrap');
  const clearBtn = wrap ? wrap.querySelector('.map-clear-btn') : null;
  const sync = function () {
    if (!clearBtn) {
      return;
    }
    const isMapped = String(select.value) !== '-1';
    clearBtn.disabled = !isMapped;
  };
  select.addEventListener('change', sync);
  sync();
});

document.querySelectorAll('.js-field-help').forEach((node) => {
  node.addEventListener('click', function () {
    const label = String(node.getAttribute('data-label') || 'Field').trim();
    window.alert(label + ' field can be mapped from your file header.');
  });
});
</script>

<style>
.map-select-wrap {
  display: flex;
  align-items: center;
  gap: 6px;
}
.map-clear-btn {
  width: 22px;
  height: 22px;
  border: none;
  background: transparent;
  color: #ef4444;
  font-size: 15px;
  line-height: 1;
  cursor: pointer;
  border-radius: 4px;
}
.map-clear-btn:hover:not(:disabled) {
  background: #fef2f2;
}
.map-clear-btn:disabled {
  color: #cbd5e1;
  cursor: not-allowed;
}
.map-help-btn {
  width: 18px;
  height: 18px;
  border: 1px solid #cbd5e1;
  border-radius: 9999px;
  background: #fff;
  color: #64748b;
  font-size: 11px;
  line-height: 1;
  cursor: pointer;
  padding: 0;
}
.map-help-btn:hover {
  border-color: #94a3b8;
  color: #334155;
}
.import-format-modal {
  position: fixed;
  inset: 0;
  z-index: 80;
  display: flex;
  align-items: center;
  justify-content: center;
  padding: 16px;
}
.import-format-modal.hidden { display: none; }
.import-format-backdrop {
  position: absolute;
  inset: 0;
  background: rgba(15, 23, 42, 0.35);
}
.import-format-dialog {
  position: relative;
  width: min(680px, 100%);
  background: #fff;
  border: 1px solid #e5e7eb;
  border-radius: 8px;
  box-shadow: 0 24px 48px rgba(15, 23, 42, 0.2);
}
.import-format-header {
  display: flex;
  align-items: center;
  justify-content: space-between;
  padding: 14px 16px;
  border-bottom: 1px solid #e5e7eb;
}
.import-format-header h3 {
  margin: 0;
  font-size: 20px;
  font-weight: 600;
  color: #111827;
}
.import-format-close {
  border: none;
  background: transparent;
  color: #ef4444;
  font-size: 24px;
  line-height: 1;
  cursor: pointer;
}
.import-format-body { padding: 14px 16px 0; }
.import-format-table {
  width: 100%;
  border-collapse: collapse;
  font-size: 13px;
}
.import-format-table th,
.import-format-table td {
  border: 1px solid #e5e7eb;
  padding: 10px 8px;
  text-align: left;
  vertical-align: middle;
}
.import-format-table th {
  background: #f8fafc;
  text-transform: uppercase;
  letter-spacing: 0.02em;
  font-size: 11px;
  color: #475569;
}
.import-format-table .text-center { text-align: center; }
.import-format-footer {
  display: flex;
  gap: 8px;
  padding: 14px 16px 16px;
}

@media (max-width: 860px) {
  .import-format-dialog {
    width: min(96vw, 680px);
    max-height: 92vh;
    overflow: auto;
  }
  .import-format-header,
  .import-format-body,
  .import-format-footer {
    padding-left: 12px;
    padding-right: 12px;
  }
  .import-format-table {
    min-width: 560px;
  }
}

@media (max-width: 640px) {
  .import-format-footer {
    flex-wrap: wrap;
  }
  .import-format-footer > button {
    width: 100%;
  }
}
</style>

<?php $this->endSection(); ?>


