<?php

namespace App\Controllers\Sales;

use App\Controllers\BaseController;
use App\Models\Sales\InvoiceModel;
use App\Models\Sales\InvoiceItemModel;
use App\Models\Sales\InvoicePaymentModel;
use App\Models\Sales\InvoiceWorkflowEventModel;
use App\Models\Sales\RecurringInvoiceTemplateModel;
use App\Models\Sales\SalesDocumentPreferenceModel;
use App\Services\Sales\InvoiceCreateService;
use App\Services\Sales\InvoicePdfService;
use App\Services\Sales\InvoiceWorkflowService;
use CodeIgniter\Exceptions\PageNotFoundException;
use CodeIgniter\HTTP\Files\UploadedFile;

class InvoiceController extends BaseController
{
    private const MAX_APPROVAL_LEVELS = 10;

    protected InvoiceModel     $invoiceModel;
    protected InvoiceItemModel $itemModel;
    protected InvoicePaymentModel $paymentModel;
    protected InvoiceWorkflowEventModel $workflowEventModel;
    protected RecurringInvoiceTemplateModel $recurringTemplateModel;
    protected InvoiceCreateService $invoiceCreateService;
    protected InvoicePdfService $invoicePdfService;
    protected InvoiceWorkflowService $invoiceWorkflowService;
    protected SalesDocumentPreferenceModel $salesDocumentPreferenceModel;
    /**
     * @var \CodeIgniter\Database\BaseConnection
     */
    protected $db;
    /**
     * @var array<int, array<string, mixed>>|null
     */
    protected ?array $inventoryItemsCache = null;
    /**
     * @var array<string, array<int, string>>
     */
    protected array $tableColumnsCache = [];

    public function __construct()
    {
        $this->invoiceModel = new InvoiceModel();
        $this->itemModel    = new InvoiceItemModel();
        $this->paymentModel = new InvoicePaymentModel();
        $this->workflowEventModel = new InvoiceWorkflowEventModel();
        $this->recurringTemplateModel = new RecurringInvoiceTemplateModel();
        $this->invoiceCreateService = new InvoiceCreateService($this->invoiceModel, $this->itemModel);
        $this->salesDocumentPreferenceModel = new SalesDocumentPreferenceModel();
        $this->invoicePdfService = new InvoicePdfService($this->salesDocumentPreferenceModel);

        // ensure we have a database connection for helper lookups
        $this->db = \Config\Database::connect();
        $this->invoiceWorkflowService = new InvoiceWorkflowService(
            $this->invoiceModel,
            $this->paymentModel,
            $this->workflowEventModel,
            $this->db
        );
    }

    // ──────────────────────────────────────────────────────────────────────────
    // INDEX  — All Invoices list with Payment Summary cards
    // ──────────────────────────────────────────────────────────────────────────
    public function index()
    {
        return $this->indexDocuments('invoice');
    }

    public function indexRecurring()
    {
        return $this->indexRecurringTemplates('recurring');
    }

    public function indexBills()
    {
        return $this->indexDocuments('bill');
    }

    public function indexRecurringBills()
    {
        return $this->indexRecurringTemplates('recurring_bill');
    }

    public function indexVendorCredits()
    {
        return $this->indexDocuments('vendor_credit');
    }

    // ──────────────────────────────────────────────────────────────────────────
    // CREATE  — New Invoice Form
    // ──────────────────────────────────────────────────────────────────────────
    public function create()
    {
        return $this->createDocument('invoice');
    }

    public function createRecurring(string $transactionType = 'invoice')
    {
        $sourceInvoiceId = (int) $this->request->getGet('from_invoice_id');
        $sourceInvoice = null;
        $sourceItems = [];
        $invoicePreferences = $this->salesDocumentPreferenceModel->getOrCreate();
        $customFieldDefinitions = $this->getCustomFieldDefinitions();
        $transactionType = strtolower(trim($transactionType));
        if (! in_array($transactionType, ['invoice', 'bill'], true)) {
            $transactionType = 'invoice';
        }
        $recurringDocType = $transactionType === 'bill' ? 'recurring_bill' : 'recurring';

        if ($sourceInvoiceId > 0) {
            $sourceInvoice = $this->invoiceModel->getInvoiceWithItems($sourceInvoiceId);
            if (is_array($sourceInvoice) && $this->resolveTransactionType($sourceInvoice) === $transactionType) {
                $sourceItems = $sourceInvoice['items'] ?? [];
            } else {
                $sourceInvoice = null;
            }
        }

        $partyLabel = $transactionType === 'bill' ? 'Vendor' : 'Customer';
        $recurringProfile = [
            'profile_name'      => is_array($sourceInvoice) ? ('Recurring - ' . ((string) ($sourceInvoice['customer_name'] ?? $partyLabel))) : '',
            'repeat_interval'   => 1,
            'repeat_unit'       => 'month',
            'start_on'          => date('Y-m-d'),
            'end_on'            => '',
            'never_expires'     => 1,
        ];

        $data = [
            'title'            => $transactionType === 'bill' ? 'New Recurring Bill' : 'New Recurring Invoice',
            'invoice'          => $sourceInvoice,
            'isEdit'           => is_array($sourceInvoice),
            'isRecurring'      => true,
            'formAction'       => $transactionType === 'bill' ? site_url('purchase/bills/recurring') : site_url('sales/invoices/recurring'),
            'items'            => $sourceItems,
            'invoiceNumber'    => '',
            'customers'        => $transactionType === 'bill' ? $this->getVendors() : $this->getCustomers(),
            'salespersons'     => $this->getSalespersons(),
            'taxes'            => $this->getTaxes(),
            'inventoryItems'   => $this->getInventoryItems(),
            'branches'         => $this->getBranches(),
            'paymentTerms'     => $this->getPaymentTerms(),
            'recurringProfile' => $recurringProfile,
            'docType'          => $transactionType,
            'docConfig'        => $this->getDocumentConfig($recurringDocType),
            'invoicePreferences' => $invoicePreferences,
            'customFieldDefinitions' => $customFieldDefinitions,
            'customFieldValues' => [],
            'active_menu'      => $transactionType === 'bill' ? 'purchase' : 'invoices',
        ];

        return view($this->resolveDocumentView($transactionType, 'form'), $data);
    }

    public function createBill()
    {
        return $this->createDocument('bill');
    }

    public function createRecurringBill()
    {
        return $this->createRecurring('bill');
    }

    public function createVendorCredit()
    {
        return $this->createDocument('vendor_credit');
    }

    public function storeRecurring()
    {
        return $this->storeRecurringTemplate('invoice');
    }

    public function storeRecurringBill()
    {
        return $this->storeRecurringTemplate('bill');
    }

    // ──────────────────────────────────────────────────────────────────────────
    // STORE  — Save New Invoice
    // ──────────────────────────────────────────────────────────────────────────
    public function store()
    {
        return $this->storeDocument('invoice');
    }

    public function storeBill()
    {
        return $this->storeDocument('bill');
    }

    public function storeVendorCredit()
    {
        return $this->storeDocument('vendor_credit');
    }

    // ──────────────────────────────────────────────────────────────────────────
    // SHOW  — View Single Invoice
    // ──────────────────────────────────────────────────────────────────────────
    public function show($id)
    {
        return $this->showDocument((int) $id, 'invoice');
    }

    public function downloadPdf($id)
    {
        return $this->downloadDocumentPdf((int) $id, 'invoice');
    }

    public function showBill($id)
    {
        return $this->showDocument((int) $id, 'bill');
    }

    public function downloadBillPdf($id)
    {
        return $this->downloadDocumentPdf((int) $id, 'bill');
    }

    public function showVendorCredit($id)
    {
        return $this->showDocument((int) $id, 'vendor_credit');
    }

    public function downloadVendorCreditPdf($id)
    {
        return $this->downloadDocumentPdf((int) $id, 'vendor_credit');
    }

    public function showRecurring($id)
    {
        return $this->showRecurringTemplate((int) $id, 'recurring');
    }

    public function downloadRecurringPdf($id)
    {
        return $this->downloadRecurringTemplatePdf((int) $id, 'recurring');
    }

    public function showRecurringBill($id)
    {
        return $this->showRecurringTemplate((int) $id, 'recurring_bill');
    }

    public function downloadRecurringBillPdf($id)
    {
        return $this->downloadRecurringTemplatePdf((int) $id, 'recurring_bill');
    }

    // ──────────────────────────────────────────────────────────────────────────
    // EDIT  — Edit Invoice Form
    // ──────────────────────────────────────────────────────────────────────────
    public function edit($id)
    {
        return $this->editDocument((int) $id, 'invoice');
    }

    // ──────────────────────────────────────────────────────────────────────────
    // UPDATE  — Save Edited Invoice
    // ──────────────────────────────────────────────────────────────────────────
    public function update($id)
    {
        return $this->updateDocument((int) $id, 'invoice');
    }

    // ──────────────────────────────────────────────────────────────────────────
    // DELETE  — Soft Delete Invoice
    // ──────────────────────────────────────────────────────────────────────────
    public function delete($id)
    {
        return $this->deleteDocument((int) $id, 'invoice');
    }

    public function deleteRecurring($id)
    {
        return $this->deleteRecurringTemplate((int) $id, 'recurring');
    }

    public function deleteRecurringBill($id)
    {
        return $this->deleteRecurringTemplate((int) $id, 'recurring_bill');
    }

    public function indexCreditNotes()
    {
        return $this->indexDocuments('credit_note');
    }

    public function createCreditNote()
    {
        return $this->createDocument('credit_note');
    }

    public function storeCreditNote()
    {
        return $this->storeDocument('credit_note');
    }

    public function showCreditNote($id)
    {
        return $this->showDocument((int) $id, 'credit_note');
    }

    public function downloadCreditNotePdf($id)
    {
        return $this->downloadDocumentPdf((int) $id, 'credit_note');
    }

    public function editCreditNote($id)
    {
        return $this->editDocument((int) $id, 'credit_note');
    }

    public function updateCreditNote($id)
    {
        return $this->updateDocument((int) $id, 'credit_note');
    }

    public function deleteCreditNote($id)
    {
        return $this->deleteDocument((int) $id, 'credit_note');
    }

    public function editBill($id)
    {
        return $this->editDocument((int) $id, 'bill');
    }

    public function updateBill($id)
    {
        return $this->updateDocument((int) $id, 'bill');
    }

    public function deleteBill($id)
    {
        return $this->deleteDocument((int) $id, 'bill');
    }

    public function editVendorCredit($id)
    {
        return $this->editDocument((int) $id, 'vendor_credit');
    }

    public function updateVendorCredit($id)
    {
        return $this->updateDocument((int) $id, 'vendor_credit');
    }

    public function deleteVendorCredit($id)
    {
        return $this->deleteDocument((int) $id, 'vendor_credit');
    }

    public function refundVendorCredit($id)
    {
        return $this->updateVendorCreditStatus((int) $id, 'closed', 'Vendor credit refunded.');
    }

    public function voidVendorCredit($id)
    {
        return $this->updateVendorCreditStatus((int) $id, 'void', 'Vendor credit voided.');
    }

    private function updateVendorCreditStatus(int $id, string $status, string $successMessage)
    {
        $returnUrl = $this->resolveInvoiceActionReturnUrl($id, 'purchase/vendor-credits');
        $invoice = $this->invoiceModel->find($id);
        if (! is_array($invoice) || $this->resolveTransactionType($invoice) !== 'vendor_credit') {
            return redirect()->to($returnUrl)->with('error', 'Vendor credit not found.');
        }

        $payload = ['status' => $status];
        if ($status === 'closed') {
            $payload['balance_due'] = 0;
        }

        $this->invoiceModel->update($id, $payload);

        return redirect()->to($returnUrl)->with('success', $successMessage);
    }

    public function indexDebitNotes()
    {
        return $this->indexDocuments('debit_note');
    }

    public function createDebitNote()
    {
        return $this->createDocument('debit_note');
    }

    public function storeDebitNote()
    {
        return $this->storeDocument('debit_note');
    }

    public function showDebitNote($id)
    {
        return $this->showDocument((int) $id, 'debit_note');
    }

    public function downloadDebitNotePdf($id)
    {
        return $this->downloadDocumentPdf((int) $id, 'debit_note');
    }

    public function editDebitNote($id)
    {
        return $this->editDocument((int) $id, 'debit_note');
    }

    public function updateDebitNote($id)
    {
        return $this->updateDocument((int) $id, 'debit_note');
    }

    public function deleteDebitNote($id)
    {
        return $this->deleteDocument((int) $id, 'debit_note');
    }

    public function submitApproval($id)
    {
        $invoiceId = (int) $id;
        $returnUrl = $this->resolveInvoiceActionReturnUrl($invoiceId);
        [$actorId, $actorName] = $this->resolveWorkflowActor();

        try {
            $this->invoiceWorkflowService->submitForApproval($invoiceId, $actorId, $actorName);
            return redirect()->to($returnUrl)->with('success', 'Invoice submitted for approval.');
        } catch (\Throwable $e) {
            return redirect()->to($returnUrl)->with('error', $e->getMessage());
        }
    }

    public function approveInvoice($id)
    {
        $invoiceId = (int) $id;
        $returnUrl = $this->resolveInvoiceActionReturnUrl($invoiceId);
        [$actorId, $actorName] = $this->resolveWorkflowActor();
        $remarks = trim((string) $this->request->getPost('remarks'));

        try {
            $this->invoiceWorkflowService->approve($invoiceId, $actorId, $actorName, $remarks);
            return redirect()->to($returnUrl)->with('success', 'Invoice approved.');
        } catch (\Throwable $e) {
            return redirect()->to($returnUrl)->with('error', $e->getMessage());
        }
    }

    public function rejectInvoice($id)
    {
        $invoiceId = (int) $id;
        $returnUrl = $this->resolveInvoiceActionReturnUrl($invoiceId);
        [$actorId, $actorName] = $this->resolveWorkflowActor();
        $remarks = trim((string) $this->request->getPost('remarks'));

        try {
            $this->invoiceWorkflowService->reject($invoiceId, $actorId, $actorName, $remarks);
            return redirect()->to($returnUrl)->with('success', 'Invoice rejected and moved back to draft.');
        } catch (\Throwable $e) {
            return redirect()->to($returnUrl)->with('error', $e->getMessage());
        }
    }

    public function markInvoiceSent($id)
    {
        $invoiceId = (int) $id;
        $returnUrl = $this->resolveInvoiceActionReturnUrl($invoiceId);
        [$actorId, $actorName] = $this->resolveWorkflowActor();

        try {
            $this->invoiceWorkflowService->markSent($invoiceId, $actorId, $actorName);
            return redirect()->to($returnUrl)->with('success', 'Invoice marked as sent.');
        } catch (\Throwable $e) {
            return redirect()->to($returnUrl)->with('error', $e->getMessage());
        }
    }

    public function recordInvoicePayment($id)
    {
        $invoiceId = (int) $id;
        $returnUrl = $this->resolveInvoiceActionReturnUrl($invoiceId);
        [$actorId, $actorName] = $this->resolveWorkflowActor();

        $payload = [
            'payment_date'      => (string) $this->request->getPost('payment_date'),
            'amount'            => (float) $this->request->getPost('amount'),
            'payment_mode'      => (string) $this->request->getPost('payment_mode'),
            'reference_number'  => (string) $this->request->getPost('reference_number'),
            'notes'             => (string) $this->request->getPost('notes'),
            'mark_initiated_only' => $this->request->getPost('mark_initiated_only') ? 1 : 0,
        ];

        try {
            $this->invoiceWorkflowService->recordPayment($invoiceId, $payload, $actorId, $actorName);
            return redirect()->to($returnUrl)->with('success', 'Payment recorded successfully.');
        } catch (\Throwable $e) {
            return redirect()->to($returnUrl)->with('error', $e->getMessage());
        }
    }

    public function writeOffInvoice($id)
    {
        $invoiceId = (int) $id;
        $returnUrl = $this->resolveInvoiceActionReturnUrl($invoiceId);
        [$actorId, $actorName] = $this->resolveWorkflowActor();
        $reason = trim((string) $this->request->getPost('write_off_reason'));
        $writeOffDate = trim((string) $this->request->getPost('write_off_date'));

        try {
            $this->invoiceWorkflowService->writeOff($invoiceId, $reason, $actorId, $actorName, $writeOffDate);
            return redirect()->to($returnUrl)->with('success', 'Invoice written off successfully.');
        } catch (\Throwable $e) {
            return redirect()->to($returnUrl)->with('error', $e->getMessage());
        }
    }

    public function cancelInvoiceWriteOff($id)
    {
        $invoiceId = (int) $id;
        $returnUrl = $this->resolveInvoiceActionReturnUrl($invoiceId);
        [$actorId, $actorName] = $this->resolveWorkflowActor();

        try {
            $this->invoiceWorkflowService->cancelWriteOff($invoiceId, $actorId, $actorName);
            return redirect()->to($returnUrl)->with('success', 'Write off reverted successfully.');
        } catch (\Throwable $e) {
            return redirect()->to($returnUrl)->with('error', $e->getMessage());
        }
    }

