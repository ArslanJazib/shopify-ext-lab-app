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
        <a href="{{ URL::tokenRoute('orders.index') }}">Orders</a>
    </ui-nav-menu>

    @yield('page-content')
@endsection

@section('scripts')
    @parent
    @yield('page-scripts')
@endsection
