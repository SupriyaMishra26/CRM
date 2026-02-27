<?php

namespace App\Models\Inventory;

use CodeIgniter\Model;

class ItemModel extends Model
{
    protected $table            = 'items';
    protected $primaryKey       = 'id';

    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $useSoftDeletes   = false;

    protected $allowedFields    = [
        'name',
        'sku',
        'type',
        'is_active',
        'unit',
        'hsn_or_sac',
        'is_taxable',
        'tax_preference',
        'description',
        'sales_enabled',
        'sales_rate',
        'tax_rate_intra',
        'tax_rate_inter',
        'default_warehouse_id',
        'sales_account',
        'sales_description',
        'purchase_enabled',
        'purchase_rate',
        'purchase_account',
        'purchase_description',
        'track_inventory',
        'inventory_account',
        'inventory_valuation_method',
        'default_warehouse',
        'opening_stock',
        'opening_stock_rate',
        'reorder_point',
        'preferred_vendor',
        'reporting_tags',
        'image_path',
        'created_at',
        'updated_at',
    ];

    protected $useTimestamps = true;
    protected $createdField  = 'created_at';
    protected $updatedField  = 'updated_at';
}
