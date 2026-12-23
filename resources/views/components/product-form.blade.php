{{-- the product fields shared by products/create and products/edit --}}
@props(['product' => null, 'statuses' => []])

@php
    $defaultVariant = $product?->defaultVariant();
    $showPrice = $product === null || $defaultVariant !== null;
@endphp

<s-stack gap="base">
    <s-text-field
        name="title"
        label="Title"
        required
        value="{{ old('title', $product?->row->title) }}"
        error="{{ $errors->first('title') }}"
    ></s-text-field>

    <s-text-area
        name="description"
        label="Description"
        rows="4"
        value="{{ old('description', $product?->descriptionHtml) }}"
        error="{{ $errors->first('description') }}"
    ></s-text-area>

    <s-stack direction="inline" gap="base">
        <s-text-field
            name="vendor"
            label="Vendor"
            value="{{ old('vendor', $product?->row->vendor) }}"
            error="{{ $errors->first('vendor') }}"
        ></s-text-field>

        <s-text-field
            name="productType"
            label="Product type"
            value="{{ old('productType', $product?->productType) }}"
            error="{{ $errors->first('productType') }}"
        ></s-text-field>

        <s-select name="status" label="Status" value="{{ old('status', $product?->status ?? 'DRAFT') }}" error="{{ $errors->first('status') }}">
            @foreach ($statuses as $value => $label)
                <s-option value="{{ $value }}">{{ $label }}</s-option>
            @endforeach
        </s-select>

        @if ($showPrice)
            <s-number-field
                name="price"
                label="Price"
                min="0"
                step="0.01"
                required
                value="{{ old('price', $defaultVariant['price'] ?? null) }}"
                error="{{ $errors->first('price') }}"
            ></s-number-field>
        @endif
    </s-stack>

    @if ($defaultVariant)
        <input type="hidden" name="defaultVariantId" value="{{ $defaultVariant['id'] }}">
        <input type="hidden" name="originalPrice" value="{{ $defaultVariant['price'] }}">
    @elseif ($product)
        <s-paragraph>This product has several variants, so prices are set per variant below.</s-paragraph>
    @endif
</s-stack>
