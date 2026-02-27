<?= $this->extend('layouts/main') ?>
<?= $this->section('content') ?>

<?php
$formMode = (string) ($formMode ?? 'create');
$priceList = is_array($priceList ?? null) ? $priceList : [];
$items = is_array($items ?? null) ? $items : [];
$existingCustomRates = is_array($existingCustomRates ?? null) ? $existingCustomRates : [];
$currencyOptions = is_array($currencyOptions ?? null) ? $currencyOptions : ['INR - Indian Rupee' => 'INR - Indian Rupee'];
$roundOffOptions = is_array($roundOffOptions ?? null) ? $roundOffOptions : ['never_mind' => 'Never mind'];

$name = (string) old('name', (string) ($priceList['name'] ?? ''));
$type = strtolower((string) old('type', (string) ($priceList['type'] ?? 'sales')));
if (! in_array($type, ['sales', 'purchases'], true)) {
  $type = 'sales';
}

$itemRateMode = strtolower((string) old('item_rate_mode', (string) ($priceList['item_rate_mode'] ?? 'percentage')));
if (! in_array($itemRateMode, ['percentage', 'individual'], true)) {
  $itemRateMode = 'percentage';
}

$percentageType = strtolower((string) old('percentage_type', (string) ($priceList['percentage_type'] ?? 'markup')));
if (! in_array($percentageType, ['markup', 'markdown'], true)) {
  $percentageType = 'markup';
}

$percentageValue = (string) old('percentage_value', (string) ($priceList['percentage_value'] ?? ''));
$roundOffTo = (string) old('round_off_to', (string) ($priceList['round_off_to'] ?? 'never_mind'));
if (! array_key_exists($roundOffTo, $roundOffOptions)) {
  $roundOffTo = array_key_first($roundOffOptions) ?? 'never_mind';
}

$currency = (string) old('currency', (string) ($priceList['currency'] ?? 'INR - Indian Rupee'));
if (! array_key_exists($currency, $currencyOptions)) {
  $currency = array_key_first($currencyOptions) ?? 'INR - Indian Rupee';
}

$description = (string) old('description', (string) ($priceList['description'] ?? ''));
$postedRates = old('item_rates');
if (! is_array($postedRates)) {
  $postedRates = [];
}
$customRateMap = $existingCustomRates;
foreach ($postedRates as $itemId => $value) {
  $customRateMap[(int) $itemId] = (string) $value;
}

$errors = session('errors');
if (! is_array($errors)) {
  $errors = [];
}

$exampleInputValue = 1000.678;
$roundOffExamples = [
  ['key' => 'never_mind', 'label' => 'Never mind', 'rounded' => number_format($exampleInputValue, 3, '.', '')],
  ['key' => 'nearest_integer', 'label' => 'Nearest whole number', 'rounded' => (string) round($exampleInputValue)],
  ['key' => 'nearest_0_99', 'label' => '0.99', 'rounded' => floor($exampleInputValue) . '.99'],
  ['key' => 'nearest_0_50', 'label' => '0.50', 'rounded' => floor($exampleInputValue) . '.50'],
  ['key' => 'nearest_0_49', 'label' => '0.49', 'rounded' => floor($exampleInputValue) . '.49'],
  ['key' => 'decimal_places', 'label' => 'Decimal Places', 'rounded' => number_format($exampleInputValue, 2, '.', '')],
];
?>

