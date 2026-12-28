@extends('layouts.shopify')

@section('page-content')
    <s-page heading="Webhook log">
        <s-button slot="primary-action" onclick="window.location.reload()">Refresh</s-button>

        <s-section>
            <x-filters-form :action="route('webhook-events.index')" :clear-url="$clearUrl" :is-filtered="$isFiltered">
                <s-select name="topic" label="Topic" value="{{ $topic?->value }}">
                    <s-option value="">Any topic</s-option>
                    @foreach ($topics as $value => $label)
                        <s-option value="{{ $value }}">{{ $label }}</s-option>
                    @endforeach
                </s-select>

                <s-select name="status" label="Status" value="{{ $status?->value }}">
                    <s-option value="">Any status</s-option>
                    @foreach ($statuses as $value => $label)
                        <s-option value="{{ $value }}">{{ $label }}</s-option>
                    @endforeach
                </s-select>
            </x-filters-form>

            @if ($events->isEmpty() && $isFiltered)
                <x-empty-state
                    heading="No events match your filters"
                    text="Try changing or clearing the filters."
                    action-label="Clear filters"
                    :action-url="$clearUrl"
                />
            @elseif ($events->isEmpty())
                <x-empty-state heading="No webhooks received yet" text="Events from your store, such as new orders, will show up here." />
            @else
                <s-table>
                    <s-table-header-row>
                        <s-table-header listSlot="primary">Topic</s-table-header>
                        <s-table-header>Received</s-table-header>
                        <s-table-header format="numeric">Attempts</s-table-header>
                        <s-table-header listSlot="inline">Status</s-table-header>
                    </s-table-header-row>

                    <s-table-body>
                        @foreach ($events as $event)
                            <s-table-row>
                                <s-table-cell>
                                    <s-link href="{{ URL::tokenRoute('webhook-events.show', ['webhookEvent' => $event->id]) }}">{{ $event->topicLabel() }}</s-link>
                                </s-table-cell>
                                <s-table-cell>{{ $event->created_at->format('M j, Y H:i:s') }}</s-table-cell>
                                <s-table-cell>{{ $event->attempts }}</s-table-cell>
                                <s-table-cell><x-status-badge :label="$event->status->label()" :tone="$event->status->tone()" /></s-table-cell>
                            </s-table-row>
                        @endforeach
                    </s-table-body>
                </s-table>

                <x-pagination :prev-url="$prevUrl" :next-url="$nextUrl" />
            @endif
        </s-section>
    </s-page>
@endsection
