<?php

namespace App\Services\Sales;

use App\Models\Sales\SalesDocumentPreferenceModel;
use Dompdf\Dompdf;
use Dompdf\Options;

class InvoicePdfService
{
    private SalesDocumentPreferenceModel $preferenceModel;

    public function __construct(?SalesDocumentPreferenceModel $preferenceModel = null)
    {
        $this->preferenceModel = $preferenceModel ?? new SalesDocumentPreferenceModel();
    }

    public function generate(array $invoice, array $docConfig): string
    {
        try {
            $preferences = $this->preferenceModel->getOrCreate();
        } catch (\Throwable $e) {
            $preferences = $this->preferenceModel->defaults();
        }
        $template = $this->normalizeTemplate((string) ($preferences['template_name'] ?? 'classic'));
        $fontFamily = trim((string) ($preferences['font_family'] ?? ''));
        if ($fontFamily === '') {
            $fontFamily = 'DejaVu Sans';
        }

        $customFieldDefinitions = $this->normalizeCustomFieldDefinitions($preferences['custom_fields_json'] ?? null);
        $customFieldValues = $this->decodeCustomFieldValues($invoice['custom_fields_json'] ?? null);
        $customFieldDisplay = $this->buildCustomFieldDisplay($customFieldDefinitions, $customFieldValues);

        $items = is_array($invoice['items'] ?? null) ? $invoice['items'] : [];
        $hideZeroValueLineItems = (int) ($preferences['hide_zero_value_line_items'] ?? 0) === 1;
        $invoiceTotal = (float) ($invoice['total_amount'] ?? 0);
        if ($hideZeroValueLineItems && abs($invoiceTotal) > 0.00001) {
            $items = array_values(array_filter($items, static function ($item): bool {
                if (! is_array($item)) {
                    return false;
                }
                return abs((float) ($item['amount'] ?? 0)) > 0.00001;
            }));
        }

        $orderNumberMode = strtolower(trim((string) ($preferences['invoice_order_number_mode'] ?? 'sales_order_number')));
        $displayOrderNumber = trim((string) ($invoice['order_number'] ?? ''));
        if ($orderNumberMode === 'sales_order_reference_number') {
            $displayOrderNumber = trim((string) ($invoice['reference_number'] ?? ''));
            if ($displayOrderNumber === '') {
                $displayOrderNumber = trim((string) ($invoice['order_number'] ?? ''));
            }
        }
        if ($displayOrderNumber === '') {
            $displayOrderNumber = '-';
        }

        $storedQrDataUri = $this->assetDataUri((string) ($preferences['qr_path'] ?? ''));
        $invoiceQrDescription = trim((string) ($preferences['invoice_qr_description'] ?? 'Scan to Pay'));
        $showQr = (int) ($preferences['invoice_qr_enabled'] ?? 0) === 1 || (int) ($preferences['show_qr'] ?? 0) === 1;
        $qrDataUri = $storedQrDataUri;
        if ($showQr && $qrDataUri === null) {
            $qrDataUri = $this->dynamicQrSource($preferences, $invoice, $invoiceQrDescription);
        }
        $documentNumber = trim((string) ($invoice['invoice_number'] ?? '-'));
        if ($documentNumber === '') {
            $documentNumber = '-';
        }

        $viewData = [
            'invoice'      => $invoice,
            'docConfig'    => $docConfig,
            'items'        => $items,
            'documentType' => strtoupper((string) ($docConfig['singular'] ?? 'Invoice')),
            'documentNo'   => $documentNumber,
            'preferences'  => $preferences,
            'template'     => $template,
            'fontFamily'   => $fontFamily,
            'primaryColor' => $this->sanitizeColor((string) ($preferences['primary_color'] ?? '#1d4ed8')),
            'logoDataUri'      => $this->assetDataUri((string) ($preferences['logo_path'] ?? '')),
            'signatureDataUri' => $this->assetDataUri((string) ($preferences['signature_path'] ?? '')),
            'stampDataUri'     => $this->assetDataUri((string) ($preferences['stamp_path'] ?? '')),
            'qrDataUri'        => $qrDataUri,
            'showQr'           => $showQr,
            'qrDescription'    => $invoiceQrDescription !== '' ? $invoiceQrDescription : 'Scan to Pay',
            'displayOrderNumber' => $displayOrderNumber,
            'customFields'     => $customFieldDisplay,
        ];

        $html = view('sales/invoices/pdf_templates/standard', $viewData);

        $options = new Options();
        $options->set('isHtml5ParserEnabled', true);
        $options->set('isRemoteEnabled', true);
        $options->set('defaultFont', 'DejaVu Sans');

        $dompdf = new Dompdf($options);
        $dompdf->loadHtml($html, 'UTF-8');
        $dompdf->setPaper('A4', 'portrait');
        $dompdf->render();

        return $dompdf->output();
    }

