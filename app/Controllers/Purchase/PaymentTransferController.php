<?php

namespace App\Controllers\Purchase;

use App\Controllers\BaseController;
use App\Models\Purchase\VendorPaymentModel;
use App\Models\Purchase\VendorPaymentAllocationModel;
use App\Models\Purchase\VendorModel;
use App\Models\Sales\InvoiceModel;
use CodeIgniter\HTTP\ResponseInterface;

class PaymentTransferController extends BaseController
{
    private VendorPaymentModel $paymentModel;
    private VendorPaymentAllocationModel $allocationModel;
    private VendorModel $vendorModel;
    private InvoiceModel $invoiceModel;
    private $db;

    public function __construct()
    {
        $this->paymentModel = new VendorPaymentModel();
        $this->allocationModel = new VendorPaymentAllocationModel();
        $this->vendorModel = new VendorModel();
        $this->invoiceModel = new InvoiceModel();
        $this->db = db_connect();
    }

    public function importPayments()
    {
        $step = (string) ($this->request->getGet('step') ?? '');
        $sessionKey = $this->importSessionKey();
        $context = (array) session()->get($sessionKey);

        if ($this->request->getMethod() === 'post') {
            return $this->handleImportPost($context, $sessionKey);
        }

        return $this->renderImport($step, $context);
    }

    public function samplePayments()
    {
        $headers = [
            'Payment Number',
            'Payment Date',
            'Vendor Name',
            'Vendor Number',
            'Branch',
            'Payment Mode',
            'Paid Through',
            'Deposit To',
            'Reference#',
            'Payment Made',
            'Amount',
            'Unused Amount',
            'Payment Type',
            'Bill Number',
            'Bill Date',
            'Bill Amount',
            'Amount Applied',
            'Notes',
            'Status',
        ];

        $rows = [
            [
                '706',
                date('d/m/Y'),
                'Aadimat Infosolutions',
                'VEN-MTPL00176',
                'Head Office',
                'Bank Transfer',
                'Microhub Indusind Bank-2015',
                'Prepaid Expenses',
                'REF-1002',
                'INR',
                '12500',
                '0',
                'bill_payment',
                'MIS/25-26/0633',
                date('d/m/Y'),
                '12500',
                '12500',
                'Monthly bill payment',
                'paid',
            ],
        ];

        $filename = 'sample_payments.csv';
        $tempPath = WRITEPATH . 'uploads/' . $filename;
        $this->writeCsv($tempPath, $headers, $rows);

        return $this->response->download($tempPath, null)->setFileName($filename);
    }

    public function exportPayments(): ResponseInterface
    {
        $query = $this->paymentModel
            ->select('vendor_payments.*, vendors.name as vendor_name, vendors.vendor_number as vendor_number')
            ->join('vendors', 'vendors.id = vendor_payments.vendor_id', 'left');

        $status = (string) ($this->request->getGet('status') ?? '');
        if ($status !== '' && $status !== 'all') {
            $query->where('vendor_payments.status', $status);
        }

        $sortBy = (string) ($this->request->getGet('sort_by') ?? 'payment_date');
        $sortDir = strtolower((string) ($this->request->getGet('sort_dir') ?? 'desc'));
        $sortDir = in_array($sortDir, ['asc', 'desc'], true) ? $sortDir : 'desc';
        $sortMap = $this->sortMap();
        if (isset($sortMap[$sortBy])) {
            $query->orderBy($sortMap[$sortBy], $sortDir);
        } else {
            $query->orderBy('vendor_payments.payment_date', 'desc');
        }

        $rows = $query->findAll();
        $headers = [
            'Payment Number',
            'Payment Date',
            'Vendor Name',
            'Vendor Number',
            'Branch',
            'Payment Mode',
            'Paid Through',
            'Deposit To',
            'Reference#',
            'Payment Made',
            'Amount',
            'Unused Amount',
            'Payment Type',
            'Bill Number',
            'Bill Date',
            'Bill Amount',
            'Amount Applied',
            'Notes',
            'Status',
        ];

        $data = [];
        foreach ($rows as $row) {
            $data[] = [
                (string) ($row['payment_number'] ?? ''),
                $this->formatDate($row['payment_date'] ?? ''),
                (string) ($row['vendor_name'] ?? ''),
                (string) ($row['vendor_number'] ?? ''),
                (string) ($row['branch'] ?? ''),
                (string) ($row['payment_mode'] ?? ''),
                (string) ($row['paid_through'] ?? ''),
                (string) ($row['deposit_to'] ?? ''),
                (string) ($row['reference_number'] ?? ''),
                (string) ($row['payment_currency'] ?? 'INR'),
                (string) ($row['amount'] ?? ''),
                (string) ($row['unused_amount'] ?? ''),
                (string) ($row['payment_type'] ?? ''),
                '',
                '',
                '',
                '',
                (string) ($row['notes'] ?? ''),
                (string) ($row['status'] ?? ''),
            ];
        }

        $filename = 'payments_export_' . date('Ymd_His') . '.csv';
        $tempPath = WRITEPATH . 'uploads/' . $filename;
        $this->writeCsv($tempPath, $headers, $data);

        return $this->response->download($tempPath, null)->setFileName($filename);
    }

