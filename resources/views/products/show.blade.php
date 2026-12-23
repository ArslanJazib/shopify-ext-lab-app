@extends('layouts.shopify')

@section('page-content')
    <s-page heading="{{ $detail?->row->title ?? 'Product' }}">
        <s-link slot="breadcrumb-actions" href="{{ URL::tokenRoute('products.index') }}">Products</s-link>

        @if ($detail)
            <s-button slot="primary-action" variant="primary" href="{{ URL::tokenRoute('products.edit', ['product' => $detail->row->id]) }}">Edit</s-button>
        @endif

        <x-error-banner :message="$error" />

        @if ($detail)
            <s-section heading="Overview">
                <s-stack direction="inline" gap="base">
                    @if ($detail->imageUrl)
                        <s-box inlineSize="160px">
                            <s-image src="{{ $detail->imageUrl }}" alt="{{ $detail->imageAlt ?? $detail->row->title }}" aspectRatio="1/1" objectFit="cover" borderRadius="base"></s-image>
                        </s-box>
                    @endif

                    <s-box padding="base" background="subdued" borderRadius="base">
                        <s-text>Status</s-text>
                        <x-status-badge :label="$detail->row->statusLabel" :tone="$detail->row->statusTone" />
                    </s-box>

                    @foreach ([
                        'Vendor' => $detail->row->vendor,
                        'Type' => $detail->productType,
                        'Inventory' => $detail->row->inventoryLabel,
                        'Price from' => $detail->row->priceLabel,
                    ] as $label => $value)
                        <s-box padding="base" background="subdued" borderRadius="base">
                            <s-text>{{ $label }}</s-text>
                            <s-heading>{{ $value ?: '—' }}</s-heading>
                        </s-box>
                    @endforeach
                </s-stack>

                <s-stack direction="inline" gap="base">
                    <s-link href="{{ $detail->row->adminUrl }}">Open in Shopify admin</s-link>
                </s-stack>
            </s-section>

            <s-section heading="Variants">
                <s-table>
                    <s-table-header-row>
                        <s-table-header listSlot="primary">Title</s-table-header>
                        <s-table-header>Swatch</s-table-header>
                        <s-table-header>SKU</s-table-header>
                        <s-table-header format="currency">Price</s-table-header>
                        <s-table-header format="numeric">Inventory</s-table-header>
                    </s-table-header-row>

                    <s-table-body>
                        @foreach ($detail->variants as $variant)
                            <s-table-row>
                                <s-table-cell>{{ $variant['title'] }}</s-table-cell>
                                <s-table-cell>
                                    {{-- the colour plus its hex, since colour alone isn't accessible --}}
                                    @if ($variant['swatch'])
                                        <span style="display:inline-block;width:14px;height:14px;border-radius:50%;vertical-align:middle;border:1px solid #8a8a8a;background:{{ $variant['swatch'] }}"></span>
                                        {{ $variant['swatch'] }}
                                    @else
                                        —
                                    @endif
                                </s-table-cell>
                                <s-table-cell>{{ $variant['sku'] ?? '—' }}</s-table-cell>
                                <s-table-cell>{{ $variant['priceLabel'] }}</s-table-cell>
                                <s-table-cell>
                                    @if ($variant['isTracked'])
                                        <s-link href="{{ URL::tokenRoute('inventory.show', ['variant' => $variant['id']]) }}">{{ $variant['inventory'] ?? 0 }}</s-link>
                                    @else
                                        Untracked
                                    @endif
                                </s-table-cell>
                            </s-table-row>
                        @endforeach
                    </s-table-body>
                </s-table>
            </s-section>

            <s-section heading="Size guide">
                @if ($detail->sizeGuide)
                    <s-stack gap="small">
                        <s-heading>{{ $detail->sizeGuide->name }}</s-heading>
                        <s-text>Unit: {{ $detail->sizeGuide->unit }}</s-text>
                        <s-box padding="base" background="subdued" borderRadius="base">
                            <pre style="margin:0;font-family:monospace;white-space:pre-wrap">{{ $detail->sizeGuide->chart }}</pre>
                        </s-box>
                    </s-stack>
                @else
                    <s-paragraph>No size guide linked. Link one on the edit page.</s-paragraph>
                @endif
            </s-section>

            <s-section heading="Images">
                <s-stack gap="base">
                    @if (session('pendingFileId'))
                        <s-stack id="image-processing" direction="inline" gap="small" alignItems="center">
                            <s-spinner accessibilityLabel="Processing image" size="base"></s-spinner>
                            <s-text>Processing image…</s-text>
                        </s-stack>
                    @endif

                    @if ($detail->images === [])
                        <s-paragraph>No images yet.</s-paragraph>
                    @else
                        <s-stack direction="inline" gap="base">
                            @foreach ($detail->images as $image)
                                <s-stack gap="small">
                                    <s-box inlineSize="120px">
                                        @if ($image['url'])
                                            <s-image src="{{ $image['url'] }}" alt="{{ $image['alt'] ?? '' }}" aspectRatio="1/1" objectFit="cover" borderRadius="base"></s-image>
                                        @else
                                            <s-badge>{{ ucfirst(strtolower($image['status'])) }}</s-badge>
                                        @endif
                                    </s-box>

                                    <x-confirm-delete
                                        :action="route('products.images.destroy', ['product' => $detail->row->id, 'file' => $image['id']])"
                                        label="Remove"
                                        message="Remove this image from the product? It stays in your Files."
                                    />
                                </s-stack>
                            @endforeach
                        </s-stack>
                    @endif

                    <s-stack direction="inline" gap="large">
                        <x-shopify-form :action="route('products.images.store', ['product' => $detail->row->id])" enctype="multipart/form-data">
                            <s-stack gap="small">
                                <s-text type="strong">Upload from your computer</s-text>
                                <input type="file" name="image" accept="image/jpeg,image/png,image/webp" required>
                                @error('image')
                                    <s-text tone="critical">{{ $message }}</s-text>
                                @enderror
                                <s-text-field name="alt" label="Alt text" value="{{ old('alt') }}" error="{{ $errors->first('alt') }}"></s-text-field>
                                <s-button type="submit">Upload</s-button>
                            </s-stack>
                        </x-shopify-form>

                        <x-shopify-form :action="route('products.images.store-url', ['product' => $detail->row->id])">
                            <s-stack gap="small">
                                <s-text type="strong">Add from a URL</s-text>
                                <s-url-field name="url" label="Image URL" placeholder="https://…" value="{{ old('url') }}" error="{{ $errors->first('url') }}"></s-url-field>
                                <s-text-field name="alt" label="Alt text"></s-text-field>
                                <s-button type="submit">Add image</s-button>
                            </s-stack>
                        </x-shopify-form>
                    </s-stack>
                </s-stack>
            </s-section>

            <s-section heading="Danger zone">
                <x-confirm-delete
                    :action="route('products.destroy', ['product' => $detail->row->id])"
                    label="Delete product"
                    :message="'Delete '.$detail->row->title.'? This can\'t be undone.'"
                />
            </s-section>
        @endif
    </s-page>
@endsection

@section('page-scripts')
    @if ($detail && session('pendingFileId'))
        {{-- poll the file's status every 2 s; reload when ready, stop after ~30 s --}}
        <script>
            (() => {
                const statusUrl = @json(route('files.status', ['file' => session('pendingFileId')]));
                const reloadUrl = @json(URL::tokenRoute('products.show', ['product' => $detail->row->id]));
                const box = document.getElementById('image-processing');
                const startedAt = Date.now();

                const showMessage = (text) => { box.innerHTML = ''; const message = document.createElement('s-text'); message.textContent = text; box.append(message); };

                const poll = async () => {
                    try {
                        const response = await fetch(statusUrl, {
                            headers: { Authorization: `Bearer ${await shopify.idToken()}`, Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                        });
                        const { status } = await response.json();

                        if (status === 'READY') { window.location.href = reloadUrl; return; }
                        if (status === 'FAILED') { showMessage("Shopify couldn't process this image. Try another file."); return; }
                    } catch (error) {
                        // A failed check is retried on the next tick.
                    }

                    if (Date.now() - startedAt > 30000) { showMessage('Still processing. Refresh the page later.'); return; }
                    setTimeout(poll, 2000);
                };

                document.addEventListener('DOMContentLoaded', () => setTimeout(poll, 2000));
            })();
        </script>
    @endif
@endsection
