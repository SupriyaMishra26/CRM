<?php

namespace App\Models\Sales;

use CodeIgniter\Model;

class InvoiceModel extends Model
{
    protected $table            = 'invoices';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $useSoftDeletes   = true;

    protected $allowedFields = [
        'transaction_type',
        'invoice_number', 'order_number', 'reference_number', 'reason',
        'customer_id',    'customer_name',
        'branch',         'salesperson_id',  'salesperson_name',
        'invoice_date',   'due_date',        'payment_terms',   'accounts_receivable',
        'subject',
        'sub_total',      'discount_type',   'discount_value',
        'discount_amount','tds_tcs',         'tds_tcs_label',
        'tds_tcs_amount', 'adjustment_label','adjustment_amount', 'round_off_mode', 'round_off_amount',
        'total_amount',   'balance_due',     'status',
        'customer_notes', 'terms_conditions',
        'custom_fields_json',
        'created_by',
        'recurring_template_id', 'recurring_run_date',
        'approval_submitted_at', 'approval_decided_at',
        'submitted_by_name', 'approved_by_name', 'approval_remarks',
        'approval_current_level', 'approval_total_levels', 'approval_next_approver_ids', 'approval_chain_json',
        'write_off_reason', 'write_off_previous_balance', 'write_off_at',
        'payment_initiated_at', 'customer_viewed_at', 'locked_at',
    ];

    protected $useTimestamps = true;
    protected $dateFormat    = 'datetime';
    protected $createdField  = 'created_at';
    protected $updatedField  = 'updated_at';
    protected $deletedField  = 'deleted_at';

    protected $validationRules = [
        'transaction_type' => 'permit_empty|in_list[invoice,credit_note,debit_note,bill,vendor_credit]',
        'customer_name'    => 'required|max_length[255]',
        'invoice_number'   => 'required|max_length[50]|is_unique[invoices.invoice_number,id,{id}]',
        'invoice_date'     => 'required|valid_date',
        'status'           => 'in_list[draft,sent,overdue,paid,void,open,closed,invoice_unassociated,locked,pending_approval,approved,customer_viewed,partially_paid,unpaid,payment_initiated,write_off]',
    ];

    protected $validationMessages = [
        'customer_name'  => ['required' => 'Customer name is required.'],
        'invoice_number' => ['required' => 'Document number is required.', 'is_unique' => 'Document number already exists.'],
        'invoice_date'   => ['required' => 'Document date is required.'],
    ];

    private ?bool $hasTransactionTypeColumn = null;

    public function getPaymentSummary(string $transactionType = 'invoice'): array
    {
        $today = date('Y-m-d');
        $transactionType = strtolower(trim($transactionType));
        $useTransactionType = $this->useTransactionTypeFilter();

        $outstandingBuilder = $this->db->table('invoices')
            ->selectSum('balance_due')
            ->whereIn('status', ['sent', 'overdue', 'draft', 'open'])
            ->where('deleted_at', null);
        if ($useTransactionType) {
            $outstandingBuilder->where('transaction_type', $transactionType);
        }
        $outstanding = $outstandingBuilder->get()->getRow();

        $dueTodayBuilder = $this->db->table('invoices')
            ->selectSum('balance_due')
            ->where('due_date', $today)
            ->whereNotIn('status', ['paid', 'void'])
            ->where('deleted_at', null);
        if ($useTransactionType) {
            $dueTodayBuilder->where('transaction_type', $transactionType);
        }
        $dueToday = $dueTodayBuilder->get()->getRow();

        $due30Builder = $this->db->table('invoices')
            ->selectSum('balance_due')
            ->where('due_date >=', $today)
            ->where('due_date <=', date('Y-m-d', strtotime('+30 days')))
            ->whereNotIn('status', ['paid', 'void'])
            ->where('deleted_at', null);
        if ($useTransactionType) {
            $due30Builder->where('transaction_type', $transactionType);
        }
        $due30 = $due30Builder->get()->getRow();

        $overdueBuilder = $this->db->table('invoices')
            ->selectSum('balance_due')
            ->where('due_date <', $today)
            ->whereNotIn('status', ['paid', 'void'])
            ->where('deleted_at', null);
        if ($useTransactionType) {
            $overdueBuilder->where('transaction_type', $transactionType);
        }
        $overdue = $overdueBuilder->get()->getRow();

        $avgSql = "
            SELECT ROUND(AVG(DATEDIFF(updated_at, invoice_date))) as avg_days
            FROM invoices
            WHERE status = 'paid'
              AND deleted_at IS NULL
        ";
        if ($useTransactionType) {
            $avgSql .= " AND transaction_type = " . $this->db->escape($transactionType);
        }
        $avgDays = $this->db->query($avgSql)->getRow();

        return [
            'total_outstanding' => $outstanding->balance_due ?? 0,
            'due_today'         => $dueToday->balance_due    ?? 0,
            'due_within_30'     => $due30->balance_due       ?? 0,
            'overdue'           => $overdue->balance_due     ?? 0,
            'avg_days_paid'     => $avgDays->avg_days        ?? 0,
        ];
    }

