<?php

namespace App\Models\Inventory;

use CodeIgniter\Model;

class InventoryAdjustmentAttachmentModel extends Model
{
    protected $table            = 'inventory_adjustment_attachments';
    protected $primaryKey       = 'id';

    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $useSoftDeletes   = false;

    protected $allowedFields    = [
        'adjustment_id',
        'file_name',
        'file_path',
        'mime_type',
        'file_size',
        'created_at',
        'updated_at',
    ];

    protected $useTimestamps = true;
    protected $createdField  = 'created_at';
    protected $updatedField  = 'updated_at';
}