    public function exportCurrentView(): ResponseInterface
    {
        return $this->exportPayments();
    }

    private function handleImportPost(array $context, string $sessionKey)
    {
        $action = (string) ($this->request->getPost('action') ?? '');
        $step = (string) ($this->request->getPost('step') ?? '');

        if ($action === 'upload_config') {
            $step = 'upload';
        } elseif ($action === 'map_preview') {
            $step = 'map';
        } elseif ($action === 'commit_import') {
            $step = 'commit';
        }

        if ($step === 'upload') {
            return $this->handleUploadStep($sessionKey);
        }

        if ($step === 'map') {
            return $this->handleMapStep($context, $sessionKey);
        }

        if ($step === 'commit') {
            return $this->handleCommitStep($context, $sessionKey);
        }

        return redirect()->to($this->importBaseUrl());
    }

    private function handleUploadStep(string $sessionKey)
    {
        $file = $this->request->getFile('import_file');
        if (! $file || ! $file->isValid()) {
            return redirect()->to($this->importBaseUrl())
                ->with('error', 'Please select a valid file.');
        }

        $ext = strtolower((string) $file->getExtension());
        if (! in_array($ext, ['csv', 'tsv', 'xls', 'xlsx'], true)) {
            return redirect()->to($this->importBaseUrl())
                ->with('error', 'Only CSV, TSV, XLS or XLSX files are supported.');
        }

        $newName = 'payment_import_' . time() . '_' . $file->getRandomName();
        $path = $file->store('imports', $newName);

        $options = [
            'character_encoding' => (string) ($this->request->getPost('character_encoding') ?? 'UTF-8'),
            'file_delimiter' => (string) ($this->request->getPost('file_delimiter') ?? 'comma'),
            'auto_generate_payment_numbers' => (string) ($this->request->getPost('auto_generate_payment_numbers') ? '1' : '0'),
        ];

        $headers = $this->extractHeaders(WRITEPATH . $path, $ext, $options['file_delimiter']);
        if ($headers === []) {
            return redirect()->to($this->importBaseUrl())
                ->with('error', 'Unable to read the file headers.');
        }

        $context = [
            'path' => $path,
            'ext' => $ext,
            'headers' => $headers,
            'auto_generate_payment_numbers' => (bool) $this->request->getPost('auto_generate_payment_numbers'),
            'options' => $options,
            'original_name' => $file->getClientName(),
        ];

        session()->set($sessionKey, $context);

        return redirect()->to($this->importBaseUrl(['step' => 'map']));
    }

