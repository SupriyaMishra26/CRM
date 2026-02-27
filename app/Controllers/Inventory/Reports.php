<?php

namespace App\Controllers\Inventory;

use App\Controllers\BaseController;
use App\Models\Inventory\ItemModel;
use App\Models\Inventory\StockMovementModel;
use App\Models\Inventory\WarehouseModel;

class Reports extends BaseController
{
    public function items()
    {
        $itemModel = new ItemModel();
        $items = $itemModel->orderBy('name', 'ASC')->findAll();
        $stockMap = $this->stockMap();

        foreach ($items as &$item) {
            $item['current_stock'] = $stockMap[(int) $item['id']] ?? 0;
        }
        unset($item);

        return view('Inventory/reports/items', [
            'title' => 'Items Report',
            'items' => $items,
        ]);
    }

    public function itemsDownload()
    {
        $itemModel = new ItemModel();
        $scope = strtolower(trim((string) $this->request->getGet('scope')));
        $fileFormat = $this->resolveExportFormat((string) $this->request->getGet('file_format'));
        $dateSelection = strtolower(trim((string) $this->request->getGet('date_selection')));
        $dateFrom = trim((string) $this->request->getGet('date_from'));
        $dateTo = trim((string) $this->request->getGet('date_to'));
        $decimalFormat = $this->resolveDecimalFormat((string) $this->request->getGet('decimal_format'));
        $template = $this->resolveItemsExportTemplate((string) $this->request->getGet('export_template'));
        $includePii = ! empty($this->request->getGet('include_pii'));

        $sort = $scope === 'current'
            ? $this->resolveItemsSortField((string) $this->request->getGet('sort'))
            : 'name';
        $dir = $scope === 'current'
            ? $this->resolveItemsSortDirection((string) $this->request->getGet('dir'))
            : 'asc';
        $status = $this->resolveItemsStatusFilter((string) $this->request->getGet('status'));

        if ($scope === 'current') {
            if ($this->itemsActiveColumnExists() && $status === 'active') {
                $itemModel->where('is_active', 1);
            } elseif ($this->itemsActiveColumnExists() && $status === 'inactive') {
                $itemModel->where('is_active', 0);
            } elseif ($status === 'sales') {
                $itemModel->where('sales_enabled', 1);
            } elseif ($status === 'purchases') {
                $itemModel->where('purchase_enabled', 1);
            } elseif ($status === 'services') {
                $itemModel->where('type', 'service');
            } elseif ($status === 'inventory') {
                $itemModel->where('track_inventory', 1);
            } elseif ($status === 'non_inventory') {
                $itemModel->groupStart()
                    ->where('track_inventory', 0)
                    ->orWhere('track_inventory IS NULL', null, false)
                    ->groupEnd();
            }
        }

        if ($dateSelection === 'period' && $this->isValidDateYmd($dateFrom) && $this->isValidDateYmd($dateTo)) {
            if ($dateFrom <= $dateTo) {
                $itemModel->where('DATE(created_at) >=', $dateFrom);
                $itemModel->where('DATE(created_at) <=', $dateTo);
            }
        }

        $maxRows = $scope === 'current' ? 10000 : 25000;
        $items = $itemModel->orderBy($sort, $dir)->findAll($maxRows);
        $stockMap = $this->stockMap();

        if ($scope === 'current') {
            $rows = [[
                'Name',
                'Purchase Description',
                'Purchase Rate',
                'Description',
                'Rate',
                'Usage Unit',
            ]];

            foreach ($items as $item) {
                $rows[] = [
                    (string) ($item['name'] ?? ''),
                    (string) ($item['purchase_description'] ?? ''),
                    $this->formatExportNumber((float) ($item['purchase_rate'] ?? 0), $decimalFormat),
                    (string) ($item['description'] ?? ''),
                    $this->formatExportNumber((float) ($item['sales_rate'] ?? 0), $decimalFormat),
                    (string) ($item['unit'] ?? ''),
                ];
            }
        } else {
            $header = [
                'Item',
                'Type',
                'Selling Price',
                'In Stock',
                'Reorder Point',
            ];

            if ($template === 'detailed') {
                $header = [
                    'Item',
                    'Type',
                    'Usage Unit',
                    'Selling Price',
                    'Purchase Price',
                    'Sales Account',
                    'Purchase Account',
                    'Description',
                    'Purchase Description',
                    'In Stock',
                    'Reorder Point',
                ];
            }

            if ($includePii) {
                $header[] = 'SKU';
                $header[] = 'Preferred Vendor';
            }

            $rows = [$header];

            foreach ($items as $item) {
                $salesRate = $this->formatExportNumber((float) ($item['sales_rate'] ?? 0), $decimalFormat);
                $purchaseRate = $this->formatExportNumber((float) ($item['purchase_rate'] ?? 0), $decimalFormat);
                $baseRow = [
                    (string) ($item['name'] ?? ''),
                    ucfirst((string) ($item['type'] ?? '')),
                ];

                if ($template === 'detailed') {
                    $baseRow[] = (string) ($item['unit'] ?? '');
                    $baseRow[] = $salesRate;
                    $baseRow[] = $purchaseRate;
                    $baseRow[] = (string) ($item['sales_account'] ?? '');
                    $baseRow[] = (string) ($item['purchase_account'] ?? '');
                    $baseRow[] = (string) ($item['description'] ?? '');
                    $baseRow[] = (string) ($item['purchase_description'] ?? '');
                    $baseRow[] = (string) ($stockMap[(int) ($item['id'] ?? 0)] ?? 0);
                    $baseRow[] = (string) ((int) ($item['reorder_point'] ?? 0));
                } else {
                    $baseRow[] = $salesRate;
                    $baseRow[] = (string) ($stockMap[(int) ($item['id'] ?? 0)] ?? 0);
                    $baseRow[] = (string) ((int) ($item['reorder_point'] ?? 0));
                }

                if ($includePii) {
                    $baseRow[] = (string) ($item['sku'] ?? '');
                    $baseRow[] = (string) ($item['preferred_vendor'] ?? '');
                }

                $rows[] = $baseRow;
            }
        }

        $filenameBase = $scope === 'current'
            ? 'inventory_items_current_view'
            : 'inventory_items_report';
        $filename = $filenameBase . '.' . $fileFormat;

        return $this->csvResponse($filename, $rows, $fileFormat);
    }

