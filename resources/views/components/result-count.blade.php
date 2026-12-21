@props(['shown', 'total', 'noun'])

<s-paragraph>Showing {{ number_format($shown) }} of {{ number_format($total) }} {{ $noun }}</s-paragraph>
