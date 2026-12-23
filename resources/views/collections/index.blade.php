@extends('layouts.shopify')

@section('page-content')
    <s-page heading="Collections">
        <s-button slot="primary-action" variant="primary" href="{{ URL::tokenRoute('collections.create') }}">Create collection</s-button>

        <x-error-banner :message="$error" />

        @if ($page)
            <s-section>
                <x-filters-form :action="route('collections.index')" :clear-url="URL::tokenRoute('collections.index')" :is-filtered="$q !== null">
                    <s-search-field name="q" label="Search" labelAccessibilityVisibility="exclusive" placeholder="Search by title" value="{{ $q }}"></s-search-field>
                </x-filters-form>

                @if ($page->isEmpty())
                    <x-empty-state
                        :heading="$q ? 'No collections match your search' : 'No collections yet'"
                        text="Group products into collections to make them easier to find."
                        action-label="Create collection"
                        :action-url="URL::tokenRoute('collections.create')"
                    />
                @else
                    <s-table>
                        <s-table-header-row>
                            <s-table-header listSlot="primary">Title</s-table-header>
                            <s-table-header listSlot="inline">Type</s-table-header>
                            <s-table-header format="numeric">Products</s-table-header>
                        </s-table-header-row>

                        <s-table-body>
                            @foreach ($page->rows as $collection)
                                <s-table-row>
                                    <s-table-cell>
                                        <s-link href="{{ URL::tokenRoute('collections.edit', ['collection' => $collection->id]) }}">{{ $collection->title }}</s-link>
                                    </s-table-cell>
                                    <s-table-cell><s-badge tone="{{ $collection->type === 'Smart' ? 'info' : 'neutral' }}">{{ $collection->type }}</s-badge></s-table-cell>
                                    <s-table-cell>{{ $collection->productCount }}</s-table-cell>
                                </s-table-row>
                            @endforeach
                        </s-table-body>
                    </s-table>

                    <x-result-count :shown="$page->shown()" :total="$page->matchingCount" noun="collections" />
                    <x-pagination :prev-url="$prevUrl" :next-url="$nextUrl" />
                @endif
            </s-section>
        @endif
    </s-page>
@endsection
