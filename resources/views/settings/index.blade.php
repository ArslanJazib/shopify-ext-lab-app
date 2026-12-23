@extends('layouts.shopify')

@section('page-content')
    <s-page heading="Settings">
        <x-error-banner :message="$error" />

        @if ($status)
            <s-section heading="Store setup">
                <s-paragraph>These create the fields the app stores its data in. Each one only needs to be set up once.</s-paragraph>

                <s-stack gap="base">
                    @foreach ([
                        ['Swatch colour field', 'A colour on each variant, shown as a dot in the variants table.', $status['swatchField'], 'settings.swatch-field'],
                        ['Size guides', 'Reusable size charts (name, unit, chart).', $status['sizeGuideDefinition'], 'settings.size-guides'],
                        ['Size guide on products', 'Links one size guide to a product. Needs size guides first.', $status['sizeGuideField'], 'settings.size-guide-field'],
                    ] as [$heading, $text, $ready, $route])
                        <s-box padding="base" background="subdued" borderRadius="base">
                            <s-stack direction="inline" gap="base" justifyContent="space-between" alignItems="center">
                                <s-stack gap="small-200">
                                    <s-text type="strong">{{ $heading }}</s-text>
                                    <s-text>{{ $text }}</s-text>
                                </s-stack>

                                @if ($ready)
                                    <s-badge tone="success">✓ Ready</s-badge>
                                @else
                                    <x-shopify-form :action="route($route)">
                                        <s-button type="submit" variant="primary">Set up</s-button>
                                    </x-shopify-form>
                                @endif
                            </s-stack>
                        </s-box>
                    @endforeach
                </s-stack>
            </s-section>
        @endif
    </s-page>
@endsection
