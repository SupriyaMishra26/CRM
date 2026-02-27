<?php

namespace App\Models\Inventory;

use CodeIgniter\Model;

class ItemPreferenceModel extends Model
{
    protected $table            = 'item_preferences';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $useSoftDeletes   = false;

    protected $allowedFields    = [
        'inventory_enabled',
        'inventory_start_date',
        'notify_on_reorder',
        'notify_user',
        'hsn_sac_enabled',
        'hsn_sac_mandate',
        'quantity_precision',
        'allow_duplicate_item_names',
        'enhanced_item_search',
        'price_lists_enabled',
        'line_item_pricebook',
        'warning_out_of_stock',
        'track_landed_cost',
        'created_at',
        'updated_at',
    ];

    protected $useTimestamps = true;
    protected $createdField  = 'created_at';
    protected $updatedField  = 'updated_at';
}
