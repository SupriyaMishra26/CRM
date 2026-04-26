<?php $this->extend('layouts/main'); ?>
<?php $this->section('content'); ?>

<?php
$vendor = is_array($vendor ?? null) ? $vendor : [];
?>

<div class="max-w-5xl mx-auto px-4 py-6">
  <div class="flex items-center justify-between mb-4">
    <div>
      <h1 class="text-2xl font-semibold text-gray-900"><?= esc((string) ($vendor['display_name'] ?? $vendor['name'] ?? 'Vendor')) ?></h1>
      <p class="text-sm text-gray-500">Vendor details</p>
    </div>
    <div class="flex items-center gap-2">
      <a href="<?= site_url('purchase/vendors/' . (int) ($vendor['id'] ?? 0) . '/edit') ?>" class="px-3 py-2 rounded-md bg-blue-600 text-white text-sm">Edit</a>
      <form method="post" action="<?= site_url('purchase/vendors/' . (int) ($vendor['id'] ?? 0) . '/delete') ?>" onsubmit="return confirm('Delete this vendor?');">
        <?= csrf_field() ?>
        <button type="submit" class="px-3 py-2 rounded-md border border-red-500 text-red-600 text-sm">Delete</button>
      </form>
    </div>
  </div>

  <div class="bg-white border border-gray-200 rounded-lg shadow-sm p-6">
    <div class="grid grid-cols-1 md:grid-cols-2 gap-4 text-sm">
      <div>
        <div class="text-gray-500">Email</div>
        <div class="text-gray-900"><?= esc((string) ($vendor['email'] ?? '-')) ?></div>
      </div>
      <div>
        <div class="text-gray-500">Phone</div>
        <div class="text-gray-900"><?= esc((string) ($vendor['phone'] ?? '-')) ?></div>
      </div>
      <div>
        <div class="text-gray-500">GSTIN</div>
        <div class="text-gray-900"><?= esc((string) ($vendor['gstin'] ?? '-')) ?></div>
      </div>
      <div>
        <div class="text-gray-500">Payment Terms</div>
        <div class="text-gray-900"><?= esc((string) ($vendor['payment_terms'] ?? '-')) ?></div>
      </div>
      <div class="md:col-span-2">
        <div class="text-gray-500">Address</div>
        <div class="text-gray-900 whitespace-pre-line"><?= esc((string) ($vendor['billing_address'] ?? '-')) ?></div>
      </div>
    </div>
  </div>
</div>

<?php $this->endSection(); ?>
