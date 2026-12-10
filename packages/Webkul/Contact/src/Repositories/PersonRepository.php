<?php

namespace Webkul\Contact\Repositories;

use Illuminate\Container\Container;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Webkul\Attribute\Models\AttributeOption;
use Webkul\Attribute\Repositories\AttributeRepository;
use Webkul\Attribute\Repositories\AttributeValueRepository;
use Webkul\Contact\Contracts\Person;
use Webkul\Core\Eloquent\Repository;

class PersonRepository extends Repository
{
    /**
     * Searchable fields.
     */
    protected $fieldSearchable = [
        'name',
        'emails',
        'contact_numbers',
        'organization_id',
        'job_title',
        'organization.name',
        'user_id',
        'user.name',
    ];

    /**
     * Create a new repository instance.
     *
     * @return void
     */
    public function __construct(
        protected AttributeRepository $attributeRepository,
        protected AttributeValueRepository $attributeValueRepository,
        protected OrganizationRepository $organizationRepository,
        Container $container
    ) {
        parent::__construct($container);
    }

    /**
     * Specify model class name.
     *
     * @return mixed
     */
    public function model()
    {
        return Person::class;
    }

    /**
     * Create.
     *
     * @return Person
     */
    public function create(array $data)
    {
        $data = $this->sanitizeRequestedPersonData($data);

        if (! empty($data['organization_name'])) {
            $organization = $this->fetchOrCreateOrganizationByName($data['organization_name']);

            $data['organization_id'] = $organization->id;
        }

        if (isset($data['user_id'])) {
            $data['user_id'] = $data['user_id'] ?: null;

            if ($data['user_id']) {
                $data['assigned_at'] = $data['assigned_at'] ?? now();
            }
        }

        if (empty($data['contact_code'])) {
            $role = $data['contact_role'] ?? null;
            $data['contact_code'] = $this->generateContactCode($role);
        }

        $data['entity_type'] = $data['entity_type'] ?? 'persons';

        $person = parent::create($data);

        $this->attributeValueRepository->save(array_merge($data, [
            'entity_id' => $person->id,
        ]));

        $this->syncOrganizationToPersonLeads($person);

        return $person;
    }

    /**
     * Update.
     *
     * @return Person
     */
    public function update(array $data, $id, $attributes = [])
    {
        $existingPerson = $this->find($id);

        $data = $this->sanitizeRequestedPersonData($data, $existingPerson);
        $data['entity_type'] = $data['entity_type'] ?? 'persons';

        if (array_key_exists('user_id', $data)) {
            $data['user_id'] = empty($data['user_id']) ? null : $data['user_id'];

            if ($data['user_id']) {
                $data['assigned_at'] = $data['assigned_at'] ?? now();
            } else {
                $data['assigned_at'] = null;
            }
        }

        if (! empty($data['organization_name'])) {
            $organization = $this->fetchOrCreateOrganizationByName($data['organization_name']);

            $data['organization_id'] = $organization->id;

            unset($data['organization_name']);
        }

        if (array_key_exists('contact_role', $data)) {
            $role = $data['contact_role'];
            if (empty($role)) {
                $data['contact_code'] = null;
            } else {
                $roleName = is_numeric($role)
                    ? AttributeOption::find($role)?->name
                    : (string) $role;

                $isPartner = stripos((string) $roleName, 'partner') !== false;
                $isCustomer = stripos((string) $roleName, 'customer') !== false;

                if ($isPartner || $isCustomer) {
                    $code = (string) ($existingPerson?->contact_code ?? '');
                    $hasValidPrefix = $isPartner
                        ? (str_starts_with($code, 'P_') || str_starts_with($code, 'PARTNER_') || str_starts_with($code, 'PTR-'))
                        : (str_starts_with($code, 'C_') || str_starts_with($code, 'CUSTOMER_'));

                    if (empty($code) || ! $hasValidPrefix) {
                        $data['contact_code'] = $this->generateContactCode($role, $id);
                    }
                } else {
                    $data['contact_code'] = null;
                }
            }
        }

        $person = parent::update($data, $id);

        /**
         * If attributes are provided then only save the provided attributes and return.
         */
        if (! empty($attributes)) {
            $conditions = ['entity_type' => $data['entity_type']];

            if (isset($data['quick_add'])) {
                $conditions['quick_add'] = 1;
            }

            $attributes = $this->attributeRepository->where($conditions)
                ->whereIn('code', $attributes)
                ->get();

            $this->attributeValueRepository->save(array_merge($data, [
                'entity_id' => $person->id,
            ]), $attributes);

            $this->syncOrganizationToPersonLeads($person);

            return $person;
        }

        $this->attributeValueRepository->save(array_merge($data, [
            'entity_id' => $person->id,
        ]));

        $this->syncOrganizationToPersonLeads($person);

        return $person;
    }

