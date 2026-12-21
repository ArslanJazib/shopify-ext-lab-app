@extends('layouts.shopify')

@section('page-content')
    <s-page heading="{{ $detail?->row->title ?? 'Product' }}">
        <s-link slot="breadcrumb-actions" href="{{ URL::tokenRoute('products.index') }}">Products</s-link>

        <x-error-banner :message="$error" />

        @if ($detail)
            <s-section heading="Overview">
                <s-stack direction="inline" gap="base">
                    @if ($detail->imageUrl)
                        <s-box inlineSize="160px">
                            <s-image src="{{ $detail->imageUrl }}" alt="{{ $detail->imageAlt ?? $detail->row->title }}" aspectRatio="1/1" objectFit="cover" borderRadius="base"></s-image>
                        </s-box>
                    @endif

                    <s-box padding="base" background="subdued" borderRadius="base">
                        <s-text>Status</s-text>
                        <x-status-badge :label="$detail->row->statusLabel" :tone="$detail->row->statusTone" />
                    </s-box>

                    @foreach ([
                        'Vendor' => $detail->row->vendor,
                        'Type' => $detail->productType,
                        'Inventory' => $detail->row->inventoryLabel,
                        'Price from' => $detail->row->priceLabel,
                    ] as $label => $value)
                        <s-box padding="base" background="subdued" borderRadius="base">
                            <s-text>{{ $label }}</s-text>
                            <s-heading>{{ $value ?: '—' }}</s-heading>
                        </s-box>
                    @endforeach
                </s-stack>

                <s-link href="{{ $detail->row->adminUrl }}">Open in Shopify admin</s-link>
            </s-section>

            <s-section heading="Variants">
                <s-table>
                    <s-table-header-row>
                        <s-table-header listSlot="primary">Title</s-table-header>
                        <s-table-header>SKU</s-table-header>
                        <s-table-header format="currency">Price</s-table-header>
                        <s-table-header format="numeric">Inventory</s-table-header>
                    </s-table-header-row>

                    <s-table-body>
                        @foreach ($detail->variants as $variant)
                            <s-table-row>
                                <s-table-cell>{{ $variant['title'] }}</s-table-cell>
                                <s-table-cell>{{ $variant['sku'] ?? '—' }}</s-table-cell>
                                <s-table-cell>{{ $variant['priceLabel'] }}</s-table-cell>
                                <s-table-cell>{{ $variant['inventory'] ?? '—' }}</s-table-cell>
                            </s-table-row>
                        @endforeach
                    </s-table-body>
                </s-table>
            </s-section>
        @endif
    </s-page>
@endsection