    public function generateInvoiceNumber(string $prefix = 'MTPL-25-26'): string
    {
        $last = $this->db->table('invoices')
            ->select('invoice_number')
            ->like('invoice_number', $prefix, 'after')
            ->orderBy('id', 'DESC')
            ->limit(1)
            ->get()->getRow();

        $next = 1;
        if ($last) {
            $parts = explode('-', (string) $last->invoice_number);
            $next  = (int) end($parts) + 1;
        }

        return $prefix . '-' . str_pad((string) $next, 3, '0', STR_PAD_LEFT);
    }

    public function generateDocumentNumber(string $transactionType = 'invoice'): string
    {
        $transactionType = strtolower(trim($transactionType));
        if ($transactionType === 'credit_note') {
            return $this->generateSequentialNumber('CN-', 5);
        }
        if ($transactionType === 'debit_note') {
            return $this->generateSequentialNumber('CDN-', 6);
        }
        if ($transactionType === 'bill') {
            return $this->generateSequentialNumber('BILL-', 4);
        }
        if ($transactionType === 'vendor_credit') {
            return $this->generateSequentialNumber('VN-', 5);
        }

        return $this->generateInvoiceNumber();
    }

    public function getInvoiceList(array $filters = []): array
    {
        $today = date('Y-m-d');
        $useTransactionType = $this->useTransactionTypeFilter();
        $transactionType = strtolower(trim((string) ($filters['transaction_type'] ?? 'invoice')));
        if (! in_array($transactionType, ['invoice', 'credit_note', 'debit_note', 'bill', 'vendor_credit'], true)) {
            $transactionType = 'invoice';
        }
        $statusFilter = strtolower(trim((string) ($filters['status'] ?? '')));
        $effectiveTransactionType = ($statusFilter === 'debit_note' && $transactionType === 'invoice')
            ? 'debit_note'
            : $transactionType;

        $select = "
            id, invoice_number, order_number,
            customer_id, customer_name, branch,
            salesperson_name,
            invoice_date, due_date, payment_terms,
            sub_total, total_amount, balance_due, status,
            CASE
              WHEN status = 'paid'  THEN 'Paid'
              WHEN status = 'void'  THEN 'Void'
              WHEN status = 'draft' THEN 'Draft'
              WHEN due_date IS NULL THEN 'Open'
              WHEN due_date < '$today' THEN CONCAT('Overdue by ', DATEDIFF('$today', due_date), ' days')
              WHEN due_date = '$today' THEN 'Due Today'
              ELSE CONCAT('Due in ', DATEDIFF(due_date, '$today'), ' days')
            END AS status_label,
            DATEDIFF(due_date, '$today') AS days_until_due
        ";
        if ($useTransactionType) {
            $select = "transaction_type, reference_number, reason, " . $select;
        }

        $builder = $this->db->table('invoices')
            ->select($select)
            ->where('deleted_at', null);

        if ($useTransactionType) {
            $builder->where('transaction_type', $effectiveTransactionType);
        }
        if ($statusFilter !== '' && $statusFilter !== 'debit_note') {
            $this->applyStatusFilter($builder, $statusFilter, $today);
        }
        if (! empty($filters['customer_id'])) {
            $builder->where('customer_id', $filters['customer_id']);
        }
        if (! empty($filters['branch'])) {
            $builder->where('branch', $filters['branch']);
        }
        if (! empty($filters['search'])) {
            $builder->groupStart()
                ->like('invoice_number', $filters['search'])
                ->orLike('customer_name', $filters['search'])
                ->orLike('order_number',  $filters['search']);
            if ($useTransactionType) {
                $builder->orLike('reference_number', $filters['search'])
                    ->orLike('reason', $filters['search']);
            }
            $builder->groupEnd();
        }
        if (! empty($filters['date_from'])) {
            $builder->where('invoice_date >=', $filters['date_from']);
        }
        if (! empty($filters['date_to'])) {
            $builder->where('invoice_date <=', $filters['date_to']);
        }

        $sortBy = strtolower(trim((string) ($filters['sort_by'] ?? 'date')));
        $sortDir = strtolower(trim((string) ($filters['sort_dir'] ?? 'desc'))) === 'asc' ? 'ASC' : 'DESC';
        $sortMap = [
            'created_time'       => 'created_at',
            'last_modified_time' => 'updated_at',
            'date'               => 'invoice_date',
            'invoice_number'     => 'invoice_number',
            'order_number'       => 'order_number',
            'customer_name'      => 'customer_name',
            'due_date'           => 'due_date',
            'amount'             => 'total_amount',
            'balance_due'        => 'balance_due',
        ];
        $sortColumn = $sortMap[$sortBy] ?? 'invoice_date';

        $builder->orderBy($sortColumn, $sortDir)->orderBy('id', 'DESC');

        return $builder->get()->getResultArray();
    }

