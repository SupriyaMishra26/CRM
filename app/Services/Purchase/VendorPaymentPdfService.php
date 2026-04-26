<?php

namespace App\Services\Purchase;

use App\Models\Sales\SalesDocumentPreferenceModel;
use Dompdf\Dompdf;
use Dompdf\Options;

class VendorPaymentPdfService
{
    private SalesDocumentPreferenceModel $preferenceModel;

    public function __construct(?SalesDocumentPreferenceModel $preferenceModel = null)
    {
        $this->preferenceModel = $preferenceModel ?? new SalesDocumentPreferenceModel();
    }

    /**
     * @param array<string, mixed> $payment
     * @param array<int, array<string, mixed>> $allocations
     */
    public function generate(array $payment, array $allocations): string
    {
        try {
            $preferences = $this->preferenceModel->getOrCreate();
        } catch (\Throwable $e) {
            $preferences = $this->preferenceModel->defaults();
        }

        $viewData = [
            'payment'      => $payment,
            'allocations'  => $allocations,
            'preferences'  => $preferences,
            'logoDataUri'  => $this->assetDataUri((string) ($preferences['logo_path'] ?? '')),
        ];

        $html = view('purchase/payments/pdf', $viewData);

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

    private function assetDataUri(string $path): ?string
    {
        $path = trim($path);
        if ($path === '') {
            return null;
        }
        $full = rtrim(WRITEPATH, '/\\') . DIRECTORY_SEPARATOR . ltrim($path, '/\\');
        if (! is_file($full)) {
            return null;
        }
        $mime = mime_content_type($full) ?: 'image/png';
        $data = base64_encode((string) file_get_contents($full));
        return 'data:' . $mime . ';base64,' . $data;
    }
}

