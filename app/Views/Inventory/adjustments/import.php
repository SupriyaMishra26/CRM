<?= $this->extend('layouts/main') ?>
<?= $this->section('content') ?>

<?php
$step = (string) ($step ?? 'upload');
$adjustmentType = strtolower((string) ($adjustmentType ?? 'quantity'));
$typeLabel = $adjustmentType === 'value' ? 'Value Adjustment' : 'Quantity Adjustment';
$isUploadStep = $step === 'upload';
$isMapStep = $step === 'map';
$isPreviewStep = $step === 'preview';
$step1Done = $isMapStep || $isPreviewStep;
$step2Done = $isPreviewStep;

$fileDelimiter = (string) ($fileDelimiter ?? 'comma');
$fileEncoding = (string) ($fileEncoding ?? 'utf-8');
$dateFormat = (string) ($dateFormat ?? 'yyyy-MM-dd');
$decimalFormat = (string) ($decimalFormat ?? '1234567.89');
$selectedFileName = trim((string) ($selectedFileName ?? ''));
$saveMappingTemplate = ! empty($saveMappingTemplate) ? 1 : 0;
$dateFormatOptions = [
  'yyyy/MM/dd',
  'dd.MM.yy',
  'MM/dd/yyyy',
  'dd.MM.yyyy',
  'yyyyMMdd',
  'MM-dd-yyyy',
  'MM.dd.yy',
  'dd MMM yy',
  'yyyy.MM.dd',
  'dd-MM-yy',
  'dd/MMM/yyyy',
  'dd/MM/yyyy',
  'MM.dd.yyyy',
  'dd-MM-yyyy',
  'dd/MM/yy',
  'yyyy-MM-dd',
  'dd MMM yyyy',
  'MM/dd/yy',
  'yy.MM.dd',
];

$headers = is_array($headers ?? null) ? $headers : [];
$fieldRows = is_array($fieldRows ?? null) ? $fieldRows : [];
$fieldMapping = is_array($fieldMapping ?? null) ? $fieldMapping : [];
$previewRows = is_array($previewRows ?? null) ? $previewRows : [];
$skippedRows = is_array($skippedRows ?? null) ? $skippedRows : [];
$unmappedHeaders = is_array($unmappedHeaders ?? null) ? $unmappedHeaders : [];
$previewSummary = is_array($previewSummary ?? null) ? $previewSummary : [];
$previewHasMoreRows = ! empty($previewHasMoreRows);

$readyCount = (int) ($previewSummary['ready'] ?? 0);
$skippedCount = (int) ($previewSummary['skipped'] ?? 0);
$totalCount = (int) ($previewSummary['total'] ?? 0);
$unmappedCount = count($unmappedHeaders);

$importUrl = site_url('inventory/adjustments/import/' . $adjustmentType);
$sampleUrl = site_url('inventory/adjustments/import/sample/' . $adjustmentType);
$cancelUrl = site_url('inventory/adjustments');
?>

