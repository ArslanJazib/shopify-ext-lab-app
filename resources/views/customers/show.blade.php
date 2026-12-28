@extends('layouts.shopify')

@section('page-content')
    <s-page heading="{{ $detail?->row->name ?? 'Customer' }}">
        <s-link slot="breadcrumb-actions" href="{{ URL::tokenRoute('customers.index') }}">Customers</s-link>

        <x-error-banner :message="$error" />

        @if ($detail)
            <s-button slot="primary-action" href="{{ URL::tokenRoute('customers.edit', ['customer' => $detail->row->id]) }}">Edit</s-button>

            <s-section heading="Overview">
                <s-stack gap="base">
                    <s-stack direction="inline" gap="base">
                        @foreach ([
                            'Email' => $detail->row->email ?? '—',
                            'Phone' => $detail->phone ?? '—',
                            'Orders' => $detail->row->ordersCount,
                            'Amount spent' => $detail->row->amountSpentLabel,
                            'Customer since' => $detail->customerSince,
                        ] as $label => $value)
                            <s-box padding="base" background="subdued" borderRadius="base">
                                <s-text>{{ $label }}</s-text>
                                <s-heading>{{ $value }}</s-heading>
                            </s-box>
                        @endforeach
                    </s-stack>

                    @if ($detail->tags !== [])
                        <s-stack direction="inline" gap="small-200">
                            @foreach ($detail->tags as $tag)
                                <s-badge>{{ $tag }}</s-badge>
                            @endforeach
                        </s-stack>
                    @endif

                    <s-link href="{{ $detail->row->adminUrl }}">Open in Shopify admin</s-link>
                </s-stack>
            </s-section>

            <s-section heading="{{ $registrationLabel }}">
                <x-shopify-form :action="route('customers.registration-field.update', ['customer' => $detail->row->id])" method="PUT">
                    <s-stack direction="inline" gap="base" alignItems="end">
                        <s-text-field
                            name="registrationField"
                            label="{{ $registrationLabel }}"
                            details="Leave empty to remove it"
                            value="{{ old('registrationField', $detail->registrationField) }}"
                            error="{{ $errors->first('registrationField') }}"
                        ></s-text-field>

                        <s-button type="submit">Save</s-button>
                    </s-stack>
                </x-shopify-form>
            </s-section>

            <s-section heading="Recent orders">
                @if ($detail->recentOrders === [])
                    <x-empty-state heading="No orders yet" text="This customer hasn't placed an order." />
                @else
                    <s-table>
                        <s-table-header-row>
                            <s-table-header listSlot="primary">Order</s-table-header>
                            <s-table-header>Date</s-table-header>
                            <s-table-header format="currency">Total</s-table-header>
                            <s-table-header listSlot="inline">Payment</s-table-header>
                            <s-table-header>Fulfillment</s-table-header>
                        </s-table-header-row>

                        <s-table-body>
                            @foreach ($detail->recentOrders as $order)
                                <s-table-row>
                                    <s-table-cell>
                                        <s-link href="{{ URL::tokenRoute('orders.show', ['order' => $order->id]) }}">{{ $order->name }}</s-link>
                                    </s-table-cell>
                                    <s-table-cell>{{ $order->date }}</s-table-cell>
                                    <s-table-cell>{{ $order->totalLabel }}</s-table-cell>
                                    <s-table-cell><x-status-badge :label="$order->financialLabel" :tone="$order->financialTone" /></s-table-cell>
                                    <s-table-cell><x-status-badge :label="$order->fulfillmentLabel" :tone="$order->fulfillmentTone" /></s-table-cell>
                                </s-table-row>
                            @endforeach
                        </s-table-body>
                    </s-table>
                @endif
            </s-section>
        @endif
    </s-page>
@endsection
