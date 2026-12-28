@extends('layouts.shopify')

@section('page-content')
    <s-page heading="Settings">
        <x-error-banner :message="$error" />

        @if ($status)
            <s-section heading="Store setup">
                <s-paragraph>The app creates these fields in your store automatically after it's installed.</s-paragraph>

                <s-stack gap="base">
                    @foreach ([
                        ['Swatch colour field', 'A colour on each variant, shown as a dot in the variants table.', $status['swatchField']],
                        ['Size guides', 'Reusable size charts (name, unit, chart).', $status['sizeGuideDefinition']],
                        ['Size guide on products', 'Links one size guide to a product.', $status['sizeGuideField']],
                        [config('shopify.registration_field.name').' on customers', 'The registration field shown on each customer page.', $status['registrationField']],
                    ] as [$heading, $text, $ready])
                        <s-box padding="base" background="subdued" borderRadius="base">
                            <s-stack direction="inline" gap="base" justifyContent="space-between" alignItems="center">
                                <s-stack gap="small-200">
                                    <s-text type="strong">{{ $heading }}</s-text>
                                    <s-text>{{ $text }}</s-text>
                                </s-stack>

                                @if ($ready)
                                    <s-badge tone="success">Ready</s-badge>
                                @else
                                    <s-badge tone="warning">Not set up</s-badge>
                                @endif
                            </s-stack>
                        </s-box>
                    @endforeach
                </s-stack>

                @if (in_array(false, $status, true))
                    <x-shopify-form :action="route('settings.setup')">
                        <s-button type="submit" variant="primary">Run setup again</s-button>
                    </x-shopify-form>
                @endif
            </s-section>
        @endif
    </s-page>
@endsection
