{{--
    Every form needs both: the token (kept fresh by the package's token script) gets it past
    verify.shopify, and host is what the token page needs to load the next page. Without host,
    the links and reloads on the page after the form stay on the loading placeholder.
--}}
<input type="hidden" class="session-token" name="token" value="">
<input type="hidden" name="host" value="{{ request('host') }}">