    private function handleMapStep(array $context, string $sessionKey)
    {
        if (! isset($context['path'], $context['headers'])) {
            return redirect()->to($this->importBaseUrl())->with('error', 'Import session expired. Please upload again.');
        }

        $fieldDefs = $this->paymentFieldDefinitions();
        $mapping = $this->normalizeMapping((array) $this->request->getPost('field_map'), $context['headers'], $fieldDefs);
        $mappingErrors = $this->validateMapping($mapping, $fieldDefs, $context['auto_generate_payment_numbers'] ?? false);
        if ($mappingErrors !== []) {
            return redirect()->to($this->importBaseUrl(['step' => 'map']))
                ->with('error', implode(' ', $mappingErrors));
        }

        $context['mapping'] = $mapping;
        session()->set($sessionKey, $context);

        return redirect()->to($this->importBaseUrl(['step' => 'preview']));
    }

    private function handleCommitStep(array $context, string $sessionKey)
    {
        if (! isset($context['path'], $context['headers'], $context['mapping'])) {
            return redirect()->to($this->importBaseUrl())->with('error', 'Import session expired. Please upload again.');
        }

        [$imported, $skipped, $errors] = $this->commitImport($context);
        $this->cleanupContextFile($context);
        session()->remove($sessionKey);

        if ($imported === 0 && $errors !== []) {
            return redirect()->to($this->importBaseUrl())->with('error', 'Import failed: ' . implode(' | ', array_slice($errors, 0, 3)));
        }

        return redirect()->to(base_url('index.php/purchase/payments'))
            ->with('success', "Imported {$imported} payment(s). Skipped {$skipped}.");
    }

    private function renderImport(string $step, array $context)
    {
        $headers = $context['headers'] ?? [];
        $fieldDefs = $this->paymentFieldDefinitions();
        $mapping = $context['mapping'] ?? [];
        $sampleUrl = base_url('index.php/purchase/payments/import/sample');

        $previewRows = $this->buildPreview($context);
        $previewTotals = [
            'total' => count($previewRows),
            'ready' => count(array_filter($previewRows, static fn(array $row): bool => empty($row['errors']))),
            'invalid' => count(array_filter($previewRows, static fn(array $row): bool => ! empty($row['errors']))),
        ];

        $viewData = [
            'importType' => 'payment',
            'importTitle' => 'Payments Made',
            'baseUrl' => base_url('index.php/purchase/payments/import'),
            'listUrl' => base_url('index.php/purchase/payments'),
            'step' => $step === '' ? 'configure' : $step,
            'context' => $context,
            'headers' => $headers,
            'fieldDefs' => $fieldDefs,
            'mapping' => $mapping,
            'sampleCsvUrl' => $sampleUrl,
            'autoGenerate' => $context['auto_generate_payment_numbers'] ?? false,
            'previewRows' => $previewRows,
            'previewTotals' => $previewTotals,
        ];
        return view('sales/invoices/import', $viewData);
    }

    private function buildPreview(array $context): array
    {
        if (! isset($context['path'], $context['ext'], $context['mapping'], $context['headers'])) {
            return [];
        }

        $rows = $this->readRows(WRITEPATH . $context['path'], (string) $context['ext'], 10, (string) ($context['options']['file_delimiter'] ?? 'comma'));
        if ($rows === []) {
            return [];
        }

        $preview = [];
        $autoGenerate = (bool) ($context['auto_generate_payment_numbers'] ?? false);
        foreach ($rows as $index => $row) {
            $mapped = $this->mapRow($row, $context['mapping'], $context['headers']);
            $errors = $this->validateRow($mapped, $autoGenerate);
            $preview[] = [
                'row_number' => $index + 1,
                'mapped' => $mapped,
                'errors' => $errors,
            ];
        }

        return $preview;
    }

