@props(['action', 'clearUrl', 'isFiltered' => false])

<form method="GET" action="{{ $action }}">
    <x-session-fields />

    <s-stack direction="inline" gap="base" alignItems="end">
        {{ $slot }}

        <s-button type="submit" variant="primary">Apply</s-button>

        @if ($isFiltered)
            <s-link href="{{ $clearUrl }}">Clear filters</s-link>
        @endif
    </s-stack>
</form>
