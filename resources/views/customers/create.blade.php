@extends('layouts.shopify')

@section('page-content')
    <s-page heading="Add customer">
        <s-link slot="breadcrumb-actions" href="{{ URL::tokenRoute('customers.index') }}">Customers</s-link>

        <x-error-banner />

        <s-section>
            <x-shopify-form :action="route('customers.store')">
                <s-stack gap="base">
                    <x-customer-form />

                    <s-stack direction="inline" justifyContent="end">
                        <s-button type="submit" variant="primary">Save customer</s-button>
                    </s-stack>
                </s-stack>
            </x-shopify-form>
        </s-section>
    </s-page>
@endsection
