<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Items Per Page
    |--------------------------------------------------------------------------
    |
    | How many products or orders the list pages request from Shopify at once.
    |
    */

    'per_page' => (int) env('SHOPIFY_PER_PAGE', 15),

];
