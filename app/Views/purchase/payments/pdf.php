<?php
$payment = is_array($payment ?? null) ? $payment : [];
$allocations = is_array($allocations ?? null) ? $allocations : [];
$preferences = is_array($preferences ?? null) ? $preferences : [];

$companyName = (string) ($preferences['company_name'] ?? '');
$companyAddress = (string) ($preferences['company_address'] ?? '');
$companyEmail = (string) ($preferences['company_email'] ?? '');
$companyPhone = (string) ($preferences['company_phone'] ?? '');
$logoDataUri = (string) ($logoDataUri ?? '');

$paymentNumber = (string) ($payment['payment_number'] ?? '-');
$paymentDate = ! empty($payment['payment_date']) ? date('d/m/Y', strtotime((string) $payment['payment_date'])) : '-';
$vendorName = (string) ($payment['vendor_name'] ?? '-');
$mode = (string) ($payment['payment_mode'] ?? '-');
$paidThrough = (string) ($payment['paid_through'] ?? '-');
$reference = (string) ($payment['reference_number'] ?? '-');
$amount = (float) ($payment['amount'] ?? 0);
$unused = (float) ($payment['unused_amount'] ?? 0);
?>
<!DOCTYPE html>
<html>
<head>
  <meta charset="utf-8">
  <style>
    body { font-family: DejaVu Sans, sans-serif; color: #111827; font-size: 12px; }
    .header { display: flex; justify-content: space-between; gap: 16px; margin-bottom: 16px; }
    .logo { max-height: 60px; }
    .company { text-align: right; }
    .title { font-size: 18px; font-weight: 700; margin: 0 0 12px; }
    .meta { border: 1px solid #e5e7eb; padding: 10px; border-radius: 6px; margin-bottom: 12px; }
    .meta-row { display: flex; justify-content: space-between; padding: 4px 0; }
    .meta-row span { color: #6b7280; }
    table { width: 100%; border-collapse: collapse; margin-top: 8px; }
    th, td { border-bottom: 1px solid #e5e7eb; padding: 6px; text-align: left; }
    th { background: #f8fafc; color: #6b7280; font-weight: 600; }
    .text-right { text-align: right; }
    .totals { margin-top: 12px; text-align: right; }
    .totals div { margin: 2px 0; }
  </style>
</head>
<body>
  <div class="header">
    <div>
      <?php if ($logoDataUri !== ''): ?>
        <img src="<?= esc($logoDataUri, 'attr') ?>" class="logo" alt="Logo">
      <?php endif; ?>
    </div>
    <div class="company">
      <div class="title">PAYMENTS MADE</div>
      <?php if ($companyName !== ''): ?><div><?= esc($companyName) ?></div><?php endif; ?>
      <?php if ($companyAddress !== ''): ?><div><?= esc($companyAddress) ?></div><?php endif; ?>
      <?php if ($companyEmail !== ''): ?><div><?= esc($companyEmail) ?></div><?php endif; ?>
      <?php if ($companyPhone !== ''): ?><div><?= esc($companyPhone) ?></div><?php endif; ?>
    </div>
  </div>

  <div class="meta">
    <div class="meta-row"><span>Payment #</span><strong><?= esc($paymentNumber) ?></strong></div>
    <div class="meta-row"><span>Payment Date</span><strong><?= esc($paymentDate) ?></strong></div>
    <div class="meta-row"><span>Vendor</span><strong><?= esc($vendorName) ?></strong></div>
    <div class="meta-row"><span>Payment Mode</span><strong><?= esc($mode) ?></strong></div>
    <div class="meta-row"><span>Paid Through</span><strong><?= esc($paidThrough) ?></strong></div>
    <div class="meta-row"><span>Reference #</span><strong><?= esc($reference) ?></strong></div>
  </div>

  <table>
    <thead>
      <tr>
        <th>Bill #</th>
        <th>Date</th>
        <th class="text-right">Amount Due</th>
        <th class="text-right">Applied</th>
      </tr>
    </thead>
    <tbody>
      <?php if ($allocations === []): ?>
        <tr><td colspan="4">No allocations.</td></tr>
      <?php else: ?>
        <?php foreach ($allocations as $allocation): ?>
          <tr>
            <td><?= esc((string) ($allocation['bill_number'] ?? '-')) ?></td>
            <td><?= esc(! empty($allocation['bill_date']) ? date('d/m/Y', strtotime((string) $allocation['bill_date'])) : '-') ?></td>
            <td class="text-right">Rs.<?= number_format((float) ($allocation['amount_due'] ?? 0), 2) ?></td>
            <td class="text-right">Rs.<?= number_format((float) ($allocation['amount_applied'] ?? 0), 2) ?></td>
          </tr>
        <?php endforeach; ?>
      <?php endif; ?>
    </tbody>
  </table>

  <div class="totals">
    <div>Amount Paid: <strong>Rs.<?= number_format($amount, 2) ?></strong></div>
    <div>Unused Amount: <strong>Rs.<?= number_format($unused, 2) ?></strong></div>
  </div>
</body>
</html>