    public function bulkInvoiceAction()
    {
        $idsInput = $this->request->getPost('invoice_ids');
        $action = strtolower(trim((string) $this->request->getPost('bulk_action')));
        $remarks = trim((string) $this->request->getPost('remarks'));

        $ids = [];
        if (is_array($idsInput)) {
            foreach ($idsInput as $value) {
                $id = (int) $value;
                if ($id > 0) {
                    $ids[$id] = $id;
                }
            }
        } elseif (is_string($idsInput) && trim($idsInput) !== '') {
            foreach (explode(',', $idsInput) as $value) {
                $id = (int) trim($value);
                if ($id > 0) {
                    $ids[$id] = $id;
                }
            }
        }
        $ids = array_values($ids);

        if ($ids === []) {
            return redirect()->back()->with('error', 'Select at least one invoice.');
        }
        if (! in_array($action, ['submit_for_approval', 'approve', 'delete', 'mark_sent'], true)) {
            return redirect()->back()->with('error', 'Invalid bulk action.');
        }

        [$actorId, $actorName] = $this->resolveWorkflowActor();
        $success = 0;
        $failed = 0;

        foreach ($ids as $invoiceId) {
            try {
                if ($action === 'submit_for_approval') {
                    $this->invoiceWorkflowService->submitForApproval($invoiceId, $actorId, $actorName);
                } elseif ($action === 'approve') {
                    $bulkRemarks = $remarks !== '' ? $remarks : 'Approved from bulk action';
                    $this->invoiceWorkflowService->approve($invoiceId, $actorId, $actorName, $bulkRemarks);
                } elseif ($action === 'mark_sent') {
                    $this->invoiceWorkflowService->markSent($invoiceId, $actorId, $actorName);
                } elseif ($action === 'delete') {
                    $invoice = $this->invoiceModel->find($invoiceId);
                    if (! is_array($invoice) || $this->resolveTransactionType($invoice) !== 'invoice') {
                        throw new \RuntimeException('Invoice not found.');
                    }
                    $this->invoiceModel->delete($invoiceId);
                }
                $success++;
            } catch (\Throwable $e) {
                $failed++;
            }
        }

        if ($failed > 0 && $success === 0) {
            return redirect()->back()->with('error', 'Bulk action failed for all selected invoices.');
        }
        if ($failed > 0) {
            return redirect()->back()->with('success', $success . ' invoice(s) updated. ' . $failed . ' failed.');
        }

        $label = match ($action) {
            'submit_for_approval' => 'submitted for approval',
            'approve' => 'approved',
            'mark_sent' => 'marked as sent',
            'delete' => 'deleted',
            default => 'updated',
        };

        return redirect()->back()->with('success', $success . ' invoice(s) ' . $label . '.');
    }

    public function bulkRecurringTemplates(string $docType = 'recurring')
    {
        $docType = strtolower(trim($docType));
        if (! in_array($docType, ['recurring', 'recurring_bill'], true)) {
            $docType = 'recurring';
        }

        $idsInput = $this->request->getPost('template_ids');
        $action = strtolower(trim((string) $this->request->getPost('bulk_action')));
        $ids = [];

        if (is_array($idsInput)) {
            foreach ($idsInput as $value) {
                $id = (int) $value;
                if ($id > 0) {
                    $ids[$id] = $id;
                }
            }
        } elseif (is_string($idsInput) && trim($idsInput) !== '') {
            foreach (explode(',', $idsInput) as $value) {
                $id = (int) trim($value);
                if ($id > 0) {
                    $ids[$id] = $id;
                }
            }
        }
        $ids = array_values($ids);

        if ($ids === []) {
            return redirect()->back()->with('error', 'Select at least one recurring profile.');
        }

        if (! in_array($action, ['bulk_update', 'resume', 'stop', 'delete'], true)) {
            return redirect()->back()->with('error', 'Invalid bulk action.');
        }

        $now = date('Y-m-d H:i:s');

        $baseBuilder = $this->recurringTemplateModel->builder();
        if ($this->db->fieldExists('transaction_type', 'recurring_invoice_templates')) {
            $baseBuilder->where('transaction_type', $docType === 'recurring_bill' ? 'bill' : 'invoice');
        }
        $baseBuilder->whereIn('id', $ids);

        try {
            if ($action === 'delete') {
                $baseBuilder->delete();
            } elseif ($action === 'stop') {
                $baseBuilder->set([
                    'status' => 'paused',
                    'updated_at' => $now,
                ])->update();
            } elseif ($action === 'resume') {
                $baseBuilder->set([
                    'status' => 'active',
                    'next_run_at' => date('Y-m-d') . ' 00:00:00',
                    'updated_at' => $now,
                ])->update();
            } else {
                $baseBuilder->set(['updated_at' => $now])->update();
            }
        } catch (\Throwable $e) {
            return redirect()->back()->with('error', 'Bulk action failed.');
        }

        $label = match ($action) {
            'bulk_update' => 'updated',
            'resume' => 'resumed',
            'stop' => 'stopped',
            'delete' => 'deleted',
            default => 'updated',
        };

        return redirect()->back()->with('success', count($ids) . ' recurring profile(s) ' . $label . '.');
    }

    public function invoicePreferences()
    {
        $preferences = $this->salesDocumentPreferenceModel->getOrCreate();
        $approvalSettings = $this->invoiceWorkflowService->getApprovalSettings();

        return view('sales/invoices/preferences', [
            'title'       => 'Invoice Preferences',
            'preferences' => $preferences,
            'approvalSettings' => $approvalSettings,
            'approverUsers' => $this->getApprovalUsers(),
            'active_menu' => 'invoices',
        ]);
    }

    public function saveInvoicePreferences()
    {
        $current = $this->salesDocumentPreferenceModel->getOrCreate();
        $id = (int) ($current['id'] ?? 0);

        $orderModes = ['sales_order_number', 'sales_order_reference_number'];
        $qrTypes = ['upi_id'];

        $orderMode = strtolower(trim((string) $this->request->getPost('invoice_order_number_mode')));
        if (! in_array($orderMode, $orderModes, true)) {
            $orderMode = 'sales_order_number';
        }

        $qrEnabled = $this->request->getPost('invoice_qr_enabled') ? 1 : 0;
        $qrType = strtolower(trim((string) $this->request->getPost('invoice_qr_type')));
        if (! in_array($qrType, $qrTypes, true)) {
            $qrType = 'upi_id';
        }

        $upiId = trim((string) $this->request->getPost('invoice_qr_upi_id'));
        $confirmUpi = trim((string) $this->request->getPost('invoice_qr_upi_id_confirm'));
        $qrDescription = trim((string) $this->request->getPost('invoice_qr_description'));
        $defaultTerms = trim((string) $this->request->getPost('default_terms'));
        $customFields = $this->normalizeCustomFieldDefinitions($this->request->getPost('custom_fields'));

        $approvalEnabled = $this->request->getPost('invoice_approval_enabled') ? 1 : 0;
        $approvalType = strtolower(trim((string) $this->request->getPost('invoice_approval_type')));
        if (! in_array($approvalType, ['simple', 'multi_level'], true)) {
            $approvalType = 'simple';
        }
        $simpleApproverIds = $this->normalizeIdList($this->request->getPost('invoice_approval_simple_approver_ids'));
        $levelApproverRows = $this->request->getPost('invoice_approval_levels');
        $rawLevelCount = $this->countNonEmptyApprovalLevels($levelApproverRows);
        $approvalLevels = $this->normalizeApprovalLevels($levelApproverRows);

        if ($approvalEnabled === 1) {
            if ($approvalType === 'multi_level' && $approvalLevels === []) {
                return redirect()->back()->withInput()->with('error', 'Add at least one approver level for multi-level approval.');
            }
            if ($approvalType === 'multi_level' && $rawLevelCount > self::MAX_APPROVAL_LEVELS) {
                return redirect()->back()->withInput()->with('error', 'Maximum ' . self::MAX_APPROVAL_LEVELS . ' approval levels are allowed.');
            }
        }

        if ($qrEnabled === 1 && $qrType === 'upi_id') {
            if ($upiId === '') {
                return redirect()->back()->withInput()->with('error', 'Enter UPI ID when Invoice QR Code is enabled.');
            }
            if ($confirmUpi !== '' && strcasecmp($upiId, $confirmUpi) !== 0) {
                return redirect()->back()->withInput()->with('error', 'UPI ID and Confirm UPI ID do not match.');
            }
            if (preg_match('/^[A-Za-z0-9._\\-]{2,}@[A-Za-z]{2,}$/', $upiId) !== 1) {
                return redirect()->back()->withInput()->with('error', 'UPI ID format is invalid.');
            }
        }

        if (strlen($upiId) > 120) {
            return redirect()->back()->withInput()->with('error', 'UPI ID cannot exceed 120 characters.');
        }
        if (strlen($qrDescription) > 200) {
            return redirect()->back()->withInput()->with('error', 'QR Code Description cannot exceed 200 characters.');
        }

        $payload = [
            'allow_edit_sent_invoice'              => $this->request->getPost('allow_edit_sent_invoice') ? 1 : 0,
            'show_expense_receipts_in_pdf'         => $this->request->getPost('show_expense_receipts_in_pdf') ? 1 : 0,
            'invoice_order_number_mode'            => $orderMode,
            'notify_customer_online_payment'       => $this->request->getPost('notify_customer_online_payment') ? 1 : 0,
            'include_payment_receipt_with_thank_you' => $this->request->getPost('include_payment_receipt_with_thank_you') ? 1 : 0,
            'automate_thank_you_on_online_payment' => $this->request->getPost('automate_thank_you_on_online_payment') ? 1 : 0,
            'invoice_qr_enabled'                   => $qrEnabled,
            'invoice_qr_type'                      => $qrType,
            'invoice_qr_upi_id'                    => $upiId !== '' ? $upiId : null,
            'invoice_qr_description'               => $qrDescription !== '' ? $qrDescription : 'Scan to Pay',
            'hide_zero_value_line_items'           => $this->request->getPost('hide_zero_value_line_items') ? 1 : 0,
            'default_terms'                        => $defaultTerms,
            // Keep legacy template QR toggle in sync with invoice QR preference.
            'show_qr'                              => $qrEnabled,
            'invoice_approval_enabled'             => $approvalEnabled,
            'invoice_approval_type'                => $approvalType,
            'invoice_approval_simple_approver_ids' => $simpleApproverIds !== [] ? implode(',', $simpleApproverIds) : null,
            'invoice_approval_levels_json'         => $approvalLevels !== [] ? json_encode($approvalLevels, JSON_UNESCAPED_UNICODE) : null,
            'custom_fields_json'                   => $customFields !== [] ? json_encode($customFields, JSON_UNESCAPED_UNICODE) : null,
        ];
        $payload = $this->filterTableData('sales_document_preferences', $payload);

        if ($id > 0) {
            $this->salesDocumentPreferenceModel->update($id, $payload);
        } else {
            $defaults = $this->salesDocumentPreferenceModel->defaults();
            $insertPayload = array_merge($defaults, $payload);
            $this->salesDocumentPreferenceModel->insert($insertPayload);
        }

        return redirect()->to(site_url('sales/invoices/preferences'))
            ->with('success', 'Invoice preferences updated successfully.');
    }

    public function pdfTemplateSettings()
    {
        $preferences = $this->salesDocumentPreferenceModel->getOrCreate();

        return view('sales/invoices/template_settings', [
            'title'        => 'Invoice PDF Template Settings',
            'preferences'  => $preferences,
            'active_menu'  => 'invoices',
        ]);
    }

    public function savePdfTemplateSettings()
    {
        $current = $this->salesDocumentPreferenceModel->getOrCreate();
        $id = (int) ($current['id'] ?? 0);
        $allowedTemplates = ['classic', 'modern', 'compact'];

        $isQuickSwitch = (string) $this->request->getPost('quick_template_switch') === '1';
        if ($isQuickSwitch) {
            $templateName = strtolower(trim((string) $this->request->getPost('template_name')));
            if (! in_array($templateName, $allowedTemplates, true)) {
                $templateName = strtolower(trim((string) ($current['template_name'] ?? 'classic')));
            }
            if (! in_array($templateName, $allowedTemplates, true)) {
                $templateName = 'classic';
            }

            if ($id > 0) {
                $this->salesDocumentPreferenceModel->update($id, ['template_name' => $templateName]);
            } else {
                $defaults = $this->salesDocumentPreferenceModel->defaults();
                $defaults['template_name'] = $templateName;
                $this->salesDocumentPreferenceModel->insert($defaults);
            }

            $fallbackUrl = site_url('sales/invoices');
            $returnUrl = trim((string) $this->request->getPost('return_url'));
            $baseUrl = rtrim(site_url('/'), '/');
            if ($returnUrl === '' || strpos($returnUrl, $baseUrl) !== 0) {
                $returnUrl = $fallbackUrl;
            }

            return redirect()->to($returnUrl)
                ->with('success', 'Template changed to ' . ucfirst($templateName) . '.');
        }

        $payload = [
            'company_name'        => trim((string) $this->request->getPost('company_name')),
            'company_address'     => trim((string) $this->request->getPost('company_address')),
            'company_email'       => trim((string) $this->request->getPost('company_email')),
            'company_phone'       => trim((string) $this->request->getPost('company_phone')),
            'gstin'               => trim((string) $this->request->getPost('gstin')),
            'pan'                 => trim((string) $this->request->getPost('pan')),
            'bank_details'        => trim((string) $this->request->getPost('bank_details')),
            'default_terms'       => trim((string) $this->request->getPost('default_terms')),
            'default_declaration' => trim((string) $this->request->getPost('default_declaration')),
            'template_name'       => strtolower(trim((string) $this->request->getPost('template_name'))),
            'primary_color'       => strtoupper(trim((string) $this->request->getPost('primary_color'))),
            'font_family'         => trim((string) $this->request->getPost('font_family')),
            'show_signature'      => $this->request->getPost('show_signature') ? 1 : 0,
            'show_stamp'          => $this->request->getPost('show_stamp') ? 1 : 0,
            'show_qr'             => $this->request->getPost('show_qr') ? 1 : 0,
            'show_terms'          => $this->request->getPost('show_terms') ? 1 : 0,
            'show_declaration'    => $this->request->getPost('show_declaration') ? 1 : 0,
        ];

        if ($payload['company_email'] !== '' && filter_var($payload['company_email'], FILTER_VALIDATE_EMAIL) === false) {
            return redirect()->back()->withInput()->with('error', 'Company email must be a valid email address.');
        }

        $maxLengths = [
            'company_name'  => 180,
            'company_email' => 180,
            'company_phone' => 80,
            'gstin'         => 32,
            'pan'           => 24,
            'font_family'   => 60,
        ];
        foreach ($maxLengths as $field => $max) {
            $value = trim((string) ($payload[$field] ?? ''));
            if ($value !== '' && strlen($value) > $max) {
                $label = ucwords(str_replace('_', ' ', $field));
                return redirect()->back()->withInput()->with('error', $label . ' cannot exceed ' . $max . ' characters.');
            }
        }

        if (! in_array($payload['template_name'], $allowedTemplates, true)) {
            $payload['template_name'] = 'classic';
        }
        if (preg_match('/^#[0-9A-F]{6}$/', (string) $payload['primary_color']) !== 1) {
            $payload['primary_color'] = '#1D4ED8';
        }
        if ($payload['font_family'] === '') {
            $payload['font_family'] = 'DejaVu Sans';
        }
        if ($payload['company_name'] === '') {
            $payload['company_name'] = (string) ($current['company_name'] ?? 'Your Company Name');
        }

        try {
            $payload['logo_path'] = $this->storePdfAsset('logo_file', (string) ($current['logo_path'] ?? ''), $this->request->getPost('remove_logo') === '1');
            $payload['signature_path'] = $this->storePdfAsset('signature_file', (string) ($current['signature_path'] ?? ''), $this->request->getPost('remove_signature') === '1');
            $payload['stamp_path'] = $this->storePdfAsset('stamp_file', (string) ($current['stamp_path'] ?? ''), $this->request->getPost('remove_stamp') === '1');
            $payload['qr_path'] = $this->storePdfAsset('qr_file', (string) ($current['qr_path'] ?? ''), $this->request->getPost('remove_qr') === '1');
        } catch (\RuntimeException $e) {
            return redirect()->back()->withInput()->with('error', $e->getMessage());
        }

        if ($id > 0) {
            $this->salesDocumentPreferenceModel->update($id, $payload);
        } else {
            $this->salesDocumentPreferenceModel->insert($payload);
        }

        return redirect()->to(site_url('sales/invoices/template-settings'))
            ->with('success', 'PDF template settings updated successfully.');
    }

    public function pdfTemplateAsset(string $type)
    {
        $type = strtolower(trim($type));
        $fieldMap = [
            'logo'      => 'logo_path',
            'signature' => 'signature_path',
            'stamp'     => 'stamp_path',
            'qr'        => 'qr_path',
        ];
        if (! isset($fieldMap[$type])) {
            throw new PageNotFoundException('Asset not found.');
        }

        $preferences = $this->salesDocumentPreferenceModel->getOrCreate();
        $relative = trim((string) ($preferences[$fieldMap[$type]] ?? ''));
        if ($relative === '') {
            throw new PageNotFoundException('Asset not found.');
        }

        $absolute = $this->absoluteWritablePath($relative);
        if (! is_file($absolute) || ! is_readable($absolute)) {
            throw new PageNotFoundException('Asset not found.');
        }

        $binary = file_get_contents($absolute);
        if ($binary === false) {
            throw new PageNotFoundException('Asset not found.');
        }

        return $this->response
            ->setHeader('Content-Type', $this->mimeFromPath($absolute))
            ->setHeader('Cache-Control', 'public, max-age=300')
            ->setBody($binary);
    }

    /**
     * @return array{0:?int,1:string}
     */
    private function resolveWorkflowActor(): array
    {
        $actorId = session()->has('user_id') ? (int) session()->get('user_id') : null;
        $nameCandidates = [
            (string) session()->get('name'),
            (string) session()->get('username'),
            (string) session()->get('user_name'),
            (string) session()->get('email'),
        ];
        $actorName = '';
        foreach ($nameCandidates as $candidate) {
            $candidate = trim($candidate);
            if ($candidate !== '') {
                $actorName = $candidate;
                break;
            }
        }
        if ($actorName === '') {
            $actorName = 'System User';
        }

        return [$actorId, $actorName];
    }

    private function resolveInvoiceActionReturnUrl(int $invoiceId, string $fallbackPath = 'sales/invoices'): string
    {
        $fallbackBase = trim($fallbackPath, '/');
        $fallback = site_url($fallbackBase . '/' . $invoiceId);
        $returnUrl = trim((string) $this->request->getPost('return_url'));
        if ($returnUrl === '') {
            $returnUrl = trim((string) $this->request->getGet('return_url'));
        }
        if ($returnUrl === '') {
            return $fallback;
        }

        $baseUrl = rtrim(site_url('/'), '/');
        return strpos($returnUrl, $baseUrl) === 0 ? $returnUrl : $fallback;
    }

