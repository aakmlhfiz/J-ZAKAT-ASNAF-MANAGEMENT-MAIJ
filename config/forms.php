<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Downloadable forms
    |--------------------------------------------------------------------------
    | Public/portal forms are kept in their own configuration so they remain
    | available independently of any document-processing feature.
    */
    'maij_borang' => [
        'path' => env('MAIJ_BORANG_PATH', resource_path('forms/MAIJ-Borang-Agihan-Zakat-blank.pdf')),
        'filename' => 'Borang-Bantuan-MAIJ.pdf',
    ],
];
