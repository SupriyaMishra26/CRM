<?php
// app/Config/Routes.php
use Config\Navigation;
$routes->get('/', 'DashboardController::index');
$routes->get('dashboard', 'DashboardController::index');

// $routes->get('tickets', 'TicketController::index');
// Sidebar state
$routes->post('sidebar/toggle', 'SidebarController::toggle');


// Repairing Module
$routes->group('repairing', function($routes) {
    $routes->get('analytics', 'Repairing\AnalyticsController::index');
    $routes->get('financial', 'Repairing\FinancialController::index');
    $routes->get('inventory', 'Repairing\InventoryController::index');
});
$routes->group('inventory', ['namespace' => 'App\Controllers\Inventory'], static function($routes) {
    $routes->get('items', 'Items::index');
    $routes->get('items/new', 'Items::create');
    $routes->post('items', 'Items::store');
    $routes->post('items/bulk-action', 'Items::bulkAction');
    $routes->get('items/import', 'Items::importForm');
    $routes->post('items/import', 'Items::importHandle');
    $routes->get('items/import/sample', 'Items::importSample');
    $routes->get('items/preferences', 'Items::preferences');
    $routes->post('items/preferences', 'Items::savePreferences');
    $routes->get('adjustments', 'Adjustments::index');
    $routes->get('adjustments/new', 'Adjustments::create');
    $routes->get('adjustments/(:num)/edit', 'Adjustments::edit/$1');
    $routes->get('adjustments/(:num)/pdf', 'Adjustments::downloadPdf/$1');
    $routes->post('adjustments/(:num)/meta', 'Adjustments::updateMeta/$1');
    $routes->post('adjustments/(:num)', 'Adjustments::update/$1');
    $routes->post('adjustments/(:num)/attachments', 'Adjustments::uploadAttachment/$1');
    $routes->get('adjustments/(:num)/attachments/(:num)', 'Adjustments::downloadAttachment/$1/$2');
    $routes->get('adjustments/(:num)', 'Adjustments::show/$1');
    $routes->post('adjustments', 'Adjustments::store');
    $routes->post('adjustments/(:num)/convert', 'Adjustments::convertToAdjusted/$1');
    $routes->post('adjustments/delete', 'Adjustments::bulkDelete');
    $routes->get('adjustments/import/(:segment)', 'AdjustmentImports::form/$1');
    $routes->post('adjustments/import/(:segment)', 'AdjustmentImports::handle/$1');
    $routes->get('adjustments/import/sample/(:segment)', 'AdjustmentImports::sample/$1');
    $routes->get('adjustments/export/(:segment)', 'AdjustmentImports::export/$1');

    $routes->get('price-lists', 'PriceLists::index');
    $routes->get('price-lists/new', 'PriceLists::create');
    $routes->post('price-lists', 'PriceLists::store');
    $routes->get('price-lists/(:num)/edit', 'PriceLists::edit/$1');
    $routes->post('price-lists/(:num)', 'PriceLists::update/$1');
    $routes->post('price-lists/(:num)/status', 'PriceLists::setStatus/$1');
    $routes->post('price-lists/(:num)/delete', 'PriceLists::delete/$1');
    $routes->post('price-lists/disable', 'PriceLists::disableFeature');
    $routes->get('price-lists/export', 'PriceLists::export');
    $routes->get('price-lists/import/(:segment)', 'PriceListImports::form/$1');
    $routes->post('price-lists/import/(:segment)', 'PriceListImports::handle/$1');
    $routes->get('price-lists/import/sample/(:segment)', 'PriceListImports::sample/$1');

    $routes->get('items/(:num)/edit', 'Items::edit/$1');
    $routes->get('items/(:num)', 'Items::show/$1');
    $routes->post('items/(:num)', 'Items::update/$1');
    $routes->post('items/(:num)/delete', 'Items::delete/$1');
    $routes->post('items/(:num)/clone', 'Items::clone/$1');
    $routes->post('items/(:num)/set-active', 'Items::setActive/$1');
    $routes->post('items/(:num)/opening-stock', 'Items::updateOpeningStock/$1');
    $routes->post('items/(:num)/add-stock', 'Items::addStock/$1');
    $routes->post('items/(:num)/reduce-stock', 'Items::reduceStock/$1');
    $routes->post('items/(:num)/adjust-stock', 'Items::adjustStock/$1');
    $routes->post('items/(:num)/associate-price-list', 'Items::associatePriceList/$1');
    $routes->post('items/(:num)/price-lists/(:num)/remove', 'Items::removeAssociatedPriceList/$1/$2');

    $routes->get('warehouses', 'Warehouses::index');
    $routes->get('warehouses/new', 'Warehouses::create');
    $routes->post('warehouses', 'Warehouses::store');
    $routes->get('warehouses/(:num)/edit', 'Warehouses::edit/$1');
    $routes->post('warehouses/(:num)', 'Warehouses::update/$1');
    $routes->post('warehouses/(:num)/delete', 'Warehouses::delete/$1');

    $routes->get('reports/items', 'Reports::items');
    $routes->get('reports/items/download', 'Reports::itemsDownload');
    $routes->get('reports/low-stock', 'Reports::lowStock');
    $routes->get('reports/low-stock/download', 'Reports::lowStockDownload');
    $routes->get('reports/movements', 'Reports::movements');
    $routes->get('reports/movements/download', 'Reports::movementsDownload');
});



