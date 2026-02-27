<?php

namespace App\Models\Inventory;

use CodeIgniter\Model;

class PriceListModel extends Model
{
    protected $table            = 'price_lists';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $useSoftDeletes   = false;

    protected $allowedFields    = [
        'name',
        'type',
        'item_rate_mode',
        'percentage_type',
        'percentage_value',
        'round_off_to',
        'currency',
        'description',
        'status',
        'created_by',
        'updated_by',
        'created_at',
        'updated_at',
    ];

    protected $useTimestamps = true;
    protected $createdField  = 'created_at';
    protected $updatedField  = 'updated_at';
}
