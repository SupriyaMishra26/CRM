<?php $this->extend('layouts/main'); ?>
<?php $this->section('content'); ?>

<?php
$vendor = is_array($vendor ?? null) ? $vendor : null;
$isEdit = (bool) ($isEdit ?? false);
$formAction = (string) ($formAction ?? site_url('purchase/vendors'));
?>

<div class="max-w-4xl mx-auto px-4 py-6">
  <div class="flex items-center justify-between mb-4">
    <div>
      <h1 class="text-2xl font-semibold text-gray-900"><?= $isEdit ? 'Edit Vendor' : 'New Vendor' ?></h1>
      <p class="text-sm text-gray-500">Store vendor details for bills and vendor credits.</p>
    </div>
  </div>

  <?php if (session('error')): ?>
    <div class="mb-4 rounded-md bg-red-50 px-4 py-3 text-sm text-red-700"><?= esc((string) session('error')) ?></div>
  <?php endif; ?>

  <form method="post" action="<?= esc($formAction, 'attr') ?>" class="bg-white border border-gray-200 rounded-lg shadow-sm p-6 space-y-4">
    <?= csrf_field() ?>
    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
      <div>
        <label class="block text-sm font-medium text-gray-700">Vendor Name <span class="text-red-600">*</span></label>
        <input type="text" name="name" value="<?= esc((string) old('name', $vendor['name'] ?? '')) ?>" class="mt-1 w-full rounded-md border border-gray-300 px-3 py-2 text-sm" required>
      </div>
      <div>
        <label class="block text-sm font-medium text-gray-700">Display Name</label>
        <input type="text" name="display_name" value="<?= esc((string) old('display_name', $vendor['display_name'] ?? '')) ?>" class="mt-1 w-full rounded-md border border-gray-300 px-3 py-2 text-sm">
      </div>
      <div>
        <label class="block text-sm font-medium text-gray-700">Email</label>
        <input type="email" name="email" value="<?= esc((string) old('email', $vendor['email'] ?? '')) ?>" class="mt-1 w-full rounded-md border border-gray-300 px-3 py-2 text-sm">
      </div>
      <div>
        <label class="block text-sm font-medium text-gray-700">Phone</label>
        <input type="text" name="phone" value="<?= esc((string) old('phone', $vendor['phone'] ?? '')) ?>" class="mt-1 w-full rounded-md border border-gray-300 px-3 py-2 text-sm">
      </div>
      <div>
        <label class="block text-sm font-medium text-gray-700">GSTIN</label>
        <input type="text" name="gstin" value="<?= esc((string) old('gstin', $vendor['gstin'] ?? '')) ?>" class="mt-1 w-full rounded-md border border-gray-300 px-3 py-2 text-sm">
      </div>
      <div>
        <label class="block text-sm font-medium text-gray-700">Payment Terms</label>
        <input type="text" name="payment_terms" value="<?= esc((string) old('payment_terms', $vendor['payment_terms'] ?? '')) ?>" class="mt-1 w-full rounded-md border border-gray-300 px-3 py-2 text-sm">
      </div>
    </div>

    <div>
      <label class="block text-sm font-medium text-gray-700">Address</label>
      <textarea name="billing_address" rows="3" class="mt-1 w-full rounded-md border border-gray-300 px-3 py-2 text-sm"><?= esc((string) old('billing_address', $vendor['billing_address'] ?? '')) ?></textarea>
    </div>

    <div class="flex items-center gap-3">
      <button type="submit" class="px-4 py-2 rounded-md bg-emerald-600 text-white text-sm"><?= $isEdit ? 'Update' : 'Save' ?></button>
      <a href="<?= site_url('purchase/vendors') ?>" class="px-4 py-2 rounded-md border border-gray-300 text-sm">Cancel</a>
    </div>
  </form>
</div>

<?php $this->endSection(); ?>
