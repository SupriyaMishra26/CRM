<?php

namespace App\Models\Sales;

use CodeIgniter\Model;

class InvoicePaymentModel extends Model
{
    protected $table            = 'invoice_payments';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $useSoftDeletes   = false;

    protected $allowedFields = [
        'invoice_id',
        'payment_date',
        'amount',
        'payment_mode',
        'reference_number',
        'status',
        'notes',
        'created_by',
        'created_by_name',
    ];

    protected $useTimestamps = true;
    protected $dateFormat    = 'datetime';
    protected $createdField  = 'created_at';
    protected $updatedField  = 'updated_at';

    public function getByInvoiceId(int $invoiceId): array
    {
        return $this->where('invoice_id', $invoiceId)
            ->orderBy('payment_date', 'DESC')
            ->orderBy('id', 'DESC')
            ->findAll();
    }

    public function totalCompletedByInvoiceId(int $invoiceId): float
    {
        $row = $this->selectSum('amount', 'total_amount')
            ->where('invoice_id', $invoiceId)
            ->where('status', 'completed')
            ->first();

        return (float) ($row['total_amount'] ?? 0);
    }
}

