<?php

namespace Webkul\Admin\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\DB;
use Webkul\Attribute\Repositories\AttributeRepository;
use Webkul\Attribute\Repositories\AttributeValueRepository;
use Webkul\Core\Contracts\Validations\Decimal;
use Webkul\Core\Contracts\Validations\PhoneNumber;

class LeadForm extends FormRequest
{
    /**
     * @var array
     */
    protected $rules = [];

    /**
     * Create a new form request instance.
     *
     * @return void
     */
    public function __construct(
        protected AttributeRepository $attributeRepository,
        protected AttributeValueRepository $attributeValueRepository
    ) {}

    /**
     * Determine if the product is authorized to make this request.
     *
     * @return bool
     */
    public function authorize()
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array
     */
    public function rules()
    {
        foreach (['leads', 'persons'] as $key => $entityType) {
            $attributes = $this->attributeRepository->scopeQuery(function ($query) use ($entityType) {
                $attributeCodes = $entityType == 'persons'
                    ? array_keys(request('person') ?? [])
                    : array_keys(request()->all());

                $query = $query->whereIn('code', $attributeCodes)
                    ->where('entity_type', $entityType);

                if (request()->has('quick_add')) {
                    $query = $query->where('quick_add', 1);
                }

                return $query;
            })->get();

            foreach ($attributes as $attribute) {
                if ($entityType == 'persons') {
                    $attribute->code = 'person.'.$attribute->code;
                }

                $validations = [];

                if ($attribute->type == 'boolean') {
                    continue;
                } elseif ($attribute->type == 'address') {
                    if (! $attribute->is_required) {
                        continue;
                    }

                    $validations = [
                        $attribute->code.'.address' => 'required',
                        $attribute->code.'.country' => 'required',
                        $attribute->code.'.state' => 'required',
                        $attribute->code.'.city' => 'required',
                        $attribute->code.'.postcode' => 'required',
                    ];
                } elseif ($attribute->type == 'email') {
                    $isPartner = $this->isPartnerPipeline();

                    if ($isPartner) {
                        // Check if an existing person is linked (by id or phone) that already has an email
                        $existingPersonHasEmail = false;
                        $existingPerson = null;

                        if (request('person.id')) {
                            $existingPerson = DB::table('persons')
                                ->where('id', request('person.id'))
                                ->first();
                        } elseif (! empty(request('person.contact_numbers.0.value'))) {
                            $rawPhone = request('person.contact_numbers.0.value');
                            $digits = preg_replace('/[^0-9]/', '', $rawPhone);
                            $last10 = strlen($digits) >= 10 ? substr($digits, -10) : $digits;

                            if (! empty($last10)) {
                                $existingPerson = DB::table('persons')
                                    ->where('contact_numbers', 'like', "%{$last10}%")
                                    ->first();
                            }
                        }

                        if ($existingPerson && ! empty($existingPerson->emails)) {
                            $decoded = is_string($existingPerson->emails) ? json_decode($existingPerson->emails, true) : $existingPerson->emails;
                            if (! empty($decoded) && is_array($decoded) && ! empty($decoded[0]['value'])) {
                                $existingPersonHasEmail = true;
                            }
                        }

                        if ($existingPersonHasEmail && empty(request('person.emails.0.value'))) {
                            $validations = [
                                $attribute->code => ['nullable'],
                                $attribute->code.'.*.value' => ['nullable', 'email'],
                                $attribute->code.'.*.label' => 'nullable',
                            ];
                        } else {
                            $validations = [
                                $attribute->code => ['required', 'array', 'min:1'],
                                $attribute->code.'.0.value' => ['required', 'email'],
                                $attribute->code.'.*.value' => ['nullable', 'email'],
                                $attribute->code.'.*.label' => 'nullable',
                            ];
                        }
                    } else {
                        // Email is optional for all other pipelines (Customer, Chits, Loans, Insurance, Default)
                        $validations = [
                            $attribute->code => ['nullable'],
                            $attribute->code.'.*.value' => ['nullable', 'email'],
                            $attribute->code.'.*.label' => 'nullable',
                        ];
                    }
                } elseif ($attribute->type == 'phone') {
                    $validations = [
                        $attribute->code => [$attribute->is_required ? 'required' : 'nullable'],
                        $attribute->code.'.*.value' => [
                            $attribute->is_required ? 'required' : 'nullable',
                            new PhoneNumber,
                        ],
                        $attribute->code.'.*.label' => 'nullable',
                    ];
                } else {
                    $validations[$attribute->code] = [$attribute->is_required ? 'required' : 'nullable'];

                    if ($attribute->code === 'person.name') {
                        $validations[$attribute->code][] = 'max:50';
                    }

                    if ($attribute->type == 'text' && $attribute->validation) {
                        array_push($validations[$attribute->code],
                            $attribute->validation == 'decimal'
                            ? new Decimal
                            : $attribute->validation
                        );
                    }

                    if ($attribute->type == 'price') {
                        array_push($validations[$attribute->code], new Decimal);
                    }
                }

                if ($attribute->is_unique) {
                    array_push($validations[in_array($attribute->type, ['email', 'phone'])
                        ? $attribute->code.'.*.value'
                        : $attribute->code
                    ], function ($field, $value, $fail) use ($attribute, $entityType) {
                        if (empty($value) || (is_string($value) && trim($value) === '')) {
                            return;
                        }

                        $targetEntityId = $entityType == 'persons' ? request('person.id') : $this->id;

                        // In lead creation/update, if person.id is omitted, LeadRepository auto-resolves and links to the existing person.
                        if ($entityType == 'persons' && empty($targetEntityId)) {
                            return;
                        }

                        if (! $this->attributeValueRepository->isValueUnique(
                            $targetEntityId,
                            $attribute->entity_type,
                            $attribute,
                            request($field)
                        )
                        ) {
                            $fail('The value has already been taken.');
                        }
                    });
                }

                $this->rules = array_merge($this->rules, $validations);
            }
        }

        return [
            ...$this->rules,
            'products' => 'array',
            'products.*.product_id' => 'sometimes|required|exists:products,id',
            'products.*.name' => 'required_with:products.*.product_id',
            'products.*.price' => 'required_with:products.*.product_id',
            'products.*.quantity' => 'required_with:products.*.product_id',
        ];
    }

