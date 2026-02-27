<?= $this->extend('layouts/main') ?>
<?= $this->section('content') ?>

<?= $this->include('Sales/invoices/_form', [
    'invoice' => $invoice ?? [],
    'lines'   => $lines ?? [],
    'items'   => $items ?? [],
    'isEdit'  => false,
    'action'  => site_url('sales/invoices'),
]) ?>

<?= $this->endSection() ?>
