# Inventory Module Functional Guide

This guide explains the full `Inventory` module in non-technical language:
- Items
- Item Preferences
- Item Import/Export
- Price Lists
- Inventory Adjustments

Use this as a handover document for product, support, and operations teams.

## 1. Module Scope
The Inventory module manages your products/services and stock lifecycle:
- create and maintain items,
- track stock movement and valuation,
- apply pricing rules via price lists,
- bulk update and import data.

Add-on scope is intentionally excluded in this phase.

Main route group: `inventory/*`

## 2. Main Screens and Routes

### 2.1 Items
- Item List: `inventory/items`
- New Item: `inventory/items/new`
- Item Detail: `inventory/items/{id}`
- Edit Item: `inventory/items/{id}/edit`
- Item Preferences: `inventory/items/preferences`
- Item Import: `inventory/items/import`

### 2.2 Price Lists
- Price List : `inventory/price-lists`
- New Price List: `inventory/price-lists/new`
- Edit Price List: `inventory/price-lists/{id}/edit`

### 2.3 Inventory Adjustments
- Adjustment List: `inventory/adjustments`
- New Adjustment: `inventory/adjustments/new`
- Adjustment Detail: `inventory/adjustments/{id}`
- Edit Adjustment: `inventory/adjustments/{id}/edit`
- Quantity/Value Import: `inventory/adjustments/import/{quantity|value}`

## 3. Common UI Patterns (Used Across Screens)

### 3.1 Status Dropdown (left side)
Used on item list/detail side panel to filter list quickly:
- All Items
- Active Items
- Inactive Items
- Sales
- Purchases
- Services
- Inventory Items (shown only when global inventory is enabled)
- Non-Inventory Items (shown only when global inventory is enabled)

### 3.2 Search (Items)
Search icon opens advanced search modal. Filter fields:
- Item Name
- Description
- Rate
- Purchase Rate
- Sales Account
- Purchase Account
- Usage Unit
- Status filter

### 3.3 Three-dot Action Menu
Present on major list views. Common actions:
- Sort by
- Import
- Export
- Preferences (where applicable)
- Refresh List

### 3.4 Bulk Selection Bar (Items List)
Appears when one or more rows are selected:
- Bulk Update
- New Transaction dropdown
- Mark as Active
- Mark as Inactive
- Delete

## 4. Items Module

## 4.1 What an Item stores
Each item can store:
- basic identity (name, type, unit, SKU, image),
- sales defaults,
- purchase defaults,
- tax defaults,
- inventory settings (optional),
- tags,
- associated price lists.

## 4.2 New/Edit Item Form

### Basic section
| UI Label | Purpose | Required | Notes |
|---|---|---|---|
| Name | Item name in list/transactions | Yes | Always required |
| Type (Goods/Service) | Item classification | Yes | Defaults to goods |
| Unit | Usage unit | No | Dropdown options like `BOX`, `CMS`, `DOZ`, `PCS` etc. |
| SKU | Internal code | No | Useful for imports/overwrite |
| Item Image | Product photo | No | Upload supported |

### Sales section
| UI Label | Purpose | Required | Condition |
|---|---|---|---|
| Sales Information (checkbox) | Enable sales defaults | No | Toggle block |
| Selling Price | Default sales rate | Yes | If Sales Information enabled |
| Account | Sales account | Yes | If Sales Information enabled |
| Description | Sales notes | No | If Sales Information enabled |

### Purchase section
| UI Label | Purpose | Required | Condition |
|---|---|---|---|
| Purchase Information (checkbox) | Enable purchase defaults | No | Toggle block |
| Cost Price | Default purchase rate | Yes | If Purchase Information enabled |
| Account | Purchase account | Yes | If Purchase Information enabled |
| Preferred Vendor | Suggested vendor | No | If Purchase Information enabled |
| Description | Purchase notes | No | If Purchase Information enabled |

### Tax + Inventory + Tags section
| UI Label | Purpose | Required | Condition |
|---|---|---|---|
| Apply GST | Taxable flag | No | Optional |
| Intra State Tax Rate (%) | Intra-state default tax | No | Optional |
| Inter State Tax Rate (%) | Inter-state default tax | No | Optional |
| Track Inventory for this item | Enable stock tracking | No | Optional |
| Inventory Account | Stock ledger account | Yes | If Track Inventory enabled |
| Inventory Valuation Method | `FIFO` or `WAC` | Yes | If Track Inventory enabled |
| Opening Stock | Initial quantity | No | New item + track inventory |
| Opening Stock Rate / Unit | Initial cost rate | No | New item + track inventory |
| Reorder Point | Low stock threshold | No | New item + track inventory |
| Associate Tags | Reporting tags | No | Optional |

