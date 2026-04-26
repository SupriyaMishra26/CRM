<?php

namespace App\Models\Sales;

use CodeIgniter\Model;

class RecurringInvoiceRunModel extends Model
{
    protected $table            = 'recurring_invoice_runs';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $useSoftDeletes   = false;

    protected $allowedFields = [
        'recurring_template_id',
        'scheduled_for',
        'invoice_id',
        'run_status',
        'message',
        'created_at',
    ];

    protected $useTimestamps = false;
}