    public function lowStock()
    {
        $itemModel = new ItemModel();
        $items = $itemModel->orderBy('name', 'ASC')->findAll();
        $stockMap = $this->stockMap();

        $lowStockItems = [];
        foreach ($items as $item) {
            $current = $stockMap[(int) $item['id']] ?? 0;
            $reorder = (int) ($item['reorder_point'] ?? 0);
            if ($reorder > 0 && $current <= $reorder) {
                $item['current_stock'] = $current;
                $lowStockItems[] = $item;
            }
        }

        return view('Inventory/reports/low_stock', [
            'title' => 'Low Stock Report',
            'items' => $lowStockItems,
        ]);
    }

    public function lowStockDownload()
    {
        $itemModel = new ItemModel();
        $items = $itemModel->orderBy('name', 'ASC')->findAll();
        $stockMap = $this->stockMap();

        $rows = [[
            'Item',
            'In Stock',
            'Reorder Point',
        ]];

        foreach ($items as $item) {
            $current = $stockMap[(int) ($item['id'] ?? 0)] ?? 0;
            $reorder = (int) ($item['reorder_point'] ?? 0);
            if ($reorder > 0 && $current <= $reorder) {
                $rows[] = [
                    (string) ($item['name'] ?? ''),
                    (string) $current,
                    (string) $reorder,
                ];
            }
        }

        return $this->csvResponse('inventory_low_stock_report.csv', $rows);
    }

    public function movements()
    {
        $movementModel = new StockMovementModel();
        $warehouseModel = new WarehouseModel();
        $itemModel = new ItemModel();

        $movements = $movementModel->orderBy('created_at', 'DESC')->findAll(200);
        $items = $itemModel->findAll();
        $warehouses = $warehouseModel->findAll();

        $itemMap = [];
        foreach ($items as $item) {
            $itemMap[(int) $item['id']] = $item['name'];
        }

        $warehouseMap = [];
        foreach ($warehouses as $warehouse) {
            $warehouseMap[(int) $warehouse['id']] = $warehouse['name'];
        }

        return view('Inventory/reports/movements', [
            'title'        => 'Stock Movements Report',
            'movements'    => $movements,
            'itemMap'      => $itemMap,
            'warehouseMap' => $warehouseMap,
        ]);
    }

