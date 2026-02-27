<?php

namespace App\Controllers\Inventory;

use App\Controllers\BaseController;
use App\Models\Inventory\InventoryAdjustmentAttachmentModel;
use App\Models\Inventory\InventoryAdjustmentModel;
use App\Models\Inventory\ItemModel;
use App\Models\Inventory\StockMovementModel;
use CodeIgniter\Exceptions\PageNotFoundException;
use DateTime;

class Adjustments extends BaseController
{
    public function index()
    {
        [$type, $period, $query, $sort, $dir, $advanced] = $this->normalizedListFilters();
        $rows = $this->fetchAdjustmentRows($type, $period, $query, $sort, $dir, $advanced);

        $currentUser = trim((string) (session('user_name') ?? session('username') ?? 'User'));
        if ($currentUser === '') {
            $currentUser = 'User';
        }

        return view('Inventory/adjustments/index', [
            'title'        => 'Inventory Adjustments',
            'adjustments'  => $rows,
            'filterType'   => $type,
            'filterPeriod' => $period,
            'searchQuery'  => $query,
            'searchFilters'=> $advanced,
            'searchItems'  => $this->searchableInventoryItems(),
            'searchReasons'=> $this->adjustmentReasonOptions(),
            'sortField'    => $sort,
            'sortDir'      => $dir,
            'currentUser'  => $currentUser,
        ]);
    }

    public function create()
    {
        $items = $this->inventoryItemsForAdjustmentForm();

        return view('Inventory/adjustments/create', [
            'title'              => 'New Inventory Adjustment',
            'items'              => $items,
            'adjustmentAccounts' => $this->adjustmentAccountOptions(),
            'adjustmentReasons'  => $this->adjustmentReasonOptions(),
            'formMode'           => 'create',
            'formAction'         => site_url('inventory/adjustments'),
            'cancelUrl'          => site_url('inventory/adjustments'),
            'pageHeading'        => 'New Adjustment',
        ]);
    }

    public function edit($id)
    {
        $adjustmentId = (int) $id;
        if ($adjustmentId <= 0) {
            throw new PageNotFoundException('Inventory adjustment not found.');
        }

        $model = new InventoryAdjustmentModel();
        $adjustment = $model
            ->select('inventory_adjustments.*, items.name AS item_name, items.unit AS item_unit')
            ->join('items', 'items.id = inventory_adjustments.item_id', 'left')
            ->where('inventory_adjustments.id', $adjustmentId)
            ->first();

        if (! is_array($adjustment)) {
            throw new PageNotFoundException('Inventory adjustment not found.');
        }

        $status = strtolower((string) ($adjustment['status'] ?? 'draft'));
        if ($status !== 'adjusted') {
            return redirect()->to(site_url('inventory/adjustments/' . $adjustmentId))
                ->with('error', 'Edit is available only for adjusted inventory adjustments.');
        }

        $returnUrlRaw = trim((string) $this->request->getGet('return_url'));
        $cancelUrl = $this->resolveListRedirectUrl($returnUrlRaw);
        if ($cancelUrl === site_url('inventory/adjustments')) {
            $cancelUrl = site_url('inventory/adjustments/' . $adjustmentId);
        }

        $items = $this->inventoryItemsForAdjustmentForm();
        $editingItemId = (int) ($adjustment['item_id'] ?? 0);
        foreach ($items as &$formItem) {
            if ((int) ($formItem['id'] ?? 0) !== $editingItemId) {
                continue;
            }
            if (strtolower((string) ($adjustment['adjustment_type'] ?? 'quantity')) === 'quantity' && $adjustment['quantity_available'] !== null) {
                $formItem['current_stock'] = (float) $adjustment['quantity_available'];
                $formItem['current_value'] = (float) $formItem['current_stock'] * (float) ($formItem['cost_price'] ?? 0);
            } elseif ($adjustment['current_value'] !== null) {
                $formItem['current_value'] = (float) $adjustment['current_value'];
            }
            break;
        }
        unset($formItem);

        $initialQtyAdjusted = $adjustment['quantity_adjusted'] !== null
            ? (string) ((int) round((float) $adjustment['quantity_adjusted']))
            : '';
        $initialNewQty = $adjustment['new_quantity_on_hand'] !== null
            ? (string) ((int) round((float) $adjustment['new_quantity_on_hand']))
            : '';
        $initialRow = [
            'item_id' => (string) ((int) ($adjustment['item_id'] ?? 0)),
            'new_quantity_on_hand' => $initialNewQty,
            'quantity_adjusted' => $initialQtyAdjusted,
            'changed_value' => (string) ($adjustment['changed_value'] ?? ''),
            'adjusted_value' => (string) ($adjustment['adjusted_value'] ?? ''),
            'cost_price' => (string) ($adjustment['cost_price'] ?? ''),
            'line_description' => (string) ($adjustment['description'] ?? ''),
        ];

        return view('Inventory/adjustments/create', [
            'title'              => 'Edit Inventory Adjustment',
            'items'              => $items,
            'adjustmentAccounts' => $this->adjustmentAccountOptions(),
            'adjustmentReasons'  => $this->adjustmentReasonOptions(),
            'formMode'           => 'edit',
            'formAction'         => site_url('inventory/adjustments/' . $adjustmentId),
            'cancelUrl'          => $cancelUrl,
            'pageHeading'        => 'Edit Adjustment',
            'editingAdjustment'  => $adjustment,
            'initialRows'        => [$initialRow],
            'existingAttachments'=> $this->fetchAdjustmentAttachments($adjustmentId),
        ]);
    }

    public function show($id)
    {
        $adjustmentId = (int) $id;
        if ($adjustmentId <= 0) {
            throw new PageNotFoundException('Inventory adjustment not found.');
        }

        [$type, $period, $query, $sort, $dir, $advanced] = $this->normalizedListFilters();

        $model = new InventoryAdjustmentModel();
        $adjustment = $model
            ->select('inventory_adjustments.*, items.name AS item_name, items.unit AS item_unit')
            ->join('items', 'items.id = inventory_adjustments.item_id', 'left')
            ->where('inventory_adjustments.id', $adjustmentId)
            ->first();

        if (! is_array($adjustment)) {
            throw new PageNotFoundException('Inventory adjustment not found.');
        }

        $currentUser = trim((string) (session('user_name') ?? session('username') ?? 'User'));
        if ($currentUser === '') {
            $currentUser = 'User';
        }

        $rows = $this->fetchAdjustmentRows($type, $period, $query, $sort, $dir, $advanced);

        return view('Inventory/adjustments/show', [
            'title'       => 'Adjustment Details',
            'adjustment'  => $adjustment,
            'adjustments' => $rows,
            'currentUser' => $currentUser,
            'filterType'  => $type,
            'filterPeriod'=> $period,
            'searchQuery' => $query,
            'sortField'   => $sort,
            'sortDir'     => $dir,
            'listUrl'     => site_url('inventory/adjustments'),
            'adjustmentAccounts' => $this->adjustmentAccountOptions(),
            'attachments' => $this->fetchAdjustmentAttachments($adjustmentId),
        ]);
    }

    public function updateMeta($id)
    {
        $adjustmentId = (int) $id;
        $returnUrl = $this->resolveListRedirectUrl((string) $this->request->getPost('return_url'));

        if ($adjustmentId <= 0) {
            return redirect()->to($returnUrl)->with('error', 'Inventory adjustment not found.');
        }

        $model = new InventoryAdjustmentModel();
        $adjustment = $model->find($adjustmentId);
        if (! is_array($adjustment)) {
            return redirect()->to($returnUrl)->with('error', 'Inventory adjustment not found.');
        }

        $status = strtolower((string) ($adjustment['status'] ?? 'draft'));
        if ($status !== 'adjusted') {
            return redirect()->to($returnUrl)->with('error', 'Edit is available only for adjusted inventory adjustments.');
        }

        $adjustmentDate = trim((string) $this->request->getPost('adjustment_date'));
        $adjustmentAccount = trim((string) $this->request->getPost('adjustment_account'));
        $referenceNumber = trim((string) $this->request->getPost('reference_number'));
        $reason = trim((string) $this->request->getPost('reason'));
        $description = trim((string) $this->request->getPost('description'));

        $errors = [];
        $dateObj = DateTime::createFromFormat('Y-m-d', $adjustmentDate);
        if ($adjustmentDate === '' || ! $dateObj || $dateObj->format('Y-m-d') !== $adjustmentDate) {
            $errors[] = 'Date is required and must be valid.';
        }

        $validAccounts = $this->flatAdjustmentAccounts();
        if ($adjustmentAccount === '') {
            $errors[] = 'Account is required.';
        } elseif (! in_array($adjustmentAccount, $validAccounts, true)) {
            $errors[] = 'Selected account is invalid.';
        }

        if ($reason === '') {
            $errors[] = 'Please specify a reason for the adjustment';
        } elseif (mb_strlen($reason) > 191) {
            $errors[] = 'Reason cannot exceed 191 characters.';
        }

        if ($referenceNumber !== '' && mb_strlen($referenceNumber) > 100) {
            $errors[] = 'Reference Number cannot exceed 100 characters.';
        }
        if ($description !== '' && mb_strlen($description) > 500) {
            $errors[] = 'Description cannot exceed 500 characters.';
        }

        if ($errors !== []) {
            return redirect()->to($returnUrl)->with('error', (string) $errors[0]);
        }

        $updated = $model->update($adjustmentId, [
            'adjustment_date' => $adjustmentDate,
            'adjustment_account' => $adjustmentAccount,
            'reference_number' => $referenceNumber !== '' ? $referenceNumber : null,
            'reason' => $reason,
            'description' => $description !== '' ? $description : null,
        ]);

        if ($updated === false) {
            return redirect()->to($returnUrl)->with('error', 'Unable to update inventory adjustment.');
        }

        return redirect()->to($returnUrl)->with('success', 'Inventory adjustment updated.');
    }

