<?php
$todayDate = (string) ($todayDate ?? date('Y-m-d'));
?>

<div id="adjustments_export_modal" class="hidden fixed inset-0 z-[70]">
  <div class="absolute inset-0 bg-slate-900/45" data-adjustments-export-close></div>
  <div class="relative z-10 mx-auto mt-4 w-[96%] max-w-[700px] rounded-lg border border-gray-200 bg-white shadow-2xl">
    <div class="h-12 px-4 border-b border-gray-200 flex items-center justify-between">
      <h3 id="adjustments_export_title" class="text-2xl font-normal text-slate-800 leading-none">Export Inventory Adjustments</h3>
      <button type="button" data-adjustments-export-close class="h-7 w-7 inline-flex items-center justify-center rounded text-gray-400 hover:text-red-600">
        <i data-lucide="x" class="w-4 h-4"></i>
      </button>
    </div>

    <form
      id="adjustments_export_form"
      method="get"
      action="<?= esc(site_url('inventory/adjustments/export/quantity')) ?>"
      data-export-base="<?= esc(site_url('inventory/adjustments/export')) ?>"
      class="px-4 py-3 space-y-3"
    >
      <input type="hidden" id="adjustments_export_type" value="quantity">

      <div class="rounded-md border border-blue-100 bg-blue-50 px-3 py-2 text-sm text-slate-700 inline-flex items-start gap-2 w-full">
        <i data-lucide="info" class="w-4 h-4 text-blue-600 mt-0.5 shrink-0"></i>
        <span>You can export your data in CSV, XLS or XLSX format.</span>
      </div>

      <div>
        <label for="adjustments_export_module" class="block text-sm text-red-500 mb-1">Module*</label>
        <select id="adjustments_export_module" name="module" class="w-full h-10 rounded-md border border-gray-300 px-3 text-sm">
          <option value="inventory_adjustments" selected>Inventory Adjustments</option>
        </select>
      </div>

      <hr class="border-gray-200">

      <div class="space-y-1">
        <label class="inline-flex items-center gap-2 text-sm text-slate-700">
          <input type="radio" name="date_selection" value="all" class="border-gray-300 text-blue-600 focus:ring-blue-500" checked>
          All Inventory Adjustments
        </label>
        <label class="inline-flex items-center gap-2 text-sm text-slate-700">
          <input type="radio" name="date_selection" value="period" class="border-gray-300 text-blue-600 focus:ring-blue-500">
          Specific Period
        </label>
      </div>

      <div id="adjustments_export_period_wrap" class="hidden space-y-3">
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
          <input
            id="adjustments_export_date_from"
            name="date_from"
            type="date"
            max="<?= esc($todayDate) ?>"
            class="w-full h-10 rounded-md border border-gray-300 px-3 text-sm"
          >
          <input
            id="adjustments_export_date_to"
            name="date_to"
            type="date"
            max="<?= esc($todayDate) ?>"
            class="w-full h-10 rounded-md border border-gray-300 px-3 text-sm"
          >
        </div>
        <div>
          <div class="text-sm text-red-500 mb-1">Filter Criteria*</div>
          <label class="inline-flex items-center gap-2 text-sm text-slate-700">
            <input type="radio" name="filter_criteria" value="date" class="border-gray-300 text-blue-600 focus:ring-blue-500" checked>
            Date
          </label>
        </div>
      </div>

      <hr class="border-gray-200">

      <div class="space-y-3">
        <div>
          <label for="adjustments_export_decimal_format" class="block text-sm text-red-500 mb-1">Decimal Format*</label>
          <select id="adjustments_export_decimal_format" name="decimal_format" class="w-full h-10 rounded-md border border-gray-300 px-3 text-sm">
            <option value="1234567.89" selected>1234567.89</option>
            <option value="1,234,567.89">1,234,567.89</option>
            <option value="12,34,567.89">12,34,567.89</option>
          </select>
        </div>

        <div class="space-y-1">
          <div class="text-sm text-red-500">Export File Format*</div>
          <label class="inline-flex items-center gap-2 text-sm text-slate-700 w-full">
            <input type="radio" name="file_format" value="csv" class="border-gray-300 text-blue-600 focus:ring-blue-500" checked>
            CSV (Comma Separated Value)
          </label>
          <label class="inline-flex items-center gap-2 text-sm text-slate-700 w-full">
            <input type="radio" name="file_format" value="xls" class="border-gray-300 text-blue-600 focus:ring-blue-500">
            XLS (Microsoft Excel 1997-2004 Compatible)
          </label>
          <label class="inline-flex items-center gap-2 text-sm text-slate-700 w-full">
            <input type="radio" name="file_format" value="xlsx" class="border-gray-300 text-blue-600 focus:ring-blue-500">
            XLSX (Microsoft Excel)
          </label>
        </div>

        <div>
          <label for="adjustments_export_password" class="block text-sm text-slate-700 mb-1">File Protection Password</label>
          <div class="relative">
            <input id="adjustments_export_password" name="file_password" type="password" class="w-full h-10 rounded-md border border-gray-300 px-3 pr-10 text-sm" autocomplete="new-password">
            <button type="button" id="adjustments_export_password_toggle" class="absolute right-2 top-1/2 -translate-y-1/2 text-slate-400 hover:text-slate-700">
              <i data-lucide="eye" class="w-4 h-4"></i>
            </button>
          </div>
          <p class="mt-1 text-[11px] text-slate-400">Your password must be at least 12 characters and include one uppercase letter, lowercase letter, number, and special character.</p>
        </div>
      </div>

      <p class="text-sm text-slate-500">
        Note: You can export only the first 25,000 rows.
      </p>
    </form>

    <div class="h-14 px-4 border-t border-gray-200 flex items-center gap-2">
      <button type="submit" form="adjustments_export_form" class="h-8 px-4 rounded-md bg-blue-600 text-white text-sm hover:bg-blue-700">Export</button>
      <button type="button" data-adjustments-export-close class="h-8 px-4 rounded-md border border-gray-300 text-sm text-gray-700 hover:bg-gray-50">Cancel</button>
    </div>
  </div>
</div>