## 4.3 Important Item Form Rules
- If global inventory is disabled in preferences, inventory fields are hidden and inventory tracking cannot be used on form.
- `Inventory Account` and `Inventory Valuation Method` are required when `Track Inventory` is checked.
- If item already has transactions, Track Inventory toggle becomes locked and shows warning:
  - "You cannot enable/disable inventory tracking once you've created transactions for this item."
- On successful create, user is redirected to that item's detail page.

## 4.4 Item Overview Screen
Overview shows:
- General (item type, unit, created source, tax preference),
- Default tax rates,
- Purchase information,
- Sales information,
- Reporting tags,
- Associated price lists (collapsible).

For inventory items only, right-side inventory panel shows:
- Opening Stock (with Edit button),
- Stock on Hand,
- Committed Stock,
- Available for Sale,
- Reorder point section and warning message if reorder notifications are disabled globally.

## 4.5 Item-level Actions

### Header actions in item detail
- Edit (regular item edit form)
- Adjust Stock (inventory items only)
- More menu:
  - Clone Item
  - Mark as Active / Mark as Inactive
  - Delete

### Inventory-only modals from item detail
- Opening Stock Details modal:
  - Opening Stock
  - Opening Stock Rate per Unit
- Adjust Stock modal:
  - Quantity adjustment or Value adjustment
  - Date, Account, Reason required
  - Save as Draft / Convert to Adjusted
  - Reason management supported inside modal

## 5. Item Preferences (Global Controls)
Route: `inventory/items/preferences`

## 5.1 General settings
| Setting | Purpose |
|---|---|
| Set a decimal rate for your item quantity | Quantity precision |
| Allow duplicate item names | Allows same name for multiple items |
| Enable Enhanced Item Search | Improves item search matching |

## 5.2 Price list settings
| Setting | Purpose | Condition |
|---|---|---|
| Enable Price Lists | Turns on price list module | Always |
| Apply price list at line item level | Allows line-level price list behavior | Only when price lists enabled |

## 5.3 Inventory settings
| Setting | Purpose | Condition |
|---|---|---|
| Enable Inventory Tracking | Global inventory switch | Always |
| Inventory Start Date | Inventory base date | Required when inventory enabled |
| Show Out of Stock warning | Warn when stock < 0 | When inventory enabled |
| Notify on reorder | Notify when reorder point reached | When inventory enabled |
| Notify To | Notification user/email | Required when notify on reorder is enabled |
| Track landed cost on items | Additional costing option | When inventory enabled |

Protection rule:
- Inventory cannot be disabled if tracked inventory items already exist.
- Error shown: `Inventory tracking cannot be disabled as inventory item(s) exist!`

## 6. Item Import (3-Step Flow)
Route: `inventory/items/import`

## 6.1 Step 1: Configure
- Upload file: CSV, TSV/TXT, XLS (max 25 MB).
- Duplicate Handling:
  - Skip Duplicates
  - Overwrite items
- If overwrite selected, choose unique match field:
  - SKU or Item Name
- Select character encoding and delimiter.
- Sample file download is available.

## 6.2 Step 2: Map Fields
System fields are mapped against uploaded headers.

Item Details map contains fields like:
- Item Name (required)
- SKU
- Description
- Rate
- Status
- Product Type
- Account
- Usage unit
- Purchase Description
- Purchase Rate
- Item Type
- Sellable
- Purchasable
- Track Inventory
- Purchase Account
- Inventory Account
- Inventory Valuation Method
- Reorder Point
- Vendor
- Initial Stock
- Initial Stock Rate

Tax Details map contains:
- Tax Name
- Tax Type
- Tax Percentage

Validation highlights:
- Item Name mapping is required.
- Product Type or Item Type (at least one) is required.
- At least one rate mapping is required (Sales Rate or Purchase Rate).
- In overwrite mode, selected unique field must be mapped.
- Same import column cannot be mapped to multiple system fields.

## 6.3 Step 3: Preview and Import
Preview sections:
- Ready rows
- Skipped rows
- Invalid rows
- Unmapped fields
- Mapped record preview table

Final `Import` commits valid rows and shows import summary.

## 6.4 Import quality behaviors
- Filename cleanup handles edge names like `__file.csv__`.
- File extension is normalized before validation.
- Auto-map is attempted using exact header names and aliases.
- Saved mapping template can be reused for future imports.

