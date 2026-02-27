# Module Map (Handover Guide)

## Inventory Module
- Controllers: `app/Controllers/Inventory/`
  - `Items.php`
  - `PriceLists.php`
  - `Adjustments.php`
  - `Warehouses.php`
  - `Reports.php`
- Models: `app/Models/Inventory/`
  - `ItemModel.php`
  - `ItemPreferenceModel.php`
  - `PriceListModel.php`
  - `PriceListItemModel.php`
  - `InventoryAdjustmentModel.php`
  - `StockMovementModel.php`
  - `WarehouseModel.php`
- Migrations: `app/Database/Migrations/Inventory/`
  - `2026-02-13-004720_CreateItemsTable.php`
  - `2026-02-13-000002_CreateStockMovementsTable.php`
  - `2026-02-13-210000_AddTaxAndWarehouseToItems.php`
  - `2026-02-13-210100_AddWarehouseIdToStockMovements.php`
  - `2026-02-13-211000_CreateWarehousesTable.php`
  - `2026-02-13-211100_AddDefaultWarehouseIdToItems.php`
  - `2026-02-17-000005_CreateItemPreferencesTable.php`
  - `2026-02-17-000006_AddIsActiveToItems.php`
  - `2026-02-18-000007_*` (item preference extension migration; legacy file name retained)
  - `2026-02-21-000007_CreateInventoryAdjustmentsTable.php`
  - `2026-02-22-000008_CreateInventoryAdjustmentAttachmentsTable.php`
  - `2026-02-22-000009_CreatePriceListsTable.php`
  - `2026-02-22-000010_CreatePriceListItemsTable.php`
- Views: `app/Views/Inventory/`
  - `items/`
  - `price_lists/`
  - `adjustments/`
  - `warehouses/`
  - `reports/`
- Routes: `app/Config/Routes.php` under `inventory` group.

## Invoice Module (Sales)
- Controller: `app/Controllers/Sales/InvoiceController.php`
- Models: `app/Models/Sales/`
  - `InvoiceModel.php`
  - `InvoiceLineModel.php`
- Migrations: `app/Database/Migrations/Sales/`
  - `2026-02-14-000001_CreateInvoicesTable.php`
  - `2026-02-14-000002_CreateInvoiceLinesTable.php`
  - `2026-02-16-000003_AddItemIdToInvoiceLines.php`
- Views: `app/Views/Sales/invoices/`
  - `index.php`
  - `create.php`
  - `edit.php`
  - `show.php`
  - `_form.php`
- Routes: `app/Config/Routes.php` under `sales` group (`sales/invoices*`).

## Shared Layout
- Main layout: `app/Views/layouts/main.php`
- Sidebar: `app/Views/layouts/Sidebar.php`
- Topbar: `app/Views/layouts/topbar.php`
- Sidebar JS: `public/assets/js/sidebar.js`

## Planning Docs
- Inventory Functional Guide: `app/Docs/ITEMS_FUNCTIONAL_GUIDE.md`