    private function commitImport(array $context): array
    {
        $imported = 0;
        $skipped = 0;
        $errors = [];

        $rows = $this->readRows(WRITEPATH . $context['path'], (string) $context['ext'], 0, (string) ($context['options']['file_delimiter'] ?? 'comma'));
        if ($rows === []) {
            return [0, 0, ['No data rows found.']];
        }

        foreach ($rows as $index => $row) {
            $mapped = $this->mapRow($row, $context['mapping'], $context['headers']);
            $rowErrors = $this->validateRow($mapped, (bool) ($context['auto_generate_payment_numbers'] ?? false));
            if ($rowErrors !== []) {
                $skipped++;
                $errors[] = 'Row ' . ($index + 1) . ': ' . implode(', ', $rowErrors);
                continue;
            }

            $saved = $this->insertPaymentRow($mapped, (bool) ($context['auto_generate_payment_numbers'] ?? false));
            if ($saved) {
                $imported++;
            } else {
                $skipped++;
                $errors[] = 'Row ' . ($index + 1) . ': Failed to save.';
            }
        }

        return [$imported, $skipped, $errors];
    }

    private function insertPaymentRow(array $mapped, bool $autoGenerate): bool
    {
        if (! $this->db->tableExists('vendor_payments')) {
            return false;
        }

        $vendorId = $this->resolveVendorId($mapped);
        if ($vendorId === null) {
            return false;
        }

        $vendorName = trim((string) ($mapped['vendor_name'] ?? ''));
        if ($vendorName === '') {
            $vendor = $this->vendorModel->find($vendorId);
            if (is_array($vendor)) {
                $vendorName = (string) ($vendor['display_name'] ?? $vendor['name'] ?? '');
            }
        }

        $paymentDate = $this->normalizeDate((string) ($mapped['payment_date'] ?? ''));
        if ($paymentDate === '') {
            return false;
        }

        $paymentNumber = trim((string) ($mapped['payment_number'] ?? ''));
        if ($paymentNumber === '' && $autoGenerate) {
            $paymentNumber = $this->generatePaymentNumber();
        }
        if ($paymentNumber === '') {
            return false;
        }

        $amount = $this->toNumber($mapped['amount'] ?? 0);
        $unused = $this->toNumber($mapped['unused_amount'] ?? 0);
        $applied = $this->toNumber($mapped['amount_applied'] ?? 0);
        if ($unused === 0 && $applied > 0) {
            $unused = max(0, $amount - $applied);
        }

        $data = [
            'payment_number' => $paymentNumber,
            'payment_date' => $paymentDate,
            'vendor_id' => $vendorId,
            'branch' => (string) ($mapped['branch'] ?? ''),
            'payment_mode' => (string) ($mapped['payment_mode'] ?? ''),
            'paid_through' => (string) ($mapped['paid_through'] ?? ''),
            'deposit_to' => (string) ($mapped['deposit_to'] ?? ''),
            'reference_number' => (string) ($mapped['reference_number'] ?? ''),
            'payment_currency' => (string) ($mapped['payment_currency'] ?? 'INR'),
            'amount' => $amount,
            'unused_amount' => $unused,
            'payment_type' => $this->normalizePaymentType((string) ($mapped['payment_type'] ?? 'bill_payment')),
            'notes' => (string) ($mapped['notes'] ?? ''),
            'status' => $this->normalizeStatus((string) ($mapped['status'] ?? 'paid')),
            'created_at' => date('Y-m-d H:i:s'),
            'updated_at' => date('Y-m-d H:i:s'),
        ];

        $paymentId = $this->paymentModel->insert($data, true);
        if (! $paymentId) {
            return false;
        }

        $billNumber = trim((string) ($mapped['bill_number'] ?? ''));
        if ($billNumber !== '') {
            $bill = $this->invoiceModel
                ->where('invoice_number', $billNumber)
                ->where('transaction_type', 'bill')
                ->first();

            if ($bill) {
                $appliedAmount = $this->toNumber($mapped['amount_applied'] ?? $amount);
                if ($appliedAmount > 0) {
                    $this->allocationModel->insert([
                        'vendor_payment_id' => $paymentId,
                        'bill_id' => $bill['id'],
                        'amount' => $appliedAmount,
                        'created_at' => date('Y-m-d H:i:s'),
                        'updated_at' => date('Y-m-d H:i:s'),
                    ]);
                }
            }
        }

        return true;
    }

