<?php $this->extend('layouts/main'); ?>
<?php $this->section('content'); ?>

<?php
$preferences = is_array($preferences ?? null) ? $preferences : [];
$templateName = strtolower(trim((string) ($preferences['template_name'] ?? 'classic')));
if (! in_array($templateName, ['classic', 'modern', 'compact'], true)) {
    $templateName = 'classic';
}
$fontFamily = (string) ($preferences['font_family'] ?? 'DejaVu Sans');
if ($fontFamily === '') {
    $fontFamily = 'DejaVu Sans';
}
$primaryColor = (string) ($preferences['primary_color'] ?? '#1D4ED8');
?>

<div class="max-w-5xl mx-auto px-3 py-4">
  <div class="flex items-center justify-between mb-4">
    <h2 class="text-xl font-semibold text-gray-800">Invoice PDF Template Settings</h2>
    <a href="<?= site_url('sales/invoices') ?>" class="text-sm text-blue-600 hover:underline">Back to Invoices</a>
  </div>

  <?php if (session()->getFlashdata('success')): ?>
    <div class="mb-3 rounded border border-green-200 bg-green-50 px-3 py-2 text-sm text-green-700">
      <?= esc((string) session()->getFlashdata('success')) ?>
    </div>
  <?php endif; ?>
  <?php if (session()->getFlashdata('error')): ?>
    <div class="mb-3 rounded border border-red-200 bg-red-50 px-3 py-2 text-sm text-red-700">
      <?= esc((string) session()->getFlashdata('error')) ?>
    </div>
  <?php endif; ?>

  <form method="post" enctype="multipart/form-data" action="<?= site_url('sales/invoices/template-settings') ?>" class="space-y-4">
    <?= csrf_field() ?>

    <div class="bg-white border border-gray-200 rounded-lg p-4 space-y-4">
      <h3 class="text-base font-semibold text-gray-800">Company Details</h3>
      <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
        <div>
          <label class="block text-sm text-gray-700 mb-1">Company Name</label>
          <input type="text" name="company_name" class="w-full border border-gray-300 rounded px-3 py-2 text-sm" value="<?= esc((string) ($preferences['company_name'] ?? '')) ?>">
        </div>
        <div>
          <label class="block text-sm text-gray-700 mb-1">Company Email</label>
          <input type="text" name="company_email" class="w-full border border-gray-300 rounded px-3 py-2 text-sm" value="<?= esc((string) ($preferences['company_email'] ?? '')) ?>">
        </div>
        <div>
          <label class="block text-sm text-gray-700 mb-1">Company Phone</label>
          <input type="text" name="company_phone" class="w-full border border-gray-300 rounded px-3 py-2 text-sm" value="<?= esc((string) ($preferences['company_phone'] ?? '')) ?>">
        </div>
        <div>
          <label class="block text-sm text-gray-700 mb-1">GSTIN</label>
          <input type="text" name="gstin" class="w-full border border-gray-300 rounded px-3 py-2 text-sm" value="<?= esc((string) ($preferences['gstin'] ?? '')) ?>">
        </div>
        <div>
          <label class="block text-sm text-gray-700 mb-1">PAN</label>
          <input type="text" name="pan" class="w-full border border-gray-300 rounded px-3 py-2 text-sm" value="<?= esc((string) ($preferences['pan'] ?? '')) ?>">
        </div>
        <div>
          <label class="block text-sm text-gray-700 mb-1">Primary Color</label>
          <input type="text" name="primary_color" class="w-full border border-gray-300 rounded px-3 py-2 text-sm uppercase" value="<?= esc($primaryColor) ?>" placeholder="#1D4ED8">
        </div>
      </div>
      <div>
        <label class="block text-sm text-gray-700 mb-1">Company Address</label>
        <textarea name="company_address" rows="3" class="w-full border border-gray-300 rounded px-3 py-2 text-sm"><?= esc((string) ($preferences['company_address'] ?? '')) ?></textarea>
      </div>
      <div>
        <label class="block text-sm text-gray-700 mb-1">Bank Details</label>
        <textarea name="bank_details" rows="3" class="w-full border border-gray-300 rounded px-3 py-2 text-sm"><?= esc((string) ($preferences['bank_details'] ?? '')) ?></textarea>
      </div>
    </div>

    <div class="bg-white border border-gray-200 rounded-lg p-4 space-y-4">
      <h3 class="text-base font-semibold text-gray-800">Template Style</h3>
      <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
        <div>
          <label class="block text-sm text-gray-700 mb-1">Template Preset</label>
          <select name="template_name" class="w-full border border-gray-300 rounded px-3 py-2 text-sm">
            <option value="classic" <?= $templateName === 'classic' ? 'selected' : '' ?>>Classic</option>
            <option value="modern" <?= $templateName === 'modern' ? 'selected' : '' ?>>Modern</option>
            <option value="compact" <?= $templateName === 'compact' ? 'selected' : '' ?>>Compact</option>
          </select>
        </div>
        <div>
          <label class="block text-sm text-gray-700 mb-1">Font Family</label>
          <select name="font_family" class="w-full border border-gray-300 rounded px-3 py-2 text-sm">
            <option value="DejaVu Sans" <?= $fontFamily === 'DejaVu Sans' ? 'selected' : '' ?>>DejaVu Sans</option>
            <option value="Helvetica" <?= $fontFamily === 'Helvetica' ? 'selected' : '' ?>>Helvetica</option>
            <option value="Times New Roman" <?= $fontFamily === 'Times New Roman' ? 'selected' : '' ?>>Times New Roman</option>
          </select>
        </div>
      </div>
      <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 gap-3 text-sm">
        <label class="inline-flex items-center gap-2"><input type="checkbox" name="show_signature" value="1" <?= (int) ($preferences['show_signature'] ?? 1) === 1 ? 'checked' : '' ?>> Show Signature</label>
        <label class="inline-flex items-center gap-2"><input type="checkbox" name="show_stamp" value="1" <?= (int) ($preferences['show_stamp'] ?? 0) === 1 ? 'checked' : '' ?>> Show Stamp</label>
        <label class="inline-flex items-center gap-2"><input type="checkbox" name="show_qr" value="1" <?= (int) ($preferences['show_qr'] ?? 0) === 1 ? 'checked' : '' ?>> Show QR</label>
        <label class="inline-flex items-center gap-2"><input type="checkbox" name="show_terms" value="1" <?= (int) ($preferences['show_terms'] ?? 1) === 1 ? 'checked' : '' ?>> Show Terms</label>
        <label class="inline-flex items-center gap-2"><input type="checkbox" name="show_declaration" value="1" <?= (int) ($preferences['show_declaration'] ?? 1) === 1 ? 'checked' : '' ?>> Show Declaration</label>
      </div>
      <div>
        <label class="block text-sm text-gray-700 mb-1">Default Terms</label>
        <textarea name="default_terms" rows="4" class="w-full border border-gray-300 rounded px-3 py-2 text-sm"><?= esc((string) ($preferences['default_terms'] ?? '')) ?></textarea>
      </div>
      <div>
        <label class="block text-sm text-gray-700 mb-1">Default Declaration</label>
        <textarea name="default_declaration" rows="4" class="w-full border border-gray-300 rounded px-3 py-2 text-sm"><?= esc((string) ($preferences['default_declaration'] ?? '')) ?></textarea>
      </div>
    </div>

    <div class="bg-white border border-gray-200 rounded-lg p-4 space-y-4">
      <h3 class="text-base font-semibold text-gray-800">Brand Assets</h3>
      <p class="text-xs text-gray-500">Allowed file types: PNG, JPG, JPEG, SVG, WEBP (Max 5MB each)</p>

      <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
        <div class="border border-gray-200 rounded p-3">
          <div class="font-medium text-sm mb-2">Company Logo</div>
          <input type="file" name="logo_file" accept=".png,.jpg,.jpeg,.svg,.webp" class="w-full text-sm">
          <input type="hidden" name="remove_logo" id="remove_logo" value="0">
          <div class="mt-2 flex items-center gap-2">
            <a href="<?= site_url('sales/invoices/template-settings/asset/logo') ?>" target="_blank" class="text-xs text-blue-600 hover:underline">View current</a>
            <button type="button" data-remove-target="remove_logo" class="text-xs text-red-600 hover:underline">Remove</button>
          </div>
        </div>

        <div class="border border-gray-200 rounded p-3">
          <div class="font-medium text-sm mb-2">Signature</div>
          <input type="file" name="signature_file" accept=".png,.jpg,.jpeg,.svg,.webp" class="w-full text-sm">
          <input type="hidden" name="remove_signature" id="remove_signature" value="0">
          <div class="mt-2 flex items-center gap-2">
            <a href="<?= site_url('sales/invoices/template-settings/asset/signature') ?>" target="_blank" class="text-xs text-blue-600 hover:underline">View current</a>
            <button type="button" data-remove-target="remove_signature" class="text-xs text-red-600 hover:underline">Remove</button>
          </div>
        </div>

        <div class="border border-gray-200 rounded p-3">
          <div class="font-medium text-sm mb-2">Stamp</div>
          <input type="file" name="stamp_file" accept=".png,.jpg,.jpeg,.svg,.webp" class="w-full text-sm">
          <input type="hidden" name="remove_stamp" id="remove_stamp" value="0">
          <div class="mt-2 flex items-center gap-2">
            <a href="<?= site_url('sales/invoices/template-settings/asset/stamp') ?>" target="_blank" class="text-xs text-blue-600 hover:underline">View current</a>
            <button type="button" data-remove-target="remove_stamp" class="text-xs text-red-600 hover:underline">Remove</button>
          </div>
        </div>

        <div class="border border-gray-200 rounded p-3">
          <div class="font-medium text-sm mb-2">QR</div>
          <input type="file" name="qr_file" accept=".png,.jpg,.jpeg,.svg,.webp" class="w-full text-sm">
          <input type="hidden" name="remove_qr" id="remove_qr" value="0">
          <div class="mt-2 flex items-center gap-2">
            <a href="<?= site_url('sales/invoices/template-settings/asset/qr') ?>" target="_blank" class="text-xs text-blue-600 hover:underline">View current</a>
            <button type="button" data-remove-target="remove_qr" class="text-xs text-red-600 hover:underline">Remove</button>
          </div>
        </div>
      </div>
    </div>

    <div class="flex items-center justify-end gap-2">
      <a href="<?= site_url('sales/invoices') ?>" class="px-4 py-2 border border-gray-300 rounded text-sm text-gray-700 hover:bg-gray-50">Cancel</a>
      <button type="submit" class="px-4 py-2 rounded bg-blue-600 text-white text-sm hover:bg-blue-700">Save Settings</button>
    </div>
  </form>
</div>

<script>
document.querySelectorAll('[data-remove-target]').forEach((button) => {
  button.addEventListener('click', function () {
    const id = String(button.getAttribute('data-remove-target') || '');
    const input = document.getElementById(id);
    if (!input) {
      return;
    }
    input.value = '1';
    button.textContent = 'Will remove on save';
    button.classList.remove('text-red-600');
    button.classList.add('text-amber-600');
  });
});
</script>

<?php $this->endSection(); ?>

