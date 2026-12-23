@extends('layouts.shopify')

@section('page-content')
    <s-page heading="Size guides">
        <s-button slot="primary-action" variant="primary" href="{{ URL::tokenRoute('size-guides.create') }}">Add size guide</s-button>

        <x-error-banner :message="$error" />

        @if ($sizeGuides !== null)
            <s-section>
                @if ($sizeGuides === [])
                    <x-empty-state
                        heading="No size guides yet"
                        text="Create a size guide, then link it to products from their edit page."
                        action-label="Add size guide"
                        :action-url="URL::tokenRoute('size-guides.create')"
                    />
                @else
                    <s-table>
                        <s-table-header-row>
                            <s-table-header listSlot="primary">Name</s-table-header>
                            <s-table-header>Unit</s-table-header>
                            <s-table-header></s-table-header>
                        </s-table-header-row>
                        <s-table-body>
                            @foreach ($sizeGuides as $sizeGuide)
                                <s-table-row>
                                    <s-table-cell>
                                        <s-link href="{{ URL::tokenRoute('size-guides.edit', ['sizeGuide' => $sizeGuide->id]) }}">{{ $sizeGuide->name }}</s-link>
                                    </s-table-cell>
                                    <s-table-cell>{{ $sizeGuide->unit }}</s-table-cell>
                                    <s-table-cell>
                                        <x-confirm-delete
                                            :action="route('size-guides.destroy', ['sizeGuide' => $sizeGuide->id])"
                                            :message="'Delete '.$sizeGuide->name.'? Products linked to it will lose their size guide.'"
                                        />
                                    </s-table-cell>
                                </s-table-row>
                            @endforeach
                        </s-table-body>
                    </s-table>
                @endif
            </s-section>
        @endif
    </s-page>
@endsection
