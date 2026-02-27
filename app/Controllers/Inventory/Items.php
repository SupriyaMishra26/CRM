<?php

namespace App\Controllers\Inventory;

use App\Controllers\BaseController;
use App\Models\Inventory\InventoryAdjustmentModel;
use App\Models\Inventory\ItemModel;
use App\Models\Inventory\ItemPreferenceModel;
use App\Models\Inventory\PriceListItemModel;
use App\Models\Inventory\PriceListModel;
use App\Models\Inventory\StockMovementModel;
use App\Models\Inventory\WarehouseModel;
use CodeIgniter\Exceptions\PageNotFoundException;

class Items extends BaseController
{
    private const IMPORT_MAX_SIZE = 26214400; // 25 MB

    public function index()
    {
        $itemModel = new ItemModel();
        $inventoryEnabled = (int) ($this->itemPreferences()['inventory_enabled'] ?? 0) === 1;
        $search = $this->readItemSearchFilters();
        $sort = $this->resolveItemsSortField((string) $this->request->getGet('sort'));
        $dir = $this->resolveItemsSortDirection((string) $this->request->getGet('dir'));
        $status = $this->resolveItemsStatusFilter((string) $this->request->getGet('status'));
        if (! $inventoryEnabled && in_array($status, ['inventory', 'non_inventory'], true)) {
            $status = 'all';
        }
        $activeColumnExists = $this->itemsActiveColumnExists();

        if ($status === 'active' && $activeColumnExists) {
            $itemModel->where('is_active', 1);
        } elseif ($status === 'inactive' && $activeColumnExists) {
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

        if ($search['item_name'] !== '') {
            $itemModel->like('name', $search['item_name']);
        }

        if ($search['description'] !== '') {
            $itemModel->groupStart()
                ->like('description', $search['description'])
                ->orLike('sales_description', $search['description'])
                ->orLike('purchase_description', $search['description'])
                ->groupEnd();
        }

        if ($search['rate'] !== '' && is_numeric($search['rate'])) {
            $itemModel->where('sales_rate', (string) ((float) $search['rate']));
        }

        if ($search['purchase_rate'] !== '' && is_numeric($search['purchase_rate'])) {
            $itemModel->where('purchase_rate', (string) ((float) $search['purchase_rate']));
        }

        if ($search['sales_account'] !== '') {
            $itemModel->like('sales_account', $search['sales_account']);
        }

        if ($search['purchase_account'] !== '') {
            $itemModel->like('purchase_account', $search['purchase_account']);
        }

        if ($search['unit'] !== '') {
            $itemModel->like('unit', $search['unit']);
        }

        $items = $itemModel->orderBy($sort, $dir)->findAll();
        $stockMap = $this->getStockMap();
        $warehouseMap = $this->warehouseMap();

        foreach ($items as &$item) {
            $itemId = (int) ($item['id'] ?? 0);
            $item['current_stock'] = $stockMap[$itemId] ?? 0;
            $item['default_warehouse_name'] = $warehouseMap[(int) ($item['default_warehouse_id'] ?? 0)] ?? ($item['default_warehouse'] ?? null);
            $item['is_active'] = $activeColumnExists ? (int) ($item['is_active'] ?? 1) : 1;
        }
        unset($item);

        return view('Inventory/items/index', [
            'title'  => 'Items',
            'items'  => $items,
            'sort'   => $sort,
            'dir'    => $dir,
            'status' => $status,
            'search' => $search,
            'inventoryEnabled' => $inventoryEnabled,
        ]);
    }

    public function create()
    {
        return view('Inventory/items/create', [
            'title'           => 'New Item',
            'item'            => [],
            'warehouses'      => $this->warehouseOptions(),
            'formOptions'     => $this->itemFormOptions(),
            'itemPreferences' => $this->itemPreferences(),
            'trackInventoryLocked' => false,
        ]);
    }

    public function store()
    {
        if (! $this->validate($this->itemValidationRules(false))) {
            return redirect()->back()->withInput();
        }

        $data = $this->request->getPost();
        $sectionErrors = $this->sectionValidationErrors($data, false);
        if ($sectionErrors !== []) {
            return redirect()->back()->withInput()->with('errors', $sectionErrors);
        }

        $payload = $this->filterItemPayloadBySchema($this->buildItemPayloadFromForm($data, false, []));
        [$imagePath, $imageError] = $this->storeUploadedItemImage(null);
        if ($imageError !== null) {
            return redirect()->back()->withInput()->with('errors', ['item_image' => $imageError]);
        }
        $payload['image_path'] = $imagePath;

        $itemModel = new ItemModel();
        $itemId = (int) $itemModel->insert($payload);
        if ($itemId <= 0) {
            return redirect()->back()->withInput()->with('error', 'Unable to create item. Please try again.');
        }

        if ($itemId > 0) {
            $this->syncOpeningMovement(
                $itemId,
                ! empty($payload['track_inventory']),
                (int) ($payload['opening_stock'] ?? 0),
                $this->normalizeWarehouseId($payload['default_warehouse_id'] ?? null)
            );
        }

        return redirect()->to(site_url('inventory/items/' . $itemId))->with('success', 'Item created successfully.');
    }

    public function show($id)
    {
        $item = $this->findItemOrFail((int) $id);
        $inventoryEnabled = (int) ($this->itemPreferences()['inventory_enabled'] ?? 0) === 1;
        $status = $this->resolveItemsStatusFilter((string) $this->request->getGet('status'));
        if (! $inventoryEnabled && in_array($status, ['inventory', 'non_inventory'], true)) {
            $status = 'all';
        }
        $sort = $this->resolveItemsSortField((string) $this->request->getGet('sort'));
        $dir = $this->resolveItemsSortDirection((string) $this->request->getGet('dir'));

        $sidebarItemModel = new ItemModel();
        $activeColumnExists = $this->itemsActiveColumnExists();
        if ($status === 'active' && $activeColumnExists) {
            $sidebarItemModel->where('is_active', 1);
        } elseif ($status === 'inactive' && $activeColumnExists) {
            $sidebarItemModel->where('is_active', 0);
        } elseif ($status === 'sales') {
            $sidebarItemModel->where('sales_enabled', 1);
        } elseif ($status === 'purchases') {
            $sidebarItemModel->where('purchase_enabled', 1);
        } elseif ($status === 'services') {
            $sidebarItemModel->where('type', 'service');
        } elseif ($status === 'inventory') {
            $sidebarItemModel->where('track_inventory', 1);
        } elseif ($status === 'non_inventory') {
            $sidebarItemModel->groupStart()
                ->where('track_inventory', 0)
                ->orWhere('track_inventory IS NULL', null, false)
                ->groupEnd();
        }

        $sidebarItems = $sidebarItemModel->orderBy($sort, $dir)->findAll();
        foreach ($sidebarItems as &$sidebarItem) {
            $sidebarItem['is_active'] = $activeColumnExists ? (int) ($sidebarItem['is_active'] ?? 1) : 1;
        }
        unset($sidebarItem);

        $movementModel = new StockMovementModel();
        $warehouseMap = $this->warehouseMap();
        $perWarehouseStock = $this->stockMapByWarehouse((int) $id);

        $movements = $movementModel
            ->where('item_id', (int) $id)
            ->orderBy('created_at', 'DESC')
            ->findAll();

        $associatedPriceListContext = $this->associatedPriceListContext((int) $id, $item);

        return view('Inventory/items/show', [
            'title'             => ($item['name'] ?? 'Item') . ' - Inventory',
            'item'              => $item,
            'sidebarItems'      => $sidebarItems,
            'sidebarStatus'     => $status,
            'sidebarSort'       => $sort,
            'sidebarDir'        => $dir,
            'inventoryEnabled'  => $inventoryEnabled,
            'itemPreferences'   => $this->itemPreferences(),
            'movements'         => $movements,
            'current_stock'     => $this->getCurrentStock((int) $id),
            'warehouses'        => $this->warehouseOptions(),
            'warehouseMap'      => $warehouseMap,
            'perWarehouseStock' => $perWarehouseStock,
            'adjustmentAccounts'=> $this->adjustmentAccountOptions(),
            'adjustmentReasons' => $this->adjustmentReasonOptions(),
            'associatedSalesPriceLists' => $associatedPriceListContext['sales'],
            'associatedPurchasePriceLists' => $associatedPriceListContext['purchases'],
            'availableAssociatePriceLists' => $associatedPriceListContext['available'],
            'priceListsFeatureEnabled' => $associatedPriceListContext['feature_enabled'],
            'priceListsFeatureAvailable' => $associatedPriceListContext['feature_available'],
        ]);
    }

    public function associatePriceList($id)
    {
        $itemId = (int) $id;
        $item = $this->findItemOrFail($itemId);

        if (! $this->isPriceListFeatureAvailable()) {
            return redirect()->back()->with('error', 'Price List tables are missing. Please run the latest inventory migrations.');
        }
        if (! $this->isPriceListFeatureEnabled()) {
            return redirect()->back()->with('error', 'Enable Price Lists in Item Preferences to associate a price list.');
        }

        $priceListId = (int) $this->request->getPost('price_list_id');
        if ($priceListId <= 0) {
            return redirect()->back()->with('error', 'Select a valid price list.');
        }

        $priceListModel = new PriceListModel();
        $priceList = $priceListModel->find($priceListId);
        if (! is_array($priceList)) {
            return redirect()->back()->with('error', 'Selected price list was not found.');
        }

        $type = strtolower((string) ($priceList['type'] ?? ''));
        if (! in_array($type, ['sales', 'purchases'], true)) {
            return redirect()->back()->with('error', 'Selected price list has an invalid type.');
        }

        $pivotModel = new PriceListItemModel();
        $existing = $pivotModel
            ->where('price_list_id', $priceListId)
            ->where('item_id', $itemId)
            ->first();
        if (is_array($existing)) {
            return redirect()->back()->with('success', 'Price list is already associated with this item.');
        }

        $standardRate = $type === 'purchases'
            ? (float) ($item['purchase_rate'] ?? 0)
            : (float) ($item['sales_rate'] ?? 0);
        $customRate = $this->resolveAssociatedPriceListRate($standardRate, $priceList, null);

        $inserted = $pivotModel->insert([
            'price_list_id' => $priceListId,
            'item_id' => $itemId,
            'standard_rate' => number_format($standardRate, 2, '.', ''),
            'custom_rate' => number_format($customRate, 2, '.', ''),
        ]);

        if (! $inserted) {
            return redirect()->back()->with('error', 'Unable to associate price list with this item.');
        }

        return redirect()->back()->with('success', 'Price list associated successfully.');
    }

    public function removeAssociatedPriceList($id, $priceListId)
    {
        $itemId = (int) $id;
        $this->findItemOrFail($itemId);

        if (! $this->isPriceListFeatureAvailable()) {
            return redirect()->back()->with('error', 'Price List tables are missing. Please run the latest inventory migrations.');
        }

        $targetPriceListId = (int) $priceListId;
        if ($targetPriceListId <= 0) {
            return redirect()->back()->with('error', 'Invalid price list selected.');
        }

        $pivotModel = new PriceListItemModel();
        $row = $pivotModel
            ->where('price_list_id', $targetPriceListId)
            ->where('item_id', $itemId)
            ->first();
        if (! is_array($row)) {
            return redirect()->back()->with('error', 'Price list association was not found.');
        }

        $pivotModel->delete((int) ($row['id'] ?? 0));

        return redirect()->back()->with('success', 'Price list association removed.');
    }

    public function edit($id)
    {
        $item = $this->findItemOrFail((int) $id);
        $trackInventoryLocked = $this->hasItemTransactions((int) $id);

        return view('Inventory/items/edit', [
            'title'           => 'Edit Item',
            'item'            => $item,
            'warehouses'      => $this->warehouseOptions(),
            'formOptions'     => $this->itemFormOptions(),
            'itemPreferences' => $this->itemPreferences(),
            'trackInventoryLocked' => $trackInventoryLocked,
        ]);
    }

    public function update($id)
    {
        $itemId = (int) $id;
        $item = $this->findItemOrFail($itemId);
        $trackInventoryLocked = $this->hasItemTransactions($itemId);

        if (! $this->validate($this->itemValidationRules(true))) {
            return redirect()->back()->withInput();
        }

        $data = $this->request->getPost();
        $requestedTrackInventory = ! empty($data['track_inventory']);
        $currentTrackInventory = ! empty($item['track_inventory']);
        if ($trackInventoryLocked && $requestedTrackInventory !== $currentTrackInventory) {
            return redirect()->back()->withInput()->with('errors', [
                'track_inventory' => "You cannot enable/disable inventory tracking once you've created transactions for this item.",
            ]);
        }

        $sectionErrors = $this->sectionValidationErrors($data, true);
        if ($sectionErrors !== []) {
            return redirect()->back()->withInput()->with('errors', $sectionErrors);
        }

        $payload = $this->filterItemPayloadBySchema($this->buildItemPayloadFromForm($data, true, $item));
        [$imagePath, $imageError] = $this->storeUploadedItemImage($item['image_path'] ?? null);
        if ($imageError !== null) {
            return redirect()->back()->withInput()->with('errors', ['item_image' => $imageError]);
        }
        $payload['image_path'] = $imagePath;

        $itemModel = new ItemModel();
        $itemModel->update($itemId, $payload);

        $this->syncOpeningMovement(
            $itemId,
            ! empty($payload['track_inventory']),
            (int) ($payload['opening_stock'] ?? 0),
            $this->normalizeWarehouseId($payload['default_warehouse_id'] ?? null)
        );

        return redirect()->to(site_url('inventory/items/' . $itemId))->with('success', 'Item updated successfully.');
    }

    public function delete($id)
    {
        $itemId = (int) $id;
        $item = $this->findItemOrFail($itemId);

        $movementModel = new StockMovementModel();
        $movementModel->where('item_id', $itemId)->delete();

        $itemModel = new ItemModel();
        $itemModel->delete($itemId);
        $this->deleteItemImage((string) ($item['image_path'] ?? ''));

        return redirect()->to(site_url('inventory/items'))->with('success', 'Item deleted successfully.');
    }

    public function clone($id)
    {
        $itemId = (int) $id;
        $item = $this->findItemOrFail($itemId);

        $clone = $item;
        unset($clone['id'], $clone['created_at'], $clone['updated_at']);
        $clone['name'] = $this->nextClonedItemName((string) ($item['name'] ?? 'Item'));
        $clone['is_active'] = 1;

        $itemModel = new ItemModel();
        $newItemId = (int) $itemModel->insert($clone);
        if ($newItemId <= 0) {
            return redirect()->to(site_url('inventory/items?item=' . $itemId))
                ->with('error', 'Unable to clone item.');
        }

        $this->syncOpeningMovement(
            $newItemId,
            ! empty($clone['track_inventory']),
            (int) ($clone['opening_stock'] ?? 0),
            $this->normalizeWarehouseId($clone['default_warehouse_id'] ?? null)
        );

        return redirect()->to(site_url('inventory/items/' . $newItemId))
            ->with('success', 'Item cloned successfully.');
    }

    public function setActive($id)
    {
        if (! $this->itemsActiveColumnExists()) {
            return redirect()->to(site_url('inventory/items'))->with('error', 'Item status field is missing. Please run migrations.');
        }

        $itemId = (int) $id;
        $this->findItemOrFail($itemId);
        $isActive = ! empty($this->request->getPost('is_active')) ? 1 : 0;

        $itemModel = new ItemModel();
        $itemModel->update($itemId, ['is_active' => $isActive]);

        return redirect()->to(site_url('inventory/items/' . $itemId))
            ->with('success', $isActive ? 'Item marked as active.' : 'Item marked as inactive.');
    }

    public function bulkAction()
    {
        $isAjax = $this->request->isAJAX()
            || str_contains(strtolower($this->request->getHeaderLine('Accept')), 'application/json');

        $rawIds = $this->request->getPost('selected_ids');
        if (! is_array($rawIds) || $rawIds === []) {
            return $this->bulkActionResponse($isAjax, false, 'Select at least one item first.', [], 422);
        }

        $ids = [];
        foreach ($rawIds as $rawId) {
            $id = (int) $rawId;
            if ($id > 0) {
                $ids[$id] = $id;
            }
        }
        $ids = array_values($ids);

        if ($ids === []) {
            return $this->bulkActionResponse($isAjax, false, 'Invalid selection.', [], 422);
        }

        $action = strtolower(trim((string) $this->request->getPost('bulk_action')));
        if (! in_array($action, ['mark_active', 'mark_inactive', 'delete', 'bulk_update'], true)) {
            return $this->bulkActionResponse($isAjax, false, 'Unsupported bulk action.', [], 422);
        }

        $itemModel = new ItemModel();
        $movementModel = new StockMovementModel();

        if ($action === 'mark_active' || $action === 'mark_inactive') {
            if (! $this->itemsActiveColumnExists()) {
                return $this->bulkActionResponse(
                    $isAjax,
                    false,
                    'Item status field is missing. Please run migrations.',
                    [],
                    500
                );
            }

            $value = $action === 'mark_active' ? 1 : 0;
            $itemModel->whereIn('id', $ids)->set(['is_active' => $value])->update();

            return $this->bulkActionResponse(
                $isAjax,
                true,
                ($action === 'mark_active' ? 'Marked as active: ' : 'Marked as inactive: ') . count($ids) . ' item(s).',
                [
                    'action' => $action,
                    'affected_ids' => $ids,
                    'affected_count' => count($ids),
                ]
            );
        }

        if ($action === 'bulk_update') {
            [$field, $fieldMeta] = $this->resolveBulkUpdateField((string) $this->request->getPost('bulk_field'));
            if ($field === null || $fieldMeta === null) {
                return $this->bulkActionResponse($isAjax, false, 'Please select a valid field to update.', [], 422);
            }

            [$value, $displayValue, $error] = $this->normalizeBulkUpdateValue(
                $field,
                (string) $this->request->getPost('bulk_value'),
                $fieldMeta
            );

            if ($error !== null) {
                return $this->bulkActionResponse($isAjax, false, $error, [], 422);
            }

            $itemModel->whereIn('id', $ids)->set([$field => $value])->update();

            return $this->bulkActionResponse(
                $isAjax,
                true,
                'Updated ' . count($ids) . ' item(s).',
                [
                    'action' => $action,
                    'affected_ids' => $ids,
                    'affected_count' => count($ids),
                    'field' => $field,
                    'field_label' => (string) ($fieldMeta['label'] ?? $field),
                    'display_value' => $displayValue,
                ]
            );
        }

        $items = $itemModel->whereIn('id', $ids)->findAll();
        if ($items === []) {
            return $this->bulkActionResponse($isAjax, false, 'Selected items not found.', [], 404);
        }

        $deletedIds = [];

        foreach ($items as $item) {
            $deletedIds[] = (int) ($item['id'] ?? 0);
            $this->deleteItemImage((string) ($item['image_path'] ?? ''));
        }

        $movementModel->whereIn('item_id', $ids)->delete();
        $itemModel->whereIn('id', $ids)->delete();

        return $this->bulkActionResponse(
            $isAjax,
            true,
            'Deleted ' . count($items) . ' item(s).',
            [
                'action' => $action,
                'affected_ids' => $deletedIds,
                'affected_count' => count($items),
            ]
        );
    }

    private function bulkActionResponse(bool $isAjax, bool $success, string $message, array $payload = [], int $statusCode = 200)
    {
        if ($isAjax) {
            return $this->response
                ->setStatusCode($statusCode)
                ->setJSON(array_merge([
                    'success' => $success,
                    'message' => $message,
                    'csrf' => [
                        'name' => csrf_token(),
                        'hash' => csrf_hash(),
                    ],
                ], $payload));
        }

        if ($success) {
            return redirect()->back()->with('success', $message);
        }

        return redirect()->back()->with('error', $message);
    }

    private function resolveBulkUpdateField(string $field): array
    {
        $field = strtolower(trim($field));
        $map = $this->bulkUpdateFieldMap();
        if (! isset($map[$field])) {
            return [null, null];
        }

        return [$field, $map[$field]];
    }

    private function bulkUpdateFieldMap(): array
    {
        return [
            'sales_description' => [
                'label' => 'Sales Description',
                'type' => 'string',
                'max' => 1000,
                'required' => false,
            ],
            'sales_rate' => [
                'label' => 'Selling Price',
                'type' => 'decimal',
                'min' => 0,
            ],
            'sales_account' => [
                'label' => 'Sales Account',
                'type' => 'string',
                'max' => 100,
                'required' => true,
            ],
            'purchase_rate' => [
                'label' => 'Purchase Price',
                'type' => 'decimal',
                'min' => 0,
            ],
            'purchase_account' => [
                'label' => 'Purchase Account',
                'type' => 'string',
                'max' => 100,
                'required' => true,
            ],
            'purchase_description' => [
                'label' => 'Purchase Description',
                'type' => 'string',
                'max' => 1000,
                'required' => false,
            ],
        ];
    }

    private function normalizeBulkUpdateValue(string $field, string $rawValue, array $meta): array
    {
        $label = (string) ($meta['label'] ?? $field);
        $type = (string) ($meta['type'] ?? 'string');
        $trimmed = trim($rawValue);

        if ($type === 'decimal') {
            if ($trimmed === '' || ! is_numeric($trimmed)) {
                return [null, null, $label . ' must be numeric.'];
            }

            $value = (float) $trimmed;
            $min = isset($meta['min']) ? (float) $meta['min'] : null;
            if ($min !== null && $value < $min) {
                return [null, null, $label . ' cannot be less than ' . $min . '.'];
            }

            $normalized = number_format($value, 2, '.', '');
            return [$normalized, $normalized, null];
        }

        if ($type === 'integer') {
            if ($trimmed === '' || ! is_numeric($trimmed) || (int) $trimmed != (float) $trimmed) {
                return [null, null, $label . ' must be a whole number.'];
            }

            $value = (int) $trimmed;
            $min = isset($meta['min']) ? (int) $meta['min'] : null;
            if ($min !== null && $value < $min) {
                return [null, null, $label . ' cannot be less than ' . $min . '.'];
            }

            return [$value, (string) $value, null];
        }

        $required = ! empty($meta['required']);
        if ($trimmed === '' && $required) {
            return [null, null, $label . ' is required.'];
        }

        $max = isset($meta['max']) ? (int) $meta['max'] : 0;
        $length = function_exists('mb_strlen') ? mb_strlen($trimmed) : strlen($trimmed);
        if ($max > 0 && $length > $max) {
            return [null, null, $label . ' cannot exceed ' . $max . ' characters.'];
        }

        $value = $trimmed === '' ? null : $trimmed;
        $display = $trimmed === '' ? '-' : $trimmed;
        return [$value, $display, null];
    }

    public function preferences()
    {
        $trackedInventoryItemCount = $this->trackedInventoryItemCount();
        return view('Inventory/items/preferences', [
            'title'                    => 'Item Preferences',
            'preferences'              => $this->itemPreferences(),
            'trackedInventoryItemCount'=> $trackedInventoryItemCount,
            'inventoryTrackingLocked'  => $trackedInventoryItemCount > 0,
        ]);
    }

    public function savePreferences()
    {
        $db = db_connect();
        if (! $db->tableExists('item_preferences')) {
            return redirect()->back()->with('error', 'Item preferences table is missing. Please run migrations.');
        }

        $rules = [
            'inventory_start_date' => 'permit_empty|valid_date[Y-m-d]',
            'notify_user'          => 'permit_empty|max_length[191]',
            'quantity_precision'   => 'permit_empty|in_list[0,1,2,3,4]',
            'hsn_sac_mandate'      => 'permit_empty|in_list[4,6]',
        ];

        if (! $this->validate($rules)) {
            return redirect()->back()->withInput();
        }

        $inventoryEnabled = ! empty($this->request->getPost('inventory_enabled')) ? 1 : 0;
        if ($inventoryEnabled === 0 && $this->trackedInventoryItemCount() > 0) {
            return redirect()->back()->with('error', 'Inventory tracking cannot be disabled as inventory item(s) exist!');
        }

        $notifyOnReorder = ! empty($this->request->getPost('notify_on_reorder')) ? 1 : 0;
        $inventoryStartDate = $this->nullableString($this->request->getPost('inventory_start_date'));
        $notifyUser = $this->nullableString($this->request->getPost('notify_user'));
        $quantityPrecision = (int) ($this->request->getPost('quantity_precision') ?? 2);
        if (! in_array($quantityPrecision, [0, 1, 2, 3, 4], true)) {
            $quantityPrecision = 2;
        }
        $hsnSacEnabled = ! empty($this->request->getPost('hsn_sac_enabled')) ? 1 : 0;
        $hsnSacMandate = (int) ($this->request->getPost('hsn_sac_mandate') ?? 4);
        if (! in_array($hsnSacMandate, [4, 6], true)) {
            $hsnSacMandate = 4;
        }

        $allowDuplicateItemNames = ! empty($this->request->getPost('allow_duplicate_item_names')) ? 1 : 0;
        $enhancedItemSearch = ! empty($this->request->getPost('enhanced_item_search')) ? 1 : 0;
        $priceListsEnabled = ! empty($this->request->getPost('price_lists_enabled')) ? 1 : 0;
        $lineItemPricebook = ($priceListsEnabled === 1 && ! empty($this->request->getPost('line_item_pricebook'))) ? 1 : 0;
        $warningOutOfStock = ! empty($this->request->getPost('warning_out_of_stock')) ? 1 : 0;
        $trackLandedCost = ! empty($this->request->getPost('track_landed_cost')) ? 1 : 0;

        if ($inventoryEnabled === 0) {
            $notifyOnReorder = 0;
            $warningOutOfStock = 0;
            $notifyUser = null;
        }

        $errors = [];
        if ($inventoryEnabled === 1 && $inventoryStartDate === null) {
            $errors['inventory_start_date'] = 'Inventory start date is required when inventory is enabled.';
        }
        if ($notifyOnReorder === 1 && $notifyUser === null) {
            $errors['notify_user'] = 'Notify user is required when reorder notification is enabled.';
        }
        if ($errors !== []) {
            return redirect()->back()->withInput()->with('errors', $errors);
        }

        $payload = [
            'inventory_enabled'    => $inventoryEnabled,
            'inventory_start_date' => $inventoryStartDate,
            'notify_on_reorder'    => $notifyOnReorder,
            'notify_user'          => $notifyOnReorder === 1 ? $notifyUser : null,
            'hsn_sac_enabled'      => $hsnSacEnabled,
            'hsn_sac_mandate'      => $hsnSacMandate,
            'quantity_precision'   => $quantityPrecision,
            'allow_duplicate_item_names' => $allowDuplicateItemNames,
            'enhanced_item_search' => $enhancedItemSearch,
            'price_lists_enabled'  => $priceListsEnabled,
            'line_item_pricebook'  => $lineItemPricebook,
            'warning_out_of_stock' => $warningOutOfStock,
            'track_landed_cost'    => $trackLandedCost,
        ];

        $schemaPayload = [];
        foreach ($payload as $field => $value) {
            if ($db->fieldExists($field, 'item_preferences')) {
                $schemaPayload[$field] = $value;
            }
        }
        if ($schemaPayload === []) {
            return redirect()->back()->with('error', 'Item preferences schema is outdated. Please run migrations.');
        }

        $model = new ItemPreferenceModel();
        $existing = $model->first();
        if ($existing) {
            $model->update((int) $existing['id'], $schemaPayload);
        } else {
            $model->insert($schemaPayload);
        }

        return redirect()->to(site_url('inventory/items/preferences'))
            ->with('success', 'Item preferences saved.');
    }

    public function addStock($id)
    {
        return $this->createManualMovement((int) $id, 'in', 'manual_adjustment_in');
    }

    public function reduceStock($id)
    {
        return $this->createManualMovement((int) $id, 'out', 'manual_adjustment_out');
    }

    public function adjustStock($id)
    {
        $itemId = (int) $id;
        $item = $this->findItemOrFail($itemId);
        $defaultItemPath = 'inventory/items/' . $itemId;
        $errorRedirectUrl = $this->resolveAdjustmentRedirectUrl(
            (string) $this->request->getPost('error_redirect'),
            $defaultItemPath
        );
        $successRedirectUrl = $this->resolveAdjustmentRedirectUrl(
            (string) $this->request->getPost('success_redirect'),
            $defaultItemPath
        );

        if (empty($item['track_inventory'])) {
            return redirect()->to($errorRedirectUrl)
                ->withInput()
                ->with('adjustment_errors', ['Stock adjustment can only be done for inventory items.']);
        }

        $adjustmentType = strtolower(trim((string) $this->request->getPost('adjustment_type')));
        if (! in_array($adjustmentType, ['quantity', 'value'], true)) {
            $adjustmentType = 'quantity';
        }

        $submitAction = strtolower(trim((string) $this->request->getPost('submit_action')));
        $status = $submitAction === 'draft' ? 'draft' : 'adjusted';

        $adjustmentDate = trim((string) $this->request->getPost('adjustment_date'));
        $adjustmentAccount = $this->nullableString($this->request->getPost('adjustment_account'));
        $referenceNumber = $this->nullableString($this->request->getPost('reference_number'));
        $reason = $this->nullableString($this->request->getPost('reason'));
        $description = $this->nullableString($this->request->getPost('description'));

        $currentStock = $this->getCurrentStock($itemId);
        $currentCostPrice = (float) ($item['purchase_rate'] ?? $item['opening_stock_rate'] ?? 0);
        $currentValue = $currentStock * $currentCostPrice;

        $errors = [];

        $parsedDate = \DateTime::createFromFormat('Y-m-d', $adjustmentDate);
        if ($adjustmentDate === '' || ! $parsedDate || $parsedDate->format('Y-m-d') !== $adjustmentDate) {
            $errors[] = 'Date is required and must be valid.';
        }

        $validAccounts = $this->flatAdjustmentAccounts();
        if ($adjustmentAccount === null) {
            $errors[] = 'Account is required.';
        } elseif (! in_array($adjustmentAccount, $validAccounts, true)) {
            $errors[] = 'Selected account is invalid.';
        }

        if ($reason === null) {
            $errors[] = 'Please specify a reason for the adjustment';
        } elseif (mb_strlen($reason) > 191) {
            $errors[] = 'Reason cannot exceed 191 characters.';
        }

        if ($referenceNumber !== null && mb_strlen($referenceNumber) > 100) {
            $errors[] = 'Reference Number cannot exceed 100 characters.';
        }

        if ($description !== null && mb_strlen($description) > 500) {
            $errors[] = 'Description cannot exceed 500 characters.';
        }

        $quantityAdjusted = null;
        $newQuantityOnHand = null;
        $costPrice = null;
        $changedValue = null;
        $adjustedValue = null;

        if ($adjustmentType === 'quantity') {
            $quantityAdjustedRaw = trim((string) $this->request->getPost('quantity_adjusted'));
            $newQuantityRaw = trim((string) $this->request->getPost('new_quantity_on_hand'));
            $costPriceRaw = trim((string) $this->request->getPost('cost_price'));

            if ($quantityAdjustedRaw === '' && $newQuantityRaw === '') {
                $errors[] = 'Please enter adjustment quantity';
            }

            if ($quantityAdjustedRaw !== '') {
                if (! preg_match('/^[+-]?\d+$/', $quantityAdjustedRaw)) {
                    $errors[] = 'Quantity Adjusted must be a whole number.';
                } else {
                    $quantityAdjusted = (int) $quantityAdjustedRaw;
                }
            }

            if ($newQuantityRaw !== '') {
                if (! preg_match('/^\d+$/', $newQuantityRaw)) {
                    $errors[] = 'New Quantity on hand must be a whole number.';
                } else {
                    $newQuantityOnHand = (int) $newQuantityRaw;
                }
            }

            if ($quantityAdjusted === null && $newQuantityOnHand !== null) {
                $quantityAdjusted = $newQuantityOnHand - $currentStock;
            }

            if ($newQuantityOnHand === null && $quantityAdjusted !== null) {
                $newQuantityOnHand = $currentStock + $quantityAdjusted;
            }

            if (
                $quantityAdjusted !== null
                && $newQuantityOnHand !== null
                && $newQuantityOnHand !== ($currentStock + $quantityAdjusted)
            ) {
                $errors[] = 'Quantity Adjusted and New Quantity on hand do not match.';
            }

            if ($newQuantityOnHand !== null && $newQuantityOnHand < 0) {
                $errors[] = 'New Quantity on hand cannot be negative.';
            }

            if ($quantityAdjusted === 0) {
                $errors[] = 'Transactions cannot be created with Zero Quantity.';
            }

            if ($costPriceRaw !== '') {
                if (! is_numeric($costPriceRaw)) {
                    $errors[] = 'Cost Price must be numeric.';
                } else {
                    $costPrice = (float) $costPriceRaw;
                    if ($costPrice < 0) {
                        $errors[] = 'Cost Price cannot be negative.';
                    }
                }
            }
        } else {
            if ($currentStock <= 0) {
                $errors[] = 'Oops! Value Adjustment cannot be done if the stock level is zero.';
            }

            $changedValueRaw = trim((string) $this->request->getPost('changed_value'));
            $adjustedValueRaw = trim((string) $this->request->getPost('adjusted_value'));

            if ($changedValueRaw === '' && $adjustedValueRaw === '') {
                $errors[] = 'Enter Adjusted Value or Changed Value.';
            }

            if ($changedValueRaw !== '') {
                if (! is_numeric($changedValueRaw)) {
                    $errors[] = 'Changed Value must be numeric.';
                } else {
                    $changedValue = (float) $changedValueRaw;
                }
            }

            if ($adjustedValueRaw !== '') {
                if (! is_numeric($adjustedValueRaw)) {
                    $errors[] = 'Adjusted Value must be numeric.';
                } else {
                    $adjustedValue = (float) $adjustedValueRaw;
                }
            }

            if ($adjustedValue === null && $changedValue !== null) {
                $adjustedValue = $changedValue - $currentValue;
            }

            if ($changedValue === null && $adjustedValue !== null) {
                $changedValue = $currentValue + $adjustedValue;
            }

            if ($changedValue !== null && $adjustedValue !== null) {
                $expectedChangedValue = $currentValue + $adjustedValue;
                if (abs($changedValue - $expectedChangedValue) > 0.01) {
                    $errors[] = 'Adjusted Value and Changed Value do not match.';
                }
            }

            if ($changedValue !== null && $changedValue < 0) {
                $errors[] = 'Changed Value cannot be negative.';
            }

            if ($status === 'adjusted' && $adjustedValue !== null && abs($adjustedValue) < 0.00001) {
                $errors[] = 'Adjusted Value cannot be zero.';
            }
        }

        if ($errors !== []) {
            $errors = array_values(array_unique($errors));
            return redirect()->to($errorRedirectUrl)
                ->withInput()
                ->with('adjustment_errors', $errors);
        }

        $db = db_connect();
        $db->transBegin();

        $movementModel = new StockMovementModel();
        $adjustmentModel = new InventoryAdjustmentModel();
        $itemModel = new ItemModel();

        $appliedMovementId = null;
        if ($status === 'adjusted') {
            if ($adjustmentType === 'quantity' && $quantityAdjusted !== null && $quantityAdjusted !== 0) {
                $direction = $quantityAdjusted > 0 ? 'in' : 'out';
                $movementQty = abs($quantityAdjusted);
                if ($direction === 'out' && $movementQty > $currentStock) {
                    $db->transRollback();
                    return redirect()->to($errorRedirectUrl)
                        ->withInput()
                        ->with('adjustment_errors', ['Insufficient stock for quantity reduction.']);
                }

                $inserted = $movementModel->insert([
                    'item_id'      => $itemId,
                    'warehouse_id' => $this->normalizeWarehouseId($item['default_warehouse_id'] ?? null),
                    'direction'    => $direction,
                    'quantity'     => $movementQty,
                    'source_type'  => 'inventory_adjustment_quantity',
                    'source_id'    => null,
                    'note'         => $this->buildAdjustmentMovementNote(
                        $adjustmentType,
                        $adjustmentAccount,
                        $reason,
                        $referenceNumber,
                        $description,
                        $quantityAdjusted,
                        $costPrice,
                        null
                    ),
                    'created_at'   => $adjustmentDate . ' ' . date('H:i:s'),
                ]);
                if ($inserted === false) {
                    $db->transRollback();
                    return redirect()->to($errorRedirectUrl)
                        ->withInput()
                        ->with('adjustment_errors', ['Unable to save quantity adjustment.']);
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
                $newCostPrice = $changedValue / $currentStock;
                $newCostPrice = max(0.0, $newCostPrice);

                $itemModel->update($itemId, [
                    'purchase_rate' => number_format($newCostPrice, 2, '.', ''),
                    'opening_stock_rate' => number_format($newCostPrice, 2, '.', ''),
                ]);
            }
        }

        $adjustmentPayload = [
            'item_id'            => $itemId,
            'adjustment_type'    => $adjustmentType,
            'status'             => $status,
            'adjustment_date'    => $adjustmentDate,
            'adjustment_account' => (string) $adjustmentAccount,
            'reference_number'   => $referenceNumber,
            'reason'             => (string) $reason,
            'description'        => $description,
            'quantity_available' => $adjustmentType === 'quantity' ? number_format((float) $currentStock, 2, '.', '') : null,
            'new_quantity_on_hand' => $adjustmentType === 'quantity' && $newQuantityOnHand !== null ? number_format((float) $newQuantityOnHand, 2, '.', '') : null,
            'quantity_adjusted'  => $adjustmentType === 'quantity' && $quantityAdjusted !== null ? number_format((float) $quantityAdjusted, 2, '.', '') : null,
            'cost_price'         => $adjustmentType === 'quantity' && $costPrice !== null ? number_format((float) $costPrice, 2, '.', '') : null,
            'current_value'      => $adjustmentType === 'value' ? number_format((float) $currentValue, 2, '.', '') : null,
            'changed_value'      => $adjustmentType === 'value' && $changedValue !== null ? number_format((float) $changedValue, 2, '.', '') : null,
            'adjusted_value'     => $adjustmentType === 'value' && $adjustedValue !== null ? number_format((float) $adjustedValue, 2, '.', '') : null,
            'applied_movement_id'=> $appliedMovementId,
        ];

        $saved = $adjustmentModel->insert($adjustmentPayload);
        if ($saved === false) {
            $db->transRollback();
            return redirect()->to($errorRedirectUrl)
                ->withInput()
                ->with('adjustment_errors', ['Unable to save inventory adjustment.']);
        }

        if ($db->transStatus() === false) {
            $db->transRollback();
            return redirect()->to($errorRedirectUrl)
                ->withInput()
                ->with('adjustment_errors', ['Unable to save inventory adjustment.']);
        }

        $db->transCommit();

        if ($status === 'draft') {
            return redirect()->to($successRedirectUrl)
                ->with('success', 'Inventory adjustment saved as draft.');
        }

        return redirect()->to($successRedirectUrl)
            ->with('success', 'Inventory adjustment has been applied.');
    }

    public function updateOpeningStock($id)
    {
        $itemId = (int) $id;
        $item = $this->findItemOrFail($itemId);

        if (empty($item['track_inventory'])) {
            return redirect()->back()->with('opening_stock_error', 'Opening stock can only be edited for inventory items.');
        }

        $rules = [
            'opening_stock' => 'required|is_natural',
            'opening_stock_rate' => 'required|decimal',
        ];

        if (! $this->validate($rules)) {
            return redirect()->back()
                ->withInput()
                ->with('opening_stock_error', implode(' ', $this->validator->getErrors()));
        }

        $openingStock = max(0, (int) $this->request->getPost('opening_stock'));
        $openingStockRate = $this->decimalOrDefault($this->request->getPost('opening_stock_rate'), '0');

        $itemModel = new ItemModel();
        $itemModel->update($itemId, [
            'opening_stock' => $openingStock,
            'opening_stock_rate' => $openingStockRate,
        ]);

        $this->syncOpeningMovement(
            $itemId,
            true,
            $openingStock,
            $this->normalizeWarehouseId($item['default_warehouse_id'] ?? null)
        );

        return redirect()->back()->with('success', 'Opening stock details updated.');
    }

    private function createManualMovement(int $itemId, string $direction, string $sourceType)
    {
        $item = $this->findItemOrFail($itemId);

        if (empty($item['track_inventory'])) {
            return redirect()->to(site_url('inventory/items/' . $itemId))
                ->with('error', 'Inventory tracking is disabled for this item.');
        }

        $rules = [
            'quantity' => 'required|is_natural_no_zero',
            'warehouse_id' => 'permit_empty|integer',
            'note'     => 'permit_empty|string|max_length[500]',
        ];

        if (! $this->validate($rules)) {
            return redirect()->to(site_url('inventory/items/' . $itemId))
                ->withInput()
                ->with('adjustment_error', implode(' ', $this->validator->getErrors()));
        }

        $quantity = (int) $this->request->getPost('quantity');
        $warehouseId = $this->normalizeWarehouseId($this->request->getPost('warehouse_id'));
        if ($direction === 'out') {
            $currentStock = $this->getCurrentStock($itemId, $warehouseId);
            if ($quantity > $currentStock) {
                return redirect()->to(site_url('inventory/items/' . $itemId))
                    ->withInput()
                    ->with('adjustment_error', 'Insufficient stock for reduction.');
            }
        }

        $movementModel = new StockMovementModel();
        $movementModel->insert([
            'item_id'      => $itemId,
            'warehouse_id' => $warehouseId,
            'direction'    => $direction,
            'quantity'     => $quantity,
            'source_type'  => $sourceType,
            'source_id'    => null,
            'note'         => $this->nullableString($this->request->getPost('note')),
        ]);

        return redirect()->to(site_url('inventory/items/' . $itemId));
    }

    private function findItemOrFail(int $id): array
    {
        $itemModel = new ItemModel();
        $item = $itemModel->find($id);
        if (! $item) {
            throw PageNotFoundException::forPageNotFound('Item not found');
        }

        return $item;
    }

    private function itemValidationRules(bool $isEdit): array
    {
        $rules = [
            'name'                 => 'required|min_length[2]|max_length[191]',
            'sku'                  => 'permit_empty|max_length[100]',
            'type'                 => 'required|in_list[goods,service]',
            'unit'                 => 'permit_empty|max_length[50]',
            'hsn_or_sac'           => 'permit_empty|max_length[30]',
            'tax_preference'       => 'permit_empty|in_list[taxable,non_taxable,out_of_scope,non_gst_supply]',
            'sales_rate'           => 'permit_empty|decimal',
            'sales_account'        => 'permit_empty|max_length[100]',
            'purchase_rate'        => 'permit_empty|decimal',
            'purchase_account'     => 'permit_empty|max_length[100]',
            'reorder_point'        => 'permit_empty|integer',
            'tax_rate_intra'       => 'permit_empty|decimal',
            'tax_rate_inter'       => 'permit_empty|decimal',
            'default_warehouse_id' => 'permit_empty|integer',
            'reporting_tags'       => 'permit_empty|max_length[2000]',
            'opening_stock'        => 'permit_empty|is_natural',
            'opening_stock_rate'   => 'permit_empty|decimal',
            'inventory_valuation_method' => 'permit_empty|in_list[wac,fifo]',
        ];

        return $rules;
    }

    private function sectionValidationErrors(array $data, bool $isEdit): array
    {
        $errors = [];
        $salesEnabled = ! empty($data['sales_enabled']);
        $purchaseEnabled = ! empty($data['purchase_enabled']);
        $trackInventory = ! empty($data['track_inventory']);
        $preferences = $this->itemPreferences();
        $hsnSacEnabled = (int) ($preferences['hsn_sac_enabled'] ?? 1) === 1;
        $hsnSacMandate = (int) ($preferences['hsn_sac_mandate'] ?? 0);

        if ($salesEnabled) {
            if (! is_numeric((string) ($data['sales_rate'] ?? ''))) {
                $errors['sales_rate'] = 'Selling Price is required and must be numeric.';
            }
            if ($this->nullableString($data['sales_account'] ?? null) === null) {
                $errors['sales_account'] = 'Sales account is required.';
            }
        }

        if ($purchaseEnabled) {
            if (! is_numeric((string) ($data['purchase_rate'] ?? ''))) {
                $errors['purchase_rate'] = 'Cost Price is required and must be numeric.';
            }
            if ($this->nullableString($data['purchase_account'] ?? null) === null) {
                $errors['purchase_account'] = 'Purchase account is required.';
            }
        }

        if ($trackInventory) {
            if ($this->nullableString($data['inventory_account'] ?? null) === null) {
                $errors['inventory_account'] = 'Inventory account is required when inventory tracking is enabled.';
            }

            $valuationMethod = strtolower(trim((string) ($data['inventory_valuation_method'] ?? '')));
            if ($valuationMethod === '' || ! in_array($valuationMethod, ['wac', 'fifo'], true)) {
                $errors['inventory_valuation_method'] = 'Inventory valuation method is required.';
            }

            if ((string) ($data['opening_stock'] ?? '') !== '' && ! is_numeric((string) ($data['opening_stock'] ?? ''))) {
                $errors['opening_stock'] = 'Opening stock must be numeric.';
            }

            if (! is_numeric((string) ($data['opening_stock_rate'] ?? '0'))) {
                $errors['opening_stock_rate'] = 'Opening stock rate must be numeric.';
            }
        }

        if ($hsnSacEnabled) {
            $hsnOrSac = $this->nullableString($data['hsn_or_sac'] ?? null);
            if ($hsnOrSac !== null) {
                if (! preg_match('/^\d+$/', $hsnOrSac)) {
                    $errors['hsn_or_sac'] = 'HSN/SAC must contain only digits.';
                } elseif (in_array($hsnSacMandate, [4, 6], true) && strlen($hsnOrSac) < $hsnSacMandate) {
                    $errors['hsn_or_sac'] = 'HSN/SAC must be at least ' . $hsnSacMandate . ' digits.';
                }
            }
        }

        return $errors;
    }

    private function buildItemPayloadFromForm(array $data, bool $isEdit, array $existingItem): array
    {
        $salesEnabled = ! empty($data['sales_enabled']);
        $purchaseEnabled = ! empty($data['purchase_enabled']);
        $trackInventory = ! empty($data['track_inventory']);
        $defaultWarehouseInputProvided = array_key_exists('default_warehouse_id', $data);
        if ($defaultWarehouseInputProvided) {
            $defaultWarehouseId = $this->normalizeWarehouseId($data['default_warehouse_id'] ?? null);
        } elseif ($isEdit) {
            $defaultWarehouseId = $this->normalizeWarehouseId($existingItem['default_warehouse_id'] ?? null);
        } else {
            $defaultWarehouseId = null;
        }

        $defaultWarehouseName = $defaultWarehouseId !== null ? $this->warehouseNameById($defaultWarehouseId) : null;
        if (! $defaultWarehouseInputProvided && $isEdit && $defaultWarehouseName === null) {
            $defaultWarehouseName = $this->nullableString($existingItem['default_warehouse'] ?? null);
        }

        if (array_key_exists('reorder_point', $data)) {
            $reorderPoint = $this->nullableInteger($data['reorder_point'] ?? null);
        } elseif ($isEdit) {
            $reorderPoint = $this->nullableInteger($existingItem['reorder_point'] ?? null);
        } else {
            $reorderPoint = null;
        }

        $openingStock = max(0, (int) ($data['opening_stock'] ?? ($existingItem['opening_stock'] ?? 0)));
        $openingStockRate = $this->decimalOrDefault(
            $data['opening_stock_rate'] ?? ($existingItem['opening_stock_rate'] ?? '0'),
            '0'
        );
        $valuationMethodRaw = strtolower(trim((string) ($data['inventory_valuation_method'] ?? ($existingItem['inventory_valuation_method'] ?? 'wac'))));
        if (! in_array($valuationMethodRaw, ['wac', 'fifo'], true)) {
            $valuationMethodRaw = 'wac';
        }
        $taxPreferenceFallback = $isEdit
            ? (! empty($existingItem['is_taxable']) ? 'taxable' : 'non_taxable')
            : 'taxable';
        $taxPreference = $this->normalizeTaxPreference(
            $data['tax_preference'] ?? ($existingItem['tax_preference'] ?? null),
            $taxPreferenceFallback
        );
        $isTaxable = $this->taxPreferenceIsTaxable($taxPreference);
        $taxRateIntra = $isTaxable ? $this->nullableDecimal($data['tax_rate_intra'] ?? null) : null;
        $taxRateInter = $isTaxable ? $this->nullableDecimal($data['tax_rate_inter'] ?? null) : null;

        return [
            'name'                 => trim((string) ($data['name'] ?? '')),
            'sku'                  => $this->nullableString($data['sku'] ?? null),
            'type'                 => in_array(($data['type'] ?? 'goods'), ['goods', 'service'], true) ? (string) $data['type'] : 'goods',
            'unit'                 => $this->nullableString($data['unit'] ?? null),
            'hsn_or_sac'           => $this->nullableString($data['hsn_or_sac'] ?? null),
            'is_taxable'           => $isTaxable ? 1 : 0,
            'tax_preference'       => $taxPreference,
            'description'          => $this->nullableString($data['description'] ?? null),
            'sales_enabled'        => $salesEnabled ? 1 : 0,
            'sales_rate'           => $salesEnabled ? $this->decimalOrDefault($data['sales_rate'] ?? null, '0') : '0',
            'sales_account'        => $salesEnabled ? ($this->nullableString($data['sales_account'] ?? null) ?? 'sales') : 'sales',
            'sales_description'    => $salesEnabled ? $this->nullableString($data['sales_description'] ?? null) : null,
            'purchase_enabled'     => $purchaseEnabled ? 1 : 0,
            'purchase_rate'        => $purchaseEnabled ? $this->decimalOrDefault($data['purchase_rate'] ?? null, '0') : '0',
            'purchase_account'     => $purchaseEnabled ? ($this->nullableString($data['purchase_account'] ?? null) ?? 'cogs') : 'cogs',
            'purchase_description' => $purchaseEnabled ? $this->nullableString($data['purchase_description'] ?? null) : null,
            'track_inventory'      => $trackInventory ? 1 : 0,
            'inventory_account'    => $trackInventory ? ($this->nullableString($data['inventory_account'] ?? null) ?? 'inventory_asset') : 'inventory_asset',
            'inventory_valuation_method' => $trackInventory ? $valuationMethodRaw : null,
            'opening_stock'        => $openingStock,
            'opening_stock_rate'   => $openingStockRate,
            'reorder_point'        => $reorderPoint,
            'preferred_vendor'     => $this->nullableString($data['preferred_vendor'] ?? null),
            'tax_rate_intra'       => $taxRateIntra,
            'tax_rate_inter'       => $taxRateInter,
            'default_warehouse'    => $defaultWarehouseName,
            'default_warehouse_id' => $defaultWarehouseId,
            'reporting_tags'       => $this->normalizeTags($data['reporting_tags'] ?? null),
        ];
    }

    private function filterItemPayloadBySchema(array $payload): array
    {
        $db = db_connect();
        $filtered = [];
        foreach ($payload as $field => $value) {
            if ($db->fieldExists($field, 'items')) {
                $filtered[$field] = $value;
            }
        }

        return $filtered;
    }

    private function getStockMap(): array
    {
        $movementModel = new StockMovementModel();
        $stockRows = $movementModel
            ->select(
                "item_id,
                SUM(CASE WHEN direction = 'in' THEN quantity ELSE 0 END) AS qty_in,
                SUM(CASE WHEN direction = 'out' THEN quantity ELSE 0 END) AS qty_out"
            )
            ->groupBy('item_id')
            ->findAll();

        $stockMap = [];
        foreach ($stockRows as $row) {
            $in = (int) ($row['qty_in'] ?? 0);
            $out = (int) ($row['qty_out'] ?? 0);
            $stockMap[(int) $row['item_id']] = $in - $out;
        }

        return $stockMap;
    }

    private function getCurrentStock(int $itemId, ?int $warehouseId = null): int
    {
        if ($warehouseId === null) {
            $stockMap = $this->getStockMap();
            return $stockMap[$itemId] ?? 0;
        }

        $movementModel = new StockMovementModel();
        $row = $movementModel
            ->select(
                "SUM(CASE WHEN direction = 'in' THEN quantity ELSE 0 END) AS qty_in,
                SUM(CASE WHEN direction = 'out' THEN quantity ELSE 0 END) AS qty_out"
            )
            ->where('item_id', $itemId)
            ->where('warehouse_id', $warehouseId)
            ->first();

        return (int) ($row['qty_in'] ?? 0) - (int) ($row['qty_out'] ?? 0);
    }

    private function hasItemTransactions(int $itemId): bool
    {
        $movementModel = new StockMovementModel();

        $row = $movementModel
            ->select('id')
            ->where('item_id', $itemId)
            ->groupStart()
                ->where('source_type !=', 'opening')
                ->orWhere('source_id IS NOT NULL', null, false)
            ->groupEnd()
            ->first();

        return is_array($row);
    }

    private function syncOpeningMovement(int $itemId, bool $trackInventory, int $openingStock, ?int $warehouseId = null): void
    {
        $movementModel = new StockMovementModel();
        $openingMovement = $movementModel
            ->where('item_id', $itemId)
            ->where('source_type', 'opening')
            ->where('source_id', null)
            ->first();

        if (! $trackInventory || $openingStock <= 0) {
            if ($openingMovement) {
                $movementModel->delete((int) $openingMovement['id']);
            }

            return;
        }

        $payload = [
            'item_id'      => $itemId,
            'warehouse_id' => $warehouseId,
            'direction'    => 'in',
            'quantity'     => $openingStock,
            'source_type'  => 'opening',
            'source_id'    => null,
            'note'         => 'Opening stock',
        ];

        if ($openingMovement) {
            $movementModel->update((int) $openingMovement['id'], $payload);
            return;
        }

        $movementModel->insert($payload);
    }

    public function importForm()
    {
        return view('Inventory/items/import', [
            'title'         => 'Import Items',
            'step'          => 'upload',
            'importMode'    => (string) old('import_mode', 'skip'),
            'uniqueField'   => (string) old('unique_field', 'sku'),
            'fileDelimiter' => (string) old('file_delimiter', 'comma'),
            'fileEncoding'  => (string) old('file_encoding', 'utf-8'),
            'decimalFormat' => (string) old('decimal_format', '1234567.89'),
        ]);
    }

    public function importSample()
    {
        $rows = [
            [
                'Item Name', 'SKU', 'HSN/SAC', 'Description', 'Rate', 'Product Type', 'Account', 'Usage unit',
                'Purchase Description', 'Purchase Rate', 'Item Type', 'Purchase Account', 'Inventory Account',
                'Reorder Point', 'Vendor', 'Initial Stock', 'Initial Stock Rate', 'Stock On Hand', 'Status',
                'Taxability Type', 'Exemption Reason', 'Inter State Tax Name', 'Inter State Tax Type',
                'Inter State Tax Rate', 'Intra State Tax Name', 'Intra State Tax Type', 'Intra State Tax Rate',
                'Warehouse Name', 'CF.custom_field',
            ],
            [
                'Economy Plan', '798792', '543285',
                'This plan offers 10GB cloud storage, 500 email accounts, and 10 MYSQL databases for 12 months',
                '5', 'service', 'Sales', 'pcs',
                'This plan offers 10GB cloud storage, 500 email accounts, and 10 MYSQL databases for 12 months',
                '', 'Sales', '', '', '', '', '', '', '', 'Active',
                '', '', 'IGST5', 'Simple', '5', 'GST5', 'Group', '5', '', '1000',
            ],
            [
                'Recliner Chair', '123456', '45786367', 'Recliner chair with 6 levels of adjustment', '349',
                'goods', 'Sales', 'pcs', 'Recliner chair with 6 levels of adjustment', '300', 'Inventory',
                'Cost of Goods Sold', 'Inventory Asset', '50', 'EZ Chairs', '500', '350', '10', 'Active',
                '', '', 'IGST5', 'Simple', '5', 'GST5', 'Group', '5', 'warehouse1', '60000',
            ],
        ];

        $stream = fopen('php://temp', 'r+');
        foreach ($rows as $row) {
            fputcsv($stream, $row);
        }
        rewind($stream);
        $csv = (string) stream_get_contents($stream);
        fclose($stream);

        return $this->response
            ->setHeader('Content-Type', 'text/csv')
            ->setHeader('Content-Disposition', 'attachment; filename="items_import_sample.csv"; filename*=UTF-8\'\'items_import_sample.csv')
            ->setBody($csv);
    }

    public function importHandle()
    {
        $step = strtolower(trim((string) $this->request->getPost('step')));
        if ($step === 'preview_mapped') {
            return $this->handleImportMappedPreview();
        }

        if ($step === 'import') {
            return $this->handleImportCommit();
        }

        return $this->handleImportPreview();
    }

    private function handleImportPreview()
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

        $importMode = $this->sanitizeImportMode((string) $this->request->getPost('import_mode'));
        $uniqueField = $this->sanitizeImportUniqueField((string) $this->request->getPost('unique_field'));
        $delimiterInput = (string) $this->request->getPost('file_delimiter');
        $delimiter = $this->importDelimiterFromInput($delimiterInput);
        $encoding = $this->sanitizeImportEncoding((string) $this->request->getPost('file_encoding'));
        $decimalFormat = $this->sanitizeImportDecimalFormat((string) $this->request->getPost('decimal_format'));

        $uploadDir = WRITEPATH . 'uploads';
        $tempName = 'items_import_' . date('Ymd_His') . '_' . bin2hex(random_bytes(6)) . '.csv';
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
        $autoMapping = $this->autoMapImportFields($headers);
        $savedTemplate = (array) (session('items_import_mapping_template') ?? []);
        foreach ($headers as $idx => $header) {
            $k = $this->normalizeImportKey($header);
            if (isset($savedTemplate[$k]) && $savedTemplate[$k] !== '') {
                $autoMapping[$idx] = $savedTemplate[$k];
            }
        }
        $autoMapping = $this->dedupeImportMapping($autoMapping);

        session()->set($this->importContextKey($token), [
            'path'         => $fullPath,
            'headers'      => $headers,
            'delimiter'    => $delimiter,
            'delimiter_ui' => $delimiterInput !== '' ? $delimiterInput : 'comma',
            'encoding'     => $encoding,
            'import_mode'  => $importMode,
            'unique_field' => $uniqueField,
            'original_name' => $this->sanitizeImportDisplayFilename($clientName),
            'decimal_format' => $decimalFormat,
        ]);

        $fieldMapping = $this->mappingByField($autoMapping);
        return view('Inventory/items/import', [
            'title'         => 'Import Items',
            'step'          => 'map',
            'token'         => $token,
            'headers'       => $headers,
            'previewRows'   => $previewRows,
            'mapping'       => $autoMapping,
            'fieldMapping'  => $fieldMapping,
            'systemFields'  => $this->importSystemFields(),
            'importMode'    => $importMode,
            'uniqueField'   => $uniqueField,
            'fileDelimiter' => $delimiterInput !== '' ? $delimiterInput : 'comma',
            'fileEncoding'  => $encoding,
            'decimalFormat' => $decimalFormat,
            'selectedFileName' => $this->sanitizeImportDisplayFilename($clientName),
        ]);
    }

    private function handleImportMappedPreview()
    {
        $token = trim((string) $this->request->getPost('import_token'));
        $contextKey = $this->importContextKey($token);
        $context = session($contextKey);
        if (! is_array($context) || empty($context['path']) || ! is_file((string) $context['path'])) {
            return redirect()->to(site_url('inventory/items/import'))
                ->with('import_error', 'Import session expired. Please upload the file again.');
        }

        $headers = is_array($context['headers'] ?? null) ? $context['headers'] : [];
        $postedMapping = $this->request->getPost('mapping') ?? [];
        $postedFieldMapping = $this->request->getPost('field_mapping') ?? [];
        [$mapping, $mappingFormatErrors] = $this->normalizeSubmittedImportMapping($headers, $postedMapping, $postedFieldMapping);

        $importMode = $this->sanitizeImportMode((string) ($context['import_mode'] ?? 'skip'));
        $selectedUniqueField = $this->sanitizeImportUniqueField((string) $this->request->getPost('unique_field'));
        $uniqueField = $importMode === 'overwrite'
            ? $selectedUniqueField
            : $this->sanitizeImportUniqueField((string) ($context['unique_field'] ?? 'sku'));
        $context['unique_field'] = $uniqueField;
        $decimalFormatInput = (string) $this->request->getPost('decimal_format');
        if ($decimalFormatInput === '') {
            $decimalFormatInput = (string) ($context['decimal_format'] ?? '1234567.89');
        }
        $decimalFormat = $this->sanitizeImportDecimalFormat($decimalFormatInput);

        $mappingErrors = array_merge($mappingFormatErrors, $this->validateImportMapping($mapping, $importMode, $uniqueField));
        if ($mappingErrors !== []) {
            return $this->renderImportMapView($context, $token, $mapping, implode(' ', $mappingErrors), $decimalFormat);
        }

        $fieldMapping = $this->mappingByField($mapping);
        $unmappedFieldKeys = $this->resolvePreviewUnmappedFieldKeys($fieldMapping);

        $preview = $this->buildImportPreviewResult($context, $headers, $mapping, $importMode, $uniqueField, $decimalFormat);
        $saveMappingTemplate = ! empty($this->request->getPost('save_mapping_template')) ? 1 : 0;

        return view('Inventory/items/import', [
            'title'              => 'Import Items',
            'step'               => 'preview',
            'token'              => $token,
            'mapping'            => $mapping,
            'fieldMapping'       => $fieldMapping,
            'importMode'         => $importMode,
            'uniqueField'        => $uniqueField,
            'previewSummary'     => $preview['summary'],
            'previewRows'        => $preview['rows'],
            'previewHasMoreRows' => $preview['has_more_rows'],
            'unmappedFieldKeys'  => $unmappedFieldKeys,
            'systemFields'       => $this->importSystemFields(),
            'saveMappingTemplate'=> $saveMappingTemplate,
            'selectedFileName'   => $this->sanitizeImportDisplayFilename((string) ($context['original_name'] ?? '')),
            'decimalFormat'      => $decimalFormat,
        ]);
    }

    private function handleImportCommit()
    {
        $token = trim((string) $this->request->getPost('import_token'));
        $contextKey = $this->importContextKey($token);
        $context = session($contextKey);
        if (! is_array($context) || empty($context['path']) || ! is_file((string) $context['path'])) {
            return redirect()->to(site_url('inventory/items/import'))
                ->with('import_error', 'Import session expired. Please upload the file again.');
        }

        $headers = is_array($context['headers'] ?? null) ? $context['headers'] : [];
        $postedMapping = $this->request->getPost('mapping') ?? [];
        $postedFieldMapping = $this->request->getPost('field_mapping') ?? [];
        [$mapping, $mappingFormatErrors] = $this->normalizeSubmittedImportMapping($headers, $postedMapping, $postedFieldMapping);

        $importMode = $this->sanitizeImportMode((string) ($context['import_mode'] ?? 'skip'));
        $selectedUniqueField = $this->sanitizeImportUniqueField((string) $this->request->getPost('unique_field'));
        $uniqueField = $importMode === 'overwrite'
            ? $selectedUniqueField
            : $this->sanitizeImportUniqueField((string) ($context['unique_field'] ?? 'sku'));
        $context['unique_field'] = $uniqueField;
        $decimalFormatInput = (string) $this->request->getPost('decimal_format');
        if ($decimalFormatInput === '') {
            $decimalFormatInput = (string) ($context['decimal_format'] ?? '1234567.89');
        }
        $decimalFormat = $this->sanitizeImportDecimalFormat($decimalFormatInput);
        $mappingErrors = array_merge($mappingFormatErrors, $this->validateImportMapping($mapping, $importMode, $uniqueField));
        if ($mappingErrors !== []) {
            return $this->renderImportMapView($context, $token, $mapping, implode(' ', $mappingErrors), $decimalFormat);
        }

        $handle = fopen((string) $context['path'], 'r');
        if (! $handle) {
            return redirect()->to(site_url('inventory/items/import'))
                ->with('import_error', 'Unable to read import file.');
        }

        $delimiter = (string) ($context['delimiter'] ?? ',');
        $encoding = (string) ($context['encoding'] ?? 'utf-8');
        fgetcsv($handle, 0, $delimiter);

        $itemModel = new ItemModel();
        $warehouseByName = $this->warehouseLookupByName();
        $created = 0;
        $updated = 0;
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
            $mapped = $this->normalizeMappedImportNumericFields($mapped, $decimalFormat);

            $name = trim((string) ($mapped['name'] ?? ''));
            $rowValidationError = $this->validateImportMappedRow($mapped, $importMode, $uniqueField, $rowNum);
            if ($rowValidationError !== null) {
                $errors[] = $rowValidationError;
                continue;
            }

            $payload = $this->buildImportPayload($mapped, $warehouseByName);
            $existing = $this->findExistingImportItem($itemModel, $mapped, $uniqueField, $name);
            if ($existing && $importMode === 'skip') {
                $skipped++;
                continue;
            }

            if ($existing) {
                $itemId = (int) ($existing['id'] ?? 0);
                if ($itemId <= 0 || ! $itemModel->update($itemId, $payload)) {
                    $errors[] = "Row {$rowNum}: failed to update item.";
                    continue;
                }

                $this->syncOpeningMovement(
                    $itemId,
                    ! empty($payload['track_inventory']),
                    (int) ($payload['opening_stock'] ?? 0),
                    $this->normalizeWarehouseId($payload['default_warehouse_id'] ?? null)
                );
                $updated++;
                continue;
            }

            $itemId = (int) $itemModel->insert($payload);
            if ($itemId <= 0) {
                $errors[] = "Row {$rowNum}: failed to create item.";
                continue;
            }

            $this->syncOpeningMovement(
                $itemId,
                ! empty($payload['track_inventory']),
                (int) ($payload['opening_stock'] ?? 0),
                $this->normalizeWarehouseId($payload['default_warehouse_id'] ?? null)
            );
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
            session()->set('items_import_mapping_template', $template);
        }

        $summary = ["{$created} created"];
        if ($updated > 0) {
            $summary[] = "{$updated} updated";
        }
        if ($skipped > 0) {
            $summary[] = "{$skipped} skipped";
        }

        return redirect()->to(site_url('inventory/items/import'))
            ->with('import_success', 'Import complete: ' . implode(', ', $summary) . '.')
            ->with('import_errors', $errors);
    }

