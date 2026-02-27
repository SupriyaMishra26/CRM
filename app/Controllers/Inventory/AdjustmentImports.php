<?php

namespace App\Controllers\Inventory;

use App\Controllers\BaseController;
use App\Models\Inventory\InventoryAdjustmentModel;
use App\Models\Inventory\ItemModel;
use App\Models\Inventory\StockMovementModel;
use DateTime;

class AdjustmentImports extends BaseController
{
    private const IMPORT_MAX_SIZE = 26214400; // 25 MB

    public function form($type = 'quantity')
    {
        $adjustmentType = $this->sanitizeAdjustmentType((string) $type);

        return view('Inventory/adjustments/import', [
            'title' => ucfirst($adjustmentType) . ' Adjustment - Import',
            'step' => 'upload',
            'adjustmentType' => $adjustmentType,
            'fileDelimiter' => (string) old('file_delimiter', 'comma'),
            'fileEncoding' => (string) old('file_encoding', 'utf-8'),
            'dateFormat' => (string) old('date_format', 'yyyy-MM-dd'),
            'decimalFormat' => (string) old('decimal_format', '1234567.89'),
            'fieldRows' => $this->importFieldRows($adjustmentType),
            'systemFields' => $this->importSystemFields($adjustmentType),
            'selectedFileName' => '',
            'saveMappingTemplate' => ! empty(old('save_mapping_template')) ? 1 : 0,
        ]);
    }

    public function handle($type = 'quantity')
    {
        $adjustmentType = $this->sanitizeAdjustmentType((string) $type);
        $step = strtolower(trim((string) $this->request->getPost('step')));

        if ($step === 'preview_mapped') {
            return $this->handleMappedPreview($adjustmentType);
        }

        if ($step === 'import') {
            return $this->handleCommit($adjustmentType);
        }

        return $this->handleUploadPreview($adjustmentType);
    }

    public function sample($type = 'quantity')
    {
        $adjustmentType = $this->sanitizeAdjustmentType((string) $type);

        if ($adjustmentType === 'value') {
            $rows = [
                ['Date', 'Status', 'Reference Number', 'Reason', 'Description', 'Adjusted Value', 'Item ID', 'SKU', 'Item Name', 'Item Description', 'Project Name', 'Unit', 'Account'],
                ['2026-02-21', 'Adjusted', 'REF-003', 'Inventory Revaluation', 'Market value drop', '-120.00', '', 'CVCV-SKU', 'cvcv', 'Value adjusted by import', '', 'dz', 'Transportation Expense'],
                ['2026-02-21', 'Draft', 'REF-004', 'Price Increase', 'Future revaluation', '240.00', '', 'CVCV-SKU', 'cvcv', 'Draft value adjustment', '', 'dz', 'Transportation Expense'],
            ];
            $fileName = 'sample_value_adjustment.csv';
        } else {
            $rows = [
                ['Date', 'Status', 'Reference Number', 'Reason', 'Description', 'Quantity Adjusted', 'New Quantity on Hand', 'Cost Price', 'Item ID', 'SKU', 'Item Name', 'Item Description', 'Project Name', 'Unit', 'Account'],
                ['2026-02-21', 'Adjusted', 'QTY-001', 'Damaged Goods', 'Damaged in transit', '-2', '8', '3445', '', 'CVCV-SKU', 'cvcv', 'Quantity reduced by import', '', 'dz', 'Transportation Expense'],
                ['2026-02-21', 'Draft', 'QTY-002', 'Stock Gain', 'Received free pieces', '+4', '12', '3445', '', 'CVCV-SKU', 'cvcv', 'Draft quantity adjustment', '', 'dz', 'Transportation Expense'],
            ];
            $fileName = 'sample_quantity_adjustment.csv';
        }

        $stream = fopen('php://temp', 'r+');
        foreach ($rows as $row) {
            fputcsv($stream, $row);
        }
        rewind($stream);
        $csv = (string) stream_get_contents($stream);
        fclose($stream);

        return $this->response
            ->setHeader('Content-Type', 'text/csv')
            ->setHeader('Content-Disposition', 'attachment; filename="' . $fileName . '"')
            ->setBody($csv);
    }

