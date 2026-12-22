<?php

namespace Webkul\WhatsAppTemplates\Services;

use App\Services\AiTextService;
use Illuminate\Support\Str;

class TemplateAiWriterService
{
    public function __construct(protected AiTextService $ai) {}

    /**
     * Generate or refine a Meta WhatsApp template draft from a plain-English prompt.
     *
     * @param  array<string, mixed>  $input
     * @return array<string, mixed>
     */
    public function generate(array $input): array
    {
        $prompt = trim((string) ($input['prompt'] ?? ''));
        $goal = trim((string) ($input['goal'] ?? 'general'));
        $language = trim((string) ($input['language'] ?? 'en_US')) ?: 'en_US';
        $tone = trim((string) ($input['tone'] ?? 'friendly')) ?: 'friendly';
        $businessName = trim((string) ($input['business_name'] ?? config('app.name', 'Our Team')));
        $variableType = strtolower(trim((string) ($input['variable_type'] ?? 'number'))) === 'name' ? 'name' : 'number';
        $existingBody = trim((string) ($input['existing_body'] ?? ''));
        $refineInstruction = trim((string) ($input['refine_instruction'] ?? ''));

        $variableInstruction = $variableType === 'name'
            ? 'Use descriptive lowercase snake_case named placeholders like {{customer_name}}, {{appointment_date}} (never numbered {{1}}).'
            : 'Use sequential numbered placeholders {{1}}, {{2}}, {{3}} when personalization is helpful.';

        $systemPrompt = <<<PROMPT
You are an expert Meta WhatsApp Cloud API Message Template writer for a Car Showroom.
Your job is to draft high-converting, policy-compliant WhatsApp templates focused ONLY on Car Showroom communication:
- Car Showroom Offers (discounts, festive offers, exchange bonus, finance/EMI schemes, accessories)
- Wishes (festive greetings, New Year/Diwali/Pongal wishes, new car delivery congratulations, birthday/anniversary wishes)
- Vehicle Information (new model launches, features, mileage, on-road pricing, variant availability, test drive or booking/delivery updates)

Strict Meta Rules:
1. "name" must use ONLY lowercase letters, numbers, and underscores (regex: ^[a-z0-9_]+$), max 60 chars, descriptive (e.g. suv_festive_discount_offer, new_car_delivery_wishes, model_launch_info).
2. "language" must be the requested Meta language code (e.g. en_US, en, ta, hi, es, ar).
3. "category" must be one of: UTILITY, MARKETING, AUTHENTICATION.
   - Choose UTILITY only for purely transactional vehicle booking/delivery updates or requested vehicle information with NO promotional/sales wording.
   - Choose MARKETING for showroom offers, discounts, festive wishes with offers, new launches, or test-drive invitations.
4. "header_text" is optional (<= 60 chars, plain text, at most 1 placeholder or none). Leave empty string if a header is unnecessary.
5. "body" must be <= 1024 characters, clear, natural, and written in the requested language.
   - {$variableInstruction}
   - NEVER start or end the body with a placeholder (Meta often rejects templates that begin or end directly with a variable).
   - Avoid ALL CAPS spam, excessive exclamation marks, or shortened URLs (like bit.ly).
6. "footer_text" is optional (<= 60 chars, NO variables, NO emojis). Good for short opt-out or showroom brand notes. Leave empty string if unnecessary.
7. "buttons" is optional (0 to 3 concise buttons when helpful: QUICK_REPLY with text <= 25 chars such as "Book Test Drive" or "Get Price", or URL/PHONE_NUMBER/COPY_CODE). Leave empty array if no buttons are needed.
8. Return ONLY valid JSON matching the requested schema.
PROMPT;

        $userLines = [
            "Business / Brand Name: {$businessName}",
            "Goal / Use Case: {$goal}",
            "Target Language Code: {$language}",
            "Desired Tone: {$tone}",
            "Variable Format: {$variableType}",
            "User Request: {$prompt}",
        ];

        if ($existingBody !== '' && $refineInstruction !== '') {
            $userLines[] = "Current Template Body to Refine:\n{$existingBody}";
            $userLines[] = "Refinement Instruction: {$refineInstruction}";
        }

        $schema = [
            'type' => 'OBJECT',
            'properties' => [
                'name' => ['type' => 'STRING'],
                'category' => ['type' => 'STRING'],
                'language' => ['type' => 'STRING'],
                'header_text' => ['type' => 'STRING'],
                'body' => ['type' => 'STRING'],
                'footer_text' => ['type' => 'STRING'],
                'category_reason' => ['type' => 'STRING'],
                'buttons' => [
                    'type' => 'ARRAY',
                    'items' => [
                        'type' => 'OBJECT',
                        'properties' => [
                            'type' => ['type' => 'STRING'],
                            'text' => ['type' => 'STRING'],
                            'url' => ['type' => 'STRING'],
                            'phone_number' => ['type' => 'STRING'],
                            'example' => ['type' => 'STRING'],
                        ],
                        'required' => ['type', 'text'],
                    ],
                ],
                'variables' => [
                    'type' => 'ARRAY',
                    'items' => [
                        'type' => 'OBJECT',
                        'properties' => [
                            'placeholder' => ['type' => 'STRING'],
                            'label' => ['type' => 'STRING'],
                            'sample' => ['type' => 'STRING'],
                        ],
                        'required' => ['placeholder', 'label', 'sample'],
                    ],
                ],
                'warnings' => [
                    'type' => 'ARRAY',
                    'items' => ['type' => 'STRING'],
                ],
            ],
            'required' => ['name', 'category', 'language', 'header_text', 'body', 'footer_text', 'category_reason', 'buttons', 'variables', 'warnings'],
        ];

        $result = $this->ai->generateJson($systemPrompt, implode("\n", $userLines), $schema, 0.35);

        return $this->normalizeOutput($result['data'], $language, $result['provider'], $result['model']);
    }

