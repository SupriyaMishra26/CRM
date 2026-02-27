<?php

namespace App\Controllers\Inventory;

use App\Controllers\BaseController;
use App\Models\Inventory\ItemModel;
use App\Models\Inventory\ItemPreferenceModel;
use App\Models\Inventory\PriceListItemModel;
use App\Models\Inventory\PriceListModel;

class PriceListImports extends BaseController
{
    private const IMPORT_MAX_SIZE = 26214400; // 25 MB

    private const REQUIRED_FIELDS = [
        'price_list_name',
        'type',
    ];

    public function form($type = 'sales')
    {
        if ($redirect = $this->guardPriceListAccess()) {
            return $redirect;
        }

        $importType = $this->normalizeTypeSegment((string) $type);

        return view('Inventory/price_lists/import', [
            'title' => $importType === 'purchases' ? 'Import Purchase Price Lists' : 'Import Sales Price Lists',
            'importType' => $importType,
            'step' => 'upload',
            'fileDelimiter' => (string) old('file_delimiter', 'comma'),
            'fileEncoding' => (string) old('file_encoding', 'utf-8'),
            'decimalFormat' => (string) old('decimal_format', '1234567.89'),
            'fieldRows' => $this->importFieldRows($importType),
            'systemFields' => $this->importSystemFields($importType),
            'saveMappingTemplate' => ! empty(old('save_mapping_template')) ? 1 : 0,
        ]);
    }

    public function handle($type = 'sales')
    {
        if ($redirect = $this->guardPriceListAccess()) {
            return $redirect;
        }

        $importType = $this->normalizeTypeSegment((string) $type);
        $step = strtolower(trim((string) $this->request->getPost('step')));
        if ($step === 'preview_mapped') {
            return $this->handleMappedPreview($importType);
        }
        if ($step === 'import') {
            return $this->handleImportCommit($importType);
        }

        return $this->handleImportUpload($importType);
    }

    public function sample($type = 'sales')
    {
        if ($redirect = $this->guardPriceListAccess()) {
            return $redirect;
        }

        $importType = $this->normalizeTypeSegment((string) $type);
        $format = strtolower(trim((string) $this->request->getGet('format')));
        if (! in_array($format, ['csv', 'xls'], true)) {
            $format = 'csv';
        }

        $headers = [
            'PriceList Name',
            'Currency Code',
            'Description',
            'PriceList Status',
            'Type',
            'Decimal Place',
            'Rounding Type',
            'Is Increase',
            'Percentage',
            'PriceList Rate',
            'Pricing Scheme',
            'Item Name',
            'Start Quantity',
            'End Quantity',
        ];
        if ($importType === 'sales') {
            array_splice($headers, 13, 0, ['Discount']);
        }

        $defaultType = $importType === 'purchases' ? 'purchases' : 'sales';
        $row1 = [
            'Festive ' . ($importType === 'purchases' ? 'Purchase' : 'Sales'),
            'INR - Indian Rupee',
            'Seasonal import sample row',
            'Active',
            $defaultType,
            '2',
            'nearest_0_10',
            'Yes',
            '10',
            '',
            'Percentage',
            'Recliner Chair',
            '',
            '',
        ];
        $row2 = [
            'VIP ' . ($importType === 'purchases' ? 'Purchase' : 'Sales'),
            'INR - Indian Rupee',
            'Item wise sample row',
            'Active',
            $defaultType,
            '2',
            '',
            '',
            '',
            '299',
            'Individual',
            'Smartphone',
            '1',
            '100',
        ];
        if ($importType === 'sales') {
            array_splice($row1, 13, 0, ['']);
            array_splice($row2, 13, 0, ['5']);
        }
        $rows = [$headers, $row1, $row2];

        $prefix = $importType === 'purchases' ? 'sample_purchase_price_lists' : 'sample_sales_price_lists';
        return $this->csvResponse($prefix . '.' . $format, $rows, $format);
    }