    public function export($type = 'quantity')
    {
        $requestedType = strtolower(trim((string) $type));
        $adjustmentType = in_array($requestedType, ['quantity', 'value', 'all'], true) ? $requestedType : 'all';
        $dateSelection = strtolower(trim((string) $this->request->getGet('date_selection')));
        if (! in_array($dateSelection, ['all', 'period'], true)) {
            $dateSelection = 'all';
        }
        $dateFrom = trim((string) $this->request->getGet('date_from'));
        $dateTo = trim((string) $this->request->getGet('date_to'));
        $filterCriteria = strtolower(trim((string) $this->request->getGet('filter_criteria')));
        if ($filterCriteria === '') {
            $filterCriteria = 'date';
        }
        $fileFormat = $this->resolveExportFormat((string) $this->request->getGet('file_format'));
        $decimalFormat = $this->resolveDecimalFormat((string) $this->request->getGet('decimal_format'));

        $model = new InventoryAdjustmentModel();
        $builder = $model
            ->select('inventory_adjustments.*, items.name AS item_name, items.unit AS item_unit, items.description AS item_description')
            ->join('items', 'items.id = inventory_adjustments.item_id', 'left');

        if ($adjustmentType !== 'all') {
            $builder->where('inventory_adjustments.adjustment_type', $adjustmentType);
        }

        if (
            $dateSelection === 'period'
            && $filterCriteria === 'date'
            && $this->isValidDateYmd($dateFrom)
            && $this->isValidDateYmd($dateTo)
            && $dateFrom <= $dateTo
        ) {
            $builder
                ->where('inventory_adjustments.adjustment_date >=', $dateFrom)
                ->where('inventory_adjustments.adjustment_date <=', $dateTo);
        }

        $rows = $builder
            ->orderBy('inventory_adjustments.adjustment_date', 'DESC')
            ->orderBy('inventory_adjustments.created_at', 'DESC')
            ->findAll(25000);

        $exportRows = [];
        if ($adjustmentType === 'all') {
            $exportRows[] = [
                'Date',
                'Reason',
                'Description',
                'Status',
                'Reference Number',
                'Type',
                'Quantity Adjusted',
                'New Quantity on Hand',
                'Quantity Available',
                'Cost Price',
                'Adjusted Value',
                'Current Value',
                'Changed Value',
                'Item ID',
                'Item Name',
                'Item Description',
                'Unit',
                'Account',
                'Created By',
                'Created Time',
                'Last Modified By',
                'Last Modified Time',
            ];
        } elseif ($adjustmentType === 'value') {
            $exportRows[] = [
                'Date',
                'Reason',
                'Description',
                'Status',
                'Reference Number',
                'Type',
                'Adjusted Value',
                'Current Value',
                'Changed Value',
                'Item ID',
                'Item Name',
                'Item Description',
                'Unit',
                'Account',
                'Created By',
                'Created Time',
                'Last Modified By',
                'Last Modified Time',
            ];
        } else {
            $exportRows[] = [
                'Date',
                'Reason',
                'Description',
                'Status',
                'Reference Number',
                'Type',
                'Quantity Adjusted',
                'New Quantity on Hand',
                'Quantity Available',
                'Cost Price',
                'Item ID',
                'Item Name',
                'Item Description',
                'Unit',
                'Account',
                'Created By',
                'Created Time',
                'Last Modified By',
                'Last Modified Time',
            ];
        }

        foreach ($rows as $row) {
            $rowType = strtolower((string) ($row['adjustment_type'] ?? 'quantity'));
            $isValueRow = $rowType === 'value';
            $typeLabel = $isValueRow ? 'Value' : 'Quantity';

            if ($adjustmentType === 'all') {
                $exportRows[] = [
                    (string) ($row['adjustment_date'] ?? ''),
                    (string) ($row['reason'] ?? ''),
                    (string) ($row['description'] ?? ''),
                    ucfirst((string) ($row['status'] ?? 'draft')),
                    (string) ($row['reference_number'] ?? ''),
                    $typeLabel,
                    $isValueRow ? '' : $this->formatExportNumber((float) ($row['quantity_adjusted'] ?? 0), $decimalFormat),
                    $isValueRow ? '' : $this->formatExportNumber((float) ($row['new_quantity_on_hand'] ?? 0), $decimalFormat),
                    $isValueRow ? '' : $this->formatExportNumber((float) ($row['quantity_available'] ?? 0), $decimalFormat),
                    $isValueRow ? '' : $this->formatExportNumber((float) ($row['cost_price'] ?? 0), $decimalFormat),
                    $isValueRow ? $this->formatExportNumber((float) ($row['adjusted_value'] ?? 0), $decimalFormat) : '',
                    $isValueRow ? $this->formatExportNumber((float) ($row['current_value'] ?? 0), $decimalFormat) : '',
                    $isValueRow ? $this->formatExportNumber((float) ($row['changed_value'] ?? 0), $decimalFormat) : '',
                    (string) ((int) ($row['item_id'] ?? 0)),
                    (string) ($row['item_name'] ?? ''),
                    (string) ($row['item_description'] ?? ''),
                    (string) ($row['item_unit'] ?? ''),
                    (string) ($row['adjustment_account'] ?? ''),
                    (string) ($row['created_by'] ?? ''),
                    (string) ($row['created_at'] ?? ''),
                    (string) ($row['updated_by'] ?? ''),
                    (string) ($row['updated_at'] ?? ''),
                ];
                continue;
            }

            if ($adjustmentType === 'value') {
                $exportRows[] = [
                    (string) ($row['adjustment_date'] ?? ''),
                    (string) ($row['reason'] ?? ''),
                    (string) ($row['description'] ?? ''),
                    ucfirst((string) ($row['status'] ?? 'draft')),
                    (string) ($row['reference_number'] ?? ''),
                    'Value',
                    $this->formatExportNumber((float) ($row['adjusted_value'] ?? 0), $decimalFormat),
                    $this->formatExportNumber((float) ($row['current_value'] ?? 0), $decimalFormat),
                    $this->formatExportNumber((float) ($row['changed_value'] ?? 0), $decimalFormat),
                    (string) ((int) ($row['item_id'] ?? 0)),
                    (string) ($row['item_name'] ?? ''),
                    (string) ($row['item_description'] ?? ''),
                    (string) ($row['item_unit'] ?? ''),
                    (string) ($row['adjustment_account'] ?? ''),
                    (string) ($row['created_by'] ?? ''),
                    (string) ($row['created_at'] ?? ''),
                    (string) ($row['updated_by'] ?? ''),
                    (string) ($row['updated_at'] ?? ''),
                ];
                continue;
            }

            $exportRows[] = [
                (string) ($row['adjustment_date'] ?? ''),
                (string) ($row['reason'] ?? ''),
                (string) ($row['description'] ?? ''),
                ucfirst((string) ($row['status'] ?? 'draft')),
                (string) ($row['reference_number'] ?? ''),
                'Quantity',
                $this->formatExportNumber((float) ($row['quantity_adjusted'] ?? 0), $decimalFormat),
                $this->formatExportNumber((float) ($row['new_quantity_on_hand'] ?? 0), $decimalFormat),
                $this->formatExportNumber((float) ($row['quantity_available'] ?? 0), $decimalFormat),
                $this->formatExportNumber((float) ($row['cost_price'] ?? 0), $decimalFormat),
                (string) ((int) ($row['item_id'] ?? 0)),
                (string) ($row['item_name'] ?? ''),
                (string) ($row['item_description'] ?? ''),
                (string) ($row['item_unit'] ?? ''),
                (string) ($row['adjustment_account'] ?? ''),
                (string) ($row['created_by'] ?? ''),
                (string) ($row['created_at'] ?? ''),
                (string) ($row['updated_by'] ?? ''),
                (string) ($row['updated_at'] ?? ''),
            ];
        }

        $fileName = 'inventory-' . $adjustmentType . '-adjustments-' . date('Ymd-His') . '.' . $fileFormat;
        return $this->csvResponse($fileName, $exportRows, $fileFormat);
    }

    private function csvResponse(string $filename, array $rows, string $format = 'csv')
    {
        $stream = fopen('php://temp', 'r+');
        foreach ($rows as $row) {
            fputcsv($stream, $row);
        }
        rewind($stream);
        $csv = (string) stream_get_contents($stream);
        fclose($stream);

        $contentType = 'text/csv; charset=UTF-8';
        if ($format === 'xls') {
            $contentType = 'application/vnd.ms-excel; charset=UTF-8';
        } elseif ($format === 'xlsx') {
            $contentType = 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet; charset=UTF-8';
        }

        return $this->response
            ->setHeader('Content-Type', $contentType)
            ->setHeader('Content-Disposition', 'attachment; filename="' . $filename . '"')
            ->setBody($csv);
    }

    private function resolveExportFormat(string $value): string
    {
        $value = strtolower(trim($value));
        return in_array($value, ['csv', 'xls', 'xlsx'], true) ? $value : 'csv';
    }

    private function resolveDecimalFormat(string $value): string
    {
        $value = trim($value);
        return in_array($value, ['1234567.89', '1,234,567.89', '12,34,567.89'], true) ? $value : '1234567.89';
    }

    private function formatExportNumber(float $value, string $decimalFormat): string
    {
        if ($decimalFormat === '1,234,567.89') {
            return number_format($value, 2, '.', ',');
        }

        if ($decimalFormat === '12,34,567.89') {
            return $this->formatIndianNumber($value);
        }

        return number_format($value, 2, '.', '');
    }

    private function formatIndianNumber(float $value): string
    {
        $formatted = number_format($value, 2, '.', '');
        [$intPart, $fractionPart] = array_pad(explode('.', $formatted, 2), 2, '00');

        $negative = str_starts_with($intPart, '-');
        $intPart = ltrim($intPart, '-');
        if (strlen($intPart) <= 3) {
            $grouped = $intPart;
        } else {
            $lastThree = substr($intPart, -3);
            $rest = substr($intPart, 0, -3);
            $restGrouped = preg_replace('/\B(?=(\d{2})+(?!\d))/', ',', $rest) ?? $rest;
            $grouped = $restGrouped . ',' . $lastThree;
        }

        return ($negative ? '-' : '') . $grouped . '.' . $fractionPart;
    }

    private function isValidDateYmd(string $value): bool
    {
        if ($value === '') {
            return false;
        }

        $dt = DateTime::createFromFormat('Y-m-d', $value);
        return $dt !== false && $dt->format('Y-m-d') === $value;
    }

