@props(['name', 'label' => 'Location', 'locations' => [], 'selected' => null])

<s-select name="{{ $name }}" label="{{ $label }}" value="{{ old($name, $selected ?? array_key_first($locations)) }}" error="{{ $errors->first($name) }}">
    @foreach ($locations as $id => $locationName)
        <s-option value="{{ $id }}">{{ $locationName }}</s-option>
    @endforeach
</s-select>