    private function indexDocuments(string $transactionType)
    {
        $docConfig = $this->getDocumentConfig($transactionType);

        $filters = [
            'status'            => $this->request->getGet('status'),
            'customer_id'       => $this->request->getGet('customer_id'),
            'branch'            => $this->request->getGet('branch'),
            'search'            => $this->request->getGet('search'),
            'date_from'         => $this->request->getGet('date_from'),
            'date_to'           => $this->request->getGet('date_to'),
            'sort_by'           => $this->request->getGet('sort_by') ?: 'date',
            'sort_dir'          => strtolower((string) $this->request->getGet('sort_dir')) === 'asc' ? 'asc' : 'desc',
            'transaction_type'  => $transactionType,
        ];

        $activeFilters = array_filter($filters, static function ($value) {
            return $value !== null && $value !== '';
        });
        $invoices = $this->invoiceModel->getInvoiceList($activeFilters);

        $selectedInvoiceId = (int) $this->request->getGet('selected_id');
        $selectedInvoice = null;
        if ($selectedInvoiceId > 0) {
            $candidate = $this->invoiceModel->getInvoiceWithItems($selectedInvoiceId);
            if (is_array($candidate) && $this->resolveTransactionType($candidate) === $transactionType) {
                $selectedInvoice = $candidate;
            } else {
                $selectedInvoiceId = 0;
            }
        }

        [$actorId] = $this->resolveWorkflowActor();
        $approvalSettings = $transactionType === 'invoice'
            ? $this->invoiceWorkflowService->getApprovalSettings()
            : ['enabled' => false, 'configured' => false, 'type' => 'simple', 'simple_approver_ids' => [], 'levels' => []];
        $approvalRequired = ((int) ($approvalSettings['enabled'] ?? 0) === 1) && ! empty($approvalSettings['configured']);
        $canCurrentActorApproveSelected = false;
        if ($transactionType === 'invoice' && is_array($selectedInvoice)) {
            $canCurrentActorApproveSelected = $this->invoiceWorkflowService->canActorApprove($selectedInvoice, $actorId);
        }

        $activeMenu = in_array($transactionType, ['bill', 'vendor_credit'], true) ? 'purchase' : 'invoices';
        $data = [
            'title'             => 'All ' . $docConfig['plural'],
            'summary'           => $this->invoiceModel->getPaymentSummary($transactionType),
            'invoices'          => $invoices,
            'filters'           => $filters,
            'selectedInvoiceId' => $selectedInvoiceId,
            'selectedInvoice'   => $selectedInvoice,
            'queryParams'       => $this->request->getGet(),
            'branches'          => $this->getBranches(),
            'docType'           => $transactionType,
            'docConfig'         => $docConfig,
            'pdfPreferences'    => $this->salesDocumentPreferenceModel->getOrCreate(),
            'approvalSettings'  => $approvalSettings,
            'approvalRequired'  => $approvalRequired,
            'currentActorId'    => $actorId,
            'canCurrentActorApproveSelected' => $canCurrentActorApproveSelected,
            'active_menu'       => $activeMenu,
        ];

        return view($this->resolveDocumentView($transactionType, 'index'), $data);
    }

    private function createDocument(string $transactionType)
    {
        $docConfig = $this->getDocumentConfig($transactionType);
        $invoicePreferences = $this->salesDocumentPreferenceModel->getOrCreate();
        $customFieldDefinitions = $this->getCustomFieldDefinitions();
        $approvalSettings = $transactionType === 'invoice'
            ? $this->invoiceWorkflowService->getApprovalSettings()
            : ['enabled' => false, 'configured' => false, 'type' => 'simple', 'simple_approver_ids' => [], 'levels' => []];

        $cloneId = (int) $this->request->getGet('clone_id');
        $sourceInvoice = null;
        $sourceItems = [];
        if ($cloneId > 0) {
            $candidate = $this->invoiceModel->getInvoiceWithItems($cloneId);
            if (is_array($candidate) && $this->resolveTransactionType($candidate) === $transactionType) {
                $sourceInvoice = $candidate;
                $sourceItems = $candidate['items'] ?? [];
            }
        }

        $activeMenu = in_array($transactionType, ['bill', 'vendor_credit'], true) ? 'purchase' : 'invoices';
        $data = [
            'title'          => $docConfig['new_title'],
            'invoice'        => $sourceInvoice,
            'isEdit'         => false,
            'isRecurring'    => false,
            'formAction'     => site_url($docConfig['route_base']),
            'items'          => $sourceItems,
            'invoiceNumber'  => $this->invoiceModel->generateDocumentNumber($transactionType),
            'customers'      => in_array($transactionType, ['bill', 'vendor_credit'], true) ? $this->getVendors() : $this->getCustomers(),
            'salespersons'   => $this->getSalespersons(),
            'taxes'          => $this->getTaxes(),
            'inventoryItems' => $this->getInventoryItems(),
            'branches'       => $this->getBranches(),
            'paymentTerms'   => $this->getPaymentTerms(),
            'docType'        => $transactionType,
            'docConfig'      => $docConfig,
            'invoicePreferences' => $invoicePreferences,
            'approvalSettings' => $approvalSettings,
            'customFieldDefinitions' => $customFieldDefinitions,
            'customFieldValues' => [],
            'active_menu'    => $activeMenu,
        ];

        return view($this->resolveDocumentView($transactionType, 'form'), $data);
    }

    private function storeDocument(string $transactionType)
    {
        $docConfig = $this->getDocumentConfig($transactionType);
        $invoicePreferences = $this->salesDocumentPreferenceModel->getOrCreate();
        $post = $this->request->getPost();
        $items = $this->extractItems($post);
        $requestedAction = strtolower(trim((string) ($post['action'] ?? 'draft')));
        if (! in_array($requestedAction, ['draft', 'send', 'submit'], true)) {
            $requestedAction = 'draft';
        }

        $approvalSettings = $transactionType === 'invoice'
            ? $this->invoiceWorkflowService->getApprovalSettings()
            : ['enabled' => false, 'configured' => false, 'type' => 'simple', 'simple_approver_ids' => [], 'levels' => []];
        $approvalRequired = ((int) ($approvalSettings['enabled'] ?? 0) === 1) && ! empty($approvalSettings['configured']);
        $shouldSubmitForApproval = $transactionType === 'invoice'
            && $approvalRequired
            && $requestedAction === 'submit';
        $shouldMarkSent = in_array($requestedAction, ['send', 'submit'], true) && ! $shouldSubmitForApproval;
        $openStatusForAction = in_array($transactionType, ['credit_note', 'vendor_credit', 'bill'], true) ? 'open' : 'sent';

        $post['transaction_type'] = $transactionType;
        $post['status'] = $shouldMarkSent ? $openStatusForAction : 'draft';

        if (trim((string) ($post['invoice_number'] ?? '')) === '') {
            $post['invoice_number'] = $this->invoiceModel->generateDocumentNumber($transactionType);
        }
        if (trim((string) ($post['invoice_date'] ?? '')) === '') {
            $post['invoice_date'] = date('Y-m-d');
        }

        $itemErrors = $this->validateItems($items);
        if ($itemErrors !== []) {
            return redirect()->back()->withInput()->with('errors', $itemErrors);
        }

        $customFieldDefinitions = $this->getCustomFieldDefinitions();
        $customFieldValues = $this->extractCustomFieldValues($post, $customFieldDefinitions);
        $customFieldErrors = $this->validateCustomFieldValues($customFieldDefinitions, $customFieldValues);
        if ($customFieldErrors !== []) {
            return redirect()->back()->withInput()->with('errors', $customFieldErrors);
        }

        $validation = \Config\Services::validation();
        $validation->setRules($this->invoiceModel->getValidationRules());
        if (! $validation->run($post)) {
            return redirect()->back()->withInput()->with('errors', $validation->getErrors());
        }

        $dueDate = null;
        if ($docConfig['show_terms_due']) {
            $computedDueDate = $this->computeDueDate((string) $post['invoice_date'], (string) ($post['payment_terms'] ?? ''));
            $dueDateInput = trim((string) ($post['due_date'] ?? ''));
            $dueDate = $dueDateInput !== '' ? $dueDateInput : $computedDueDate;
        }

        $roundOffMode = in_array((string) ($post['round_off_mode'] ?? 'none'), ['none', 'nearest_whole'], true)
            ? (string) $post['round_off_mode']
            : 'none';
        $roundOffAmount = is_numeric((string) ($post['round_off_amount'] ?? '0'))
            ? (float) $post['round_off_amount']
            : 0;

        $invoiceData = [
            'transaction_type'    => $transactionType,
            'invoice_number'      => $post['invoice_number'],
            'order_number'        => $docConfig['show_order_number'] ? (trim((string) ($post['order_number'] ?? '')) ?: null) : null,
            'reference_number'    => $docConfig['show_reference'] ? (trim((string) ($post['reference_number'] ?? '')) ?: null) : null,
            'reason'              => $docConfig['show_reason'] ? (trim((string) ($post['reason'] ?? '')) ?: null) : null,
            'customer_id'         => $post['customer_id'] ?? null,
            'customer_name'       => trim((string) ($post['customer_name'] ?? '')),
            'branch'              => trim((string) ($post['branch'] ?? 'Head Office')) ?: 'Head Office',
            'salesperson_id'      => $post['salesperson_id'] ?? null,
            'salesperson_name'    => trim((string) ($post['salesperson_name'] ?? '')) ?: null,
            'invoice_date'        => $post['invoice_date'],
            'due_date'            => $dueDate,
            'payment_terms'       => $docConfig['show_terms_due'] ? (trim((string) ($post['payment_terms'] ?? '')) ?: null) : null,
            'accounts_receivable' => trim((string) ($post['accounts_receivable'] ?? '')) ?: null,
            'subject'             => trim((string) ($post['subject'] ?? '')) ?: null,
            'sub_total'           => 0,
            'discount_type'       => $post['discount_type'] ?? 'percentage',
            'discount_value'      => $post['discount_value'] ?? 0,
            'discount_amount'     => 0,
            'tds_tcs'             => $post['tds_tcs'] ?? 'none',
            'tds_tcs_label'       => $post['tds_tcs_label'] ?? null,
            'tds_tcs_amount'      => $post['tds_tcs_amount'] ?? 0,
            'adjustment_label'    => $post['adjustment_label'] ?? null,
            'adjustment_amount'   => $post['adjustment_amount'] ?? 0,
            'round_off_mode'      => $roundOffMode,
            'round_off_amount'    => $roundOffAmount,
            'total_amount'        => 0,
            'balance_due'         => 0,
            'status'              => $post['status'],
            'customer_notes'      => $post['customer_notes'] ?? null,
            'custom_fields_json'  => $customFieldValues !== [] ? json_encode($customFieldValues, JSON_UNESCAPED_UNICODE) : null,
            'terms_conditions'    => $this->defaultTermsWhenEmpty(
                (string) ($post['terms_conditions'] ?? ''),
                (string) ($invoicePreferences['default_terms'] ?? '')
            ),
            'created_by'          => session()->get('user_id'),
        ];
        $invoiceData = $this->filterTableData('invoices', $invoiceData);

        try {
            $invoiceId = $this->invoiceCreateService->createInvoice($invoiceData, $items);
        } catch (\Throwable $e) {
            return redirect()->back()
                ->withInput()
                ->with('error', 'Unable to create ' . strtolower($docConfig['singular']) . ': ' . $e->getMessage());
        }

        if ($shouldSubmitForApproval) {
            [$actorId, $actorName] = $this->resolveWorkflowActor();
            try {
                $this->invoiceWorkflowService->submitForApproval((int) $invoiceId, $actorId, $actorName);
                return redirect()->to($docConfig['list_url'])
                    ->with('success', $docConfig['singular'] . ' saved and submitted for approval.');
            } catch (\Throwable $e) {
                return redirect()->to(site_url($docConfig['route_base'] . '/' . (int) $invoiceId . '/edit'))
                    ->with('error', $docConfig['singular'] . ' saved as draft, but submit failed: ' . $e->getMessage());
            }
        }

        return redirect()->to($docConfig['list_url'])
            ->with('success', $docConfig['singular'] . ' created successfully.');
    }

    private function storeRecurringTemplate(string $transactionType)
    {
        $transactionType = strtolower(trim($transactionType));
        if (! in_array($transactionType, ['invoice', 'bill'], true)) {
            $transactionType = 'invoice';
        }
        $docType = $transactionType === 'bill' ? 'recurring_bill' : 'recurring';
        $docConfig = $this->getDocumentConfig($docType);
        $invoicePreferences = $this->salesDocumentPreferenceModel->getOrCreate();

        if (! $this->db->tableExists('recurring_invoice_templates')) {
            return redirect()->back()->withInput()->with('error', 'Recurring templates table not found.');
        }

        $post = $this->request->getPost();
        $items = $this->extractItems($post);
        $itemErrors = $this->validateItems($items);
        if ($itemErrors !== []) {
            return redirect()->back()->withInput()->with('errors', $itemErrors);
        }

        $customFieldDefinitions = $this->getCustomFieldDefinitions();
        $customFieldValues = $this->extractCustomFieldValues($post, $customFieldDefinitions);
        $customFieldErrors = $this->validateCustomFieldValues($customFieldDefinitions, $customFieldValues);
        if ($customFieldErrors !== []) {
            return redirect()->back()->withInput()->with('errors', $customFieldErrors);
        }

        $profileName = trim((string) ($post['profile_name'] ?? ''));
        if ($profileName === '') {
            return redirect()->back()->withInput()->with('error', 'Profile Name is required.');
        }

        $customerName = trim((string) ($post['customer_name'] ?? ''));
        if ($customerName === '') {
            return redirect()->back()->withInput()->with('error', ($docConfig['party_label'] ?? 'Customer') . ' Name is required.');
        }

        $repeatInterval = is_numeric((string) ($post['repeat_interval'] ?? '1')) ? (int) $post['repeat_interval'] : 1;
        if ($repeatInterval < 1) {
            $repeatInterval = 1;
        }
        $repeatUnit = strtolower(trim((string) ($post['repeat_unit'] ?? 'month')));
        if (! in_array($repeatUnit, ['day', 'week', 'month', 'year'], true)) {
            $repeatUnit = 'month';
        }
        $startOn = trim((string) ($post['start_on'] ?? ''));
        if ($startOn === '') {
            $startOn = date('Y-m-d');
        }
        $endOn = trim((string) ($post['end_on'] ?? ''));
        $neverExpires = $this->request->getPost('never_expires') ? 1 : 0;
        if ($neverExpires === 1) {
            $endOn = '';
        }

        $nextRunAt = $startOn !== '' ? ($startOn . ' 00:00:00') : (date('Y-m-d') . ' 00:00:00');

        $roundOffMode = in_array((string) ($post['round_off_mode'] ?? 'none'), ['none', 'nearest_whole'], true)
            ? (string) $post['round_off_mode']
            : 'none';
        $roundOffAmount = is_numeric((string) ($post['round_off_amount'] ?? '0'))
            ? (float) $post['round_off_amount']
            : 0;

        $payload = [
            'transaction_type'   => $transactionType,
            'profile_name'       => $profileName,
            'customer_id'        => $post['customer_id'] ?? null,
            'customer_name'      => $customerName,
            'order_number'       => $docConfig['show_order_number'] ? (trim((string) ($post['order_number'] ?? '')) ?: null) : null,
            'branch'             => trim((string) ($post['branch'] ?? 'Head Office')) ?: 'Head Office',
            'salesperson_id'     => $post['salesperson_id'] ?? null,
            'salesperson_name'   => trim((string) ($post['salesperson_name'] ?? '')) ?: null,
            'payment_terms'      => $docConfig['show_terms_due'] ? (trim((string) ($post['payment_terms'] ?? '')) ?: null) : null,
            'accounts_receivable'=> $docConfig['show_accounts_receivable'] ? (trim((string) ($post['accounts_receivable'] ?? '')) ?: null) : null,
            'subject'            => trim((string) ($post['subject'] ?? '')) ?: null,
            'discount_type'      => $post['discount_type'] ?? 'percentage',
            'discount_value'     => $post['discount_value'] ?? 0,
            'tds_tcs'            => $post['tds_tcs'] ?? 'none',
            'tds_tcs_label'      => $post['tds_tcs_label'] ?? null,
            'tds_tcs_amount'     => $post['tds_tcs_amount'] ?? 0,
            'adjustment_label'   => $post['adjustment_label'] ?? null,
            'adjustment_amount'  => $post['adjustment_amount'] ?? 0,
            'round_off_mode'     => $roundOffMode,
            'round_off_amount'   => $roundOffAmount,
            'customer_notes'     => $post['customer_notes'] ?? null,
            'terms_conditions'   => $this->defaultTermsWhenEmpty((string) ($post['terms_conditions'] ?? ''), (string) ($invoicePreferences['default_terms'] ?? '')),
            'custom_fields_json' => $customFieldValues !== [] ? json_encode($customFieldValues, JSON_UNESCAPED_UNICODE) : null,
            'schedule_interval'  => $repeatInterval,
            'schedule_unit'      => $repeatUnit,
            'start_on'           => $startOn,
            'end_on'             => $endOn !== '' ? $endOn : null,
            'never_expires'      => $neverExpires,
            'next_run_at'        => $nextRunAt,
            'status'             => 'active',
            'line_items'         => json_encode($items, JSON_UNESCAPED_UNICODE),
            'created_by'         => session()->get('user_id') ?? null,
        ];
        $payload = $this->filterTableData('recurring_invoice_templates', $payload);

        $this->recurringTemplateModel->insert($payload);

        return redirect()->to($docConfig['list_url'])
            ->with('success', $docConfig['singular'] . ' created successfully.');
    }