    private function handleUploadPreview(string $adjustmentType)
    {
        $file = $this->request->getFile('csv_file');
        if (! $file || ! $file->isValid()) {
            return redirect()->back()->withInput()->with('import_error', 'Please upload a valid file.');
        }

        $clientName = (string) $file->getClientName();
        $extension = $this->normalizeImportFileExtension($clientName);
        if ($extension === '') {
            $rawExtension = $this->rawImportFileExtension($clientName);
            $rawExtension = strtolower((string) (preg_replace('/[^a-z0-9]/', '', $rawExtension) ?? $rawExtension));
            $rawExtension = $rawExtension !== '' ? $rawExtension : 'unknown';
            return redirect()->back()->withInput()->with(
                'import_error',
                'File types with extension ' . $rawExtension . ' are not supported. Supported: csv, tsv, txt, xls.'
            );
        }

        if ((int) $file->getSize() > self::IMPORT_MAX_SIZE) {
            return redirect()->back()->withInput()->with('import_error', 'File size cannot exceed 25 MB.');
        }

        $delimiterInput = (string) $this->request->getPost('file_delimiter');
        $delimiter = $this->importDelimiterFromInput($delimiterInput);
        $encoding = $this->sanitizeImportEncoding((string) $this->request->getPost('file_encoding'));
        $dateFormat = $this->sanitizeDateFormat((string) $this->request->getPost('date_format'));
        $decimalFormat = $this->sanitizeDecimalFormat((string) $this->request->getPost('decimal_format'));

        $uploadDir = WRITEPATH . 'uploads';
        $tempName = 'adjustments_import_' . $adjustmentType . '_' . date('Ymd_His') . '_' . bin2hex(random_bytes(6)) . '.csv';
        $file->move($uploadDir, $tempName, true);
        $fullPath = $uploadDir . DIRECTORY_SEPARATOR . $tempName;

        $handle = fopen($fullPath, 'r');
        if (! $handle) {
            return redirect()->back()->withInput()->with('import_error', 'Unable to read uploaded file.');
        }

        $headers = fgetcsv($handle, 0, $delimiter);
        if (! is_array($headers) || $headers === []) {
            fclose($handle);
            @unlink($fullPath);
            return redirect()->back()->withInput()->with('import_error', 'Header row is missing.');
        }

        $headers = array_map(fn($h): string => $this->convertToUtf8((string) $h, $encoding), $headers);
        $previewRows = [];
        while (($row = fgetcsv($handle, 0, $delimiter)) !== false && count($previewRows) < 8) {
            if ($this->isImportRowEmpty($row)) {
                continue;
            }
            $converted = [];
            foreach ($row as $value) {
                $converted[] = $this->convertToUtf8((string) $value, $encoding);
            }
            if (count($converted) < count($headers)) {
                $converted = array_pad($converted, count($headers), '');
            }
            $previewRows[] = $converted;
        }
        fclose($handle);

        $token = bin2hex(random_bytes(12));
        $autoMapping = $this->autoMapImportFields($headers, $adjustmentType);
        $savedTemplate = (array) (session($this->mappingTemplateKey($adjustmentType)) ?? []);
        foreach ($headers as $idx => $header) {
            $k = $this->normalizeImportKey($header);
            if (isset($savedTemplate[$k]) && $savedTemplate[$k] !== '') {
                $autoMapping[$idx] = $savedTemplate[$k];
            }
        }
        $autoMapping = $this->dedupeImportMapping($autoMapping);

        session()->set($this->importContextKey($token), [
            'path' => $fullPath,
            'headers' => $headers,
            'delimiter' => $delimiter,
            'delimiter_ui' => $delimiterInput !== '' ? $delimiterInput : 'comma',
            'encoding' => $encoding,
            'adjustment_type' => $adjustmentType,
            'original_name' => $this->sanitizeImportDisplayFilename($clientName),
            'date_format' => $dateFormat,
            'decimal_format' => $decimalFormat,
        ]);

        $fieldMapping = $this->mappingByField($autoMapping);
        return view('Inventory/adjustments/import', [
            'title' => ucfirst($adjustmentType) . ' Adjustment - Import',
            'step' => 'map',
            'token' => $token,
            'adjustmentType' => $adjustmentType,
            'headers' => $headers,
            'previewRows' => $previewRows,
            'mapping' => $autoMapping,
            'fieldMapping' => $fieldMapping,
            'systemFields' => $this->importSystemFields($adjustmentType),
            'fieldRows' => $this->importFieldRows($adjustmentType),
            'fileDelimiter' => $delimiterInput !== '' ? $delimiterInput : 'comma',
            'fileEncoding' => $encoding,
            'dateFormat' => $dateFormat,
            'decimalFormat' => $decimalFormat,
            'selectedFileName' => $this->sanitizeImportDisplayFilename($clientName),
            'saveMappingTemplate' => 0,
        ]);
    }

    private function handleMappedPreview(string $adjustmentType)
    {
        $token = trim((string) $this->request->getPost('import_token'));
        $contextKey = $this->importContextKey($token);
        $context = session($contextKey);
        if (! is_array($context) || empty($context['path']) || ! is_file((string) $context['path'])) {
            return redirect()->to(site_url('inventory/adjustments/import/' . $adjustmentType))
                ->with('import_error', 'Import session expired. Please upload the file again.');
        }

        $headers = is_array($context['headers'] ?? null) ? $context['headers'] : [];
        $postedFieldMapping = $this->request->getPost('field_mapping') ?? [];
        [$mapping, $mappingFormatErrors] = $this->normalizeSubmittedImportMapping($headers, $postedFieldMapping, $adjustmentType);

        $mappingErrors = array_merge($mappingFormatErrors, $this->validateImportMapping($mapping, $adjustmentType));
        $dateFormat = $this->sanitizeDateFormat((string) $this->request->getPost('date_format'));
        $decimalFormat = $this->sanitizeDecimalFormat((string) $this->request->getPost('decimal_format'));
        if ($mappingErrors !== []) {
            return $this->renderImportMapView($context, $token, $mapping, $adjustmentType, implode(' ', $mappingErrors), $dateFormat, $decimalFormat);
        }

        $preview = $this->buildImportPreviewResult($context, $headers, $mapping, $adjustmentType, $dateFormat, $decimalFormat);
        $fieldMapping = $this->mappingByField($mapping);
        $unmappedHeaders = $this->resolveUnmappedHeaders($headers, $mapping);
        $saveMappingTemplate = ! empty($this->request->getPost('save_mapping_template')) ? 1 : 0;

        return view('Inventory/adjustments/import', [
            'title' => ucfirst($adjustmentType) . ' Adjustment - Import',
            'step' => 'preview',
            'token' => $token,
            'adjustmentType' => $adjustmentType,
            'mapping' => $mapping,
            'fieldMapping' => $fieldMapping,
            'systemFields' => $this->importSystemFields($adjustmentType),
            'fieldRows' => $this->importFieldRows($adjustmentType),
            'previewSummary' => $preview['summary'],
            'previewRows' => $preview['rows'],
            'previewHasMoreRows' => $preview['has_more_rows'],
            'skippedRows' => $preview['skipped_rows'],
            'unmappedHeaders' => $unmappedHeaders,
            'selectedFileName' => $this->sanitizeImportDisplayFilename((string) ($context['original_name'] ?? '')),
            'saveMappingTemplate' => $saveMappingTemplate,
            'dateFormat' => $dateFormat,
            'decimalFormat' => $decimalFormat,
        ]);
    }

