<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Route registration
    |--------------------------------------------------------------------------
    |
    | The package mounts a small UI + JSON controller under this prefix. Set
    | `enabled` to false if you only want to use the services programmatically.
    */
    'routes' => [
        'enabled'    => true,
        'prefix'     => 'imsb',
        'middleware' => ['web'],
        'name'       => 'imsb.',
    ],

    /*
    |--------------------------------------------------------------------------
    | Storage disk for generated CSVs and uploaded result files
    |--------------------------------------------------------------------------
    */
    'disk' => env('IMSB_DISK', 'local'),
    'path' => 'imsb',

    /*
    |--------------------------------------------------------------------------
    | Exportable models
    |--------------------------------------------------------------------------
    |
    | Each entry: a key shown in the UI => fully-qualified model class.
    | The model must use JerseyMike\ImsbLink\Concerns\ImsbExportable.
    */
    'exportables' => [
        // 'customers' => \App\Models\Customer::class,
    ],

    /*
    |--------------------------------------------------------------------------
    | Export options
    |--------------------------------------------------------------------------
    */
    'export' => [
        // Use 'name' (combined) by default. Set to 'split' to emit
        // fname/mname/lname columns instead.
        'name_format' => 'combined',

        // Use 'city-state-zip' (combined) or 'split' for city/state/zip columns.
        'city_state_zip_format' => 'split',

        // What to do when a value exceeds the IMsb max length.
        // 'truncate' (default) | 'reject' | 'ignore'
        'overflow' => 'truncate',
    ],

    /*
    |--------------------------------------------------------------------------
    | Write-back columns
    |--------------------------------------------------------------------------
    |
    | After importing IMsb results, set these columns on the source model
    | from the IMsb result columns (right-hand side). Models without a given
    | column are silently skipped.
    */
    'write_back' => [
        'imb_barcode'      => 'encodedimbno',
        'imb_tray_id'      => 'presorttrayid',
        'imb_presort_date' => 'presortdate',
    ],
];