## 7. Item Export (from 3-dot menu)
Entry points:
- Export Items
- Export Current View

## 7.1 Export Items modal
Fields:
- Module
- All items / specific period
- Export template
- Decimal format
- File format (CSV/XLS/XLSX)
- Optional PII checkbox
- Optional file password (with strength rule note)

Row limit note: 25,000 rows.

## 7.2 Export Current View modal
Differences from full export:
- Exports only visible current view context.
- Extended module/period/template options are hidden.
- PII option hidden.
- Row limit note changes to 10,000 rows.

## 8. Associated Price Lists (inside Item Overview)
Location: item detail -> Overview -> collapsible section `Associated Price Lists`.

UI behavior:
- Tabs: `Sales` and `Purchase`
- Sales table columns: Name, Price, Discount
- Purchase table columns: Name, Price
- `Associate Price List` button opens modal
- Empty state includes `Create Price List` link

Modal behavior:
- Dropdown shows available active price lists of selected tab type.
- Save creates association for current item.

## 9. Price Lists Module

## 9.1 Access requirements
Price Lists page opens only when:
- preference `Enable Price Lists` is ON,
- required tables exist (`price_lists`, `price_list_items`).

If not, user is redirected to preferences with error message.

## 9.2 List screen
Route: `inventory/price-lists`

Main controls:
- Type filter: all/sales/purchases
- Status filter
- Search by name/description
- Sort options
- 3-dot menu:
  - Sort by
  - Import Sales Price Lists
  - Import Purchase Price Lists
  - Export Sales Price Lists
  - Export Purchase Price Lists
  - Disable Price Lists
  - Refresh List

Row actions:
- Edit
- Mark Active/Inactive
- Delete

## 9.3 Create/Edit Price List
Route: `inventory/price-lists/new` and `/edit`

Key fields:
- Name
- Type (sales/purchases)
- Item Rate Mode:
  - Percentage (markup/markdown + percentage + round-off)
  - Individual (item-wise custom rates)
- Currency
- Description
- Status

Save logic stores list and related item rate records.

## 9.4 Price list import/export
- Export implemented (CSV with key columns).
- Import menu links exist; import flow currently placeholder.

## 10. Inventory Adjustments Module

## 10.1 Adjustment list and filters
Route: `inventory/adjustments`

Capabilities:
- Filter by adjustment type and period
- Search by keyword
- Sort by menu in 3-dot
- Import/Export from 3-dot:
  - Quantity Adjustments
  - Value Adjustments

## 10.2 New/Edit Adjustment
Fields include:
- Adjustment type (quantity/value)
- Date
- Account
- Reference number
- Reason
- Description
- Item rows with quantity/value columns based on type
- Attachment support

Actions:
- Save as Draft
- Convert to Adjusted

## 10.3 Adjustment detail
Route: `inventory/adjustments/{id}`

Features:
- Draft or Adjusted status view
- Convert Draft -> Adjusted
- Download PDF
- Upload/download attachments
- Delete/bulk delete support

## 10.4 Adjustment validations
- Date, account, reason required.
- Quantity adjustment cannot be zero.
- Value adjustment is blocked when stock is zero.
- Invalid lines are rejected with row-specific messages.

## 10.5 Adjustment import/export
Route family: `inventory/adjustments/import/{quantity|value}`

3-step flow:
- Configure
- Map Fields
- Preview

Preview includes:
- Ready count
- Skipped count
- Unmapped fields
- Row-wise preview with status

Supports:
- Sample download
- Mapping template save/reuse
- Export templates for quantity/value

## 11. Project Architecture and Inventory File Structure

Inventory module follows standard MVC flow:
- `Routes` receive URL requests.
- `Controllers` validate/process business logic.
- `Models` read/write DB tables.
- `Views` render UI.

Typical request flow example:
- `inventory/items` -> `Routes.php` -> `Items::index()` -> `ItemModel` -> `app/Views/Inventory/items/index.php`

Inventory file structure:

```text
app/
  Config/
    Routes.php                        # inventory/* route map
  Controllers/
    Inventory/
      Items.php
      PriceLists.php
      Adjustments.php
      AdjustmentImports.php
  Models/
    Inventory/
      ItemModel.php
      ItemPreferenceModel.php
      StockMovementModel.php
      PriceListModel.php
      PriceListItemModel.php
      InventoryAdjustmentModel.php
  Views/
    Inventory/
      items/
      price_lists/
      adjustments/
  Database/
    Migrations/
      Inventory/
```

## 12. Database Schema (Inventory Tables and Columns)