    private function handleCommit(string $adjustmentType)
    {
        $token = trim((string) $this->request->getPost('import_token'));
        $contextKey = $this->importContextKey($token);
        $context = session($contextKey);
        if (! is_array($context) || empty($context['path']) || ! is_file((string) $context['path'])) {
            return redirect()->to(site_url('inventory/adjustments/import/' . $adjustmentType))
                ->with('import_error', 'Import session expired. Please upload the file again.');
        }

        $headers = is_array($context['headers'] ?? null) ? $context['headers'] : [];
        $postedFieldMapping = $this->request->getPost('field_mapping') ?? [];
        [$mapping, $mappingFormatErrors] = $this->normalizeSubmittedImportMapping($headers, $postedFieldMapping, $adjustmentType);
        $dateFormat = $this->sanitizeDateFormat((string) $this->request->getPost('date_format'));
        $decimalFormat = $this->sanitizeDecimalFormat((string) $this->request->getPost('decimal_format'));
        $mappingErrors = array_merge($mappingFormatErrors, $this->validateImportMapping($mapping, $adjustmentType));
        if ($mappingErrors !== []) {
            return $this->renderImportMapView($context, $token, $mapping, $adjustmentType, implode(' ', $mappingErrors), $dateFormat, $decimalFormat);
        }

        $handle = fopen((string) $context['path'], 'r');
        if (! $handle) {
            return redirect()->to(site_url('inventory/adjustments/import/' . $adjustmentType))
                ->with('import_error', 'Unable to read import file.');
        }

        $delimiter = (string) ($context['delimiter'] ?? ',');
        $encoding = (string) ($context['encoding'] ?? 'utf-8');
        fgetcsv($handle, 0, $delimiter);

        $created = 0;
        $skipped = 0;
        $errors = [];
        $rowNum = 1;
        while (($row = fgetcsv($handle, 0, $delimiter)) !== false) {
            $rowNum++;
            if ($this->isImportRowEmpty($row)) {
                continue;
            }
            if (count($row) < count($headers)) {
                $row = array_pad($row, count($headers), '');
            }

            $mapped = $this->mapRowToImportFields($row, $headers, $mapping, $encoding);
            $validation = $this->validateImportedRow($mapped, $adjustmentType, $rowNum, $dateFormat, $decimalFormat);
            if ($validation['status'] !== 'ready') {
                $skipped++;
                $errors[] = 'Row ' . $rowNum . ': ' . (string) ($validation['message'] ?? 'Skipped.');
                continue;
            }

            $importResult = $this->importPreparedRow((array) ($validation['prepared'] ?? []), $adjustmentType);
            if ($importResult !== null) {
                $skipped++;
                $errors[] = 'Row ' . $rowNum . ': ' . $importResult;
                continue;
            }

            $created++;
        }
        fclose($handle);

        @unlink((string) $context['path']);
        session()->remove($contextKey);

        if (! empty($this->request->getPost('save_mapping_template'))) {
            $template = [];
            foreach ($headers as $idx => $header) {
                $template[$this->normalizeImportKey((string) $header)] = (string) ($mapping[$idx] ?? '');
            }
            session()->set($this->mappingTemplateKey($adjustmentType), $template);
        }

        return redirect()->to(site_url('inventory/adjustments/import/' . $adjustmentType))
            ->with('import_success', 'Import complete: ' . $created . ' imported, ' . $skipped . ' skipped.')
            ->with('import_errors', $errors);
    }

    private function importPreparedRow(array $prepared, string $adjustmentType): ?string
    {
        $db = db_connect();
        $db->transBegin();

        $itemModel = new ItemModel();
        $movementModel = new StockMovementModel();
        $adjustmentModel = new InventoryAdjustmentModel();

        $item = (array) ($prepared['item'] ?? []);
        $itemId = (int) ($prepared['item_id'] ?? 0);
        $status = (string) ($prepared['status'] ?? 'draft');
        $currentStock = (int) ($prepared['current_stock'] ?? 0);
        $adjustmentDate = (string) ($prepared['adjustment_date'] ?? date('Y-m-d'));
        $adjustmentAccount = (string) ($prepared['adjustment_account'] ?? '');
        $reason = (string) ($prepared['reason'] ?? '');
        $referenceNumber = (string) ($prepared['reference_number'] ?? '');
        $description = (string) ($prepared['description'] ?? '');
        $quantityAdjusted = isset($prepared['quantity_adjusted']) ? (int) $prepared['quantity_adjusted'] : null;
        $newQuantityOnHand = isset($prepared['new_quantity_on_hand']) ? (int) $prepared['new_quantity_on_hand'] : null;
        $costPrice = isset($prepared['cost_price']) ? (float) $prepared['cost_price'] : null;
        $currentValue = isset($prepared['current_value']) ? (float) $prepared['current_value'] : null;
        $changedValue = isset($prepared['changed_value']) ? (float) $prepared['changed_value'] : null;
        $adjustedValue = isset($prepared['adjusted_value']) ? (float) $prepared['adjusted_value'] : null;

        $appliedMovementId = null;
        if ($status === 'adjusted') {
            if ($adjustmentType === 'quantity' && $quantityAdjusted !== null && $quantityAdjusted !== 0) {
                $direction = $quantityAdjusted > 0 ? 'in' : 'out';
                $movementQty = abs($quantityAdjusted);
                if ($direction === 'out' && $movementQty > $currentStock) {
                    $db->transRollback();
                    return 'Insufficient stock for quantity reduction.';
                }

                $inserted = $movementModel->insert([
                    'item_id' => $itemId,
                    'warehouse_id' => $this->normalizeWarehouseId($item['default_warehouse_id'] ?? null),
                    'direction' => $direction,
                    'quantity' => $movementQty,
                    'source_type' => 'inventory_adjustment_quantity',
                    'source_id' => null,
                    'note' => $this->buildAdjustmentMovementNote(
                        $adjustmentType,
                        $adjustmentAccount,
                        $reason,
                        $referenceNumber !== '' ? $referenceNumber : null,
                        $description !== '' ? $description : null,
                        $quantityAdjusted,
                        $costPrice,
                        null
                    ),
                    'created_at' => $adjustmentDate . ' ' . date('H:i:s'),
                ]);
                if ($inserted === false) {
                    $db->transRollback();
                    return 'Unable to save quantity movement.';
                }
                $appliedMovementId = (int) $movementModel->getInsertID();

                if ($costPrice !== null) {
                    $itemModel->update($itemId, [
                        'purchase_rate' => number_format($costPrice, 2, '.', ''),
                        'opening_stock_rate' => number_format($costPrice, 2, '.', ''),
                    ]);
                }
            }

            if ($adjustmentType === 'value' && $changedValue !== null && $currentStock > 0) {
                $newCostPrice = max(0.0, $changedValue / $currentStock);
                $itemModel->update($itemId, [
                    'purchase_rate' => number_format($newCostPrice, 2, '.', ''),
                    'opening_stock_rate' => number_format($newCostPrice, 2, '.', ''),
                ]);
            }
        }

        $inserted = $adjustmentModel->insert([
            'item_id' => $itemId,
            'adjustment_type' => $adjustmentType,
            'status' => $status,
            'adjustment_date' => $adjustmentDate,
            'adjustment_account' => $adjustmentAccount,
            'reference_number' => $referenceNumber !== '' ? $referenceNumber : null,
            'reason' => $reason,
            'description' => $description !== '' ? $description : null,
            'quantity_available' => $adjustmentType === 'quantity' ? number_format((float) $currentStock, 2, '.', '') : null,
            'new_quantity_on_hand' => $adjustmentType === 'quantity' && $newQuantityOnHand !== null ? number_format((float) $newQuantityOnHand, 2, '.', '') : null,
            'quantity_adjusted' => $adjustmentType === 'quantity' && $quantityAdjusted !== null ? number_format((float) $quantityAdjusted, 2, '.', '') : null,
            'cost_price' => $adjustmentType === 'quantity' && $costPrice !== null ? number_format((float) $costPrice, 2, '.', '') : null,
            'current_value' => $adjustmentType === 'value' && $currentValue !== null ? number_format((float) $currentValue, 2, '.', '') : null,
            'changed_value' => $adjustmentType === 'value' && $changedValue !== null ? number_format((float) $changedValue, 2, '.', '') : null,
            'adjusted_value' => $adjustmentType === 'value' && $adjustedValue !== null ? number_format((float) $adjustedValue, 2, '.', '') : null,
            'applied_movement_id' => $appliedMovementId,
        ]);

        if ($inserted === false) {
            $db->transRollback();
            return 'Unable to save inventory adjustment row.';
        }

        if (! $db->transStatus()) {
            $db->transRollback();
            return 'Unable to save imported row.';
        }

        $db->transCommit();
        return null;
    }

