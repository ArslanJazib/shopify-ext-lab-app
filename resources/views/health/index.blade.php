@extends('layouts.shopify')

@php($time = fn (?\Carbon\CarbonImmutable $at): string => $at ? $at->format('M j, Y H:i').' UTC ('.$at->diffForHumans().')' : '—')

@section('page-content')
    <s-page heading="App health">
        <s-button slot="primary-action" onclick="window.location.reload()">Refresh</s-button>

        @foreach ($report->warnings() as $warning)
            <s-banner tone="warning" heading="Needs attention">{{ $warning }}</s-banner>
        @endforeach

        <s-section heading="Access token">
            <s-stack gap="small-200">
                @foreach ([
                    'Type' => $report->tokenType,
                    'Access token expires' => $time($report->tokenExpiresAt),
                    'Refresh token expires' => $time($report->refreshTokenExpiresAt),
                    'Last token refresh' => $report->lastTokenRefreshAt?->format('M j, Y') ?? '—',
                ] as $label => $value)
                    <s-stack direction="inline" justifyContent="space-between">
                        <s-text>{{ $label }}</s-text>
                        <s-text>{{ $value }}</s-text>
                    </s-stack>
                @endforeach
            </s-stack>
        </s-section>

        <s-section heading="Queue">
            <s-stack direction="inline" gap="base">
                @foreach (['Jobs waiting' => $report->queueBacklog, 'Failed jobs' => $report->failedJobs] as $label => $value)
                    <s-box padding="base" background="subdued" borderRadius="base">
                        <s-text>{{ $label }}</s-text>
                        <s-heading>{{ number_format($value) }}</s-heading>
                    </s-box>
                @endforeach
            </s-stack>
        </s-section>

        <s-section heading="Last webhook received">
            <s-table>
                <s-table-header-row>
                    <s-table-header listSlot="primary">Topic</s-table-header>
                    <s-table-header>Last received</s-table-header>
                </s-table-header-row>

                <s-table-body>
                    @foreach ($report->lastWebhookByTopic as $topic => $receivedAt)
                        <s-table-row>
                            <s-table-cell>{{ $topics[$topic] ?? $topic }}</s-table-cell>
                            <s-table-cell>{{ $receivedAt ? $time($receivedAt) : 'Never' }}</s-table-cell>
                        </s-table-row>
                    @endforeach
                </s-table-body>
            </s-table>

            <s-link href="{{ URL::tokenRoute('webhook-events.index') }}">Open the webhook log</s-link>
        </s-section>
    </s-page>
@endsection