    public function update($id)
    {
        $adjustmentId = (int) $id;
        $returnUrl = $this->resolveListRedirectUrl((string) $this->request->getPost('return_url'));
        if ($returnUrl === site_url('inventory/adjustments')) {
            $returnUrl = site_url('inventory/adjustments/' . $adjustmentId);
        }

        if ($adjustmentId <= 0) {
            return redirect()->to(site_url('inventory/adjustments'))->with('error', 'Inventory adjustment not found.');
        }

        $adjustmentModel = new InventoryAdjustmentModel();
        $existing = $adjustmentModel->find($adjustmentId);
        if (! is_array($existing)) {
            return redirect()->to(site_url('inventory/adjustments'))->with('error', 'Inventory adjustment not found.');
        }

        $status = strtolower((string) ($existing['status'] ?? 'draft'));
        if ($status !== 'adjusted') {
            return redirect()->to($returnUrl)->with('error', 'Edit is available only for adjusted inventory adjustments.');
        }

        $adjustmentType = strtolower(trim((string) $this->request->getPost('adjustment_type')));
        if (! in_array($adjustmentType, ['quantity', 'value'], true)) {
            $adjustmentType = 'quantity';
        }

        $adjustmentDate = trim((string) $this->request->getPost('adjustment_date'));
        $adjustmentAccount = trim((string) $this->request->getPost('adjustment_account'));
        $referenceNumber = trim((string) $this->request->getPost('reference_number'));
        $reason = trim((string) $this->request->getPost('reason'));
        $description = trim((string) $this->request->getPost('description'));
        $rows = $this->request->getPost('rows');
        $rows = is_array($rows) ? $rows : [];

        $errors = [];
        $dateObj = DateTime::createFromFormat('Y-m-d', $adjustmentDate);
        if ($adjustmentDate === '' || ! $dateObj || $dateObj->format('Y-m-d') !== $adjustmentDate) {
            $errors[] = 'Date is required and must be valid.';
        }

        $validAccounts = $this->flatAdjustmentAccounts();
        if ($adjustmentAccount === '') {
            $errors[] = 'Account is required.';
        } elseif (! in_array($adjustmentAccount, $validAccounts, true)) {
            $errors[] = 'Selected account is invalid.';
        }

        if ($reason === '') {
            $errors[] = 'Please specify a reason for the adjustment';
        } elseif (mb_strlen($reason) > 191) {
            $errors[] = 'Reason cannot exceed 191 characters.';
        }

        if ($referenceNumber !== '' && mb_strlen($referenceNumber) > 100) {
            $errors[] = 'Reference Number cannot exceed 100 characters.';
        }
        if ($description !== '' && mb_strlen($description) > 500) {
            $errors[] = 'Description cannot exceed 500 characters.';
        }

        $selectedRows = [];
        foreach ($rows as $row) {
            if (! is_array($row)) {
                continue;
            }
            $itemId = (int) ($row['item_id'] ?? 0);
            if ($itemId > 0) {
                $selectedRows[] = $row;
            }
        }
        if ($selectedRows === []) {
            $errors[] = 'Please add at least one adjustment row.';
        } elseif (count($selectedRows) > 1) {
            $errors[] = 'Only one item row can be edited at a time.';
        }

        $itemModel = new ItemModel();
        $movementModel = new StockMovementModel();

        $prepared = null;
        if ($errors === []) {
            $row = $selectedRows[0];
            $itemId = (int) ($row['item_id'] ?? 0);
            $item = $itemModel->find($itemId);
            if (! is_array($item) || empty($item['track_inventory'])) {
                $errors[] = 'Selected item is invalid for inventory adjustment.';
            } else {
                $appliedMovementId = (int) ($existing['applied_movement_id'] ?? 0);
                $oldMovementEffect = 0;
                $oldMovementItemId = (int) ($existing['item_id'] ?? 0);
                if ($appliedMovementId > 0) {
                    $movementRow = $movementModel->find($appliedMovementId);
                    if (is_array($movementRow)) {
                        $oldMovementItemId = (int) ($movementRow['item_id'] ?? $oldMovementItemId);
                        $oldDirection = strtolower((string) ($movementRow['direction'] ?? ''));
                        $oldQty = (int) ($movementRow['quantity'] ?? 0);
                        if ($oldDirection === 'in') {
                            $oldMovementEffect = $oldQty;
                        } elseif ($oldDirection === 'out') {
                            $oldMovementEffect = -$oldQty;
                        }
                    }
                } elseif (strtolower((string) ($existing['adjustment_type'] ?? '')) === 'quantity') {
                    $oldMovementEffect = (int) round((float) ($existing['quantity_adjusted'] ?? 0));
                }

                $currentStock = $this->getCurrentStock($itemId);
                if ($itemId === $oldMovementItemId && $oldMovementEffect !== 0) {
                    $currentStock -= $oldMovementEffect;
                }
                $currentCostPrice = (float) ($item['purchase_rate'] ?? $item['opening_stock_rate'] ?? 0);
                $currentValue = $currentStock * $currentCostPrice;

                $newQuantityRaw = trim((string) ($row['new_quantity_on_hand'] ?? ''));
                $quantityAdjustedRaw = trim((string) ($row['quantity_adjusted'] ?? ''));
                $costPriceRaw = trim((string) ($row['cost_price'] ?? ''));
                $changedValueRaw = trim((string) ($row['changed_value'] ?? ''));
                $adjustedValueRaw = trim((string) ($row['adjusted_value'] ?? ''));
                $lineDescription = trim((string) ($row['line_description'] ?? ''));

                if ($lineDescription !== '' && mb_strlen($lineDescription) > 500) {
                    $errors[] = 'Line description cannot exceed 500 characters.';
                }

                $quantityAdjusted = null;
                $newQuantityOnHand = null;
                $costPrice = null;
                $changedValue = null;
                $adjustedValue = null;

                if ($errors === [] && $adjustmentType === 'quantity') {
                    if ($quantityAdjustedRaw === '' && $newQuantityRaw === '') {
                        $errors[] = 'Please enter adjustment quantity';
                    }

                    if ($errors === [] && $quantityAdjustedRaw !== '') {
                        if (! preg_match('/^[+-]?\d+$/', $quantityAdjustedRaw)) {
                            $errors[] = 'Quantity Adjusted must be a whole number.';
                        } else {
                            $quantityAdjusted = (int) $quantityAdjustedRaw;
                        }
                    }

                    if ($errors === [] && $newQuantityRaw !== '') {
                        if (! preg_match('/^\d+$/', $newQuantityRaw)) {
                            $errors[] = 'New Quantity on hand must be a whole number.';
                        } else {
                            $newQuantityOnHand = (int) $newQuantityRaw;
                        }
                    }

                    if ($errors === [] && $quantityAdjusted === null && $newQuantityOnHand !== null) {
                        $quantityAdjusted = $newQuantityOnHand - $currentStock;
                    }
                    if ($errors === [] && $newQuantityOnHand === null && $quantityAdjusted !== null) {
                        $newQuantityOnHand = $currentStock + $quantityAdjusted;
                    }

                    if ($errors === [] && $newQuantityOnHand !== ($currentStock + (int) $quantityAdjusted)) {
                        $errors[] = 'Quantity Adjusted and New Quantity on hand do not match.';
                    }
                    if ($errors === [] && $newQuantityOnHand < 0) {
                        $errors[] = 'New Quantity on hand cannot be negative.';
                    }
                    if ($errors === [] && (int) $quantityAdjusted === 0) {
                        $errors[] = 'Transactions cannot be created with Zero Quantity.';
                    }

                    if ($errors === [] && $costPriceRaw !== '') {
                        if (! is_numeric($costPriceRaw)) {
                            $errors[] = 'Cost Price must be numeric.';
                        } else {
                            $costPrice = (float) $costPriceRaw;
                            if ($costPrice < 0) {
                                $errors[] = 'Cost Price cannot be negative.';
                            }
                        }
                    }
                }

                if ($errors === [] && $adjustmentType === 'value') {
                    if ($currentStock <= 0) {
                        $errors[] = 'Oops! Value Adjustment cannot be done if the stock level is zero.';
                    }
                    if ($errors === [] && $changedValueRaw === '' && $adjustedValueRaw === '') {
                        $errors[] = 'Enter Adjusted Value or Changed Value.';
                    }

                    if ($errors === [] && $changedValueRaw !== '') {
                        if (! is_numeric($changedValueRaw)) {
                            $errors[] = 'Changed Value must be numeric.';
                        } else {
                            $changedValue = (float) $changedValueRaw;
                        }
                    }
                    if ($errors === [] && $adjustedValueRaw !== '') {
                        if (! is_numeric($adjustedValueRaw)) {
                            $errors[] = 'Adjusted Value must be numeric.';
                        } else {
                            $adjustedValue = (float) $adjustedValueRaw;
                        }
                    }

                    if ($errors === [] && $adjustedValue === null && $changedValue !== null) {
                        $adjustedValue = $changedValue - $currentValue;
                    }
                    if ($errors === [] && $changedValue === null && $adjustedValue !== null) {
                        $changedValue = $currentValue + $adjustedValue;
                    }

                    if ($errors === []) {
                        $expectedChangedValue = $currentValue + (float) $adjustedValue;
                        if (abs((float) $changedValue - $expectedChangedValue) > 0.01) {
                            $errors[] = 'Adjusted Value and Changed Value do not match.';
                        }
                    }

                    if ($errors === [] && (float) $changedValue < 0) {
                        $errors[] = 'Changed Value cannot be negative.';
                    }
                    if ($errors === [] && abs((float) $adjustedValue) < 0.00001) {
                        $errors[] = 'Adjusted Value cannot be zero.';
                    }
                }

                if ($errors === []) {
                    $prepared = [
                        'item' => $item,
                        'item_id' => $itemId,
                        'current_stock' => $currentStock,
                        'current_value' => $currentValue,
                        'quantity_adjusted' => $quantityAdjusted,
                        'new_quantity_on_hand' => $newQuantityOnHand,
                        'cost_price' => $costPrice,
                        'changed_value' => $changedValue,
                        'adjusted_value' => $adjustedValue,
                        'line_description' => $lineDescription,
                    ];
                }
            }
        }

        if ($errors !== [] || ! is_array($prepared)) {
            return redirect()->back()
                ->withInput()
                ->with('adjustment_errors', array_values(array_unique($errors)));
        }

        $db = db_connect();
        $db->transBegin();

        $item = $prepared['item'];
        $itemId = (int) $prepared['item_id'];
        $currentStock = (int) $prepared['current_stock'];
        $currentValue = (float) $prepared['current_value'];
        $quantityAdjusted = $prepared['quantity_adjusted'];
        $newQuantityOnHand = $prepared['new_quantity_on_hand'];
        $costPrice = $prepared['cost_price'];
        $changedValue = $prepared['changed_value'];
        $adjustedValue = $prepared['adjusted_value'];
        $lineDescription = trim((string) ($prepared['line_description'] ?? ''));
        $resolvedDescription = $lineDescription !== '' ? $lineDescription : $description;

        $appliedMovementId = (int) ($existing['applied_movement_id'] ?? 0);
        if ($adjustmentType === 'quantity') {
            $direction = (int) $quantityAdjusted > 0 ? 'in' : 'out';
            $movementQty = abs((int) $quantityAdjusted);
            if ($direction === 'out' && $movementQty > $currentStock) {
                $db->transRollback();
                return redirect()->back()
                    ->withInput()
                    ->with('adjustment_errors', ['Insufficient stock for quantity reduction.']);
            }

            $movementPayload = [
                'item_id'      => $itemId,
                'warehouse_id' => $this->normalizeWarehouseId($item['default_warehouse_id'] ?? null),
                'direction'    => $direction,
                'quantity'     => $movementQty,
                'source_type'  => 'inventory_adjustment_quantity',
                'source_id'    => $adjustmentId,
                'note'         => $this->buildAdjustmentMovementNote(
                    $adjustmentType,
                    $adjustmentAccount,
                    $reason,
                    $referenceNumber !== '' ? $referenceNumber : null,
                    $resolvedDescription !== '' ? $resolvedDescription : null,
                    (int) $quantityAdjusted,
                    $costPrice !== null ? (float) $costPrice : null,
                    null
                ),
                'created_at'   => $adjustmentDate . ' ' . date('H:i:s'),
            ];

            if ($appliedMovementId > 0) {
                $updatedMovement = $movementModel->update($appliedMovementId, $movementPayload);
                if ($updatedMovement === false) {
                    $db->transRollback();
                    return redirect()->back()
                        ->withInput()
                        ->with('adjustment_errors', ['Unable to update quantity adjustment movement.']);
                }
            } else {
                $insertedMovement = $movementModel->insert($movementPayload);
                if ($insertedMovement === false) {
                    $db->transRollback();
                    return redirect()->back()
                        ->withInput()
                        ->with('adjustment_errors', ['Unable to update quantity adjustment movement.']);
                }
                $appliedMovementId = (int) $movementModel->getInsertID();
            }

            if ($costPrice !== null) {
                $itemModel->update($itemId, [
                    'purchase_rate' => number_format((float) $costPrice, 2, '.', ''),
                    'opening_stock_rate' => number_format((float) $costPrice, 2, '.', ''),
                ]);
            }
        } else {
            if ($appliedMovementId > 0) {
                $movementModel->delete($appliedMovementId);
                $appliedMovementId = 0;
            }
            if ($currentStock <= 0) {
                $db->transRollback();
                return redirect()->back()
                    ->withInput()
                    ->with('adjustment_errors', ['Oops! Value Adjustment cannot be done if the stock level is zero.']);
            }
            $newCostPrice = max(0.0, (float) $changedValue / $currentStock);
            $itemModel->update($itemId, [
                'purchase_rate' => number_format($newCostPrice, 2, '.', ''),
                'opening_stock_rate' => number_format($newCostPrice, 2, '.', ''),
            ]);
        }

        $updated = $adjustmentModel->update($adjustmentId, [
            'item_id'            => $itemId,
            'adjustment_type'    => $adjustmentType,
            'status'             => 'adjusted',
            'adjustment_date'    => $adjustmentDate,
            'adjustment_account' => $adjustmentAccount,
            'reference_number'   => $referenceNumber !== '' ? $referenceNumber : null,
            'reason'             => $reason,
            'description'        => $resolvedDescription !== '' ? $resolvedDescription : null,
            'quantity_available' => $adjustmentType === 'quantity' ? number_format((float) $currentStock, 2, '.', '') : null,
            'new_quantity_on_hand' => $adjustmentType === 'quantity' ? number_format((float) $newQuantityOnHand, 2, '.', '') : null,
            'quantity_adjusted'  => $adjustmentType === 'quantity' ? number_format((float) $quantityAdjusted, 2, '.', '') : null,
            'cost_price'         => $adjustmentType === 'quantity' && $costPrice !== null ? number_format((float) $costPrice, 2, '.', '') : null,
            'current_value'      => $adjustmentType === 'value' ? number_format((float) $currentValue, 2, '.', '') : null,
            'changed_value'      => $adjustmentType === 'value' && $changedValue !== null ? number_format((float) $changedValue, 2, '.', '') : null,
            'adjusted_value'     => $adjustmentType === 'value' && $adjustedValue !== null ? number_format((float) $adjustedValue, 2, '.', '') : null,
            'applied_movement_id'=> $appliedMovementId > 0 ? $appliedMovementId : null,
        ]);
        if ($updated === false) {
            $db->transRollback();
            return redirect()->back()
                ->withInput()
                ->with('adjustment_errors', ['Unable to update inventory adjustment.']);
        }

        [$savedAttachments, $attachmentError] = $this->persistAttachmentFiles($adjustmentId, false);
        if ($attachmentError !== null) {
            $db->transRollback();
            return redirect()->back()
                ->withInput()
                ->with('adjustment_errors', [$attachmentError]);
        }

        if ($db->transStatus() === false) {
            $db->transRollback();
            return redirect()->back()
                ->withInput()
                ->with('adjustment_errors', ['Unable to update inventory adjustment.']);
        }

        $db->transCommit();
        $success = 'Inventory adjustment updated.';
        if ($savedAttachments > 0) {
            $success .= ' ' . $savedAttachments . ' attachment(s) uploaded.';
        }

        return redirect()->to($returnUrl)->with('success', $success);
    }

