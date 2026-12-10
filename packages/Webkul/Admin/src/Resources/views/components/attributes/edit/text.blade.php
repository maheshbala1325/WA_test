@php
    $maxlength = null;
    if (is_string($validations) && preg_match('/max:(\d+)/', $validations, $matches)) {
        $maxlength = $matches[1];
    }
@endphp

<x-admin::form.control-group.control
    type="text"
    :id="$attribute->code"
    :name="$attribute->code"
    :value="old($attribute->code) ?? $value"
    :rules="$validations"
    :label="$attribute->name"
    :maxlength="$maxlength"
/>