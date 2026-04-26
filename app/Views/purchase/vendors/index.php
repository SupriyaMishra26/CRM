<?php $this->extend('layouts/main'); ?>
<?php $this->section('content'); ?>

<?php
$vendors = is_array($vendors ?? null) ? $vendors : [];
$search = (string) ($search ?? '');
?>

<div class="max-w-6xl mx-auto px-4 py-6">
  <div class="flex flex-col gap-4 md:flex-row md:items-center md:justify-between">
    <div>
      <h1 class="text-2xl font-semibold text-gray-900">Vendors</h1>
      <p class="text-sm text-gray-500">Manage vendors used in bills and vendor credits.</p>
    </div>
    <div class="flex gap-2">
      <form method="get" action="<?= site_url('purchase/vendors') ?>" class="flex items-center gap-2">
        <input type="text" name="search" value="<?= esc($search) ?>" placeholder="Search vendors"
          class="h-9 w-64 rounded-md border border-gray-300 px-3 text-sm">
        <button type="submit" class="h-9 px-4 rounded-md bg-gray-900 text-white text-sm">Search</button>
      </form>
      <a href="<?= site_url('purchase/vendors/new') ?>" class="h-9 px-4 rounded-md bg-emerald-600 text-white text-sm inline-flex items-center">+ New</a>
    </div>
  </div>

  <div class="mt-6 bg-white border border-gray-200 rounded-lg shadow-sm overflow-hidden">
    <table class="min-w-full text-sm">
      <thead class="bg-gray-50 text-gray-600 uppercase text-xs tracking-wide">
        <tr>
          <th class="px-4 py-3 text-left">Vendor Name</th>
          <th class="px-4 py-3 text-left">Email</th>
          <th class="px-4 py-3 text-left">Phone</th>
          <th class="px-4 py-3 text-left">GSTIN</th>
          <th class="px-4 py-3 text-left">Payment Terms</th>
          <th class="px-4 py-3 text-right">Actions</th>
        </tr>
      </thead>
      <tbody class="divide-y divide-gray-100">
        <?php if ($vendors === []): ?>
          <tr>
            <td colspan="6" class="px-4 py-6 text-center text-gray-500">No vendors found.</td>
          </tr>
        <?php else: ?>
          <?php foreach ($vendors as $vendor): ?>
            <tr>
              <td class="px-4 py-3 font-medium text-gray-900">
                <a href="<?= site_url('purchase/vendors/' . (int) ($vendor['id'] ?? 0)) ?>" class="text-blue-600 hover:underline">
                  <?= esc((string) ($vendor['display_name'] ?? $vendor['name'] ?? '-')) ?>
                </a>
              </td>
              <td class="px-4 py-3 text-gray-700"><?= esc((string) ($vendor['email'] ?? '-')) ?></td>
              <td class="px-4 py-3 text-gray-700"><?= esc((string) ($vendor['phone'] ?? '-')) ?></td>
              <td class="px-4 py-3 text-gray-700"><?= esc((string) ($vendor['gstin'] ?? '-')) ?></td>
              <td class="px-4 py-3 text-gray-700"><?= esc((string) ($vendor['payment_terms'] ?? '-')) ?></td>
              <td class="px-4 py-3 text-right">
                <a href="<?= site_url('purchase/vendors/' . (int) ($vendor['id'] ?? 0) . '/edit') ?>" class="text-blue-600 hover:underline">Edit</a>
              </td>
            </tr>
          <?php endforeach; ?>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
</div>

<?php $this->endSection(); ?>
