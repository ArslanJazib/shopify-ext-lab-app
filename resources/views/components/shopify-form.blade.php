@props(['action', 'method' => 'POST'])

{{-- A write form (POST/PUT/DELETE) that stays signed in inside the Shopify admin --}}
<form method="POST" action="{{ $action }}" {{ $attributes }}>
    <x-session-fields />

    @unless (strtoupper($method) === 'POST')
        @method($method)
    @endunless

    {{ $slot }}
</form>