    private function showDocument(int $id, string $transactionType)
    {
        $docConfig = $this->getDocumentConfig($transactionType);
        $invoice = $this->invoiceModel->getInvoiceWithItems($id);

        if (! is_array($invoice) || $this->resolveTransactionType($invoice) !== $transactionType) {
            return redirect()->to($docConfig['list_url'])->with('error', $docConfig['singular'] . ' not found.');
        }

        $filters = [
            'status'            => $this->request->getGet('status'),
            'customer_id'       => $this->request->getGet('customer_id'),
            'branch'            => $this->request->getGet('branch'),
            'search'            => $this->request->getGet('search'),
            'date_from'         => $this->request->getGet('date_from'),
            'date_to'           => $this->request->getGet('date_to'),
            'sort_by'           => $this->request->getGet('sort_by') ?: 'date',
            'sort_dir'          => strtolower((string) $this->request->getGet('sort_dir')) === 'asc' ? 'asc' : 'desc',
            'transaction_type'  => $transactionType,
        ];
        $activeFilters = array_filter($filters, static function ($value) {
            return $value !== null && $value !== '';
        });
        $invoices = $this->invoiceModel->getInvoiceList($activeFilters);

        $present = false;
        foreach ($invoices as $row) {
            if ((int) ($row['id'] ?? 0) === $id) {
                $present = true;
                break;
            }
        }
        if (! $present) {
            $invoices = array_merge([[
                'id' => $id,
                'transaction_type' => $transactionType,
                'invoice_number' => (string) ($invoice['invoice_number'] ?? ''),
                'invoice_date' => (string) ($invoice['invoice_date'] ?? ''),
                'due_date' => (string) ($invoice['due_date'] ?? ''),
                'customer_name' => (string) ($invoice['customer_name'] ?? ''),
                'status' => (string) ($invoice['status'] ?? 'draft'),
                'total_amount' => (float) ($invoice['total_amount'] ?? 0),
                'balance_due' => (float) ($invoice['balance_due'] ?? 0),
            ]], $invoices);
        }

        $payments = [];
        $workflowEvents = [];
        [$actorId] = $this->resolveWorkflowActor();
        $approvalSettings = $transactionType === 'invoice'
            ? $this->invoiceWorkflowService->getApprovalSettings()
            : ['enabled' => false, 'configured' => false, 'type' => 'simple', 'simple_approver_ids' => [], 'levels' => []];
        $approvalRequired = ((int) ($approvalSettings['enabled'] ?? 0) === 1) && ! empty($approvalSettings['configured']);
        $canCurrentActorApprove = false;
        if ($transactionType === 'invoice') {
            if ($this->db->tableExists('invoice_payments')) {
                $payments = $this->paymentModel->getByInvoiceId($id);
            }
            if ($this->db->tableExists('invoice_workflow_events')) {
                $workflowEvents = $this->workflowEventModel->getByInvoiceId($id);
                $workflowEvents = array_map(static function (array $event): array {
                    $meta = trim((string) ($event['meta_json'] ?? ''));
                    if ($meta !== '') {
                        $decoded = json_decode($meta, true);
                        if (is_array($decoded)) {
                            $event['meta'] = $decoded;
                        }
                    }
                    return $event;
                }, $workflowEvents);
            }

            // Backfill submitted/approved names from workflow history for older rows
            // where denormalized columns are empty.
            $submittedByName = trim((string) ($invoice['submitted_by_name'] ?? ''));
            $approvedByName = trim((string) ($invoice['approved_by_name'] ?? ''));
            if ($submittedByName === '' || $approvedByName === '') {
                foreach ($workflowEvents as $event) {
                    $eventType = strtolower(trim((string) ($event['event_type'] ?? '')));
                    $actorName = trim((string) ($event['acted_by_name'] ?? ''));
                    if ($actorName === '') {
                        continue;
                    }
                    if ($submittedByName === '' && $eventType === 'approval_submitted') {
                        $submittedByName = $actorName;
                    }
                    if ($approvedByName === '' && $eventType === 'approval_approved') {
                        $approvedByName = $actorName;
                    }
                }
                if ($submittedByName !== '') {
                    $invoice['submitted_by_name'] = $submittedByName;
                }
                if ($approvedByName !== '') {
                    $invoice['approved_by_name'] = $approvedByName;
                }
            }
            $canCurrentActorApprove = $this->invoiceWorkflowService->canActorApprove($invoice, $actorId);
        }

        $activeMenu = in_array($transactionType, ['bill', 'vendor_credit'], true) ? 'purchase' : 'invoices';
        $data = [
            'title'             => $docConfig['singular'] . ' #' . ((string) ($invoice['invoice_number'] ?? '')),
            'invoice'           => $invoice,
            'invoices'          => $invoices,
            'filters'           => $filters,
            'selectedInvoiceId' => $id,
            'queryParams'       => $this->request->getGet(),
            'docType'           => $transactionType,
            'docConfig'         => $docConfig,
            'payments'          => $payments,
            'workflowEvents'    => $workflowEvents,
            'pdfPreferences'    => $this->salesDocumentPreferenceModel->getOrCreate(),
            'approvalSettings'  => $approvalSettings,
            'approvalRequired'  => $approvalRequired,
            'currentActorId'    => $actorId,
            'canCurrentActorApprove' => $canCurrentActorApprove,
            'customFieldDefinitions' => $this->getCustomFieldDefinitions(),
            'customFieldValues' => $this->decodeCustomFieldValues((string) ($invoice['custom_fields_json'] ?? '')),
            'active_menu'       => $activeMenu,
        ];

        return view($this->resolveDocumentView($transactionType, 'show'), $data);
    }

    private function downloadDocumentPdf(int $id, string $transactionType)
    {
        $docConfig = $this->getDocumentConfig($transactionType);
        if ($id <= 0) {
            throw new PageNotFoundException($docConfig['singular'] . ' not found.');
        }

        $invoice = $this->invoiceModel->getInvoiceWithItems($id);
        if (! is_array($invoice) || $this->resolveTransactionType($invoice) !== $transactionType) {
            throw new PageNotFoundException($docConfig['singular'] . ' not found.');
        }

        $pdfBody = $this->buildInvoicePdfBinary($invoice, $docConfig);
        $invoiceNumber = trim((string) ($invoice['invoice_number'] ?? ($docConfig['slug'] . '-' . $id)));
        if ($invoiceNumber === '') {
            $invoiceNumber = $docConfig['slug'] . '-' . $id;
        }
        $safeName = preg_replace('/[^A-Za-z0-9\\-]+/', '-', $invoiceNumber) ?? ($docConfig['slug'] . '-' . $id);
        $safeName = trim($safeName, '-');
        if ($safeName === '') {
            $safeName = $docConfig['slug'] . '-' . $id;
        }
        $fileName = $docConfig['slug'] . '-' . $safeName . '.pdf';

        $inline = (string) $this->request->getGet('inline') === '1';
        $disposition = $inline ? 'inline' : 'attachment';

        return $this->response
            ->setHeader('Content-Type', 'application/pdf')
            ->setHeader('Content-Disposition', $disposition . '; filename="' . $fileName . '"')
            ->setHeader('Content-Length', (string) strlen($pdfBody))
            ->setBody($pdfBody);
    }

    private function editDocument(int $id, string $transactionType)
    {
        $docConfig = $this->getDocumentConfig($transactionType);
        $invoicePreferences = $this->salesDocumentPreferenceModel->getOrCreate();
        $approvalSettings = $transactionType === 'invoice'
            ? $this->invoiceWorkflowService->getApprovalSettings()
            : ['enabled' => false, 'configured' => false, 'type' => 'simple', 'simple_approver_ids' => [], 'levels' => []];
        $invoice = $this->invoiceModel->getInvoiceWithItems($id);

        if (! is_array($invoice) || $this->resolveTransactionType($invoice) !== $transactionType) {
            return redirect()->to($docConfig['list_url'])->with('error', $docConfig['singular'] . ' not found.');
        }

        if ((string) ($invoice['status'] ?? '') === 'paid') {
            return redirect()->to(site_url($docConfig['route_base'] . '/' . $id))
                ->with('error', 'Paid documents cannot be edited.');
        }
        if (
            $transactionType === 'invoice'
            && strtolower((string) ($invoice['status'] ?? '')) === 'sent'
            && (int) ($invoicePreferences['allow_edit_sent_invoice'] ?? 1) !== 1
        ) {
            return redirect()->to(site_url($docConfig['route_base'] . '/' . $id))
                ->with('error', 'Editing sent invoices is disabled in Invoice Preferences.');
        }

        $activeMenu = in_array($transactionType, ['bill', 'vendor_credit'], true) ? 'purchase' : 'invoices';
        $data = [
            'title'          => $docConfig['edit_title_prefix'] . ($invoice['invoice_number'] ?? ''),
            'invoice'        => $invoice,
            'isEdit'         => true,
            'isRecurring'    => false,
            'formAction'     => site_url($docConfig['route_base'] . '/' . $id),
            'items'          => $invoice['items'] ?? [],
            'customers'      => in_array($transactionType, ['bill', 'vendor_credit'], true) ? $this->getVendors() : $this->getCustomers(),
            'salespersons'   => $this->getSalespersons(),
            'taxes'          => $this->getTaxes(),
            'inventoryItems' => $this->getInventoryItems(),
            'branches'       => $this->getBranches(),
            'paymentTerms'   => $this->getPaymentTerms(),
            'docType'        => $transactionType,
            'docConfig'      => $docConfig,
            'invoicePreferences' => $invoicePreferences,
            'approvalSettings' => $approvalSettings,
            'customFieldDefinitions' => $this->getCustomFieldDefinitions(),
            'customFieldValues' => $this->decodeCustomFieldValues((string) ($invoice['custom_fields_json'] ?? '')),
            'active_menu'    => $activeMenu,
        ];

        return view($this->resolveDocumentView($transactionType, 'form'), $data);
    }

    private function updateDocument(int $id, string $transactionType)
    {
        $docConfig = $this->getDocumentConfig($transactionType);
        $invoice = $this->invoiceModel->find($id);
        $invoicePreferences = $this->salesDocumentPreferenceModel->getOrCreate();
        if (! is_array($invoice) || $this->resolveTransactionType($invoice) !== $transactionType) {
            return redirect()->to($docConfig['list_url'])->with('error', $docConfig['singular'] . ' not found.');
        }
        if (
            $transactionType === 'invoice'
            && strtolower((string) ($invoice['status'] ?? '')) === 'sent'
            && (int) ($invoicePreferences['allow_edit_sent_invoice'] ?? 1) !== 1
        ) {
            return redirect()->to(site_url($docConfig['route_base'] . '/' . $id))
                ->with('error', 'Editing sent invoices is disabled in Invoice Preferences.');
        }

        $post = $this->request->getPost();
        $items = $this->extractItems($post);
        $requestedAction = strtolower(trim((string) ($post['action'] ?? 'draft')));
        if (! in_array($requestedAction, ['draft', 'send', 'submit'], true)) {
            $requestedAction = 'draft';
        }
        $approvalSettings = $transactionType === 'invoice'
            ? $this->invoiceWorkflowService->getApprovalSettings()
            : ['enabled' => false, 'configured' => false, 'type' => 'simple', 'simple_approver_ids' => [], 'levels' => []];
        $approvalRequired = ((int) ($approvalSettings['enabled'] ?? 0) === 1) && ! empty($approvalSettings['configured']);
        $shouldSubmitForApproval = $transactionType === 'invoice'
            && $approvalRequired
            && $requestedAction === 'submit';
        $shouldMarkSent = in_array($requestedAction, ['send', 'submit'], true) && ! $shouldSubmitForApproval;
        $openStatusForAction = in_array($transactionType, ['credit_note', 'vendor_credit', 'bill'], true) ? 'open' : 'sent';
        $post['transaction_type'] = $transactionType;
        $post['status'] = $shouldMarkSent ? $openStatusForAction : (string) ($invoice['status'] ?? 'draft');

        $itemErrors = $this->validateItems($items);
        if ($itemErrors !== []) {
            return redirect()->back()->withInput()->with('errors', $itemErrors);
        }

        $rules = $this->invoiceModel->getValidationRules();
        $rules['invoice_number'] = "required|max_length[50]|is_unique[invoices.invoice_number,id,{$id}]";
        $validation = \Config\Services::validation();
        $validation->setRules($rules);
        if (! $validation->run($post)) {
            return redirect()->back()->withInput()->with('errors', $validation->getErrors());
        }

        $dueDate = null;
        if ($docConfig['show_terms_due']) {
            $computedDueDate = $this->computeDueDate((string) ($post['invoice_date'] ?? ''), (string) ($post['payment_terms'] ?? ''));
            $dueDateInput = trim((string) ($post['due_date'] ?? ''));
            $dueDate = $dueDateInput !== '' ? $dueDateInput : $computedDueDate;
        }

        $roundOffMode = in_array((string) ($post['round_off_mode'] ?? 'none'), ['none', 'nearest_whole'], true)
            ? (string) $post['round_off_mode']
            : 'none';
        $roundOffAmount = is_numeric((string) ($post['round_off_amount'] ?? '0'))
            ? (float) $post['round_off_amount']
            : 0;

        $invoiceData = [
            'transaction_type'    => $transactionType,
            'invoice_number'      => $post['invoice_number'],
            'order_number'        => $docConfig['show_order_number'] ? (trim((string) ($post['order_number'] ?? '')) ?: null) : null,
            'reference_number'    => $docConfig['show_reference'] ? (trim((string) ($post['reference_number'] ?? '')) ?: null) : null,
            'reason'              => $docConfig['show_reason'] ? (trim((string) ($post['reason'] ?? '')) ?: null) : null,
            'customer_id'         => $post['customer_id'] ?? null,
            'customer_name'       => trim((string) ($post['customer_name'] ?? '')),
            'branch'              => trim((string) ($post['branch'] ?? 'Head Office')) ?: 'Head Office',
            'salesperson_id'      => $post['salesperson_id'] ?? null,
            'salesperson_name'    => trim((string) ($post['salesperson_name'] ?? '')) ?: null,
            'invoice_date'        => $post['invoice_date'] ?? date('Y-m-d'),
            'due_date'            => $dueDate,
            'payment_terms'       => $docConfig['show_terms_due'] ? (trim((string) ($post['payment_terms'] ?? '')) ?: null) : null,
            'accounts_receivable' => trim((string) ($post['accounts_receivable'] ?? '')) ?: null,
            'subject'             => trim((string) ($post['subject'] ?? '')) ?: null,
            'discount_type'       => $post['discount_type'] ?? 'percentage',
            'discount_value'      => $post['discount_value'] ?? 0,
            'tds_tcs'             => $post['tds_tcs'] ?? 'none',
            'tds_tcs_label'       => $post['tds_tcs_label'] ?? null,
            'tds_tcs_amount'      => $post['tds_tcs_amount'] ?? 0,
            'adjustment_label'    => $post['adjustment_label'] ?? null,
            'adjustment_amount'   => $post['adjustment_amount'] ?? 0,
            'round_off_mode'      => $roundOffMode,
            'round_off_amount'    => $roundOffAmount,
            'status'              => $post['status'],
            'customer_notes'      => $post['customer_notes'] ?? null,
            'terms_conditions'    => $post['terms_conditions'] ?? null,
        ];
        $invoiceData = $this->filterTableData('invoices', $invoiceData);

        $this->invoiceModel->update($id, $invoiceData);
        $this->itemModel->syncItems($id, $items);
        $this->invoiceModel->recalcTotals($id);

        if ($shouldSubmitForApproval) {
            [$actorId, $actorName] = $this->resolveWorkflowActor();
            try {
                $this->invoiceWorkflowService->submitForApproval($id, $actorId, $actorName);
                return redirect()->to($docConfig['list_url'])
                    ->with('success', $docConfig['singular'] . ' updated and submitted for approval.');
            } catch (\Throwable $e) {
                return redirect()->back()
                    ->withInput()
                    ->with('error', $docConfig['singular'] . ' updated, but submit failed: ' . $e->getMessage());
            }
        }

        return redirect()->to($docConfig['list_url'])
            ->with('success', $docConfig['singular'] . ' updated successfully.');
    }

    private function deleteDocument(int $id, string $transactionType)
    {
        $docConfig = $this->getDocumentConfig($transactionType);
        $invoice = $this->invoiceModel->find($id);
        if (! is_array($invoice) || $this->resolveTransactionType($invoice) !== $transactionType) {
            return redirect()->to($docConfig['list_url'])->with('error', $docConfig['singular'] . ' not found.');
        }

        $this->invoiceModel->delete($id);
        return redirect()->to($docConfig['list_url'])
            ->with('success', $docConfig['singular'] . ' deleted successfully.');
    }

    private function indexRecurringTemplates(string $docType)
    {
        $docType = strtolower(trim($docType));
        if (! in_array($docType, ['recurring', 'recurring_bill'], true)) {
            $docType = 'recurring';
        }
        $docConfig = $this->getDocumentConfig($docType);
        $transactionType = $docType === 'recurring_bill' ? 'bill' : 'invoice';

        $filters = [
            'status'   => $this->request->getGet('status'),
            'branch'   => $this->request->getGet('branch'),
            'search'   => $this->request->getGet('search'),
            'sort_by'  => $this->request->getGet('sort_by') ?: 'next_invoice_date',
            'sort_dir' => strtolower((string) $this->request->getGet('sort_dir')) === 'asc' ? 'asc' : 'desc',
            'transaction_type' => $transactionType,
        ];

        $templates = $this->getRecurringTemplateList($filters, $transactionType);
        $selectedInvoiceId = (int) $this->request->getGet('selected_id');
        $selectedInvoice = null;
        if ($selectedInvoiceId > 0) {
            foreach ($templates as $templateRow) {
                if ((int) ($templateRow['id'] ?? 0) === $selectedInvoiceId) {
                    $selectedInvoice = $templateRow;
                    break;
                }
            }
            if (! is_array($selectedInvoice)) {
                $selectedInvoice = $this->getRecurringTemplateById($selectedInvoiceId);
            }
        }

        $data = [
            'title'             => (string) ($docConfig['status_all_label'] ?? 'Active Recurring Invoices'),
            'summary'           => $this->buildRecurringSummary($templates),
            'invoices'          => $templates,
            'filters'           => $filters,
            'selectedInvoiceId' => $selectedInvoiceId,
            'selectedInvoice'   => $selectedInvoice,
            'queryParams'       => $this->request->getGet(),
            'branches'          => $this->getBranches(),
            'docType'           => $docType,
            'docConfig'         => $docConfig,
            'pdfPreferences'    => $this->salesDocumentPreferenceModel->getOrCreate(),
            'active_menu'       => $transactionType === 'bill' ? 'purchase' : 'invoices',
        ];

        return view($this->resolveDocumentView($docType, 'index'), $data);
    }

