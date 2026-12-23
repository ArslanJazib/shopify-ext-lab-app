@props(['sizeGuide' => null])

<s-stack gap="base">
    <s-stack direction="inline" gap="base">
        <s-text-field name="name" label="Name" required value="{{ old('name', $sizeGuide?->name) }}" error="{{ $errors->first('name') }}"></s-text-field>

        <s-select name="unit" label="Unit" value="{{ old('unit', $sizeGuide?->unit ?? 'cm') }}" error="{{ $errors->first('unit') }}">
            <s-option value="cm">cm</s-option>
            <s-option value="inch">inch</s-option>
        </s-select>
    </s-stack>

    <s-text-area
        name="chart"
        label="Chart"
        rows="8"
        details="One row per line, for example: Size | Chest | Waist"
        value="{{ old('chart', $sizeGuide?->chart) }}"
        error="{{ $errors->first('chart') }}"
    ></s-text-area>
</s-stack>
