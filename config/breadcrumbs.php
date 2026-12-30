<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Breadcrumbs Files
    |--------------------------------------------------------------------------
    |
    | One file per module, like the routes in routes/web. The other options
    | keep the default values of the package.
    |
    */

    'files' => glob(base_path('routes/breadcrumbs/*.php')) ?: [],

];