    private function showRecurringTemplate(int $id, string $docType)
    {
        $docType = strtolower(trim($docType));
        if (! in_array($docType, ['recurring', 'recurring_bill'], true)) {
            $docType = 'recurring';
        }
        $docConfig = $this->getDocumentConfig($docType);
        $transactionType = $docType === 'recurring_bill' ? 'bill' : 'invoice';
        $template = $this->getRecurringTemplateById($id, $transactionType);
        if (! is_array($template)) {
            return redirect()->to($docConfig['list_url'])->with('error', $docConfig['singular'] . ' not found.');
        }

        $filters = [
            'status'   => $this->request->getGet('status'),
            'branch'   => $this->request->getGet('branch'),
            'search'   => $this->request->getGet('search'),
            'sort_by'  => $this->request->getGet('sort_by') ?: 'next_invoice_date',
            'sort_dir' => strtolower((string) $this->request->getGet('sort_dir')) === 'asc' ? 'asc' : 'desc',
            'transaction_type' => $transactionType,
        ];
        $templates = $this->getRecurringTemplateList($filters, $transactionType);

        $present = false;
        foreach ($templates as $row) {
            if ((int) ($row['id'] ?? 0) === $id) {
                $present = true;
                break;
            }
        }
        if (! $present) {
            array_unshift($templates, $template);
        }

        return view($this->resolveDocumentView($docType, 'show'), [
            'title'             => $docConfig['singular'] . ' #' . ((string) ($template['invoice_number'] ?? ('TEMPLATE-' . $id))),
            'invoice'           => $template,
            'invoices'          => $templates,
            'filters'           => $filters,
            'selectedInvoiceId' => $id,
            'queryParams'       => $this->request->getGet(),
            'docType'           => $docType,
            'docConfig'         => $docConfig,
            'pdfPreferences'    => $this->salesDocumentPreferenceModel->getOrCreate(),
            'customFieldDefinitions' => $this->getCustomFieldDefinitions(),
            'customFieldValues' => $this->decodeCustomFieldValues((string) ($template['custom_fields_json'] ?? '')),
            'active_menu'       => $transactionType === 'bill' ? 'purchase' : 'invoices',
        ]);
    }

    private function downloadRecurringTemplatePdf(int $id, string $docType)
    {
        $docType = strtolower(trim($docType));
        if (! in_array($docType, ['recurring', 'recurring_bill'], true)) {
            $docType = 'recurring';
        }
        $docConfig = $this->getDocumentConfig($docType);
        $transactionType = $docType === 'recurring_bill' ? 'bill' : 'invoice';
        $template = $this->getRecurringTemplateById($id, $transactionType);
        if (! is_array($template)) {
            throw new PageNotFoundException($docConfig['singular'] . ' not found.');
        }

        $pdfBody = $this->buildInvoicePdfBinary($template, $docConfig);
        $profileName = trim((string) ($template['profile_name'] ?? $template['invoice_number'] ?? ('template-' . $id)));
        $safeName = preg_replace('/[^A-Za-z0-9\\-]+/', '-', $profileName) ?? ('template-' . $id);
        $safeName = trim($safeName, '-');
        if ($safeName === '') {
            $safeName = 'template-' . $id;
        }
        $fileName = $docConfig['slug'] . '-' . $safeName . '.pdf';

        $inline = (string) $this->request->getGet('inline') === '1';
        $disposition = $inline ? 'inline' : 'attachment';

        return $this->response
            ->setHeader('Content-Type', 'application/pdf')
            ->setHeader('Content-Disposition', $disposition . '; filename="' . $fileName . '"')
            ->setHeader('Content-Length', (string) strlen($pdfBody))
            ->setBody($pdfBody);
    }

    private function deleteRecurringTemplate(int $id, string $docType)
    {
        $docType = strtolower(trim($docType));
        if (! in_array($docType, ['recurring', 'recurring_bill'], true)) {
            $docType = 'recurring';
        }
        $docConfig = $this->getDocumentConfig($docType);
        $transactionType = $docType === 'recurring_bill' ? 'bill' : 'invoice';

        $template = $this->getRecurringTemplateById($id, $transactionType);
        if (! is_array($template)) {
            return redirect()->to(site_url($docConfig['route_base']))
                ->with('error', $docConfig['singular'] . ' not found.');
        }

        $this->recurringTemplateModel->delete($id);

        return redirect()->to(site_url($docConfig['route_base']))
            ->with('success', $docConfig['singular'] . ' deleted successfully.');
    }

    /**
     * @param array<string, mixed> $filters
     * @return array<int, array<string, mixed>>
     */
    private function getRecurringTemplateList(array $filters, ?string $transactionType = null): array
    {
        if (! $this->db->tableExists('recurring_invoice_templates')) {
            return [];
        }

        $builder = $this->recurringTemplateModel->builder()
            ->select('*')
            ->where('deleted_at', null);

        $transactionType = strtolower(trim((string) ($transactionType ?? ($filters['transaction_type'] ?? ''))));
        if ($transactionType !== '' && $this->db->fieldExists('transaction_type', 'recurring_invoice_templates')) {
            $builder->where('transaction_type', $transactionType);
        }

        $status = strtolower(trim((string) ($filters['status'] ?? '')));
        if ($status !== '') {
            if ($status === 'stopped') {
                $status = 'paused';
            }
            if ($status === 'expired') {
                $status = 'completed';
            }
            if (in_array($status, ['active', 'paused', 'completed', 'cancelled'], true)) {
                $builder->where('status', $status);
            }
        }

        $branch = trim((string) ($filters['branch'] ?? ''));
        if ($branch !== '') {
            $builder->where('branch', $branch);
        }

        $search = trim((string) ($filters['search'] ?? ''));
        if ($search !== '') {
            $builder->groupStart()
                ->like('profile_name', $search)
                ->orLike('customer_name', $search)
                ->orLike('order_number', $search)
                ->groupEnd();
        }

        $sortBy = strtolower(trim((string) ($filters['sort_by'] ?? 'next_invoice_date')));
        $sortDir = strtolower(trim((string) ($filters['sort_dir'] ?? 'desc'))) === 'asc' ? 'ASC' : 'DESC';
        $sortMap = [
            'created_time'       => 'created_at',
            'last_modified_time' => 'updated_at',
            'date'               => 'start_on',
            'customer_name'      => 'customer_name',
            'profile_name'       => 'profile_name',
            'last_invoice_date'  => 'last_run_at',
            'next_invoice_date'  => 'next_run_at',
            'amount'             => 'id',
        ];
        foreach ($sortMap as $key => $column) {
            if ($column !== 'id' && ! $this->db->fieldExists($column, 'recurring_invoice_templates')) {
                unset($sortMap[$key]);
            }
        }
        $sortColumn = $sortMap[$sortBy] ?? ($this->db->fieldExists('next_run_at', 'recurring_invoice_templates') ? 'next_run_at' : 'id');

        $builder->orderBy($sortColumn, $sortDir)->orderBy('id', 'DESC');
        $rows = $builder->get()->getResultArray();

        return array_map(fn(array $row): array => $this->mapRecurringTemplateForView($row), $rows);
    }

    /**
     * @return array<string, mixed>|null
     */
    private function getRecurringTemplateById(int $id, ?string $transactionType = null): ?array
    {
        if ($id <= 0) {
            return null;
        }
        if (! $this->db->tableExists('recurring_invoice_templates')) {
            return null;
        }

        $builder = $this->recurringTemplateModel->builder()
            ->where('id', $id)
            ->where('deleted_at', null)
            ->limit(1);
        $transactionType = strtolower(trim((string) ($transactionType ?? '')));
        if ($transactionType !== '' && $this->db->fieldExists('transaction_type', 'recurring_invoice_templates')) {
            $builder->where('transaction_type', $transactionType);
        }
        $row = $builder->get()->getRowArray();

        if (! is_array($row)) {
            return null;
        }

        return $this->mapRecurringTemplateForView($row);
    }

    /**
     * @param array<string, mixed> $template
     * @return array<string, mixed>
     */
    private function mapRecurringTemplateForView(array $template): array
    {
        $items = $this->decodeRecurringItems($template);
        $totals = $this->calculateRecurringTemplateTotals($template, $items);

        $transactionType = strtolower(trim((string) ($template['transaction_type'] ?? 'invoice')));
        if (! in_array($transactionType, ['invoice', 'bill'], true)) {
            $transactionType = 'invoice';
        }

        $status = strtolower(trim((string) ($template['status'] ?? 'active')));
        if ($status === 'stopped') {
            $status = 'paused';
        } elseif ($status === 'expired') {
            $status = 'completed';
        }
        if (! in_array($status, ['active', 'paused', 'completed', 'cancelled'], true)) {
            $status = 'active';
        }

        $nextRunAt = trim((string) ($template['next_run_at'] ?? ''));
        $lastRunAt = trim((string) ($template['last_run_at'] ?? ''));
        $nextInvoiceDate = $nextRunAt !== '' ? substr($nextRunAt, 0, 10) : '';
        $lastInvoiceDate = $lastRunAt !== '' ? substr($lastRunAt, 0, 10) : '';

        $lastInvoiceId = (int) ($template['last_invoice_id'] ?? 0);
        if ($lastInvoiceDate === '' && $lastInvoiceId > 0 && $this->db->tableExists('invoices')) {
            $invoiceRow = $this->db->table('invoices')
                ->select('invoice_date')
                ->where('id', $lastInvoiceId)
                ->limit(1)
                ->get()
                ->getRowArray();
            if (is_array($invoiceRow) && trim((string) ($invoiceRow['invoice_date'] ?? '')) !== '') {
                $lastInvoiceDate = substr((string) $invoiceRow['invoice_date'], 0, 10);
            }
        }

        $profileName = trim((string) ($template['profile_name'] ?? ''));
        if ($profileName === '') {
            $profileName = 'Template #' . (int) ($template['id'] ?? 0);
        }

        return [
            'id'                 => (int) ($template['id'] ?? 0),
            'transaction_type'   => $transactionType,
            'invoice_number'     => $profileName,
            'profile_name'       => $profileName,
            'customer_id'        => isset($template['customer_id']) ? (int) $template['customer_id'] : null,
            'customer_name'      => trim((string) ($template['customer_name'] ?? '')),
            'order_number'       => trim((string) ($template['order_number'] ?? '')),
            'reference_number'   => null,
            'reason'             => null,
            'branch'             => trim((string) ($template['branch'] ?? 'Head Office')) ?: 'Head Office',
            'salesperson_name'   => trim((string) ($template['salesperson_name'] ?? '')),
            'invoice_date'       => trim((string) ($template['start_on'] ?? '')),
            'due_date'           => $nextInvoiceDate,
            'last_invoice_date'  => $lastInvoiceDate,
            'next_invoice_date'  => $nextInvoiceDate,
            'payment_terms'      => trim((string) ($template['payment_terms'] ?? '')),
            'accounts_receivable'=> trim((string) ($template['accounts_receivable'] ?? '')),
            'subject'            => trim((string) ($template['subject'] ?? '')),
            'status'             => $status,
            'frequency'          => $this->formatRecurringFrequencyLabel(
                (int) ($template['schedule_interval'] ?? 1),
                (string) ($template['schedule_unit'] ?? 'month')
            ),
            'schedule_interval'  => (int) ($template['schedule_interval'] ?? 1),
            'schedule_unit'      => (string) ($template['schedule_unit'] ?? 'month'),
            'start_on'           => trim((string) ($template['start_on'] ?? '')),
            'end_on'             => trim((string) ($template['end_on'] ?? '')),
            'never_expires'      => (int) ($template['never_expires'] ?? 0),
            'next_run_at'        => $nextRunAt,
            'last_run_at'        => $lastRunAt,
            'last_invoice_id'    => isset($template['last_invoice_id']) ? (int) $template['last_invoice_id'] : null,
            'sub_total'          => $totals['sub_total'],
            'discount_type'      => (string) ($template['discount_type'] ?? 'percentage'),
            'discount_value'     => (float) ($template['discount_value'] ?? 0),
            'discount_amount'    => $totals['discount_amount'],
            'tds_tcs'            => (string) ($template['tds_tcs'] ?? 'none'),
            'tds_tcs_label'      => trim((string) ($template['tds_tcs_label'] ?? '')),
            'tds_tcs_amount'     => $totals['tds_tcs_amount'],
            'adjustment_label'   => trim((string) ($template['adjustment_label'] ?? '')),
            'adjustment_amount'  => $totals['adjustment_amount'],
            'round_off_mode'     => (string) ($template['round_off_mode'] ?? 'none'),
            'round_off_amount'   => $totals['round_off_amount'],
            'total_amount'       => $totals['total_amount'],
            'balance_due'        => $totals['total_amount'],
            'customer_notes'     => trim((string) ($template['customer_notes'] ?? '')),
            'terms_conditions'   => trim((string) ($template['terms_conditions'] ?? '')),
            'items'              => $items,
        ];
    }

    /**
     * @param array<string, mixed> $template
     * @return array<int, array<string, mixed>>
     */
    private function decodeRecurringItems(array $template): array
    {
        $raw = $template['line_items'] ?? [];
        if (is_string($raw)) {
            $decoded = json_decode($raw, true);
            $raw = is_array($decoded) ? $decoded : [];
        }
        if (! is_array($raw)) {
            return [];
        }

        $items = [];
        foreach ($raw as $index => $row) {
            if (! is_array($row)) {
                continue;
            }

            $itemName = trim((string) ($row['item_name'] ?? $row['name'] ?? $row['item'] ?? $row['description'] ?? 'Item'));
            if ($itemName === '') {
                $itemName = 'Item';
            }

            $quantity = is_numeric((string) ($row['quantity'] ?? '')) ? (float) $row['quantity'] : 1.0;
            $rate = is_numeric((string) ($row['rate'] ?? '')) ? (float) $row['rate'] : 0.0;
            $taxPercent = is_numeric((string) ($row['tax_percent'] ?? $row['tax_rate'] ?? '')) ? (float) ($row['tax_percent'] ?? $row['tax_rate']) : 0.0;
            $amount = is_numeric((string) ($row['amount'] ?? '')) ? (float) $row['amount'] : ($quantity * $rate);

            $items[] = [
                'item_id'      => isset($row['item_id']) && is_numeric((string) $row['item_id']) ? (int) $row['item_id'] : null,
                'item_name'    => $itemName,
                'description'  => trim((string) ($row['description'] ?? '')),
                'quantity'     => $quantity,
                'rate'         => $rate,
                'tax_percent'  => $taxPercent,
                'amount'       => $amount,
                'sort_order'   => $index + 1,
            ];
        }

        return $items;
    }

    /**
     * @param array<string, mixed> $template
     * @param array<int, array<string, mixed>> $items
     * @return array<string, float>
     */
    private function calculateRecurringTemplateTotals(array $template, array $items): array
    {
        $subTotal = 0.0;
        foreach ($items as $item) {
            $subTotal += (float) ($item['amount'] ?? 0);
        }

        $discountType = strtolower(trim((string) ($template['discount_type'] ?? 'percentage')));
        $discountValue = is_numeric((string) ($template['discount_value'] ?? '0')) ? (float) $template['discount_value'] : 0.0;
        $discountAmount = $discountType === 'amount'
            ? $discountValue
            : round($subTotal * $discountValue / 100, 2);
        if ($discountAmount > $subTotal) {
            $discountAmount = $subTotal;
        }

        $tdsAmount = is_numeric((string) ($template['tds_tcs_amount'] ?? '0')) ? (float) $template['tds_tcs_amount'] : 0.0;
        $adjustmentAmount = is_numeric((string) ($template['adjustment_amount'] ?? '0')) ? (float) $template['adjustment_amount'] : 0.0;
        $baseTotal = $subTotal - $discountAmount - $tdsAmount + $adjustmentAmount;

        $roundOffMode = strtolower(trim((string) ($template['round_off_mode'] ?? 'none')));
        $roundOffInput = is_numeric((string) ($template['round_off_amount'] ?? '0')) ? (float) $template['round_off_amount'] : 0.0;
        $roundOffAmount = 0.0;
        $total = $baseTotal;

        if ($roundOffMode === 'nearest_whole') {
            $rounded = (float) round($baseTotal);
            $roundOffAmount = round($rounded - $baseTotal, 2);
            $total = $rounded;
        } elseif (abs($roundOffInput) > 0) {
            $roundOffAmount = $roundOffInput;
            $total = $baseTotal + $roundOffAmount;
        }

        return [
            'sub_total'         => round($subTotal, 2),
            'discount_amount'   => round($discountAmount, 2),
            'tds_tcs_amount'    => round($tdsAmount, 2),
            'adjustment_amount' => round($adjustmentAmount, 2),
            'round_off_amount'  => round($roundOffAmount, 2),
            'total_amount'      => round($total, 2),
        ];
    }

    private function formatRecurringFrequencyLabel(int $interval, string $unit): string
    {
        $interval = max(1, $interval);
        $unit = strtolower(trim($unit));
        if (! in_array($unit, ['day', 'week', 'month', 'year'], true)) {
            $unit = 'month';
        }

        if ($interval === 1) {
            return match ($unit) {
                'day' => 'Daily',
                'week' => 'Weekly',
                'month' => 'Monthly',
                'year' => 'Yearly',
                default => 'Monthly',
            };
        }

        return 'Every ' . $interval . ' ' . ucfirst($unit) . ($interval > 1 ? 's' : '');
    }

    /**
     * @param array<int, array<string, mixed>> $rows
     * @return array<string, float|int>
     */
    private function buildRecurringSummary(array $rows): array
    {
        $today = date('Y-m-d');
        $limitDate = date('Y-m-d', strtotime('+30 days'));

        $totalOutstanding = 0.0;
        $dueToday = 0.0;
        $dueWithin30 = 0.0;
        $overdue = 0.0;

        foreach ($rows as $row) {
            $status = strtolower(trim((string) ($row['status'] ?? 'active')));
            $amount = (float) ($row['total_amount'] ?? 0);
            $nextDate = trim((string) ($row['next_invoice_date'] ?? $row['due_date'] ?? ''));

            if ($status === 'active') {
                $totalOutstanding += $amount;
            }

            if ($nextDate === '' || strtotime($nextDate) === false) {
                continue;
            }

            if ($nextDate === $today) {
                $dueToday += $amount;
                continue;
            }
            if ($nextDate < $today && $status === 'active') {
                $overdue += $amount;
                continue;
            }
            if ($nextDate > $today && $nextDate <= $limitDate && $status === 'active') {
                $dueWithin30 += $amount;
            }
        }

        return [
            'total_outstanding' => round($totalOutstanding, 2),
            'due_today'         => round($dueToday, 2),
            'due_within_30'     => round($dueWithin30, 2),
            'overdue'           => round($overdue, 2),
            'avg_days_paid'     => 0,
        ];
    }

    private function resolveTransactionType(array $row): string
    {
        $type = strtolower(trim((string) ($row['transaction_type'] ?? 'invoice')));
        return in_array($type, ['invoice', 'credit_note', 'debit_note', 'bill', 'vendor_credit'], true) ? $type : 'invoice';
    }

