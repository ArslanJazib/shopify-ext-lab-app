@props(['action', 'clearUrl', 'isFiltered' => false])

<form method="GET" action="{{ $action }}">
    {{-- Filled with a fresh session token by the package's token handler, so verify.shopify accepts the request --}}
    <input type="hidden" class="session-token" name="token" value="">

    <s-stack direction="inline" gap="base" alignItems="end">
        {{ $slot }}

        <s-button type="submit" variant="primary">Apply</s-button>

        @if ($isFiltered)
            <s-link href="{{ $clearUrl }}">Clear filters</s-link>
        @endif
    </s-stack>
</form>
