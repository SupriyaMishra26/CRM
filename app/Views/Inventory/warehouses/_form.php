<?php
$warehouse = $warehouse ?? [];
$isEdit = $isEdit ?? ! empty($warehouse['id']);
$action = $action ?? ($isEdit ? site_url('inventory/warehouses/' . $warehouse['id']) : site_url('inventory/warehouses'));
$errors = session('errors') ?? [];
?>

<div class="max-w-3xl mx-auto space-y-6">
  <div class="flex items-center justify-between">
    <h1 class="text-xl font-semibold text-gray-900"><?= $isEdit ? 'Edit Warehouse' : 'New Warehouse' ?></h1>
    <a href="<?= site_url('inventory/warehouses') ?>" class="h-8 px-3 text-xs rounded-md border border-gray-200 text-gray-600 hover:bg-gray-50">Back</a>
  </div>

  <form action="<?= $action ?>" method="post" class="space-y-4 bg-white p-5 rounded-xl border border-gray-100 shadow-sm">
    <?= csrf_field() ?>

    <div class="space-y-1">
      <label class="text-xs font-medium text-gray-700">Name *</label>
      <input type="text" name="name" required value="<?= esc(old('name', $warehouse['name'] ?? '')) ?>" class="w-full h-9 px-3 text-xs rounded-md border border-gray-200">
      <?php if (isset($errors['name'])): ?><p class="text-[11px] text-red-600"><?= esc($errors['name']) ?></p><?php endif; ?>
    </div>

    <div class="space-y-1">
      <label class="text-xs font-medium text-gray-700">Code</label>
      <input type="text" name="code" value="<?= esc(old('code', $warehouse['code'] ?? '')) ?>" class="w-full h-9 px-3 text-xs rounded-md border border-gray-200">
    </div>

    <div class="space-y-1">
      <label class="text-xs font-medium text-gray-700">Address</label>
      <textarea name="address" rows="3" class="w-full px-3 py-2 text-xs rounded-md border border-gray-200"><?= esc(old('address', $warehouse['address'] ?? '')) ?></textarea>
    </div>

    <label class="inline-flex items-center gap-2 text-xs text-gray-700">
      <input type="checkbox" name="is_default" value="1" class="h-3 w-3" <?= ! empty(old('is_default', $warehouse['is_default'] ?? 0)) ? 'checked' : '' ?>>
      Set as default warehouse
    </label>

    <div class="pt-3 border-t border-gray-100 flex justify-end gap-2">
      <a href="<?= site_url('inventory/warehouses') ?>" class="h-8 px-3 text-xs rounded-md border border-gray-200 text-gray-600 hover:bg-gray-50">Cancel</a>
      <button type="submit" class="h-8 px-4 text-xs rounded-md bg-blue-600 text-white hover:bg-blue-700"><?= $isEdit ? 'Update' : 'Save' ?></button>
    </div>
  </form>
</div>
