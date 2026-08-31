<?php

use App\Enums\ValuationMethod;

return [
    /*
    |--------------------------------------------------------------------------
    | Roles
    |--------------------------------------------------------------------------
    | Spatie roles seeded for the application. Guard: web.
    */
    'roles' => [
        'admin',
        'warehouse-manager',
        'inventory-staff',
        'viewer',
    ],

    /*
    |--------------------------------------------------------------------------
    | Purchase Orders
    |--------------------------------------------------------------------------
    */
    'po_number_prefix' => 'PO-',
    'po_number_padding' => 6,
    'default_tax_rate' => 0.0,

    /*
    |--------------------------------------------------------------------------
    | Stock Adjustments / Transfers numbering
    |--------------------------------------------------------------------------
    */
    'adjustment_number_prefix' => 'ADJ-',
    'transfer_number_prefix' => 'TRF-',
    'number_padding' => 6,

    /*
    |--------------------------------------------------------------------------
    | Valuation
    |--------------------------------------------------------------------------
    */
    'default_valuation_method' => ValuationMethod::WeightedAverage->value,

    /*
    |--------------------------------------------------------------------------
    | Alerts & scheduling thresholds
    |--------------------------------------------------------------------------
    */
    'dead_stock_days' => 90,
    'expiring_batch_days' => 30,

    /*
    |--------------------------------------------------------------------------
    | Economic Order Quantity defaults
    |--------------------------------------------------------------------------
    */
    'eoq' => [
        'ordering_cost' => 50.0,
        'holding_cost_rate' => 0.2, // fraction of unit cost per year
    ],
];