    private function validateImportedRow(array $mapped, string $adjustmentType, int $rowNum, string $dateFormat, string $decimalFormat): array
    {
        $itemModel = new ItemModel();

        $dateValue = trim((string) ($mapped['date'] ?? ''));
        $adjustmentDate = $this->parseDateByFormat($dateValue, $dateFormat);
        if ($adjustmentDate === null) {
            return $this->skipResult($rowNum, (string) ($mapped['reference_number'] ?? ''), 'Date is invalid or missing.');
        }

        $referenceNumber = trim((string) ($mapped['reference_number'] ?? ''));
        if ($referenceNumber === '') {
            return $this->skipResult($rowNum, '', 'Reference Number is required.');
        }

        $reason = trim((string) ($mapped['reason'] ?? ''));
        if ($reason === '') {
            return $this->skipResult($rowNum, $referenceNumber, 'Reason is required.');
        }

        $account = trim((string) ($mapped['account'] ?? ''));
        if ($account === '') {
            return $this->skipResult($rowNum, $referenceNumber, 'Account is required.');
        }

        $item = null;
        $itemId = (int) trim((string) ($mapped['item_id'] ?? '0'));
        $itemSku = trim((string) ($mapped['sku'] ?? ''));
        $itemName = trim((string) ($mapped['item_name'] ?? ''));
        if ($itemId > 0) {
            $item = $itemModel->find($itemId);
        }
        if (! is_array($item) && $itemSku !== '') {
            $matchedBySku = db_connect()
                ->query('SELECT * FROM items WHERE LOWER(sku) = ? LIMIT 1', [strtolower($itemSku)])
                ->getRowArray();
            $item = is_array($matchedBySku) ? $matchedBySku : null;
        }
        if (! is_array($item) && $itemName !== '') {
            $matched = db_connect()
                ->query('SELECT * FROM items WHERE LOWER(name) = ? LIMIT 1', [strtolower($itemName)])
                ->getRowArray();
            $item = is_array($matched) ? $matched : null;
        }
        if (! is_array($item)) {
            return $this->skipResult($rowNum, $referenceNumber, 'This item is not available in this organization.');
        }
        if (empty($item['track_inventory'])) {
            return $this->skipResult($rowNum, $referenceNumber, 'Selected item is not an inventory item.');
        }

        $resolvedItemId = (int) ($item['id'] ?? 0);
        if ($resolvedItemId <= 0) {
            return $this->skipResult($rowNum, $referenceNumber, 'Selected item is invalid.');
        }

        $status = $this->sanitizeRowStatus((string) ($mapped['status'] ?? 'draft'));
        $description = trim((string) ($mapped['description'] ?? ''));
        if ($description === '') {
            $description = trim((string) ($mapped['item_description'] ?? ''));
        }
        if (mb_strlen($reason) > 191) {
            return $this->skipResult($rowNum, $referenceNumber, 'Reason cannot exceed 191 characters.');
        }
        if (mb_strlen($referenceNumber) > 100) {
            return $this->skipResult($rowNum, $referenceNumber, 'Reference Number cannot exceed 100 characters.');
        }
        if ($description !== '' && mb_strlen($description) > 500) {
            return $this->skipResult($rowNum, $referenceNumber, 'Description cannot exceed 500 characters.');
        }

        $currentStock = $this->getCurrentStock($resolvedItemId);
        $currentCostPrice = (float) ($item['purchase_rate'] ?? $item['opening_stock_rate'] ?? 0);
        $currentValue = $currentStock * $currentCostPrice;

        $quantityAdjusted = null;
        $newQuantityOnHand = null;
        $costPrice = null;
        $adjustedValue = null;
        $changedValue = null;

        if ($adjustmentType === 'quantity') {
            $quantityAdjustedRaw = trim((string) ($mapped['quantity_adjusted'] ?? ''));
            $newQuantityRaw = trim((string) ($mapped['new_quantity_on_hand'] ?? ''));
            $costPriceRaw = trim((string) ($mapped['cost_price'] ?? ''));

            if ($quantityAdjustedRaw === '' && $newQuantityRaw === '') {
                return $this->skipResult($rowNum, $referenceNumber, 'Please enter adjustment quantity.');
            }

            if ($quantityAdjustedRaw !== '') {
                if (! preg_match('/^[+-]?\d+$/', $quantityAdjustedRaw)) {
                    return $this->skipResult($rowNum, $referenceNumber, 'Quantity Adjusted must be a whole number.');
                }
                $quantityAdjusted = (int) $quantityAdjustedRaw;
            }
            if ($newQuantityRaw !== '') {
                if (! preg_match('/^\d+$/', $newQuantityRaw)) {
                    return $this->skipResult($rowNum, $referenceNumber, 'New Quantity on hand must be a whole number.');
                }
                $newQuantityOnHand = (int) $newQuantityRaw;
            }
            if ($quantityAdjusted === null && $newQuantityOnHand !== null) {
                $quantityAdjusted = $newQuantityOnHand - $currentStock;
            }
            if ($newQuantityOnHand === null && $quantityAdjusted !== null) {
                $newQuantityOnHand = $currentStock + $quantityAdjusted;
            }
            if ($newQuantityOnHand !== ($currentStock + (int) $quantityAdjusted)) {
                return $this->skipResult($rowNum, $referenceNumber, 'Quantity Adjusted and New Quantity on hand do not match.');
            }
            if ($newQuantityOnHand < 0) {
                return $this->skipResult($rowNum, $referenceNumber, 'New Quantity on hand cannot be negative.');
            }
            if ((int) $quantityAdjusted === 0) {
                return $this->skipResult($rowNum, $referenceNumber, 'Transactions cannot be created with Zero Quantity.');
            }

            if ($costPriceRaw !== '') {
                $parsedCost = $this->parseDecimalByFormat($costPriceRaw, $decimalFormat);
                if ($parsedCost === null) {
                    return $this->skipResult($rowNum, $referenceNumber, 'Cost Price must be numeric.');
                }
                if ($parsedCost < 0) {
                    return $this->skipResult($rowNum, $referenceNumber, 'Cost Price cannot be negative.');
                }
                $costPrice = $parsedCost;
            }
        } else {
            if ($currentStock <= 0) {
                return $this->skipResult($rowNum, $referenceNumber, 'Oops! Value Adjustment cannot be done if the stock level is zero.');
            }

            $adjustedValueRaw = trim((string) ($mapped['adjusted_value'] ?? ''));
            if ($adjustedValueRaw === '') {
                return $this->skipResult($rowNum, $referenceNumber, 'Adjusted Value is required.');
            }

            $adjustedValue = $this->parseDecimalByFormat($adjustedValueRaw, $decimalFormat);
            if ($adjustedValue === null) {
                return $this->skipResult($rowNum, $referenceNumber, 'Adjusted Value must be numeric.');
            }
            if (abs($adjustedValue) < 0.00001) {
                return $this->skipResult($rowNum, $referenceNumber, 'Adjusted Value cannot be zero.');
            }

            $changedValue = $currentValue + $adjustedValue;
            if ($changedValue < 0) {
                return $this->skipResult($rowNum, $referenceNumber, 'Changed Value cannot be negative.');
            }
        }

        return [
            'status' => 'ready',
            'action' => $status === 'adjusted' ? 'Adjusted' : 'Draft',
            'message' => 'Ready to import',
            'prepared' => [
                'item' => $item,
                'item_id' => $resolvedItemId,
                'status' => $status,
                'adjustment_date' => $adjustmentDate,
                'adjustment_account' => $account,
                'reference_number' => $referenceNumber,
                'reason' => $reason,
                'description' => $description,
                'current_stock' => $currentStock,
                'current_cost_price' => $currentCostPrice,
                'current_value' => $currentValue,
                'quantity_adjusted' => $quantityAdjusted,
                'new_quantity_on_hand' => $newQuantityOnHand,
                'cost_price' => $costPrice,
                'changed_value' => $changedValue,
                'adjusted_value' => $adjustedValue,
            ],
            'reference_number' => $referenceNumber,
            'item_name' => (string) ($item['name'] ?? ''),
            'adjustment_date' => $adjustmentDate,
        ];
    }