    public function downloadPdf($id)
    {
        $adjustmentId = (int) $id;
        if ($adjustmentId <= 0) {
            throw new PageNotFoundException('Inventory adjustment not found.');
        }

        $model = new InventoryAdjustmentModel();
        $adjustment = $model
            ->select('inventory_adjustments.*, items.name AS item_name, items.unit AS item_unit')
            ->join('items', 'items.id = inventory_adjustments.item_id', 'left')
            ->where('inventory_adjustments.id', $adjustmentId)
            ->first();
        if (! is_array($adjustment)) {
            throw new PageNotFoundException('Inventory adjustment not found.');
        }

        $pdfBody = $this->buildAdjustmentPdfBinary($adjustment);
        $fileName = 'inventory-adjustment-' . $adjustmentId . '.pdf';

        return $this->response
            ->setHeader('Content-Type', 'application/pdf')
            ->setHeader('Content-Disposition', 'attachment; filename="' . $fileName . '"')
            ->setHeader('Content-Length', (string) strlen($pdfBody))
            ->setBody($pdfBody);
    }

    public function uploadAttachment($id)
    {
        $adjustmentId = (int) $id;
        $returnUrl = $this->resolveListRedirectUrl((string) $this->request->getPost('return_url'));
        if ($returnUrl === site_url('inventory/adjustments')) {
            $returnUrl = site_url('inventory/adjustments/' . $adjustmentId);
        }

        if ($adjustmentId <= 0) {
            return redirect()->to($returnUrl)->with('error', 'Inventory adjustment not found.');
        }

        $adjustmentModel = new InventoryAdjustmentModel();
        $adjustment = $adjustmentModel->find($adjustmentId);
        if (! is_array($adjustment)) {
            return redirect()->to($returnUrl)->with('error', 'Inventory adjustment not found.');
        }

        [$savedCount, $error] = $this->persistAttachmentFiles($adjustmentId, true);
        if ($error !== null) {
            return redirect()->to($returnUrl)->with('error', $error);
        }
        if ($savedCount <= 0) {
            return redirect()->to($returnUrl)->with('error', 'Please choose at least one file to upload.');
        }

        return redirect()->to($returnUrl)->with('success', $savedCount . ' attachment(s) uploaded.');
    }

