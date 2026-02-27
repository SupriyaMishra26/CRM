<!-- app/Views/inventory/items/create.php -->
<?= $this->extend('layouts/main') ?>
<?= $this->section('content') ?>

<?= $this->include('Inventory/items/_form', [
    'item'   => $item ?? [],
    'isEdit' => false,
    'action' => site_url('inventory/items'),
    'warehouses' => $warehouses ?? [],
    'formOptions' => $formOptions ?? [],
    'itemPreferences' => $itemPreferences ?? [],
    'trackInventoryLocked' => $trackInventoryLocked ?? false,
]) ?>

<?= $this->endSection() ?>
