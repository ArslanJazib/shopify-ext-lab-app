@extends('layouts.shopify')

@section('page-content')
    <s-page heading="{{ $detail ? 'Edit '.$detail->row->title : 'Edit product' }}">
        <s-link slot="breadcrumb-actions" href="{{ $detail ? URL::tokenRoute('products.show', ['product' => $detail->row->id]) : URL::tokenRoute('products.index') }}">
            {{ $detail?->row->title ?? 'Products' }}
        </s-link>

        <x-error-banner :message="$error" />

        @if ($detail)
            {{-- product details --}}
            <s-section heading="Product details">
                <x-shopify-form :action="route('products.update', ['product' => $detail->row->id])" method="PUT">
                    <s-stack gap="base">
                        <x-product-form :product="$detail" :statuses="$statuses" />

                        <s-stack direction="inline" justifyContent="end">
                            <s-button type="submit" variant="primary">Save product</s-button>
                        </s-stack>
                    </s-stack>
                </x-shopify-form>
            </s-section>

            {{-- size guide link --}}
            <s-section heading="Size guide">
                @if ($sizeGuides === [])
                    <s-paragraph>
                        No size guides yet.
                        <s-link href="{{ URL::tokenRoute('size-guides.index') }}">Create one</s-link>
                        (set them up on the <s-link href="{{ URL::tokenRoute('settings.index') }}">Settings</s-link> page first).
                    </s-paragraph>
                @else
                    <x-shopify-form :action="route('products.size-guide.update', ['product' => $detail->row->id])" method="PUT">
                        <s-stack direction="inline" gap="base" alignItems="end">
                            <s-select name="sizeGuideId" label="Size guide" value="{{ old('sizeGuideId', $detail->sizeGuide?->id) }}" error="{{ $errors->first('sizeGuideId') }}">
                                <s-option value="">None</s-option>
                                @foreach ($sizeGuides as $id => $name)
                                    <s-option value="{{ $id }}">{{ $name }}</s-option>
                                @endforeach
                            </s-select>
                            <s-button type="submit">Save size guide</s-button>
                        </s-stack>
                    </x-shopify-form>
                @endif
            </s-section>

            {{-- bulk edit price and SKU --}}
            <s-section heading="Variants">
                <x-shopify-form :action="route('products.variants.update', ['product' => $detail->row->id])" method="PUT">
                    <s-stack gap="base">
                        <s-table>
                            <s-table-header-row>
                                <s-table-header listSlot="primary">Variant</s-table-header>
                                <s-table-header>Price</s-table-header>
                                <s-table-header>SKU</s-table-header>
                                <s-table-header>Inventory</s-table-header>
                            </s-table-header-row>

                            <s-table-body>
                                @foreach ($detail->variants as $variant)
                                    <s-table-row>
                                        <s-table-cell>{{ $variant['title'] }}</s-table-cell>
                                        <s-table-cell>
                                            <s-number-field
                                                name="variants[{{ $variant['id'] }}][price]"
                                                label="Price"
                                                labelAccessibilityVisibility="exclusive"
                                                min="0"
                                                step="0.01"
                                                value="{{ old("variants.{$variant['id']}.price", $variant['price']) }}"
                                                error="{{ $errors->first("variants.{$variant['id']}.price") }}"
                                            ></s-number-field>
                                            <input type="hidden" name="variants[{{ $variant['id'] }}][originalPrice]" value="{{ $variant['price'] }}">
                                        </s-table-cell>
                                        <s-table-cell>
                                            <s-text-field
                                                name="variants[{{ $variant['id'] }}][sku]"
                                                label="SKU"
                                                labelAccessibilityVisibility="exclusive"
                                                value="{{ old("variants.{$variant['id']}.sku", $variant['sku']) }}"
                                                error="{{ $errors->first("variants.{$variant['id']}.sku") }}"
                                            ></s-text-field>
                                            <input type="hidden" name="variants[{{ $variant['id'] }}][originalSku]" value="{{ $variant['sku'] }}">
                                        </s-table-cell>
                                        <s-table-cell>
                                            @if ($variant['isTracked'])
                                                <s-link href="{{ URL::tokenRoute('inventory.show', ['variant' => $variant['id']]) }}">{{ $variant['inventory'] ?? 0 }} · Manage</s-link>
                                            @else
                                                <s-badge>Untracked</s-badge>
                                            @endif
                                        </s-table-cell>
                                    </s-table-row>
                                @endforeach
                            </s-table-body>
                        </s-table>

                        <s-stack direction="inline" gap="base" justifyContent="end">
                            @if (count($detail->variants) > 1)
                                {{-- pick the variants to delete inside the confirmation --}}
                                <x-confirm-delete
                                    :action="route('products.variants.destroy', ['product' => $detail->row->id])"
                                    label="Delete variants"
                                    message="Delete the selected variants? This can't be undone. At least one variant must stay."
                                >
                                    <s-stack gap="small">
                                        @foreach ($detail->variants as $variant)
                                            <s-checkbox name="variantIds[]" value="{{ $variant['id'] }}" label="{{ $variant['title'] }}"></s-checkbox>
                                        @endforeach
                                    </s-stack>
                                </x-confirm-delete>
                            @endif

                            <s-button type="submit" variant="primary">Save variants</s-button>
                        </s-stack>
                    </s-stack>
                </x-shopify-form>
            </s-section>

            {{-- swatch colours --}}
            <s-section heading="Swatch colours">
                <x-shopify-form :action="route('products.swatches.update', ['product' => $detail->row->id])" method="PUT">
                    <s-stack gap="base">
                        @foreach ($detail->variants as $variant)
                            <s-stack direction="inline" gap="base" alignItems="end">
                                <s-color-field
                                    name="swatch[{{ $variant['id'] }}]"
                                    label="{{ $variant['title'] }}"
                                    placeholder="#1a2b3c"
                                    value="{{ old("swatch.{$variant['id']}", $variant['swatch']) }}"
                                    error="{{ $errors->first("swatch.{$variant['id']}") }}"
                                ></s-color-field>
                                <input type="hidden" name="swatchOriginal[{{ $variant['id'] }}]" value="{{ $variant['swatch'] }}">
                                <input type="hidden" name="swatchDigest[{{ $variant['id'] }}]" value="{{ $variant['swatchDigest'] }}">
                            </s-stack>
                        @endforeach

                        <s-stack direction="inline" justifyContent="end">
                            <s-button type="submit">Save colours</s-button>
                        </s-stack>
                    </s-stack>
                </x-shopify-form>
            </s-section>

            {{-- add an option --}}
            <s-section heading="Add an option">
                <x-shopify-form :action="route('products.options.store', ['product' => $detail->row->id])">
                    <s-stack gap="base">
                        <s-stack direction="inline" gap="base">
                            <s-text-field name="name" label="Option name" placeholder="Size" value="{{ old('name') }}" error="{{ $errors->first('name') }}"></s-text-field>
                            <s-text-field name="values" label="Values (comma-separated)" placeholder="S, M, L" value="{{ old('values') }}" error="{{ $errors->first('values') }}"></s-text-field>
                        </s-stack>
                        <input type="hidden" name="createVariants" value="0">
                        <s-checkbox name="createVariants" value="1" label="Create a variant for each value" @checked(old('createVariants', '1') === '1')></s-checkbox>
                        <s-stack direction="inline" justifyContent="end">
                            <s-button type="submit">Add option</s-button>
                        </s-stack>
                    </s-stack>
                </x-shopify-form>
            </s-section>

            {{-- bulk-create variants --}}
            {{-- A single-variant product only has Shopify's placeholder option "Title" --}}
            @php($realOptions = array_filter($detail->options, fn (array $option): bool => $option['name'] !== 'Title'))

            @if ($realOptions !== [])
                <s-section heading="Add variants">
                    <x-shopify-form :action="route('products.variants.store', ['product' => $detail->row->id])">
                        <s-stack gap="base">
                            <s-select name="optionName" label="Option" value="{{ old('optionName') }}" error="{{ $errors->first('optionName') }}">
                                @foreach ($realOptions as $option)
                                    <s-option value="{{ $option['name'] }}">{{ $option['name'] }} ({{ implode(', ', $option['values']) }})</s-option>
                                @endforeach
                            </s-select>

                            @for ($row = 0; $row < 3; $row++)
                                <s-stack direction="inline" gap="base">
                                    <s-text-field name="variants[{{ $row }}][optionValue]" label="Value" value="{{ old("variants.{$row}.optionValue") }}" error="{{ $errors->first("variants.{$row}.optionValue") }}"></s-text-field>
                                    <s-number-field name="variants[{{ $row }}][price]" label="Price" min="0" step="0.01" value="{{ old("variants.{$row}.price") }}" error="{{ $errors->first("variants.{$row}.price") }}"></s-number-field>
                                </s-stack>
                            @endfor

                            @error('variants')
                                <s-text tone="critical">{{ $message }}</s-text>
                            @enderror

                            <s-paragraph>Leave rows empty to skip them. Products with several options need a value for each option.</s-paragraph>

                            <s-stack direction="inline" justifyContent="end">
                                <s-button type="submit">Create variants</s-button>
                            </s-stack>
                        </s-stack>
                    </x-shopify-form>
                </s-section>
            @endif
        @endif
    </s-page>
@endsection