    private function handleImportUpload(string $importType)
    {
        $file = $this->request->getFile('csv_file');
        if (! $file || ! $file->isValid()) {
            return redirect()->back()->withInput()->with('import_error', 'Please upload a valid file.');
        }

        $clientName = (string) $file->getClientName();
        $extension = $this->normalizeImportFileExtension($clientName);
        if ($extension === '') {
            $rawExtension = $this->rawImportFileExtension($clientName);
            $extLabel = $rawExtension !== '' ? $rawExtension : 'unknown';
            return redirect()->back()->withInput()->with('import_error', 'File types with extension ' . $extLabel . ' are not supported.');
        }

        if ((int) $file->getSize() > self::IMPORT_MAX_SIZE) {
            return redirect()->back()->withInput()->with('import_error', 'File size cannot exceed 25 MB.');
        }

        $delimiter = $this->importDelimiterFromInput((string) $this->request->getPost('file_delimiter'));
        $encoding = $this->sanitizeImportEncoding((string) $this->request->getPost('file_encoding'));
        $decimalFormat = $this->sanitizeImportDecimalFormat((string) $this->request->getPost('decimal_format'));

        $uploadDir = WRITEPATH . 'uploads';
        if (! is_dir($uploadDir)) {
            @mkdir($uploadDir, 0775, true);
        }

        $tempName = 'price_lists_import_' . $importType . '_' . date('Ymd_His') . '_' . bin2hex(random_bytes(6)) . '.csv';
        if (! $file->move($uploadDir, $tempName, true)) {
            return redirect()->back()->withInput()->with('import_error', 'Unable to read uploaded file.');
        }

        $tempPath = $uploadDir . DIRECTORY_SEPARATOR . $tempName;
        $handle = @fopen($tempPath, 'rb');
        if (! is_resource($handle)) {
            @unlink($tempPath);
            return redirect()->back()->withInput()->with('import_error', 'Unable to read uploaded file.');
        }

        $headers = fgetcsv($handle, 0, $delimiter);
        if (! is_array($headers)) {
            fclose($handle);
            @unlink($tempPath);
            return redirect()->back()->withInput()->with('import_error', 'Header row is missing.');
        }

        $headers = array_values(array_map(
            fn($header): string => $this->convertToUtf8((string) $header, $encoding),
            $headers
        ));
        if ($headers !== []) {
            $headers[0] = (string) preg_replace('/^\xEF\xBB\xBF/', '', $headers[0]);
        }

        $previewRows = [];
        while (($row = fgetcsv($handle, 0, $delimiter)) !== false && count($previewRows) < 8) {
            if ($this->isImportRowEmpty($row)) {
                continue;
            }

            $converted = [];
            foreach ($headers as $idx => $_header) {
                $converted[] = $this->convertToUtf8((string) ($row[$idx] ?? ''), $encoding);
            }
            $previewRows[] = $converted;
        }
        fclose($handle);

        $token = bin2hex(random_bytes(16));
        $autoMapping = $this->autoMapImportFields($headers, $importType);
        $savedTemplate = (array) (session($this->mappingTemplateKey($importType)) ?? []);
        $systemFields = array_keys($this->importSystemFields($importType));
        foreach ($headers as $idx => $header) {
            if ((string) ($autoMapping[$idx] ?? '') !== '') {
                continue;
            }
            $normalizedHeader = $this->normalizeImportKey((string) $header);
            $candidate = trim((string) ($savedTemplate[$normalizedHeader] ?? ''));
            if ($candidate !== '' && in_array($candidate, $systemFields, true)) {
                $autoMapping[$idx] = $candidate;
            }
        }
        $autoMapping = $this->dedupeImportMapping($autoMapping);

        session()->set($this->importContextKey($token), [
            'path' => $tempPath,
            'headers' => $headers,
            'delimiter' => $delimiter,
            'encoding' => $encoding,
            'type' => $importType,
            'decimal_format' => $decimalFormat,
            'original_name' => $this->sanitizeImportDisplayFilename($clientName),
        ]);

        return view('Inventory/price_lists/import', [
            'title' => $importType === 'purchases' ? 'Import Purchase Price Lists' : 'Import Sales Price Lists',
            'importType' => $importType,
            'step' => 'map',
            'token' => $token,
            'headers' => $headers,
            'previewRows' => $previewRows,
            'mapping' => $autoMapping,
            'fieldMapping' => $this->mappingByField($autoMapping),
            'systemFields' => $this->importSystemFields($importType),
            'fieldRows' => $this->importFieldRows($importType),
            'fileDelimiter' => (string) $this->request->getPost('file_delimiter'),
            'fileEncoding' => (string) $this->request->getPost('file_encoding'),
            'decimalFormat' => $decimalFormat,
            'selectedFileName' => $this->sanitizeImportDisplayFilename($clientName),
            'saveMappingTemplate' => ! empty($this->request->getPost('save_mapping_template')) ? 1 : 0,
        ]);
    }

    private function handleMappedPreview(string $importType)
    {
        $token = trim((string) $this->request->getPost('import_token'));
        $contextKey = $this->importContextKey($token);
        $context = session($contextKey);
        if (! is_array($context) || ! is_file((string) ($context['path'] ?? ''))) {
            return redirect()->to(site_url('inventory/price-lists/import/' . $importType))
                ->with('import_error', 'Import session expired. Please upload the file again.');
        }

        $headers = array_values((array) ($context['headers'] ?? []));
        $postedFieldMapping = $this->request->getPost('field_mapping') ?? [];
        [$mapping, $mappingFormatErrors] = $this->normalizeSubmittedImportMapping($headers, $postedFieldMapping, $importType);

        $decimalFormatInput = trim((string) $this->request->getPost('decimal_format'));
        $decimalFormat = $this->sanitizeImportDecimalFormat($decimalFormatInput !== '' ? $decimalFormatInput : (string) ($context['decimal_format'] ?? ''));
        $mappingErrors = array_merge($mappingFormatErrors, $this->validateImportMapping($mapping, $importType));
        if ($mappingErrors !== []) {
            return $this->renderImportMapView($context, $token, $mapping, $importType, implode(' ', $mappingErrors), $decimalFormat);
        }

        $preview = $this->buildImportPreviewResult($context, $headers, $mapping, $importType, $decimalFormat);
        $fieldMapping = $this->mappingByField($mapping);
        $unmappedHeaders = $this->resolveUnmappedHeaders($headers, $mapping);
        $saveMappingTemplate = ! empty($this->request->getPost('save_mapping_template')) ? 1 : 0;

        return view('Inventory/price_lists/import', [
            'title' => $importType === 'purchases' ? 'Import Purchase Price Lists' : 'Import Sales Price Lists',
            'importType' => $importType,
            'step' => 'preview',
            'token' => $token,
            'headers' => $headers,
            'mapping' => $mapping,
            'fieldMapping' => $fieldMapping,
            'systemFields' => $this->importSystemFields($importType),
            'fieldRows' => $this->importFieldRows($importType),
            'previewSummary' => $preview['summary'],
            'previewRows' => $preview['rows'],
            'previewHasMoreRows' => $preview['has_more_rows'],
            'skippedRows' => $preview['skipped_rows'],
            'unmappedHeaders' => $unmappedHeaders,
            'decimalFormat' => $decimalFormat,
            'selectedFileName' => $this->sanitizeImportDisplayFilename((string) ($context['original_name'] ?? '')),
            'saveMappingTemplate' => $saveMappingTemplate,
        ]);
    }

