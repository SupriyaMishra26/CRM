<?php

namespace App\Controllers\Sales;

use App\Controllers\BaseController;
use App\Models\Sales\InvoiceModel;
use App\Models\Sales\InvoiceItemModel;

class InvoiceController extends BaseController
{
    protected InvoiceModel     $invoiceModel;
    protected InvoiceItemModel $itemModel;
    /**
     * @var \CodeIgniter\Database\BaseConnection
     */
    protected $db;
    /**
     * @var array<int, array<string, mixed>>|null
     */
    protected ?array $inventoryItemsCache = null;

    public function __construct()
    {
        $this->invoiceModel = new InvoiceModel();
        $this->itemModel    = new InvoiceItemModel();

        // ensure we have a database connection for helper lookups
        $this->db = \Config\Database::connect();
    }

    // ──────────────────────────────────────────────────────────────────────────
    // INDEX  — All Invoices list with Payment Summary cards
    // ──────────────────────────────────────────────────────────────────────────
    public function index()
    {
        $filters = [
            'status'      => $this->request->getGet('status'),
            'customer_id' => $this->request->getGet('customer_id'),
            'branch'      => $this->request->getGet('branch'),
            'search'      => $this->request->getGet('search'),
            'date_from'   => $this->request->getGet('date_from'),
            'date_to'     => $this->request->getGet('date_to'),
        ];

        $data = [
            'title'          => 'All Invoices',
            'summary'        => $this->invoiceModel->getPaymentSummary(),
            'invoices'       => $this->invoiceModel->getInvoiceList(array_filter($filters)),
            'filters'        => $filters,
            'branches'       => $this->getBranches(),
            'active_menu'    => 'invoices',
        ];

        return view('sales/invoices/index', $data);
    }

    // ──────────────────────────────────────────────────────────────────────────
    // CREATE  — New Invoice Form
    // ──────────────────────────────────────────────────────────────────────────
    public function create()
    {
        $data = [
            'title'         => 'New Invoice',
            'invoice'       => null,
            'items'         => [],
            'invoiceNumber' => $this->invoiceModel->generateInvoiceNumber(),
            'customers'     => $this->getCustomers(),
            'salespersons'  => $this->getSalespersons(),
            'taxes'         => $this->getTaxes(),
            'inventoryItems'=> $this->getInventoryItems(),
            'branches'      => $this->getBranches(),
            'paymentTerms'  => $this->getPaymentTerms(),
            'active_menu'   => 'invoices',
        ];

        return view('sales/invoices/form', $data);
    }

    // ──────────────────────────────────────────────────────────────────────────
    // STORE  — Save New Invoice
    // ──────────────────────────────────────────────────────────────────────────
    public function store()
    {
        $post = $this->request->getPost();
        $items = $this->extractItems($post);

        // ── Set status based on action ────────────────────────────────────────
        $post['status'] = $post['action'] === 'send' ? 'sent' : 'draft';
        $itemErrors = $this->validateItems($items);
        if ($itemErrors !== []) {
            return redirect()->back()
                ->withInput()
                ->with('errors', $itemErrors);
        }

        // ── Validate using validation service with modified data ──────────────
        $validation = \Config\Services::validation();
        $validation->setRules($this->invoiceModel->getValidationRules());
        
        if (!$validation->run($post)) {
            return redirect()->back()
                ->withInput()
                ->with('errors', $validation->getErrors());
        }

        // ── Build invoice data ────────────────────────────────────────────────
        $dueDate = $this->computeDueDate($post['invoice_date'], $post['payment_terms'] ?? '');

        $invoiceData = [
            'invoice_number'    => $post['invoice_number'],
            'order_number'      => $post['order_number']      ?? null,
            'customer_id'       => $post['customer_id']       ?? null,
            'customer_name'     => $post['customer_name'],
            'branch'            => $post['branch']            ?? 'Head Office',
            'salesperson_id'    => $post['salesperson_id']    ?? null,
            'salesperson_name'  => $post['salesperson_name']  ?? null,
            'invoice_date'      => $post['invoice_date'],
            'due_date'          => $post['due_date'] ?? $dueDate,
            'payment_terms'     => $post['payment_terms']     ?? null,
            'subject'           => $post['subject']           ?? null,
            'sub_total'         => 0,
            'discount_type'     => $post['discount_type']     ?? 'percentage',
            'discount_value'    => $post['discount_value']    ?? 0,
            'discount_amount'   => 0,
            'tds_tcs'           => $post['tds_tcs']           ?? 'none',
            'tds_tcs_label'     => $post['tds_tcs_label']     ?? null,
            'tds_tcs_amount'    => $post['tds_tcs_amount']    ?? 0,
            'adjustment_label'  => $post['adjustment_label']  ?? null,
            'adjustment_amount' => $post['adjustment_amount'] ?? 0,
            'total_amount'      => 0,
            'balance_due'       => 0,
            'status'            => $post['status'],
            'customer_notes'    => $post['customer_notes']    ?? null,
            'terms_conditions'  => $post['terms_conditions']  ?? null,
            'created_by'        => session()->get('user_id'),
        ];

        // ── Insert invoice ────────────────────────────────────────────────────
        $invoiceId = $this->invoiceModel->insert($invoiceData);

        // ── Sync line items ───────────────────────────────────────────────────
        $this->itemModel->syncItems($invoiceId, $items);

        // ── Recalculate totals ────────────────────────────────────────────────
        $this->invoiceModel->recalcTotals($invoiceId);

        return redirect()->to('/sales/invoices/' . $invoiceId)
            ->with('success', 'Invoice created successfully.');
    }

