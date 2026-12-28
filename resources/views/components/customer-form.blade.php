{{-- the customer fields shared by customers/create and customers/edit --}}
@props(['customer' => null])

<s-stack gap="base">
    <s-stack direction="inline" gap="base">
        <s-text-field
            name="firstName"
            label="First name"
            value="{{ old('firstName', $customer?->firstName) }}"
            error="{{ $errors->first('firstName') }}"
        ></s-text-field>

        <s-text-field
            name="lastName"
            label="Last name"
            value="{{ old('lastName', $customer?->lastName) }}"
            error="{{ $errors->first('lastName') }}"
        ></s-text-field>
    </s-stack>

    <s-stack direction="inline" gap="base">
        <s-email-field
            name="email"
            label="Email"
            value="{{ old('email', $customer?->row->email) }}"
            error="{{ $errors->first('email') }}"
        ></s-email-field>

        <s-text-field
            name="phone"
            label="Phone"
            details="International format, e.g. +923001234567"
            value="{{ old('phone', $customer?->phone) }}"
            error="{{ $errors->first('phone') }}"
        ></s-text-field>
    </s-stack>

    <s-text-field
        name="tags"
        label="Tags"
        details="Separate tags with commas"
        value="{{ old('tags', $customer ? implode(', ', $customer->tags) : null) }}"
        error="{{ $errors->first('tags') }}"
    ></s-text-field>
</s-stack>