    private function resolveVendorId(array $mapped): ?int
    {
        $vendorNumber = trim((string) ($mapped['vendor_number'] ?? ''));
        if ($vendorNumber !== '') {
            $vendor = $this->vendorModel->where('vendor_number', $vendorNumber)->first();
            if ($vendor) {
                return (int) $vendor['id'];
            }
        }

        $vendorName = trim((string) ($mapped['vendor_name'] ?? ''));
        if ($vendorName === '') {
            return null;
        }

        $vendor = $this->vendorModel->where('name', $vendorName)->first();
        if ($vendor) {
            return (int) $vendor['id'];
        }

        $id = $this->vendorModel->insert([
            'name' => $vendorName,
            'created_at' => date('Y-m-d H:i:s'),
            'updated_at' => date('Y-m-d H:i:s'),
        ], true);

        return $id ? (int) $id : null;
    }

    private function paymentFieldDefinitions(): array
    {
        return [
            ['section' => 'Payment Details', 'key' => 'payment_number', 'label' => 'Payment Number', 'required' => true],
            ['section' => 'Payment Details', 'key' => 'payment_date', 'label' => 'Payment Date', 'required' => true],
            ['section' => 'Payment Details', 'key' => 'branch', 'label' => 'Branch', 'required' => false],
            ['section' => 'Payment Details', 'key' => 'payment_mode', 'label' => 'Payment Mode', 'required' => false],
            ['section' => 'Payment Details', 'key' => 'paid_through', 'label' => 'Paid Through', 'required' => false],
            ['section' => 'Payment Details', 'key' => 'deposit_to', 'label' => 'Deposit To', 'required' => false],
            ['section' => 'Payment Details', 'key' => 'reference_number', 'label' => 'Reference#', 'required' => false],
            ['section' => 'Payment Details', 'key' => 'payment_currency', 'label' => 'Payment Made', 'required' => false],
            ['section' => 'Payment Details', 'key' => 'amount', 'label' => 'Amount', 'required' => true],
            ['section' => 'Payment Details', 'key' => 'unused_amount', 'label' => 'Unused Amount', 'required' => false],
            ['section' => 'Payment Details', 'key' => 'payment_type', 'label' => 'Payment Type', 'required' => false],
            ['section' => 'Payment Details', 'key' => 'status', 'label' => 'Status', 'required' => false],
            ['section' => 'Payment Details', 'key' => 'notes', 'label' => 'Notes', 'required' => false],
            ['section' => 'Contact Details', 'key' => 'vendor_name', 'label' => 'Vendor Name', 'required' => true],
            ['section' => 'Contact Details', 'key' => 'vendor_number', 'label' => 'Vendor Number', 'required' => false],
            ['section' => 'Tax Details', 'key' => 'tax_deducted', 'label' => 'Tax Deducted', 'required' => false],
            ['section' => 'Tax Details', 'key' => 'tds_name', 'label' => 'TDS Name', 'required' => false],
            ['section' => 'Tax Details', 'key' => 'tds_percentage', 'label' => 'TDS Percentage', 'required' => false],
            ['section' => 'Tax Details', 'key' => 'tds_amount', 'label' => 'TDS Amount', 'required' => false],
            ['section' => 'Bill Details', 'key' => 'bill_number', 'label' => 'Bill Number', 'required' => false],
            ['section' => 'Bill Details', 'key' => 'bill_date', 'label' => 'Bill Date', 'required' => false],
            ['section' => 'Bill Details', 'key' => 'bill_amount', 'label' => 'Bill Amount', 'required' => false],
            ['section' => 'Bill Details', 'key' => 'amount_applied', 'label' => 'Amount Applied', 'required' => false],
        ];
    }
    private function validateMapping(array $mapping, array $fieldDefs, bool $autoGenerate): array
    {
        $errors = [];
        $required = [];
        foreach ($fieldDefs as $field) {
            if (! empty($field['required'])) {
                $required[] = $field['key'];
            }
        }

        if ($autoGenerate) {
            $required = array_filter($required, static fn ($key) => $key !== 'payment_number');
        }

        foreach ($required as $key) {
            if (! isset($mapping[$key]) || $mapping[$key] === '') {
                $errors[] = 'Mapping missing for required field: ' . $this->labelForKey($key, $fieldDefs);
            }
        }

        return $errors;
    }