    private function resolveDocumentView(string $transactionType, string $view): string
    {
        $transactionType = strtolower(trim($transactionType));
        if (in_array($transactionType, ['bill', 'recurring_bill'], true)) {
            return 'purchase/bills/' . $view;
        }
        if ($transactionType === 'vendor_credit') {
            return 'purchase/vendor-credits/' . $view;
        }
        return 'sales/invoices/' . $view;
    }

    /**
     * @return array<string, mixed>
     */
    private function getDocumentConfig(string $transactionType): array
    {
        $transactionType = strtolower(trim($transactionType));
        $map = [
            'invoice' => [
                'type' => 'invoice',
                'slug' => 'invoice',
                'route_base' => 'sales/invoices',
                'list_url' => '/sales/invoices',
                'singular' => 'Invoice',
                'plural' => 'Invoices',
                'new_title' => 'New Invoice',
                'edit_title_prefix' => 'Edit Invoice #',
                'number_label' => 'Invoice#',
                'date_label' => 'Invoice Date',
                'show_reason' => false,
                'show_reference' => false,
                'show_order_number' => true,
                'show_terms_due' => true,
                'show_accounts_receivable' => true,
                'subject_entity' => 'invoice',
                'customer_notes_hint' => 'Will be displayed on the invoice',
                'attachment_label' => 'Attach File(s) to Invoice',
                'send_button_label' => 'Save and Send',
                'allow_make_recurring' => true,
                'status_all_label' => 'All Invoices',
                'party_label' => 'Customer',
                'party_label_plural' => 'Customers',
                'party_picker_placeholder' => 'Select or add a customer',
                'notes_label' => 'Customer Notes',
            ],
            'bill' => [
                'type' => 'bill',
                'slug' => 'bill',
                'route_base' => 'purchase/bills',
                'list_url' => '/purchase/bills',
                'singular' => 'Bill',
                'plural' => 'Bills',
                'new_title' => 'New Bill',
                'edit_title_prefix' => 'Edit Bill #',
                'number_label' => 'Bill#',
                'date_label' => 'Bill Date',
                'show_reason' => false,
                'show_reference' => false,
                'show_order_number' => true,
                'show_terms_due' => true,
                'show_accounts_receivable' => false,
                'subject_entity' => 'bill',
                'customer_notes_hint' => 'Will be displayed on the bill',
                'attachment_label' => 'Attach File(s) to Bill',
                'send_button_label' => 'Save',
                'allow_make_recurring' => true,
                'status_all_label' => 'All Bills',
                'party_label' => 'Vendor',
                'party_label_plural' => 'Vendors',
                'party_picker_placeholder' => 'Select or add a vendor',
                'notes_label' => 'Notes',
            ],
            'credit_note' => [
                'type' => 'credit_note',
                'slug' => 'credit-note',
                'route_base' => 'sales/credit-notes',
                'list_url' => '/sales/credit-notes',
                'singular' => 'Credit Note',
                'plural' => 'Credit Notes',
                'new_title' => 'New Credit Note',
                'edit_title_prefix' => 'Edit Credit Note #',
                'number_label' => 'Credit Note#',
                'date_label' => 'Credit Note Date',
                'show_reason' => true,
                'show_reference' => true,
                'show_order_number' => false,
                'show_terms_due' => false,
                'show_accounts_receivable' => false,
                'subject_entity' => 'credit note',
                'customer_notes_hint' => 'Will be displayed on the credit note',
                'attachment_label' => 'Attach File(s) to Credit Note',
                'send_button_label' => 'Save as Open',
                'allow_make_recurring' => false,
                'status_all_label' => 'All Credit Notes',
                'party_label' => 'Customer',
                'party_label_plural' => 'Customers',
                'party_picker_placeholder' => 'Select or add a customer',
                'notes_label' => 'Customer Notes',
            ],
            'vendor_credit' => [
                'type' => 'vendor_credit',
                'slug' => 'vendor-credit',
                'route_base' => 'purchase/vendor-credits',
                'list_url' => '/purchase/vendor-credits',
                'singular' => 'Vendor Credit',
                'plural' => 'Vendor Credits',
                'new_title' => 'New Vendor Credit',
                'edit_title_prefix' => 'Edit Vendor Credit #',
                'number_label' => 'Vendor Credit#',
                'date_label' => 'Vendor Credit Date',
                'show_reason' => false,
                'show_reference' => false,
                'show_order_number' => true,
                'show_terms_due' => false,
                'show_accounts_receivable' => false,
                'subject_entity' => 'vendor credit',
                'customer_notes_hint' => 'Will be displayed on the vendor credit',
                'attachment_label' => 'Attach File(s) to Vendor Credits',
                'send_button_label' => 'Save as Open',
                'allow_make_recurring' => false,
                'status_all_label' => 'All Vendor Credits',
                'party_label' => 'Vendor',
                'party_label_plural' => 'Vendors',
                'party_picker_placeholder' => 'Select or add a vendor',
                'notes_label' => 'Notes',
            ],
            'debit_note' => [
                'type' => 'debit_note',
                'slug' => 'debit-note',
                'route_base' => 'sales/debit-notes',
                'list_url' => '/sales/debit-notes',
                'singular' => 'Debit Note',
                'plural' => 'Debit Notes',
                'new_title' => 'New Debit Note',
                'edit_title_prefix' => 'Edit Debit Note #',
                'number_label' => 'Debit Note Number',
                'date_label' => 'Debit Note Date',
                'show_reason' => true,
                'show_reference' => false,
                'show_order_number' => true,
                'show_terms_due' => true,
                'show_accounts_receivable' => false,
                'subject_entity' => 'debit note',
                'customer_notes_hint' => 'Will be displayed on the debit note',
                'attachment_label' => 'Attach File(s) to Debit Note',
                'send_button_label' => 'Save and Send',
                'allow_make_recurring' => false,
                'status_all_label' => 'All Debit Notes',
                'party_label' => 'Customer',
                'party_label_plural' => 'Customers',
                'party_picker_placeholder' => 'Select or add a customer',
                'notes_label' => 'Customer Notes',
            ],
            'recurring' => [
                'type' => 'recurring',
                'slug' => 'recurring-invoice',
                'route_base' => 'sales/invoices/recurring',
                'list_url' => '/sales/invoices/recurring',
                'singular' => 'Recurring Invoice',
                'plural' => 'Recurring Invoices',
                'new_title' => 'New Recurring Invoice',
                'edit_title_prefix' => 'Edit Recurring Invoice #',
                'number_label' => 'Profile Name',
                'date_label' => 'Start Date',
                'due_date_label' => 'Next Invoice Date',
                'show_reason' => false,
                'show_reference' => false,
                'show_order_number' => true,
                'show_terms_due' => true,
                'show_accounts_receivable' => true,
                'subject_entity' => 'recurring invoice',
                'customer_notes_hint' => 'Will be displayed on invoices generated from this recurring profile',
                'attachment_label' => 'Attach File(s) to Recurring Invoice',
                'send_button_label' => 'Save',
                'allow_make_recurring' => false,
                'status_all_label' => 'All Recurring Invoices',
                'party_label' => 'Customer',
                'party_label_plural' => 'Customers',
                'party_picker_placeholder' => 'Select or add a customer',
                'notes_label' => 'Customer Notes',
            ],
            'recurring_bill' => [
                'type' => 'recurring_bill',
                'slug' => 'recurring-bill',
                'route_base' => 'purchase/bills/recurring',
                'list_url' => '/purchase/bills/recurring',
                'singular' => 'Recurring Bill',
                'plural' => 'Recurring Bills',
                'new_title' => 'New Recurring Bill',
                'edit_title_prefix' => 'Edit Recurring Bill #',
                'number_label' => 'Profile Name',
                'date_label' => 'Start Date',
                'due_date_label' => 'Next Bill Date',
                'show_reason' => false,
                'show_reference' => false,
                'show_order_number' => true,
                'show_terms_due' => true,
                'show_accounts_receivable' => false,
                'subject_entity' => 'recurring bill',
                'customer_notes_hint' => 'Will be displayed on bills generated from this recurring profile',
                'attachment_label' => 'Attach File(s) to Recurring Bill',
                'send_button_label' => 'Save',
                'allow_make_recurring' => false,
                'status_all_label' => 'All Recurring Bills',
                'party_label' => 'Vendor',
                'party_label_plural' => 'Vendors',
                'party_picker_placeholder' => 'Select or add a vendor',
                'notes_label' => 'Notes',
            ],
        ];

        return $map[$transactionType] ?? $map['invoice'];
    }

    public function quickCreateCustomer()
    {
        if (! $this->request->isAJAX()) {
            return $this->response->setStatusCode(405)->setJSON([
                'status'   => 'error',
                'message'  => 'Method not allowed.',
                'csrfHash' => csrf_hash(),
            ]);
        }

        $customerType = strtolower(trim((string) $this->request->getPost('customer_type')));
        if (! in_array($customerType, ['business', 'individual'], true)) {
            $customerType = 'business';
        }

        $firstName = trim((string) $this->request->getPost('first_name'));
        $lastName  = trim((string) $this->request->getPost('last_name'));
        $companyName = trim((string) $this->request->getPost('company_name'));
        $displayName = trim((string) $this->request->getPost('display_name'));
        $email = trim((string) $this->request->getPost('email'));
        $workPhone = trim((string) $this->request->getPost('work_phone'));
        $mobile = trim((string) $this->request->getPost('mobile'));
        $language = trim((string) $this->request->getPost('customer_language'));
        $pan = trim((string) $this->request->getPost('pan'));
        $currency = trim((string) $this->request->getPost('currency'));
        $accountReceivable = trim((string) $this->request->getPost('account_receivable'));
        $openingBalance = trim((string) $this->request->getPost('opening_balance'));
        $paymentTerms = trim((string) $this->request->getPost('payment_terms'));
        $priceList = trim((string) $this->request->getPost('price_list'));
        $enablePortal = $this->request->getPost('enable_portal') ? 1 : 0;
        $billingAddressRaw = trim((string) $this->request->getPost('billing_address'));
        $shippingAddressRaw = trim((string) $this->request->getPost('shipping_address'));
        $websiteUrl = trim((string) $this->request->getPost('website_url'));
        $department = trim((string) $this->request->getPost('department'));
        $designation = trim((string) $this->request->getPost('designation'));
        $xHandle = trim((string) $this->request->getPost('x_handle'));
        $skype = trim((string) $this->request->getPost('skype'));
        $facebookUrl = trim((string) $this->request->getPost('facebook_url'));
        $customerOwner = trim((string) $this->request->getPost('customer_owner'));
        $billingAddressData = [
            'attention' => trim((string) $this->request->getPost('billing_attention')),
            'country' => trim((string) $this->request->getPost('billing_country')),
            'street1' => trim((string) $this->request->getPost('billing_street1')),
            'street2' => trim((string) $this->request->getPost('billing_street2')),
            'city' => trim((string) $this->request->getPost('billing_city')),
            'state' => trim((string) $this->request->getPost('billing_state')),
            'pin_code' => trim((string) $this->request->getPost('billing_pin_code')),
            'phone' => trim((string) $this->request->getPost('billing_phone')),
            'fax_number' => trim((string) $this->request->getPost('billing_fax_number')),
        ];
        $shippingAddressData = [
            'attention' => trim((string) $this->request->getPost('shipping_attention')),
            'country' => trim((string) $this->request->getPost('shipping_country')),
            'street1' => trim((string) $this->request->getPost('shipping_street1')),
            'street2' => trim((string) $this->request->getPost('shipping_street2')),
            'city' => trim((string) $this->request->getPost('shipping_city')),
            'state' => trim((string) $this->request->getPost('shipping_state')),
            'pin_code' => trim((string) $this->request->getPost('shipping_pin_code')),
            'phone' => trim((string) $this->request->getPost('shipping_phone')),
            'fax_number' => trim((string) $this->request->getPost('shipping_fax_number')),
        ];
        $remarks = trim((string) $this->request->getPost('remarks'));
        $salutation = trim((string) $this->request->getPost('salutation'));

        $billingAddress = $billingAddressRaw;
        if ($billingAddress === '' && implode('', $billingAddressData) !== '') {
            $billingAddress = (string) json_encode($billingAddressData, JSON_UNESCAPED_UNICODE);
        }
        $shippingAddress = $shippingAddressRaw;
        if ($shippingAddress === '' && implode('', $shippingAddressData) !== '') {
            $shippingAddress = (string) json_encode($shippingAddressData, JSON_UNESCAPED_UNICODE);
        }

        if ($displayName === '') {
            $displayName = trim($companyName !== '' ? $companyName : ($firstName . ' ' . $lastName));
        }
        if ($displayName === '') {
            return $this->response->setStatusCode(422)->setJSON([
                'status'   => 'error',
                'message'  => 'Display Name is required.',
                'errors'   => ['display_name' => 'Display Name is required.'],
                'csrfHash' => csrf_hash(),
            ]);
        }

        if ($email !== '' && ! filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return $this->response->setStatusCode(422)->setJSON([
                'status'   => 'error',
                'message'  => 'Email address format is invalid.',
                'errors'   => ['email' => 'Please enter a valid email address.'],
                'csrfHash' => csrf_hash(),
            ]);
        }

        $this->ensureCustomersTable();
        if (! $this->db->tableExists('customers')) {
            return $this->response->setStatusCode(500)->setJSON([
                'status'   => 'error',
                'message'  => 'Customers table not found. Please run migrations.',
                'csrfHash' => csrf_hash(),
            ]);
        }

        $columns = $this->getCustomerTableColumns();
        $now = date('Y-m-d H:i:s');

        $insertData = [
            'name'               => $displayName,
            'display_name'       => $displayName,
            'customer_type'      => $customerType,
            'salutation'         => $salutation,
            'first_name'         => $firstName,
            'last_name'          => $lastName,
            'company_name'       => $companyName,
            'email'              => $email !== '' ? $email : null,
            'work_phone'         => $workPhone !== '' ? $workPhone : null,
            'mobile'             => $mobile !== '' ? $mobile : null,
            'customer_language'  => $language !== '' ? $language : null,
            'pan'                => $pan !== '' ? $pan : null,
            'currency'           => $currency !== '' ? $currency : null,
            'account_receivable' => $accountReceivable !== '' ? $accountReceivable : null,
            'opening_balance'    => is_numeric($openingBalance) ? (float) $openingBalance : 0,
            'payment_terms'      => $paymentTerms !== '' ? $paymentTerms : null,
            'price_list'         => $priceList !== '' ? $priceList : null,
            'enable_portal'      => $enablePortal,
            'billing_address'    => $billingAddress !== '' ? $billingAddress : null,
            'shipping_address'   => $shippingAddress !== '' ? $shippingAddress : null,
            'billing_attention'  => $billingAddressData['attention'] !== '' ? $billingAddressData['attention'] : null,
            'billing_country'    => $billingAddressData['country'] !== '' ? $billingAddressData['country'] : null,
            'billing_street1'    => $billingAddressData['street1'] !== '' ? $billingAddressData['street1'] : null,
            'billing_street2'    => $billingAddressData['street2'] !== '' ? $billingAddressData['street2'] : null,
            'billing_city'       => $billingAddressData['city'] !== '' ? $billingAddressData['city'] : null,
            'billing_state'      => $billingAddressData['state'] !== '' ? $billingAddressData['state'] : null,
            'billing_pin_code'   => $billingAddressData['pin_code'] !== '' ? $billingAddressData['pin_code'] : null,
            'billing_phone'      => $billingAddressData['phone'] !== '' ? $billingAddressData['phone'] : null,
            'billing_fax_number' => $billingAddressData['fax_number'] !== '' ? $billingAddressData['fax_number'] : null,
            'shipping_attention'  => $shippingAddressData['attention'] !== '' ? $shippingAddressData['attention'] : null,
            'shipping_country'    => $shippingAddressData['country'] !== '' ? $shippingAddressData['country'] : null,
            'shipping_street1'    => $shippingAddressData['street1'] !== '' ? $shippingAddressData['street1'] : null,
            'shipping_street2'    => $shippingAddressData['street2'] !== '' ? $shippingAddressData['street2'] : null,
            'shipping_city'       => $shippingAddressData['city'] !== '' ? $shippingAddressData['city'] : null,
            'shipping_state'      => $shippingAddressData['state'] !== '' ? $shippingAddressData['state'] : null,
            'shipping_pin_code'   => $shippingAddressData['pin_code'] !== '' ? $shippingAddressData['pin_code'] : null,
            'shipping_phone'      => $shippingAddressData['phone'] !== '' ? $shippingAddressData['phone'] : null,
            'shipping_fax_number' => $shippingAddressData['fax_number'] !== '' ? $shippingAddressData['fax_number'] : null,
            'website_url'        => $websiteUrl !== '' ? $websiteUrl : null,
            'department'         => $department !== '' ? $department : null,
            'designation'        => $designation !== '' ? $designation : null,
            'x_handle'           => $xHandle !== '' ? $xHandle : null,
            'skype'              => $skype !== '' ? $skype : null,
            'facebook_url'       => $facebookUrl !== '' ? $facebookUrl : null,
            'customer_owner'     => $customerOwner !== '' ? $customerOwner : null,
            'remarks'            => $remarks !== '' ? $remarks : null,
            'created_at'         => $now,
            'updated_at'         => $now,
        ];

        $finalData = [];
        foreach ($insertData as $key => $value) {
            if (isset($columns[$key])) {
                $finalData[$key] = $value;
            }
        }

        if (! isset($finalData['name']) && isset($columns['display_name'])) {
            $finalData['display_name'] = $displayName;
        }
        if (! isset($finalData['display_name']) && isset($columns['name'])) {
            $finalData['name'] = $displayName;
        }

        if ($finalData === []) {
            return $this->response->setStatusCode(500)->setJSON([
                'status'   => 'error',
                'message'  => 'Customers table schema is not compatible.',
                'csrfHash' => csrf_hash(),
            ]);
        }

        $builder = $this->db->table('customers');
        $saved = $builder->insert($finalData);
        if (! $saved) {
            return $this->response->setStatusCode(500)->setJSON([
                'status'   => 'error',
                'message'  => 'Failed to create customer.',
                'csrfHash' => csrf_hash(),
            ]);
        }

        $newId = (int) $this->db->insertID();
        if ($newId <= 0) {
            $newId = (int) ($builder->select('id')->where(isset($columns['name']) ? 'name' : 'display_name', $displayName)->orderBy('id', 'DESC')->get()->getRowArray()['id'] ?? 0);
        }

        return $this->response->setJSON([
            'status'   => 'ok',
            'message'  => 'Customer created successfully.',
            'customer' => [
                'id'   => $newId,
                'name' => $displayName,
            ],
            'csrfHash' => csrf_hash(),
        ]);
    }

