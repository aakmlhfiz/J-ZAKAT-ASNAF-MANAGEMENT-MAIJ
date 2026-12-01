<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Portal uploads
    |--------------------------------------------------------------------------
    | Maximum size for the IC and salary-slip documents attached to a portal
    | application. Values are expressed in kilobytes.
    */
    'max_upload_kb' => (int) env('PORTAL_MAX_UPLOAD_KB', 10240),
];