    private function handleImportCommit(string $importType)
    {
        $token = trim((string) $this->request->getPost('import_token'));
        $contextKey = $this->importContextKey($token);
        $context = session($contextKey);
        if (! is_array($context) || ! is_file((string) ($context['path'] ?? ''))) {
            return redirect()->to(site_url('inventory/price-lists/import/' . $importType))
                ->with('import_error', 'Import session expired. Please upload the file again.');
        }

        $headers = array_values((array) ($context['headers'] ?? []));
        $postedFieldMapping = $this->request->getPost('field_mapping') ?? [];
        [$mapping, $mappingFormatErrors] = $this->normalizeSubmittedImportMapping($headers, $postedFieldMapping, $importType);
        $decimalFormatInput = trim((string) $this->request->getPost('decimal_format'));
        $decimalFormat = $this->sanitizeImportDecimalFormat($decimalFormatInput !== '' ? $decimalFormatInput : (string) ($context['decimal_format'] ?? ''));
        $mappingErrors = array_merge($mappingFormatErrors, $this->validateImportMapping($mapping, $importType));
        if ($mappingErrors !== []) {
            return $this->renderImportMapView($context, $token, $mapping, $importType, implode(' ', $mappingErrors), $decimalFormat);
        }

        $path = (string) ($context['path'] ?? '');
        $delimiter = (string) ($context['delimiter'] ?? ',');
        $encoding = (string) ($context['encoding'] ?? 'utf-8');
        $handle = @fopen($path, 'rb');
        if (! is_resource($handle)) {
            return redirect()->to(site_url('inventory/price-lists/import/' . $importType))
                ->with('import_error', 'Unable to read import file.');
        }

        fgetcsv($handle, 0, $delimiter);

        $itemModel = new ItemModel();
        $items = $itemModel->select('id, name, sales_rate, purchase_rate')->findAll();
        $itemByName = [];
        foreach ($items as $item) {
            $normalizedName = $this->normalizeImportKey((string) ($item['name'] ?? ''));
            if ($normalizedName === '' || isset($itemByName[$normalizedName])) {
                continue;
            }
            $itemByName[$normalizedName] = [
                'id' => (int) ($item['id'] ?? 0),
                'sales_rate' => (float) ($item['sales_rate'] ?? 0),
                'purchase_rate' => (float) ($item['purchase_rate'] ?? 0),
            ];
        }

        $priceListModel = new PriceListModel();
        $priceListItemModel = new PriceListItemModel();

        $priceListIdByKey = [];
        foreach ($priceListModel->select('id, name, type')->findAll() as $row) {
            $key = $this->priceListLookupKey((string) ($row['name'] ?? ''), (string) ($row['type'] ?? 'sales'));
            if ($key !== '') {
                $priceListIdByKey[$key] = (int) ($row['id'] ?? 0);
            }
        }

        $db = db_connect();
        $db->transStart();

        $rowNum = 1;
        $processedRows = 0;
        $createdLists = 0;
        $updatedLists = 0;
        $linkedItems = 0;
        $warnings = [];

        while (($row = fgetcsv($handle, 0, $delimiter)) !== false) {
            $rowNum++;
            if ($this->isImportRowEmpty($row)) {
                continue;
            }

            $mapped = $this->mapRowToImportFields($row, $headers, $mapping, $encoding);
            $validation = $this->validateImportedRow($mapped, $importType, $rowNum, $decimalFormat);
            if (($validation['status'] ?? '') !== 'ready') {
                $message = trim((string) ($validation['message'] ?? 'Skipped.'));
                if ($message !== '') {
                    $warnings[] = 'Row ' . $rowNum . ': ' . $message;
                }
                continue;
            }

            $payload = (array) ($validation['payload'] ?? []);
            $name = trim((string) ($payload['name'] ?? ''));
            $listType = trim((string) ($payload['type'] ?? $importType));
            if ($name === '') {
                $warnings[] = 'Row ' . $rowNum . ': PriceList Name is missing.';
                continue;
            }

            $lookupKey = $this->priceListLookupKey($name, $listType);
            $priceListId = (int) ($priceListIdByKey[$lookupKey] ?? 0);
            if ($priceListId > 0) {
                $updated = $priceListModel->update($priceListId, $payload);
                if ($updated === false) {
                    $warnings[] = 'Row ' . $rowNum . ': Unable to update price list "' . $name . '".';
                    continue;
                }
                $updatedLists++;
            } else {
                $insertPayload = $payload;
                $insertPayload['created_by'] = $this->currentUser();
                $priceListId = (int) $priceListModel->insert($insertPayload);
                if ($priceListId <= 0) {
                    $warnings[] = 'Row ' . $rowNum . ': Unable to create price list "' . $name . '".';
                    continue;
                }
                $priceListIdByKey[$lookupKey] = $priceListId;
                $createdLists++;
            }

            $itemName = trim((string) ($validation['item_name'] ?? ''));
            if ($itemName !== '') {
                $itemKey = $this->normalizeImportKey($itemName);
                $itemRow = $itemByName[$itemKey] ?? null;
                if (is_array($itemRow) && (int) ($itemRow['id'] ?? 0) > 0) {
                    $itemId = (int) $itemRow['id'];
                    $standardRate = $listType === 'purchases'
                        ? (float) ($itemRow['purchase_rate'] ?? 0)
                        : (float) ($itemRow['sales_rate'] ?? 0);
                    $customRate = $this->resolveCustomRate(
                        $standardRate,
                        $validation['price_list_rate'] ?? null,
                        (string) ($payload['item_rate_mode'] ?? 'percentage'),
                        $validation['percentage'] ?? null,
                        (string) ($validation['percentage_type'] ?? 'markup')
                    );

                    $linkPayload = [
                        'standard_rate' => number_format($standardRate, 2, '.', ''),
                        'custom_rate' => number_format($customRate, 2, '.', ''),
                    ];
                    $existingLink = $priceListItemModel
                        ->where('price_list_id', $priceListId)
                        ->where('item_id', $itemId)
                        ->first();

                    if (is_array($existingLink)) {
                        $priceListItemModel->update((int) ($existingLink['id'] ?? 0), $linkPayload);
                    } else {
                        $priceListItemModel->insert($linkPayload + [
                            'price_list_id' => $priceListId,
                            'item_id' => $itemId,
                        ]);
                    }
                    $linkedItems++;
                } else {
                    $warnings[] = 'Row ' . $rowNum . ': Item "' . $itemName . '" not found, association skipped.';
                }
            }

            $processedRows++;
        }

        fclose($handle);

        $db->transComplete();
        if (! $db->transStatus()) {
            return redirect()->to(site_url('inventory/price-lists/import/' . $importType))
                ->with('import_error', 'Unable to import price lists. Please retry.');
        }

        if (! empty($this->request->getPost('save_mapping_template'))) {
            $template = [];
            foreach ($headers as $idx => $header) {
                $template[$this->normalizeImportKey((string) $header)] = (string) ($mapping[$idx] ?? '');
            }
            session()->set($this->mappingTemplateKey($importType), $template);
        }

        if (is_file($path)) {
            @unlink($path);
        }
        session()->remove($contextKey);

        $summary = [
            $processedRows . ' row(s) processed',
            $createdLists . ' price list(s) created',
            $updatedLists . ' price list(s) updated',
            $linkedItems . ' item link(s) updated',
        ];
        if ($warnings !== []) {
            $summary[] = count($warnings) . ' warning(s)';
        }

        return redirect()->to(site_url('inventory/price-lists'))
            ->with('success', 'Import complete: ' . implode(', ', $summary) . '.');
    }