    // ──────────────────────────────────────────────────────────────────────────
    // SHOW  — View Single Invoice
    // ──────────────────────────────────────────────────────────────────────────
    public function show($id)
    {
        $invoice = $this->invoiceModel->getInvoiceWithItems((int) $id);

        if (!$invoice) {
            return redirect()->to('/sales/invoices')->with('error', 'Invoice not found.');
        }

        $data = [
            'title'       => 'Invoice #' . $invoice['invoice_number'],
            'invoice'     => $invoice,
            'active_menu' => 'invoices',
        ];

        return view('sales/invoices/show', $data);
    }

    // ──────────────────────────────────────────────────────────────────────────
    // EDIT  — Edit Invoice Form
    // ──────────────────────────────────────────────────────────────────────────
    public function edit($id)
    {
        $invoice = $this->invoiceModel->getInvoiceWithItems((int) $id);

        if (!$invoice) {
            return redirect()->to('/sales/invoices')->with('error', 'Invoice not found.');
        }

        if ($invoice['status'] === 'paid') {
            return redirect()->to('/sales/invoices/' . $id)
                ->with('error', 'Paid invoices cannot be edited.');
        }

        $data = [
            'title'        => 'Edit Invoice #' . $invoice['invoice_number'],
            'invoice'      => $invoice,
            'items'        => $invoice['items'],
            'customers'    => $this->getCustomers(),
            'salespersons' => $this->getSalespersons(),
            'taxes'        => $this->getTaxes(),
            'inventoryItems'=> $this->getInventoryItems(),
            'branches'     => $this->getBranches(),
            'paymentTerms' => $this->getPaymentTerms(),
            'active_menu'  => 'invoices',
        ];

        return view('sales/invoices/form', $data);
    }

