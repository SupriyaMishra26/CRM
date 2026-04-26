<?php

namespace App\Models\Sales;

use CodeIgniter\Model;

class SalesDocumentPreferenceModel extends Model
{
    protected $table            = 'sales_document_preferences';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $useSoftDeletes   = false;

    protected $allowedFields = [
        'company_name',
        'company_address',
        'company_email',
        'company_phone',
        'gstin',
        'pan',
        'bank_details',
        'default_terms',
        'default_declaration',
        'template_name',
        'primary_color',
        'font_family',
        'logo_path',
        'signature_path',
        'stamp_path',
        'qr_path',
        'show_signature',
        'show_stamp',
        'show_qr',
        'show_terms',
        'show_declaration',
        'allow_edit_sent_invoice',
        'show_expense_receipts_in_pdf',
        'invoice_order_number_mode',
        'notify_customer_online_payment',
        'include_payment_receipt_with_thank_you',
        'automate_thank_you_on_online_payment',
        'invoice_qr_enabled',
        'invoice_qr_type',
        'invoice_qr_upi_id',
        'invoice_qr_description',
        'hide_zero_value_line_items',
        'invoice_approval_enabled',
        'invoice_approval_type',
        'invoice_approval_simple_approver_ids',
        'invoice_approval_levels_json',
        'vendor_number_prefix',
        'vendor_number_next',
        'custom_fields_json',
    ];

    protected $useTimestamps = true;
    protected $dateFormat    = 'datetime';
    protected $createdField  = 'created_at';
    protected $updatedField  = 'updated_at';

    public function getOrCreate(): array
    {
        $row = $this->first();
        if (is_array($row)) {
            return $row;
        }

        $payload = $this->defaults();
        $id = (int) $this->insert($payload);
        if ($id > 0) {
            $created = $this->find($id);
            if (is_array($created)) {
                return $created;
            }
        }

        return $payload;
    }

    public function defaults(): array
    {
        return [
            'company_name'         => 'Your Company Name',
            'company_address'      => '',
            'company_email'        => '',
            'company_phone'        => '',
            'gstin'                => '',
            'pan'                  => '',
            'bank_details'         => '',
            'default_terms'        => '',
            'default_declaration'  => '',
            'template_name'        => 'classic',
            'primary_color'        => '#1d4ed8',
            'font_family'          => 'DejaVu Sans',
            'logo_path'            => null,
            'signature_path'       => null,
            'stamp_path'           => null,
            'qr_path'              => null,
            'show_signature'       => 1,
            'show_stamp'           => 0,
            'show_qr'              => 0,
            'show_terms'           => 1,
            'show_declaration'     => 1,
            'allow_edit_sent_invoice' => 1,
            'show_expense_receipts_in_pdf' => 0,
            'invoice_order_number_mode' => 'sales_order_number',
            'notify_customer_online_payment' => 1,
            'include_payment_receipt_with_thank_you' => 1,
            'automate_thank_you_on_online_payment' => 1,
            'invoice_qr_enabled' => 0,
            'invoice_qr_type' => 'upi_id',
            'invoice_qr_upi_id' => '',
            'invoice_qr_description' => 'Scan to Pay',
            'hide_zero_value_line_items' => 0,
            'invoice_approval_enabled' => 0,
            'invoice_approval_type' => 'simple',
            'invoice_approval_simple_approver_ids' => null,
            'invoice_approval_levels_json' => null,
            'vendor_number_prefix' => 'VEN-MTPL',
            'vendor_number_next' => 1,
            'custom_fields_json' => null,
        ];
    }
}
