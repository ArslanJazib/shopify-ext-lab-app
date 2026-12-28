@extends('layouts.shopify')

@section('page-content')
    <s-page heading="{{ $detail ? 'Edit '.$detail->row->name : 'Edit customer' }}">
        <s-link slot="breadcrumb-actions" href="{{ $detail ? URL::tokenRoute('customers.show', ['customer' => $detail->row->id]) : URL::tokenRoute('customers.index') }}">
            {{ $detail?->row->name ?? 'Customers' }}
        </s-link>

        <x-error-banner :message="$error" />

        @if ($detail)
            <s-section>
                <x-shopify-form :action="route('customers.update', ['customer' => $detail->row->id])" method="PUT">
                    <s-stack gap="base">
                        <x-customer-form :customer="$detail" />

                        <s-stack direction="inline" justifyContent="end">
                            <s-button type="submit" variant="primary">Save customer</s-button>
                        </s-stack>
                    </s-stack>
                </x-shopify-form>
            </s-section>
        @endif
    </s-page>
@endsection