    // ──────────────────────────────────────────────────────────────────────────
    // UPDATE  — Save Edited Invoice
    // ──────────────────────────────────────────────────────────────────────────
    public function update($id)
    {
        $invoice = $this->invoiceModel->find((int) $id);

        if (!$invoice) {
            return redirect()->to('/sales/invoices')->with('error', 'Invoice not found.');
        }

        $post = $this->request->getPost();
        $items = $this->extractItems($post);

        // ── Set status based on action ────────────────────────────────────────
        $post['status'] = $post['action'] === 'send' ? 'sent' : $invoice['status'];
        $itemErrors = $this->validateItems($items);
        if ($itemErrors !== []) {
            return redirect()->back()
                ->withInput()
                ->with('errors', $itemErrors);
        }

        // Override validation rule to allow same invoice_number on update
        $rules = $this->invoiceModel->getValidationRules();
        $rules['invoice_number'] = "required|max_length[50]|is_unique[invoices.invoice_number,id,{$id}]";

        // ── Validate using validation service with modified data ──────────────
        $validation = \Config\Services::validation();
        $validation->setRules($rules);
        
        if (!$validation->run($post)) {
            return redirect()->back()
                ->withInput()
                ->with('errors', $validation->getErrors());
        }

        $dueDate = $this->computeDueDate($post['invoice_date'], $post['payment_terms'] ?? '');

        $invoiceData = [
            'invoice_number'    => $post['invoice_number'],
            'order_number'      => $post['order_number']      ?? null,
            'customer_id'       => $post['customer_id']       ?? null,
            'customer_name'     => $post['customer_name'],
            'branch'            => $post['branch']            ?? 'Head Office',
            'salesperson_id'    => $post['salesperson_id']    ?? null,
            'salesperson_name'  => $post['salesperson_name']  ?? null,
            'invoice_date'      => $post['invoice_date'],
            'due_date'          => $post['due_date'] ?? $dueDate,
            'payment_terms'     => $post['payment_terms']     ?? null,
            'subject'           => $post['subject']           ?? null,
            'discount_type'     => $post['discount_type']     ?? 'percentage',
            'discount_value'    => $post['discount_value']    ?? 0,
            'tds_tcs'           => $post['tds_tcs']           ?? 'none',
            'tds_tcs_label'     => $post['tds_tcs_label']     ?? null,
            'tds_tcs_amount'    => $post['tds_tcs_amount']    ?? 0,
            'adjustment_label'  => $post['adjustment_label']  ?? null,
            'adjustment_amount' => $post['adjustment_amount'] ?? 0,
            'status'            => $post['status'],
            'customer_notes'    => $post['customer_notes']    ?? null,
            'terms_conditions'  => $post['terms_conditions']  ?? null,
        ];

        $this->invoiceModel->update((int) $id, $invoiceData);

        $this->itemModel->syncItems((int) $id, $items);
        $this->invoiceModel->recalcTotals((int) $id);

        return redirect()->to('/sales/invoices/' . $id)
            ->with('success', 'Invoice updated successfully.');
    }

    // ──────────────────────────────────────────────────────────────────────────
    // DELETE  — Soft Delete Invoice
    // ──────────────────────────────────────────────────────────────────────────
    public function delete($id)
    {
        $invoice = $this->invoiceModel->find((int) $id);

        if (!$invoice) {
            return redirect()->to('/sales/invoices')->with('error', 'Invoice not found.');
        }

        $this->invoiceModel->delete((int) $id);

        return redirect()->to('/sales/invoices')
            ->with('success', 'Invoice deleted successfully.');
    }

    // ──────────────────────────────────────────────────────────────────────────
    // PRIVATE HELPERS
    // ──────────────────────────────────────────────────────────────────────────

    /** Extract items array from POST */
    private function extractItems(array $post): array
    {
        $items = [];
        $rows  = $post['items'] ?? [];
        $catalogById = $this->getInventoryItemsById();

        foreach ($rows as $row) {
            $itemId = isset($row['item_id']) && is_numeric((string) $row['item_id'])
                ? (int) $row['item_id']
                : 0;
            $itemName = trim((string) ($row['item_name'] ?? ''));

            if ($itemName === '' && $itemId > 0 && isset($catalogById[$itemId])) {
                $itemName = (string) ($catalogById[$itemId]['name'] ?? '');
            }

            if ($itemName === '') {
                continue;
            }

            $catalogRow = $itemId > 0 ? ($catalogById[$itemId] ?? null) : null;
            $unit = trim((string) ($row['unit'] ?? ''));
            if ($unit === '' && is_array($catalogRow)) {
                $unit = (string) ($catalogRow['unit'] ?? '');
            }

            $taxName = trim((string) ($row['tax_name'] ?? ''));

            $items[] = [
                'item_id'     => $itemId > 0 ? $itemId : null,
                'item_name'   => $itemName,
                'description' => trim((string) ($row['description'] ?? '')) ?: null,
                'quantity'    => $row['quantity'] ?? 1,
                'unit'        => $unit !== '' ? $unit : null,
                'rate'        => $row['rate'] ?? 0,
                'tax_id'      => (isset($row['tax_id']) && is_numeric((string) $row['tax_id'])) ? (int) $row['tax_id'] : null,
                'tax_name'    => $taxName !== '' ? $taxName : null,
                'tax_percent' => $row['tax_percent'] ?? 0,
            ];
        }

        return $items;
    }