    public function downloadAttachment($id, $attachmentId)
    {
        $adjustmentId = (int) $id;
        $attachmentId = (int) $attachmentId;
        $fallbackUrl = site_url('inventory/adjustments/' . $adjustmentId);

        if ($adjustmentId <= 0 || $attachmentId <= 0) {
            return redirect()->to($fallbackUrl)->with('error', 'Attachment not found.');
        }
        if (! $this->attachmentsTableExists()) {
            return redirect()->to($fallbackUrl)->with('error', 'Attachment storage is not ready.');
        }

        $attachmentModel = new InventoryAdjustmentAttachmentModel();
        $attachment = $attachmentModel
            ->where('id', $attachmentId)
            ->where('adjustment_id', $adjustmentId)
            ->first();

        if (! is_array($attachment)) {
            return redirect()->to($fallbackUrl)->with('error', 'Attachment not found.');
        }

        $relativePath = trim(str_replace('\\', '/', (string) ($attachment['file_path'] ?? '')), '/');
        if ($relativePath === '' || ! str_starts_with($relativePath, 'uploads/inventory-adjustments/')) {
            return redirect()->to($fallbackUrl)->with('error', 'Invalid attachment path.');
        }

        $fullPath = FCPATH . str_replace('/', DIRECTORY_SEPARATOR, $relativePath);
        if (! is_file($fullPath)) {
            return redirect()->to($fallbackUrl)->with('error', 'Attachment file is missing.');
        }

        $downloadName = trim((string) ($attachment['file_name'] ?? basename($fullPath)));
        if ($downloadName === '') {
            $downloadName = basename($fullPath);
        }

        return $this->response
            ->download($fullPath, null)
            ->setFileName($downloadName);
    }