    public function movementsDownload()
    {
        $movementModel = new StockMovementModel();
        $warehouseModel = new WarehouseModel();
        $itemModel = new ItemModel();

        $movements = $movementModel->orderBy('created_at', 'DESC')->findAll(200);
        $items = $itemModel->findAll();
        $warehouses = $warehouseModel->findAll();

        $itemMap = [];
        foreach ($items as $item) {
            $itemMap[(int) $item['id']] = (string) ($item['name'] ?? '');
        }

        $warehouseMap = [];
        foreach ($warehouses as $warehouse) {
            $warehouseMap[(int) $warehouse['id']] = (string) ($warehouse['name'] ?? '');
        }

        $rows = [[
            'Date',
            'Item',
            'Warehouse',
            'Type',
            'Quantity',
            'Source',
            'Note',
        ]];

        foreach ($movements as $m) {
            $rows[] = [
                (string) ($m['created_at'] ?? ''),
                (string) ($itemMap[(int) ($m['item_id'] ?? 0)] ?? ('#' . ($m['item_id'] ?? ''))),
                (string) ($warehouseMap[(int) ($m['warehouse_id'] ?? 0)] ?? '-'),
                (string) (($m['direction'] ?? '') === 'in' ? 'In' : 'Out'),
                (string) ((int) ($m['quantity'] ?? 0)),
                (string) ($m['source_type'] ?? ''),
                (string) ($m['note'] ?? ''),
            ];
        }

        return $this->csvResponse('inventory_stock_movements_report.csv', $rows);
    }

    private function stockMap(): array
    {
        $movementModel = new StockMovementModel();
        $rows = $movementModel
            ->select(
                "item_id,
                SUM(CASE WHEN direction = 'in' THEN quantity ELSE 0 END) AS qty_in,
                SUM(CASE WHEN direction = 'out' THEN quantity ELSE 0 END) AS qty_out"
            )
            ->groupBy('item_id')
            ->findAll();

        $map = [];
        foreach ($rows as $row) {
            $map[(int) $row['item_id']] = (int) ($row['qty_in'] ?? 0) - (int) ($row['qty_out'] ?? 0);
        }

        return $map;
    }

    private function csvResponse(string $filename, array $rows, string $format = 'csv')
    {
        $stream = fopen('php://temp', 'r+');
        foreach ($rows as $row) {
            fputcsv($stream, $row);
        }
        rewind($stream);
        $csv = stream_get_contents($stream);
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
            ->setBody((string) $csv);
    }

    private function resolveItemsSortField(string $value): string
    {
        $value = strtolower(trim($value));
        $allowed = [
            'name',
            'sales_rate',
            'purchase_rate',
            'created_at',
            'updated_at',
        ];

        return in_array($value, $allowed, true) ? $value : 'name';
    }

    private function resolveItemsSortDirection(string $value): string
    {
        $value = strtolower(trim($value));
        return in_array($value, ['asc', 'desc'], true) ? $value : 'asc';
    }

    private function resolveItemsStatusFilter(string $value): string
    {
        $value = strtolower(trim($value));
        return in_array($value, ['all', 'active', 'inactive', 'sales', 'purchases', 'services', 'inventory', 'non_inventory'], true) ? $value : 'all';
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

    private function resolveItemsExportTemplate(string $value): string
    {
        $value = strtolower(trim($value));
        return in_array($value, ['default', 'detailed'], true) ? $value : 'default';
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

        $dt = \DateTime::createFromFormat('Y-m-d', $value);
        return $dt !== false && $dt->format('Y-m-d') === $value;
    }

    private function itemsActiveColumnExists(): bool
    {
        static $exists = null;
        if ($exists !== null) {
            return $exists;
        }

        $exists = db_connect()->fieldExists('is_active', 'items');
        return $exists;
    }
}
