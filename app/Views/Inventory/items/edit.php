<?= $this->extend('layouts/main') ?>
<?= $this->section('content') ?>

<?= $this->include('Inventory/items/_form', [
    'item'   => $item ?? [],
    'isEdit' => true,
    'action' => site_url('inventory/items/' . ($item['id'] ?? 0)),
    'warehouses' => $warehouses ?? [],
    'formOptions' => $formOptions ?? [],
    'itemPreferences' => $itemPreferences ?? [],
    'trackInventoryLocked' => $trackInventoryLocked ?? false,
]) ?>

<?= $this->endSection() ?>
