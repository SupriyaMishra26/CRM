<?= $this->extend('layouts/main') ?>
<?= $this->section('content') ?>

<?= $this->include('Inventory/warehouses/_form', [
    'warehouse' => $warehouse ?? [],
    'isEdit'    => false,
    'action'    => site_url('inventory/warehouses'),
]) ?>

<?= $this->endSection() ?>