    public function store()
    {
        $adjustmentType = strtolower(trim((string) $this->request->getPost('adjustment_type')));
        if (! in_array($adjustmentType, ['quantity', 'value'], true)) {
            $adjustmentType = 'quantity';
        }

        $submitAction = strtolower(trim((string) $this->request->getPost('submit_action')));
        $status = $submitAction === 'draft' ? 'draft' : 'adjusted';

        $adjustmentDate = trim((string) $this->request->getPost('adjustment_date'));
        $adjustmentAccount = trim((string) $this->request->getPost('adjustment_account'));
        $referenceNumber = trim((string) $this->request->getPost('reference_number'));
        $reason = trim((string) $this->request->getPost('reason'));
        $description = trim((string) $this->request->getPost('description'));
        $rows = $this->request->getPost('rows');
        $rows = is_array($rows) ? $rows : [];

        $errors = [];
        $dateObj = DateTime::createFromFormat('Y-m-d', $adjustmentDate);
        if ($adjustmentDate === '' || ! $dateObj || $dateObj->format('Y-m-d') !== $adjustmentDate) {
            $errors[] = 'Date is required and must be valid.';
        }

        $validAccounts = $this->flatAdjustmentAccounts();
        if ($adjustmentAccount === '') {
            $errors[] = 'Account is required.';
        } elseif (! in_array($adjustmentAccount, $validAccounts, true)) {
            $errors[] = 'Selected account is invalid.';
        }

        if ($reason === '') {
            $errors[] = 'Please specify a reason for the adjustment';
        } elseif (mb_strlen($reason) > 191) {
            $errors[] = 'Reason cannot exceed 191 characters.';
        }

        if ($referenceNumber !== '' && mb_strlen($referenceNumber) > 100) {
            $errors[] = 'Reference Number cannot exceed 100 characters.';
        }
        if ($description !== '' && mb_strlen($description) > 500) {
            $errors[] = 'Description cannot exceed 500 characters.';
        }

        $itemModel = new ItemModel();
        $preparedRows = [];
        $rowNumber = 0;
        foreach ($rows as $row) {
            $rowNumber++;
            if (! is_array($row)) {
                continue;
            }

            $itemId = (int) ($row['item_id'] ?? 0);
            if ($itemId <= 0) {
                continue;
            }

            $item = $itemModel->find($itemId);
            if (! $item || empty($item['track_inventory'])) {
                $errors[] = 'Row ' . $rowNumber . ': selected item is invalid for inventory adjustment.';
                continue;
            }

            $currentStock = $this->getCurrentStock($itemId);
            $currentCostPrice = (float) ($item['purchase_rate'] ?? $item['opening_stock_rate'] ?? 0);
            $currentValue = $currentStock * $currentCostPrice;

            $newQuantityRaw = trim((string) ($row['new_quantity_on_hand'] ?? ''));
            $quantityAdjustedRaw = trim((string) ($row['quantity_adjusted'] ?? ''));
            $costPriceRaw = trim((string) ($row['cost_price'] ?? ''));
            $changedValueRaw = trim((string) ($row['changed_value'] ?? ''));
            $adjustedValueRaw = trim((string) ($row['adjusted_value'] ?? ''));
            $lineDescription = trim((string) ($row['line_description'] ?? ''));

            if ($lineDescription !== '' && mb_strlen($lineDescription) > 500) {
                $errors[] = 'Row ' . $rowNumber . ': Line description cannot exceed 500 characters.';
                continue;
            }

            $quantityAdjusted = null;
            $newQuantityOnHand = null;
            $costPrice = null;
            $changedValue = null;
            $adjustedValue = null;

            if ($adjustmentType === 'quantity') {
                if ($quantityAdjustedRaw === '' && $newQuantityRaw === '') {
                    $errors[] = 'Row ' . $rowNumber . ': Please enter adjustment quantity';
                    continue;
                }

                if ($quantityAdjustedRaw !== '') {
                    if (! preg_match('/^[+-]?\d+$/', $quantityAdjustedRaw)) {
                        $errors[] = 'Row ' . $rowNumber . ': Quantity Adjusted must be a whole number.';
                        continue;
                    }
                    $quantityAdjusted = (int) $quantityAdjustedRaw;
                }

                if ($newQuantityRaw !== '') {
                    if (! preg_match('/^\d+$/', $newQuantityRaw)) {
                        $errors[] = 'Row ' . $rowNumber . ': New Quantity on hand must be a whole number.';
                        continue;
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
                    $errors[] = 'Row ' . $rowNumber . ': Quantity Adjusted and New Quantity on hand do not match.';
                    continue;
                }

                if ($newQuantityOnHand < 0) {
                    $errors[] = 'Row ' . $rowNumber . ': New Quantity on hand cannot be negative.';
                    continue;
                }

                if ((int) $quantityAdjusted === 0) {
                    $errors[] = 'Transactions cannot be created with Zero Quantity.';
                    continue;
                }

                if ($costPriceRaw !== '') {
                    if (! is_numeric($costPriceRaw)) {
                        $errors[] = 'Row ' . $rowNumber . ': Cost Price must be numeric.';
                        continue;
                    }
                    $costPrice = (float) $costPriceRaw;
                    if ($costPrice < 0) {
                        $errors[] = 'Row ' . $rowNumber . ': Cost Price cannot be negative.';
                        continue;
                    }
                }
            } else {
                if ($currentStock <= 0) {
                    $errors[] = 'Row ' . $rowNumber . ': Oops! Value Adjustment cannot be done if the stock level is zero.';
                    continue;
                }

                if ($changedValueRaw === '' && $adjustedValueRaw === '') {
                    $errors[] = 'Row ' . $rowNumber . ': Enter Adjusted Value or Changed Value.';
                    continue;
                }

                if ($changedValueRaw !== '') {
                    if (! is_numeric($changedValueRaw)) {
                        $errors[] = 'Row ' . $rowNumber . ': Changed Value must be numeric.';
                        continue;
                    }
                    $changedValue = (float) $changedValueRaw;
                }

                if ($adjustedValueRaw !== '') {
                    if (! is_numeric($adjustedValueRaw)) {
                        $errors[] = 'Row ' . $rowNumber . ': Adjusted Value must be numeric.';
                        continue;
                    }
                    $adjustedValue = (float) $adjustedValueRaw;
                }

                if ($adjustedValue === null && $changedValue !== null) {
                    $adjustedValue = $changedValue - $currentValue;
                }
                if ($changedValue === null && $adjustedValue !== null) {
                    $changedValue = $currentValue + $adjustedValue;
                }

                $expectedChangedValue = $currentValue + (float) $adjustedValue;
                if (abs((float) $changedValue - $expectedChangedValue) > 0.01) {
                    $errors[] = 'Row ' . $rowNumber . ': Adjusted Value and Changed Value do not match.';
                    continue;
                }

                if ((float) $changedValue < 0) {
                    $errors[] = 'Row ' . $rowNumber . ': Changed Value cannot be negative.';
                    continue;
                }

                if (abs((float) $adjustedValue) < 0.00001) {
                    $errors[] = 'Row ' . $rowNumber . ': Adjusted Value cannot be zero.';
                    continue;
                }
            }

            $preparedRows[] = [
                'item' => $item,
                'item_id' => $itemId,
                'current_stock' => $currentStock,
                'current_cost_price' => $currentCostPrice,
                'current_value' => $currentValue,
                'quantity_adjusted' => $quantityAdjusted,
                'new_quantity_on_hand' => $newQuantityOnHand,
                'cost_price' => $costPrice,
                'changed_value' => $changedValue,
                'adjusted_value' => $adjustedValue,
                'line_description' => $lineDescription,
            ];
        }

        if ($preparedRows === []) {
            $errors[] = 'Please add at least one adjustment row.';
        }

        if ($errors !== []) {
            return redirect()->back()
                ->withInput()
                ->with('adjustment_errors', array_values(array_unique($errors)));
        }

        $db = db_connect();
        $db->transBegin();

        $adjustmentModel = new InventoryAdjustmentModel();
        $movementModel = new StockMovementModel();

        foreach ($preparedRows as $prepared) {
            $item = $prepared['item'];
            $itemId = (int) $prepared['item_id'];
            $currentStock = (int) $prepared['current_stock'];
            $currentValue = (float) $prepared['current_value'];
            $quantityAdjusted = $prepared['quantity_adjusted'];
            $newQuantityOnHand = $prepared['new_quantity_on_hand'];
            $costPrice = $prepared['cost_price'];
            $changedValue = $prepared['changed_value'];
            $adjustedValue = $prepared['adjusted_value'];
            $lineDescription = trim((string) ($prepared['line_description'] ?? ''));
            $resolvedDescription = $lineDescription !== '' ? $lineDescription : $description;

            $appliedMovementId = null;
            if ($status === 'adjusted') {
                if ($adjustmentType === 'quantity' && (int) $quantityAdjusted !== 0) {
                    $direction = (int) $quantityAdjusted > 0 ? 'in' : 'out';
                    $movementQty = abs((int) $quantityAdjusted);
                    if ($direction === 'out' && $movementQty > $currentStock) {
                        $db->transRollback();
                        return redirect()->back()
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
                            $referenceNumber !== '' ? $referenceNumber : null,
                            $resolvedDescription !== '' ? $resolvedDescription : null,
                            (int) $quantityAdjusted,
                            $costPrice !== null ? (float) $costPrice : null,
                            null
                        ),
                        'created_at'   => $adjustmentDate . ' ' . date('H:i:s'),
                    ]);
                    if ($inserted === false) {
                        $db->transRollback();
                        return redirect()->back()
                            ->withInput()
                            ->with('adjustment_errors', ['Unable to save quantity adjustment.']);
                    }
                    $appliedMovementId = (int) $movementModel->getInsertID();

                    if ($costPrice !== null) {
                        $itemModel->update($itemId, [
                            'purchase_rate' => number_format((float) $costPrice, 2, '.', ''),
                            'opening_stock_rate' => number_format((float) $costPrice, 2, '.', ''),
                        ]);
                    }
                }

                if ($adjustmentType === 'value' && $changedValue !== null && $currentStock > 0) {
                    $newCostPrice = (float) $changedValue / $currentStock;
                    $newCostPrice = max(0.0, $newCostPrice);
                    $itemModel->update($itemId, [
                        'purchase_rate' => number_format($newCostPrice, 2, '.', ''),
                        'opening_stock_rate' => number_format($newCostPrice, 2, '.', ''),
                    ]);
                }
            }

            $inserted = $adjustmentModel->insert([
                'item_id'            => $itemId,
                'adjustment_type'    => $adjustmentType,
                'status'             => $status,
                'adjustment_date'    => $adjustmentDate,
                'adjustment_account' => $adjustmentAccount,
                'reference_number'   => $referenceNumber !== '' ? $referenceNumber : null,
                'reason'             => $reason,
                'description'        => $resolvedDescription !== '' ? $resolvedDescription : null,
                'quantity_available' => $adjustmentType === 'quantity' ? number_format((float) $currentStock, 2, '.', '') : null,
                'new_quantity_on_hand' => $adjustmentType === 'quantity' ? number_format((float) $newQuantityOnHand, 2, '.', '') : null,
                'quantity_adjusted'  => $adjustmentType === 'quantity' ? number_format((float) $quantityAdjusted, 2, '.', '') : null,
                'cost_price'         => $adjustmentType === 'quantity' && $costPrice !== null ? number_format((float) $costPrice, 2, '.', '') : null,
                'current_value'      => $adjustmentType === 'value' ? number_format((float) $currentValue, 2, '.', '') : null,
                'changed_value'      => $adjustmentType === 'value' && $changedValue !== null ? number_format((float) $changedValue, 2, '.', '') : null,
                'adjusted_value'     => $adjustmentType === 'value' && $adjustedValue !== null ? number_format((float) $adjustedValue, 2, '.', '') : null,
                'applied_movement_id'=> $appliedMovementId,
            ]);

            if ($inserted === false) {
                $db->transRollback();
                return redirect()->back()
                    ->withInput()
                    ->with('adjustment_errors', ['Unable to save inventory adjustment row.']);
            }
        }

        if ($db->transStatus() === false) {
            $db->transRollback();
            return redirect()->back()
                ->withInput()
                ->with('adjustment_errors', ['Unable to save inventory adjustment.']);
        }

        $db->transCommit();

