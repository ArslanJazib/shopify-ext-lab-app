@extends('layouts.shopify')

@section('page-content')
    <s-page heading="Dashboard">
        <x-error-banner :message="$error" />

        @if ($summary)
            <s-section heading="Overview">
                <s-stack direction="inline" gap="base">
                    @foreach ([
                        'Total products' => $summary->totalProducts,
                        'Active products' => $summary->activeProducts,
                        'Total orders' => $summary->totalOrders,
                        'Unfulfilled orders' => $summary->unfulfilledOrders,
                    ] as $label => $value)
                        <s-box padding="base" background="subdued" borderRadius="base">
                            <s-text>{{ $label }}</s-text>
                            <s-heading>{{ number_format($value) }}</s-heading>
                        </s-box>
                    @endforeach
                </s-stack>
            </s-section>

            <s-section heading="Orders today">
                <s-stack direction="inline" gap="base">
                    <s-box padding="base" background="subdued" borderRadius="base">
                        <s-text>From the API (live)</s-text>
                        <s-heading>{{ number_format($summary->ordersToday) }}</s-heading>
                    </s-box>

                    <s-box padding="base" background="subdued" borderRadius="base">
                        <s-text>Received today (via webhooks)</s-text>
                        <s-heading>{{ number_format($ordersReceivedToday) }}</s-heading>
                    </s-box>
                </s-stack>

                <s-paragraph>A difference means a webhook is late, failed or was never delivered. See the <s-link href="{{ URL::tokenRoute('webhook-events.index') }}">webhook log</s-link>.</s-paragraph>
            </s-section>

            <s-section heading="Recent orders">
                @if ($summary->recentOrders === [])
                    <x-empty-state heading="No orders yet" text="Orders from your store will show up here." />
                @else
                    <s-table>
                        <s-table-header-row>
                            <s-table-header listSlot="primary">Order</s-table-header>
                            <s-table-header>Date</s-table-header>
                            <s-table-header>Customer</s-table-header>
                            <s-table-header format="currency">Total</s-table-header>
                            <s-table-header listSlot="inline">Payment</s-table-header>
                            <s-table-header>Fulfillment</s-table-header>
                        </s-table-header-row>

                        <s-table-body>
                            @foreach ($summary->recentOrders as $order)
                                <s-table-row>
                                    <s-table-cell>
                                        <s-link href="{{ URL::tokenRoute('orders.show', ['order' => $order->id]) }}">{{ $order->name }}</s-link>
                                    </s-table-cell>
                                    <s-table-cell>{{ $order->date }}</s-table-cell>
                                    <s-table-cell>{{ $order->customer }}</s-table-cell>
                                    <s-table-cell>{{ $order->totalLabel }}</s-table-cell>
                                    <s-table-cell><x-status-badge :label="$order->financialLabel" :tone="$order->financialTone" /></s-table-cell>
                                    <s-table-cell><x-status-badge :label="$order->fulfillmentLabel" :tone="$order->fulfillmentTone" /></s-table-cell>
                                </s-table-row>
                            @endforeach
                        </s-table-body>
                    </s-table>
                @endif
            </s-section>

            <s-stack direction="inline" gap="base">
                <s-link href="{{ URL::tokenRoute('products.index') }}">View all products</s-link>
                <s-link href="{{ URL::tokenRoute('orders.index') }}">View all orders</s-link>
            </s-stack>
        @endif
    </s-page>
@endsection
