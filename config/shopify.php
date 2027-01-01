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

    /*
    |--------------------------------------------------------------------------
    | App-owned Metafields and Metaobjects
    |--------------------------------------------------------------------------
    |
    | "$app:" namespaces and types belong to this app: only it can create the
    | definitions, so two apps can use the same names without clashing.
    |
    */

    'swatch' => [
        'owner_type' => 'PRODUCTVARIANT',
        'namespace' => '$app:swatch',
        'key' => 'color',
        'type' => 'color',
    ],

    'size_guide' => [
        'type' => '$app:size_guide',
        'link_namespace' => '$app:size_guide',
        'link_key' => 'guide',
    ],

    // The customer "registration field" (copies Customer Registration Fields).
    'registration_field' => [
        'owner_type' => 'CUSTOMER',
        'namespace' => '$app:registration',
        'key' => 'company',
        'name' => 'Company name',
        'type' => 'single_line_text_field',
    ],

    /*
    |--------------------------------------------------------------------------
    | Storefront Extension
    |--------------------------------------------------------------------------
    |
    | "app_handle" is the app's name in theme block types (shopify://apps/ext-lab/...).
    | "embed_handle" is the file name of the app embed in extensions/storefront/blocks.
    | The settings metafield belongs to the app installation, and the blocks read it
    | as app.metafields.storefront.settings, so change both places together.
    |
    */

    'storefront' => [
        'app_handle' => env('SHOPIFY_APP_HANDLE', 'ext-lab'),
        'embed_handle' => 'help-button',
        'settings_namespace' => 'storefront',
        'settings_key' => 'settings',
    ],

];
