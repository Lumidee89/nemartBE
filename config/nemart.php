<?php

/*
|--------------------------------------------------------------------------
| NEMART platform configuration
|--------------------------------------------------------------------------
| Business rules that the PRD marks as configurable live here so they can be
| changed per environment without code changes.
*/

return [

    'company' => 'NEMTEK SOLUTIONS LTD',

    'currency' => env('NEMART_CURRENCY', 'NGN'),

    // Minutes stock is held for a customer during checkout/payment (PRD §6.3).
    // URL scheme the mobile app registers; the gateway's return page sends the
    // customer back to the app with <scheme>://payment?reference=...
    'app_scheme' => preg_match('/^[a-z][a-z0-9+.-]*$/', (string) env('NEMART_APP_SCHEME', 'nemart')) ? env('NEMART_APP_SCHEME', 'nemart') : 'nemart',

    'reservation_minutes' => (int) env('NEMART_RESERVATION_MINUTES', 30),

    'max_cart_item_quantity' => 999,

    // Delivery pricing — placeholder until delivery partners are chosen (PRD §16.3).
    'delivery' => [
        'flat_fee' => env('NEMART_DELIVERY_FEE', '5000.00'),
        'free_over' => env('NEMART_FREE_DELIVERY_OVER', '500000.00'),
    ],

    'public_api_docs' => (bool) env('NEMART_PUBLIC_API_DOCS', env('APP_ENV') !== 'production'),

    // Also email staff alerts (they always appear in the admin notification inbox).
    'staff_alert_emails' => (bool) env('NEMART_STAFF_ALERT_EMAILS', false),

    // Hours a customer has to pay for an order created from an accepted quotation.
    'quotation_payment_hours' => (int) env('NEMART_QUOTATION_PAYMENT_HOURS', 72),
    'quotation_validity_days' => (int) env('NEMART_QUOTATION_VALIDITY_DAYS', 14),

    // Return window after delivery (PRD §16.4 — business policy, configurable).
    'return_window_days' => (int) env('NEMART_RETURN_WINDOW_DAYS', 7),

    // Whether only verified purchasers may review products (PRD §6.9 — open decision).
    'reviews_require_purchase' => (bool) env('NEMART_REVIEWS_REQUIRE_PURCHASE', true),

    /*
    |--------------------------------------------------------------------------
    | Permissions (PRD §4.2) — enforced server-side via Gate::before.
    |--------------------------------------------------------------------------
    */
    'permissions' => [
        'Catalogue' => [
            'products.view' => 'View products',
            'products.manage' => 'Create and edit products',
            'products.publish' => 'Publish / unpublish products',
            'categories.manage' => 'Manage categories',
            'brands.manage' => 'Manage brands',
            'banners.manage' => 'Manage home-screen slides',
        ],
        'Inventory' => [
            'inventory.view' => 'View inventory',
            'inventory.manage' => 'Adjust stock and record movements',
        ],
        'Procurement' => [
            'suppliers.view' => 'View suppliers',
            'suppliers.manage' => 'Manage suppliers and supplier products',
            'procurement.manage' => 'Manage procurement records',
        ],
        'Orders' => [
            'orders.view' => 'View orders',
            'orders.manage' => 'Process orders and fulfillment',
            'deliveries.manage' => 'Manage deliveries',
        ],
        'Finance' => [
            'payments.view' => 'View payments',
            'refunds.manage' => 'Issue refunds and reconcile',
            'promotions.manage' => 'Manage promotions and discounts',
        ],
        'Customers' => [
            'customers.view' => 'View customer accounts',
            'support.manage' => 'Handle support, warranty and returns',
            'reviews.moderate' => 'Moderate reviews',
            'rfqs.manage' => 'Manage RFQs and quotations',
        ],
        'Compliance' => [
            'compliance.view' => 'View regulatory documents',
            'compliance.review' => 'Approve or reject regulated products',
        ],
        'Administration' => [
            'reports.view' => 'View reports and analytics',
            'audit.view' => 'View audit logs',
            'users.manage' => 'Manage staff and roles',
            'settings.manage' => 'Manage platform configuration',
        ],
    ],

    'roles' => [
        'super_admin' => [
            'label' => 'Super Administrator',
            'description' => 'Full platform configuration and access',
            'permissions' => ['*'],
        ],
        'inventory_manager' => [
            'label' => 'Inventory Manager',
            'description' => 'Inventory, stock levels, stock movements, and availability',
            'permissions' => ['products.view', 'products.manage', 'banners.manage', 'inventory.view', 'inventory.manage', 'suppliers.view', 'reports.view'],
        ],
        'procurement_manager' => [
            'label' => 'Procurement Manager',
            'description' => 'Supplier records, procurement, sourcing, and procurement history',
            'permissions' => ['products.view', 'products.manage', 'suppliers.view', 'suppliers.manage', 'procurement.manage', 'inventory.view', 'rfqs.manage', 'reports.view'],
        ],
        'order_manager' => [
            'label' => 'Order Manager',
            'description' => 'Order processing and fulfillment coordination',
            'permissions' => ['products.view', 'orders.view', 'orders.manage', 'deliveries.manage', 'inventory.view', 'customers.view'],
        ],
        'finance_manager' => [
            'label' => 'Finance Manager',
            'description' => 'Payment records, refunds, reconciliation, and finance reporting',
            'permissions' => ['orders.view', 'payments.view', 'refunds.manage', 'promotions.manage', 'banners.manage', 'reports.view'],
        ],
        'customer_support' => [
            'label' => 'Customer Support',
            'description' => 'Customer inquiries, support, and customer-facing issue handling',
            'permissions' => ['products.view', 'orders.view', 'customers.view', 'support.manage', 'reviews.moderate', 'rfqs.manage'],
        ],
        'compliance_manager' => [
            'label' => 'Compliance Manager',
            'description' => 'Regulatory classifications, documents, and product approval decisions',
            'permissions' => ['products.view', 'compliance.view', 'compliance.review', 'audit.view'],
        ],
    ],
];
