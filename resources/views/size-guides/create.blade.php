@extends('layouts.shopify')

@section('page-content')
    <s-page heading="Add size guide">
        <s-link slot="breadcrumb-actions" href="{{ URL::tokenRoute('size-guides.index') }}">Size guides</s-link>

        <x-error-banner />

        <s-section>
            <x-shopify-form :action="route('size-guides.store')">
                <s-stack gap="base">
                    <x-size-guide-form />
                    <s-stack direction="inline" justifyContent="end">
                        <s-button type="submit" variant="primary">Save size guide</s-button>
                    </s-stack>
                </s-stack>
            </x-shopify-form>
        </s-section>
    </s-page>
@endsection