    private function buildImportPreviewResult(array $context, array $headers, array $mapping, string $adjustmentType, string $dateFormat, string $decimalFormat): array
    {
        $filePath = (string) ($context['path'] ?? '');
        $handle = fopen($filePath, 'r');
        if (! $handle) {
            return [
                'summary' => ['total' => 0, 'ready' => 0, 'skipped' => 0],
                'rows' => [],
                'has_more_rows' => false,
                'skipped_rows' => [],
            ];
        }

        $delimiter = (string) ($context['delimiter'] ?? ',');
        $encoding = (string) ($context['encoding'] ?? 'utf-8');
        fgetcsv($handle, 0, $delimiter);

        $rows = [];
        $skippedRows = [];
        $total = 0;
        $ready = 0;
        $skipped = 0;
        $rowNum = 1;
        $maxPreviewRows = 120;

        while (($row = fgetcsv($handle, 0, $delimiter)) !== false) {
            $rowNum++;
            if ($this->isImportRowEmpty($row)) {
                continue;
            }
            $total++;
            if (count($row) < count($headers)) {
                $row = array_pad($row, count($headers), '');
            }

            $mapped = $this->mapRowToImportFields($row, $headers, $mapping, $encoding);
            $validation = $this->validateImportedRow($mapped, $adjustmentType, $rowNum, $dateFormat, $decimalFormat);
            $rowResult = [
                'row_number' => $rowNum,
                'reference_number' => (string) ($validation['reference_number'] ?? ''),
                'item_name' => (string) ($validation['item_name'] ?? (string) ($mapped['item_name'] ?? '')),
                'adjustment_date' => (string) ($validation['adjustment_date'] ?? (string) ($mapped['date'] ?? '')),
                'status' => (string) ($validation['status'] ?? 'skipped'),
                'action' => (string) ($validation['action'] ?? 'Skipped'),
                'message' => (string) ($validation['message'] ?? ''),
            ];

            if ($validation['status'] === 'ready') {
                $ready++;
            } else {
                $skipped++;
                if (count($skippedRows) < 150) {
                    $skippedRows[] = $rowResult;
                }
            }

            if (count($rows) < $maxPreviewRows) {
                $rows[] = $rowResult;
            }
        }
        fclose($handle);

        return [
            'summary' => ['total' => $total, 'ready' => $ready, 'skipped' => $skipped],
            'rows' => $rows,
            'has_more_rows' => $total > count($rows),
            'skipped_rows' => $skippedRows,
        ];
    }

    private function renderImportMapView(array $context, string $token, array $mapping, string $adjustmentType, string $errorMessage, string $dateFormat, string $decimalFormat)
    {
        $headers = is_array($context['headers'] ?? null) ? $context['headers'] : [];
        $previewRows = [];
        $filePath = (string) ($context['path'] ?? '');
        if ($filePath !== '' && is_file($filePath)) {
            $handle = fopen($filePath, 'r');
            if ($handle) {
                fgetcsv($handle, 0, (string) ($context['delimiter'] ?? ','));
                while (($row = fgetcsv($handle, 0, (string) ($context['delimiter'] ?? ','))) !== false && count($previewRows) < 8) {
                    if ($this->isImportRowEmpty($row)) {
                        continue;
                    }
                    if (count($row) < count($headers)) {
                        $row = array_pad($row, count($headers), '');
                    }
                    $previewRows[] = $row;
                }
                fclose($handle);
            }
        }

        return view('Inventory/adjustments/import', [
            'title' => ucfirst($adjustmentType) . ' Adjustment - Import',
            'step' => 'map',
            'token' => $token,
            'adjustmentType' => $adjustmentType,
            'headers' => $headers,
            'previewRows' => $previewRows,
            'mapping' => $mapping,
            'fieldMapping' => $this->mappingByField($mapping),
            'systemFields' => $this->importSystemFields($adjustmentType),
            'fieldRows' => $this->importFieldRows($adjustmentType),
            'selectedFileName' => $this->sanitizeImportDisplayFilename((string) ($context['original_name'] ?? '')),
            'import_error' => $errorMessage,
            'dateFormat' => $dateFormat,
            'decimalFormat' => $decimalFormat,
            'saveMappingTemplate' => ! empty($this->request->getPost('save_mapping_template')) ? 1 : 0,
        ]);
    }

    private function resolveUnmappedHeaders(array $headers, array $mapping): array
    {
        $unmapped = [];
        foreach ($headers as $idx => $header) {
            if (trim((string) ($mapping[$idx] ?? '')) === '') {
                $unmapped[] = (string) $header;
            }
        }
        return $unmapped;
    }

    private function importFieldRows(string $adjustmentType): array
    {
        if ($adjustmentType === 'value') {
            return [
                ['key' => 'date', 'label' => 'Date', 'required' => true],
                ['key' => 'status', 'label' => 'Status'],
                ['key' => 'reference_number', 'label' => 'Reference Number', 'required' => true],
                ['key' => 'reason', 'label' => 'Reason', 'required' => true],
                ['key' => 'description', 'label' => 'Description'],
                ['key' => 'adjusted_value', 'label' => 'Adjusted Value', 'required' => true],
                ['key' => 'item_id', 'label' => 'Item ID'],
                ['key' => 'sku', 'label' => 'SKU'],
                ['key' => 'item_name', 'label' => 'Item Name', 'required' => true],
                ['key' => 'item_description', 'label' => 'Item Description'],
                ['key' => 'project_name', 'label' => 'Project Name'],
                ['key' => 'unit', 'label' => 'Unit'],
                ['key' => 'account', 'label' => 'Account', 'required' => true],
            ];
        }

        return [
            ['key' => 'date', 'label' => 'Date', 'required' => true],
            ['key' => 'status', 'label' => 'Status'],
            ['key' => 'reference_number', 'label' => 'Reference Number', 'required' => true],
            ['key' => 'reason', 'label' => 'Reason', 'required' => true],
            ['key' => 'description', 'label' => 'Description'],
            ['key' => 'quantity_adjusted', 'label' => 'Quantity Adjusted'],
            ['key' => 'new_quantity_on_hand', 'label' => 'New Quantity on Hand'],
            ['key' => 'cost_price', 'label' => 'Cost Price'],
            ['key' => 'item_id', 'label' => 'Item ID'],
            ['key' => 'sku', 'label' => 'SKU'],
            ['key' => 'item_name', 'label' => 'Item Name', 'required' => true],
            ['key' => 'item_description', 'label' => 'Item Description'],
            ['key' => 'unit', 'label' => 'Unit'],
            ['key' => 'account', 'label' => 'Account', 'required' => true],
            ['key' => 'project_name', 'label' => 'Project Name'],
        ];
    }

    private function importSystemFields(string $adjustmentType): array
    {
        $fields = [
            '' => 'Select',
            'date' => 'Date',
            'status' => 'Status',
            'reference_number' => 'Reference Number',
            'reason' => 'Reason',
            'description' => 'Description',
            'item_id' => 'Item ID',
            'sku' => 'SKU',
            'item_name' => 'Item Name',
            'item_description' => 'Item Description',
            'project_name' => 'Project Name',
            'unit' => 'Unit',
            'account' => 'Account',
        ];

        if ($adjustmentType === 'value') {
            $fields['adjusted_value'] = 'Adjusted Value';
        } else {
            $fields['quantity_adjusted'] = 'Quantity Adjusted';
            $fields['new_quantity_on_hand'] = 'New Quantity on Hand';
            $fields['cost_price'] = 'Cost Price';
        }

        return $fields;
    }