    private function renderImportMapView(array $context, string $token, array $mapping, string $importType, string $errorMessage, string $decimalFormat)
    {
        $headers = array_values((array) ($context['headers'] ?? []));
        $previewRows = [];

        $path = (string) ($context['path'] ?? '');
        if ($path !== '' && is_file($path)) {
            $handle = @fopen($path, 'rb');
            if (is_resource($handle)) {
                fgetcsv($handle, 0, (string) ($context['delimiter'] ?? ','));
                while (($row = fgetcsv($handle, 0, (string) ($context['delimiter'] ?? ','))) !== false && count($previewRows) < 8) {
                    if ($this->isImportRowEmpty($row)) {
                        continue;
                    }
                    $previewRows[] = $row;
                }
                fclose($handle);
            }
        }

        return view('Inventory/price_lists/import', [
            'title' => $importType === 'purchases' ? 'Import Purchase Price Lists' : 'Import Sales Price Lists',
            'importType' => $importType,
            'step' => 'map',
            'token' => $token,
            'headers' => $headers,
            'previewRows' => $previewRows,
            'mapping' => $mapping,
            'fieldMapping' => $this->mappingByField($mapping),
            'systemFields' => $this->importSystemFields($importType),
            'fieldRows' => $this->importFieldRows($importType),
            'fileDelimiter' => (string) ($context['file_delimiter'] ?? 'comma'),
            'fileEncoding' => (string) ($context['file_encoding'] ?? 'utf-8'),
            'decimalFormat' => $decimalFormat,
            'import_error' => $errorMessage,
            'selectedFileName' => $this->sanitizeImportDisplayFilename((string) ($context['original_name'] ?? '')),
            'saveMappingTemplate' => ! empty($this->request->getPost('save_mapping_template')) ? 1 : 0,
        ]);
    }