    /**
     * Retrieves customers count based on date.
     *
     * @return int
     */
    public function getCustomerCount($startDate, $endDate)
    {
        return $this
            ->whereBetween('created_at', [$startDate, $endDate])
            ->get()
            ->count();
    }

    /**
     * Fetch or create an organization.
     */
    public function fetchOrCreateOrganizationByName(string $organizationName)
    {
        $organization = $this->organizationRepository->findOneWhere([
            'name' => $organizationName,
        ]);

        return $organization ?: $this->organizationRepository->create([
            'entity_type' => 'organizations',
            'name' => $organizationName,
        ]);
    }

    /**
     * Sanitize requested person data and return the clean array.
     */
    private function sanitizeRequestedPersonData(array $data, ?Person $existingPerson = null): array
    {
        if (isset($data['name']) && is_string($data['name'])) {
            $data['name'] = mb_substr(trim($data['name']), 0, 50);
        }

        if (
            array_key_exists('organization_id', $data)
            && empty($data['organization_id'])
        ) {
            $data['organization_id'] = null;
        }

        // Customer contacts must never have an organization attached
        $role = $data['contact_role'] ?? null;
        $isCustomer = false;
        if (! empty($role)) {
            $roleName = is_numeric($role)
                ? AttributeOption::find($role)?->name
                : (string) $role;

            $isCustomer = stripos((string) $roleName, 'customer') !== false;
        } elseif ($existingPerson) {
            $code = (string) ($existingPerson->contact_code ?? '');
            $isCustomer = str_starts_with($code, 'C_') || str_starts_with($code, 'CUSTOMER_') || (int) $existingPerson->contact_role === 57;
        }

        if ($isCustomer) {
            $data['organization_id'] = null;
            unset($data['organization_name']);
        }

        $uniqueIdParts = array_filter([
            $data['user_id'] ?? null,
            $data['organization_id'] ?? null,
            $data['emails'][0]['value'] ?? null,
        ]);

        $data['unique_id'] = implode('|', $uniqueIdParts);

        if (! empty($data['contact_numbers'])) {
            $data['contact_numbers'] = collect($data['contact_numbers'])->filter(fn ($number) => ! is_null($number['value'] ?? null))->values()->toArray();

            if (! empty($data['contact_numbers'])) {
                $data['unique_id'] .= '|'.$data['contact_numbers'][0]['value'];
            }
        }

        if (empty($data['emails'][0]['value']) && empty($data['contact_numbers'][0]['value'])) {
            $data['unique_id'] = ($data['user_id'] ?? 'user').'_'.Str::uuid();
        }

        return $data;
    }

    /**
     * Generate sequential Contact Code based on Contact Role (C_01 or P_01).
     */
    public function generateContactCode(mixed $role = null, ?int $personId = null): ?string
    {
        if (empty($role)) {
            return null;
        }

        $roleName = is_numeric($role)
            ? AttributeOption::find($role)?->name
            : (string) $role;

        if (empty($roleName)) {
            return null;
        }

        if (stripos($roleName, 'partner') !== false) {
            $prefix = 'P_';
            $legacyPrefix = 'PARTNER_';
        } elseif (stripos($roleName, 'customer') !== false) {
            $prefix = 'C_';
            $legacyPrefix = 'CUSTOMER_';
        } else {
            return null;
        }

        $query = DB::table('persons')->where(function ($q) use ($prefix, $legacyPrefix) {
            $q->where('contact_code', 'like', $prefix.'%')
                ->orWhere('contact_code', 'like', $legacyPrefix.'%');
        });

        if ($personId) {
            $query->where('id', '!=', $personId);
        }

        $existingCodes = $query->pluck('contact_code');
        $maxNum = 0;

        foreach ($existingCodes as $code) {
            if (preg_match('/^(?:'.preg_quote($prefix, '/').'|'.preg_quote($legacyPrefix, '/').')(\d+)$/i', (string) $code, $matches)) {
                $num = (int) $matches[1];
                if ($num > $maxNum) {
                    $maxNum = $num;
                }
            }
        }

        return $prefix.str_pad($maxNum + 1, 2, '0', STR_PAD_LEFT);
    }

    /**
     * Synchronize Person's Organization name to all associated leads' partner_agency_name.
     */
    protected function syncOrganizationToPersonLeads(Person $person): void
    {
        $person->load('organization');
        $orgName = $person->organization?->name;
        if (! $orgName) {
            return;
        }

        $leadAttr = $this->attributeRepository->findOneWhere([
            'entity_type' => 'leads',
            'code' => 'partner_agency_name',
        ]);

        if (! $leadAttr) {
            return;
        }

        foreach ($person->leads as $lead) {
            $this->attributeValueRepository->save([
                'entity_id' => $lead->id,
                'entity_type' => 'leads',
                'partner_agency_name' => $orgName,
            ], collect([$leadAttr]));
        }
    }
}
