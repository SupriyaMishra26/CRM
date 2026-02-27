<?= $this->extend('layouts/main') ?>
<?= $this->section('content') ?>

<div class="max-w-7xl mx-auto space-y-6">
  <div class="flex items-center justify-between">
    <div>
      <h1 class="text-xl font-semibold text-gray-900">Stock Movements Report</h1>
      <p class="text-xs text-gray-500 mt-1">Latest 200 stock transactions.</p>
    </div>
    <div class="flex items-center gap-2">
      <a href="<?= site_url('inventory/reports/items') ?>" class="h-8 px-3 text-xs rounded-md border border-gray-200 text-gray-600 hover:bg-gray-50">Items</a>
      <a href="<?= site_url('inventory/reports/low-stock') ?>" class="h-8 px-3 text-xs rounded-md border border-gray-200 text-gray-600 hover:bg-gray-50">Low Stock</a>
      <a href="<?= site_url('inventory/reports/movements/download') ?>" class="h-8 px-3 text-xs rounded-md bg-blue-600 text-white hover:bg-blue-700 inline-flex items-center">Download Report</a>
    </div>
  </div>

  <div class="bg-white rounded-xl border border-gray-100 shadow-sm overflow-hidden">
    <table class="min-w-full text-xs">
      <thead class="bg-gray-50 text-gray-500">
        <tr>
          <th class="px-4 py-2 text-left font-medium">Date</th>
          <th class="px-4 py-2 text-left font-medium">Item</th>
          <th class="px-4 py-2 text-left font-medium">Warehouse</th>
          <th class="px-4 py-2 text-left font-medium">Type</th>
          <th class="px-4 py-2 text-right font-medium">Qty</th>
          <th class="px-4 py-2 text-left font-medium">Source</th>
          <th class="px-4 py-2 text-left font-medium">Note</th>
        </tr>
      </thead>
      <tbody class="divide-y divide-gray-100">
        <?php if (! empty($movements)): ?>
          <?php foreach ($movements as $m): ?>
            <tr>
              <td class="px-4 py-2 text-gray-600"><?= esc($m['created_at'] ?? '') ?></td>
              <td class="px-4 py-2 text-gray-900"><?= esc($itemMap[(int) ($m['item_id'] ?? 0)] ?? ('#' . ($m['item_id'] ?? 0))) ?></td>
              <td class="px-4 py-2 text-gray-600"><?= esc($warehouseMap[(int) ($m['warehouse_id'] ?? 0)] ?? '-') ?></td>
              <td class="px-4 py-2">
                <span class="<?= ($m['direction'] ?? '') === 'in' ? 'text-emerald-700' : 'text-red-700' ?>">
                  <?= ($m['direction'] ?? '') === 'in' ? 'In' : 'Out' ?>
                </span>
              </td>
              <td class="px-4 py-2 text-right text-gray-700"><?= (int) ($m['quantity'] ?? 0) ?></td>
              <td class="px-4 py-2 text-gray-600"><?= esc($m['source_type'] ?? '-') ?></td>
              <td class="px-4 py-2 text-gray-500"><?= esc($m['note'] ?? '') ?></td>
            </tr>
          <?php endforeach; ?>
        <?php else: ?>
          <tr><td colspan="7" class="px-4 py-6 text-center text-xs text-gray-400">No movements found.</td></tr>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
</div>

<?= $this->endSection() ?>