## 12.1 `items`
Columns:
- `id`
- `name`
- `sku`
- `type`
- `is_active`
- `unit`
- `is_taxable`
- `description`
- `sales_enabled`
- `sales_rate`
- `tax_rate_intra`
- `tax_rate_inter`
- `sales_account`
- `sales_description`
- `purchase_enabled`
- `purchase_rate`
- `purchase_account`
- `purchase_description`
- `track_inventory`
- `inventory_account`
- `opening_stock`
- `opening_stock_rate`
- `reorder_point`
- `preferred_vendor`
- `reporting_tags`
- `image_path`
- `created_at`
- `updated_at`

## 12.2 `stock_movements`
Columns:
- `id`
- `item_id`
- `direction` (`in`/`out`)
- `quantity`
- `source_type`
- `source_id`
- `note`
- `created_at`

## 12.3 `item_preferences`
Columns:
- `id`
- `inventory_enabled`
- `inventory_start_date`
- `notify_on_reorder`
- `notify_user`
- `quantity_precision`
- `allow_duplicate_item_names`
- `enhanced_item_search`
- `price_lists_enabled`
- `line_item_pricebook`
- `warning_out_of_stock`
- `track_landed_cost`
- `created_at`
- `updated_at`

## 12.4 `inventory_adjustments`
Columns:
- `id`
- `item_id`
- `adjustment_type` (`quantity`/`value`)
- `status` (`draft`/`adjusted`)
- `adjustment_date`
- `adjustment_account`
- `reference_number`
- `reason`
- `description`
- `quantity_available`
- `new_quantity_on_hand`
- `quantity_adjusted`
- `cost_price`
- `current_value`
- `changed_value`
- `adjusted_value`
- `applied_movement_id`
- `created_at`
- `updated_at`

## 12.5 `inventory_adjustment_attachments`
Columns:
- `id`
- `adjustment_id`
- `file_name`
- `file_path`
- `mime_type`
- `file_size`
- `created_at`
- `updated_at`

## 12.6 `price_lists`
Columns:
- `id`
- `name`
- `type` (`sales`/`purchases`)
- `item_rate_mode` (`percentage`/`individual`)
- `percentage_type` (`markup`/`markdown`)
- `percentage_value`
- `round_off_to`
- `currency`
- `description`
- `status` (`active`/`inactive`)
- `created_by`
- `updated_by`
- `created_at`
- `updated_at`

## 12.7 `price_list_items`
Columns:
- `id`
- `price_list_id`
- `item_id`
- `standard_rate`
- `custom_rate`
- `created_at`
- `updated_at`

Unique key:
- `price_list_id + item_id`

## 12.8 Key Relationships
- `stock_movements.item_id` -> `items.id`
- `inventory_adjustments.item_id` -> `items.id`
- `inventory_adjustments.applied_movement_id` -> `stock_movements.id`
- `inventory_adjustment_attachments.adjustment_id` -> `inventory_adjustments.id`
- `price_list_items.price_list_id` -> `price_lists.id`
- `price_list_items.item_id` -> `items.id`

## 13. Conditional Behavior Matrix
| Condition | Result |
|---|---|
| Global inventory OFF | Inventory-specific item filters/fields hidden |
| Item has transactions | Track Inventory toggle locked on edit |
| Global reorder notify OFF | Reorder warning shown in inventory panel |
| Price lists OFF | Price list module and associations blocked |
| No selected rows in bulk bar | Bulk actions are unavailable |
| Item not inventory-tracked | Adjust Stock and inventory panel not shown |

## 14. Quick Operating Checklist
- Creating service item: keep Track Inventory OFF.
- Creating stock item: Track Inventory ON + Inventory Account + Valuation Method.
- Reorder alerts: set reorder point on item and enable reorder notification in preferences.
- Bulk status update: select rows first, then mark active/inactive from bulk bar.
- Import overwrite: verify unique field mapping before final import.
- Price list usage: enable in preferences first, then create/associate lists.

## 15. Troubleshooting
- `Inventory tracking cannot be disabled as inventory item(s) exist!`
  - Disable blocked because tracked items already exist.

- `You cannot enable/disable inventory tracking once you've created transactions for this item.`
  - Track inventory lock is expected for transaction-linked items.

- Import says duplicate field mapped multiple times
  - Same source column mapped to more than one system field.

- Import shows unmapped fields
  - Optional fields may stay unmapped; required fields must be mapped.

- Price lists not opening
  - Enable Price Lists in Item Preferences and ensure price list tables exist.
