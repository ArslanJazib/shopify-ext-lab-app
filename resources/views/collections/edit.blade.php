@extends('layouts.shopify')

@section('page-content')
    <s-page heading="{{ $detail?->title ?? 'Collection' }}">
        <s-link slot="breadcrumb-actions" href="{{ URL::tokenRoute('collections.index') }}">Collections</s-link>

        <x-error-banner :message="$error" />

        @if ($detail)
            {{-- rename (and rules for smart collections) --}}
            <x-shopify-form :action="route('collections.update', ['collection' => $detail->id])" method="PUT">
                <input type="hidden" name="isSmart" value="{{ $detail->isSmart ? 1 : 0 }}">

                <s-section heading="{{ $detail->isSmart ? 'Smart collection' : 'Manual collection' }}">
                    <s-stack gap="base">
                        <s-text-field name="title" label="Title" required value="{{ old('title', $detail->title) }}" error="{{ $errors->first('title') }}"></s-text-field>

                        @if ($detail->isSmart)
                            <x-collection-rules :rules="$detail->rules" :match-any="$detail->matchAny" :columns="$columns" :relations="$relations" />
                        @endif

                        <s-stack direction="inline" gap="base" justifyContent="end">
                            <s-link href="{{ $detail->adminUrl }}">Open in Shopify admin</s-link>
                            <s-button type="submit" variant="primary">Save collection</s-button>
                        </s-stack>
                    </s-stack>
                </s-section>
            </x-shopify-form>

            @unless ($detail->isSmart)
                {{-- picked products --}}
                <s-section heading="Products in this collection">
                    @if ($detail->selections === [])
                        <s-paragraph>No products yet. Search below to add some.</s-paragraph>
                    @else
                        <x-confirm-delete
                            :action="route('collections.products.destroy', ['collection' => $detail->id])"
                            label="Remove products"
                            message="Remove the selected products from this collection? The products themselves stay."
                        >
                            <s-stack gap="small">
                                @foreach ($detail->selections as $product)
                                    <s-checkbox name="productIds[]" value="{{ $product['id'] }}" label="{{ $product['title'] }}"></s-checkbox>
                                @endforeach
                            </s-stack>
                        </x-confirm-delete>

                        <s-unordered-list>
                            @foreach ($detail->selections as $product)
                                <s-list-item>{{ $product['title'] }}</s-list-item>
                            @endforeach
                        </s-unordered-list>
                    @endif
                </s-section>

                <s-section heading="Add products">
                    <x-filters-form :action="route('collections.edit', ['collection' => $detail->id])" :clear-url="URL::tokenRoute('collections.edit', ['collection' => $detail->id])" :is-filtered="$q !== null">
                        <s-search-field name="q" label="Search products" labelAccessibilityVisibility="exclusive" placeholder="Search products by title" value="{{ $q }}"></s-search-field>
                    </x-filters-form>

                    @if ($q !== null)
                        @if ($results === [])
                            <s-paragraph>No products match "{{ $q }}".</s-paragraph>
                        @else
                            <x-shopify-form :action="route('collections.products.store', ['collection' => $detail->id])">
                                <s-stack gap="small">
                                    @foreach ($results as $product)
                                        <s-checkbox name="productIds[]" value="{{ $product->id }}" label="{{ $product->title }}"></s-checkbox>
                                    @endforeach
                                    @error('productIds')
                                        <s-text tone="critical">{{ $message }}</s-text>
                                    @enderror
                                    <s-stack direction="inline" justifyContent="end">
                                        <s-button type="submit" variant="primary">Add selected</s-button>
                                    </s-stack>
                                </s-stack>
                            </x-shopify-form>
                        @endif
                    @endif
                </s-section>
            @else
                <s-section heading="Matching products ({{ $detail->productCount }})">
                    @if ($detail->products === [])
                        <s-paragraph>No products match these rules yet.</s-paragraph>
                    @else
                        <s-unordered-list>
                            @foreach ($detail->products as $product)
                                <s-list-item>{{ $product['title'] }}</s-list-item>
                            @endforeach
                        </s-unordered-list>
                    @endif
                </s-section>
            @endunless

            <s-section heading="Danger zone">
                <x-confirm-delete
                    :action="route('collections.destroy', ['collection' => $detail->id])"
                    label="Delete collection"
                    :message="'Delete '.$detail->title.'? Its products stay in your store.'"
                />
            </s-section>
        @endif
    </s-page>
@endsection
