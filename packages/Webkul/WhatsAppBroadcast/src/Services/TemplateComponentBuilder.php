<?php

namespace Webkul\WhatsAppBroadcast\Services;

use Illuminate\Validation\ValidationException;
use Webkul\WhatsAppBroadcast\Models\WhatsAppTemplate;

class TemplateComponentBuilder
{
    /**
     * Build Meta Cloud API `template.components` payload from a synced template definition
     * and user-supplied parameter values.
     *
     * @param  array<string, mixed>  $templateParams
     * @param  array<int, array<string, mixed>>  $rawComponents
     * @return array<int, array<string, mixed>>
     */
    public function build(
        ?WhatsAppTemplate $template,
        array $templateParams = [],
        array $rawComponents = []
    ): array {
        if (! empty($rawComponents)) {
            return array_values($rawComponents);
        }

        if (! $template || ! is_array($template->components) || empty($template->components)) {
            return [];
        }

        $sendComponents = [];
        $errors = [];

        foreach ($template->components as $component) {
            if (! is_array($component)) {
                continue;
            }

            $type = strtoupper((string) ($component['type'] ?? ''));

            if ($type === 'HEADER') {
                $built = $this->buildHeaderComponent($component, $templateParams['header'] ?? [], $errors);
                if ($built !== null) {
                    $sendComponents[] = $built;
                }
            } elseif ($type === 'BODY') {
                $built = $this->buildBodyComponent($component, $templateParams['body'] ?? [], $errors);
                if ($built !== null) {
                    $sendComponents[] = $built;
                }
            } elseif ($type === 'BUTTONS') {
                foreach ($this->buildButtonComponents($component, $templateParams['buttons'] ?? [], $errors) as $btnComponent) {
                    $sendComponents[] = $btnComponent;
                }
            }
        }

        if (! empty($errors)) {
            throw ValidationException::withMessages($errors);
        }

        return $sendComponents;
    }

    /**
     * Build the HEADER send component when the template header requires media or text variables.
     *
     * @param  array<string, mixed>  $component
     * @param  array<string, mixed>  $headerInput
     * @param  array<string, array<int, string>>  $errors
     * @return array<string, mixed>|null
     */
    protected function buildHeaderComponent(array $component, array $headerInput, array &$errors): ?array
    {
        $format = strtoupper((string) ($component['format'] ?? ''));

        if ($format === 'TEXT') {
            $placeholders = $this->extractPlaceholders((string) ($component['text'] ?? ''));

            if (empty($placeholders)) {
                return null;
            }

            $isNamed = $this->isNamedFormat(
                $placeholders,
                data_get($component, 'example.header_text_named_params')
            );

            $variablesInput = is_array($headerInput['variables'] ?? null)
                ? $headerInput['variables']
                : $headerInput;

            $parameters = [];

            foreach ($placeholders as $key) {
                $value = trim((string) ($variablesInput[$key] ?? ''));

                if ($value === '') {
                    $errors["template_params.header.{$key}"] = ["Header parameter {{{$key}}} is required."];

                    continue;
                }

                $parameters[] = $this->makeTextParameter($key, $value, $isNamed);
            }

            return empty($parameters) ? null : [
                'type' => 'header',
                'parameters' => $parameters,
            ];
        }

        if (in_array($format, ['IMAGE', 'VIDEO', 'DOCUMENT'], true)) {
            $mediaType = strtolower($format);
            $mediaId = trim((string) ($headerInput['media_id'] ?? ''));
            $link = trim((string) ($headerInput['link'] ?? ''));
            $filename = trim((string) ($headerInput['filename'] ?? ''));

            if ($mediaId !== '') {
                $mediaObject = ['id' => $mediaId];
            } elseif ($link !== '') {
                if (! filter_var($link, FILTER_VALIDATE_URL) || ! preg_match('#^https?://#i', $link)) {
                    $errors['template_params.header.link'] = ['Header media URL must be a valid http(s) URL.'];

                    return null;
                }

                $mediaObject = ['link' => $link];
            } else {
                $errors['template_params.header.link'] = ["Header {$mediaType} URL or uploaded file is required for this template."];

                return null;
            }

            if ($mediaType === 'document' && $filename !== '') {
                $mediaObject['filename'] = $filename;
            }

            return [
                'type' => 'header',
                'parameters' => [
                    [
                        'type' => $mediaType,
                        $mediaType => $mediaObject,
                    ],
                ],
            ];
        }

        return null;
    }

