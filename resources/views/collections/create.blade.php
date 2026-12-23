@extends('layouts.shopify')

@section('page-content')
    <s-page heading="Create collection">
        <s-link slot="breadcrumb-actions" href="{{ URL::tokenRoute('collections.index') }}">Collections</s-link>

        <x-error-banner />

        <x-shopify-form :action="route('collections.store')">
            <s-section>
                <s-stack gap="base">
                    <s-text-field name="title" label="Title" required value="{{ old('title') }}" error="{{ $errors->first('title') }}"></s-text-field>

                    <s-select name="type" label="Type" value="{{ old('type', 'manual') }}" error="{{ $errors->first('type') }}">
                        <s-option value="manual">Manual: pick the products yourself</s-option>
                        <s-option value="smart">Smart: products that match rules</s-option>
                    </s-select>
                </s-stack>
            </s-section>

            <s-section heading="Rules (smart collections only)">
                <x-collection-rules :columns="$columns" :relations="$relations" />
            </s-section>

            <s-stack direction="inline" justifyContent="end">
                <s-button type="submit" variant="primary">Create collection</s-button>
            </s-stack>
        </x-shopify-form>
    </s-page>
@endsection
