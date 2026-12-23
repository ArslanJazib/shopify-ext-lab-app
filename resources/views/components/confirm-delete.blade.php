@props(['action', 'label' => 'Delete', 'message', 'method' => 'DELETE'])

@php($modalId = 'confirm-'.Str::random(8))

<s-button tone="critical" commandFor="{{ $modalId }}" command="--show">{{ $label }}</s-button>

<s-modal id="{{ $modalId }}" heading="{{ $label }}">
    <x-shopify-form :action="$action" :method="$method">
        {{ $slot }}

        <s-stack gap="base">
            <s-paragraph>{{ $message }}</s-paragraph>

            <s-stack direction="inline" gap="small" justifyContent="end">
                <s-button type="button" commandFor="{{ $modalId }}" command="--hide">Cancel</s-button>
                <s-button type="submit" variant="primary" tone="critical">{{ $label }}</s-button>
            </s-stack>
        </s-stack>
    </x-shopify-form>
</s-modal>
