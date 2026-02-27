<?php

namespace App\Controllers\Inventory;

use App\Controllers\BaseController;
use App\Models\Inventory\ItemModel;
use App\Models\Inventory\ItemPreferenceModel;
use App\Models\Inventory\PriceListItemModel;
use App\Models\Inventory\PriceListModel;
use CodeIgniter\Exceptions\PageNotFoundException;

class PriceLists extends BaseController
{
    public function index()
    {
        if ($redirect = $this->guardPriceListAccess()) {
            return $redirect;
        }

        [$type, $status, $query, $sort, $dir] = $this->normalizedFilters();
        $model = new PriceListModel();
        $builder = $model;

        if ($type !== 'all') {
            $builder->where('type', $type);
        }
        if ($status !== 'all') {
            $builder->where('status', $status);
        }
        if ($query !== '') {
            $builder->like('name', $query);
        }

        $sortColumnMap = [
            'name' => 'name',
            'type' => 'type',
            'status' => 'status',
            'created_time' => 'created_at',
            'last_modified_time' => 'updated_at',
        ];
        $sortColumn = $sortColumnMap[$sort] ?? 'created_at';

        $rows = $builder
            ->orderBy($sortColumn, $dir)
            ->orderBy('id', 'DESC')
            ->findAll();

        $itemCountByList = $this->itemCountByPriceListIds(array_map(static fn(array $row): int => (int) ($row['id'] ?? 0), $rows));

        return view('Inventory/price_lists/index', [
            'title' => 'Price Lists',
            'priceLists' => $rows,
            'itemCountByList' => $itemCountByList,
            'filterType' => $type,
            'filterStatus' => $status,
            'searchQuery' => $query,
            'sortField' => $sort,
            'sortDir' => $dir,
        ]);
    }

    public function create()
    {
        if ($redirect = $this->guardPriceListAccess()) {
            return $redirect;
        }

        $requestedType = old('type');
        if ($requestedType === null || $requestedType === '') {
            $requestedType = (string) $this->request->getGet('type');
        }
        $type = strtolower(trim((string) ($requestedType !== '' ? $requestedType : 'sales')));
        if (! in_array($type, ['sales', 'purchases'], true)) {
            $type = 'sales';
        }

        return view('Inventory/price_lists/create', [
            'title' => 'New Price List',
            'formMode' => 'create',
            'formAction' => site_url('inventory/price-lists'),
            'cancelUrl' => site_url('inventory/price-lists'),
            'priceList' => null,
            'items' => $this->itemsForType($type),
            'existingCustomRates' => [],
            'currencyOptions' => $this->currencyOptions(),
            'roundOffOptions' => $this->roundOffOptions(),
        ]);
    }

    public function edit($id)
    {
        if ($redirect = $this->guardPriceListAccess()) {
            return $redirect;
        }

        $priceListId = (int) $id;
        $model = new PriceListModel();
        $priceList = $model->find($priceListId);
        if (! is_array($priceList)) {
            throw new PageNotFoundException('Price list not found.');
        }

        $customRates = $this->customRateMap($priceListId);
        $type = strtolower((string) ($priceList['type'] ?? 'sales'));
        if (! in_array($type, ['sales', 'purchases'], true)) {
            $type = 'sales';
        }

        return view('Inventory/price_lists/create', [
            'title' => 'Edit Price List',
            'formMode' => 'edit',
            'formAction' => site_url('inventory/price-lists/' . $priceListId),
            'cancelUrl' => site_url('inventory/price-lists'),
            'priceList' => $priceList,
            'items' => $this->itemsForType($type),
            'existingCustomRates' => $customRates,
            'currencyOptions' => $this->currencyOptions(),
            'roundOffOptions' => $this->roundOffOptions(),
        ]);
    }

    public function store()
    {
        if ($redirect = $this->guardPriceListAccess()) {
            return $redirect;
        }

        return $this->savePriceList(null);
    }

    public function update($id)
    {
        if ($redirect = $this->guardPriceListAccess()) {
            return $redirect;
        }

        return $this->savePriceList((int) $id);
    }