    private function buildImportPreviewResult(array $context, array $headers, array $mapping, string $importType, string $decimalFormat): array
    {
        $path = (string) ($context['path'] ?? '');
        $delimiter = (string) ($context['delimiter'] ?? ',');
        $encoding = (string) ($context['encoding'] ?? 'utf-8');

        $summary = [
            'total' => 0,
            'ready' => 0,
            'skipped' => 0,
        ];
        $rows = [];
        $skippedRows = [];
        $previewLimit = 200;
        $hasMoreRows = false;

        if ($path === '' || ! is_file($path)) {
            return [
                'summary' => $summary,
                'rows' => [],
                'skipped_rows' => [],
                'has_more_rows' => false,
            ];
        }

        $existingLookup = [];
        $priceListModel = new PriceListModel();
        foreach ($priceListModel->select('name, type')->findAll() as $row) {
            $key = $this->priceListLookupKey((string) ($row['name'] ?? ''), (string) ($row['type'] ?? 'sales'));
            if ($key !== '') {
                $existingLookup[$key] = true;
            }
        }

        $itemLookup = [];
        $itemModel = new ItemModel();
        foreach ($itemModel->select('name')->findAll() as $row) {
            $normalized = $this->normalizeImportKey((string) ($row['name'] ?? ''));
            if ($normalized !== '') {
                $itemLookup[$normalized] = true;
            }
        }

        $handle = @fopen($path, 'rb');
        if (! is_resource($handle)) {
            return [
                'summary' => $summary,
                'rows' => [],
                'skipped_rows' => [],
                'has_more_rows' => false,
            ];
        }

        fgetcsv($handle, 0, $delimiter);
        $rowNum = 1;
        while (($row = fgetcsv($handle, 0, $delimiter)) !== false) {
            $rowNum++;
            if ($this->isImportRowEmpty($row)) {
                continue;
            }
            $summary['total']++;

            $mapped = $this->mapRowToImportFields($row, $headers, $mapping, $encoding);
            $validation = $this->validateImportedRow($mapped, $importType, $rowNum, $decimalFormat);

            if (($validation['status'] ?? '') !== 'ready') {
                $summary['skipped']++;
                $message = (string) ($validation['message'] ?? 'Skipped.');
                $priceListName = (string) ($validation['price_list_name'] ?? (string) ($mapped['price_list_name'] ?? ''));
                $itemName = (string) ($validation['item_name'] ?? (string) ($mapped['item_name'] ?? ''));
                $skippedRows[] = [
                    'row_number' => $rowNum,
                    'price_list_name' => $priceListName,
                    'item_name' => $itemName,
                    'message' => $message,
                ];
                $rows[] = [
                    'row_number' => $rowNum,
                    'price_list_name' => $priceListName,
                    'item_name' => $itemName,
                    'status' => 'skipped',
                    'action' => 'Skip',
                    'message' => $message,
                ];
            } else {
                $summary['ready']++;
                $payload = (array) ($validation['payload'] ?? []);
                $priceListName = (string) ($payload['name'] ?? '');
                $listType = (string) ($payload['type'] ?? $importType);
                $lookupKey = $this->priceListLookupKey($priceListName, $listType);
                $action = isset($existingLookup[$lookupKey]) ? 'Update' : 'Create';
                if (! isset($existingLookup[$lookupKey])) {
                    $existingLookup[$lookupKey] = true;
                }

                $itemName = trim((string) ($validation['item_name'] ?? ''));
                $message = 'Price list is ready to import.';
                if ($itemName !== '') {
                    $itemKey = $this->normalizeImportKey($itemName);
                    if (isset($itemLookup[$itemKey])) {
                        $message = 'Price list and item rate are ready to import.';
                    } else {
                        $message = 'Item not found; price list will be imported without item association.';
                    }
                }

                $rows[] = [
                    'row_number' => $rowNum,
                    'price_list_name' => $priceListName,
                    'item_name' => $itemName,
                    'status' => 'ready',
                    'action' => $action,
                    'message' => $message,
                ];
            }

            if (count($rows) >= $previewLimit) {
                $hasMoreRows = true;
                break;
            }
        }

        fclose($handle);

        return [
            'summary' => $summary,
            'rows' => $rows,
            'skipped_rows' => $skippedRows,
            'has_more_rows' => $hasMoreRows,
        ];
    }

    private function validateImportedRow(array $mapped, string $importType, int $rowNum, string $decimalFormat): array
    {
        $priceListName = trim((string) ($mapped['price_list_name'] ?? ''));
        if ($priceListName === '') {
            return $this->skipResult($rowNum, '', (string) ($mapped['item_name'] ?? ''), 'PriceList Name is required.');
        }
        if (mb_strlen($priceListName) > 191) {
            return $this->skipResult($rowNum, $priceListName, (string) ($mapped['item_name'] ?? ''), 'PriceList Name exceeds 191 characters.');
        }

        $listType = $this->resolveImportTypeFromRow((string) ($mapped['type'] ?? ''), $importType);
        $itemName = trim((string) ($mapped['item_name'] ?? ''));
        $description = trim((string) ($mapped['description'] ?? ''));
        if (mb_strlen($description) > 500) {
            $description = mb_substr($description, 0, 500);
        }

        $status = $this->resolveImportStatus((string) ($mapped['price_list_status'] ?? 'active'));
        $pricingScheme = trim((string) ($mapped['pricing_scheme'] ?? ''));
        $percentage = $this->parseImportDecimalByFormat($mapped['percentage'] ?? '', $decimalFormat);
        $priceListRate = $this->parseImportDecimalByFormat($mapped['price_list_rate'] ?? '', $decimalFormat);
        $itemRateMode = $this->resolveItemRateMode($pricingScheme, $priceListRate, $percentage);

        $percentageType = null;
        $percentageValue = null;
        $roundOffTo = null;
        $currency = null;

        if ($itemRateMode === 'percentage') {
            $percentageType = $this->resolvePercentageType((string) ($mapped['is_increase'] ?? ''));
            $percentageValue = $percentage ?? 0.0;
            $roundOffTo = $this->resolveRoundOffTo((string) ($mapped['rounding_type'] ?? ''));
        } else {
            $currencyRaw = trim((string) ($mapped['currency_code'] ?? ''));
            $currency = $currencyRaw !== '' ? $currencyRaw : 'INR - Indian Rupee';
        }

        $payload = [
            'name' => $priceListName,
            'type' => $listType,
            'item_rate_mode' => $itemRateMode,
            'percentage_type' => $percentageType,
            'percentage_value' => $percentageValue,
            'round_off_to' => $roundOffTo,
            'currency' => $currency,
            'description' => $description !== '' ? $description : null,
            'status' => $status,
            'updated_by' => $this->currentUser(),
        ];

        return [
            'status' => 'ready',
            'row_number' => $rowNum,
            'price_list_name' => $priceListName,
            'item_name' => $itemName,
            'payload' => $payload,
            'percentage' => $percentage,
            'percentage_type' => $percentageType,
            'price_list_rate' => $priceListRate,
        ];
    }

