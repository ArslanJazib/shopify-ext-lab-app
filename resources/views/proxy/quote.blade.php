{{--
    Sent as application/liquid and rendered by Shopify inside the theme. Blade and Liquid use the
    same curly braces, so Blade hands its values over at the top and leaves the rest to Liquid.

    Never print customer input here: Shopify would run any Liquid in it. $productHandle is the
    one value from the request, and the controller allows only letters, numbers, - and _ in it.

    asset_url can't reach the extension's files from a proxied page, so the same CSS and
    JavaScript files are printed into the page instead.
--}}
@php
    $asset = fn (string $file): string => file_get_contents(base_path("extensions/storefront/assets/{$file}"));
@endphp
{% assign show_prices = {{ $settings['showPrices'] ? 'true' : 'false' }} %}
{% assign honeypot = '{{ $honeypot }}' %}
{% assign quote_product = blank %}
@if ($productHandle)
{% assign quote_product = all_products['{{ $productHandle }}'] %}
@endif
<style>{% raw %}{!! $asset('ext-lab.css') !!}{% endraw %}</style>

@verbatim
<div class="ext-lab-page">
    <h1>Request a quote</h1>

    <form
        class="ext-lab-form"
        method="post"
        action="{{ request.path | escape }}"
        data-ext-lab-quote
        data-page-product="false"
        data-success="Thanks! We'll get back to you soon."
        data-error="Something went wrong. Please try again."
        data-too-many="Too many requests. Please try again later."
    >
        {% if quote_product.id %}
            <p>
                {{ quote_product.title | escape }}
                {% if show_prices %}· {% if quote_product.price_varies %}From {% endif %}{{ quote_product.price | money }}{% endif %}
            </p>
            <input type="hidden" name="productId" value="{{ quote_product.id }}">
            <input type="hidden" name="variantId" value="{{ quote_product.selected_or_first_available_variant.id }}">
            <input type="hidden" name="productTitle" value="{{ quote_product.title | escape }}">
        {% else %}
            <label for="ext-lab-product">Product</label>
            <select id="ext-lab-product" name="productId" required>
                <option value="">Choose a product</option>
                {% for item in collections.all.products limit: 50 %}
                    <option value="{{ item.id }}" data-variant-id="{{ item.selected_or_first_available_variant.id }}" data-title="{{ item.title | escape }}">
                        {{ item.title | escape }}
                        {% if show_prices %}· {% if item.price_varies %}From {% endif %}{{ item.price | money | strip_html }}{% endif %}
                    </option>
                {% endfor %}
            </select>
        {% endif %}

        <label for="ext-lab-name">Name</label>
        <input id="ext-lab-name" type="text" name="name" value="{{ customer.name | escape }}" maxlength="191" autocomplete="name" required>

        <label for="ext-lab-email">Email</label>
        <input id="ext-lab-email" type="email" name="email" value="{{ customer.email | escape }}" maxlength="191" autocomplete="email" required>

        <label for="ext-lab-quantity">Quantity</label>
        <input id="ext-lab-quantity" type="number" name="quantity" value="1" min="1" max="9999" required>

        <label for="ext-lab-message">Message</label>
        <textarea id="ext-lab-message" name="message" rows="4" maxlength="2000"></textarea>

        <div class="ext-lab-extra" aria-hidden="true">
            <input type="text" name="{{ honeypot }}" tabindex="-1" autocomplete="off">
        </div>

        <button type="submit" class="ext-lab-button">Send request</button>
        <p class="ext-lab-status" role="status" data-ext-lab-status></p>
    </form>
</div>
@endverbatim

<script>{% raw %}{!! $asset('quote.js') !!}{% endraw %}</script>