    public function setStatus($id)
    {
        if ($redirect = $this->guardPriceListAccess()) {
            return $redirect;
        }

        $priceListId = (int) $id;
        $status = strtolower(trim((string) $this->request->getPost('status')));
        if (! in_array($status, ['active', 'inactive'], true)) {
            return redirect()->back()->with('error', 'Invalid status selected.');
        }

        $model = new PriceListModel();
        $priceList = $model->find($priceListId);
        if (! is_array($priceList)) {
            return redirect()->to(site_url('inventory/price-lists'))->with('error', 'Price list not found.');
        }

        $model->update($priceListId, [
            'status' => $status,
            'updated_by' => $this->currentUser(),
        ]);

        $label = $status === 'active' ? 'active' : 'inactive';
        return redirect()->back()->with('success', 'Price list marked as ' . $label . '.');
    }

    public function delete($id)
    {
        if ($redirect = $this->guardPriceListAccess()) {
            return $redirect;
        }

        $priceListId = (int) $id;
        $model = new PriceListModel();
        $priceList = $model->find($priceListId);
        if (! is_array($priceList)) {
            return redirect()->to(site_url('inventory/price-lists'))->with('error', 'Price list not found.');
        }

        $itemModel = new PriceListItemModel();
        $itemModel->where('price_list_id', $priceListId)->delete();
        $model->delete($priceListId);

        return redirect()->to(site_url('inventory/price-lists'))->with('success', 'Price list deleted successfully.');
    }

    public function disableFeature()
    {
        $db = db_connect();
        if (! $db->tableExists('item_preferences')) {
            return redirect()->to(site_url('inventory/items/preferences'))
                ->with('error', 'Item preferences table is missing. Please run migrations.');
        }

        $prefModel = new ItemPreferenceModel();
        $row = $prefModel->first();

        $payload = [];
        if ($db->fieldExists('price_lists_enabled', 'item_preferences')) {
            $payload['price_lists_enabled'] = 0;
        }
        if ($db->fieldExists('line_item_pricebook', 'item_preferences')) {
            $payload['line_item_pricebook'] = 0;
        }

        if ($payload === []) {
            return redirect()->to(site_url('inventory/items/preferences'))
                ->with('error', 'Price List preference fields are missing. Please run migrations.');
        }

        if (is_array($row)) {
            $prefModel->update((int) ($row['id'] ?? 0), $payload);
        } else {
            $prefModel->insert($payload);
        }

        return redirect()->to(site_url('inventory/items/preferences'))
            ->with('success', 'Price Lists has been disabled.');
    }

    public function export()
    {
        if ($redirect = $this->guardPriceListAccess()) {
            return $redirect;
        }

        $type = strtolower(trim((string) $this->request->getGet('type')));
        $module = strtolower(trim((string) $this->request->getGet('module')));
        if (! in_array($type, ['sales', 'purchases', 'all'], true)) {
            if ($module === 'purchase_price_lists') {
                $type = 'purchases';
            } elseif ($module === 'sales_price_lists') {
                $type = 'sales';
            } else {
                $type = 'all';
            }
        }
        $fileFormat = $this->resolveExportFormat((string) $this->request->getGet('file_format'));
        $decimalFormat = $this->resolveDecimalFormat((string) $this->request->getGet('decimal_format'));

        $model = new PriceListModel();
        $builder = $model->orderBy('created_at', 'DESC');
        if ($type !== 'all') {
            $builder->where('type', $type);
        }

        $rows = $builder->findAll(25000);
        $exportRows = [[
            'Price List Name',
            'Module',
            'Status',
            'Item Rate Mode',
            'Percentage Type',
            'Percentage Value',
            'Round Off To',
            'Currency',
            'Description',
            'Created By',
            'Created Time',
            'Last Modified By',
            'Last Modified Time',
        ]];

        foreach ($rows as $row) {
            $typeValue = strtolower((string) ($row['type'] ?? 'sales'));
            $moduleLabel = $typeValue === 'purchases' ? 'Purchase Price Lists' : 'Sales Price Lists';
            $exportRows[] = [
                (string) ($row['name'] ?? ''),
                $moduleLabel,
                strtoupper((string) ($row['status'] ?? '')),
                (string) ($row['item_rate_mode'] ?? ''),
                (string) ($row['percentage_type'] ?? ''),
                $this->formatExportNumber((float) ($row['percentage_value'] ?? 0), $decimalFormat),
                (string) ($row['round_off_to'] ?? ''),
                (string) ($row['currency'] ?? ''),
                (string) ($row['description'] ?? ''),
                (string) ($row['created_by'] ?? ''),
                (string) ($row['created_at'] ?? ''),
                (string) ($row['updated_by'] ?? ''),
                (string) ($row['updated_at'] ?? ''),
            ];
        }

        $typeLabel = $type === 'all' ? 'all' : $type;
        $fileName = 'price-lists-' . $typeLabel . '-' . date('Ymd-His') . '.' . $fileFormat;
        return $this->csvResponse($fileName, $exportRows, $fileFormat);
    }

