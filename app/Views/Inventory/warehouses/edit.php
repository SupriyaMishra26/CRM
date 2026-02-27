<?= $this->extend('layouts/main') ?>
<?= $this->section('content') ?>

<?= $this->include('Inventory/warehouses/_form', [
    'warehouse' => $warehouse ?? [],
    'isEdit'    => true,
    'action'    => site_url('inventory/warehouses/' . ($warehouse['id'] ?? 0)),
]) ?>

<?= $this->endSection() ?>