    private function normalizeTemplate(string $value): string
    {
        $value = strtolower(trim($value));
        if (! in_array($value, ['classic', 'modern', 'compact'], true)) {
            return 'classic';
        }
        return $value;
    }

    private function sanitizeColor(string $value): string
    {
        $value = trim($value);
        if (preg_match('/^#[0-9a-fA-F]{6}$/', $value) === 1) {
            return strtoupper($value);
        }
        return '#1D4ED8';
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
        foreach ($raw as $entry) {
            if (! is_array($entry)) {
                continue;
            }
            $label = trim((string) ($entry['label'] ?? ''));
            $key = trim((string) ($entry['key'] ?? ''));
            if ($label === '' || $key === '') {
                continue;
            }
            $type = strtolower(trim((string) ($entry['type'] ?? 'text')));
            if (! in_array($type, $allowedTypes, true)) {
                $type = 'text';
            }
            $definitions[] = [
                'key' => $key,
                'label' => $label,
                'type' => $type,
                'required' => (int) ($entry['required'] ?? 0) === 1,
                'options' => [],
            ];
        }
        return $definitions;
    }

    /**
     * @param mixed $raw
     * @return array<string, mixed>
     */
    private function decodeCustomFieldValues($raw): array
    {
        if (! is_string($raw) || trim($raw) === '') {
            return [];
        }
        $decoded = json_decode($raw, true);
        return is_array($decoded) ? $decoded : [];
    }

    /**
     * @param array<int, array{key:string,label:string,type:string,required:bool,options:array<int,string>}> $definitions
     * @param array<string, mixed> $values
     * @return array<int, array{label:string,value:string}>
     */
    private function buildCustomFieldDisplay(array $definitions, array $values): array
    {
        $rows = [];
        foreach ($definitions as $def) {
            $key = (string) ($def['key'] ?? '');
            if ($key === '') {
                continue;
            }
            $label = (string) ($def['label'] ?? $key);
            $value = $values[$key] ?? '';
            if (is_array($value)) {
                $value = implode(', ', array_map('strval', $value));
            }
            $value = trim((string) $value);
            if ($value === '') {
                continue;
            }
            $rows[] = [
                'label' => $label,
                'value' => $value,
            ];
        }
        return $rows;
    }

    private function assetDataUri(string $storedPath): ?string
    {
        $storedPath = trim($storedPath);
        if ($storedPath === '') {
            return null;
        }

        $absolute = WRITEPATH . ltrim(str_replace(['/', '\\'], DIRECTORY_SEPARATOR, $storedPath), DIRECTORY_SEPARATOR);
        if (! is_file($absolute) || ! is_readable($absolute)) {
            return null;
        }

        $bytes = @file_get_contents($absolute);
        if ($bytes === false) {
            return null;
        }

        $ext = strtolower(pathinfo($absolute, PATHINFO_EXTENSION));
        $mime = match ($ext) {
            'png'  => 'image/png',
            'jpg', 'jpeg' => 'image/jpeg',
            'svg'  => 'image/svg+xml',
            'webp' => 'image/webp',
            default => 'application/octet-stream',
        };

        return 'data:' . $mime . ';base64,' . base64_encode($bytes);
    }

    private function dynamicQrSource(array $preferences, array $invoice, string $description): ?string
    {
        $qrType = strtolower(trim((string) ($preferences['invoice_qr_type'] ?? 'upi_id')));
        if ($qrType !== 'upi_id') {
            return null;
        }

        $upiId = trim((string) ($preferences['invoice_qr_upi_id'] ?? ''));
        if ($upiId === '' || preg_match('/^[A-Za-z0-9._\\-]{2,}@[A-Za-z]{2,}$/', $upiId) !== 1) {
            return null;
        }

        $params = [
            'pa' => $upiId,
            'pn' => trim((string) ($preferences['company_name'] ?? '')),
            'tn' => trim($description) !== '' ? trim($description) : 'Invoice Payment',
        ];
        $amount = (float) ($invoice['total_amount'] ?? 0);
        if ($amount > 0) {
            $params['am'] = number_format($amount, 2, '.', '');
        }
        $payload = 'upi://pay?' . http_build_query($params, '', '&', PHP_QUERY_RFC3986);

        return 'https://quickchart.io/qr?size=200&text=' . rawurlencode($payload);
    }
}
