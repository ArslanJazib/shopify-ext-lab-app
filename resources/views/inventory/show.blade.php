@extends('layouts.shopify')

@section('page-content')
    <s-page heading="{{ $variant ? 'Inventory · '.$variant['product']['title'].' · '.$variant['title'] : 'Inventory' }}">
        @if ($variant)
            <s-link slot="breadcrumb-actions" href="{{ URL::tokenRoute('products.show', ['product' => App\Helpers\Gid::id($variant['product']['id'])]) }}">{{ $variant['product']['title'] }}</s-link>
        @endif

        <x-error-banner :message="$error" />

        @if ($variant)
            @if (! $isTracked)
                {{-- B4.5: no forms for untracked variants (the actions re-check on the server too) --}}
                <s-banner tone="info" heading="Inventory isn't tracked for this variant">
                    Turn on "Track quantity" for this variant in the Shopify admin to manage its stock here.
                </s-banner>
            @else
                <s-section heading="Stock per location">
                    <s-table>
                        <s-table-header-row>
                            <s-table-header listSlot="primary">Location</s-table-header>
                            <s-table-header format="numeric">Available</s-table-header>
                            <s-table-header format="numeric">On hand</s-table-header>
                        </s-table-header-row>
                        <s-table-body>
                            @foreach ($levels as $level)
                                <s-table-row>
                                    <s-table-cell>{{ $level->locationName }}</s-table-cell>
                                    <s-table-cell>{{ $level->available }}</s-table-cell>
                                    <s-table-cell>{{ $level->onHand }}</s-table-cell>
                                </s-table-row>
                            @endforeach
                        </s-table-body>
                    </s-table>
                </s-section>

                @php
                    $stockedLocations = collect($levels)->mapWithKeys(fn ($level) => [$level->locationId => $level->locationName])->all();
                @endphp

                {{-- B4.2 --}}
                <s-section heading="Adjust by an amount">
                    <x-shopify-form :action="route('inventory.adjust', ['variant' => App\Helpers\Gid::id($variant['id'])])">
                        <input type="hidden" name="idempotencyKey" value="{{ $idempotencyKeys['adjust'] }}">
                        <s-stack direction="inline" gap="base" alignItems="end">
                            <x-location-select name="locationId" :locations="$stockedLocations" />
                            <s-number-field name="delta" label="Change (e.g. 5 or -2)" step="1" value="{{ old('delta') }}" error="{{ $errors->first('delta') }}"></s-number-field>
                            <x-reason-select :reasons="$reasons" default="correction" />
                            <s-button type="submit">Adjust</s-button>
                        </s-stack>
                    </x-shopify-form>
                </s-section>

                {{-- B4.3 --}}
                <s-section heading="Set an exact number">
                    <x-shopify-form :action="route('inventory.set', ['variant' => App\Helpers\Gid::id($variant['id'])])">
                        <input type="hidden" name="idempotencyKey" value="{{ $idempotencyKeys['set'] }}">
                        @foreach ($levels as $level)
                            {{-- The quantity seen now: Shopify refuses the change if it moved in the meantime --}}
                            <input type="hidden" name="currentQuantities[{{ $level->locationId }}]" value="{{ $level->available }}">
                        @endforeach
                        <s-stack direction="inline" gap="base" alignItems="end">
                            <x-location-select name="locationId" :locations="$stockedLocations" />
                            <s-number-field name="quantity" label="Available quantity" min="0" step="1" value="{{ old('quantity') }}" error="{{ $errors->first('quantity') }}"></s-number-field>
                            <x-reason-select :reasons="$reasons" default="cycle_count_available" />
                            <s-button type="submit">Set</s-button>
                        </s-stack>
                    </x-shopify-form>
                </s-section>

                {{-- B4.4 --}}
                @if (count($stockedLocations) > 1)
                    <s-section heading="Move between locations">
                        <x-shopify-form :action="route('inventory.move', ['variant' => App\Helpers\Gid::id($variant['id'])])">
                            <input type="hidden" name="idempotencyKey" value="{{ $idempotencyKeys['move'] }}">
                            <s-stack direction="inline" gap="base" alignItems="end">
                                <x-location-select name="fromLocationId" label="From" :locations="$stockedLocations" />
                                <x-location-select name="toLocationId" label="To" :locations="$stockedLocations" :selected="array_key_last($stockedLocations)" />
                                <s-number-field name="quantity" label="Quantity" min="1" step="1" value="{{ old('quantity') }}" error="{{ $errors->first('quantity') }}"></s-number-field>
                                <x-reason-select :reasons="$reasons" default="movement_created" />
                                <s-button type="submit">Move</s-button>
                            </s-stack>
                        </x-shopify-form>
                    </s-section>
                @endif
            @endif
        @endif
    </s-page>
@endsection