    private function skipResult(int $rowNum, string $priceListName, string $itemName, string $message): array
    {
        return [
            'status' => 'skipped',
            'row_number' => $rowNum,
            'price_list_name' => $priceListName,
            'item_name' => $itemName,
            'message' => $message,
        ];
    }

    private function resolveCustomRate(float $standardRate, ?float $priceListRate, string $itemRateMode, ?float $percentage, string $percentageType): float
    {
        if ($itemRateMode === 'individual') {
            if ($priceListRate !== null) {
                return max(0, $priceListRate);
            }
            return max(0, $standardRate);
        }

        if ($percentage === null) {
            return max(0, $standardRate);
        }

        $multiplier = max(0, $percentage) / 100;
        if ($percentageType === 'markdown') {
            return max(0, $standardRate - ($standardRate * $multiplier));
        }
        return max(0, $standardRate + ($standardRate * $multiplier));
    }

    private function importSystemFields(string $importType = 'sales'): array
    {
        $fields = [
            'price_list_name' => 'PriceList Name',
            'currency_code' => 'Currency Code',
            'description' => 'Description',
            'price_list_status' => 'PriceList Status',
            'type' => 'Type',
            'decimal_place' => 'Decimal Place',
            'rounding_type' => 'Rounding Type',
            'is_increase' => 'Is Increase',
            'percentage' => 'Percentage',
            'price_list_rate' => 'PriceList Rate',
            'pricing_scheme' => 'Pricing Scheme',
            'item_name' => 'Item Name',
            'start_quantity' => 'Start Quantity',
            'end_quantity' => 'End Quantity',
        ];

        if ($importType === 'sales') {
            $fields = array_slice($fields, 0, 13, true)
                + ['discount' => 'Discount']
                + array_slice($fields, 13, null, true);
        }

        return $fields;
    }

    private function importFieldRows(string $importType = 'sales'): array
    {
        $rows = [];
        foreach ($this->importSystemFields($importType) as $key => $label) {
            $rows[] = [
                'key' => $key,
                'label' => $label,
                'required' => in_array($key, self::REQUIRED_FIELDS, true),
            ];
        }

        return $rows;
    }

    private function autoMapImportFields(array $headers, string $importType = 'sales'): array
    {
        $mapping = [];
        $aliases = [
            'pricelistname' => 'price_list_name',
            'name' => 'price_list_name',
            'currencycode' => 'currency_code',
            'currency' => 'currency_code',
            'description' => 'description',
            'priceliststatus' => 'price_list_status',
            'status' => 'price_list_status',
            'type' => 'type',
            'decimalplace' => 'decimal_place',
            'roundingtype' => 'rounding_type',
            'isincrease' => 'is_increase',
            'increase' => 'is_increase',
            'percentage' => 'percentage',
            'pricelistrate' => 'price_list_rate',
            'rate' => 'price_list_rate',
            'pricingscheme' => 'pricing_scheme',
            'itemname' => 'item_name',
            'startquantity' => 'start_quantity',
            'discount' => 'discount',
            'endquantity' => 'end_quantity',
        ];

        $fieldKeys = array_keys($this->importSystemFields($importType));
        foreach ($headers as $idx => $header) {
            $normalized = $this->normalizeImportKey((string) $header);
            if ($normalized === '') {
                $mapping[$idx] = '';
                continue;
            }

            if (isset($aliases[$normalized])) {
                $mapping[$idx] = $aliases[$normalized];
                continue;
            }

            $mapping[$idx] = in_array($normalized, $fieldKeys, true) ? $normalized : '';
        }

        return $mapping;
    }

    private function validateImportMapping(array $mapping, string $importType = 'sales'): array
    {
        $errors = [];
        $allowedFields = array_keys($this->importSystemFields($importType));
        $seen = [];
        $duplicateLabels = [];

        foreach ($mapping as $index => $field) {
            $field = trim((string) $field);
            if ($field === '') {
                continue;
            }
            if (! in_array($field, $allowedFields, true)) {
                $errors[] = 'Invalid mapping field selected at column ' . ((int) $index + 1) . '.';
                continue;
            }
            if (isset($seen[$field])) {
                $duplicateLabels[] = $this->importSystemFields($importType)[$field] ?? $field;
                continue;
            }
            $seen[$field] = true;
        }

        if ($duplicateLabels !== []) {
            $errors[] = 'A field can be mapped only once. Duplicate mappings: ' . implode(', ', $duplicateLabels) . '.';
        }

        foreach (self::REQUIRED_FIELDS as $requiredField) {
            if (! isset($seen[$requiredField])) {
                $errors[] = 'Mapping is missing required field: ' . ($this->importSystemFields($importType)[$requiredField] ?? $requiredField) . '.';
            }
        }

        return $errors;
    }