    public function quickCreateItem()
    {
        if (! $this->request->isAJAX()) {
            return $this->response->setStatusCode(405)->setJSON([
                'status'   => 'error',
                'message'  => 'Method not allowed.',
                'csrfHash' => csrf_hash(),
            ]);
        }

        if (! $this->db->tableExists('items')) {
            return $this->response->setStatusCode(500)->setJSON([
                'status'   => 'error',
                'message'  => 'Items table not found.',
                'csrfHash' => csrf_hash(),
            ]);
        }

        $name = trim((string) $this->request->getPost('name'));
        if ($name === '') {
            return $this->response->setStatusCode(422)->setJSON([
                'status'   => 'error',
                'message'  => 'Item name is required.',
                'csrfHash' => csrf_hash(),
            ]);
        }

        $sku = trim((string) $this->request->getPost('sku'));
        $unit = trim((string) $this->request->getPost('unit'));
        $salesRate = (float) $this->request->getPost('sales_rate');
        $taxRate = (float) $this->request->getPost('tax_rate_intra');
        $now = date('Y-m-d H:i:s');

        $columns = [];
        foreach ($this->db->getFieldData('items') as $field) {
            $columns[(string) $field->name] = true;
        }

        $data = [
            'name' => $name,
            'sku' => $sku !== '' ? $sku : null,
            'type' => 'goods',
            'is_active' => 1,
            'unit' => $unit !== '' ? $unit : null,
            'is_taxable' => 1,
            'tax_preference' => 'taxable',
            'sales_enabled' => 1,
            'sales_rate' => $salesRate >= 0 ? $salesRate : 0,
            'tax_rate_intra' => $taxRate >= 0 ? $taxRate : 0,
            'tax_rate_inter' => $taxRate >= 0 ? $taxRate : 0,
            'sales_account' => 'sales',
            'purchase_enabled' => 1,
            'purchase_rate' => $salesRate >= 0 ? $salesRate : 0,
            'purchase_account' => 'cogs',
            'track_inventory' => 0,
            'inventory_account' => 'inventory_asset',
            'opening_stock' => 0,
            'opening_stock_rate' => 0,
            'created_at' => $now,
            'updated_at' => $now,
        ];

        $insert = [];
        foreach ($data as $key => $value) {
            if (isset($columns[$key])) {
                $insert[$key] = $value;
            }
        }

        if (! isset($insert['name'])) {
            return $this->response->setStatusCode(500)->setJSON([
                'status'   => 'error',
                'message'  => 'Items schema is not compatible.',
                'csrfHash' => csrf_hash(),
            ]);
        }

        $builder = $this->db->table('items');
        if (! $builder->insert($insert)) {
            return $this->response->setStatusCode(500)->setJSON([
                'status'   => 'error',
                'message'  => 'Failed to create item.',
                'csrfHash' => csrf_hash(),
            ]);
        }

        $id = (int) $this->db->insertID();
        $item = [
            'id' => $id,
            'name' => $name,
            'sku' => $sku,
            'unit' => $unit,
            'sales_rate' => $salesRate,
            'tax_rate' => $taxRate,
        ];

        return $this->response->setJSON([
            'status'   => 'ok',
            'message'  => 'Item created successfully.',
            'item'     => $item,
            'csrfHash' => csrf_hash(),
        ]);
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
            return ['Add at least one line item.'];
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
        return $this->invoiceCreateService->computeDueDate($invoiceDate, $terms);
    }

    private function calculateNextRunAt(
        string $baseDate,
        int $interval,
        string $unit,
        ?string $baseTime = null,
        bool $useNowWhenPast = true
    ): ?string {
        $interval = max(1, $interval);
        $unit = strtolower(trim($unit));
        if (! in_array($unit, ['day', 'week', 'month', 'year'], true)) {
            $unit = 'month';
        }

        $timePart = $baseTime !== null && preg_match('/^\d{2}:\d{2}(:\d{2})?$/', $baseTime)
            ? $baseTime
            : '00:00:00';
        if (strlen($timePart) === 5) {
            $timePart .= ':00';
        }

        $runAt = date('Y-m-d H:i:s', strtotime($baseDate . ' ' . $timePart));
        if ($runAt === false) {
            return null;
        }

        $now = date('Y-m-d H:i:s');
        if ($useNowWhenPast && $runAt < $now) {
            $cursor = $runAt;
            while ($cursor < $now) {
                $cursor = date('Y-m-d H:i:s', strtotime($cursor . ' +' . $interval . ' ' . $unit));
                if ($cursor === false) {
                    return null;
                }
            }
            return $cursor;
        }

        return $runAt;
    }

    /**
     * @return array<int, array{key:string,label:string,type:string,required:bool,options:array<int,string>}>
     */
    private function getCustomFieldDefinitions(): array
    {
        $preferences = $this->salesDocumentPreferenceModel->getOrCreate();
        $raw = $preferences['custom_fields_json'] ?? null;
        return $this->normalizeCustomFieldDefinitions($raw);
    }

    /**
     * @param mixed $raw
     * @return array<int, array{key:string,label:string,type:string,required:bool,options:array<int,string>}>
     */
    private function normalizeCustomFieldDefinitions($raw): array
    {
        if ($raw === null || $raw === '') {
            return [];
        }
        if (is_string($raw)) {
            $decoded = json_decode($raw, true);
            if (is_array($decoded)) {
                $raw = $decoded;
            } else {
                $raw = [];
            }
        }
        if (! is_array($raw)) {
            return [];
        }

        $allowedTypes = ['text', 'textarea', 'number', 'date', 'select'];
        $definitions = [];
        $usedKeys = [];
        $index = 1;
        foreach ($raw as $entry) {
            if (! is_array($entry)) {
                continue;
            }
            $label = trim((string) ($entry['label'] ?? ''));
            if ($label === '') {
                continue;
            }
            $key = trim((string) ($entry['key'] ?? ''));
            if ($key === '') {
                $key = $this->buildCustomFieldKey($label, $index);
            } else {
                $key = $this->sanitizeCustomFieldKey($key);
            }
            while ($key === '' || isset($usedKeys[$key])) {
                $index++;
                $key = $this->buildCustomFieldKey($label, $index);
            }
            $usedKeys[$key] = true;
            $index++;

            $type = strtolower(trim((string) ($entry['type'] ?? 'text')));
            if (! in_array($type, $allowedTypes, true)) {
                $type = 'text';
            }
            $required = (int) ($entry['required'] ?? 0) === 1 || $entry['required'] === true || $entry['required'] === '1';
            $options = $this->normalizeCustomFieldOptions($entry['options'] ?? null);

            $definitions[] = [
                'key' => $key,
                'label' => $label,
                'type' => $type,
                'required' => $required,
                'options' => $options,
            ];
        }

        return $definitions;
    }

    private function sanitizeCustomFieldKey(string $value): string
    {
        $value = strtolower(trim($value));
        $value = preg_replace('/[^a-z0-9_]+/', '_', $value) ?? '';
        return trim($value, '_');
    }

    private function buildCustomFieldKey(string $label, int $fallbackIndex): string
    {
        $key = $this->sanitizeCustomFieldKey($label);
        if ($key === '') {
            $key = 'custom_field_' . $fallbackIndex;
        }
        return $key;
    }

    /**
     * @param mixed $raw
     * @return array<int, string>
     */
    private function normalizeCustomFieldOptions($raw): array
    {
        if ($raw === null) {
            return [];
        }
        if (is_string($raw)) {
            $raw = preg_split('/\s*,\s*/', trim($raw)) ?: [];
        }
        if (! is_array($raw)) {
            return [];
        }
        $options = [];
        foreach ($raw as $option) {
            $label = trim((string) $option);
            if ($label === '') {
                continue;
            }
            $options[$label] = $label;
        }
        return array_values($options);
    }

    /**
     * @param array<string, mixed> $post
     * @param array<int, array{key:string,label:string,type:string,required:bool,options:array<int,string>}> $definitions
     * @return array<string, mixed>
     */
    private function extractCustomFieldValues(array $post, array $definitions): array
    {
        $raw = $post['custom_fields'] ?? [];
        if (! is_array($raw)) {
            $raw = [];
        }
        $values = [];
        foreach ($definitions as $def) {
            $key = (string) ($def['key'] ?? '');
            if ($key === '') {
                continue;
            }
            $value = $raw[$key] ?? null;
            if (is_array($value)) {
                $value = implode(', ', array_map('trim', array_filter(array_map('strval', $value))));
            }
            $value = is_string($value) ? trim($value) : (is_numeric($value) ? (string) $value : '');
            if ($def['type'] === 'number' && $value !== '' && ! is_numeric($value)) {
                $value = '';
            }
            if ($def['type'] === 'select' && $value !== '' && $def['options'] !== [] && ! in_array($value, $def['options'], true)) {
                $value = '';
            }
            $values[$key] = $value;
        }
        return $values;
    }

    /**
     * @param array<int, array{key:string,label:string,type:string,required:bool,options:array<int,string>}> $definitions
     * @param array<string, mixed> $values
     * @return array<int, string>
     */
    private function validateCustomFieldValues(array $definitions, array $values): array
    {
        $errors = [];
        foreach ($definitions as $def) {
            $key = (string) ($def['key'] ?? '');
            if ($key === '') {
                continue;
            }
            $label = (string) ($def['label'] ?? $key);
            $value = $values[$key] ?? '';
            $value = is_string($value) ? trim($value) : $value;
            if (($def['required'] ?? false) && $value === '') {
                $errors[] = $label . ' is required.';
                continue;
            }
            if ($value !== '' && ($def['type'] ?? 'text') === 'number' && ! is_numeric((string) $value)) {
                $errors[] = $label . ' must be numeric.';
            }
            if ($value !== '' && ($def['type'] ?? 'text') === 'select' && ($def['options'] ?? []) !== []) {
                $options = (array) ($def['options'] ?? []);
                if (! in_array($value, $options, true)) {
                    $errors[] = $label . ' has an invalid value.';
                }
            }
        }
        return $errors;
    }

    /**
     * @param string|null $raw
     * @return array<string, mixed>
     */
    private function decodeCustomFieldValues(?string $raw): array
    {
        $raw = $raw ?? '';
        $raw = trim($raw);
        if ($raw === '') {
            return [];
        }
        $decoded = json_decode($raw, true);
        return is_array($decoded) ? $decoded : [];
    }

    // ── Lookup helpers (replace with actual DB queries as needed) ─────────────

    private function getCustomers(): array
    {
        if ($this->db->tableExists('customers')) {
            $columns = $this->getCustomerTableColumns();
            $nameExpr = isset($columns['name']) ? 'name' : (isset($columns['display_name']) ? 'display_name AS name' : "CONCAT(COALESCE(first_name, ''), ' ', COALESCE(last_name, '')) AS name");
            $orderField = isset($columns['name']) ? 'name' : (isset($columns['display_name']) ? 'display_name' : 'id');
            return $this->db->table('customers')
                ->select('id, ' . $nameExpr)
                ->orderBy($orderField, 'ASC')
                ->get()->getResultArray();
        }
        return [];
    }

    private function getVendors(): array
    {
        $this->ensureVendorsTable();
        if ($this->db->tableExists('vendors')) {
            $columns = $this->getVendorTableColumns();
            $nameExpr = isset($columns['name']) ? 'name' : (isset($columns['display_name']) ? 'display_name AS name' : 'id AS name');
            $orderField = isset($columns['name']) ? 'name' : (isset($columns['display_name']) ? 'display_name' : 'id');
            return $this->db->table('vendors')
                ->select('id, ' . $nameExpr)
                ->orderBy($orderField, 'ASC')
                ->get()->getResultArray();
        }
        return [];
    }

    /**
     * @return array<string, string>
     */
    private function getCustomerTableColumns(): array
    {
        if (! $this->db->tableExists('customers')) {
            return [];
        }

        $map = [];
        foreach ($this->db->getFieldData('customers') as $field) {
            $map[(string) $field->name] = (string) $field->type;
        }
        return $map;
    }

    /**
     * @return array<string, string>
     */
    private function getVendorTableColumns(): array
    {
        if (! $this->db->tableExists('vendors')) {
            return [];
        }

        $map = [];
        foreach ($this->db->getFieldData('vendors') as $field) {
            $map[(string) $field->name] = (string) $field->type;
        }
        return $map;
    }

    private function ensureCustomersTable(): void
    {
        if ($this->db->tableExists('customers')) {
            return;
        }

        $forge = \Config\Database::forge($this->db);
        $forge->addField([
            'id' => [
                'type'           => 'INT',
                'constraint'     => 11,
                'unsigned'       => true,
                'auto_increment' => true,
            ],
            'name' => [
                'type'       => 'VARCHAR',
                'constraint' => 255,
            ],
            'display_name' => [
                'type'       => 'VARCHAR',
                'constraint' => 255,
                'null'       => true,
            ],
            'customer_type' => [
                'type'       => 'VARCHAR',
                'constraint' => 20,
                'default'    => 'business',
            ],
            'salutation' => [
                'type'       => 'VARCHAR',
                'constraint' => 25,
                'null'       => true,
            ],
            'first_name' => [
                'type'       => 'VARCHAR',
                'constraint' => 100,
                'null'       => true,
            ],
            'last_name' => [
                'type'       => 'VARCHAR',
                'constraint' => 100,
                'null'       => true,
            ],
            'company_name' => [
                'type'       => 'VARCHAR',
                'constraint' => 255,
                'null'       => true,
            ],
            'email' => [
                'type'       => 'VARCHAR',
                'constraint' => 190,
                'null'       => true,
            ],
            'work_phone' => [
                'type'       => 'VARCHAR',
                'constraint' => 30,
                'null'       => true,
            ],
            'mobile' => [
                'type'       => 'VARCHAR',
                'constraint' => 30,
                'null'       => true,
            ],
            'customer_language' => [
                'type'       => 'VARCHAR',
                'constraint' => 50,
                'null'       => true,
            ],
            'pan' => [
                'type'       => 'VARCHAR',
                'constraint' => 20,
                'null'       => true,
            ],
            'currency' => [
                'type'       => 'VARCHAR',
                'constraint' => 15,
                'default'    => 'INR',
            ],
            'account_receivable' => [
                'type'       => 'VARCHAR',
                'constraint' => 150,
                'null'       => true,
            ],
            'opening_balance' => [
                'type'       => 'DECIMAL',
                'constraint' => '15,2',
                'default'    => '0.00',
            ],
            'payment_terms' => [
                'type'       => 'VARCHAR',
                'constraint' => 50,
                'null'       => true,
            ],
            'price_list' => [
                'type'       => 'VARCHAR',
                'constraint' => 120,
                'null'       => true,
            ],
            'enable_portal' => [
                'type'       => 'TINYINT',
                'constraint' => 1,
                'default'    => 0,
            ],
            'billing_attention' => [
                'type'       => 'VARCHAR',
                'constraint' => 120,
                'null'       => true,
            ],
            'billing_country' => [
                'type'       => 'VARCHAR',
                'constraint' => 120,
                'null'       => true,
            ],
            'billing_street1' => [
                'type' => 'TEXT',
                'null' => true,
            ],
            'billing_street2' => [
                'type' => 'TEXT',
                'null' => true,
            ],
            'billing_city' => [
                'type'       => 'VARCHAR',
                'constraint' => 120,
                'null'       => true,
            ],
            'billing_state' => [
                'type'       => 'VARCHAR',
                'constraint' => 120,
                'null'       => true,
            ],
            'billing_pin_code' => [
                'type'       => 'VARCHAR',
                'constraint' => 20,
                'null'       => true,
            ],
            'billing_phone' => [
                'type'       => 'VARCHAR',
                'constraint' => 40,
                'null'       => true,
            ],
            'billing_fax_number' => [
                'type'       => 'VARCHAR',
                'constraint' => 40,
                'null'       => true,
            ],
            'shipping_attention' => [
                'type'       => 'VARCHAR',
                'constraint' => 120,
                'null'       => true,
            ],
            'shipping_country' => [
                'type'       => 'VARCHAR',
                'constraint' => 120,
                'null'       => true,
            ],
            'shipping_street1' => [
                'type' => 'TEXT',
                'null' => true,
            ],
            'shipping_street2' => [
                'type' => 'TEXT',
                'null' => true,
            ],
            'shipping_city' => [
                'type'       => 'VARCHAR',
                'constraint' => 120,
                'null'       => true,
            ],
            'shipping_state' => [
                'type'       => 'VARCHAR',
                'constraint' => 120,
                'null'       => true,
            ],
            'shipping_pin_code' => [
                'type'       => 'VARCHAR',
                'constraint' => 20,
                'null'       => true,
            ],
            'shipping_phone' => [
                'type'       => 'VARCHAR',
                'constraint' => 40,
                'null'       => true,
            ],
            'shipping_fax_number' => [
                'type'       => 'VARCHAR',
                'constraint' => 40,
                'null'       => true,
            ],
            'billing_address' => [
                'type' => 'TEXT',
                'null' => true,
            ],
            'shipping_address' => [
                'type' => 'TEXT',
                'null' => true,
            ],
            'website_url' => [
                'type'       => 'VARCHAR',
                'constraint' => 255,
                'null'       => true,
            ],
            'department' => [
                'type'       => 'VARCHAR',
                'constraint' => 120,
                'null'       => true,
            ],
            'designation' => [
                'type'       => 'VARCHAR',
                'constraint' => 120,
                'null'       => true,
            ],
            'x_handle' => [
                'type'       => 'VARCHAR',
                'constraint' => 255,
                'null'       => true,
            ],
            'skype' => [
                'type'       => 'VARCHAR',
                'constraint' => 180,
                'null'       => true,
            ],
            'facebook_url' => [
                'type'       => 'VARCHAR',
                'constraint' => 255,
                'null'       => true,
            ],
            'customer_owner' => [
                'type'       => 'VARCHAR',
                'constraint' => 120,
                'null'       => true,
            ],
            'remarks' => [
                'type' => 'TEXT',
                'null' => true,
            ],
            'created_at' => [
                'type' => 'DATETIME',
                'null' => true,
            ],
            'updated_at' => [
                'type' => 'DATETIME',
                'null' => true,
            ],
        ]);
        $forge->addPrimaryKey('id');
        $forge->addKey('name');
        $forge->addKey('email');
        $forge->createTable('customers', true);
    }

