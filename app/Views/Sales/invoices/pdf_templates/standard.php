<?php
$invoice = is_array($invoice ?? null) ? $invoice : [];
$docConfig = is_array($docConfig ?? null) ? $docConfig : [];
$preferences = is_array($preferences ?? null) ? $preferences : [];
$items = is_array($items ?? null) ? $items : [];
$customFields = is_array($customFields ?? null) ? $customFields : [];

$template = strtolower((string) ($template ?? 'classic'));
if (! in_array($template, ['classic', 'modern', 'compact'], true)) {
    $template = 'classic';
}

$fontFamily = (string) ($fontFamily ?? 'DejaVu Sans');
$primaryColor = (string) ($primaryColor ?? '#1D4ED8');
$docLabel = strtoupper((string) ($docConfig['singular'] ?? 'INVOICE'));
$partyLabel = (string) ($docConfig['party_label'] ?? 'Customer');
$partyTitle = in_array((string) ($docConfig['type'] ?? ''), ['bill', 'vendor_credit'], true) ? $partyLabel : 'Bill To';

$fmtDate = static function (?string $value): string {
    if (! is_string($value) || trim($value) === '') {
        return '-';
    }
    $ts = strtotime($value);
    return $ts === false ? $value : date('d/m/Y', $ts);
};

$fmtMoney = static function ($value): string {
    return number_format((float) $value, 2);
};

$showSignature = (int) ($preferences['show_signature'] ?? 1) === 1;
$showStamp = (int) ($preferences['show_stamp'] ?? 0) === 1;
$showQr = isset($showQr) ? (bool) $showQr : ((int) ($preferences['show_qr'] ?? 0) === 1);
$showTerms = (int) ($preferences['show_terms'] ?? 1) === 1;
$showDeclaration = (int) ($preferences['show_declaration'] ?? 1) === 1;
$qrDescription = trim((string) ($qrDescription ?? ($preferences['invoice_qr_description'] ?? 'Scan to Pay')));
$displayOrderNumber = trim((string) ($displayOrderNumber ?? ($invoice['order_number'] ?? '-')));
if ($displayOrderNumber === '') {
    $displayOrderNumber = '-';
}

$termsText = trim((string) ($invoice['terms_conditions'] ?? ''));
if ($termsText === '') {
    $termsText = trim((string) ($preferences['default_terms'] ?? ''));
}
$declarationText = trim((string) ($preferences['default_declaration'] ?? ''));

