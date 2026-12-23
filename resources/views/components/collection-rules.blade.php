@props(['rules' => [], 'matchAny' => false, 'columns', 'relations'])

<s-stack gap="base">
    <s-select name="matchAny" label="Products must match" value="{{ old('matchAny', $matchAny ? '1' : '0') }}">
        <s-option value="0">all conditions</s-option>
        <s-option value="1">any condition</s-option>
    </s-select>

    @for ($row = 0; $row < 3; $row++)
        <s-stack direction="inline" gap="base">
            <s-select name="rules[{{ $row }}][column]" label="Column" value="{{ old("rules.{$row}.column", $rules[$row]['column'] ?? 'TITLE') }}" error="{{ $errors->first("rules.{$row}.column") }}">
                @foreach ($columns as $value => $label)
                    <s-option value="{{ $value }}">{{ $label }}</s-option>
                @endforeach
            </s-select>

            <s-select name="rules[{{ $row }}][relation]" label="Relation" value="{{ old("rules.{$row}.relation", $rules[$row]['relation'] ?? 'EQUALS') }}" error="{{ $errors->first("rules.{$row}.relation") }}">
                @foreach ($relations as $value => $label)
                    <s-option value="{{ $value }}">{{ $label }}</s-option>
                @endforeach
            </s-select>

            <s-text-field name="rules[{{ $row }}][condition]" label="Condition" value="{{ old("rules.{$row}.condition", $rules[$row]['condition'] ?? '') }}" error="{{ $errors->first("rules.{$row}.condition") }}"></s-text-field>
        </s-stack>
    @endfor

    @error('rules')
        <s-text tone="critical">{{ $message }}</s-text>
    @enderror

    <s-paragraph>
        Leave a row's condition empty to skip it. Tags use "is tagged with"; prices use equal, not equal, greater or less than.
    </s-paragraph>
</s-stack>