<div class="max-w-5xl mx-auto">
  <div class="bg-white border border-gray-200 rounded-xl shadow-sm overflow-hidden">
    <div class="px-6 py-4 border-b border-gray-200 text-center relative">
      <a href="<?= esc($cancelUrl) ?>" class="absolute right-4 top-4 h-8 w-8 rounded-md text-red-500 hover:bg-red-50 inline-flex items-center justify-center" title="Close">
        <i data-lucide="x" class="w-4 h-4"></i>
      </a>
      <h1 class="text-xl font-semibold text-gray-900"><?= esc($typeLabel) ?> - Select File</h1>
      <div class="mt-4 flex items-center justify-center gap-6 text-sm">
        <div class="inline-flex items-center gap-2 <?= ($isUploadStep || $step1Done) ? 'text-blue-700' : 'text-gray-400' ?>">
          <?php if ($step1Done): ?>
            <span class="h-6 w-6 rounded-full inline-flex items-center justify-center text-xs bg-emerald-500 text-white">
              <i data-lucide="check" class="w-3.5 h-3.5"></i>
            </span>
          <?php else: ?>
            <span class="h-6 w-6 rounded-full inline-flex items-center justify-center text-xs <?= $isUploadStep ? 'bg-blue-600 text-white' : 'border border-gray-300' ?>">1</span>
          <?php endif; ?>
          <span class="font-medium">Configure</span>
        </div>
        <div class="w-14 h-px <?= $step1Done ? 'bg-emerald-400' : 'bg-gray-200' ?>"></div>
        <div class="inline-flex items-center gap-2 <?= ($isMapStep || $step2Done) ? 'text-blue-700' : 'text-gray-400' ?>">
          <?php if ($step2Done): ?>
            <span class="h-6 w-6 rounded-full inline-flex items-center justify-center text-xs bg-emerald-500 text-white">
              <i data-lucide="check" class="w-3.5 h-3.5"></i>
            </span>
          <?php else: ?>
            <span class="h-6 w-6 rounded-full inline-flex items-center justify-center text-xs <?= $isMapStep ? 'bg-blue-600 text-white' : 'border border-gray-300' ?>">2</span>
          <?php endif; ?>
          <span class="font-medium">Map Fields</span>
        </div>
        <div class="w-14 h-px <?= $step2Done ? 'bg-emerald-400' : 'bg-gray-200' ?>"></div>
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
          <?php foreach ((array) $importErrors as $err): ?>
            <div><?= esc((string) $err) ?></div>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>

      <?php if ($isUploadStep): ?>
        <form action="<?= esc($importUrl) ?>" method="post" enctype="multipart/form-data" class="space-y-5">
          <?= csrf_field() ?>
          <input type="hidden" name="step" value="upload">
          <input type="hidden" name="date_format" value="<?= esc($dateFormat) ?>">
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
                  <span id="choose_file_btn_label">Choose File</span>
                  <i data-lucide="chevron-down" class="w-4 h-4"></i>
                </button>
              </div>
              <p id="selected_file_name" class="text-xs text-gray-500">
                Maximum File Size: 25 MB - File Format: CSV or TSV or XLS
              </p>
            </div>
          </div>

          <p class="text-sm text-gray-600">
            Download a
            <a href="<?= esc($sampleUrl) ?>" class="text-blue-600 hover:underline">sample file</a>
            and compare it to your import file to ensure perfect mapping.
          </p>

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
              <label class="block text-sm font-medium text-gray-700 mb-1">File Delimiter</label>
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
              <li>Date, reference number, reason, item name and account should be present in your file.</li>
              <li>For value adjustments, stock level for the item should be greater than zero.</li>
              <li>You can save field mapping and reuse the same template for future imports.</li>
            </ul>
          </div>

          <div class="mt-2 flex items-center justify-between">
            <button type="submit" class="h-9 px-4 text-sm rounded-md bg-blue-600 text-white hover:bg-blue-700 inline-flex items-center gap-1">
              Next
              <i data-lucide="chevron-right" class="w-4 h-4"></i>
            </button>
            <a href="<?= esc($cancelUrl) ?>" class="h-9 px-4 text-sm rounded-md border border-gray-300 text-gray-700 hover:bg-gray-50 inline-flex items-center">Cancel</a>
          </div>
        </form>
      <?php endif; ?>

      <?php if ($isMapStep): ?>
        <form action="<?= esc($importUrl) ?>" method="post" class="space-y-4">
          <?= csrf_field() ?>
          <input type="hidden" name="step" value="preview_mapped">
          <input type="hidden" name="import_token" value="<?= esc((string) ($token ?? '')) ?>">
          <input type="hidden" name="date_format" id="map_date_format" value="<?= esc($dateFormat) ?>">
          <input type="hidden" name="decimal_format" id="map_decimal_format" value="<?= esc($decimalFormat) ?>">

          <div class="text-sm text-gray-700">
            <span class="font-medium">Your Selected File :</span>
            <span class="font-semibold text-gray-900"><?= esc($selectedFileName !== '' ? $selectedFileName : 'adjustments.csv') ?></span>
          </div>

          <div class="rounded-md border border-blue-100 bg-blue-50 px-3 py-2 text-xs text-blue-800">
            The best match to each field on the selected file has been auto-selected.
          </div>

          <div class="rounded-lg border border-gray-200 bg-gray-50 px-4 py-3">
            <div class="flex items-center justify-between">
              <div class="text-sm font-semibold text-gray-800">Default Data Formats</div>
              <button type="button" id="open_data_format_modal" class="text-xs text-blue-600 hover:underline inline-flex items-center gap-1">
                <i data-lucide="pencil" class="w-3 h-3"></i>
                Edit
              </button>
            </div>
            <div class="mt-3 grid grid-cols-1 sm:grid-cols-2 gap-3 text-xs">
              <div>
                <div class="uppercase tracking-wide text-gray-500">Date</div>
                <div id="map_date_format_label" class="text-sm font-medium text-gray-900"><?= esc($dateFormat) ?></div>
              </div>
              <div>
                <div class="uppercase tracking-wide text-gray-500">Decimal Format</div>
                <div id="map_decimal_format_label" class="text-sm font-medium text-gray-900"><?= esc($decimalFormat) ?></div>
              </div>
            </div>
          </div>

          <div class="bg-white rounded-lg border border-gray-200 p-4 space-y-3">
            <div class="flex items-center justify-between gap-3">
              <h2 class="text-base font-semibold text-gray-900">Others</h2>
              <label class="inline-flex items-center gap-2 text-xs text-gray-600">
                <input type="checkbox" name="save_mapping_template" value="1" <?= $saveMappingTemplate ? 'checked' : '' ?>>
                Save these selections for use during future imports.
              </label>
            </div>

            <div class="overflow-x-auto border border-gray-200 rounded-lg">
              <table class="min-w-full text-xs">
                <thead class="bg-gray-50 text-gray-500">
                  <tr>
                    <th class="px-3 py-2 text-left">System Field</th>
                    <th class="px-3 py-2 text-left">Imported File Headers</th>
                    <th class="px-3 py-2 text-left">Field Format</th>
                  </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                  <?php foreach ($fieldRows as $row): ?>
                    <?php
                    $fieldKey = (string) ($row['key'] ?? '');
                    $fieldLabel = (string) ($row['label'] ?? $fieldKey);
                    $required = ! empty($row['required']);
                    $selectedHeader = (string) ($fieldMapping[$fieldKey] ?? '');
                    ?>
                    <tr>
                      <td class="px-3 py-2 text-gray-700"><?= esc($fieldLabel) ?><?= $required ? ' <span class="text-red-500">*</span>' : '' ?></td>
                      <td class="px-3 py-2">
                        <select name="field_mapping[<?= esc($fieldKey) ?>]" class="w-full md:w-80 h-8 px-2 text-xs rounded-md border border-gray-300">
                          <option value="">Select</option>
                          <?php foreach ($headers as $idx => $header): ?>
                            <option value="<?= (int) $idx ?>" <?= $selectedHeader === (string) $idx ? 'selected' : '' ?>><?= esc((string) $header) ?></option>
                          <?php endforeach; ?>
                        </select>
                      </td>
                      <td class="px-3 py-2">
                        <?php if ($fieldKey === 'date'): ?>
                          <select id="map_date_format_inline" class="w-full md:w-56 h-8 px-2 text-xs rounded-md border border-gray-300">
                            <?php foreach ($dateFormatOptions as $option): ?>
                              <option value="<?= esc($option) ?>" <?= $dateFormat === $option ? 'selected' : '' ?>><?= esc($option) ?></option>
                            <?php endforeach; ?>
                          </select>
                        <?php elseif (in_array($fieldKey, ['adjusted_value', 'quantity_adjusted', 'new_quantity_on_hand', 'cost_price'], true)): ?>
                          <span class="text-gray-600"><?= esc($decimalFormat) ?></span>
                        <?php else: ?>
                          <span class="text-gray-400">-</span>
                        <?php endif; ?>
                      </td>
                    </tr>
                  <?php endforeach; ?>
                </tbody>
              </table>
            </div>
          </div>

          <div class="mt-2 flex items-center justify-between">
            <a href="<?= esc($importUrl) ?>" class="h-9 px-4 text-sm rounded-md border border-gray-300 text-gray-700 hover:bg-gray-50 inline-flex items-center">Previous</a>
            <div class="flex items-center gap-2">
              <button type="submit" class="h-9 px-4 text-sm rounded-md bg-blue-600 text-white hover:bg-blue-700">Next</button>
              <a href="<?= esc($cancelUrl) ?>" class="h-9 px-4 text-sm rounded-md border border-gray-300 text-gray-700 hover:bg-gray-50 inline-flex items-center">Cancel</a>
            </div>
          </div>
        </form>
      <?php endif; ?>

      <?php if ($isPreviewStep): ?>
        <?php
        $nothingReady = $totalCount > 0 && $readyCount === 0;
        ?>
        <form action="<?= esc($importUrl) ?>" method="post" class="space-y-4">
          <?= csrf_field() ?>
          <input type="hidden" name="step" value="import">
          <input type="hidden" name="import_token" value="<?= esc((string) ($token ?? '')) ?>">
          <input type="hidden" name="date_format" value="<?= esc($dateFormat) ?>">
          <input type="hidden" name="decimal_format" value="<?= esc($decimalFormat) ?>">
          <?php if ($saveMappingTemplate): ?>
            <input type="hidden" name="save_mapping_template" value="1">
          <?php endif; ?>
          <?php foreach ($fieldRows as $row): ?>
            <?php
            $fieldKey = (string) ($row['key'] ?? '');
            $mappedHeader = (string) ($fieldMapping[$fieldKey] ?? '');
            ?>
            <?php if ($fieldKey !== '' && $mappedHeader !== ''): ?>
              <input type="hidden" name="field_mapping[<?= esc($fieldKey) ?>]" value="<?= esc($mappedHeader) ?>">
            <?php endif; ?>
          <?php endforeach; ?>

          <div class="text-sm text-gray-700">
            <span class="font-medium">Your Selected File :</span>
            <span class="font-semibold text-gray-900"><?= esc($selectedFileName !== '' ? $selectedFileName : 'adjustments.csv') ?></span>
          </div>

          <div class="rounded-md px-3 py-2 text-sm border <?= $nothingReady ? 'bg-red-50 text-red-700 border-red-200' : 'bg-blue-50 text-blue-700 border-blue-100' ?>">
            <?= $nothingReady ? 'None of the rows can be imported.' : 'Review rows before import.' ?>
          </div>

          <div class="max-w-3xl space-y-2 text-sm">
            <details class="border border-gray-200 rounded-md bg-white" open>
              <summary class="px-3 py-2 cursor-pointer text-gray-800">
                <?= esc($typeLabel) ?> rows that are ready to be imported - <strong><?= $readyCount ?></strong>
              </summary>
            </details>
            <details class="border border-gray-200 rounded-md bg-white" <?= $skippedCount > 0 ? 'open' : '' ?>>
              <summary class="px-3 py-2 cursor-pointer text-gray-800">No. of Records skipped - <strong><?= $skippedCount ?></strong></summary>
              <?php if ($skippedCount > 0): ?>
                <div class="px-3 pb-3 overflow-x-auto">
                  <table class="min-w-full text-xs border border-gray-100">
                    <thead class="bg-gray-50 text-gray-500">
                      <tr>
                        <th class="px-2 py-1.5 text-left">Row</th>
                        <th class="px-2 py-1.5 text-left">Reference</th>
                        <th class="px-2 py-1.5 text-left">Message</th>
                      </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">
                      <?php foreach ($skippedRows as $row): ?>
                        <tr>
                          <td class="px-2 py-1.5"><?= esc((string) ($row['row_number'] ?? '')) ?></td>
                          <td class="px-2 py-1.5"><?= esc((string) ($row['reference_number'] ?? '')) ?></td>
                          <td class="px-2 py-1.5"><?= esc((string) ($row['message'] ?? '')) ?></td>
                        </tr>
                      <?php endforeach; ?>
                    </tbody>
                  </table>
                </div>
              <?php endif; ?>
            </details>
            <details class="border border-gray-200 rounded-md bg-white" <?= $unmappedCount > 0 ? 'open' : '' ?>>
              <summary class="px-3 py-2 cursor-pointer text-gray-800">Unmapped Fields - <strong><?= $unmappedCount ?></strong></summary>
              <?php if ($unmappedCount > 0): ?>
                <div class="px-3 pb-3 text-xs text-gray-700">
                  <ul class="list-disc ml-4 space-y-1">
                    <?php foreach ($unmappedHeaders as $header): ?>
                      <li><?= esc((string) $header) ?></li>
                    <?php endforeach; ?>
                  </ul>
                </div>
              <?php endif; ?>
            </details>
          </div>

          <div class="bg-white rounded-lg border border-gray-200 overflow-hidden">
            <div class="px-4 py-3 border-b border-gray-200 text-sm font-semibold text-gray-800">
              Preview (<?= $totalCount ?>)
            </div>
            <div class="overflow-x-auto">
              <table class="min-w-full text-xs">
                <thead class="bg-gray-50 text-gray-500">
                  <tr>
                    <th class="px-3 py-2 text-left">Row</th>
                    <th class="px-3 py-2 text-left">Reference Number</th>
                    <th class="px-3 py-2 text-left">Item Name</th>
                    <th class="px-3 py-2 text-left">Date</th>
                    <th class="px-3 py-2 text-left">Action</th>
                    <th class="px-3 py-2 text-left">Message</th>
                  </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                  <?php foreach ($previewRows as $row): ?>
                    <?php
                    $status = (string) ($row['status'] ?? '');
                    $badgeClass = 'bg-gray-100 text-gray-700';
                    if ($status === 'ready') {
                      $badgeClass = 'bg-emerald-100 text-emerald-700';
                    } elseif ($status === 'skipped') {
                      $badgeClass = 'bg-amber-100 text-amber-700';
                    }
                    ?>
                    <tr>
                      <td class="px-3 py-2 text-gray-700"><?= esc((string) ($row['row_number'] ?? '')) ?></td>
                      <td class="px-3 py-2 text-gray-800"><?= esc((string) ($row['reference_number'] ?? '')) ?></td>
                      <td class="px-3 py-2 text-gray-800"><?= esc((string) ($row['item_name'] ?? '')) ?></td>
                      <td class="px-3 py-2 text-gray-700"><?= esc((string) ($row['adjustment_date'] ?? '')) ?></td>
                      <td class="px-3 py-2">
                        <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[11px] <?= esc($badgeClass) ?>"><?= esc((string) ($row['action'] ?? '')) ?></span>
                      </td>
                      <td class="px-3 py-2 text-gray-600"><?= esc((string) ($row['message'] ?? '')) ?></td>
                    </tr>
                  <?php endforeach; ?>
                  <?php if ($previewRows === []): ?>
                    <tr>
                      <td colspan="6" class="px-3 py-4 text-center text-gray-400">No records available for preview.</td>
                    </tr>
                  <?php endif; ?>
                </tbody>
              </table>
            </div>
            <?php if ($previewHasMoreRows): ?>
              <div class="px-4 py-2 border-t border-gray-200 text-xs text-gray-500">
                Large file detected. Showing partial rows in preview; remaining rows will also be processed.
              </div>
            <?php endif; ?>
          </div>

          <div class="mt-2 flex items-center justify-between">
            <button type="button" onclick="history.back();" class="h-9 px-4 text-sm rounded-md border border-gray-300 text-gray-700 hover:bg-gray-50 inline-flex items-center">Previous</button>
            <div class="flex items-center gap-2">
              <button type="submit" class="h-9 px-4 text-sm rounded-md bg-blue-600 text-white hover:bg-blue-700 disabled:opacity-50 disabled:cursor-not-allowed" <?= $readyCount <= 0 ? 'disabled' : '' ?>>Import</button>
              <a href="<?= esc($cancelUrl) ?>" class="h-9 px-4 text-sm rounded-md border border-gray-300 text-gray-700 hover:bg-gray-50 inline-flex items-center">Cancel</a>
            </div>
          </div>
        </form>
      <?php endif; ?>
    </div>
  </div>
