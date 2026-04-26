<?php

namespace App\Models\Sales;

use CodeIgniter\Model;

class InvoiceWorkflowEventModel extends Model
{
    protected $table            = 'invoice_workflow_events';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $useSoftDeletes   = false;

    protected $allowedFields = [
        'invoice_id',
        'event_type',
        'from_status',
        'to_status',
        'remarks',
        'meta_json',
        'acted_by',
        'acted_by_name',
    ];

    protected $useTimestamps = true;
    protected $dateFormat    = 'datetime';
    protected $createdField  = 'created_at';
    protected $updatedField  = 'updated_at';

    public function getByInvoiceId(int $invoiceId): array
    {
        return $this->where('invoice_id', $invoiceId)
            ->orderBy('id', 'DESC')
            ->findAll();
    }
}

