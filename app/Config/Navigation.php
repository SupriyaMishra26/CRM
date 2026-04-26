<?php
// app/Config/Navigation.php
namespace Config;

class Navigation 
{
    public array $menu = [
        // Section 1
        // [
        //     'items' => [
        //         [
        //             'title' => 'Dashboard',
        //             'href'  => 'dashboard',
        //             'icon'  => 'layout-dashboard',
        //         ],
        //     ],
        // ],

        // Section 2
        // [
        //     'items' => [
        //         [
        //             'title' => 'All Tickets',
        //             'href'  => 'tickets',
        //             'icon'  => 'ticket',
        //         ],
        //     ],
        // ],

        // Section 3 â€“ Repairing
        // [
        //     'items' => [
        //         [
        //             'title' => 'Repairing',
        //             'icon'  => 'wrench',
        //             'submenu' => [
        //                 ['title' => 'Analytics', 'href' => 'repairing/analytics'],
        //                 ['title' => 'Financial', 'href' => 'repairing/financial'],
        //                 // Yahan se Inventory hata diya
        //             ],
        //         ],
        //     ],
        // ],

        // Section 4 â€“ Inventory (NEW MAIN MODULE)
        [
            'items' => [
                [
                    'title' => 'Inventory',
                    'icon'  => 'boxes', // koi bhi lucide icon jo tujhe pasand ho
                    'submenu' => [
                        ['title' => 'Items', 'href' => 'inventory/items'],
                        ['title' => 'Inventory Adjustments', 'href' => 'inventory/adjustments'],
                        ['title' => 'Price Lists', 'href' => 'inventory/price-lists'],
                        // baad me: ['title' => 'Warehouses', ...] etc.
                    ],
                ],
            ],
        ],

        // Section 5 â€“ Sales
        [
            'items' => [
                [
                    'title' => 'Sales',
                    'icon'  => 'shopping-cart',
                    'submenu' => [
                        // ['title' => 'Dashboard', 'href' => 'sales/dashboard'],
                        // ['title' => 'Customers', 'href' => 'sales/customers'],
                        // ['title' => 'Items', 'href' => 'sales/items'],
                        // ['title' => 'Quotations', 'href' => 'sales/quotes'],
                        // ['title' => 'Sales Orders', 'href' => 'sales/orders'],
                        ['title' => 'Invoices', 'href' => 'sales/invoices'],
                        ['title' => 'Recurring Invoices', 'href' => 'sales/invoices/recurring'],
                        ['title' => 'Credit Notes', 'href' => 'sales/credit-notes'],
                        // ['title' => 'Payments', 'href' => 'sales/payments'],
                        // ['title' => 'GST Reports', 'href' => 'sales/reports/gst'],
                    ],
                ],
            ],
        ],

        // Section 6 Ã¢â‚¬â€œ Purchase
        [
            'items' => [
                [
                    'title' => 'Purchase',
                    'icon'  => 'shopping-bag',
                    'submenu' => [
                        ['title' => 'Bills', 'href' => 'purchase/bills'],
                        ['title' => 'Recurring Bills', 'href' => 'purchase/bills/recurring'],
                        ['title' => 'Vendor Credits', 'href' => 'purchase/vendor-credits'],
                        ['title' => 'Payments Made', 'href' => 'purchase/payments'],
                    ],
                ],
            ],
        ],

        // ... CRM, Biometric etc. baad me isi pattern pe
    ];
}
