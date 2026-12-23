@props(['reasons' => [], 'default' => 'correction'])

<s-select name="reason" label="Reason" value="{{ old('reason', $default) }}" error="{{ $errors->first('reason') }}">
    @foreach ($reasons as $value => $label)
        <s-option value="{{ $value }}">{{ $label }}</s-option>
    @endforeach
</s-select>