</div>

<div id="data_format_modal" class="fixed inset-0 z-50 hidden items-center justify-center bg-slate-900/30 px-4">
  <div class="w-full max-w-xl rounded-lg border border-gray-200 bg-white shadow-xl">
    <div class="px-4 py-3 border-b border-gray-200 flex items-center justify-between">
      <h3 class="text-sm font-semibold text-gray-900">Default Data Formats</h3>
      <button type="button" id="close_data_format_modal" class="h-6 w-6 rounded text-red-500 hover:bg-red-50 inline-flex items-center justify-center">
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
              <td class="px-3 py-2 text-gray-700">Date</td>
              <td class="px-3 py-2 text-gray-700">
                <input type="checkbox" id="modal_date_field_level">
              </td>
              <td class="px-3 py-2">
                <select id="modal_date_format" class="w-full h-8 px-2 rounded-md border border-gray-300 text-xs">
                  <?php foreach ($dateFormatOptions as $option): ?>
                    <option value="<?= esc($option) ?>" <?= $dateFormat === $option ? 'selected' : '' ?>><?= esc($option) ?></option>
                  <?php endforeach; ?>
                </select>
              </td>
            </tr>
            <tr>
              <td class="px-3 py-2 text-gray-700">Decimal Format</td>
              <td class="px-3 py-2 text-gray-700">
                <input type="checkbox" id="modal_decimal_field_level">
              </td>
              <td class="px-3 py-2">
                <select id="modal_decimal_format" class="w-full h-8 px-2 rounded-md border border-gray-300 text-xs">
                  <option value="1234567.89" <?= $decimalFormat === '1234567.89' ? 'selected' : '' ?>>1234567.89</option>
                  <option value="1234567,89" <?= $decimalFormat === '1234567,89' ? 'selected' : '' ?>>1234567,89</option>
                </select>
              </td>
            </tr>
          </tbody>
        </table>
      </div>
      <div class="flex items-center gap-2">
        <button type="button" id="save_data_format_modal" class="h-8 px-3 rounded-md bg-blue-600 text-sm text-white hover:bg-blue-700">Save</button>
        <button type="button" id="cancel_data_format_modal" class="h-8 px-3 rounded-md border border-gray-300 text-sm text-gray-700 hover:bg-gray-50">Cancel</button>
      </div>
    </div>
  </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
  const fileInput = document.getElementById('csv_file');
  const chooseBtn = document.getElementById('choose_file_btn');
  const chooseBtnLabel = document.getElementById('choose_file_btn_label');
  const dropArea = document.getElementById('import_drop_area');
  const fileNameText = document.getElementById('selected_file_name');

  const dataFormatModal = document.getElementById('data_format_modal');
  const openDataFormatBtn = document.getElementById('open_data_format_modal');
  const closeDataFormatBtn = document.getElementById('close_data_format_modal');
  const cancelDataFormatBtn = document.getElementById('cancel_data_format_modal');
  const saveDataFormatBtn = document.getElementById('save_data_format_modal');
  const modalDateFormat = document.getElementById('modal_date_format');
  const modalDecimalFormat = document.getElementById('modal_decimal_format');
  const modalDateFieldLevel = document.getElementById('modal_date_field_level');
  const modalDecimalFieldLevel = document.getElementById('modal_decimal_field_level');
  const hiddenDateInput = document.getElementById('map_date_format');
  const mapDateFormatInline = document.getElementById('map_date_format_inline');
  const hiddenDecimalInput = document.getElementById('map_decimal_format');
  const dateLabel = document.getElementById('map_date_format_label');
  const decimalLabel = document.getElementById('map_decimal_format_label');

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

  const syncDataFormatFieldLevelState = () => {
    if (modalDateFormat) {
      modalDateFormat.disabled = !!modalDateFieldLevel?.checked;
    }
    if (modalDecimalFormat) {
      modalDecimalFormat.disabled = !!modalDecimalFieldLevel?.checked;
    }
  };

  const updateFileLabel = (file) => {
    if (chooseBtnLabel) {
      chooseBtnLabel.textContent = file ? 'Replace File' : 'Choose File';
    }
    if (!fileNameText) {
      return;
    }
    if (!file) {
      fileNameText.textContent = 'Maximum File Size: 25 MB - File Format: CSV or TSV or XLS';
      return;
    }
    const cleanedName = (file.name || '').replace(/^_+|_+$/g, '');
    fileNameText.textContent = 'Selected file: ' + (cleanedName || file.name);
  };

  const applyDateFormatSelection = (nextDate) => {
    if (!nextDate) {
      return;
    }
    if (hiddenDateInput) {
      hiddenDateInput.value = nextDate;
    }
    if (dateLabel) {
      dateLabel.textContent = nextDate;
    }
    if (modalDateFormat && modalDateFormat.value !== nextDate) {
      modalDateFormat.value = nextDate;
    }
    if (mapDateFormatInline && mapDateFormatInline.value !== nextDate) {
      mapDateFormatInline.value = nextDate;
    }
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

  openDataFormatBtn?.addEventListener('click', function () {
    syncDataFormatFieldLevelState();
    openModal(dataFormatModal);
  });

  closeDataFormatBtn?.addEventListener('click', function () {
    closeModal(dataFormatModal);
  });

  cancelDataFormatBtn?.addEventListener('click', function () {
    closeModal(dataFormatModal);
  });

  saveDataFormatBtn?.addEventListener('click', function () {
    const nextDate = modalDateFormat?.value || '';
    const nextDecimal = modalDecimalFormat?.value || '';

    applyDateFormatSelection(nextDate);
    if (hiddenDecimalInput) {
      hiddenDecimalInput.value = nextDecimal;
    }
    if (decimalLabel) {
      decimalLabel.textContent = nextDecimal;
    }
    closeModal(dataFormatModal);
  });

  dataFormatModal?.addEventListener('click', function (event) {
    if (event.target === dataFormatModal) {
      closeModal(dataFormatModal);
    }
  });

  modalDateFieldLevel?.addEventListener('change', syncDataFormatFieldLevelState);
  modalDecimalFieldLevel?.addEventListener('change', syncDataFormatFieldLevelState);
  mapDateFormatInline?.addEventListener('change', function () {
    applyDateFormatSelection(mapDateFormatInline.value || '');
  });
  applyDateFormatSelection(hiddenDateInput?.value || '');
  syncDataFormatFieldLevelState();
});
</script>

<?= $this->endSection() ?>