    public function importPlaceholder($type)
    {
        if ($redirect = $this->guardPriceListAccess()) {
            return $redirect;
        }

        $normalized = strtolower(trim((string) $type));
        $label = $normalized === 'purchases' ? 'Purchase' : 'Sales';
        return redirect()->to(site_url('inventory/price-lists'))
            ->with('error', 'Import ' . $label . ' Price Lists will be added shortly.');
    }

    private function savePriceList(?int $priceListId)
    {
        $model = new PriceListModel();
        $existing = null;
        if ($priceListId !== null) {
            $existing = $model->find($priceListId);
            if (! is_array($existing)) {
                return redirect()->to(site_url('inventory/price-lists'))->with('error', 'Price list not found.');
            }
        }

        $name = trim((string) $this->request->getPost('name'));
        $type = strtolower(trim((string) $this->request->getPost('type')));
        if (! in_array($type, ['sales', 'purchases'], true)) {
            $type = $existing['type'] ?? 'sales';
        }
        if (! in_array($type, ['sales', 'purchases'], true)) {
            $type = 'sales';
        }

        $itemRateMode = strtolower(trim((string) $this->request->getPost('item_rate_mode')));
        if (! in_array($itemRateMode, ['percentage', 'individual'], true)) {
            $itemRateMode = $existing['item_rate_mode'] ?? 'percentage';
        }
        if (! in_array($itemRateMode, ['percentage', 'individual'], true)) {
            $itemRateMode = 'percentage';
        }

        $description = trim((string) $this->request->getPost('description'));
        $percentageType = strtolower(trim((string) $this->request->getPost('percentage_type')));
        $percentageValueRaw = trim((string) $this->request->getPost('percentage_value'));
        $roundOffTo = trim((string) $this->request->getPost('round_off_to'));
        $currency = trim((string) $this->request->getPost('currency'));

        $errors = [];
        if ($name === '') {
            $errors[] = 'Name is required.';
        } elseif (mb_strlen($name) > 191) {
            $errors[] = 'Name cannot exceed 191 characters.';
        }

        if (mb_strlen($description) > 500) {
            $errors[] = 'Description cannot exceed 500 characters.';
        }

        if (! in_array($type, ['sales', 'purchases'], true)) {
            $errors[] = 'Type is invalid.';
        }

        if (! in_array($itemRateMode, ['percentage', 'individual'], true)) {
            $errors[] = 'Item Rate mode is invalid.';
        }

        $duplicate = $model->where('name', $name);
        if ($priceListId !== null) {
            $duplicate->where('id !=', $priceListId);
        }
        if ($name !== '' && $duplicate->first()) {
            $errors[] = 'Price list name already exists.';
        }

        $percentageValue = null;
        $itemRates = [];
        $items = $this->itemsForType($type);

        if ($itemRateMode === 'percentage') {
            if (! in_array($percentageType, ['markup', 'markdown'], true)) {
                $errors[] = 'Select Markup or Markdown for Percentage.';
            }
            if ($percentageValueRaw === '' || ! is_numeric($percentageValueRaw)) {
                $errors[] = 'Percentage is required and must be numeric.';
            } else {
                $percentageValue = (float) $percentageValueRaw;
                if ($percentageValue <= 0) {
                    $errors[] = 'Percentage must be greater than zero.';
                }
            }

            if (! array_key_exists($roundOffTo, $this->roundOffOptions())) {
                $errors[] = 'Round Off To is required.';
            }

            $currency = null;
        } else {
            if (! array_key_exists($currency, $this->currencyOptions())) {
                $errors[] = 'Currency is required.';
            }
            $percentageType = null;
            $percentageValue = null;
            $roundOffTo = null;

            [$itemRates, $itemRateErrors] = $this->prepareCustomRates($items, $this->request->getPost('item_rates'));
            foreach ($itemRateErrors as $itemRateError) {
                $errors[] = $itemRateError;
            }
            if ($itemRates === [] && $itemRateErrors === []) {
                $errors[] = 'Enter the rate individually for at least one item.';
            }
        }

        if ($errors !== []) {
            return redirect()->back()->withInput()->with('errors', $errors);
        }

        $payload = [
            'name' => $name,
            'type' => $type,
            'item_rate_mode' => $itemRateMode,
            'percentage_type' => $percentageType !== '' ? $percentageType : null,
            'percentage_value' => $percentageValue,
            'round_off_to' => $roundOffTo !== '' ? $roundOffTo : null,
            'currency' => $currency !== '' ? $currency : null,
            'description' => $description !== '' ? $description : null,
            'updated_by' => $this->currentUser(),
        ];
        if ($existing && isset($existing['status'])) {
            $payload['status'] = strtolower((string) $existing['status']) === 'inactive' ? 'inactive' : 'active';
        } else {
            $payload['status'] = 'active';
            $payload['created_by'] = $this->currentUser();
        }

        $db = db_connect();
        $db->transStart();

        if ($priceListId === null) {
            $priceListId = (int) $model->insert($payload);
            if ($priceListId <= 0) {
                $db->transRollback();
                return redirect()->back()->withInput()->with('error', 'Unable to create price list.');
            }
        } else {
            $updated = $model->update($priceListId, $payload);
            if ($updated === false) {
                $db->transRollback();
                return redirect()->back()->withInput()->with('error', 'Unable to update price list.');
            }
        }

        $itemModel = new PriceListItemModel();
        $itemModel->where('price_list_id', $priceListId)->delete();
        if ($itemRates !== []) {
            $insertRows = [];
            foreach ($itemRates as $row) {
                $insertRows[] = [
                    'price_list_id' => $priceListId,
                    'item_id' => (int) $row['item_id'],
                    'standard_rate' => number_format((float) $row['standard_rate'], 2, '.', ''),
                    'custom_rate' => number_format((float) $row['custom_rate'], 2, '.', ''),
                ];
            }
            $itemModel->insertBatch($insertRows);
        }

        $db->transComplete();
        if (! $db->transStatus()) {
            return redirect()->back()->withInput()->with('error', 'Unable to save price list.');
        }

        $message = $existing ? 'Price list updated successfully.' : 'Price list created successfully.';
        return redirect()->to(site_url('inventory/price-lists'))->with('success', $message);
    }

