@extends('layouts.shopify')

@section('page-content')
    <s-page heading="Add product">
        <s-link slot="breadcrumb-actions" href="{{ URL::tokenRoute('products.index') }}">Products</s-link>

        <x-error-banner />

        <s-section>
            <x-shopify-form :action="route('products.store')">
                <s-stack gap="base">
                    <x-product-form :statuses="$statuses" />

                    <s-stack direction="inline" justifyContent="end">
                        <s-button type="submit" variant="primary">Save product</s-button>
                    </s-stack>
                </s-stack>
            </x-shopify-form>
        </s-section>
    </s-page>
@endsection