    private function normalizeSubmittedImportMapping(array $headers, $fieldMappingInput, string $importType = 'sales'): array
    {
        $mapping = array_fill(0, count($headers), '');
        $errors = [];
        $allowedFields = array_keys($this->importSystemFields($importType));
        if (! is_array($fieldMappingInput)) {
            return [$mapping, ['Please map the file fields before continuing.']];
        }

        $usedHeaderIndex = [];
        foreach ($fieldMappingInput as $field => $headerSelection) {
            $field = trim((string) $field);
            if (! in_array($field, $allowedFields, true)) {
                continue;
            }

            $selection = trim((string) $headerSelection);
            if ($selection === '') {
                continue;
            }

            $headerIndex = $this->resolveImportHeaderIndex($selection, $headers);
            if ($headerIndex === null) {
                $errors[] = "Invalid imported header selected for field: {$field}.";
                continue;
            }

            if (isset($usedHeaderIndex[$headerIndex])) {
                $existingField = $usedHeaderIndex[$headerIndex];
                $currentLabel = $this->importSystemFields($importType)[$field] ?? $field;
                $existingLabel = $this->importSystemFields($importType)[$existingField] ?? $existingField;
                $errors[] = "Imported header '" . $headers[$headerIndex] . "' is mapped multiple times ({$existingLabel}, {$currentLabel}).";
                continue;
            }

            $usedHeaderIndex[$headerIndex] = $field;
            $mapping[$headerIndex] = $field;
        }

        return [$this->dedupeImportMapping($mapping), $errors];
    }

    private function resolveImportHeaderIndex(string $selection, array $headers): ?int
    {
        if (preg_match('/^\d+$/', $selection)) {
            $idx = (int) $selection;
            return isset($headers[$idx]) ? $idx : null;
        }

        $needle = $this->normalizeImportKey($selection);
        foreach ($headers as $idx => $header) {
            if ($this->normalizeImportKey((string) $header) === $needle) {
                return (int) $idx;
            }
        }

        return null;
    }

    private function mappingByField(array $mapping): array
    {
        $out = [];
        foreach ($mapping as $headerIndex => $field) {
            $field = trim((string) $field);
            if ($field === '') {
                continue;
            }
            $out[$field] = (string) $headerIndex;
        }
        return $out;
    }

