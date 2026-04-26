<?php

namespace App\Models\Purchase;

use CodeIgniter\Model;

class VendorPaymentAllocationModel extends Model
{
    protected $table            = 'vendor_payment_allocations';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $useSoftDeletes   = false;

    protected $allowedFields = [
        'vendor_payment_id',
        'bill_id',
        'bill_number',
        'bill_date',
        'amount_due',
        'amount_applied',
        'created_at',
    ];

    protected $useTimestamps = false;

    public function getByPaymentId(int $paymentId): array
    {
        return $this->where('vendor_payment_id', $paymentId)
            ->orderBy('id', 'ASC')
            ->findAll();
    }
}