// Sales Module  
$routes->group('sales', function($routes) {
    $routes->get('dashboard', 'Sales\DashboardController::index');
    $routes->get('customers', 'Sales\CustomerController::index');
    $routes->post('customers/quick-create', 'Sales\InvoiceController::quickCreateCustomer');
    $routes->post('items/quick-create', 'Sales\InvoiceController::quickCreateItem');
    $routes->get('items', 'Sales\ItemController::index');
    $routes->get('quotes', 'Sales\QuoteController::index');
    $routes->get('orders', 'Sales\OrderController::index');
    $routes->get('invoices', 'Sales\InvoiceController::index');
    $routes->get('invoices/new', 'Sales\InvoiceController::create');
    $routes->get('invoices/recurring', 'Sales\InvoiceController::indexRecurring');
    $routes->get('invoices/template-settings', 'Sales\InvoiceController::pdfTemplateSettings');
    $routes->post('invoices/template-settings', 'Sales\InvoiceController::savePdfTemplateSettings');
    $routes->get('invoices/template-settings/asset/(:segment)', 'Sales\InvoiceController::pdfTemplateAsset/$1');
    $routes->get('invoices/preferences', 'Sales\InvoiceController::invoicePreferences');
    $routes->post('invoices/preferences', 'Sales\InvoiceController::saveInvoicePreferences');
    $routes->get('invoices/recurring/new', 'Sales\InvoiceController::createRecurring');
    $routes->post('invoices', 'Sales\InvoiceController::store');
    $routes->post('invoices/recurring', 'Sales\InvoiceController::storeRecurring');
    $routes->post('invoices/bulk', 'Sales\InvoiceController::bulkInvoiceAction');
    $routes->post('invoices/(:num)/submit-approval', 'Sales\InvoiceController::submitApproval/$1');
    $routes->post('invoices/(:num)/approve', 'Sales\InvoiceController::approveInvoice/$1');
    $routes->post('invoices/(:num)/reject', 'Sales\InvoiceController::rejectInvoice/$1');
    $routes->post('invoices/(:num)/mark-sent', 'Sales\InvoiceController::markInvoiceSent/$1');
    $routes->post('invoices/(:num)/record-payment', 'Sales\InvoiceController::recordInvoicePayment/$1');
    $routes->post('invoices/(:num)/write-off', 'Sales\InvoiceController::writeOffInvoice/$1');
    $routes->post('invoices/(:num)/cancel-write-off', 'Sales\InvoiceController::cancelInvoiceWriteOff/$1');
    $routes->get('invoices/recurring/(:num)/pdf', 'Sales\InvoiceController::downloadRecurringPdf/$1');
    $routes->get('invoices/recurring/(:num)', 'Sales\InvoiceController::showRecurring/$1');
    $routes->post('invoices/recurring/(:num)/delete', 'Sales\InvoiceController::deleteRecurring/$1');
    $routes->get('credit-notes', 'Sales\InvoiceController::indexCreditNotes');
    $routes->get('credit-notes/new', 'Sales\InvoiceController::createCreditNote');
    $routes->post('credit-notes', 'Sales\InvoiceController::storeCreditNote');
    $routes->get('credit-notes/(:num)/pdf', 'Sales\InvoiceController::downloadCreditNotePdf/$1');
    $routes->get('credit-notes/(:num)', 'Sales\InvoiceController::showCreditNote/$1');
    $routes->get('credit-notes/(:num)/edit', 'Sales\InvoiceController::editCreditNote/$1');
    $routes->post('credit-notes/(:num)', 'Sales\InvoiceController::updateCreditNote/$1');
    $routes->post('credit-notes/(:num)/delete', 'Sales\InvoiceController::deleteCreditNote/$1');
    $routes->get('debit-notes', 'Sales\InvoiceController::indexDebitNotes');
    $routes->get('debit-notes/new', 'Sales\InvoiceController::createDebitNote');
    $routes->post('debit-notes', 'Sales\InvoiceController::storeDebitNote');
    $routes->get('debit-notes/(:num)/pdf', 'Sales\InvoiceController::downloadDebitNotePdf/$1');
    $routes->get('debit-notes/(:num)', 'Sales\InvoiceController::showDebitNote/$1');
    $routes->get('debit-notes/(:num)/edit', 'Sales\InvoiceController::editDebitNote/$1');
    $routes->post('debit-notes/(:num)', 'Sales\InvoiceController::updateDebitNote/$1');
    $routes->post('debit-notes/(:num)/delete', 'Sales\InvoiceController::deleteDebitNote/$1');
    $routes->match(['GET', 'POST'], 'invoices/import', 'Sales\InvoiceTransferController::importInvoices');
    $routes->get('invoices/import/sample', 'Sales\InvoiceTransferController::sampleInvoices');
    $routes->match(['GET', 'POST'], 'invoices/recurring/import', 'Sales\InvoiceTransferController::importRecurring');
    $routes->get('invoices/recurring/import/sample', 'Sales\InvoiceTransferController::sampleRecurring');
    $routes->post('invoices/recurring/bulk', 'Sales\InvoiceController::bulkRecurringTemplates/recurring');
    $routes->match(['GET', 'POST'], 'credit-notes/import', 'Sales\InvoiceTransferController::importCreditNotes');
    $routes->get('credit-notes/import/sample', 'Sales\InvoiceTransferController::sampleCreditNotes');
    $routes->match(['GET', 'POST'], 'debit-notes/import', 'Sales\InvoiceTransferController::importDebitNotes');
    $routes->get('debit-notes/import/sample', 'Sales\InvoiceTransferController::sampleDebitNotes');
    $routes->match(['GET', 'POST'], 'invoices/debit-notes/import', 'Sales\InvoiceTransferController::importDebitNotes');
    $routes->get('invoices/debit-notes/import/sample', 'Sales\InvoiceTransferController::sampleDebitNotes');
    $routes->match(['GET', 'POST'], 'purchase/bills/import', 'Sales\InvoiceTransferController::importBills');
    $routes->get('purchase/bills/import/sample', 'Sales\InvoiceTransferController::sampleBills');
    $routes->match(['GET', 'POST'], 'purchase/bills/recurring/import', 'Sales\InvoiceTransferController::importRecurringBills');
    $routes->get('purchase/bills/recurring/import/sample', 'Sales\InvoiceTransferController::sampleRecurringBills');
    $routes->post('purchase/bills/recurring/bulk', 'Sales\InvoiceController::bulkRecurringTemplates/recurring_bill');
    $routes->match(['GET', 'POST'], 'purchase/vendor-credits/import', 'Sales\InvoiceTransferController::importVendorCredits');
    $routes->get('purchase/vendor-credits/import/sample', 'Sales\InvoiceTransferController::sampleVendorCredits');
    $routes->get('invoices/export', 'Sales\InvoiceTransferController::exportInvoices');
    $routes->get('invoices/export/current-view', 'Sales\InvoiceTransferController::exportCurrentView');
    $routes->get('invoices/export/e-way-bill', 'Sales\InvoiceTransferController::exportEwayBill');
    $routes->get('invoices/recurring/export', 'Sales\InvoiceTransferController::exportRecurring');
    $routes->get('credit-notes/export', 'Sales\InvoiceTransferController::exportCreditNotes');
    $routes->get('credit-notes/export/current-view', 'Sales\InvoiceTransferController::exportCreditNotes');
    $routes->get('debit-notes/export', 'Sales\InvoiceTransferController::exportDebitNotes');
    $routes->get('debit-notes/export/current-view', 'Sales\InvoiceTransferController::exportDebitNotes');
    $routes->get('purchase/bills/export', 'Sales\InvoiceTransferController::exportBills');
    $routes->get('purchase/bills/export/current-view', 'Sales\InvoiceTransferController::exportBills');
    $routes->get('purchase/bills/recurring/export', 'Sales\InvoiceTransferController::exportRecurringBills');
    $routes->get('purchase/vendor-credits/export', 'Sales\InvoiceTransferController::exportVendorCredits');
    $routes->get('purchase/vendor-credits/export/current-view', 'Sales\InvoiceTransferController::exportVendorCredits');
    $routes->get('invoices/(:num)/pdf', 'Sales\InvoiceController::downloadPdf/$1');
    $routes->get('invoices/(:num)', 'Sales\InvoiceController::show/$1');
    $routes->get('invoices/(:num)/edit', 'Sales\InvoiceController::edit/$1');
    $routes->post('invoices/(:num)', 'Sales\InvoiceController::update/$1');
    $routes->post('invoices/(:num)/delete', 'Sales\InvoiceController::delete/$1');
    $routes->get('payments', 'Sales\PaymentController::index');
    $routes->get('reports/gst', 'Sales\ReportController::gst');
});