    private function autoMapImportFields(array $headers, string $adjustmentType): array
    {
        $mapping = [];
        $aliases = [
            'date' => 'date',
            'status' => 'status',
            'reference_number' => 'reference_number',
            'reference_no' => 'reference_number',
            'reference' => 'reference_number',
            'ref' => 'reference_number',
            'reason' => 'reason',
            'description' => 'description',
            'quantity_adjusted' => 'quantity_adjusted',
            'new_quantity_on_hand' => 'new_quantity_on_hand',
            'cost_price' => 'cost_price',
            'adjusted_value' => 'adjusted_value',
            'item_id' => 'item_id',
            'sku' => 'sku',
            'item_sku' => 'sku',
            'item_name' => 'item_name',
            'item_description' => 'item_description',
            'project_name' => 'project_name',
            'unit' => 'unit',
            'account' => 'account',
        ];

        $systemFields = $this->importSystemFields($adjustmentType);
        $usedFields = [];
        $normalizedHeaders = [];

        foreach ($headers as $idx => $header) {
            $normalizedHeaders[$idx] = $this->normalizeImportKey((string) $header);
            $mapping[$idx] = '';
            $normalized = $normalizedHeaders[$idx];
            if ($normalized !== '' && isset($systemFields[$normalized]) && ! isset($usedFields[$normalized])) {
                $mapping[$idx] = $normalized;
                $usedFields[$normalized] = true;
            }
        }

        foreach ($headers as $idx => $header) {
            if (($mapping[$idx] ?? '') !== '') {
                continue;
            }
            $normalized = $normalizedHeaders[$idx] ?? $this->normalizeImportKey((string) $header);
            $candidate = $aliases[$normalized] ?? '';
            if ($candidate !== '' && isset($systemFields[$candidate]) && ! isset($usedFields[$candidate])) {
                $mapping[$idx] = $candidate;
                $usedFields[$candidate] = true;
            }
        }

        return $mapping;
    }

    private function validateImportMapping(array $mapping, string $adjustmentType): array
    {
        $errors = [];
        $allowedFields = array_keys($this->importSystemFields($adjustmentType));
        $normalizedMapping = [];
        foreach ($mapping as $index => $field) {
            $field = trim((string) $field);
            $normalizedMapping[$index] = $field;
            if ($field === '') {
                continue;
            }
            if (! in_array($field, $allowedFields, true)) {
                $errors[] = 'Invalid mapping field selected at column ' . ((int) $index + 1) . '.';
            }
        }

        $usedFields = array_values(array_filter($normalizedMapping, static fn($value): bool => $value !== ''));
        $duplicateCounts = array_count_values($usedFields);
        $duplicateLabels = [];
        foreach ($duplicateCounts as $field => $count) {
            if ($count > 1) {
                $duplicateLabels[] = $this->importSystemFields($adjustmentType)[$field] ?? $field;
            }
        }
        if ($duplicateLabels !== []) {
            $errors[] = 'A field can be mapped only once. Duplicate mappings: ' . implode(', ', $duplicateLabels) . '.';
        }

        foreach (['date', 'reference_number', 'reason', 'item_name', 'account'] as $requiredField) {
            if (! in_array($requiredField, $usedFields, true)) {
                $errors[] = 'Mapping is missing required field: ' . ($this->importSystemFields($adjustmentType)[$requiredField] ?? $requiredField) . '.';
            }
        }

        if ($adjustmentType === 'value' && ! in_array('adjusted_value', $usedFields, true)) {
            $errors[] = 'Mapping is missing required field: Adjusted Value.';
        }

        return $errors;
    }

    private function normalizeSubmittedImportMapping(array $headers, $fieldMappingInput, string $adjustmentType): array
    {
        $errors = [];
        $normalized = [];
        $allowedFields = array_keys($this->importSystemFields($adjustmentType));
        if (! is_array($fieldMappingInput)) {
            return [[], ['Please map the file fields before continuing.']];
        }

        $usedHeaderIndexes = [];
        foreach ($fieldMappingInput as $field => $headerSelection) {
            $field = trim((string) $field);
            if ($field === '' || ! in_array($field, $allowedFields, true)) {
                continue;
            }

            $headerSelection = trim((string) $headerSelection);
            if ($headerSelection === '') {
                continue;
            }

            $headerIndex = $this->resolveImportHeaderIndex($headerSelection, $headers);
            if ($headerIndex === null) {
                $errors[] = 'Invalid imported header selected for field: ' . $field . '.';
                continue;
            }

            if (isset($usedHeaderIndexes[$headerIndex])) {
                $currentLabel = $this->importSystemFields($adjustmentType)[$field] ?? $field;
                $existingField = $usedHeaderIndexes[$headerIndex];
                $existingLabel = $this->importSystemFields($adjustmentType)[$existingField] ?? $existingField;
                $errors[] = "Imported header '" . $headers[$headerIndex] . "' is mapped multiple times ({$existingLabel}, {$currentLabel}).";
                continue;
            }

            $usedHeaderIndexes[$headerIndex] = $field;
            $normalized[$headerIndex] = $field;
        }

        ksort($normalized);
        return [$normalized, $errors];
    }

    private function resolveImportHeaderIndex(string $selection, array $headers): ?int
    {
        if (ctype_digit($selection)) {
            $index = (int) $selection;
            return array_key_exists($index, $headers) ? $index : null;
        }

        $needle = $this->normalizeImportKey($selection);
        foreach ($headers as $index => $header) {
            if ($this->normalizeImportKey((string) $header) === $needle) {
                return (int) $index;
            }
        }

        return null;
    }

    private function mappingByField(array $mapping): array
    {
        $byField = [];
        foreach ($mapping as $headerIndex => $field) {
            $field = trim((string) $field);
            if ($field === '' || isset($byField[$field])) {
                continue;
            }
            $byField[$field] = (string) $headerIndex;
        }
        return $byField;
    }

    private function dedupeImportMapping(array $mapping): array
    {
        $seen = [];
        foreach ($mapping as $headerIndex => $field) {
            $field = trim((string) $field);
            if ($field === '') {
                $mapping[$headerIndex] = '';
                continue;
            }
            if (isset($seen[$field])) {
                $mapping[$headerIndex] = '';
                continue;
            }
            $seen[$field] = true;
            $mapping[$headerIndex] = $field;
        }

        return $mapping;
    }

    private function importContextKey(string $token): string
    {
        return 'adjustments_import_context_' . $token;
    }

    private function mappingTemplateKey(string $adjustmentType): string
    {
        return 'adjustments_import_mapping_template_' . $adjustmentType;
    }

    private function sanitizeAdjustmentType(string $value): string
    {
        $value = strtolower(trim($value));
        return in_array($value, ['quantity', 'value'], true) ? $value : 'quantity';
    }

    private function rawImportFileExtension(string $filename): string
    {
        $filename = trim($filename);
        if ($filename === '') {
            return '';
        }

        return strtolower((string) pathinfo($filename, PATHINFO_EXTENSION));
    }

    private function normalizeImportFileExtension(string $filename): string
    {
        $ext = $this->rawImportFileExtension($filename);
        if ($ext === '') {
            return '';
        }

        $ext = preg_replace('/[^a-z0-9]/', '', $ext) ?? '';
        if ($ext === '') {
            return '';
        }

        return in_array($ext, ['csv', 'tsv', 'txt', 'xls'], true) ? $ext : '';
    }

    private function sanitizeImportDisplayFilename(string $filename): string
    {
        $filename = trim($filename);
        if ($filename === '') {
            return '';
        }

        $filename = preg_replace('/^_+|_+$/', '', $filename) ?? $filename;
        return trim($filename);
    }

    private function sanitizeImportEncoding(string $value): string
    {
        $value = strtolower(trim($value));
        return in_array($value, ['utf-8', 'iso-8859-1', 'windows-1252'], true) ? $value : 'utf-8';
    }