    /**
     * @param array<int, array<string, mixed>> $items
     * @return array<int, string>
     */
    private function validateItems(array $items): array
    {
        $errors = [];

        if ($items === []) {
            return ['Add at least one invoice line item.'];
        }

        foreach ($items as $index => $item) {
            $lineNo = $index + 1;
            $itemName = trim((string) ($item['item_name'] ?? ''));
            if ($itemName === '') {
                $errors[] = 'Line item #' . $lineNo . ': item name is required.';
            }

            $qtyRaw = $item['quantity'] ?? null;
            if (! is_numeric((string) $qtyRaw)) {
                $errors[] = 'Line item #' . $lineNo . ': quantity must be numeric.';
            } elseif ((float) $qtyRaw <= 0) {
                $errors[] = 'Line item #' . $lineNo . ': quantity must be greater than zero.';
            }

            $rateRaw = $item['rate'] ?? null;
            if (! is_numeric((string) $rateRaw)) {
                $errors[] = 'Line item #' . $lineNo . ': rate must be numeric.';
            } elseif ((float) $rateRaw < 0) {
                $errors[] = 'Line item #' . $lineNo . ': rate cannot be negative.';
            }

            $taxPercentRaw = $item['tax_percent'] ?? 0;
            if (! is_numeric((string) $taxPercentRaw)) {
                $errors[] = 'Line item #' . $lineNo . ': tax percent must be numeric.';
            } elseif ((float) $taxPercentRaw < 0) {
                $errors[] = 'Line item #' . $lineNo . ': tax percent cannot be negative.';
            }
        }

        return array_values(array_unique($errors));
    }

    /** Compute due date from invoice date + payment terms */
    private function computeDueDate(string $invoiceDate, string $terms): string
    {
        $map = [
            'Net 15'          => '+15 days',
            'Net 30'          => '+30 days',
            'Net 45'          => '+45 days',
            'Net 60'          => '+60 days',
            'Due on Receipt'  => '+0 days',
        ];

        $offset = $map[$terms] ?? '+30 days';
        return date('Y-m-d', strtotime($invoiceDate . ' ' . $offset));
    }

    // ── Lookup helpers (replace with actual DB queries as needed) ─────────────

    private function getCustomers(): array
    {
        // TODO: replace with your customers model query
        if ($this->db->tableExists('customers')) {
            return $this->db->table('customers')
                ->select('id, name')
                ->orderBy('name')
                ->get()->getResultArray();
        }
        // no table? return empty so form still loads without crashing
        return [];
    }

    private function getSalespersons(): array
    {
        // TODO: replace with your users/salesperson model
        if ($this->db->tableExists('users')) {
            return $this->db->table('users')
                ->select('id, name')
                ->orderBy('name')
                ->get()->getResultArray();
        }
        return [];
    }

    private function getTaxes(): array
    {
        if ($this->db->tableExists('taxes')) {
            return $this->db->table('taxes')
                ->select('id, name, rate')
                ->where('is_active', 1)
                ->get()->getResultArray();
        }
        return [];
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function getInventoryItems(): array
    {
        if ($this->inventoryItemsCache !== null) {
            return $this->inventoryItemsCache;
        }

        if (! $this->db->tableExists('items')) {
            $this->inventoryItemsCache = [];
            return $this->inventoryItemsCache;
        }

        $rows = $this->db->table('items')
            ->select('id, name, sku, unit, sales_rate, tax_rate_intra')
            ->where('is_active', 1)
            ->orderBy('name', 'ASC')
            ->get()
            ->getResultArray();

        $this->inventoryItemsCache = array_map(static function (array $row): array {
            return [
                'id'         => (int) ($row['id'] ?? 0),
                'name'       => trim((string) ($row['name'] ?? '')),
                'sku'        => trim((string) ($row['sku'] ?? '')),
                'unit'       => trim((string) ($row['unit'] ?? '')),
                'sales_rate' => (float) ($row['sales_rate'] ?? 0),
                'tax_rate'   => (float) ($row['tax_rate_intra'] ?? 0),
            ];
        }, $rows);

        return $this->inventoryItemsCache;
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function getInventoryItemsById(): array
    {
        $map = [];
        foreach ($this->getInventoryItems() as $item) {
            $id = (int) ($item['id'] ?? 0);
            if ($id > 0) {
                $map[$id] = $item;
            }
        }
        return $map;
    }

    private function getBranches(): array
    {
        return ['Head Office', 'Himalaya', 'Branch 3']; // or fetch from DB
    }

    private function getPaymentTerms(): array
    {
        return ['Net 15', 'Net 30', 'Net 45', 'Net 60', 'Due on Receipt', 'Custom'];
    }
}
