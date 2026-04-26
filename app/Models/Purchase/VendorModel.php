<?php

namespace App\Models\Purchase;

use CodeIgniter\Model;

class VendorModel extends Model
{
    protected $table            = 'vendors';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $useSoftDeletes   = false;

    protected $allowedFields = [
        'name',
        'display_name',
        'email',
        'phone',
        'billing_address',
        'gstin',
        'payment_terms',
        'vendor_number',
        'vendor_type',
        'salutation',
        'first_name',
        'last_name',
        'company_name',
        'work_phone',
        'mobile',
        'vendor_language',
        'gst_treatment',
        'source_of_supply',
        'pan',
        'msme_registered',
        'currency',
        'opening_balance',
        'tds',
        'bank_details',
        'billing_attention',
        'billing_country',
        'billing_street1',
        'billing_street2',
        'billing_city',
        'billing_state',
        'billing_pin_code',
        'billing_phone',
        'billing_fax_number',
        'shipping_attention',
        'shipping_country',
        'shipping_street1',
        'shipping_street2',
        'shipping_city',
        'shipping_state',
        'shipping_pin_code',
        'shipping_phone',
        'shipping_fax_number',
        'shipping_address',
        'website_url',
        'department',
        'designation',
        'x_handle',
        'skype',
        'facebook_url',
        'vendor_owner',
        'remarks',
        'created_at',
        'updated_at',
    ];

    protected $useTimestamps = true;
    protected $dateFormat    = 'datetime';
    protected $createdField  = 'created_at';
    protected $updatedField  = 'updated_at';
}
