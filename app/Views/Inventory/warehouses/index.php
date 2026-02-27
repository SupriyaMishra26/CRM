<?= $this->extend('layouts/main') ?>
<?= $this->section('content') ?>

<div class="max-w-5xl mx-auto space-y-6">
  <div class="flex items-center justify-between">
    <div>
      <h1 class="text-xl font-semibold text-gray-900">Warehouses</h1>
      <p class="text-xs text-gray-500 mt-1">Manage warehouses for inventory stock splits.</p>
    </div>
    <a href="<?= site_url('inventory/warehouses/new') ?>" class="h-8 px-3 text-xs rounded-md bg-blue-600 text-white hover:bg-blue-700 inline-flex items-center">New Warehouse</a>
  </div>

  <div class="bg-white rounded-xl border border-gray-100 shadow-sm overflow-hidden">
    <table class="min-w-full text-xs">
      <thead class="bg-gray-50 text-gray-500">
        <tr>
          <th class="px-4 py-2 text-left font-medium">Name</th>
          <th class="px-4 py-2 text-left font-medium">Code</th>
          <th class="px-4 py-2 text-left font-medium">Address</th>
          <th class="px-4 py-2 text-left font-medium">Default</th>
          <th class="px-4 py-2 text-right font-medium">Actions</th>
        </tr>
      </thead>
      <tbody class="divide-y divide-gray-100">
        <?php if (! empty($warehouses)): ?>
          <?php foreach ($warehouses as $warehouse): ?>
            <tr>
              <td class="px-4 py-2 text-gray-900 font-medium"><?= esc($warehouse['name']) ?></td>
              <td class="px-4 py-2 text-gray-600"><?= esc($warehouse['code'] ?? '-') ?></td>
              <td class="px-4 py-2 text-gray-600"><?= esc($warehouse['address'] ?? '-') ?></td>
              <td class="px-4 py-2 text-gray-600"><?= ! empty($warehouse['is_default']) ? 'Yes' : 'No' ?></td>
              <td class="px-4 py-2 text-right">
                <div class="inline-flex items-center gap-3">
                  <a href="<?= site_url('inventory/warehouses/' . $warehouse['id'] . '/edit') ?>" class="text-[11px] text-blue-600 hover:underline">Edit</a>
                  <form action="<?= site_url('inventory/warehouses/' . $warehouse['id'] . '/delete') ?>" method="post" class="inline">
                    <?= csrf_field() ?>
                    <button type="submit" onclick="return confirm('Delete this warehouse?')" class="text-[11px] text-red-600 hover:underline">Delete</button>
                  </form>
                </div>
              </td>
            </tr>
          <?php endforeach; ?>
        <?php else: ?>
          <tr><td colspan="5" class="px-4 py-6 text-center text-xs text-gray-400">No warehouses yet.</td></tr>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
</div>

<?= $this->endSection() ?>
