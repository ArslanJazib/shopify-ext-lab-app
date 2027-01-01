@extends('shopify-app::layouts.default')

@section('styles')
    <script src="https://cdn.shopify.com/shopifycloud/polaris-2.js"></script>
    @yield('page-head')
@endsection

@section('content')
    {{-- App Bridge: sidebar navigation --}}
    <ui-nav-menu>
        <a href="{{ URL::tokenRoute('home') }}" rel="home">Home</a>
        <a href="{{ URL::tokenRoute('products.index') }}">Products</a>
        <a href="{{ URL::tokenRoute('collections.index') }}">Collections</a>
        <a href="{{ URL::tokenRoute('orders.index') }}">Orders</a>
        <a href="{{ URL::tokenRoute('customers.index') }}">Customers</a>
        <a href="{{ URL::tokenRoute('draft-orders.create') }}">Phone order</a>
        <a href="{{ URL::tokenRoute('quote-requests.index') }}">Quote requests</a>
        <a href="{{ URL::tokenRoute('size-guides.index') }}">Size guides</a>
        <a href="{{ URL::tokenRoute('exports.products.show') }}">Export</a>
        <a href="{{ URL::tokenRoute('webhook-events.index') }}">Webhook log</a>
        <a href="{{ URL::tokenRoute('health') }}">Health</a>
        <a href="{{ URL::tokenRoute('settings.index') }}">Settings</a>
        <a href="{{ URL::tokenRoute('settings.storefront.edit') }}">Storefront</a>
    </ui-nav-menu>

    @yield('page-content')
@endsection

@section('scripts')
    @parent

    {{-- Toast after a successful write (Post/Redirect/Get) --}}
    @if (session('toast'))
        <script>
            document.addEventListener('DOMContentLoaded', () => shopify.toast.show(@json(session('toast'))));
        </script>
    @endif

    @yield('page-scripts')
@endsection