    private function prepareCustomRates(array $items, $postedRates): array
    {
        $itemMap = [];
        foreach ($items as $item) {
            $itemMap[(int) ($item['id'] ?? 0)] = [
                'id' => (int) ($item['id'] ?? 0),
                'name' => (string) ($item['name'] ?? ''),
                'standard_rate' => (float) ($item['standard_rate'] ?? 0),
            ];
        }

        $rows = [];
        $errors = [];
        if (! is_array($postedRates)) {
            return [$rows, $errors];
        }

        foreach ($postedRates as $itemIdRaw => $customRateRaw) {
            $itemId = (int) $itemIdRaw;
            if ($itemId <= 0 || ! isset($itemMap[$itemId])) {
                continue;
            }

            $text = trim((string) $customRateRaw);
            if ($text === '') {
                continue;
            }
            if (! is_numeric($text)) {
                $errors[] = 'Custom rate must be numeric for ' . $itemMap[$itemId]['name'] . '.';
                continue;
            }

            $customRate = (float) $text;
            if ($customRate < 0) {
                $errors[] = 'Custom rate cannot be negative for ' . $itemMap[$itemId]['name'] . '.';
                continue;
            }

            $rows[] = [
                'item_id' => $itemId,
                'standard_rate' => $itemMap[$itemId]['standard_rate'],
                'custom_rate' => $customRate,
            ];
        }

        return [$rows, $errors];
    }

