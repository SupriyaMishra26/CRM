<?php

namespace App\Models\Inventory;

use CodeIgniter\Model;

class InventoryAdjustmentModel extends Model
{
    protected $table            = 'inventory_adjustments';
    protected $primaryKey       = 'id';

    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $useSoftDeletes   = false;

    protected $allowedFields    = [
        'item_id',
        'adjustment_type',
        'status',
        'adjustment_date',
        'adjustment_account',
        'reference_number',
        'reason',
        'description',
        'quantity_available',
        'new_quantity_on_hand',
        'quantity_adjusted',
        'cost_price',
        'current_value',
        'changed_value',
        'adjusted_value',
        'applied_movement_id',
        'created_at',
        'updated_at',
    ];

    protected $useTimestamps = true;
    protected $createdField  = 'created_at';
    protected $updatedField  = 'updated_at';
}