    /**
     * Enforce Meta constraints and attach local safety checks on the AI draft.
     *
     * @param  array<string, mixed>  $raw
     * @return array<string, mixed>
     */
    protected function normalizeOutput(array $raw, string $fallbackLanguage, string $provider, string $model): array
    {
        $name = strtolower(trim((string) ($raw['name'] ?? '')));
        $name = preg_replace('/[^a-z0-9_]+/', '_', $name) ?: '';
        $name = trim(preg_replace('/_+/', '_', $name) ?: '', '_');
        $name = Str::limit($name, 60, '');

        if ($name === '' || ! preg_match('/^[a-z0-9_]+$/', $name)) {
            $name = 'whatsapp_template_'.now()->format('Ymd_His');
        }

        $category = strtoupper(trim((string) ($raw['category'] ?? 'MARKETING')));
        if (! in_array($category, ['MARKETING', 'UTILITY', 'AUTHENTICATION'], true)) {
            $category = 'MARKETING';
        }

        $language = trim((string) ($raw['language'] ?? $fallbackLanguage)) ?: $fallbackLanguage;
        $headerText = Str::limit(trim((string) ($raw['header_text'] ?? '')), 60, '');
        $body = trim((string) ($raw['body'] ?? ''));
        $footerText = Str::limit(trim((string) preg_replace('/\{\{[^}]+\}\}/', '', (string) ($raw['footer_text'] ?? ''))), 60, '');

        if (mb_strlen($body) > 1024) {
            $body = mb_substr($body, 0, 1024);
        }

        $buttons = [];
        if (is_array($raw['buttons'] ?? null)) {
            foreach (array_slice($raw['buttons'], 0, 3) as $btn) {
                if (! is_array($btn)) {
                    continue;
                }
                $btnType = strtoupper(trim((string) ($btn['type'] ?? 'QUICK_REPLY')));
                if (! in_array($btnType, ['QUICK_REPLY', 'URL', 'PHONE_NUMBER', 'COPY_CODE'], true)) {
                    continue;
                }
                $btnText = Str::limit(trim((string) ($btn['text'] ?? '')), 25, '');
                if ($btnType !== 'COPY_CODE' && $btnText === '') {
                    continue;
                }
                $buttons[] = [
                    'type' => $btnType,
                    'text' => $btnText ?: 'Copy offer code',
                    'url' => trim((string) ($btn['url'] ?? '')),
                    'phone_number' => trim((string) ($btn['phone_number'] ?? '')),
                    'example' => trim((string) ($btn['example'] ?? '')),
                ];
            }
        }

        $warnings = array_values(array_filter(array_map(
            fn ($item) => is_string($item) ? trim($item) : '',
            is_array($raw['warnings'] ?? null) ? $raw['warnings'] : []
        )));

        if (preg_match('/^\s*\{\{[a-z0-9_]+\}\}/', $body) || preg_match('/\{\{[a-z0-9_]+\}\}\s*[.!?]?\s*$/', $body)) {
            $warnings[] = 'Avoid placing a {{variable}} at the very start or end of the message; Meta may reject it.';
        }

        if ($category === 'UTILITY' && preg_match('/\b(discount|offer|sale|promo|coupon|deal|free|buy now|%\s*off)\b/i', $body)) {
            $warnings[] = 'Promotional wording detected—Meta may reclassify or reject this under UTILITY. Consider using MARKETING or removing offer terms.';
        }

        $variables = [];
        if (is_array($raw['variables'] ?? null)) {
            foreach ($raw['variables'] as $var) {
                if (! is_array($var)) {
                    continue;
                }

                $placeholder = trim((string) ($var['placeholder'] ?? ''));
                $label = trim((string) ($var['label'] ?? ''));
                $sample = trim((string) ($var['sample'] ?? ''));

                if ($placeholder !== '') {
                    $variables[] = [
                        'placeholder' => $placeholder,
                        'label' => $label ?: $placeholder,
                        'sample' => $sample ?: 'Sample',
                    ];
                }
            }
        }

        return [
            'name' => $name,
            'category' => $category,
            'language' => $language,
            'header_text' => $headerText,
            'body' => $body,
            'footer_text' => $footerText,
            'buttons' => $buttons,
            'category_reason' => trim((string) ($raw['category_reason'] ?? '')),
            'variables' => $variables,
            'warnings' => array_values(array_unique($warnings)),
            'provider' => $provider,
            'model' => $model,
        ];
    }

