<?php

namespace App\Models\Inventory;

use CodeIgniter\Model;

class PriceListItemModel extends Model
{
    protected $table            = 'price_list_items';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $useSoftDeletes   = false;

    protected $allowedFields    = [
        'price_list_id',
        'item_id',
        'standard_rate',
        'custom_rate',
        'created_at',
        'updated_at',
    ];

    protected $useTimestamps = true;
    protected $createdField  = 'created_at';
    protected $updatedField  = 'updated_at';
}