    private function applyStatusFilter(\CodeIgniter\Database\BaseBuilder $builder, string $status, string $today): void
    {
        $status = strtolower(trim($status));
        if ($status === '') {
            return;
        }

        switch ($status) {
            case 'draft':
            case 'paid':
            case 'void':
            case 'closed':
            case 'invoice_unassociated':
            case 'locked':
            case 'pending_approval':
            case 'approved':
            case 'customer_viewed':
            case 'payment_initiated':
            case 'write_off':
                $builder->where('status', $status);
                return;

            case 'overdue':
                $builder->groupStart()
                    ->whereNotIn('status', ['paid', 'void', 'draft'])
                    ->where('balance_due >', 0)
                    ->where('due_date IS NOT NULL', null, false)
                    ->where('due_date <', $today)
                ->groupEnd();
                return;

            case 'partially_paid':
                $builder->groupStart()
                    ->whereNotIn('status', ['draft', 'void', 'paid'])
                    ->where('balance_due >', 0)
                    ->where('balance_due < total_amount', null, false)
                ->groupEnd();
                return;

            case 'unpaid':
                $builder->groupStart()
                    ->whereNotIn('status', ['draft', 'void', 'paid'])
                    ->where('balance_due >', 0)
                    ->where('balance_due >= total_amount', null, false)
                ->groupEnd();
                return;

            case 'sent':
            case 'open':
                $builder->whereIn('status', ['sent', 'open']);
                return;

            default:
                $builder->where('status', $status);
                return;
        }
    }

    public function getInvoiceWithItems(int $id): ?array
    {
        $invoice = $this->find($id);
        if (! $invoice) {
            return null;
        }

        $invoice['items'] = (new InvoiceItemModel())->where('invoice_id', $id)
            ->orderBy('sort_order', 'ASC')
            ->findAll();

        return $invoice;
    }

    public function recalcTotals(int $invoiceId): void
    {
        $items = (new InvoiceItemModel())->where('invoice_id', $invoiceId)->findAll();
        $sub = array_sum(array_column($items, 'amount'));
        $invoice = $this->find($invoiceId);
        if (! is_array($invoice)) {
            return;
        }

        $discountAmt = 0;
        if (($invoice['discount_type'] ?? 'percentage') === 'percentage') {
            $discountAmt = round($sub * ((float) ($invoice['discount_value'] ?? 0)) / 100, 2);
        } else {
            $discountAmt = (float) ($invoice['discount_value'] ?? 0);
        }

        $afterDiscount = $sub - $discountAmt;
        $tdsTcs = (float) ($invoice['tds_tcs_amount'] ?? 0);
        $adjustment = (float) ($invoice['adjustment_amount'] ?? 0);
        $preRoundTotal = $afterDiscount - $tdsTcs + $adjustment;
        $roundOffMode = (string) ($invoice['round_off_mode'] ?? 'none');
        $roundOffAmount = 0.0;
        $total = $preRoundTotal;
        if ($roundOffMode === 'nearest_whole') {
            $total = (float) round($preRoundTotal);
            $roundOffAmount = round($total - $preRoundTotal, 2);
        }

        $this->update($invoiceId, [
            'sub_total'       => $sub,
            'discount_amount' => $discountAmt,
            'round_off_amount'=> $roundOffAmount,
            'total_amount'    => $total,
            'balance_due'     => $total,
        ]);
    }

    private function generateSequentialNumber(string $prefix, int $padLength): string
    {
        $last = $this->db->table('invoices')
            ->select('invoice_number')
            ->like('invoice_number', $prefix, 'after')
            ->orderBy('id', 'DESC')
            ->limit(1)
            ->get()->getRow();

        $next = 1;
        if ($last && isset($last->invoice_number) && preg_match('/(\d+)$/', (string) $last->invoice_number, $matches)) {
            $next = ((int) $matches[1]) + 1;
        }

        return $prefix . str_pad((string) $next, $padLength, '0', STR_PAD_LEFT);
    }

    private function useTransactionTypeFilter(): bool
    {
        if ($this->hasTransactionTypeColumn !== null) {
            return $this->hasTransactionTypeColumn;
        }

        if (! $this->db->tableExists('invoices')) {
            $this->hasTransactionTypeColumn = false;
            return false;
        }

        $this->hasTransactionTypeColumn = in_array('transaction_type', $this->db->getFieldNames('invoices'), true);
        return $this->hasTransactionTypeColumn;
    }
}