    /**
     * Suggest a short inline word/phrase continuation for what the user is currently typing.
     *
     * @param  array<string, mixed>  $input
     */
    public function suggestContinuation(array $input): string
    {
        $rawText = (string) ($input['text'] ?? '');
        $trimmed = trim($rawText);

        if (mb_strlen($trimmed) < 4) {
            return '';
        }

        $goal = trim((string) ($input['goal'] ?? 'car showroom offer, wishes, or vehicle information'));
        $language = trim((string) ($input['language'] ?? 'en_US')) ?: 'en_US';
        $tone = trim((string) ($input['tone'] ?? 'friendly')) ?: 'friendly';
        $businessName = trim((string) ($input['business_name'] ?? 'our car showroom'));

        $systemPrompt = <<<'PROMPT'
You provide inline predictive text completion for a Car Showroom sales and customer team writing WhatsApp messages.
Domain Scope (STRICT):
- Suggestions MUST ONLY relate to a Car Showroom:
  1. Vehicle Offers (showroom discounts, festive offers, exchange bonus, low-EMI finance, accessory deals)
  2. Wishes (festive greetings, New Year/Diwali wishes, new car delivery congratulations, customer wishes)
  3. Vehicle Information (car/SUV models, variants, mileage, features, on-road pricing, test drive or delivery updates)
- NEVER suggest generic non-automotive topics (such as medical/treatment/clinic/software/generic appointments).

Formatting Rules:
1. Reply with ONLY the next 3 to 8 plain-text words that naturally continue from the end of the user's partial text.
2. Do NOT repeat words the user already typed.
3. Do NOT wrap in quotes, markdown, or JSON.
4. If the partial text looks like random gibberish (e.g. "hfhf", "asdfg") or is already a complete finished sentence, reply with an empty response.
PROMPT;

        $userPrompt = implode("\n", [
            "Showroom Name: {$businessName}",
            "Message Focus: {$goal}",
            "Language: {$language}",
            "Tone: {$tone}",
            "Partial text: {$rawText}",
        ]);

        $result = $this->ai->generateFastText($systemPrompt, $userPrompt, 0.2, 200, 5);

        return $this->normalizeContinuation($rawText, $result['text'] ?? '');
    }

    /**
     * Clean leading spacing and avoid repeating the tail of the user's input.
     */
    public function normalizeContinuation(string $rawInput, string $continuation): string
    {
        $clean = trim(str_replace(["\r", "\n"], ' ', $continuation));
        $clean = trim($clean, "\"'");

        if ($clean === '') {
            return '';
        }

        $lowerInput = mb_strtolower($rawInput);
        $lowerClean = mb_strtolower($clean);
        $trimmedInput = rtrim($lowerInput);

        if ($trimmedInput !== '' && str_starts_with($lowerClean, $trimmedInput)) {
            $clean = ltrim(mb_substr($clean, mb_strlen($trimmedInput)));
        }

        if ($clean === '') {
            return '';
        }

        $clean = Str::limit($clean, 80, '');
        $endsWithWhitespace = preg_match('/\s$/', $rawInput) === 1;
        $startsWithPunctuation = preg_match('/^[.,!?;:]/', $clean) === 1;

        if ($endsWithWhitespace || $startsWithPunctuation) {
            return $clean;
        }

        return ' '.$clean;
    }
}