    /**
     * Build the BODY send component when the template body contains placeholders.
     *
     * @param  array<string, mixed>  $component
     * @param  array<string, mixed>  $bodyInput
     * @param  array<string, array<int, string>>  $errors
     * @return array<string, mixed>|null
     */
    protected function buildBodyComponent(array $component, array $bodyInput, array &$errors): ?array
    {
        $placeholders = $this->extractPlaceholders((string) ($component['text'] ?? ''));

        if (empty($placeholders)) {
            return null;
        }

        $isNamed = $this->isNamedFormat(
            $placeholders,
            data_get($component, 'example.body_text_named_params')
        );

        $parameters = [];

        foreach ($placeholders as $key) {
            $value = trim((string) ($bodyInput[$key] ?? ''));

            if ($value === '') {
                $errors["template_params.body.{$key}"] = ["Body parameter {{{$key}}} is required."];

                continue;
            }

            $parameters[] = $this->makeTextParameter($key, $value, $isNamed);
        }

        return empty($parameters) ? null : [
            'type' => 'body',
            'parameters' => $parameters,
        ];
    }

    /**
     * Build BUTTON send components for COPY_CODE and dynamic URL buttons.
     *
     * @param  array<string, mixed>  $component
     * @param  array<string|int, mixed>  $buttonsInput
     * @param  array<string, array<int, string>>  $errors
     * @return array<int, array<string, mixed>>
     */
    protected function buildButtonComponents(array $component, array $buttonsInput, array &$errors): array
    {
        $buttons = $component['buttons'] ?? [];

        if (! is_array($buttons) || empty($buttons)) {
            return [];
        }

        $result = [];

        foreach (array_values($buttons) as $index => $button) {
            if (! is_array($button)) {
                continue;
            }

            $btnType = strtoupper((string) ($button['type'] ?? ''));
            $indexKey = (string) $index;

            if ($btnType === 'COPY_CODE') {
                $defaultCode = $this->extractButtonExample($button);
                $code = trim((string) ($buttonsInput[$indexKey] ?? $buttonsInput[$index] ?? $defaultCode));

                if ($code === '') {
                    $errors["template_params.buttons.{$indexKey}"] = ['Offer / coupon code is required for the Copy Code button.'];

                    continue;
                }

                $result[] = [
                    'type' => 'button',
                    'sub_type' => 'copy_code',
                    'index' => $indexKey,
                    'parameters' => [
                        [
                            'type' => 'coupon_code',
                            'coupon_code' => $code,
                        ],
                    ],
                ];
            } elseif ($btnType === 'URL') {
                $url = (string) ($button['url'] ?? '');

                if (empty($this->extractPlaceholders($url))) {
                    continue;
                }

                $defaultSuffix = $this->extractButtonExample($button);
                $suffix = trim((string) ($buttonsInput[$indexKey] ?? $buttonsInput[$index] ?? $defaultSuffix));

                if ($suffix === '') {
                    $errors["template_params.buttons.{$indexKey}"] = ['Dynamic URL parameter is required for the URL button.'];

                    continue;
                }

                $result[] = [
                    'type' => 'button',
                    'sub_type' => 'url',
                    'index' => $indexKey,
                    'parameters' => [
                        [
                            'type' => 'text',
                            'text' => $suffix,
                        ],
                    ],
                ];
            }
        }

        return $result;
    }

    /**
     * Extract unique placeholder keys from template text.
     * Positional numeric placeholders (e.g. {{1}}, {{2}}) are sorted numerically.
     *
     * @return array<int, string>
     */
    protected function extractPlaceholders(string $text): array
    {
        if ($text === '' || ! preg_match_all('/\{\{\s*([a-zA-Z0-9_]+)\s*\}\}/', $text, $matches)) {
            return [];
        }

        $keys = array_values(array_unique($matches[1]));
        $allNumeric = ! empty($keys) && collect($keys)->every(fn (string $key) => ctype_digit($key));

        if ($allNumeric) {
            usort($keys, fn (string $a, string $b) => (int) $a <=> (int) $b);
        }

        return $keys;
    }

    /**
     * Determine whether Meta expects named parameters (`parameter_name`) instead of positional.
     *
     * @param  array<int, string>  $placeholders
     */
    protected function isNamedFormat(array $placeholders, mixed $namedExamples): bool
    {
        if (! empty($namedExamples)) {
            return true;
        }

        foreach ($placeholders as $key) {
            if (! ctype_digit($key)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Format a Meta text parameter (positional or named).
     *
     * @return array<string, string>
     */
    protected function makeTextParameter(string $key, string $value, bool $isNamed): array
    {
        if ($isNamed) {
            return [
                'type' => 'text',
                'parameter_name' => $key,
                'text' => $value,
            ];
        }

        return [
            'type' => 'text',
            'text' => $value,
        ];
    }

    /**
     * Extract default example string from a Meta button object when present.
     *
     * @param  array<string, mixed>  $button
     */
    protected function extractButtonExample(array $button): string
    {
        $example = $button['example'] ?? '';

        if (is_array($example)) {
            return trim((string) ($example[0] ?? ''));
        }

        return trim((string) $example);
    }
}
