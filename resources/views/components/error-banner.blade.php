@props(['message' => null])

@php
    // A page's own load error, else a flashed write error, else Shopify errors without a field (B1.5).
    $message = $message ?: session('error') ?: $errors->first('general');
@endphp

@if ($message)
    <s-banner tone="critical" heading="Something went wrong">
        {{ $message }}
    </s-banner>
@endif