    private function itemsForType(string $type): array
    {
        $itemModel = new ItemModel();
        $rows = $itemModel
            ->select('id, name, sales_rate, purchase_rate')
            ->orderBy('name', 'ASC')
            ->findAll();

        $items = [];
        foreach ($rows as $row) {
            $salesRate = (float) ($row['sales_rate'] ?? 0);
            $purchaseRate = (float) ($row['purchase_rate'] ?? 0);
            $standardRate = $type === 'purchases'
                ? $purchaseRate
                : $salesRate;

            $items[] = [
                'id' => (int) ($row['id'] ?? 0),
                'name' => (string) ($row['name'] ?? ''),
                'sales_rate' => $salesRate,
                'purchase_rate' => $purchaseRate,
                'standard_rate' => $standardRate,
            ];
        }

        return $items;
    }

    private function customRateMap(int $priceListId): array
    {
        if ($priceListId <= 0) {
            return [];
        }

        $itemModel = new PriceListItemModel();
        $rows = $itemModel->where('price_list_id', $priceListId)->findAll();
        $map = [];
        foreach ($rows as $row) {
            $map[(int) ($row['item_id'] ?? 0)] = (string) ($row['custom_rate'] ?? '');
        }
        return $map;
    }

    private function itemCountByPriceListIds(array $ids): array
    {
        $ids = array_values(array_unique(array_filter(array_map('intval', $ids), static fn(int $id): bool => $id > 0)));
        if ($ids === []) {
            return [];
        }

        $itemModel = new PriceListItemModel();
        $rows = $itemModel
            ->select('price_list_id, COUNT(*) AS item_count')
            ->whereIn('price_list_id', $ids)
            ->groupBy('price_list_id')
            ->findAll();

        $map = [];
        foreach ($rows as $row) {
            $map[(int) ($row['price_list_id'] ?? 0)] = (int) ($row['item_count'] ?? 0);
        }

        return $map;
    }

    private function normalizedFilters(): array
    {
        $type = strtolower(trim((string) $this->request->getGet('type')));
        if (! in_array($type, ['all', 'sales', 'purchases'], true)) {
            $type = 'all';
        }

        $status = strtolower(trim((string) $this->request->getGet('status')));
        if (! in_array($status, ['all', 'active', 'inactive'], true)) {
            $status = 'all';
        }

        $query = trim((string) $this->request->getGet('q'));
        $sort = strtolower(trim((string) $this->request->getGet('sort')));
        if (! in_array($sort, ['name', 'type', 'status', 'created_time', 'last_modified_time'], true)) {
            $sort = 'created_time';
        }

        $dir = strtolower(trim((string) $this->request->getGet('dir')));
        if (! in_array($dir, ['asc', 'desc'], true)) {
            $dir = $sort === 'name' ? 'asc' : 'desc';
        }

        return [$type, $status, $query, $sort, $dir];
    }

    private function roundOffOptions(): array
    {
        return [
            'never_mind' => 'Never mind',
            'nearest_integer' => 'Nearest whole number',
            'nearest_0_99' => '0.99',
            'nearest_0_10' => 'Nearest 0.10',
            'nearest_0_50' => 'Nearest 0.50',
            'nearest_0_49' => '0.49',
            'nearest_1_00' => 'Nearest 1.00',
            'decimal_places' => 'Decimal Places',
        ];
    }

    private function currencyOptions(): array
    {
        return [
            'INR - Indian Rupee' => 'INR - Indian Rupee',
        ];
    }

    private function csvResponse(string $filename, array $rows, string $format = 'csv')
    {
        $stream = fopen('php://temp', 'r+');
        if ($stream === false) {
            return redirect()->back()->with('error', 'Unable to export price lists.');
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
