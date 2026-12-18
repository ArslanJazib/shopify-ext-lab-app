@extends('shopify-app::layouts.default')

@section('content')
    <ui-title-bar title="Products">
        <button onclick="console.log('Secondary action')">Secondary action</button>
        <button variant="primary" onclick="console.log('Primary action')">
            Primary action
        </button>
    </ui-title-bar>

    {{-- App Bridge sidebar navigation inside the Shopify admin --}}
    <ui-nav-menu>
        <a href="{{ URL::tokenRoute('home') }}" rel="home">Home</a>
        <a href="{{ URL::tokenRoute('shopify.index') }}">Shop info</a>
    </ui-nav-menu>

    <s-page heading="Ext Lab">
        <s-section heading="Current shop">
            <s-paragraph>You are: {{ Auth::user()->name }}</s-paragraph>
            <s-link href="{{ URL::tokenRoute('shopify.index') }}">View shop info →</s-link>
        </s-section>
    </s-page>
@endsection