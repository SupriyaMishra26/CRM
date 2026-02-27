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
        'invoice_number', 'order_number',
        'customer_id',    'customer_name',
        'branch',         'salesperson_id',  'salesperson_name',
        'invoice_date',   'due_date',        'payment_terms',
        'subject',
        'sub_total',      'discount_type',   'discount_value',
        'discount_amount','tds_tcs',         'tds_tcs_label',
        'tds_tcs_amount', 'adjustment_label','adjustment_amount',
        'total_amount',   'balance_due',     'status',
        'customer_notes', 'terms_conditions',
        'created_by',
    ];

    protected $useTimestamps = true;
    protected $dateFormat    = 'datetime';
    protected $createdField  = 'created_at';
    protected $updatedField  = 'updated_at';
    protected $deletedField  = 'deleted_at';

    // ── Validation ────────────────────────────────────────────────────────────
    protected $validationRules = [
        'customer_name'  => 'required|max_length[255]',
        'invoice_number' => 'required|max_length[50]|is_unique[invoices.invoice_number,id,{id}]',
        'invoice_date'   => 'required|valid_date',
        'status'         => 'in_list[draft,sent,overdue,paid,void]',
    ];

    protected $validationMessages = [
        'customer_name'  => ['required' => 'Customer name is required.'],
        'invoice_number' => ['required' => 'Invoice number is required.', 'is_unique' => 'Invoice number already exists.'],
        'invoice_date'   => ['required' => 'Invoice date is required.'],
    ];

    // ────────────────────────────────────────────────────────────────────────
    // Payment Summary — same as Zoho Books dashboard cards
    // ────────────────────────────────────────────────────────────────────────
    public function getPaymentSummary(): array
    {
        $today = date('Y-m-d');

        // Total Outstanding = sum of balance_due where not paid/void
        $outstanding = $this->db->table('invoices')
            ->selectSum('balance_due')
            ->whereIn('status', ['sent', 'overdue', 'draft'])
            ->where('deleted_at', null)
            ->get()->getRow();

        // Due Today
        $dueToday = $this->db->table('invoices')
            ->selectSum('balance_due')
            ->where('due_date', $today)
            ->whereNotIn('status', ['paid', 'void'])
            ->where('deleted_at', null)
            ->get()->getRow();

        // Due Within 30 Days (excluding today overdue)
        $due30 = $this->db->table('invoices')
            ->selectSum('balance_due')
            ->where('due_date >=', $today)
            ->where('due_date <=', date('Y-m-d', strtotime('+30 days')))
            ->whereNotIn('status', ['paid', 'void'])
            ->where('deleted_at', null)
            ->get()->getRow();

        // Overdue Invoice total
        $overdue = $this->db->table('invoices')
            ->selectSum('balance_due')
            ->where('due_date <', $today)
            ->whereNotIn('status', ['paid', 'void'])
            ->where('deleted_at', null)
            ->get()->getRow();

        // Average days to get paid
        $avgDays = $this->db->query("
            SELECT ROUND(AVG(DATEDIFF(updated_at, invoice_date))) as avg_days
            FROM invoices
            WHERE status = 'paid'
              AND deleted_at IS NULL
        ")->getRow();

        return [
            'total_outstanding' => $outstanding->balance_due ?? 0,
            'due_today'         => $dueToday->balance_due    ?? 0,
            'due_within_30'     => $due30->balance_due       ?? 0,
            'overdue'           => $overdue->balance_due     ?? 0,
            'avg_days_paid'     => $avgDays->avg_days        ?? 0,
        ];
    }

    // ── Next invoice number generator (MTPL-25-26-XXX style) ────────────────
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
            $parts = explode('-', $last->invoice_number);
            $next  = (int) end($parts) + 1;
        }

        return $prefix . '-' . str_pad($next, 3, '0', STR_PAD_LEFT);
    }

    // ── List with computed status label and overdue days ────────────────────
    public function getInvoiceList(array $filters = []): array
    {
        $today = date('Y-m-d');
        $builder = $this->db->table('invoices')
            ->select("
                id, invoice_number, order_number,
                customer_id, customer_name, branch,
                salesperson_name,
                invoice_date, due_date, payment_terms,
                sub_total, total_amount, balance_due, status,
                CASE
                  WHEN status = 'paid'  THEN 'Paid'
                  WHEN status = 'void'  THEN 'Void'
                  WHEN status = 'draft' THEN 'Draft'
                  WHEN due_date < '$today' THEN CONCAT('Overdue by ', DATEDIFF('$today', due_date), ' days')
                  WHEN due_date = '$today' THEN 'Due Today'
                  ELSE CONCAT('Due in ', DATEDIFF(due_date, '$today'), ' days')
                END AS status_label,
                DATEDIFF(due_date, '$today') AS days_until_due
            ")
            ->where('deleted_at', null);

        if (!empty($filters['status'])) {
            $builder->where('status', $filters['status']);
        }
        if (!empty($filters['customer_id'])) {
            $builder->where('customer_id', $filters['customer_id']);
        }
        if (!empty($filters['branch'])) {
            $builder->where('branch', $filters['branch']);
        }
        if (!empty($filters['search'])) {
            $builder->groupStart()
                ->like('invoice_number', $filters['search'])
                ->orLike('customer_name', $filters['search'])
                ->orLike('order_number',  $filters['search'])
                ->groupEnd();
        }
        if (!empty($filters['date_from'])) {
            $builder->where('invoice_date >=', $filters['date_from']);
        }
        if (!empty($filters['date_to'])) {
            $builder->where('invoice_date <=', $filters['date_to']);
        }

        $builder->orderBy('invoice_date', 'DESC')->orderBy('id', 'DESC');

        return $builder->get()->getResultArray();
    }

    // ── Single invoice with items ────────────────────────────────────────────
    public function getInvoiceWithItems(int $id): ?array
    {
        $invoice = $this->find($id);
        if (!$invoice) return null;

        $invoice['items'] = (new InvoiceItemModel())->where('invoice_id', $id)
            ->orderBy('sort_order', 'ASC')
            ->findAll();

        return $invoice;
    }

    // ── Recompute totals from items ──────────────────────────────────────────
    public function recalcTotals(int $invoiceId): void
    {
        $items = (new InvoiceItemModel())->where('invoice_id', $invoiceId)->findAll();

        $sub = array_sum(array_column($items, 'amount'));
        $invoice = $this->find($invoiceId);

        $discountAmt = 0;
        if ($invoice['discount_type'] === 'percentage') {
            $discountAmt = round($sub * $invoice['discount_value'] / 100, 2);
        } else {
            $discountAmt = (float) $invoice['discount_value'];
        }

        $afterDiscount = $sub - $discountAmt;
        $tdsTcs        = (float) $invoice['tds_tcs_amount'];
        $adjustment    = (float) $invoice['adjustment_amount'];
        $total         = $afterDiscount - $tdsTcs + $adjustment;

        $this->update($invoiceId, [
            'sub_total'       => $sub,
            'discount_amount' => $discountAmt,
            'total_amount'    => $total,
            'balance_due'     => $total,   // will be reduced when payments recorded
        ]);
    }
}