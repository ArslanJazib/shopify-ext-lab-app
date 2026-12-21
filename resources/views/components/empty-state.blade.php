@props(['heading', 'text', 'actionLabel' => null, 'actionUrl' => null])

<s-stack gap="base" alignItems="center" padding="large">
    <s-heading>{{ $heading }}</s-heading>
    <s-paragraph>{{ $text }}</s-paragraph>

    @if ($actionLabel && $actionUrl)
        <s-button href="{{ $actionUrl }}" variant="primary">{{ $actionLabel }}</s-button>
    @endif
</s-stack>
