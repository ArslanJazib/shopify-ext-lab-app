@props(['values' => []])

{{-- Nested values as hidden inputs: ['lines' => [['variantId' => 1]]] → name="lines[0][variantId]" --}}
@foreach (\Illuminate\Support\Arr::dot($values) as $key => $value)
    @php($parts = explode('.', (string) $key))
    <input type="hidden" name="{{ array_shift($parts) }}{{ implode('', array_map(fn ($part) => "[{$part}]", $parts)) }}" value="{{ $value }}">
@endforeach