    private function sanitizeDateFormat(string $value): string
    {
        $value = trim((string) preg_replace('/\s+/', ' ', trim($value)));
        $lookup = [
            'yyyy-mm-dd' => 'yyyy-MM-dd',
            'yyyy/mm/dd' => 'yyyy/MM/dd',
            'dd.mm.yy' => 'dd.MM.yy',
            'mm/dd/yyyy' => 'MM/dd/yyyy',
            'dd.mm.yyyy' => 'dd.MM.yyyy',
            'yyyymmdd' => 'yyyyMMdd',
            'mm-dd-yyyy' => 'MM-dd-yyyy',
            'mm.dd.yy' => 'MM.dd.yy',
            'dd mmm yy' => 'dd MMM yy',
            'yyyy.mm.dd' => 'yyyy.MM.dd',
            'dd-mm-yy' => 'dd-MM-yy',
            'dd/mmm/yyyy' => 'dd/MMM/yyyy',
            'dd/mm/yyyy' => 'dd/MM/yyyy',
            'mm.dd.yyyy' => 'MM.dd.yyyy',
            'dd-mm-yyyy' => 'dd-MM-yyyy',
            'dd/mm/yy' => 'dd/MM/yy',
            'dd mmm yyyy' => 'dd MMM yyyy',
            'mm/dd/yy' => 'MM/dd/yy',
            'yy.mm.dd' => 'yy.MM.dd',
        ];
        $normalized = strtolower($value);
        return $lookup[$normalized] ?? 'yyyy-MM-dd';
    }

    private function sanitizeDecimalFormat(string $value): string
    {
        $value = trim($value);
        return in_array($value, ['1234567.89', '1234567,89'], true) ? $value : '1234567.89';
    }

    private function importDelimiterFromInput(string $value): string
    {
        $value = strtolower(trim($value));
        if ($value === 'tab') {
            return "\t";
        }
        if ($value === 'semicolon') {
            return ';';
        }

        return ',';
    }

    private function isImportRowEmpty(array $row): bool
    {
        foreach ($row as $value) {
            if (trim((string) $value) !== '') {
                return false;
            }
        }
        return true;
    }

    private function mapRowToImportFields(array $row, array $headers, array $mapping, string $encoding): array
    {
        $mapped = [];
        foreach ($headers as $idx => $header) {
            $field = trim((string) ($mapping[$idx] ?? ''));
            if ($field === '') {
                continue;
            }
            $mapped[$field] = $this->convertToUtf8((string) ($row[$idx] ?? ''), $encoding);
        }

        return $mapped;
    }

    private function sanitizeRowStatus(string $value): string
    {
        $value = strtolower(trim($value));
        if (in_array($value, ['adjusted', 'converted', 'posted', 'final'], true)) {
            return 'adjusted';
        }
        return 'draft';
    }

    private function parseDateByFormat(string $value, string $format): ?string
    {
        $value = trim($value);
        if ($value === '') {
            return null;
        }

        $format = $this->sanitizeDateFormat($format);
        $formatMap = [
            'yyyy-MM-dd' => 'Y-m-d',
            'yyyy/MM/dd' => 'Y/m/d',
            'dd.MM.yy' => 'd.m.y',
            'dd/MM/yyyy' => 'd/m/Y',
            'MM/dd/yyyy' => 'm/d/Y',
            'dd.MM.yyyy' => 'd.m.Y',
            'yyyyMMdd' => 'Ymd',
            'MM.dd.yy' => 'm.d.y',
            'dd MMM yy' => 'd M y',
            'yyyy.MM.dd' => 'Y.m.d',
            'dd-MM-yy' => 'd-m-y',
            'dd/MMM/yyyy' => 'd/M/Y',
            'MM.dd.yyyy' => 'm.d.Y',
            'dd/MM/yy' => 'd/m/y',
            'dd MMM yyyy' => 'd M Y',
            'MM/dd/yy' => 'm/d/y',
            'yy.MM.dd' => 'y.m.d',
            'dd-MM-yyyy' => 'd-m-Y',
            'MM-dd-yyyy' => 'm-d-Y',
        ];
        $phpFormat = $formatMap[$format] ?? 'Y-m-d';
        $date = DateTime::createFromFormat('!' . $phpFormat, $value);
        if (! $date) {
            return null;
        }
        $roundTrip = $date->format($phpFormat);
        $isMonthNameFormat = in_array($format, ['dd MMM yy', 'dd MMM yyyy', 'dd/MMM/yyyy'], true);
        if ((! $isMonthNameFormat && $roundTrip !== $value) || ($isMonthNameFormat && strcasecmp($roundTrip, $value) !== 0)) {
            return null;
        }

        return $date->format('Y-m-d');
    }

    private function parseDecimalByFormat(string $value, string $decimalFormat): ?float
    {
        $value = trim($value);
        if ($value === '') {
            return null;
        }

        if ($decimalFormat === '1234567,89') {
            $value = str_replace('.', '', $value);
            $value = str_replace(',', '.', $value);
        } else {
            $value = str_replace(',', '', $value);
        }

        if (! is_numeric($value)) {
            return null;
        }

        return (float) $value;
    }

    private function getCurrentStock(int $itemId, ?int $warehouseId = null): int
    {
        $movementModel = new StockMovementModel();
        $builder = $movementModel
            ->select(
                "SUM(CASE WHEN direction = 'in' THEN quantity ELSE 0 END) AS qty_in,
                SUM(CASE WHEN direction = 'out' THEN quantity ELSE 0 END) AS qty_out"
            )
            ->where('item_id', $itemId);

        if ($warehouseId !== null) {
            $builder->where('warehouse_id', $warehouseId);
        }

        $row = $builder->first();
        return (int) ($row['qty_in'] ?? 0) - (int) ($row['qty_out'] ?? 0);
    }

    private function normalizeWarehouseId($warehouseId): ?int
    {
        if ($warehouseId === null || $warehouseId === '') {
            return null;
        }

        $warehouseId = (int) $warehouseId;
        return $warehouseId > 0 ? $warehouseId : null;
    }

    private function buildAdjustmentMovementNote(
        string $adjustmentType,
        string $account,
        string $reason,
        ?string $referenceNumber,
        ?string $description,
        ?int $quantityAdjusted,
        ?float $costPrice,
        ?float $adjustedValue
    ): string {
        $parts = [
            'Adjustment Type: ' . ($adjustmentType === 'quantity' ? 'Quantity' : 'Value'),
            'Account: ' . $account,
            'Reason: ' . $reason,
        ];
        if ($referenceNumber !== null) {
            $parts[] = 'Reference Number: ' . $referenceNumber;
        }
        if ($quantityAdjusted !== null) {
            $parts[] = 'Quantity Adjusted: ' . sprintf('%+d', $quantityAdjusted);
        }
        if ($costPrice !== null) {
            $parts[] = 'Cost Price: ' . number_format($costPrice, 2, '.', '');
        }
        if ($adjustedValue !== null) {
            $parts[] = 'Adjusted Value: ' . number_format($adjustedValue, 2, '.', '');
        }
        if ($description !== null) {
            $parts[] = 'Description: ' . $description;
        }
        return implode(' | ', $parts);
    }

    private function skipResult(int $rowNum, string $referenceNumber, string $message): array
    {
        return [
            'status' => 'skipped',
            'action' => 'Skipped',
            'message' => $message,
            'prepared' => null,
            'reference_number' => $referenceNumber,
            'item_name' => '',
            'adjustment_date' => '',
            'row_number' => $rowNum,
        ];
    }

    private function normalizeImportKey(string $value): string
    {
        $key = strtolower(trim($value));
        $key = str_replace([' ', '-', '/', '\\', '#'], '_', $key);
        $key = preg_replace('/[^a-z0-9_]/', '', $key) ?? $key;
        return trim($key, '_');
    }

    private function convertToUtf8(string $value, string $sourceEncoding): string
    {
        if ($sourceEncoding === 'utf-8' || $value === '') {
            return trim($value);
        }

        $converted = @iconv(strtoupper($sourceEncoding), 'UTF-8//IGNORE', $value);
        if ($converted === false && function_exists('mb_convert_encoding')) {
            $converted = @mb_convert_encoding($value, 'UTF-8', strtoupper($sourceEncoding));
        }

        return is_string($converted) ? trim($converted) : trim($value);
    }
}