// Purchase Module
$routes->group('purchase', function($routes) {
    $routes->get('bills', 'Sales\InvoiceController::indexBills');
    $routes->get('bills/new', 'Sales\InvoiceController::createBill');
    $routes->post('bills', 'Sales\InvoiceController::storeBill');
    $routes->get('bills/recurring', 'Sales\InvoiceController::indexRecurringBills');
    $routes->get('bills/recurring/new', 'Sales\InvoiceController::createRecurringBill');
    $routes->post('bills/recurring', 'Sales\InvoiceController::storeRecurringBill');
    $routes->post('bills/recurring/bulk', 'Sales\InvoiceController::bulkRecurringTemplates/recurring_bill');
    $routes->get('bills/recurring/(:num)/pdf', 'Sales\InvoiceController::downloadRecurringBillPdf/$1');
    $routes->get('bills/recurring/(:num)', 'Sales\InvoiceController::showRecurringBill/$1');
    $routes->post('bills/recurring/(:num)/delete', 'Sales\InvoiceController::deleteRecurringBill/$1');
    $routes->get('bills/(:num)/pdf', 'Sales\InvoiceController::downloadBillPdf/$1');
    $routes->get('bills/(:num)', 'Sales\InvoiceController::showBill/$1');
    $routes->get('bills/(:num)/edit', 'Sales\InvoiceController::editBill/$1');
    $routes->post('bills/(:num)', 'Sales\InvoiceController::updateBill/$1');
    $routes->post('bills/(:num)/delete', 'Sales\InvoiceController::deleteBill/$1');

    $routes->get('vendor-credits', 'Sales\InvoiceController::indexVendorCredits');
    $routes->get('vendor-credits/new', 'Sales\InvoiceController::createVendorCredit');
    $routes->post('vendor-credits', 'Sales\InvoiceController::storeVendorCredit');
    $routes->get('vendor-credits/(:num)/pdf', 'Sales\InvoiceController::downloadVendorCreditPdf/$1');
    $routes->get('vendor-credits/(:num)', 'Sales\InvoiceController::showVendorCredit/$1');
    $routes->get('vendor-credits/(:num)/edit', 'Sales\InvoiceController::editVendorCredit/$1');
    $routes->post('vendor-credits/(:num)', 'Sales\InvoiceController::updateVendorCredit/$1');
    $routes->post('vendor-credits/(:num)/delete', 'Sales\InvoiceController::deleteVendorCredit/$1');
    $routes->post('vendor-credits/(:num)/refund', 'Sales\InvoiceController::refundVendorCredit/$1');
    $routes->post('vendor-credits/(:num)/void', 'Sales\InvoiceController::voidVendorCredit/$1');

    $routes->get('payments', 'Purchase\PaymentController::index');
    $routes->get('payments/new', 'Purchase\PaymentController::create');
    $routes->post('payments', 'Purchase\PaymentController::store');
    $routes->get('payments/(:num)/edit', 'Purchase\PaymentController::edit/$1');
    $routes->post('payments/(:num)', 'Purchase\PaymentController::update/$1');
    $routes->get('payments/(:num)/pdf', 'Purchase\PaymentController::downloadPdf/$1');
    $routes->get('payments/(:num)/attachments/(:num)', 'Purchase\PaymentController::downloadAttachment/$1/$2');
    $routes->post('payments/(:num)/void', 'Purchase\PaymentController::void/$1');
    $routes->post('payments/(:num)/refund', 'Purchase\PaymentController::refund/$1');
    $routes->post('payments/(:num)/delete', 'Purchase\PaymentController::delete/$1');
    $routes->get('payments/(:num)', 'Purchase\PaymentController::show/$1');
    $routes->match(['GET', 'POST'], 'payments/import', 'Purchase\PaymentTransferController::importPayments');
    $routes->get('payments/import/sample', 'Purchase\PaymentTransferController::samplePayments');
    $routes->get('payments/export', 'Purchase\PaymentTransferController::exportPayments');
    $routes->get('payments/export/current-view', 'Purchase\PaymentTransferController::exportCurrentView');

    $routes->match(['GET', 'POST'], 'bills/import', 'Sales\InvoiceTransferController::importBills');
    $routes->get('bills/import/sample', 'Sales\InvoiceTransferController::sampleBills');
    $routes->match(['GET', 'POST'], 'bills/recurring/import', 'Sales\InvoiceTransferController::importRecurringBills');
    $routes->get('bills/recurring/import/sample', 'Sales\InvoiceTransferController::sampleRecurringBills');
    $routes->match(['GET', 'POST'], 'vendor-credits/import', 'Sales\InvoiceTransferController::importVendorCredits');
    $routes->get('vendor-credits/import/sample', 'Sales\InvoiceTransferController::sampleVendorCredits');
    $routes->get('bills/export', 'Sales\InvoiceTransferController::exportBills');
    $routes->get('bills/export/current-view', 'Sales\InvoiceTransferController::exportBills');
    $routes->get('bills/recurring/export', 'Sales\InvoiceTransferController::exportRecurringBills');
    $routes->get('vendor-credits/export', 'Sales\InvoiceTransferController::exportVendorCredits');
    $routes->get('vendor-credits/export/current-view', 'Sales\InvoiceTransferController::exportVendorCredits');

    $routes->get('vendors', 'Purchase\VendorController::index');
    $routes->get('vendors/new', 'Purchase\VendorController::create');
    $routes->post('vendors', 'Purchase\VendorController::store');
    $routes->get('vendors/(:num)', 'Purchase\VendorController::show/$1');
    $routes->get('vendors/(:num)/edit', 'Purchase\VendorController::edit/$1');
    $routes->post('vendors/(:num)', 'Purchase\VendorController::update/$1');
    $routes->post('vendors/(:num)/delete', 'Purchase\VendorController::delete/$1');
    $routes->post('vendors/quick-create', 'Purchase\VendorController::quickCreate');
    $routes->post('vendors/number-preferences', 'Purchase\VendorController::numberPreferences');
});

// CRM Module (Major)
$routes->group('crm', function($routes) {
    // Customers
    $routes->get('customers', 'Crm\CustomerController::index');
    $routes->get('customers/new', 'Crm\CustomerController::create');
    
   // Items
    $routes->get('items', 'Crm\ItemController::index');
    $routes->get('items/new', 'Crm\ItemController::create');
    
   // Quotes
    $routes->group('quotes', function($routes) {
        $routes->get('/', 'Crm\QuoteController::index');
        $routes->get('new', 'Crm\QuoteController::create');
        $routes->get('templates', 'Crm\QuoteController::templates');
    });
    
    // Orders, Invoices, Payments... (same pattern)
});

// Biometric Module
$routes->group('biometric', function($routes) {
    $routes->get('/', 'Biometric\DashboardController::index');
    $routes->get('employees', 'Biometric\EmployeeController::index');
});

// Default catch-all
$routes->get('(:any)', 'Home::index/$1');
