@props(['prevUrl' => null, 'nextUrl' => null])

@if ($prevUrl || $nextUrl)
    <s-stack direction="inline" gap="base" justifyContent="center">
        @if ($prevUrl)
            <s-button href="{{ $prevUrl }}">Previous</s-button>
        @endif

        @if ($nextUrl)
            <s-button href="{{ $nextUrl }}">Next</s-button>
        @endif
    </s-stack>
@endif