    /**
     * Custom attributes for validator errors.
     */
    public function attributes(): array
    {
        return [
            'person.name' => 'Name',
            'person.contact_numbers' => 'Contact Number',
            'person.contact_numbers.*.value' => 'Contact Number',
            'person.contact_numbers.0.value' => 'Contact Number',
            'person.contact_numbers.1.value' => 'Contact Number',
            'person.emails' => 'Email',
            'person.emails.*.value' => 'Email',
            'person.emails.0.value' => 'Email',
            'lead_type_id' => 'Type',
        ];
    }

    /**
     * Get the validation messages that apply to the request.
     */
    public function messages(): array
    {
        return [
            'person.name.max' => 'The contact person name may not be greater than 50 characters.',
            'person.emails.required' => 'Email is mandatory for the Partner pipeline.',
            'person.emails.min' => 'Email is mandatory for the Partner pipeline.',
            'person.emails.0.value.required' => 'Email is mandatory for the Partner pipeline.',
            'person.emails.0.value.email' => 'The email must be a valid email address.',
            'person.emails.*.value.email' => 'The email must be a valid email address.',
            'products.*.product_id.exists' => trans('admin::app.leads.selected-product-not-exist'),
            'products.*.name.required_with' => trans('admin::app.leads.product-name-required'),
            'products.*.price.required_with' => trans('admin::app.leads.product-price-required'),
            'products.*.quantity.required_with' => trans('admin::app.leads.product-quantity-required'),
        ];
    }

    /**
     * Check if the current lead request targets the Partner pipeline.
     */
    protected function isPartnerPipeline(): bool
    {
        $pipelineId = request('lead_pipeline_id');

        if (! $pipelineId && request('lead_pipeline_stage_id')) {
            $pipelineId = DB::table('lead_pipeline_stages')
                ->where('id', request('lead_pipeline_stage_id'))
                ->value('lead_pipeline_id');
        }

        if (! $pipelineId && $this->route('id')) {
            $pipelineId = DB::table('leads')
                ->where('id', $this->route('id'))
                ->value('lead_pipeline_id');
        }

        if ($pipelineId) {
            $pipelineName = DB::table('lead_pipelines')
                ->where('id', $pipelineId)
                ->value('name');

            if ($pipelineName && str_contains(strtolower($pipelineName), 'partner')) {
                return true;
            }
        }

        $typeId = request('lead_type_id');
        if ($typeId) {
            if ((int) $typeId === 1) {
                return true;
            }

            $typeName = DB::table('lead_types')
                ->where('id', $typeId)
                ->value('name');

            if ($typeName && str_contains(strtolower($typeName), 'partner')) {
                return true;
            }
        }

        return false;
    }

    /**
     * Configure the validator instance.
     */
    public function withValidator($validator): void
    {
        $validator->after(function ($validator) {
            $pipelineId = request('lead_pipeline_id');

            if (! $pipelineId && request('lead_pipeline_stage_id')) {
                $pipelineId = DB::table('lead_pipeline_stages')
                    ->where('id', request('lead_pipeline_stage_id'))
                    ->value('lead_pipeline_id');
            }

            if (! $pipelineId && $this->route('id')) {
                $pipelineId = DB::table('leads')
                    ->where('id', $this->route('id'))
                    ->value('lead_pipeline_id');
            }

            if ($pipelineId) {
                $pipeline = DB::table('lead_pipelines')->find($pipelineId);
                $isPartnerPipeline = $pipeline && (str_contains(strtolower($pipeline->name), 'partner') || $pipeline->id == 161);
                $isDefaultPipeline = $pipeline && ($pipeline->is_default || $pipeline->id == 1);
                $isProductPipeline = $pipeline && ! $isDefaultPipeline && ! $isPartnerPipeline;

                $typeId = request('lead_type_id');
                if ($typeId) {
                    $typeName = strtolower(DB::table('lead_types')->where('id', $typeId)->value('name') ?? '');
                    $isPartnerType = (int) $typeId === 1 || str_contains($typeName, 'partner');
                    $isCustomerType = (int) $typeId === 2 || str_contains($typeName, 'customer');

                    if ($isProductPipeline && $isPartnerType) {
                        $validator->errors()->add('lead_type_id', 'Partner leads cannot be placed in product pipelines (Chits, Loans, Insurance). They can only be placed in Partners Onboarding.');
                    }

                    if ($isPartnerPipeline && $isCustomerType) {
                        $validator->errors()->add('lead_type_id', 'Customer leads cannot be placed in Partners Onboarding pipeline. They can only be placed in product pipelines (Chits, Loans, Insurance).');
                    }
                }
            }
        });
    }
}