    private function renderImportMapView(array $context, string $token, array $mapping, string $errorMessage, string $decimalFormat)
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

        return view('Inventory/items/import', [
            'title'         => 'Import Items',
            'step'          => 'map',
            'token'         => $token,
            'headers'       => $headers,
            'previewRows'   => $previewRows,
            'mapping'       => $mapping,
            'fieldMapping'  => $this->mappingByField($mapping),
            'systemFields'  => $this->importSystemFields(),
            'importMode'    => (string) ($context['import_mode'] ?? 'skip'),
            'uniqueField'   => (string) ($context['unique_field'] ?? 'sku'),
            'fileDelimiter' => (string) ($context['delimiter_ui'] ?? 'comma'),
            'fileEncoding'  => (string) ($context['encoding'] ?? 'utf-8'),
            'decimalFormat' => $decimalFormat,
            'import_error'  => $errorMessage,
            'selectedFileName' => $this->sanitizeImportDisplayFilename((string) ($context['original_name'] ?? '')),
        ]);
    }

    private function buildImportPreviewResult(array $context, array $headers, array $mapping, string $importMode, string $uniqueField, string $decimalFormat): array
    {
        $summary = [
            'total' => 0,
            'ready' => 0,
            'skipped' => 0,
            'invalid' => 0,
        ];
        $rows = [];
        $displayLimit = 1000000;
        $hasMoreRows = false;

        $filePath = (string) ($context['path'] ?? '');
        if ($filePath === '' || ! is_file($filePath)) {
            return [
                'summary' => $summary,
                'rows' => $rows,
                'has_more_rows' => false,
            ];
        }

        $handle = fopen($filePath, 'r');
        if (! $handle) {
            return [
                'summary' => $summary,
                'rows' => $rows,
                'has_more_rows' => false,
            ];
        }

        $delimiter = (string) ($context['delimiter'] ?? ',');
        $encoding = (string) ($context['encoding'] ?? 'utf-8');
        fgetcsv($handle, 0, $delimiter);

        $itemModel = new ItemModel();
        $rowNum = 1;
        while (($row = fgetcsv($handle, 0, $delimiter)) !== false) {
            $rowNum++;
            if ($this->isImportRowEmpty($row)) {
                continue;
            }

            $summary['total']++;
            if (count($row) < count($headers)) {
                $row = array_pad($row, count($headers), '');
            }

            $mapped = $this->mapRowToImportFields($row, $headers, $mapping, $encoding);
            $mapped = $this->normalizeMappedImportNumericFields($mapped, $decimalFormat);
            $name = trim((string) ($mapped['name'] ?? ''));
            $type = strtolower(trim((string) ($mapped['type'] ?? $mapped['product_type'] ?? $mapped['item_type'] ?? 'goods')));
            $salesRate = trim((string) ($mapped['sales_rate'] ?? ''));
            $purchaseRate = trim((string) ($mapped['purchase_rate'] ?? ''));

            $rowValidationError = $this->validateImportMappedRow($mapped, $importMode, $uniqueField, $rowNum);
            if ($rowValidationError !== null) {
                $summary['invalid']++;
                if (count($rows) < $displayLimit) {
                    $rows[] = [
                        'row_number' => $rowNum,
                        'name' => $name,
                        'sku' => trim((string) ($mapped['sku'] ?? '')),
                        'type' => $type,
                        'sales_rate' => $salesRate,
                        'purchase_rate' => $purchaseRate,
                        'status' => 'invalid',
                        'action' => 'Invalid',
                        'message' => $rowValidationError,
                    ];
                } else {
                    $hasMoreRows = true;
                }
                continue;
            }

            $existing = $this->findExistingImportItem($itemModel, $mapped, $uniqueField, $name);
            if ($existing && $importMode === 'skip') {
                $summary['skipped']++;
                if (count($rows) < $displayLimit) {
                    $rows[] = [
                        'row_number' => $rowNum,
                        'name' => $name,
                        'sku' => trim((string) ($mapped['sku'] ?? '')),
                        'type' => $type,
                        'sales_rate' => $salesRate,
                        'purchase_rate' => $purchaseRate,
                        'status' => 'skipped',
                        'action' => 'Skipped',
                        'message' => 'Duplicate found. This row will be skipped.',
                    ];
                } else {
                    $hasMoreRows = true;
                }
                continue;
            }

            $summary['ready']++;
            if (count($rows) < $displayLimit) {
                $rows[] = [
                    'row_number' => $rowNum,
                    'name' => $name,
                    'sku' => trim((string) ($mapped['sku'] ?? '')),
                    'type' => $type,
                    'sales_rate' => $salesRate,
                    'purchase_rate' => $purchaseRate,
                    'status' => 'ready',
                    'action' => $existing ? 'Update' : 'Create',
                    'message' => $existing ? 'Existing item will be updated.' : 'New item will be created.',
                ];
            } else {
                $hasMoreRows = true;
            }
        }

        fclose($handle);

        return [
            'summary' => $summary,
            'rows' => $rows,
            'has_more_rows' => $hasMoreRows,
        ];
    }

    private function previewDisplayFieldKeys(): array
    {
        return [
            'name',
            'sku',
            'description',
            'sales_rate',
            'status',
            'product_type',
            'sales_account',
            'unit',
            'purchase_description',
            'purchase_rate',
            'item_type',
            'sales_enabled',
            'purchase_enabled',
            'track_inventory',
            'purchase_account',
            'inventory_account',
            'inventory_valuation_method',
            'reorder_point',
            'preferred_vendor',
            'opening_stock',
            'opening_stock_rate',
            'tax_name',
            'tax_type',
            'tax_percentage',
        ];
    }

    private function resolvePreviewUnmappedFieldKeys(array $fieldMapping): array
    {
        $unmapped = [];
        foreach ($this->previewDisplayFieldKeys() as $fieldKey) {
            if (! isset($fieldMapping[$fieldKey]) || trim((string) $fieldMapping[$fieldKey]) === '') {
                $unmapped[$fieldKey] = true;
            }
        }

        $equivalentGroups = [
            ['product_type', 'item_type'],
        ];

        foreach ($equivalentGroups as $group) {
            $groupHasMapped = false;
            foreach ($group as $fieldKey) {
                if (isset($fieldMapping[$fieldKey]) && trim((string) $fieldMapping[$fieldKey]) !== '') {
                    $groupHasMapped = true;
                    break;
                }
            }

            if ($groupHasMapped) {
                foreach ($group as $fieldKey) {
                    unset($unmapped[$fieldKey]);
                }
                continue;
            }

            // Keep only the primary label for equivalent required group.
            $primaryField = $group[0];
            foreach ($group as $fieldKey) {
                if ($fieldKey !== $primaryField) {
                    unset($unmapped[$fieldKey]);
                }
            }
        }

        return array_keys($unmapped);
    }

    private function buildImportPayload(array $data, array $warehouseByName): array
    {
        $typeSource = $data['type'] ?? $data['product_type'] ?? $data['item_type'] ?? 'goods';
        $type = strtolower(trim((string) $typeSource));
        if (! in_array($type, ['goods', 'service'], true)) {
            $type = in_array($type, ['service', 'services'], true) ? 'service' : 'goods';
        }

        $salesRateRaw = trim((string) ($data['sales_rate'] ?? ''));
        $purchaseRateRaw = trim((string) ($data['purchase_rate'] ?? ''));

        $salesEnabled = array_key_exists('sales_enabled', $data)
            ? $this->isTruthyImportValue($data['sales_enabled'])
            : $salesRateRaw !== '';
        $purchaseEnabled = array_key_exists('purchase_enabled', $data)
            ? $this->isTruthyImportValue($data['purchase_enabled'])
            : $purchaseRateRaw !== '';

        if (! $salesEnabled && ! $purchaseEnabled) {
            $salesEnabled = true;
        }

        $trackInventory = $this->isTruthyImportValue($data['track_inventory'] ?? null);
        $isTaxable = $this->parseImportTaxableValue($data['is_taxable'] ?? null);
        $taxRateIntra = $this->nullableDecimal($data['tax_rate_intra'] ?? null);
        $taxRateInter = $this->nullableDecimal($data['tax_rate_inter'] ?? null);
        $taxPercentage = $this->nullableDecimal($data['tax_percentage'] ?? null);
        if ($taxPercentage !== null) {
            $taxRateIntra = $taxRateIntra ?? $taxPercentage;
            $taxRateInter = $taxRateInter ?? $taxPercentage;
        }
        $activeValue = $this->importStatusToActiveValue($data['status'] ?? null);

        $warehouseName = trim((string) ($data['default_warehouse'] ?? ''));
        $warehouseId = $warehouseName !== '' ? ($warehouseByName[strtolower($warehouseName)] ?? null) : null;

        $payload = [
            'name'                 => trim((string) ($data['name'] ?? '')),
            'sku'                  => $this->nullableString($data['sku'] ?? null),
            'type'                 => $type,
            'unit'                 => $this->nullableString($data['unit'] ?? null),
            'is_taxable'           => $isTaxable ? 1 : 0,
            'description'          => $this->nullableString($data['description'] ?? null),
            'sales_enabled'        => $salesEnabled ? 1 : 0,
            'sales_rate'           => $salesEnabled ? $this->decimalOrDefault($data['sales_rate'] ?? null, '0') : '0',
            'sales_account'        => $salesEnabled ? ($this->nullableString($data['sales_account'] ?? null) ?? 'sales') : 'sales',
            'sales_description'    => $salesEnabled ? $this->nullableString($data['sales_description'] ?? null) : null,
            'purchase_enabled'     => $purchaseEnabled ? 1 : 0,
            'purchase_rate'        => $purchaseEnabled ? $this->decimalOrDefault($data['purchase_rate'] ?? null, '0') : '0',
            'purchase_account'     => $purchaseEnabled ? ($this->nullableString($data['purchase_account'] ?? null) ?? 'cogs') : 'cogs',
            'purchase_description' => $purchaseEnabled ? $this->nullableString($data['purchase_description'] ?? null) : null,
            'track_inventory'      => $trackInventory ? 1 : 0,
            'inventory_account'    => $trackInventory ? ($this->nullableString($data['inventory_account'] ?? null) ?? 'inventory_asset') : 'inventory_asset',
            'opening_stock'        => max(0, (int) ($data['opening_stock'] ?? 0)),
            'opening_stock_rate'   => $this->decimalOrDefault($data['opening_stock_rate'] ?? null, '0'),
            'reorder_point'        => $this->nullableInteger($data['reorder_point'] ?? null),
            'preferred_vendor'     => $this->nullableString($data['preferred_vendor'] ?? null),
            'tax_rate_intra'       => $taxRateIntra,
            'tax_rate_inter'       => $taxRateInter,
            'default_warehouse'    => $warehouseName !== '' ? $warehouseName : null,
            'default_warehouse_id' => $warehouseId,
            'reporting_tags'       => $this->normalizeTags($data['reporting_tags'] ?? null),
            'image_path'           => $this->nullableString($data['image_path'] ?? null),
        ];

        if ($activeValue !== null) {
            $payload['is_active'] = $activeValue;
        }

        return $payload;
    }

    private function importSystemFields(): array
    {
        return [
            '' => '-- Ignore Column --',
            'item_id' => 'Item ID',
            'name' => 'Item Name',
            'sku' => 'SKU',
            'type' => 'Type',
            'item_type' => 'Item Type',
            'product_type' => 'Product Type',
            'status' => 'Status',
            'unit' => 'Usage unit',
            'is_taxable' => 'Taxable',
            'sales_enabled' => 'Sellable',
            'sales_rate' => 'Rate',
            'sales_account' => 'Account',
            'sales_description' => 'Sales Description',
            'purchase_enabled' => 'Purchasable',
            'purchase_rate' => 'Purchase Rate',
            'purchase_account' => 'Purchase Account',
            'purchase_description' => 'Purchase Description',
            'tax_rate_intra' => 'Intra State Tax',
            'tax_rate_inter' => 'Inter State Tax',
            'tax_percentage' => 'Tax Percentage',
            'tax_name' => 'Tax Name',
            'tax_type' => 'Tax Type',
            'track_inventory' => 'Track Inventory',
            'inventory_account' => 'Inventory Account',
            'inventory_valuation_method' => 'Inventory Valuation Method',
            'opening_stock' => 'Opening Stock',
            'opening_stock_rate' => 'Opening Stock Rate',
            'default_warehouse' => 'Default Warehouse',
            'reorder_point' => 'Reorder Point',
            'preferred_vendor' => 'Vendor',
            'reporting_tags' => 'Reporting Tags',
            'description' => 'Description',
        ];
    }

    private function autoMapImportFields(array $headers): array
    {
        $mapping = [];
        $aliases = [
            'item_code' => 'sku',
            'item_name' => 'name',
            'itemname' => 'name',
            'item_details' => 'name',
            'rate' => 'sales_rate',
            'selling_price' => 'sales_rate',
            'sales_price' => 'sales_rate',
            'account' => 'sales_account',
            'cost_price' => 'purchase_rate',
            'purchase_cost' => 'purchase_rate',
            'purchase_price' => 'purchase_rate',
            'intra_state_tax_rate' => 'tax_rate_intra',
            'inter_state_tax_rate' => 'tax_rate_inter',
            'tax_percentage' => 'tax_percentage',
            'initial_stock' => 'opening_stock',
            'initial_stock_rate' => 'opening_stock_rate',
            'usage_unit' => 'unit',
            'unit_name' => 'unit',
            'product_type' => 'product_type',
            'item_type' => 'item_type',
            'sellable' => 'sales_enabled',
            'purchasable' => 'purchase_enabled',
            'trackinventory' => 'track_inventory',
            'taxable' => 'is_taxable',
            'taxability_type' => 'is_taxable',
            'vendor' => 'preferred_vendor',
            'preferred_vendor' => 'preferred_vendor',
            'inventory_valuation_method' => 'inventory_valuation_method',
            'inventory_valuation' => 'inventory_valuation_method',
            'valuation_method' => 'inventory_valuation_method',
            'warehouse_name' => 'default_warehouse',
            'tags' => 'reporting_tags',
        ];
        $systemFields = $this->importSystemFields();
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
            if ($candidate !== '' && ! isset($usedFields[$candidate])) {
                $mapping[$idx] = $candidate;
                $usedFields[$candidate] = true;
            }
        }

        return $mapping;
    }

    private function validateImportMapping(array $mapping, string $importMode, string $uniqueField): array
    {
        $errors = [];
        $allowedFields = array_keys($this->importSystemFields());
        $normalizedMapping = [];
        foreach ($mapping as $index => $field) {
            $field = trim((string) $field);
            $normalizedMapping[$index] = $field;
            if ($field === '') {
                continue;
            }

            if (! in_array($field, $allowedFields, true)) {
                $errors[] = "Invalid mapping field selected at column " . ((int) $index + 1) . ".";
            }
        }

        $usedFields = array_values(array_filter($normalizedMapping, static fn($value): bool => $value !== ''));
        $duplicateCounts = array_count_values($usedFields);
        $duplicateLabels = [];
        foreach ($duplicateCounts as $field => $count) {
            if ($count > 1) {
                $duplicateLabels[] = $this->importSystemFields()[$field] ?? $field;
            }
        }
        if ($duplicateLabels !== []) {
            $errors[] = 'A field can be mapped only once. Duplicate mappings: ' . implode(', ', $duplicateLabels) . '.';
        }

        if (! in_array('name', $usedFields, true)) {
            $errors[] = 'Mapping is missing required field: Item Name.';
        }

        if (
            ! in_array('product_type', $usedFields, true)
            && ! in_array('item_type', $usedFields, true)
        ) {
            $errors[] = 'Mapping is missing required field: Product Type/Item Type.';
        }

        if (! in_array('sales_rate', $usedFields, true) && ! in_array('purchase_rate', $usedFields, true)) {
            $errors[] = 'Map at least one rate field: Sales Rate or Purchase Rate.';
        }

        if ($importMode === 'overwrite' && ! in_array($uniqueField, $usedFields, true)) {
            $label = $this->importSystemFields()[$uniqueField] ?? $uniqueField;
            $errors[] = "Overwrite mode requires mapping the selected unique field: {$label}.";
        }

        return $errors;
    }

    /**
     * @param mixed $mappingInput
     * @param mixed $fieldMappingInput
     *
     * @return array{0: array<int, string>, 1: array<int, string>}
     */
    private function normalizeSubmittedImportMapping(array $headers, $mappingInput, $fieldMappingInput): array
    {
        $errors = [];
        $normalized = [];
        $allowedFields = array_keys($this->importSystemFields());

        if (is_array($fieldMappingInput) && $fieldMappingInput !== []) {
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
                    $errors[] = "Invalid imported header selected for field: {$field}.";
                    continue;
                }

                if (isset($usedHeaderIndexes[$headerIndex])) {
                    $currentLabel = $this->importSystemFields()[$field] ?? $field;
                    $existingField = $usedHeaderIndexes[$headerIndex];
                    $existingLabel = $this->importSystemFields()[$existingField] ?? $existingField;
                    if ($this->isEquivalentTypeImportField($field) && $this->isEquivalentTypeImportField($existingField)) {
                        // For equivalent type fields, keep first mapped field and ignore duplicate.
                        continue;
                    }
                    $errors[] = "Imported header '" . $headers[$headerIndex] . "' is mapped multiple times ({$existingLabel}, {$currentLabel}).";
                    continue;
                }

                $usedHeaderIndexes[$headerIndex] = $field;
                $normalized[$headerIndex] = $field;
            }

            ksort($normalized);
            return [$normalized, $errors];
        }

        if (! is_array($mappingInput)) {
            return [[], $errors];
        }

        foreach ($mappingInput as $index => $field) {
            $index = (int) $index;
            $field = trim((string) $field);
            if ($field === '') {
                continue;
            }

            $normalized[$index] = $field;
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
        return 'items_import_context_' . $token;
    }

    private function sanitizeImportMode(string $value): string
    {
        $value = strtolower(trim($value));
        return in_array($value, ['skip', 'overwrite'], true) ? $value : 'skip';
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

        // Handle names like "__items_import_sample.csv__" (csv__ -> csv).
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

    private function sanitizeImportUniqueField(string $value): string
    {
        $value = strtolower(trim($value));
        return in_array($value, ['name', 'sku'], true) ? $value : 'sku';
    }

    private function isEquivalentTypeImportField(string $field): bool
    {
        return in_array($field, ['type', 'product_type', 'item_type'], true);
    }

    private function sanitizeImportEncoding(string $value): string
    {
        $value = strtolower(trim($value));
        return in_array($value, ['utf-8', 'iso-8859-1', 'windows-1252'], true) ? $value : 'utf-8';
    }

    private function sanitizeImportDecimalFormat(string $value): string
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

    private function normalizeMappedImportNumericFields(array $mapped, string $decimalFormat): array
    {
        $numericFields = [
            'sales_rate',
            'purchase_rate',
            'opening_stock',
            'opening_stock_rate',
            'tax_rate_intra',
            'tax_rate_inter',
            'tax_percentage',
            'reorder_point',
        ];

        foreach ($numericFields as $field) {
            if (! array_key_exists($field, $mapped)) {
                continue;
            }
            $parsed = $this->parseImportDecimalByFormat($mapped[$field], $decimalFormat);
            if ($parsed !== null) {
                $mapped[$field] = $parsed;
            }
        }

        return $mapped;
    }

    private function parseImportDecimalByFormat($value, string $decimalFormat): ?string
    {
        if ($value === null) {
            return null;
        }

        $text = trim((string) $value);
        if ($text === '') {
            return null;
        }

        $normalized = str_replace([" ", "\xC2\xA0"], '', $text);
        if ($decimalFormat === '1234567,89') {
            $normalized = str_replace('.', '', $normalized);
            $normalized = str_replace(',', '.', $normalized);
        } else {
            $normalized = str_replace(',', '', $normalized);
        }

        if (! is_numeric($normalized)) {
            return null;
        }

        return $normalized;
    }

    private function validateImportMappedRow(array $mapped, string $importMode, string $uniqueField, int $rowNum): ?string
    {
        $name = trim((string) ($mapped['name'] ?? ''));
        $type = strtolower(trim((string) ($mapped['type'] ?? $mapped['product_type'] ?? $mapped['item_type'] ?? 'goods')));
        if ($type === 'services') {
            $type = 'service';
        }

        $salesRate = trim((string) ($mapped['sales_rate'] ?? ''));
        $purchaseRate = trim((string) ($mapped['purchase_rate'] ?? ''));
        $salesEnabled = array_key_exists('sales_enabled', $mapped)
            ? $this->isTruthyImportValue($mapped['sales_enabled'])
            : $salesRate !== '';
        $purchaseEnabled = array_key_exists('purchase_enabled', $mapped)
            ? $this->isTruthyImportValue($mapped['purchase_enabled'])
            : $purchaseRate !== '';
        $trackInventory = $this->isTruthyImportValue($mapped['track_inventory'] ?? 0);

        if ($name === '') {
            return "Row {$rowNum}: item name is required.";
        }
        if (! in_array($type, ['goods', 'service'], true)) {
            return "Row {$rowNum}: item type must be goods or service.";
        }
        if ($salesEnabled && ! is_numeric($salesRate)) {
            return "Row {$rowNum}: sales rate must be numeric when sales is enabled.";
        }
        if ($purchaseEnabled && ! is_numeric($purchaseRate)) {
            return "Row {$rowNum}: purchase rate must be numeric when purchase is enabled.";
        }
        if ($trackInventory) {
            if (! is_numeric((string) ($mapped['opening_stock'] ?? '0'))) {
                return "Row {$rowNum}: opening stock must be numeric when inventory tracking is enabled.";
            }
            if (! is_numeric((string) ($mapped['opening_stock_rate'] ?? '0'))) {
                return "Row {$rowNum}: opening stock rate must be numeric when inventory tracking is enabled.";
            }
        }
        if ($importMode === 'overwrite') {
            $uniqueValue = trim((string) ($mapped[$uniqueField] ?? ''));
            if ($uniqueField === 'item_id' && (! is_numeric($uniqueValue) || (int) $uniqueValue <= 0)) {
                return "Row {$rowNum}: item_id is required for overwrite mode.";
            }
            if (in_array($uniqueField, ['name', 'sku'], true) && $uniqueValue === '') {
                return "Row {$rowNum}: {$uniqueField} is required for overwrite mode.";
            }
        }
        if (! $salesEnabled && ! $purchaseEnabled) {
            return "Row {$rowNum}: at least one of sales or purchase should be enabled.";
        }

        return null;
    }

    private function findExistingImportItem(ItemModel $itemModel, array $data, string $uniqueField, string $name): ?array
    {
        if ($uniqueField === 'item_id') {
            $itemId = (int) ($data['item_id'] ?? ($data['id'] ?? 0));
            if ($itemId > 0) {
                return $itemModel->find($itemId);
            }
            return null;
        }

        if ($uniqueField === 'name') {
            if ($name === '') {
                return null;
            }
            return $itemModel->where('name', $name)->first();
        }

        $sku = trim((string) ($data['sku'] ?? ''));
        if ($sku === '') {
            return null;
        }

        return $itemModel->where('sku', $sku)->first();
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

    private function normalizeImportKey(string $value): string
    {
        $key = strtolower(trim($value));
        $key = str_replace([' ', '-', '/', '\\'], '_', $key);
        $key = preg_replace('/[^a-z0-9_]/', '', $key) ?? $key;
        return trim($key, '_');
    }

    private function warehouseLookupByName(): array
    {
        $warehouseModel = new WarehouseModel();
        $lookup = [];
        foreach ($warehouseModel->findAll() as $warehouse) {
            $lookup[strtolower((string) ($warehouse['name'] ?? ''))] = (int) ($warehouse['id'] ?? 0);
        }

        return $lookup;
    }

    private function associatedPriceListContext(int $itemId, array $item): array
    {
        $featureAvailable = $this->isPriceListFeatureAvailable();
        $featureEnabled = $this->isPriceListFeatureEnabled();
        $context = [
            'feature_available' => $featureAvailable,
            'feature_enabled' => $featureEnabled,
            'sales' => [],
            'purchases' => [],
            'available' => [],
        ];

        if (! $featureAvailable) {
            return $context;
        }

        $pivotModel = new PriceListItemModel();
        $rows = $pivotModel
            ->select([
                'price_list_items.price_list_id',
                'price_list_items.standard_rate',
                'price_list_items.custom_rate',
                'price_lists.name AS price_list_name',
                'price_lists.type AS price_list_type',
                'price_lists.item_rate_mode',
                'price_lists.percentage_type',
                'price_lists.percentage_value',
                'price_lists.round_off_to',
                'price_lists.status AS price_list_status',
            ])
            ->join('price_lists', 'price_lists.id = price_list_items.price_list_id', 'left')
            ->where('price_list_items.item_id', $itemId)
            ->orderBy('price_lists.name', 'ASC')
            ->findAll();

        $associatedIds = [];
        foreach ($rows as $row) {
            $priceListId = (int) ($row['price_list_id'] ?? 0);
            if ($priceListId <= 0) {
                continue;
            }

            $listType = strtolower((string) ($row['price_list_type'] ?? ''));
            if (! in_array($listType, ['sales', 'purchases'], true)) {
                continue;
            }

            $storedStandardRate = is_numeric($row['standard_rate'] ?? null)
                ? (float) $row['standard_rate']
                : null;
            $storedCustomRate = is_numeric($row['custom_rate'] ?? null)
                ? (float) $row['custom_rate']
                : null;
            $standardRate = $this->resolveAssociatedPriceListStandardRate($item, $listType, $storedStandardRate);
            $price = $this->resolveAssociatedPriceListRate($standardRate, $row, $storedCustomRate);

            $entry = [
                'id' => $priceListId,
                'name' => (string) ($row['price_list_name'] ?? 'Price List'),
                'type' => $listType,
                'price' => $price,
                'price_formatted' => 'Rs ' . number_format($price, 2),
                'discount' => $this->associatedPriceListDiscountLabel($row),
                'status' => strtolower((string) ($row['price_list_status'] ?? 'active')),
            ];

            $context[$listType][] = $entry;
            $associatedIds[$priceListId] = true;
        }

        $priceListModel = new PriceListModel();
        $availableRows = $priceListModel
            ->select('id, name, type, status')
            ->where('status', 'active')
            ->orderBy('name', 'ASC')
            ->findAll();

        foreach ($availableRows as $row) {
            $priceListId = (int) ($row['id'] ?? 0);
            if ($priceListId <= 0 || isset($associatedIds[$priceListId])) {
                continue;
            }

            $listType = strtolower((string) ($row['type'] ?? ''));
            if (! in_array($listType, ['sales', 'purchases'], true)) {
                continue;
            }

            $labelType = $listType === 'purchases' ? 'Purchase' : 'Sales';
            $context['available'][] = [
                'id' => $priceListId,
                'name' => (string) ($row['name'] ?? 'Price List'),
                'type' => $listType,
                'label' => (string) ($row['name'] ?? 'Price List') . ' (' . $labelType . ')',
            ];
        }

        return $context;
    }

    private function resolveAssociatedPriceListStandardRate(array $item, string $type, ?float $storedStandardRate): float
    {
        if ($storedStandardRate !== null && $storedStandardRate > 0) {
            return $storedStandardRate;
        }

        $baseRate = $type === 'purchases'
            ? (float) ($item['purchase_rate'] ?? 0)
            : (float) ($item['sales_rate'] ?? 0);
        if ($baseRate > 0) {
            return $baseRate;
        }

        return $storedStandardRate ?? 0.0;
    }

    private function resolveAssociatedPriceListRate(float $standardRate, array $priceList, ?float $storedCustomRate): float
    {
        $mode = strtolower((string) ($priceList['item_rate_mode'] ?? 'individual'));
        if ($mode === 'percentage') {
            $percentage = is_numeric($priceList['percentage_value'] ?? null)
                ? (float) $priceList['percentage_value']
                : 0.0;
            if ($percentage > 0) {
                $percentageType = strtolower((string) ($priceList['percentage_type'] ?? 'markup'));
                $factor = $percentage / 100;
                $amount = $percentageType === 'markdown'
                    ? ($standardRate * (1 - $factor))
                    : ($standardRate * (1 + $factor));
                $amount = max(0.0, $amount);

                return $this->roundAssociatedPriceListRate($amount, (string) ($priceList['round_off_to'] ?? 'never_mind'));
            }
        }

        if ($storedCustomRate !== null && $storedCustomRate >= 0) {
            return $storedCustomRate;
        }

        return $standardRate;
    }

    private function roundAssociatedPriceListRate(float $amount, string $roundOffTo): float
    {
        $normalized = strtolower(trim($roundOffTo));
        switch ($normalized) {
            case 'nearest_integer':
            case 'nearest_1_00':
                return max(0.0, round($amount, 0));
            case 'nearest_0_10':
                return max(0.0, round($amount * 10) / 10);
            case 'nearest_0_50':
                return max(0.0, round($amount * 2) / 2);
            case 'nearest_0_99':
                return $this->nearestAssociatedEnding($amount, 0.99);
            case 'nearest_0_49':
                return $this->nearestAssociatedEnding($amount, 0.49);
            case 'decimal_places':
            case 'never_mind':
            default:
                return max(0.0, round($amount, 2));
        }
    }

    private function nearestAssociatedEnding(float $amount, float $ending): float
    {
        $amount = max(0.0, $amount);
        $base = floor($amount);
        $lower = max(0.0, $base + $ending);
        $upper = $base + 1 + $ending;

        $chosen = abs($amount - $lower) <= abs($upper - $amount) ? $lower : $upper;
        return round($chosen, 2);
    }

    private function associatedPriceListDiscountLabel(array $priceList): string
    {
        $mode = strtolower((string) ($priceList['item_rate_mode'] ?? ''));
        if ($mode !== 'percentage') {
            return '-';
        }

        $percentage = is_numeric($priceList['percentage_value'] ?? null)
            ? (float) $priceList['percentage_value']
            : 0.0;
        if ($percentage <= 0) {
            return '-';
        }

        $percentageText = $this->trimTrailingZeroes($percentage);
        $percentageType = strtolower((string) ($priceList['percentage_type'] ?? 'markup'));
        if ($percentageType === 'markdown') {
            return 'Markdown ' . $percentageText . '%';
        }

        return 'Markup ' . $percentageText . '%';
    }

    private function trimTrailingZeroes(float $value): string
    {
        $text = number_format($value, 4, '.', '');
        return rtrim(rtrim($text, '0'), '.');
    }

    private function isPriceListFeatureAvailable(): bool
    {
        $db = db_connect();
        return $db->tableExists('price_lists') && $db->tableExists('price_list_items');
    }

    private function isPriceListFeatureEnabled(): bool
    {
        if (! $this->isPriceListFeatureAvailable()) {
            return false;
        }

        return (int) ($this->itemPreferences()['price_lists_enabled'] ?? 0) === 1;
    }

    private function itemPreferences(): array
    {
        $defaults = [
            'inventory_enabled' => 0,
            'inventory_start_date' => null,
            'notify_on_reorder' => 0,
            'notify_user' => null,
            'hsn_sac_enabled' => 1,
            'hsn_sac_mandate' => 4,
            'quantity_precision' => 2,
            'allow_duplicate_item_names' => 0,
            'enhanced_item_search' => 0,
            'price_lists_enabled' => 0,
            'line_item_pricebook' => 0,
            'warning_out_of_stock' => 0,
            'track_landed_cost' => 0,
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

    private function trackedInventoryItemCount(): int
    {
        $db = db_connect();
        if (! $db->tableExists('items') || ! $db->fieldExists('track_inventory', 'items')) {
            return 0;
        }

        $itemModel = new ItemModel();
        return (int) $itemModel->where('track_inventory', 1)->countAllResults();
    }

    private function storeUploadedItemImage(?string $existingPath): array
    {
        $file = $this->request->getFile('item_image');
        $removeImage = ! empty($this->request->getPost('remove_image'));
        $existingPath = $this->nullableString($existingPath);

        if ($removeImage && $existingPath !== null) {
            $this->deleteItemImage($existingPath);
            $existingPath = null;
        }

        if (! $file || $file->getError() === UPLOAD_ERR_NO_FILE) {
            return [$existingPath, null];
        }

        if (! $file->isValid()) {
            return [$existingPath, 'Image upload failed. Please try again.'];
        }

        if ((int) $file->getSize() > 2 * 1024 * 1024) {
            return [$existingPath, 'Image size must be 2 MB or less.'];
        }

        $allowedMimes = ['image/jpeg', 'image/png', 'image/webp', 'image/gif'];
        $mimeType = strtolower((string) $file->getMimeType());
        if (! in_array($mimeType, $allowedMimes, true)) {
            return [$existingPath, 'Only JPG, PNG, WEBP, or GIF images are allowed.'];
        }

        $uploadDir = FCPATH . 'uploads' . DIRECTORY_SEPARATOR . 'items';
        if (! is_dir($uploadDir) && ! @mkdir($uploadDir, 0775, true) && ! is_dir($uploadDir)) {
            return [$existingPath, 'Unable to prepare image upload directory.'];
        }

        $newName = $file->getRandomName();
        $file->move($uploadDir, $newName, true);
        $newPath = 'uploads/items/' . $newName;

        if ($existingPath !== null) {
            $this->deleteItemImage($existingPath);
        }

        return [$newPath, null];
    }

    private function deleteItemImage(string $path): void
    {
        $relativePath = trim(str_replace('\\', '/', $path), '/');
        if ($relativePath === '' || ! str_starts_with($relativePath, 'uploads/items/')) {
            return;
        }

        $fullPath = FCPATH . str_replace('/', DIRECTORY_SEPARATOR, $relativePath);
        if (is_file($fullPath)) {
            @unlink($fullPath);
        }
    }

    private function adjustmentAccountOptions(): array
    {
        return [
            'Other Current Asset' => [
                'Other Current Asset',
                'Advance Tax',
                'Employee Advance',
                'Prepaid Expenses',
                'TDS Receivable',
            ],
            'Cash' => [
                'Cash',
                'Petty Cash',
                'Undeposited Funds',
            ],
            'Fixed Asset' => [
                'Fixed Asset',
                'Furniture and Equipment',
            ],
            'Other Current Liability' => [
                'Other Current Liability',
                'Employee Reimbursements',
                'Opening Balance Adjustments',
                'TDS Payable',
                'Unearned Revenue',
            ],
            'Non Current Liability' => [
                'Non Current Liability',
                'Construction Loans',
                'Mortgages',
            ],
            'Equity' => [
                'Equity',
                'Capital Stock',
                'Distributions',
                'Dividends Paid',
                'Drawings',
                'Investments',
                'Opening Balance Offset',
                "Owner's Equity",
            ],
            'Income' => [
                'Income',
                'Discount',
                'General Income',
                'Interest Income',
                'Late Fee Income',
                'Other Charges',
                'Sales',
                'Shipping Charge',
            ],
            'Expense' => [
                'Expense',
                'Advertising And Marketing',
                'Automobile Expense',
                'Bad Debt',
                'Bank Fees and Charges',
                'Consultant Expense',
                'Contract Assets',
                'Credit Card Charges',
                'Depreciation And Amortisation',
                'Depreciation Expense',
                'IT and Internet Expenses',
                'Janitorial Expense',
                'Lodging',
                'Meals and Entertainment',
                'Merchandise',
                'Office Supplies',
                'Other Expenses',
                'Postage',
                'Printing and Stationery',
                'Purchase Discounts',
                'Raw Materials And Consumables',
                'Rent Expense',
                'Repairs and Maintenance',
                'Salaries and Employee Wages',
                'Telephone Expense',
                'Transportation Expense',
                'Travel Expense',
                'Uncategorized',
            ],
            'Cost Of Goods Sold' => [
                'Cost Of Goods Sold',
                'Cost of Goods Sold',
                'Job Costing',
                'Labor',
                'Materials',
                'Subcontractor',
            ],
        ];
    }

    private function flatAdjustmentAccounts(): array
    {
        $flattened = [];
        foreach ($this->adjustmentAccountOptions() as $groupAccounts) {
            foreach ($groupAccounts as $account) {
                $flattened[$account] = $account;
            }
        }

        return array_values($flattened);
    }

    private function adjustmentReasonOptions(): array
    {
        return [
            'Quantity Increased',
            'Quantity Decreased',
            'Damaged Goods',
            'Inventory Recount',
            'Stock Loss',
            'Stock Gain',
            'Price Decrease',
            'Price Increase',
            'Market Revaluation',
            'Other',
        ];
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

    private function itemFormOptions(): array
    {
        return [
            'salesAccounts' => ['sales', 'service_income', 'other_income'],
            'purchaseAccounts' => ['cogs', 'purchases', 'expense'],
            'inventoryAccounts' => ['inventory_asset'],
            'inventoryValuationMethods' => [
                'fifo' => 'FIFO (First In First Out)',
                'wac' => 'WAC (Weighted Average Costing)',
            ],
            'units' => ['pcs', 'box', 'pack', 'kg', 'gm', 'ltr', 'mtr', 'hour', 'service'],
            'preferredVendors' => $this->preferredVendorOptions(),
            'tagSuggestions' => $this->tagSuggestions(),
        ];
    }

    private function preferredVendorOptions(): array
    {
        $itemModel = new ItemModel();
        $rows = $itemModel
            ->select('preferred_vendor')
            ->where('preferred_vendor IS NOT NULL', null, false)
            ->where('preferred_vendor !=', '')
            ->findAll();

        $vendors = [];
        foreach ($rows as $row) {
            $vendor = trim((string) ($row['preferred_vendor'] ?? ''));
            if ($vendor !== '') {
                $vendors[$vendor] = $vendor;
            }
        }

        ksort($vendors);
        return array_values($vendors);
    }

    private function tagSuggestions(): array
    {
        $itemModel = new ItemModel();
        $rows = $itemModel
            ->select('reporting_tags')
            ->where('reporting_tags IS NOT NULL', null, false)
            ->where('reporting_tags !=', '')
            ->findAll();

        $tags = [];
        foreach ($rows as $row) {
            $value = (string) ($row['reporting_tags'] ?? '');
            foreach (preg_split('/[,;]+/', $value) ?: [] as $rawTag) {
                $tag = trim($rawTag);
                if ($tag !== '') {
                    $tags[$tag] = $tag;
                }
            }
        }

        ksort($tags);
        return array_values($tags);
    }

    private function nullableString($value): ?string
    {
        $text = trim((string) $value);
        return $text !== '' ? $text : null;
    }

    private function nullableInteger($value): ?int
    {
        if ($value === null || $value === '' || ! is_numeric((string) $value)) {
            return null;
        }

        return (int) $value;
    }

    private function nullableDecimal($value): ?string
    {
        if ($value === null || $value === '' || ! is_numeric((string) $value)) {
            return null;
        }

        return (string) $value;
    }

    private function decimalOrDefault($value, string $default): string
    {
        if ($value === null || $value === '' || ! is_numeric((string) $value)) {
            return $default;
        }

        return (string) $value;
    }

    private function isTruthyImportValue($value): bool
    {
        if (is_bool($value)) {
            return $value;
        }

        $normalized = strtolower(trim((string) $value));
        return in_array($normalized, ['1', 'yes', 'true', 'on'], true);
    }

    private function parseImportTaxableValue($value): bool
    {
        if ($value === null) {
            return true;
        }

        $normalized = strtolower(trim((string) $value));
        if ($normalized === '') {
            return true;
        }

        if (in_array($normalized, ['taxable', 'gst', '1', 'yes', 'true', 'on'], true)) {
            return true;
        }

        if (
            str_contains($normalized, 'non')
            || str_contains($normalized, 'exempt')
            || str_contains($normalized, 'out_of_scope')
            || str_contains($normalized, 'out of scope')
        ) {
            return false;
        }

        return $this->isTruthyImportValue($value);
    }

    private function normalizeTaxPreference($value, string $fallback = 'taxable'): string
    {
        $normalized = strtolower(trim((string) $value));
        $allowed = ['taxable', 'non_taxable', 'out_of_scope', 'non_gst_supply'];

        if (! in_array($normalized, $allowed, true)) {
            $normalized = strtolower(trim($fallback));
        }

        if (! in_array($normalized, $allowed, true)) {
            return 'taxable';
        }

        return $normalized;
    }

    private function taxPreferenceIsTaxable(string $taxPreference): bool
    {
        return $this->normalizeTaxPreference($taxPreference) === 'taxable';
    }

    private function importStatusToActiveValue($value): ?int
    {
        if ($value === null || trim((string) $value) === '') {
            return null;
        }

        $normalized = strtolower(trim((string) $value));
        if (in_array($normalized, ['active', '1', 'yes', 'true', 'on'], true)) {
            return 1;
        }
        if (in_array($normalized, ['inactive', '0', 'no', 'false', 'off'], true)) {
            return 0;
        }

        return null;
    }

    private function normalizeTags($value): ?string
    {
        $raw = trim((string) $value);
        if ($raw === '') {
            return null;
        }

        $parts = preg_split('/[,;]+/', $raw) ?: [];
        $unique = [];
        foreach ($parts as $part) {
            $tag = trim($part);
            if ($tag !== '') {
                $unique[$tag] = $tag;
            }
        }

        return $unique === [] ? null : implode(', ', array_values($unique));
    }

    private function warehouseOptions(): array
    {
        $model = new WarehouseModel();
        return $model->orderBy('is_default', 'DESC')->orderBy('name', 'ASC')->findAll();
    }

    private function warehouseMap(): array
    {
        $map = [];
        foreach ($this->warehouseOptions() as $warehouse) {
            $map[(int) $warehouse['id']] = (string) $warehouse['name'];
        }

        return $map;
    }

    private function warehouseNameById(?int $warehouseId): ?string
    {
        if (! $warehouseId) {
            return null;
        }

        $model = new WarehouseModel();
        $warehouse = $model->find($warehouseId);
        return $warehouse['name'] ?? null;
    }

    private function normalizeWarehouseId($warehouseId): ?int
    {
        if ($warehouseId === null || $warehouseId === '') {
            return null;
        }

        $warehouseId = (int) $warehouseId;
        return $warehouseId > 0 ? $warehouseId : null;
    }

    private function resolveAdjustmentRedirectUrl(string $path, string $fallbackPath): string
    {
        $path = trim($path);
        if ($path === '') {
            return site_url($fallbackPath);
        }

        if (preg_match('#^(https?:)?//#i', $path) === 1) {
            return site_url($fallbackPath);
        }

        $path = ltrim($path, '/');
        if ($path === '' || str_contains($path, '..')) {
            return site_url($fallbackPath);
        }

        return site_url($path);
    }

    private function stockMapByWarehouse(int $itemId): array
    {
        $movementModel = new StockMovementModel();
        $rows = $movementModel
            ->select(
                "warehouse_id,
                SUM(CASE WHEN direction = 'in' THEN quantity ELSE 0 END) AS qty_in,
                SUM(CASE WHEN direction = 'out' THEN quantity ELSE 0 END) AS qty_out"
            )
            ->where('item_id', $itemId)
            ->groupBy('warehouse_id')
            ->findAll();

        $map = [];
        foreach ($rows as $row) {
            $wid = (int) ($row['warehouse_id'] ?? 0);
            $map[$wid] = (int) ($row['qty_in'] ?? 0) - (int) ($row['qty_out'] ?? 0);
        }

        return $map;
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

    private function readItemSearchFilters(): array
    {
        return [
            'item_name' => trim((string) $this->request->getGet('search_item_name')),
            'description' => trim((string) $this->request->getGet('search_description')),
            'rate' => trim((string) $this->request->getGet('search_rate')),
            'purchase_rate' => trim((string) $this->request->getGet('search_purchase_rate')),
            'sales_account' => trim((string) $this->request->getGet('search_sales_account')),
            'purchase_account' => trim((string) $this->request->getGet('search_purchase_account')),
            'unit' => trim((string) $this->request->getGet('search_unit')),
        ];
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

    private function nextClonedItemName(string $originalName): string
    {
        $base = trim($originalName) !== '' ? trim($originalName) : 'Item';
        $itemModel = new ItemModel();

        $candidate = $base . ' (Copy)';
        if (! $itemModel->where('name', $candidate)->first()) {
            return $candidate;
        }

        for ($i = 2; $i <= 99; $i++) {
            $candidate = $base . ' (Copy ' . $i . ')';
            if (! $itemModel->where('name', $candidate)->first()) {
                return $candidate;
            }
        }

        return $base . ' (Copy ' . time() . ')';
    }
}