    private function ensureVendorsTable(): void
    {
        if ($this->db->tableExists('vendors')) {
            return;
        }

        $forge = \Config\Database::forge($this->db);
        $forge->addField([
            'id' => [
                'type'           => 'INT',
                'constraint'     => 11,
                'unsigned'       => true,
                'auto_increment' => true,
            ],
            'name' => [
                'type'       => 'VARCHAR',
                'constraint' => 255,
            ],
            'display_name' => [
                'type'       => 'VARCHAR',
                'constraint' => 255,
                'null'       => true,
            ],
            'email' => [
                'type'       => 'VARCHAR',
                'constraint' => 190,
                'null'       => true,
            ],
            'phone' => [
                'type'       => 'VARCHAR',
                'constraint' => 40,
                'null'       => true,
            ],
            'billing_address' => ['type' => 'TEXT', 'null' => true],
            'gstin' => ['type' => 'VARCHAR', 'constraint' => 20, 'null' => true],
            'payment_terms' => ['type' => 'VARCHAR', 'constraint' => 50, 'null' => true],
            'vendor_number' => ['type' => 'VARCHAR', 'constraint' => 50, 'null' => true],
            'vendor_type' => ['type' => 'VARCHAR', 'constraint' => 20, 'default' => 'business'],
            'salutation' => ['type' => 'VARCHAR', 'constraint' => 25, 'null' => true],
            'first_name' => ['type' => 'VARCHAR', 'constraint' => 100, 'null' => true],
            'last_name' => ['type' => 'VARCHAR', 'constraint' => 100, 'null' => true],
            'company_name' => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
            'work_phone' => ['type' => 'VARCHAR', 'constraint' => 30, 'null' => true],
            'mobile' => ['type' => 'VARCHAR', 'constraint' => 30, 'null' => true],
            'vendor_language' => ['type' => 'VARCHAR', 'constraint' => 50, 'null' => true],
            'gst_treatment' => ['type' => 'VARCHAR', 'constraint' => 50, 'null' => true],
            'source_of_supply' => ['type' => 'VARCHAR', 'constraint' => 120, 'null' => true],
            'pan' => ['type' => 'VARCHAR', 'constraint' => 20, 'null' => true],
            'msme_registered' => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 0],
            'currency' => ['type' => 'VARCHAR', 'constraint' => 15, 'default' => 'INR'],
            'opening_balance' => ['type' => 'DECIMAL', 'constraint' => '15,2', 'default' => '0.00'],
            'tds' => ['type' => 'VARCHAR', 'constraint' => 120, 'null' => true],
            'bank_details' => ['type' => 'TEXT', 'null' => true],
            'billing_attention' => ['type' => 'VARCHAR', 'constraint' => 120, 'null' => true],
            'billing_country' => ['type' => 'VARCHAR', 'constraint' => 120, 'null' => true],
            'billing_street1' => ['type' => 'TEXT', 'null' => true],
            'billing_street2' => ['type' => 'TEXT', 'null' => true],
            'billing_city' => ['type' => 'VARCHAR', 'constraint' => 120, 'null' => true],
            'billing_state' => ['type' => 'VARCHAR', 'constraint' => 120, 'null' => true],
            'billing_pin_code' => ['type' => 'VARCHAR', 'constraint' => 20, 'null' => true],
            'billing_phone' => ['type' => 'VARCHAR', 'constraint' => 40, 'null' => true],
            'billing_fax_number' => ['type' => 'VARCHAR', 'constraint' => 40, 'null' => true],
            'shipping_attention' => ['type' => 'VARCHAR', 'constraint' => 120, 'null' => true],
            'shipping_country' => ['type' => 'VARCHAR', 'constraint' => 120, 'null' => true],
            'shipping_street1' => ['type' => 'TEXT', 'null' => true],
            'shipping_street2' => ['type' => 'TEXT', 'null' => true],
            'shipping_city' => ['type' => 'VARCHAR', 'constraint' => 120, 'null' => true],
            'shipping_state' => ['type' => 'VARCHAR', 'constraint' => 120, 'null' => true],
            'shipping_pin_code' => ['type' => 'VARCHAR', 'constraint' => 20, 'null' => true],
            'shipping_phone' => ['type' => 'VARCHAR', 'constraint' => 40, 'null' => true],
            'shipping_fax_number' => ['type' => 'VARCHAR', 'constraint' => 40, 'null' => true],
            'shipping_address' => ['type' => 'TEXT', 'null' => true],
            'website_url' => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
            'department' => ['type' => 'VARCHAR', 'constraint' => 120, 'null' => true],
            'designation' => ['type' => 'VARCHAR', 'constraint' => 120, 'null' => true],
            'x_handle' => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
            'skype' => ['type' => 'VARCHAR', 'constraint' => 180, 'null' => true],
            'facebook_url' => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
            'vendor_owner' => ['type' => 'VARCHAR', 'constraint' => 120, 'null' => true],
            'remarks' => ['type' => 'TEXT', 'null' => true],
            'created_at' => [
                'type' => 'DATETIME',
                'null' => true,
            ],
            'updated_at' => [
                'type' => 'DATETIME',
                'null' => true,
            ],
        ]);

        $forge->addPrimaryKey('id');
        $forge->addKey('name');
        $forge->addKey('email');
        $forge->createTable('vendors', true);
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

    /**
     * @return array<int, array{id:int,name:string}>
     */
    private function getApprovalUsers(): array
    {
        if (! $this->db->tableExists('users')) {
            return [];
        }

        $fields = array_map('strtolower', $this->db->getFieldNames('users'));
        if (! in_array('id', $fields, true)) {
            return [];
        }

        $nameColumn = in_array('name', $fields, true)
            ? 'name'
            : (in_array('full_name', $fields, true)
                ? 'full_name'
                : (in_array('username', $fields, true)
                    ? 'username'
                    : (in_array('user_name', $fields, true) ? 'user_name' : (in_array('email', $fields, true) ? 'email' : null))));
        if ($nameColumn === null) {
            return [];
        }

        $rows = $this->db->table('users')
            ->select('id, ' . $nameColumn . ' AS display_name')
            ->orderBy('display_name', 'ASC')
            ->get()
            ->getResultArray();

        $out = [];
        foreach ($rows as $row) {
            $id = (int) ($row['id'] ?? 0);
            $name = trim((string) ($row['display_name'] ?? ''));
            if ($id <= 0 || $name === '') {
                continue;
            }
            $out[] = ['id' => $id, 'name' => $name];
        }

        return $out;
    }

    /**
     * @param mixed $raw
     * @return array<int, int>
     */
    private function normalizeIdList($raw): array
    {
        if ($raw === null) {
            return [];
        }
        if (is_string($raw)) {
            $raw = preg_split('/\s*,\s*/', trim($raw)) ?: [];
        }
        if (! is_array($raw)) {
            return [];
        }

        $ids = [];
        foreach ($raw as $value) {
            $id = (int) $value;
            if ($id > 0) {
                $ids[$id] = $id;
            }
        }
        return array_values($ids);
    }

    /**
     * @param mixed $rows
     * @return array<int, array{level:int, approver_ids:array<int, int>}>
     */
    private function normalizeApprovalLevels($rows): array
    {
        if (! is_array($rows)) {
            return [];
        }

        $levels = [];
        foreach ($rows as $entry) {
            $approverIds = $this->normalizeIdList($entry);
            if ($approverIds === []) {
                continue;
            }
            $levels[] = [
                'level' => count($levels) + 1,
                'approver_ids' => $approverIds,
            ];
            if (count($levels) >= self::MAX_APPROVAL_LEVELS) {
                break;
            }
        }

        return $levels;
    }

    /**
     * @param mixed $rows
     */
    private function countNonEmptyApprovalLevels($rows): int
    {
        if (! is_array($rows)) {
            return 0;
        }

        $count = 0;
        foreach ($rows as $entry) {
            if ($this->normalizeIdList($entry) !== []) {
                $count++;
            }
        }

        return $count;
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

    /**
     * @param array<string, mixed> $payload
     * @return array<string, mixed>
     */
    private function filterTableData(string $table, array $payload): array
    {
        $table = trim($table);
        if ($table === '' || $payload === []) {
            return $payload;
        }

        if (! isset($this->tableColumnsCache[$table])) {
            if (! $this->db->tableExists($table)) {
                return $payload;
            }
            $columns = array_map(
                static fn($name): string => (string) $name,
                $this->db->getFieldNames($table)
            );
            $this->tableColumnsCache[$table] = $columns;
        }

        $allowed = array_fill_keys($this->tableColumnsCache[$table], true);

        return array_filter(
            $payload,
            static fn($key): bool => isset($allowed[$key]),
            ARRAY_FILTER_USE_KEY
        );
    }

    private function defaultTermsWhenEmpty(string $enteredTerms, string $defaultTerms): ?string
    {
        $enteredTerms = trim($enteredTerms);
        if ($enteredTerms !== '') {
            return $enteredTerms;
        }

        $defaultTerms = trim($defaultTerms);
        return $defaultTerms !== '' ? $defaultTerms : null;
    }

    private function getBranches(): array
    {
        return ['Head Office', 'Himalaya', 'Branch 3']; // or fetch from DB
    }

    private function getPaymentTerms(): array
    {
        return ['Net 15', 'Net 30', 'Net 45', 'Net 60', 'Due on Receipt', 'Custom'];
    }

    private function storePdfAsset(string $fieldName, string $existingPath, bool $removeCurrent = false): ?string
    {
        $existingPath = trim($existingPath);
        if ($removeCurrent && $existingPath !== '') {
            $existingAbsolute = $this->absoluteWritablePath($existingPath);
            if (is_file($existingAbsolute)) {
                @unlink($existingAbsolute);
            }
            $existingPath = '';
        }

        /** @var UploadedFile|null $file */
        $file = $this->request->getFile($fieldName);
        if (! $file instanceof UploadedFile || ! $file->isValid() || $file->hasMoved()) {
            return $existingPath !== '' ? $existingPath : null;
        }

        $ext = strtolower((string) $file->getExtension());
        $allowed = ['png', 'jpg', 'jpeg', 'svg', 'webp'];
        if (! in_array($ext, $allowed, true)) {
            throw new \RuntimeException('Invalid file type for ' . str_replace('_file', '', $fieldName) . '. Allowed: PNG, JPG, JPEG, SVG, WEBP.');
        }
        if ($file->getSizeByUnit('mb') > 5) {
            throw new \RuntimeException('File size must be less than 5MB for ' . str_replace('_file', '', $fieldName) . '.');
        }

        $targetDir = WRITEPATH . 'uploads' . DIRECTORY_SEPARATOR . 'sales-documents';
        if (! is_dir($targetDir) && ! @mkdir($targetDir, 0775, true) && ! is_dir($targetDir)) {
            throw new \RuntimeException('Unable to create upload directory for document assets.');
        }

        $safeField = preg_replace('/[^a-z0-9]+/i', '-', str_replace('_file', '', $fieldName)) ?? 'asset';
        $newName = $safeField . '-' . date('YmdHis') . '-' . bin2hex(random_bytes(4)) . '.' . $ext;
        $file->move($targetDir, $newName, true);

        if ($existingPath !== '') {
            $existingAbsolute = $this->absoluteWritablePath($existingPath);
            if (is_file($existingAbsolute)) {
                @unlink($existingAbsolute);
            }
        }

        return 'uploads/sales-documents/' . $newName;
    }

    private function absoluteWritablePath(string $relativePath): string
    {
        $normalized = str_replace(['/', '\\'], DIRECTORY_SEPARATOR, trim($relativePath));
        $normalized = ltrim($normalized, DIRECTORY_SEPARATOR);
        return WRITEPATH . $normalized;
    }

    private function mimeFromPath(string $absolutePath): string
    {
        $ext = strtolower(pathinfo($absolutePath, PATHINFO_EXTENSION));
        return match ($ext) {
            'png' => 'image/png',
            'jpg', 'jpeg' => 'image/jpeg',
            'svg' => 'image/svg+xml',
            'webp' => 'image/webp',
            default => 'application/octet-stream',
        };
    }

    private function buildInvoicePdfBinary(array $invoice, array $docConfig = []): string
    {
        if (class_exists(\Dompdf\Dompdf::class)) {
            try {
                if ($docConfig === []) {
                    $docConfig = $this->getDocumentConfig($this->resolveTransactionType($invoice));
                }
                return $this->invoicePdfService->generate($invoice, $docConfig);
            } catch (\Throwable $e) {
                log_message('error', 'Dompdf render failed, using fallback text PDF: ' . $e->getMessage());
            }
        }

        $transactionType = $this->resolveTransactionType($invoice);
        $heading = 'TAX INVOICE';
        if ($transactionType === 'credit_note') {
            $heading = 'CREDIT NOTE';
        } elseif ($transactionType === 'debit_note') {
            $heading = 'DEBIT NOTE';
        }

        $formatDate = static function (?string $value): string {
            if (! is_string($value) || trim($value) === '') {
                return '-';
            }
            $ts = strtotime($value);
            return $ts === false ? $value : date('d/m/Y', $ts);
        };

        $lines = [
            '',
            'Document#: ' . (string) ($invoice['invoice_number'] ?? '-'),
            'Customer: ' . (string) ($invoice['customer_name'] ?? '-'),
            'Date: ' . $formatDate((string) ($invoice['invoice_date'] ?? '')),
            'Due Date: ' . $formatDate((string) ($invoice['due_date'] ?? '')),
            'Status: ' . strtoupper((string) ($invoice['status'] ?? 'DRAFT')),
            'Branch: ' . (string) ($invoice['branch'] ?? '-'),
            'Payment Terms: ' . ((string) ($invoice['payment_terms'] ?? '') !== '' ? (string) $invoice['payment_terms'] : '-'),
            '',
            'Line Items:',
        ];

        $items = is_array($invoice['items'] ?? null) ? $invoice['items'] : [];
        $maxItems = 18;
        foreach ($items as $idx => $item) {
            if ($idx >= $maxItems) {
                $remaining = count($items) - $maxItems;
                if ($remaining > 0) {
                    $lines[] = '... and ' . $remaining . ' more item(s)';
                }
                break;
            }
            $name = trim((string) ($item['item_name'] ?? 'Item'));
            $qty = number_format((float) ($item['quantity'] ?? 0), 2, '.', '');
            $rate = number_format((float) ($item['rate'] ?? 0), 2, '.', '');
            $amount = number_format((float) ($item['amount'] ?? 0), 2, '.', '');
            $lines[] = ($idx + 1) . '. ' . $name . ' | Qty: ' . $qty . ' | Rate: Rs ' . $rate . ' | Amount: Rs ' . $amount;
        }

        $lines[] = '';
        $lines[] = 'Sub Total: Rs ' . number_format((float) ($invoice['sub_total'] ?? 0), 2, '.', '');
        $lines[] = 'Discount: Rs ' . number_format((float) ($invoice['discount_amount'] ?? 0), 2, '.', '');
        $lines[] = 'TDS/TCS: Rs ' . number_format((float) ($invoice['tds_tcs_amount'] ?? 0), 2, '.', '');
        $lines[] = 'Adjustment: Rs ' . number_format((float) ($invoice['adjustment_amount'] ?? 0), 2, '.', '');
        $lines[] = 'Round Off: Rs ' . number_format((float) ($invoice['round_off_amount'] ?? 0), 2, '.', '');
        $lines[] = 'Total Amount: Rs ' . number_format((float) ($invoice['total_amount'] ?? 0), 2, '.', '');
        $lines[] = 'Balance Due: Rs ' . number_format((float) ($invoice['balance_due'] ?? 0), 2, '.', '');

        $content = "BT\n";
        $content .= "/F1 20 Tf\n";
        $content .= "50 800 Td\n";
        $content .= '(' . $this->escapePdfText($heading) . ") Tj\n";
        $content .= "/F1 11 Tf\n";
        foreach ($lines as $line) {
            $content .= "0 -18 Td\n";
            $content .= '(' . $this->escapePdfText($line) . ") Tj\n";
        }
        $content .= "ET";

        $objects = [];
        $objects[] = "1 0 obj\n<< /Type /Catalog /Pages 2 0 R >>\nendobj\n";
        $objects[] = "2 0 obj\n<< /Type /Pages /Count 1 /Kids [3 0 R] >>\nendobj\n";
        $objects[] = "3 0 obj\n<< /Type /Page /Parent 2 0 R /MediaBox [0 0 595 842] /Contents 4 0 R /Resources << /Font << /F1 5 0 R >> >> >>\nendobj\n";
        $objects[] = "4 0 obj\n<< /Length " . strlen($content) . " >>\nstream\n" . $content . "\nendstream\nendobj\n";
        $objects[] = "5 0 obj\n<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica >>\nendobj\n";

        $pdf = "%PDF-1.4\n";
        $offsets = [0];
        foreach ($objects as $index => $object) {
            $offsets[$index + 1] = strlen($pdf);
            $pdf .= $object;
        }

        $xrefStart = strlen($pdf);
        $pdf .= "xref\n0 6\n";
        $pdf .= "0000000000 65535 f \n";
        for ($i = 1; $i <= 5; $i++) {
            $pdf .= sprintf('%010d 00000 n ', $offsets[$i]) . "\n";
        }
        $pdf .= "trailer\n<< /Size 6 /Root 1 0 R >>\nstartxref\n";
        $pdf .= $xrefStart . "\n%%EOF";

        return $pdf;
    }

    private function escapePdfText(string $value): string
    {
        $value = trim((string) preg_replace('/\s+/', ' ', $value));
        if (mb_strlen($value) > 170) {
            $value = mb_substr($value, 0, 167) . '...';
        }
        $asciiValue = (string) preg_replace('/[^\x20-\x7E]/', '?', $value);
        return str_replace(['\\', '(', ')'], ['\\\\', '\\(', '\\)'], $asciiValue);
    }
}
