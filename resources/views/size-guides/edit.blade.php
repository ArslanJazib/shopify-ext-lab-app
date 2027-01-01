@extends('layouts.shopify')

@section('page-content')
    <s-page heading="{{ $sizeGuide?->name ?? 'Size guide' }}">
        <s-link slot="breadcrumb-actions" href="{{ URL::tokenRoute('size-guides.index') }}">Size guides</s-link>

        <x-error-banner :message="$error" />

        @if ($sizeGuide)
            <s-section>
                <s-paragraph>Handle: <s-text type="strong">{{ $sizeGuide->handle }}</s-text>. Enter it in the theme editor to make this the default size guide.</s-paragraph>

                <x-shopify-form :action="route('size-guides.update', ['sizeGuide' => $sizeGuide->id])" method="PUT">
                    <s-stack gap="base">
                        <x-size-guide-form :size-guide="$sizeGuide" />
                        <s-stack direction="inline" justifyContent="end">
                            <s-button type="submit" variant="primary">Save size guide</s-button>
                        </s-stack>
                    </s-stack>
                </x-shopify-form>
            </s-section>
        @endif
    </s-page>
@endsection
