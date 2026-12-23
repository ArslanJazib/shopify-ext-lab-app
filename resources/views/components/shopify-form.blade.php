@props(['action', 'method' => 'POST'])

{{-- A write form: verify.shopify needs a session token on POST/PUT/DELETE, filled in by the package's token script --}}
<form method="POST" action="{{ $action }}" {{ $attributes }}>
    <input type="hidden" class="session-token" name="token" value="">

    @unless (strtoupper($method) === 'POST')
        @method($method)
    @endunless

    {{ $slot }}
</form>