$lineItems = $items;
if ($lineItems === []) {
    $lineItems = [[
        'item_name' => 'No line items',
        'description' => '',
        'quantity' => 0,
        'rate' => 0,
        'tax_percent' => 0,
        'amount' => 0,
    ]];
}
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <style>
    @page { margin: 18mm 12mm 16mm 12mm; }
    body {
      margin: 0;
      color: #111827;
      font-family: <?= esc($fontFamily) ?>, DejaVu Sans, sans-serif;
      font-size: 11px;
      line-height: 1.4;
    }
    .sheet { width: 100%; }
    .header {
      border: 1px solid #D1D5DB;
      border-bottom: 2px solid <?= esc($primaryColor) ?>;
      padding: 10px 12px;
      margin-bottom: 10px;
    }
    .header-row {
      width: 100%;
      border-collapse: collapse;
    }
    .header-row td { vertical-align: top; }
    .brand-left { width: 58%; }
    .brand-right { width: 42%; text-align: right; }
    .logo { max-height: 42px; max-width: 190px; margin-bottom: 4px; }
    .company-name { font-weight: 700; font-size: 15px; margin-bottom: 2px; }
    .muted { color: #4B5563; }
    .doc-title {
      font-size: 20px;
      font-weight: 700;
      color: <?= esc($primaryColor) ?>;
      letter-spacing: 0.5px;
      margin: 0;
    }
    .meta {
      width: 100%;
      border-collapse: collapse;
      border: 1px solid #D1D5DB;
      margin-bottom: 10px;
    }
    .meta td {
      border: 1px solid #E5E7EB;
      padding: 6px 8px;
      vertical-align: top;
    }
    .meta .k { color: #6B7280; width: 120px; }
    .party {
      width: 100%;
      border-collapse: collapse;
      border: 1px solid #D1D5DB;
      margin-bottom: 10px;
    }
    .party td {
      border: 1px solid #E5E7EB;
      padding: 7px 8px;
      vertical-align: top;
      width: 50%;
    }
    .party-title {
      font-weight: 700;
      color: #111827;
      margin-bottom: 4px;
    }
    .items {
      width: 100%;
      border-collapse: collapse;
      border: 1px solid #D1D5DB;
    }
    .items th {
      background: <?= $template === 'modern' ? esc($primaryColor) : '#111827' ?>;
      color: #FFFFFF;
      padding: 6px 7px;
      font-size: 10px;
      text-transform: uppercase;
      letter-spacing: 0.35px;
      border: 1px solid #D1D5DB;
      text-align: left;
    }
    .items td {
      border: 1px solid #E5E7EB;
      padding: 6px 7px;
      vertical-align: top;
    }
    .text-right { text-align: right; }
    .text-center { text-align: center; }
    .totals {
      width: 100%;
      border-collapse: collapse;
      margin-top: 8px;
      border: 1px solid #D1D5DB;
    }
    .totals td {
      border: 1px solid #E5E7EB;
      padding: 6px 8px;
    }
    .totals .label { width: 82%; text-align: right; color: #374151; }
    .totals .value { width: 18%; text-align: right; }
    .totals .grand td {
      font-weight: 700;
      font-size: 12px;
      border-top: 2px solid #9CA3AF;
    }
    .foot-grid {
      width: 100%;
      border-collapse: collapse;
      margin-top: 12px;
    }
    .foot-grid td {
      vertical-align: top;
      width: 50%;
      padding: 0 6px 0 0;
    }
    .block-title {
      font-weight: 700;
      color: #111827;
      margin-bottom: 3px;
    }
    .box {
      border: 1px solid #D1D5DB;
      border-radius: 4px;
      padding: 8px;
      min-height: 60px;
    }
    .signature-wrap {
      text-align: right;
      margin-top: 14px;
    }
    .signature-img { max-height: 54px; max-width: 180px; }
    .stamp-img { max-height: 78px; max-width: 110px; margin-right: 8px; vertical-align: middle; }
    .qr-img { max-height: 92px; max-width: 92px; }
    .small { font-size: 10px; }
    .bank-details { white-space: pre-wrap; }
  </style>
</head>
<body>
  <div class="sheet">
    <div class="header">
      <table class="header-row">
        <tr>
          <td class="brand-left">
            <?php if (! empty($logoDataUri)): ?>
              <img src="<?= esc((string) $logoDataUri, 'attr') ?>" alt="Logo" class="logo">
            <?php endif; ?>
            <div class="company-name"><?= esc((string) ($preferences['company_name'] ?? '')) ?></div>
            <?php if (trim((string) ($preferences['company_address'] ?? '')) !== ''): ?>
              <div class="muted small"><?= nl2br(esc((string) ($preferences['company_address'] ?? ''))) ?></div>
            <?php endif; ?>
            <div class="muted small">
              <?php if (trim((string) ($preferences['company_email'] ?? '')) !== ''): ?><?= esc((string) ($preferences['company_email'] ?? '')) ?><?php endif; ?>
              <?php if (trim((string) ($preferences['company_phone'] ?? '')) !== ''): ?> | <?= esc((string) ($preferences['company_phone'] ?? '')) ?><?php endif; ?>
            </div>
            <div class="muted small">
              <?php if (trim((string) ($preferences['gstin'] ?? '')) !== ''): ?>GSTIN: <?= esc((string) ($preferences['gstin'] ?? '')) ?><?php endif; ?>
              <?php if (trim((string) ($preferences['pan'] ?? '')) !== ''): ?> | PAN: <?= esc((string) ($preferences['pan'] ?? '')) ?><?php endif; ?>
            </div>
          </td>
          <td class="brand-right">
            <p class="doc-title"><?= esc($docLabel) ?></p>
            <div class="small muted">No: <?= esc((string) ($invoice['invoice_number'] ?? '-')) ?></div>
          </td>
        </tr>
      </table>
    </div>

    <table class="meta">
      <tr>
        <td><span class="k">Document No</span><br><strong><?= esc((string) ($invoice['invoice_number'] ?? '-')) ?></strong></td>
        <td><span class="k">Date</span><br><strong><?= esc($fmtDate((string) ($invoice['invoice_date'] ?? ''))) ?></strong></td>
        <td><span class="k">Due Date</span><br><strong><?= esc($fmtDate((string) ($invoice['due_date'] ?? ''))) ?></strong></td>
        <td><span class="k">Terms</span><br><strong><?= esc((string) ($invoice['payment_terms'] ?? '-')) ?></strong></td>
      </tr>
      <tr>
        <td><span class="k">Order No</span><br><strong><?= esc($displayOrderNumber) ?></strong></td>
        <td><span class="k">Reference No</span><br><strong><?= esc((string) ($invoice['reference_number'] ?? '-')) ?></strong></td>
        <td><span class="k">Branch</span><br><strong><?= esc((string) ($invoice['branch'] ?? '-')) ?></strong></td>
        <td><span class="k">Status</span><br><strong><?= esc(strtoupper((string) ($invoice['status'] ?? 'draft'))) ?></strong></td>
      </tr>
    </table>

    <?php if (! empty($customFields ?? [])): ?>
      <table class="meta">
        <tr>
          <?php foreach ($customFields as $index => $field): ?>
            <?php if ($index > 0 && $index % 4 === 0): ?>
              </tr><tr>
            <?php endif; ?>
            <td>
              <span class="k"><?= esc((string) ($field['label'] ?? '')) ?></span><br>
              <strong><?= esc((string) ($field['value'] ?? '-')) ?></strong>
            </td>
          <?php endforeach; ?>
        </tr>
      </table>
    <?php endif; ?>

    <table class="party">
      <tr>
        <td>
          <div class="party-title"><?= esc($partyTitle) ?></div>
          <div><strong><?= esc((string) ($invoice['customer_name'] ?? '-')) ?></strong></div>
          <?php if (trim((string) ($invoice['customer_notes'] ?? '')) !== ''): ?>
            <div class="muted small"><?= nl2br(esc((string) ($invoice['customer_notes'] ?? ''))) ?></div>
          <?php endif; ?>
        </td>
        <td>
          <div class="party-title">Details</div>
          <div class="small muted">
            Salesperson: <?= esc((string) ($invoice['salesperson_name'] ?? '-')) ?><br>
            Subject: <?= esc((string) ($invoice['subject'] ?? '-')) ?>
          </div>
        </td>
      </tr>
    </table>

    <table class="items">
      <thead>
        <tr>
          <th style="width:32px">#</th>
          <th>Item & Description</th>
          <th class="text-center" style="width:56px">Qty</th>
          <th class="text-right" style="width:84px">Rate</th>
          <th class="text-right" style="width:64px">Tax %</th>
          <th class="text-right" style="width:92px">Amount</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($lineItems as $idx => $item): ?>
          <tr>
            <td class="text-center"><?= (int) $idx + 1 ?></td>
            <td>
              <strong><?= esc((string) ($item['item_name'] ?? 'Item')) ?></strong>
              <?php if (trim((string) ($item['description'] ?? '')) !== ''): ?>
                <div class="muted small"><?= nl2br(esc((string) ($item['description'] ?? ''))) ?></div>
              <?php endif; ?>
            </td>
            <td class="text-center"><?= esc($fmtMoney($item['quantity'] ?? 0)) ?></td>
            <td class="text-right"><?= esc($fmtMoney($item['rate'] ?? 0)) ?></td>
            <td class="text-right"><?= esc($fmtMoney($item['tax_percent'] ?? 0)) ?></td>
            <td class="text-right"><?= esc($fmtMoney($item['amount'] ?? 0)) ?></td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>

    <table class="totals">
      <tr><td class="label">Sub Total</td><td class="value"><?= esc($fmtMoney($invoice['sub_total'] ?? 0)) ?></td></tr>
      <tr><td class="label">Discount</td><td class="value"><?= esc($fmtMoney($invoice['discount_amount'] ?? 0)) ?></td></tr>
      <tr><td class="label">TDS/TCS</td><td class="value"><?= esc($fmtMoney($invoice['tds_tcs_amount'] ?? 0)) ?></td></tr>
      <tr><td class="label">Adjustment</td><td class="value"><?= esc($fmtMoney($invoice['adjustment_amount'] ?? 0)) ?></td></tr>
      <tr><td class="label">Round Off</td><td class="value"><?= esc($fmtMoney($invoice['round_off_amount'] ?? 0)) ?></td></tr>
      <tr class="grand"><td class="label">Total Amount</td><td class="value"><?= esc($fmtMoney($invoice['total_amount'] ?? 0)) ?></td></tr>
      <tr><td class="label"><strong>Balance Due</strong></td><td class="value"><strong><?= esc($fmtMoney($invoice['balance_due'] ?? 0)) ?></strong></td></tr>
    </table>

    <table class="foot-grid">
      <tr>
        <td>
          <?php if ($showTerms): ?>
            <div class="block-title">Terms & Conditions</div>
            <div class="box small"><?= nl2br(esc($termsText !== '' ? $termsText : '-')) ?></div>
          <?php endif; ?>
        </td>
        <td>
          <?php if (trim((string) ($preferences['bank_details'] ?? '')) !== ''): ?>
            <div class="block-title">Bank Details</div>
            <div class="box small bank-details"><?= nl2br(esc((string) ($preferences['bank_details'] ?? ''))) ?></div>
          <?php endif; ?>

          <div class="signature-wrap">
            <?php if ($showStamp && ! empty($stampDataUri)): ?>
              <img src="<?= esc((string) $stampDataUri, 'attr') ?>" class="stamp-img" alt="Stamp">
            <?php endif; ?>
            <?php if ($showSignature && ! empty($signatureDataUri)): ?>
              <img src="<?= esc((string) $signatureDataUri, 'attr') ?>" class="signature-img" alt="Signature">
            <?php endif; ?>
            <?php if ($showQr && ! empty($qrDataUri)): ?>
              <div style="margin-top:6px;">
                <img src="<?= esc((string) $qrDataUri, 'attr') ?>" class="qr-img" alt="QR">
                <?php if ($qrDescription !== ''): ?><div class="small muted"><?= esc($qrDescription) ?></div><?php endif; ?>
              </div>
            <?php endif; ?>
            <div class="small muted" style="margin-top:4px;">Authorized Signatory</div>
          </div>
        </td>
      </tr>
    </table>

    <?php if ($showDeclaration && $declarationText !== ''): ?>
      <div style="margin-top: 10px;" class="small">
        <strong>Declaration:</strong><br>
        <?= nl2br(esc($declarationText)) ?>
      </div>
    <?php endif; ?>
  </div>
</body>
</html>
