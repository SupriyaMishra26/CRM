<?php

namespace App\Models\Purchase;

use CodeIgniter\Model;

class VendorPaymentModel extends Model
{
    protected $table            = 'vendor_payments';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $useSoftDeletes   = false;

    protected $allowedFields = [
        'vendor_id',
        'vendor_name',
        'branch',
        'payment_number',
        'payment_date',
        'payment_mode',
        'paid_through',
        'reference_number',
        'payment_type',
        'gst_treatment',
        'source_of_supply',
        'destination_of_supply',
        'description_of_supply',
        'reverse_charge',
        'tax_group',
        'tds_tax',
        'deposit_to',
        'amount',
        'bank_charges',
        'unused_amount',
        'status',
        'notes',
        'attachments_json',
        'refund_amount',
        'refund_reason',
        'refunded_at',
        'created_by',
        'created_by_name',
    ];

    protected $useTimestamps = true;
    protected $dateFormat    = 'datetime';
    protected $createdField  = 'created_at';
    protected $updatedField  = 'updated_at';

    protected $validationRules = [
        'payment_number' => 'required|max_length[50]|is_unique[vendor_payments.payment_number,id,{id}]',
        'vendor_id'      => 'required|is_natural_no_zero',
        'payment_date'   => 'required|valid_date',
        'amount'         => 'required|numeric',
    ];
}


