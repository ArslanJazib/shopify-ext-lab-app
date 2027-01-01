@extends('layouts.shopify')

@section('page-content')
    <s-page heading="Quote request from {{ $quote->name }}">
        <s-link slot="breadcrumb-actions" href="{{ URL::tokenRoute('quote-requests.index') }}">Quote requests</s-link>

        <x-error-banner />

        <s-section heading="Request">
            <s-stack gap="small-200">
                <s-text>Received: {{ $quote->created_at->format('M j, Y H:i') }}</s-text>
                <s-text>Email: <s-link href="mailto:{{ $quote->email }}">{{ $quote->email }}</s-link></s-text>
                <s-text>Product: <s-link href="{{ $productUrl }}">{{ $quote->product_title }}</s-link></s-text>
                <s-text>Quantity: {{ $quote->quantity }}</s-text>
                @if ($quote->customer_id)
                    <s-text>Logged in as: <s-link href="{{ URL::tokenRoute('customers.show', ['customer' => $quote->customer_id]) }}">View the customer</s-link></s-text>
                @else
                    <s-text>Sent as a guest</s-text>
                @endif
            </s-stack>
        </s-section>

        <s-section heading="Message">
            <s-paragraph><span style="white-space: pre-line">{{ $quote->message ?: 'No message' }}</span></s-paragraph>
        </s-section>

        <s-section heading="Status">
            <x-shopify-form :action="route('quote-requests.update', ['quoteRequest' => $quote->id])" method="PUT">
                <s-stack direction="inline" gap="base" alignItems="end">
                    <s-select name="status" label="Status" value="{{ $quote->status->value }}" error="{{ $errors->first('status') }}">
                        @foreach ($statuses as $value => $label)
                            <s-option value="{{ $value }}">{{ $label }}</s-option>
                        @endforeach
                    </s-select>
                    <s-button type="submit" variant="primary">Save status</s-button>
                </s-stack>
            </x-shopify-form>
        </s-section>

        <s-section heading="Draft order">
            @if ($quote->draft_order_id)
                <s-link href="{{ URL::tokenRoute('draft-orders.show', ['draftOrder' => $quote->draft_order_id]) }}">View the draft order</s-link>
            @elseif ($quote->variant_id)
                <x-shopify-form :action="route('quote-requests.draft-order.store', ['quoteRequest' => $quote->id])">
                    <s-button type="submit">Create draft order</s-button>
                </x-shopify-form>
            @else
                <s-paragraph>The customer didn't choose a variant, so create the draft order by hand.</s-paragraph>
            @endif
        </s-section>
    </s-page>
@endsection
