@extends('layouts.shopify')

@section('page-content')
    <s-page heading="Storefront settings">
        <x-error-banner :message="$error" />

        <s-section heading="Help button">
            <s-stack gap="base">
                @if ($embed)
                    <s-stack direction="inline" gap="base" alignItems="center">
                        @if ($embed['enabled'] === null)
                            <x-status-badge label="Unknown" tone="warning" />
                            <s-text>The live theme's settings couldn't be read.</s-text>
                        @else
                            <x-status-badge :label="$embed['enabled'] ? 'On' : 'Off'" :tone="$embed['enabled'] ? 'success' : 'neutral'" />
                            <s-text>In your live theme, {{ $embed['themeName'] }}</s-text>
                        @endif
                    </s-stack>
                @endif

                <s-paragraph>Turn the button on or off, and change its number, colour and position, in the theme editor. Save there, then reload this page.</s-paragraph>
                <s-button href="{{ $editorUrl }}" target="_blank">Open the theme editor</s-button>
            </s-stack>
        </s-section>

        @if ($settings)
            <s-section heading="Quote requests">
                <x-shopify-form :action="route('settings.storefront.update')" method="PUT">
                    <s-stack gap="base">
                        <s-text-field name="quoteButtonText" label="Quote button text" maxLength="50" required value="{{ old('quoteButtonText', $settings['quoteButtonText']) }}" error="{{ $errors->first('quoteButtonText') }}"></s-text-field>
                        <s-checkbox name="showPrices" value="1" label="Show prices on the quote page" @checked(old('quoteButtonText') !== null ? old('showPrices') === '1' : $settings['showPrices'])></s-checkbox>
                        <s-stack direction="inline" justifyContent="end">
                            <s-button type="submit" variant="primary">Save</s-button>
                        </s-stack>
                    </s-stack>
                </x-shopify-form>
            </s-section>
        @endif
    </s-page>
@endsection
