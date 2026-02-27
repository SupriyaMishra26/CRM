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
    $routes->get('items', 'Sales\ItemController::index');
    $routes->get('quotes', 'Sales\QuoteController::index');
    $routes->get('orders', 'Sales\OrderController::index');
    $routes->get('invoices', 'Sales\InvoiceController::index');
    $routes->get('invoices/new', 'Sales\InvoiceController::create');
    $routes->post('invoices', 'Sales\InvoiceController::store');
    $routes->get('invoices/(:num)', 'Sales\InvoiceController::show/$1');
    $routes->get('invoices/(:num)/edit', 'Sales\InvoiceController::edit/$1');
    $routes->post('invoices/(:num)', 'Sales\InvoiceController::update/$1');
    $routes->post('invoices/(:num)/delete', 'Sales\InvoiceController::delete/$1');
    $routes->get('payments', 'Sales\PaymentController::index');
    $routes->get('reports/gst', 'Sales\ReportController::gst');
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