    private function validateRow(array $mapped, bool $autoGenerate): array
    {
        $errors = [];
        if (! $autoGenerate && trim((string) ($mapped['payment_number'] ?? '')) === '') {
            $errors[] = 'Payment Number is required';
        }

        if (trim((string) ($mapped['vendor_name'] ?? '')) === '' && trim((string) ($mapped['vendor_number'] ?? '')) === '') {
            $errors[] = 'Vendor Name or Vendor Number is required';
        }

        if ($this->normalizeDate((string) ($mapped['payment_date'] ?? '')) === '') {
            $errors[] = 'Invalid Payment Date';
        }

        if ($this->toNumber($mapped['amount'] ?? 0) <= 0) {
            $errors[] = 'Amount must be greater than 0';
        }

        return $errors;
    }

    private function normalizeMapping(array $mappingInput, array $headers, array $fieldDefs): array
    {
        $mapping = [];
        foreach ($fieldDefs as $def) {
            $key = (string) $def['key'];
            if (! array_key_exists($key, $mappingInput)) {
                continue;
            }
            $idx = (int) $mappingInput[$key];
            if ($idx >= 0 && isset($headers[$idx])) {
                $mapping[$key] = $idx;
            }
        }

        if ($mapping === []) {
            $mapping = $this->autoMap($headers, $fieldDefs);
        }

        return $mapping;
    }

    private function autoMap(array $headers, array $fieldDefs): array
    {
        $mapping = [];
        $normalizedHeaders = [];
        foreach ($headers as $idx => $header) {
            $normalizedHeaders[$idx] = $this->normalizeHeader((string) $header);
        }

        foreach ($fieldDefs as $def) {
            $fieldKey = (string) $def['key'];
            $candidates = [
                $this->normalizeHeader($fieldKey),
                $this->normalizeHeader((string) ($def['label'] ?? '')),
            ];
            foreach ((array) ($def['aliases'] ?? []) as $alias) {
                $candidates[] = $this->normalizeHeader((string) $alias);
            }
            $candidates = array_values(array_unique(array_filter($candidates, static fn ($v) => $v !== '')));

            foreach ($normalizedHeaders as $idx => $normalized) {
                if (in_array($normalized, $candidates, true)) {
                    $mapping[$fieldKey] = $idx;
                    break;
                }
            }
        }

        return $mapping;
    }

    private function normalizeHeader(string $value): string
    {
        return strtolower(trim(preg_replace('/[^a-z0-9]+/i', ' ', $value)));
    }

    private function mapRow(array $row, array $mapping, array $headers): array
    {
        $mapped = [];
        foreach ($mapping as $field => $index) {
            $mapped[$field] = isset($row[$index]) ? trim((string) $row[$index]) : '';
        }
        return $mapped;
    }

    private function importSessionKey(): string
    {
        return 'payment_import';
    }

    private function importBaseUrl(array $params = []): string
    {
        $url = base_url('index.php/purchase/payments/import');
        if ($params !== []) {
            $url .= '?' . http_build_query($params);
        }
        return $url;
    }

    private function readRows(string $path, string $ext, int $limit = 0, string $delimiterOption = "comma"): array
    {
        if (! is_file($path)) {
            return [];
        }

        if (in_array($ext, ['xls', 'xlsx'], true)) {
            return [];
        }

        $rows = [];
        $delimiter = $delimiterOption === 'tab' ? "\t" : ($delimiterOption === 'semicolon' ? ';' : ',');
        if (($handle = fopen($path, 'r')) !== false) {
            $header = fgetcsv($handle, 0, $delimiter);
            if (! $header) {
                fclose($handle);
                return [];
            }
            while (($data = fgetcsv($handle, 0, $delimiter)) !== false) {
                if ($data === [null] || $data === false) {
                    continue;
                }
                $rows[] = $data;
                if ($limit > 0 && count($rows) >= $limit) {
                    break;
                }
            }
            fclose($handle);
        }

        return $rows;
    }