<div class="max-w-[980px] mx-auto space-y-4">
  <div class="bg-white rounded-xl border border-gray-200 shadow-sm overflow-hidden">
    <div class="h-14 px-5 border-b border-gray-200 flex items-center justify-between">
      <h1 class="text-2xl leading-none font-medium text-gray-900"><?= $formMode === 'edit' ? 'Edit Price List' : 'New Price List' ?></h1>
    </div>

    <form action="<?= esc((string) ($formAction ?? site_url('inventory/price-lists'))) ?>" method="post" class="px-5 py-5 space-y-5">
      <?= csrf_field() ?>

      <?php if (session('error')): ?>
        <div class="rounded-md border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700"><?= esc(session('error')) ?></div>
      <?php endif; ?>
      <?php if ($errors !== []): ?>
        <div class="rounded-md border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700 space-y-1">
          <?php foreach ($errors as $error): ?>
            <div><?= esc((string) $error) ?></div>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>

      <div class="grid grid-cols-1 md:grid-cols-[180px_minmax(0,1fr)] gap-3 items-start">
        <label for="price_list_name" class="pt-2 text-sm font-medium text-red-500">Name*</label>
        <input id="price_list_name" name="name" type="text" value="<?= esc($name) ?>" class="h-10 px-3 rounded border border-gray-300 text-sm focus:border-blue-500 focus:ring-blue-500" maxlength="191" required>
      </div>

      <div class="grid grid-cols-1 md:grid-cols-[180px_minmax(0,1fr)] gap-3 items-start">
        <label class="pt-2 text-sm font-medium text-gray-800">Type</label>
        <div class="pt-2 flex flex-wrap items-center gap-4 text-sm">
          <label class="inline-flex items-center gap-2">
            <input type="radio" name="type" value="sales" <?= $type === 'sales' ? 'checked' : '' ?>>
            <span>Sales</span>
          </label>
          <label class="inline-flex items-center gap-2">
            <input type="radio" name="type" value="purchases" <?= $type === 'purchases' ? 'checked' : '' ?>>
            <span>Purchases</span>
          </label>
        </div>
      </div>

      <div class="grid grid-cols-1 md:grid-cols-[180px_minmax(0,1fr)] gap-3 items-start">
        <label class="pt-2 text-sm font-medium text-gray-800">Item Rate</label>
        <div class="space-y-2 pt-1 text-sm">
          <label class="flex items-center gap-2">
            <input type="radio" name="item_rate_mode" value="percentage" <?= $itemRateMode === 'percentage' ? 'checked' : '' ?>>
            <span>Markup or Markdown the item rates by a percentage</span>
          </label>
          <label class="flex items-center gap-2">
            <input type="radio" name="item_rate_mode" value="individual" <?= $itemRateMode === 'individual' ? 'checked' : '' ?>>
            <span>Enter the rate individually for each item</span>
          </label>
        </div>
      </div>

      <div id="percentage_mode_block" class="space-y-4">
        <div class="grid grid-cols-1 md:grid-cols-[180px_minmax(0,1fr)] gap-3 items-start">
          <label class="pt-2 text-sm font-medium text-red-500">Percentage*</label>
          <div class="grid grid-cols-[170px_minmax(0,1fr)_55px] gap-0 max-w-[460px]">
            <select name="percentage_type" class="h-10 px-3 border border-gray-300 text-sm rounded-l-md">
              <option value="markup" <?= $percentageType === 'markup' ? 'selected' : '' ?>>Markup</option>
              <option value="markdown" <?= $percentageType === 'markdown' ? 'selected' : '' ?>>Markdown</option>
            </select>
            <input type="number" name="percentage_value" value="<?= esc($percentageValue) ?>" step="0.0001" min="0" class="h-10 px-3 border-y border-gray-300 text-sm text-right">
            <div class="h-10 border border-gray-300 rounded-r-md bg-gray-50 text-sm text-gray-700 inline-flex items-center justify-center">%</div>
          </div>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-[180px_minmax(0,1fr)] gap-3 items-start">
          <label for="round_off_to" class="pt-2 text-sm font-medium text-red-500">Round Off To*</label>
          <div class="max-w-[460px] space-y-1.5">
            <select id="round_off_to" name="round_off_to" class="h-10 w-full px-3 border border-gray-300 text-sm rounded-md">
              <?php foreach ($roundOffOptions as $value => $label): ?>
                <option value="<?= esc((string) $value) ?>" <?= $roundOffTo === (string) $value ? 'selected' : '' ?>><?= esc((string) $label) ?></option>
              <?php endforeach; ?>
            </select>
            <button type="button" id="round_off_examples_btn" class="text-xs text-blue-600 hover:underline">View Examples</button>
          </div>
        </div>
      </div>

      <div id="individual_mode_block" class="space-y-4">
        <div class="grid grid-cols-1 md:grid-cols-[180px_minmax(0,1fr)] gap-3 items-start">
          <label for="currency" class="pt-2 text-sm font-medium text-gray-800">Currency</label>
          <select id="currency" name="currency" class="h-10 px-3 border border-gray-300 text-sm rounded-md max-w-[460px]">
            <?php foreach ($currencyOptions as $value => $label): ?>
              <option value="<?= esc((string) $value) ?>" <?= $currency === (string) $value ? 'selected' : '' ?>><?= esc((string) $label) ?></option>
            <?php endforeach; ?>
          </select>
        </div>

        <div class="border border-gray-200 rounded-lg overflow-hidden">
          <div class="bg-gray-50 border-b border-gray-200 px-3 py-2 text-xs font-semibold text-gray-700 uppercase tracking-wide">
            Item Rates
          </div>
          <div class="max-h-[420px] overflow-y-auto">
            <table class="min-w-full text-sm">
              <thead class="bg-gray-50 text-[11px] uppercase tracking-wide text-gray-500">
                <tr>
                  <th class="px-3 py-2 text-left">Item Name</th>
                  <th class="px-3 py-2 text-right">Standard Rate (INR)</th>
                  <th class="px-3 py-2 text-right">Custom Rate (INR)</th>
                </tr>
              </thead>
              <tbody class="divide-y divide-gray-100">
                <?php if ($items !== []): ?>
                  <?php foreach ($items as $item): ?>
                    <?php
                    $itemId = (int) ($item['id'] ?? 0);
                    $customRateValue = (string) ($customRateMap[$itemId] ?? '');
                    ?>
                    <tr>
                      <td class="px-3 py-2 text-gray-800"><?= esc((string) ($item['name'] ?? '-')) ?></td>
                      <td class="px-3 py-2 text-right text-gray-700">
                        <span
                          class="js-standard-rate"
                          data-sales-rate="<?= esc(number_format((float) ($item['sales_rate'] ?? 0), 2, '.', '')) ?>"
                          data-purchase-rate="<?= esc(number_format((float) ($item['purchase_rate'] ?? 0), 2, '.', '')) ?>"
                        >
                          <?= esc(number_format((float) ($item['standard_rate'] ?? 0), 2)) ?>
                        </span>
                      </td>
                      <td class="px-3 py-2">
                        <input
                          type="number"
                          step="0.01"
                          min="0"
                          name="item_rates[<?= $itemId ?>]"
                          value="<?= esc($customRateValue) ?>"
                          class="h-9 w-full px-2 rounded border border-gray-300 text-sm text-right focus:border-blue-500 focus:ring-blue-500"
                          placeholder="0.00"
                        >
                      </td>
                    </tr>
                  <?php endforeach; ?>
                <?php else: ?>
                  <tr>
                    <td colspan="3" class="px-3 py-4 text-center text-sm text-gray-400">No items found.</td>
                  </tr>
                <?php endif; ?>
              </tbody>
            </table>
          </div>
        </div>
      </div>

      <div id="round_off_examples_modal" class="hidden fixed inset-0 z-50">
        <div class="absolute inset-0 bg-slate-900/45" data-round-off-close></div>
        <div class="relative z-10 mx-auto mt-16 w-[95%] max-w-[540px] rounded-lg border border-gray-200 bg-white shadow-2xl">
          <div class="h-10 px-3 border-b border-gray-200 flex items-center justify-between">
            <h3 class="text-sm font-semibold text-gray-900">Rounding Examples</h3>
            <button type="button" class="h-7 w-7 inline-flex items-center justify-center text-gray-400 hover:text-red-600" data-round-off-close>
              <i data-lucide="x" class="w-4 h-4"></i>
            </button>
          </div>
          <div class="px-3 py-3">
            <table class="min-w-full text-xs border border-gray-200 rounded overflow-hidden">
              <thead class="bg-gray-50 text-gray-600 uppercase tracking-wide text-[10px]">
                <tr>
                  <th class="px-2 py-2 text-left">Round Off To</th>
                  <th class="px-2 py-2 text-right">Input Value</th>
                  <th class="px-2 py-2 text-right">Rounded Value</th>
                </tr>
              </thead>
              <tbody class="divide-y divide-gray-100">
                <?php foreach ($roundOffExamples as $example): ?>
                  <tr class="hover:bg-blue-50 cursor-pointer js-round-off-example-row" data-round-off-key="<?= esc((string) $example['key']) ?>">
                    <td class="px-2 py-2 text-blue-600"><?= esc((string) $example['label']) ?></td>
                    <td class="px-2 py-2 text-right text-gray-700"><?= esc(number_format($exampleInputValue, 3, '.', '')) ?></td>
                    <td class="px-2 py-2 text-right text-gray-900"><?= esc((string) $example['rounded']) ?></td>
                  </tr>
                <?php endforeach; ?>
              </tbody>
            </table>
            <p class="mt-2 text-[11px] text-gray-500">Tip: Click any row to auto-select that Round Off value.</p>
          </div>
        </div>
      </div>

      <div class="grid grid-cols-1 md:grid-cols-[180px_minmax(0,1fr)] gap-3 items-start">
        <label for="description" class="pt-2 text-sm font-medium text-gray-800">Description</label>
        <textarea id="description" name="description" rows="4" maxlength="500" placeholder="Max 500 characters" class="px-3 py-2 rounded border border-gray-300 text-sm focus:border-blue-500 focus:ring-blue-500"><?= esc($description) ?></textarea>
      </div>

      <div class="pt-2 border-t border-gray-200 flex items-center gap-2">
        <button type="submit" class="h-10 px-5 rounded-md bg-orange-600 text-white text-sm hover:bg-orange-700">Save</button>
        <a href="<?= esc((string) ($cancelUrl ?? site_url('inventory/price-lists'))) ?>" class="h-10 px-4 rounded-md border border-gray-300 text-sm text-gray-700 inline-flex items-center hover:bg-gray-50">Cancel</a>
      </div>
    </form>
  </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
  const itemRateInputs = Array.from(document.querySelectorAll('input[name="item_rate_mode"]'));
  const typeInputs = Array.from(document.querySelectorAll('input[name="type"]'));
  const percentageBlock = document.getElementById('percentage_mode_block');
  const individualBlock = document.getElementById('individual_mode_block');
  const standardRateCells = Array.from(document.querySelectorAll('.js-standard-rate'));
  const roundOffSelect = document.getElementById('round_off_to');
  const roundOffExamplesBtn = document.getElementById('round_off_examples_btn');
  const roundOffExamplesModal = document.getElementById('round_off_examples_modal');
  const roundOffExampleRows = Array.from(document.querySelectorAll('.js-round-off-example-row'));
  const roundOffCloseButtons = Array.from(document.querySelectorAll('[data-round-off-close]'));

  const syncRateModeUi = () => {
    const selected = itemRateInputs.find((input) => input.checked)?.value || 'percentage';
    percentageBlock?.classList.toggle('hidden', selected !== 'percentage');
    individualBlock?.classList.toggle('hidden', selected !== 'individual');
  };

  const syncStandardRates = () => {
    const selectedType = typeInputs.find((input) => input.checked)?.value || 'sales';
    standardRateCells.forEach((node) => {
      const raw = selectedType === 'purchases'
        ? node.getAttribute('data-purchase-rate')
        : node.getAttribute('data-sales-rate');
      const amount = Number.parseFloat(raw || '0');
      node.textContent = Number.isFinite(amount) ? amount.toLocaleString('en-IN', { minimumFractionDigits: 2, maximumFractionDigits: 2 }) : '0.00';
    });
  };

  const openRoundOffExamples = () => {
    roundOffExamplesModal?.classList.remove('hidden');
  };

  const closeRoundOffExamples = () => {
    roundOffExamplesModal?.classList.add('hidden');
  };

  itemRateInputs.forEach((input) => {
    input.addEventListener('change', syncRateModeUi);
  });
  typeInputs.forEach((input) => {
    input.addEventListener('change', syncStandardRates);
  });
  roundOffExamplesBtn?.addEventListener('click', function () {
    openRoundOffExamples();
  });
  roundOffCloseButtons.forEach((button) => {
    button.addEventListener('click', function () {
      closeRoundOffExamples();
    });
  });
  roundOffExampleRows.forEach((row) => {
    row.addEventListener('click', function () {
      const key = row.getAttribute('data-round-off-key') || '';
      if (roundOffSelect && key !== '') {
        roundOffSelect.value = key;
      }
      closeRoundOffExamples();
    });
  });
  document.addEventListener('keydown', function (event) {
    if (event.key === 'Escape') {
      closeRoundOffExamples();
    }
  });

  syncRateModeUi();
  syncStandardRates();
});
</script>

<?= $this->endSection() ?>
