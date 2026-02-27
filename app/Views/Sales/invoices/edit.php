<?= $this->extend('layouts/main') ?>
<?= $this->section('content') ?>

<?= $this->include('Sales/invoices/_form', [
    'invoice' => $invoice ?? [],
    'lines'   => $lines ?? [],
    'items'   => $items ?? [],
    'isEdit'  => true,
    'action'  => site_url('sales/invoices/' . ($invoice['id'] ?? 0)),
]) ?>

<?= $this->endSection() ?>
