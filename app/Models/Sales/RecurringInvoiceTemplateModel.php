<?php

namespace App\Models\Sales;

use CodeIgniter\Model;
use DateTimeImmutable;

class RecurringInvoiceTemplateModel extends Model
{
    protected $table            = 'recurring_invoice_templates';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $useSoftDeletes   = true;

    protected $allowedFields = [
        'transaction_type',
        'profile_name',
        'customer_id',
        'customer_name',
        'order_number',
        'branch',
        'salesperson_id',
        'salesperson_name',
        'payment_terms',
        'accounts_receivable',
        'subject',
        'discount_type',
        'discount_value',
        'tds_tcs',
        'tds_tcs_label',
        'tds_tcs_amount',
        'adjustment_label',
        'adjustment_amount',
        'round_off_mode',
        'round_off_amount',
        'customer_notes',
        'terms_conditions',
        'custom_fields_json',
        'schedule_interval',
        'schedule_unit',
        'start_on',
        'end_on',
        'never_expires',
        'next_run_at',
        'last_run_at',
        'last_invoice_id',
        'status',
        'line_items',
        'meta_json',
        'created_by',
    ];

    protected $useTimestamps = true;
    protected $dateFormat    = 'datetime';
    protected $createdField  = 'created_at';
    protected $updatedField  = 'updated_at';
    protected $deletedField  = 'deleted_at';

    /**
     * @return array<int, array<string, mixed>>
     */
    public function dueTemplates(DateTimeImmutable $now): array
    {
        $today = $now->format('Y-m-d');
        $nowText = $now->format('Y-m-d H:i:s');

        return $this->builder()
            ->where('deleted_at', null)
            ->where('status', 'active')
            ->where('next_run_at IS NOT NULL', null, false)
            ->where('next_run_at <=', $nowText)
            ->groupStart()
                ->where('never_expires', 1)
                ->orWhere('end_on IS NULL', null, false)
                ->orWhere('end_on >=', $today)
            ->groupEnd()
            ->orderBy('next_run_at', 'ASC')
            ->get()
            ->getResultArray();
    }
}