        $successMessage = $status === 'draft'
            ? 'Inventory adjustments saved as draft.'
            : 'Inventory adjustments have been applied.';

        return redirect()->to(site_url('inventory/adjustments'))->with('success', $successMessage);
    }

    public function convertToAdjusted($id)
    {
        $adjustmentId = (int) $id;
        $returnUrl = $this->resolveListRedirectUrl((string) $this->request->getPost('return_url'));

        if ($adjustmentId <= 0) {
            return redirect()->to($returnUrl)->with('error', 'Inventory adjustment not found.');
        }

        $adjustmentModel = new InventoryAdjustmentModel();
        $adjustment = $adjustmentModel->find($adjustmentId);
        if (! is_array($adjustment)) {
            return redirect()->to($returnUrl)->with('error', 'Inventory adjustment not found.');
        }

        $status = strtolower((string) ($adjustment['status'] ?? 'draft'));
        if ($status === 'adjusted') {
            return redirect()->to($returnUrl)->with('success', 'Inventory adjustment is already adjusted.');
        }

        $itemId = (int) ($adjustment['item_id'] ?? 0);
        if ($itemId <= 0) {
            return redirect()->to($returnUrl)->with('error', 'Invalid item for inventory adjustment.');
        }

        $itemModel = new ItemModel();
        $item = $itemModel->find($itemId);
        if (! is_array($item) || empty($item['track_inventory'])) {
            return redirect()->to($returnUrl)->with('error', 'Selected item is invalid for inventory adjustment.');
        }

        $adjustmentType = strtolower((string) ($adjustment['adjustment_type'] ?? 'quantity'));
        if (! in_array($adjustmentType, ['quantity', 'value'], true)) {
            $adjustmentType = 'quantity';
        }

        $adjustmentDate = trim((string) ($adjustment['adjustment_date'] ?? ''));
        if ($adjustmentDate === '') {
            $adjustmentDate = date('Y-m-d');
        }
        $adjustmentAccount = trim((string) ($adjustment['adjustment_account'] ?? ''));
        $reason = trim((string) ($adjustment['reason'] ?? ''));
        $referenceNumber = trim((string) ($adjustment['reference_number'] ?? ''));
        $description = trim((string) ($adjustment['description'] ?? ''));

        $db = db_connect();
        $db->transBegin();

        $movementModel = new StockMovementModel();
        $appliedMovementId = (int) ($adjustment['applied_movement_id'] ?? 0);

        if ($adjustmentType === 'quantity') {
            $rawQty = (float) ($adjustment['quantity_adjusted'] ?? 0);
            $quantityAdjusted = (int) round($rawQty);
            if (abs($rawQty - $quantityAdjusted) > 0.00001) {
                $db->transRollback();
                return redirect()->to($returnUrl)->with('error', 'Quantity adjustment value is invalid.');
            }

            if ($quantityAdjusted === 0) {
                $db->transRollback();
                return redirect()->to($returnUrl)->with('error', 'Transactions cannot be created with Zero Quantity.');
            }

            $currentStock = $this->getCurrentStock($itemId);
            $direction = $quantityAdjusted > 0 ? 'in' : 'out';
            $movementQty = abs($quantityAdjusted);
            if ($direction === 'out' && $movementQty > $currentStock) {
                $db->transRollback();
                return redirect()->to($returnUrl)->with('error', 'Insufficient stock for quantity reduction.');
            }

            if ($appliedMovementId <= 0) {
                $costPrice = $adjustment['cost_price'] !== null ? (float) $adjustment['cost_price'] : null;
                $inserted = $movementModel->insert([
                    'item_id'      => $itemId,
                    'warehouse_id' => $this->normalizeWarehouseId($item['default_warehouse_id'] ?? null),
                    'direction'    => $direction,
                    'quantity'     => $movementQty,
                    'source_type'  => 'inventory_adjustment_quantity',
                    'source_id'    => $adjustmentId,
                    'note'         => $this->buildAdjustmentMovementNote(
                        $adjustmentType,
                        $adjustmentAccount,
                        $reason !== '' ? $reason : 'Inventory Adjustment',
                        $referenceNumber !== '' ? $referenceNumber : null,
                        $description !== '' ? $description : null,
                        $quantityAdjusted,
                        $costPrice,
                        null
                    ),
                    'created_at'   => $adjustmentDate . ' ' . date('H:i:s'),
                ]);

                if ($inserted === false) {
                    $db->transRollback();
                    return redirect()->to($returnUrl)->with('error', 'Unable to apply quantity adjustment.');
                }
                $appliedMovementId = (int) $movementModel->getInsertID();
            }

            if ($adjustment['cost_price'] !== null && is_numeric((string) $adjustment['cost_price'])) {
                $costPrice = max(0.0, (float) $adjustment['cost_price']);
                $itemModel->update($itemId, [
                    'purchase_rate' => number_format($costPrice, 2, '.', ''),
                    'opening_stock_rate' => number_format($costPrice, 2, '.', ''),
                ]);
            }
        } else {
            $currentStock = $this->getCurrentStock($itemId);
            if ($currentStock <= 0) {
                $db->transRollback();
                return redirect()->to($returnUrl)->with('error', 'Oops! Value Adjustment cannot be done if the stock level is zero.');
            }

            $changedValue = $adjustment['changed_value'];
            $adjustedValue = $adjustment['adjusted_value'];
            $currentValue = $adjustment['current_value'];

            if ($changedValue === null && $adjustedValue !== null && $currentValue !== null) {
                $changedValue = (float) $currentValue + (float) $adjustedValue;
            }

            if ($changedValue === null || ! is_numeric((string) $changedValue)) {
                $db->transRollback();
                return redirect()->to($returnUrl)->with('error', 'Changed value is required for value adjustment.');
            }

            $newCostPrice = max(0.0, (float) $changedValue / $currentStock);
            $itemModel->update($itemId, [
                'purchase_rate' => number_format($newCostPrice, 2, '.', ''),
                'opening_stock_rate' => number_format($newCostPrice, 2, '.', ''),
            ]);
        }

        $updated = $adjustmentModel->update($adjustmentId, [
            'status' => 'adjusted',
            'applied_movement_id' => $appliedMovementId > 0 ? $appliedMovementId : null,
        ]);
        if ($updated === false) {
            $db->transRollback();
            return redirect()->to($returnUrl)->with('error', 'Unable to convert inventory adjustment.');
        }

        if ($db->transStatus() === false) {
            $db->transRollback();
            return redirect()->to($returnUrl)->with('error', 'Unable to convert inventory adjustment.');
        }

        $db->transCommit();
        return redirect()->to($returnUrl)->with('success', 'Inventory adjustment converted to adjusted.');
    }

    public function bulkDelete()
    {
        $selectedIds = $this->request->getPost('selected_ids');
        $returnUrl = $this->resolveListRedirectUrl((string) $this->request->getPost('return_url'));

        if (! is_array($selectedIds) || $selectedIds === []) {
            return redirect()->to($returnUrl)->with('error', 'Select at least one adjustment to delete.');
        }

        $ids = [];
        foreach ($selectedIds as $rawId) {
            $id = (int) $rawId;
            if ($id > 0) {
                $ids[$id] = $id;
            }
        }
        $ids = array_values($ids);

        if ($ids === []) {
            return redirect()->to($returnUrl)->with('error', 'Invalid adjustment selection.');
        }

        $model = new InventoryAdjustmentModel();
        $rows = $model->whereIn('id', $ids)->findAll();
        if (! is_array($rows) || $rows === []) {
            return redirect()->to($returnUrl)->with('error', 'Selected adjustments were not found.');
        }

        $movementIds = [];
        foreach ($rows as $row) {
            $movementId = (int) ($row['applied_movement_id'] ?? 0);
            if ($movementId > 0) {
                $movementIds[$movementId] = $movementId;
            }
        }
        $movementIds = array_values($movementIds);

        $db = db_connect();
        $db->transBegin();

        if ($movementIds !== []) {
            $movementModel = new StockMovementModel();
            $movementModel->whereIn('id', $movementIds)->delete();
        }

        $model->whereIn('id', $ids)->delete();

        if ($db->transStatus() === false) {
            $db->transRollback();
            return redirect()->to($returnUrl)->with('error', 'Unable to delete selected adjustments.');
        }

        $db->transCommit();
        return redirect()->to($returnUrl)->with('success', count($ids) . ' adjustment(s) deleted.');
    }

    private function normalizedListFilters(): array
    {
        $type = strtolower(trim((string) $this->request->getGet('type')));
        if (! in_array($type, ['all', 'quantity', 'value'], true)) {
            $type = 'all';
        }

        $period = strtolower(trim((string) $this->request->getGet('period')));
        if ($period === 'last_7') {
            $period = 'this_week';
        } elseif ($period === 'last_30') {
            $period = 'this_month';
        }
        if (! in_array($period, ['all', 'today', 'this_week', 'this_month', 'this_quarter', 'this_year'], true)) {
            $period = 'all';
        }

        $query = trim((string) $this->request->getGet('q'));
        $sort = strtolower(trim((string) $this->request->getGet('sort')));
        if (! in_array($sort, ['date', 'reason', 'created_time', 'last_modified_time'], true)) {
            $sort = 'date';
        }

        $dir = strtolower(trim((string) $this->request->getGet('dir')));
        if (! in_array($dir, ['asc', 'desc'], true)) {
            $dir = $sort === 'reason' ? 'asc' : 'desc';
        }

        $itemId = (int) $this->request->getGet('search_item_id');
        if ($itemId < 0) {
            $itemId = 0;
        }

        $itemDescription = trim((string) $this->request->getGet('search_item_description'));
        $reference = trim((string) $this->request->getGet('search_reference'));
        $reason = trim((string) $this->request->getGet('search_reason'));

        $searchAdjustmentType = strtolower(trim((string) $this->request->getGet('search_adjustment_type')));
        if (! in_array($searchAdjustmentType, ['all', 'quantity', 'value'], true)) {
            $searchAdjustmentType = 'all';
        }

        $dateFrom = $this->normalizeListDateInput((string) $this->request->getGet('search_date_from'));
        $dateTo = $this->normalizeListDateInput((string) $this->request->getGet('search_date_to'));
        if ($dateFrom !== '' && $dateTo !== '' && $dateFrom > $dateTo) {
            [$dateFrom, $dateTo] = [$dateTo, $dateFrom];
        }

        $advanced = [
            'item_id' => $itemId,
            'item_description' => $itemDescription,
            'reference' => $reference,
            'reason' => $reason,
            'adjustment_type' => $searchAdjustmentType,
            'date_from' => $dateFrom,
            'date_to' => $dateTo,
        ];

        return [$type, $period, $query, $sort, $dir, $advanced];
    }

    private function fetchAdjustmentRows(string $type, string $period, string $query, string $sort, string $dir, array $advanced = []): array
    {
        $model = new InventoryAdjustmentModel();
        $builder = $model
            ->select('inventory_adjustments.*, items.name AS item_name')
            ->join('items', 'items.id = inventory_adjustments.item_id', 'left');

        $itemId = (int) ($advanced['item_id'] ?? 0);
        $itemDescription = trim((string) ($advanced['item_description'] ?? ''));
        $reference = trim((string) ($advanced['reference'] ?? ''));
        $reason = trim((string) ($advanced['reason'] ?? ''));
        $searchAdjustmentType = strtolower(trim((string) ($advanced['adjustment_type'] ?? 'all')));
        if (! in_array($searchAdjustmentType, ['all', 'quantity', 'value'], true)) {
            $searchAdjustmentType = 'all';
        }
        $dateFrom = trim((string) ($advanced['date_from'] ?? ''));
        $dateTo = trim((string) ($advanced['date_to'] ?? ''));

        $effectiveType = $type;
        if ($searchAdjustmentType !== 'all') {
            $effectiveType = $searchAdjustmentType;
        }
        if ($effectiveType !== 'all') {
            $builder->where('inventory_adjustments.adjustment_type', $effectiveType);
        }

        $today = date('Y-m-d');
        if ($period === 'today') {
            $builder->where('inventory_adjustments.adjustment_date', $today);
        } elseif ($period === 'this_week') {
            $weekStart = date('Y-m-d', strtotime('monday this week'));
            $weekEnd = date('Y-m-d', strtotime('sunday this week'));
            $builder
                ->where('inventory_adjustments.adjustment_date >=', $weekStart)
                ->where('inventory_adjustments.adjustment_date <=', $weekEnd);
        } elseif ($period === 'this_month') {
            $builder
                ->where('inventory_adjustments.adjustment_date >=', date('Y-m-01'))
                ->where('inventory_adjustments.adjustment_date <=', date('Y-m-t'));
        } elseif ($period === 'this_quarter') {
            $month = (int) date('n');
            $quarterStartMonth = (int) (floor(($month - 1) / 3) * 3) + 1;
            $quarterStart = date('Y-' . str_pad((string) $quarterStartMonth, 2, '0', STR_PAD_LEFT) . '-01');
            $quarterEnd = date('Y-m-t', strtotime($quarterStart . ' +2 months'));
            $builder
                ->where('inventory_adjustments.adjustment_date >=', $quarterStart)
                ->where('inventory_adjustments.adjustment_date <=', $quarterEnd);
        } elseif ($period === 'this_year') {
            $builder
                ->where('inventory_adjustments.adjustment_date >=', date('Y-01-01'))
                ->where('inventory_adjustments.adjustment_date <=', date('Y-12-31'));
        }

        if ($dateFrom !== '') {
            $builder->where('inventory_adjustments.adjustment_date >=', $dateFrom);
        }
        if ($dateTo !== '') {
            $builder->where('inventory_adjustments.adjustment_date <=', $dateTo);
        }

        if ($itemId > 0) {
            $builder->where('inventory_adjustments.item_id', $itemId);
        }

        if ($reason !== '') {
            $builder->where('inventory_adjustments.reason', $reason);
        }

        if ($reference !== '') {
            $builder->like('inventory_adjustments.reference_number', $reference);
        }

        if ($itemDescription !== '') {
            $builder->groupStart()
                ->like('items.description', $itemDescription)
                ->orLike('items.sales_description', $itemDescription)
                ->orLike('items.purchase_description', $itemDescription)
                ->groupEnd();
        }

        if ($query !== '') {
            $builder->groupStart()
                ->like('inventory_adjustments.reason', $query)
                ->orLike('inventory_adjustments.description', $query)
                ->orLike('inventory_adjustments.reference_number', $query)
                ->orLike('items.name', $query)
                ->groupEnd();
        }

        $sortColumn = 'inventory_adjustments.adjustment_date';
        if ($sort === 'reason') {
            $sortColumn = 'inventory_adjustments.reason';
        } elseif ($sort === 'created_time') {
            $sortColumn = 'inventory_adjustments.created_at';
        } elseif ($sort === 'last_modified_time') {
            $sortColumn = 'inventory_adjustments.updated_at';
        }

        return $builder
            ->orderBy($sortColumn, $dir)
            ->orderBy('inventory_adjustments.id', 'DESC')
            ->findAll();
    }

    private function normalizeListDateInput(string $raw): string
    {
        $raw = trim($raw);
        if ($raw === '') {
            return '';
        }

        $formats = ['Y-m-d', 'd/m/Y', 'd-m-Y', 'd.m.Y'];
        foreach ($formats as $format) {
            $date = DateTime::createFromFormat($format, $raw);
            if ($date && $date->format($format) === $raw) {
                return $date->format('Y-m-d');
            }
        }

        return '';
    }

    private function searchableInventoryItems(): array
    {
        $itemModel = new ItemModel();
        $rows = $itemModel
            ->select('id, name')
            ->where('track_inventory', 1)
            ->orderBy('name', 'ASC')
            ->findAll();

        $items = [];
        foreach ($rows as $row) {
            $id = (int) ($row['id'] ?? 0);
            $name = trim((string) ($row['name'] ?? ''));
            if ($id <= 0 || $name === '') {
                continue;
            }
            $items[] = [
                'id' => $id,
                'name' => $name,
            ];
        }

        return $items;
    }

    private function inventoryItemsForAdjustmentForm(): array
    {
        $itemModel = new ItemModel();
        $items = $itemModel
            ->where('track_inventory', 1)
            ->orderBy('name', 'ASC')
            ->findAll();

        $stockMap = $this->getStockMap();
        foreach ($items as &$item) {
            $itemId = (int) ($item['id'] ?? 0);
            $currentStock = (float) ($stockMap[$itemId] ?? 0);
            $costPrice = (float) ($item['purchase_rate'] ?? $item['opening_stock_rate'] ?? 0);
            $item['current_stock'] = $currentStock;
            $item['cost_price'] = $costPrice;
            $item['current_value'] = $currentStock * $costPrice;
        }
        unset($item);

        return $items;
    }

    private function persistAttachmentFiles(int $adjustmentId, bool $requireAtLeastOne = false): array
    {
        if ($adjustmentId <= 0) {
            return [0, 'Inventory adjustment not found.'];
        }
        if (! $this->attachmentsTableExists()) {
            return [0, 'Attachment storage is not ready. Run the latest inventory migrations.'];
        }

        $files = $this->request->getFileMultiple('attachments');
        if (! is_array($files) || $files === []) {
            return [0, $requireAtLeastOne ? 'Please choose at least one file to upload.' : null];
        }

        $candidateFiles = [];
        foreach ($files as $file) {
            if (! $file || $file->getError() === UPLOAD_ERR_NO_FILE) {
                continue;
            }
            $candidateFiles[] = $file;
        }
        if ($candidateFiles === []) {
            return [0, $requireAtLeastOne ? 'Please choose at least one file to upload.' : null];
        }

        $attachmentModel = new InventoryAdjustmentAttachmentModel();
        $existingCount = (int) $attachmentModel->where('adjustment_id', $adjustmentId)->countAllResults();
        if (($existingCount + count($candidateFiles)) > 5) {
            return [0, 'A maximum of 5 files can be attached to one inventory adjustment.'];
        }

        $uploadDir = FCPATH . 'uploads' . DIRECTORY_SEPARATOR . 'inventory-adjustments' . DIRECTORY_SEPARATOR . $adjustmentId;
        if (! is_dir($uploadDir) && ! @mkdir($uploadDir, 0775, true) && ! is_dir($uploadDir)) {
            return [0, 'Unable to prepare attachment upload directory.'];
        }

        $savedCount = 0;
        foreach ($candidateFiles as $file) {
            if (! $file->isValid()) {
                return [0, 'Unable to upload selected file(s). Please retry with valid files.'];
            }

            $fileSize = (int) $file->getSize();
            if ($fileSize > (10 * 1024 * 1024)) {
                return [0, 'Each attachment must be 10MB or smaller.'];
            }

            $storedName = $file->getRandomName();
            try {
                $file->move($uploadDir, $storedName, true);
            } catch (\Throwable $e) {
                return [0, 'Unable to store uploaded attachment.'];
            }

            $displayName = trim((string) $file->getClientName());
            if ($displayName === '') {
                $displayName = $storedName;
            }
            if (mb_strlen($displayName) > 255) {
                $displayName = mb_substr($displayName, 0, 255);
            }

            $relativePath = 'uploads/inventory-adjustments/' . $adjustmentId . '/' . $storedName;
            $inserted = $attachmentModel->insert([
                'adjustment_id' => $adjustmentId,
                'file_name' => $displayName,
                'file_path' => $relativePath,
                'mime_type' => (string) $file->getMimeType(),
                'file_size' => $fileSize,
            ]);
            if ($inserted === false) {
                return [0, 'Unable to save attachment details.'];
            }

            $savedCount++;
        }

        return [$savedCount, null];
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

    private function normalizeWarehouseId($warehouseId): ?int
    {
        if ($warehouseId === null || $warehouseId === '') {
            return null;
        }

        $warehouseId = (int) $warehouseId;
        return $warehouseId > 0 ? $warehouseId : null;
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

    private function attachmentsTableExists(): bool
    {
        $db = db_connect();
        return $db->tableExists('inventory_adjustment_attachments');
    }

    private function fetchAdjustmentAttachments(int $adjustmentId): array
    {
        if ($adjustmentId <= 0 || ! $this->attachmentsTableExists()) {
            return [];
        }

        try {
            $model = new InventoryAdjustmentAttachmentModel();
            return $model
                ->where('adjustment_id', $adjustmentId)
                ->orderBy('id', 'DESC')
                ->findAll();
        } catch (\Throwable $e) {
            return [];
        }
    }

    private function buildAdjustmentPdfBinary(array $adjustment): string
    {
        $formatDate = static function (?string $value): string {
            if (! is_string($value) || trim($value) === '') {
                return '-';
            }
            try {
                return (new DateTime($value))->format('d/m/Y');
            } catch (\Throwable $e) {
                return $value;
            }
        };

        $adjustmentType = strtolower((string) ($adjustment['adjustment_type'] ?? 'quantity'));
        $isQuantity = $adjustmentType === 'quantity';
        $status = strtoupper((string) ($adjustment['status'] ?? 'DRAFT'));
        $createdBy = trim((string) ($adjustment['created_by'] ?? session('user_name') ?? session('username') ?? 'User'));
        if ($createdBy === '') {
            $createdBy = 'User';
        }

        $lines = [
            '',
            'Date: ' . $formatDate((string) ($adjustment['adjustment_date'] ?? null)),
            'Reference Number: ' . ((string) ($adjustment['reference_number'] ?? '') !== '' ? (string) $adjustment['reference_number'] : '-'),
            'Reason: ' . ((string) ($adjustment['reason'] ?? '') !== '' ? (string) $adjustment['reason'] : '-'),
            'Account: ' . ((string) ($adjustment['adjustment_account'] ?? '') !== '' ? (string) $adjustment['adjustment_account'] : '-'),
            'Adjustment Type: ' . ucfirst($adjustmentType),
            'Status: ' . $status,
            'Created By: ' . $createdBy,
            '',
            'Item: ' . ((string) ($adjustment['item_name'] ?? '') !== '' ? (string) $adjustment['item_name'] : 'Item'),
        ];

        if ($isQuantity) {
            $lines[] = 'Quantity Adjusted: ' . number_format((float) ($adjustment['quantity_adjusted'] ?? 0), 2);
            $lines[] = 'Cost Price: Rs ' . number_format((float) ($adjustment['cost_price'] ?? 0), 2);
        } else {
            $lines[] = 'Adjusted Value: Rs ' . number_format((float) ($adjustment['adjusted_value'] ?? 0), 2);
        }

        $description = trim((string) ($adjustment['description'] ?? ''));
        if ($description !== '') {
            $lines[] = 'Description: ' . $description;
        }

        $content = "BT\n";
        $content .= "/F1 22 Tf\n";
        $content .= "50 800 Td\n";
        $content .= '(' . $this->escapePdfText('INVENTORY ADJUSTMENT') . ") Tj\n";
        $content .= "/F1 11 Tf\n";
        foreach ($lines as $line) {
            $content .= "0 -18 Td\n";
            $content .= '(' . $this->escapePdfText($line) . ") Tj\n";
        }
        $content .= "ET";

        $objects = [];
        $objects[] = "1 0 obj\n<< /Type /Catalog /Pages 2 0 R >>\nendobj\n";
        $objects[] = "2 0 obj\n<< /Type /Pages /Count 1 /Kids [3 0 R] >>\nendobj\n";
        $objects[] = "3 0 obj\n<< /Type /Page /Parent 2 0 R /MediaBox [0 0 595 842] /Contents 4 0 R /Resources << /Font << /F1 5 0 R >> >> >>\nendobj\n";
        $objects[] = "4 0 obj\n<< /Length " . strlen($content) . " >>\nstream\n" . $content . "\nendstream\nendobj\n";
        $objects[] = "5 0 obj\n<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica >>\nendobj\n";

        $pdf = "%PDF-1.4\n";
        $offsets = [0];
        foreach ($objects as $index => $object) {
            $offsets[$index + 1] = strlen($pdf);
            $pdf .= $object;
        }

        $xrefStart = strlen($pdf);
        $pdf .= "xref\n0 6\n";
        $pdf .= "0000000000 65535 f \n";
        for ($i = 1; $i <= 5; $i++) {
            $pdf .= sprintf('%010d 00000 n ', $offsets[$i]) . "\n";
        }
        $pdf .= "trailer\n<< /Size 6 /Root 1 0 R >>\nstartxref\n";
        $pdf .= $xrefStart . "\n%%EOF";

        return $pdf;
    }

    private function escapePdfText(string $value): string
    {
        $value = trim((string) preg_replace('/\s+/', ' ', $value));
        if (mb_strlen($value) > 160) {
            $value = mb_substr($value, 0, 157) . '...';
        }
        $asciiValue = (string) preg_replace('/[^\x20-\x7E]/', '?', $value);
        return str_replace(['\\', '(', ')'], ['\\\\', '\\(', '\\)'], $asciiValue);
    }

    private function resolveListRedirectUrl(string $path): string
    {
        $path = trim($path);
        if ($path === '') {
            return site_url('inventory/adjustments');
        }

        if (str_contains($path, '://')) {
            return site_url('inventory/adjustments');
        }

        $normalizedPath = '/' . ltrim($path, '/');
        if (! str_starts_with($normalizedPath, '/inventory/adjustments')) {
            return site_url('inventory/adjustments');
        }

        return site_url(ltrim($normalizedPath, '/'));
    }
}
