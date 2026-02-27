<?= $this->extend('layouts/main') ?>
<?= $this->section('content') ?>

<div class="max-w-7xl mx-auto space-y-6">
  <div class="flex items-center justify-between">
    <div>
      <h1 class="text-xl font-semibold text-gray-900">Items Report</h1>
      <p class="text-xs text-gray-500 mt-1">Overall item snapshot with current stock.</p>
    </div>
    <div class="flex items-center gap-2">
      <a href="<?= site_url('inventory/reports/low-stock') ?>" class="h-8 px-3 text-xs rounded-md border border-gray-200 text-gray-600 hover:bg-gray-50">Low Stock</a>
      <a href="<?= site_url('inventory/reports/movements') ?>" class="h-8 px-3 text-xs rounded-md border border-gray-200 text-gray-600 hover:bg-gray-50">Movements</a>
      <a href="<?= site_url('inventory/reports/items/download') ?>" class="h-8 px-3 text-xs rounded-md bg-blue-600 text-white hover:bg-blue-700 inline-flex items-center">Download Report</a>
    </div>
  </div>

  <div class="bg-white rounded-xl border border-gray-100 shadow-sm overflow-hidden">
    <table class="min-w-full text-xs">
      <thead class="bg-gray-50 text-gray-500">
        <tr>
          <th class="px-4 py-2 text-left font-medium">Item</th>
          <th class="px-4 py-2 text-left font-medium">Type</th>
          <th class="px-4 py-2 text-right font-medium">Price</th>
          <th class="px-4 py-2 text-right font-medium">In Stock</th>
          <th class="px-4 py-2 text-right font-medium">Reorder Point</th>
        </tr>
      </thead>
      <tbody class="divide-y divide-gray-100">
        <?php foreach ($items as $item): ?>
          <tr>
            <td class="px-4 py-2 text-gray-900"><?= esc($item['name']) ?></td>
            <td class="px-4 py-2 text-gray-600"><?= esc(ucfirst($item['type'])) ?></td>
            <td class="px-4 py-2 text-right text-gray-700"><?= number_format((float) ($item['sales_rate'] ?? 0), 2) ?></td>
            <td class="px-4 py-2 text-right text-gray-700"><?= (int) ($item['current_stock'] ?? 0) ?></td>
            <td class="px-4 py-2 text-right text-gray-700"><?= (int) ($item['reorder_point'] ?? 0) ?></td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>

<?= $this->endSection() ?>
