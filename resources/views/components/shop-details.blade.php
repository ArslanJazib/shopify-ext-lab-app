@props(['shop'])

<s-section heading="Shop details">
    <s-stack direction="inline" gap="base">
        @foreach ([
            'Name' => $shop->name,
            'Plan' => $shop->plan,
            'Currency' => $shop->currency,
            'Domain' => $shop->domain,
            'Email' => $shop->email,
        ] as $label => $value)
            <s-box padding="base" background="subdued" borderRadius="base">
                <s-text>{{ $label }}</s-text>
                <s-heading>{{ $value ?? '—' }}</s-heading>
            </s-box>
        @endforeach
    </s-stack>
</s-section>
