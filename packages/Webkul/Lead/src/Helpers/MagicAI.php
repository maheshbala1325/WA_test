<?php

namespace Webkul\Lead\Helpers;

use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;
use Webkul\Admin\Http\Requests\LeadForm;
use Webkul\Lead\Repositories\SourceRepository;

class MagicAI
{
    /**
     * Const Variable of LEAD_ENTITY.
     */
    const LEAD_ENTITY = 'leads';

    /**
     * Const Variable of PERSON_ENTITY.
     */
    const PERSON_ENTITY = 'persons';

    /**
     * Mapped the receive Extracted AI data.
     */
    public static function mapAIDataToLead($aiData)
    {
        if (! empty($aiData['error'])) {
            return self::errorHandler($aiData['error']);
        }

        if (empty($aiData['choices'][0]['message']['content'])) {
            return self::errorHandler(trans('admin::app.leads.file.data-not-found').' (Invalid API Response Structure)');
        }

        $content = strip_tags($aiData['choices'][0]['message']['content']);

        if (empty($content)) {
            return self::errorHandler(trans('admin::app.leads.file.data-not-found'));
        }

        preg_match('/\{.*\}/s', $content, $matches);

        if (isset($matches[0])) {
            $jsonString = $matches[0];
        } else {
            return self::errorHandler(trans('admin::app.leads.file.invalid-response'));
        }

        $finalData = json_decode($jsonString);

        if (json_last_error() !== JSON_ERROR_NONE) {
            Log::error('AI Response Format Error:', [
                'raw_content' => $content,
                'json_string' => $jsonString,
                'json_error' => json_last_error_msg(),
            ]);

            return self::errorHandler(trans('admin::app.leads.file.invalid-format'));
        }

        try {
            self::validateLeadData($finalData);

            $validatedData = app(LeadForm::class)->validated();

            return array_merge($validatedData, self::prepareLeadData($finalData));
        } catch (\Exception $e) {
            return self::errorHandler($e->getMessage());
        }
    }

    /**
     * Validate the lead data.
     */
    private static function validateLeadData($data)
    {
        $dataArray = json_decode(json_encode($data), true);

        $validator = Validator::make($dataArray, [
            'title' => 'required|string|max:255',
            'lead_value' => 'required|numeric|min:0',
            'person.name' => 'required|string|max:255',
            'person.emails.value' => 'required|email',
            'person.contact_numbers.value' => 'required|string|max:20',
        ]);

        if ($validator->fails()) {
            throw new ValidationException(
                $validator,
                response()->json(self::errorHandler($validator->errors()->getMessages()), 400)
            );
        }

        return $data;
    }

    /**
     * Prepares the lead prompt data.
     */
    private static function prepareLeadData($finalData)
    {
        $emails = [];
        $rawEmails = $finalData->person->emails ?? [];
        if (! is_array($rawEmails)) {
            $rawEmails = [$rawEmails];
        }
        foreach ($rawEmails as $email) {
            if (is_object($email) && ! empty($email->value)) {
                $emails[] = ['value' => $email->value, 'label' => $email->label ?? 'work'];
            } elseif (is_array($email) && ! empty($email['value'])) {
                $emails[] = ['value' => $email['value'], 'label' => $email['label'] ?? 'work'];
            } elseif (is_string($email) && ! empty($email)) {
                $emails[] = ['value' => $email, 'label' => 'work'];
            }
        }

        $contactNumbers = [];
        $rawPhones = $finalData->person->contact_numbers ?? [];
        if (! is_array($rawPhones)) {
            $rawPhones = [$rawPhones];
        }
        foreach ($rawPhones as $phone) {
            if (is_object($phone) && ! empty($phone->value)) {
                $contactNumbers[] = ['value' => $phone->value, 'label' => $phone->label ?? 'work'];
            } elseif (is_array($phone) && ! empty($phone['value'])) {
                $contactNumbers[] = ['value' => $phone['value'], 'label' => $phone['label'] ?? 'work'];
            } elseif (is_string($phone) && ! empty($phone)) {
                $contactNumbers[] = ['value' => $phone, 'label' => 'work'];
            }
        }

        $sourceRepository = app(SourceRepository::class);
        $source = $sourceRepository->findOneByField('name', 'Magic AI');

        if (! $source) {
            $source = $sourceRepository->create(['name' => 'Magic AI']);
        }

        return [
            'status' => 1,
            'title' => $finalData->title ?? 'N/A',
            'description' => $finalData->description ?? null,
            'lead_source_id' => $source->id,
            'lead_value' => (float) ($finalData->lead_value ?? 0),
            'person' => [
                'name' => $finalData->person->name ?? 'Unknown',
                'emails' => empty($emails) ? [['value' => '', 'label' => 'work']] : $emails,
                'contact_numbers' => empty($contactNumbers) ? [['value' => '', 'label' => 'work']] : $contactNumbers,
                'entity_type' => self::PERSON_ENTITY,
            ],
            'entity_type' => self::LEAD_ENTITY,
        ];
    }

    /**
     * Prepares method for error handler.
     */
    public static function errorHandler($message)
    {
        return [
            'status' => 'error',
            'message' => $message,
        ];
    }
}