    private function extractHeaders(string $path, string $ext, string $delimiterOption = "comma"): array
    {
        if (! is_file($path)) {
            return [];
        }

        if (in_array($ext, ['xls', 'xlsx'], true)) {
            return [];
        }
        $delimiter = $delimiterOption === 'tab' ? "\t" : ($delimiterOption === 'semicolon' ? ';' : ',');
        if (($handle = fopen($path, 'r')) !== false) {
            $headers = fgetcsv($handle, 0, $delimiter) ?: [];
            fclose($handle);
            return array_map('trim', $headers);
        }

        return [];
    }

    private function writeCsv(string $path, array $headers, array $rows): void
    {
        $handle = fopen($path, 'w');
        fputcsv($handle, $headers);
        foreach ($rows as $row) {
            fputcsv($handle, $row);
        }
        fclose($handle);
    }

    private function cleanupContextFile(array $context): void
    {
        if (! isset($context['path'])) {
            return;
        }
        $path = WRITEPATH . $context['path'];
        if (is_file($path)) {
            @unlink($path);
        }
    }

    private function normalizeDate(string $value): string
    {
        $value = trim($value);
        if ($value === '') {
            return '';
        }
        $value = str_replace('.', '/', $value);
        $formats = ['d/m/Y', 'm/d/Y', 'Y-m-d'];
        foreach ($formats as $format) {
            $dt = date_create_from_format($format, $value);
            if ($dt instanceof \DateTimeInterface) {
                return $dt->format('Y-m-d');
            }
        }
        $ts = strtotime($value);
        return $ts ? date('Y-m-d', $ts) : '';
    }

    private function formatDate(string $value): string
    {
        if ($value === '') {
            return '';
        }
        $ts = strtotime($value);
        return $ts ? date('d/m/Y', $ts) : $value;
    }

    private function toNumber($value): float
    {
        if (is_numeric($value)) {
            return (float) $value;
        }
        $clean = preg_replace('/[^0-9.\-]/', '', (string) $value);
        return $clean === '' ? 0.0 : (float) $clean;
    }

    private function normalizePaymentType(string $value): string
    {
        $value = strtolower(trim($value));
        if ($value === 'vendor_advance') {
            return 'vendor_advance';
        }
        return 'bill_payment';
    }

    private function normalizeStatus(string $value): string
    {
        $value = strtolower(trim($value));
        $allowed = ['draft', 'paid', 'void'];
        return in_array($value, $allowed, true) ? $value : 'paid';
    }

    private function labelForKey(string $key, array $fieldDefs): string
    {
        foreach ($fieldDefs as $field) {
            if ($field['key'] === $key) {
                return $field['label'];
            }
        }
        return $key;
    }

    private function generatePaymentNumber(): string
    {
        $last = $this->paymentModel->orderBy('id', 'desc')->first();
        $next = 1;
        if ($last && isset($last['payment_number']) && is_numeric($last['payment_number'])) {
            $next = (int) $last['payment_number'] + 1;
        }
        return (string) $next;
    }

    private function sortMap(): array
    {
        return [
            'payment_date' => 'vendor_payments.payment_date',
            'payment_number' => 'vendor_payments.payment_number',
            'reference_number' => 'vendor_payments.reference_number',
            'vendor_name' => 'vendors.name',
            'payment_mode' => 'vendor_payments.payment_mode',
            'amount' => 'vendor_payments.amount',
            'unused_amount' => 'vendor_payments.unused_amount',
            'created_time' => 'vendor_payments.created_at',
        ];
    }
}

















