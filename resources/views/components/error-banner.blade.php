@props(['message' => null])

@if ($message)
    <s-banner tone="critical" heading="Something went wrong">
        {{ $message }}
    </s-banner>
@endif
