@extends('layouts.shopify')

@section('page-content')
    <s-page heading="Product export">
        <x-error-banner :message="$error" />

        <s-section>
            <s-stack gap="base">
                <s-paragraph>Exports every product and variant to a CSV file. Large stores can take a few minutes.</s-paragraph>

                @if ($export)
                    <s-stack direction="inline" gap="base" alignItems="center">
                        <s-badge tone="{{ $export->status->tone() }}">{{ $export->status->label() }}</s-badge>
                        <s-text>Started {{ $export->created_at->diffForHumans() }}</s-text>
                        @if ($export->object_count !== null)
                            <s-text>· {{ number_format($export->object_count) }} rows from Shopify</s-text>
                        @endif
                        @if ($export->error_code)
                            <s-text tone="critical">· {{ $export->error_code }}</s-text>
                        @endif
                    </s-stack>

                    @if (! $export->status->isFinished())
                        <s-stack direction="inline" gap="small" alignItems="center">
                            <s-spinner accessibilityLabel="Export in progress" size="base"></s-spinner>
                            <s-text>This page refreshes every 5 seconds.</s-text>
                        </s-stack>
                    @endif

                    @if ($export->status === App\Enums\Exports\ExportStatus::Ready)
                        <s-button variant="primary" href="{{ URL::tokenRoute('exports.products.download') }}">Download CSV</s-button>
                    @endif
                @endif

                @if (! $export || $export->status->isFinished())
                    <x-shopify-form :action="route('exports.products.store')">
                        <s-button type="submit" variant="{{ $export ? 'secondary' : 'primary' }}">{{ $export ? 'Start a new export' : 'Start export' }}</s-button>
                    </x-shopify-form>
                @endif
            </s-stack>
        </s-section>
    </s-page>
@endsection

@section('page-scripts')
    @if ($export && ! $export->status->isFinished())
        {{-- B8.2: poll while not finished (the webhook replaces this in Project 3) --}}
        <script>
            setTimeout(() => { window.location.href = @json(URL::tokenRoute('exports.products.show')); }, 5000);
        </script>
    @endif
@endsection