    private function dedupeImportMapping(array $mapping): array
    {
        $seen = [];
        foreach ($mapping as $headerIndex => $field) {
            $field = trim((string) $field);
            if ($field === '' || isset($seen[$field])) {
                $mapping[$headerIndex] = '';
                continue;
            }
            $seen[$field] = true;
            $mapping[$headerIndex] = $field;
        }
        return $mapping;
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

    private function mapRowToImportFields(array $row, array $headers, array $mapping, string $encoding): array
    {
        $mapped = [];
        foreach ($headers as $idx => $_header) {
            $field = trim((string) ($mapping[$idx] ?? ''));
            if ($field === '') {
                continue;
            }
            $mapped[$field] = $this->convertToUtf8((string) ($row[$idx] ?? ''), $encoding);
        }
        return $mapped;
    }

    private function parseImportDecimalByFormat($value, string $decimalFormat): ?float
    {
        $text = trim((string) $value);
        if ($text === '') {
            return null;
        }

        $text = str_replace(["\xc2\xa0", ' '], '', $text);
        if ($decimalFormat === '1234567,89') {
            $text = str_replace('.', '', $text);
            $text = str_replace(',', '.', $text);
        } else {
            $text = str_replace(',', '', $text);
        }

        if (! is_numeric($text)) {
            return null;
        }

        return (float) $text;
    }

    private function resolveItemRateMode(string $pricingScheme, ?float $priceListRate, ?float $percentage): string
    {
        $normalized = $this->normalizeImportKey($pricingScheme);
        if ($normalized !== '') {
            if (str_contains($normalized, 'individual') || str_contains($normalized, 'custom') || str_contains($normalized, 'itemwise')) {
                return 'individual';
            }
            if (str_contains($normalized, 'percentage')) {
                return 'percentage';
            }
        }

        if ($priceListRate !== null) {
            return 'individual';
        }
        if ($percentage !== null) {
            return 'percentage';
        }

        return 'percentage';
    }

    private function resolvePercentageType(string $isIncreaseRaw): string
    {
        $normalized = $this->normalizeImportKey($isIncreaseRaw);
        if ($normalized === '') {
            return 'markup';
        }
        if (in_array($normalized, ['yes', 'true', '1', 'increase', 'markup'], true) || str_contains($normalized, 'increase') || str_contains($normalized, 'markup')) {
            return 'markup';
        }
        return 'markdown';
    }

    private function resolveRoundOffTo(string $raw): ?string
    {
        $normalized = $this->normalizeImportKey($raw);
        if ($normalized === '') {
            return null;
        }

        $supported = [
            'nevermind' => 'never_mind',
            'nearestinteger' => 'nearest_integer',
            'nearest099' => 'nearest_0_99',
            'nearest010' => 'nearest_0_10',
            'nearest050' => 'nearest_0_50',
            'nearest049' => 'nearest_0_49',
            'nearest100' => 'nearest_1_00',
            'decimalplaces' => 'decimal_places',
            'never_mind' => 'never_mind',
            'nearest_integer' => 'nearest_integer',
            'nearest_0_99' => 'nearest_0_99',
            'nearest_0_10' => 'nearest_0_10',
            'nearest_0_50' => 'nearest_0_50',
            'nearest_0_49' => 'nearest_0_49',
            'nearest_1_00' => 'nearest_1_00',
            'decimal_places' => 'decimal_places',
        ];

        return $supported[$normalized] ?? null;
    }

    private function resolveImportTypeFromRow(string $rawType, string $fallback): string
    {
        $normalized = $this->normalizeImportKey($rawType);
        if ($normalized !== '') {
            if (str_contains($normalized, 'purchase')) {
                return 'purchases';
            }
            if (str_contains($normalized, 'sale')) {
                return 'sales';
            }
        }
        return $fallback === 'purchases' ? 'purchases' : 'sales';
    }

    private function resolveImportStatus(string $raw): string
    {
        $normalized = $this->normalizeImportKey($raw);
        if ($normalized === '') {
            return 'active';
        }
        if (str_contains($normalized, 'inactive') || str_contains($normalized, 'disable')) {
            return 'inactive';
        }
        return 'active';
    }

    private function importContextKey(string $token): string
    {
        return 'price_lists_import_context_' . $token;
    }

    private function mappingTemplateKey(string $importType): string
    {
        return 'price_lists_import_mapping_template_' . $importType;
    }

    private function normalizeTypeSegment(string $type): string
    {
        $type = strtolower(trim($type));
        if (in_array($type, ['purchase', 'purchases', 'purchase_price_lists', 'purchase-price-lists'], true)) {
            return 'purchases';
        }
        return 'sales';
    }

    private function rawImportFileExtension(string $filename): string
    {
        $name = basename(str_replace('\\', '/', $filename));
        $ext = strtolower((string) pathinfo($name, PATHINFO_EXTENSION));
        return (string) preg_replace('/[^a-z0-9_]+/', '', $ext);
    }

    private function normalizeImportFileExtension(string $filename): string
    {
        $ext = $this->rawImportFileExtension($filename);
        if ($ext === '') {
            return '';
        }

        foreach (['csv', 'tsv', 'txt', 'xls'] as $allowed) {
            if ($ext === $allowed || str_starts_with($ext, $allowed)) {
                return $allowed;
            }
        }

        return '';
    }

    private function sanitizeImportDisplayFilename(string $filename): string
    {
        $name = basename(str_replace('\\', '/', trim($filename)));
        $name = (string) preg_replace('/^_+/', '', $name);
        $name = (string) preg_replace('/_+$/', '', $name);
        return $name !== '' ? $name : 'price_lists_import.csv';
    }

    private function sanitizeImportEncoding(string $value): string
    {
        $value = strtolower(trim($value));
        return in_array($value, ['utf-8', 'iso-8859-1', 'windows-1252'], true) ? $value : 'utf-8';
    }

    private function sanitizeImportDecimalFormat(string $value): string
    {
        $value = trim($value);
        return in_array($value, ['1234567.89', '1234567,89', '1,234,567.89', '12,34,567.89'], true) ? $value : '1234567.89';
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

    private function convertToUtf8(string $value, string $encoding): string
    {
        if ($encoding === 'utf-8') {
            return $value;
        }

        $converted = @iconv($encoding, 'UTF-8//IGNORE', $value);
        return is_string($converted) ? $converted : $value;
    }

    private function normalizeImportKey(string $value): string
    {
        $value = strtolower(trim($value));
        $value = (string) preg_replace('/[^a-z0-9]+/', '', $value);
        return $value;
    }

    private function priceListLookupKey(string $name, string $type): string
    {
        $normalizedName = $this->normalizeImportKey($name);
        $normalizedType = $this->normalizeTypeSegment($type);
        if ($normalizedName === '') {
            return '';
        }
        return $normalizedName . '|' . $normalizedType;
    }

    private function csvResponse(string $filename, array $rows, string $format = 'csv')
    {
        $stream = fopen('php://temp', 'r+');
        if ($stream === false) {
            return redirect()->back()->with('error', 'Unable to export sample file.');
        }

        foreach ($rows as $row) {
            fputcsv($stream, $row);
        }
        rewind($stream);
        $csv = (string) stream_get_contents($stream);
        fclose($stream);

        $contentType = 'text/csv; charset=UTF-8';
        if ($format === 'xls') {
            $contentType = 'application/vnd.ms-excel; charset=UTF-8';
        }

        return $this->response
            ->setHeader('Content-Type', $contentType)
            ->setHeader('Content-Disposition', 'attachment; filename="' . $filename . '"')
            ->setBody($csv);
    }

    private function guardPriceListAccess()
    {
        $db = db_connect();
        if (! $db->tableExists('price_lists') || ! $db->tableExists('price_list_items')) {
            return redirect()->to(site_url('inventory/items/preferences'))
                ->with('error', 'Price list tables are missing. Please run the latest inventory migrations.');
        }

        if (! $this->isPriceListsEnabled()) {
            return redirect()->to(site_url('inventory/items/preferences'))
                ->with('error', 'Enable Price Lists in Item Preferences to access this page.');
        }

        return null;
    }

    private function isPriceListsEnabled(): bool
    {
        $prefs = $this->itemPreferences();
        return (int) ($prefs['price_lists_enabled'] ?? 0) === 1;
    }

    private function itemPreferences(): array
    {
        $defaults = [
            'price_lists_enabled' => 0,
        ];

        $db = db_connect();
        if (! $db->tableExists('item_preferences')) {
            return $defaults;
        }

        $model = new ItemPreferenceModel();
        $stored = $model->first();
        if (! is_array($stored)) {
            return $defaults;
        }

        return array_merge($defaults, $stored);
    }

    private function currentUser(): string
    {
        $user = trim((string) (session('user_name') ?? session('username') ?? 'User'));
        return $user !== '' ? $user : 'User';
    }
}
