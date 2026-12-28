@extends('layouts.shopify')

@section('page-content')
    <s-page heading="{{ $event->topicLabel() }}">
        <s-link slot="breadcrumb-actions" href="{{ URL::tokenRoute('webhook-events.index') }}">Webhook log</s-link>

        <x-error-banner :message="null" />

        <s-section heading="Summary">
            <s-stack direction="inline" gap="base">
                @foreach ([
                    'Topic' => $event->topic,
                    'Received' => $event->created_at->format('M j, Y H:i:s'),
                    'Processed' => $event->processed_at?->format('M j, Y H:i:s') ?? '—',
                    'Attempts' => $event->attempts,
                ] as $label => $value)
                    <s-box padding="base" background="subdued" borderRadius="base">
                        <s-text>{{ $label }}</s-text>
                        <s-heading>{{ $value }}</s-heading>
                    </s-box>
                @endforeach

                <s-box padding="base" background="subdued" borderRadius="base">
                    <s-text>Status</s-text>
                    <x-status-badge :label="$event->status->label()" :tone="$event->status->tone()" />
                </s-box>
            </s-stack>

            <s-text>Event ID {{ $event->event_id }} · Delivery ID {{ $event->webhook_id ?? '—' }}</s-text>

            @if ($event->status->isRetryable())
                <x-shopify-form :action="route('webhook-events.retry', ['webhookEvent' => $event->id])">
                    <s-button type="submit" variant="primary">Retry</s-button>
                </x-shopify-form>
            @endif
        </s-section>

        @if ($event->error)
            <s-section heading="Error">
                <s-banner tone="critical">{{ $event->error }}</s-banner>
            </s-section>
        @endif

        @if ($event->result)
            <s-section heading="Result">
                <pre style="white-space: pre-wrap; margin: 0;">{{ json_encode($event->result, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) }}</pre>
            </s-section>
        @endif

        <s-section heading="Payload">
            <s-paragraph>Emails, phone numbers, names and addresses are masked.</s-paragraph>
            <pre style="white-space: pre-wrap; margin: 0;">{{ json_encode($event->maskedPayload(), JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) }}</pre>
        </s-section>
    </s-page>
@endsection
