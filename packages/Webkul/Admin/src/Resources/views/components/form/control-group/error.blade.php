@props([
    'name' => null,
    'controlName' => '',
])

@php
    $fieldName = $name ?? $controlName;
    $dotName = str_replace(['[', ']'], ['.', ''], (string) $fieldName);
    $matchingError = null;

    if (! empty($fieldName)) {
        if ($errors->has($fieldName)) {
            $matchingError = $errors->first($fieldName);
        } elseif ($errors->has($dotName)) {
            $matchingError = $errors->first($dotName);
        } else {
            foreach ($errors->keys() as $errorKey) {
                if ($errorKey === $dotName || str_starts_with($errorKey, $dotName . '.') || str_starts_with($errorKey, $dotName . '[')) {
                    $matchingError = $errors->first($errorKey);
                    break;
                }
            }
        }
    }
@endphp

@if ($matchingError)
    <p {{ $attributes->merge(['class' => 'server-error-msg mt-1 text-xs italic text-red-600']) }}>
        {{ $matchingError }}
    </p>
@else
    <v-error-message
        {{ $attributes }}
        name="{{ $fieldName }}"
        v-slot="{ message }"
    >
        <p
            {{ $attributes->merge(['class' => 'mt-1 text-xs italic text-red-600']) }}
            v-text="message"
        >
        </p>
    </v-error-message>
@endif
