<?php

namespace Webkul\Attribute\Traits;

use Illuminate\Database\Eloquent\MassAssignmentException;
use Illuminate\Support\Facades\Schema;
use Webkul\Attribute\Models\AttributeValueProxy;
use Webkul\Attribute\Repositories\AttributeRepository;

trait CustomAttribute
{
    /**
     * @var array
     */
    public static $attributeTypeFields = [
        'text' => 'text_value',
        'textarea' => 'text_value',
        'price' => 'float_value',
        'boolean' => 'boolean_value',
        'select' => 'integer_value',
        'multiselect' => 'text_value',
        'checkbox' => 'text_value',
        'email' => 'json_value',
        'address' => 'json_value',
        'phone' => 'json_value',
        'lookup' => 'integer_value',
        'datetime' => 'datetime_value',
        'date' => 'date_value',
        'file' => 'text_value',
        'image' => 'text_value',
    ];

    /**
     * Get the attribute values that owns the entity.
     */
    public function attribute_values()
    {
        return $this->morphMany(AttributeValueProxy::modelClass(), 'entity');
    }

    /**
     * Cache for entity physical table columns to avoid repeated schema queries.
     */
    protected static array $tablePhysicalColumns = [];

    /**
     * Get an attribute from the model.
     *
     * @param  string  $key
     * @return mixed
     */
    public function getAttribute($key)
    {
        if (array_key_exists($key, $this->relations)) {
            return parent::getAttribute($key);
        }

        if (! method_exists(static::class, $key) && ! array_key_exists($key, $this->attributes)) {
            if (isset($this->id)) {
                $attribute = app(AttributeRepository::class)->getAttributeByCode($key, $this->getTable())
                    ?: app(AttributeRepository::class)->getAttributeByCode($key);

                if ($attribute) {
                    $this->attributes[$key] = $this->getCustomAttributeValue($attribute);
                    $this->syncOriginalAttribute($key);

                    return $this->getAttributeValue($key);
                }
            }
        }

        return parent::getAttribute($key);
    }

    /**
     * Get the attributes that have been changed since last sync for update.
     * Exclude custom EAV attributes that do not belong to the physical table columns.
     */
    protected function getDirtyForUpdate()
    {
        $dirty = parent::getDirtyForUpdate();

        $table = $this->getTable();
        if (! isset(static::$tablePhysicalColumns[$table])) {
            static::$tablePhysicalColumns[$table] = Schema::getColumnListing($table);
        }

        return array_intersect_key($dirty, array_flip(static::$tablePhysicalColumns[$table]));
    }

    /**
     * @return array
     */
    public function attributesToArray()
    {
        $attributes = parent::attributesToArray();

        $hiddenAttributes = $this->getHidden();

        if (isset($this->id)) {
            $customAttributes = $this->getCustomAttributes();

            foreach ($customAttributes as $attribute) {
                if (in_array($attribute->code, $hiddenAttributes) && isset($this->attributes[$attribute->code])) {
                    continue;
                }

                $attributes[$attribute->code] = $this->getCustomAttributeValue($attribute);
            }
        }

        return $attributes;
    }

    /**
     * Check in loaded family attributes.
     *
     * @return object
     */
    public function getCustomAttributes()
    {
        static $attributes = [];

        $table = $this->getTable();

        if (isset($attributes[$table])) {
            return $attributes[$table];
        }

        return $attributes[$table] = app(AttributeRepository::class)->where('entity_type', $table)->get();
    }

    /**
     * Get an product attribute value.
     *
     * @return mixed
     */
    public function getCustomAttributeValue($attribute)
    {
        if (! $attribute) {
            return;
        }

        $attributeValue = $this->attribute_values->where('attribute_id', $attribute->id)->first();

        return $attributeValue[self::$attributeTypeFields[$attribute->type]] ?? null;
    }

    /**
     * Create a new instance of the given model.
     *
     * @param  array  $attributes
     * @return Collection
     */
    public function getLookUpAttributes($attributes)
    {
        $attributes = app(AttributeRepository::class)->scopeQuery(function ($query) use ($attributes) {
            return $query->distinct()
                ->where('type', 'lookup')
                ->where('entity_type', request('entity_type'))
                ->whereIn('code', array_keys($attributes, '', false));
        })->get();

        return $attributes;
    }

    /**
     * Create a new instance of the given model.
     *
     * @param  array  $attributes
     * @param  bool  $exists
     * @return static
     */
    public function newInstance($attributes = [], $exists = false)
    {
        // $attributes = $this->getLookUpAttributes($attributes);

        // Play with data here

        return parent::newInstance($attributes, $exists);
    }

    /**
     * Fill the model with an array of attributes.
     *
     * @return $this
     *
     * @throws MassAssignmentException
     */
    public function fill(array $attributes)
    {
        // Play with data here

        return parent::fill($attributes);
    }

    // Delete model's attribute values
    public static function boot()
    {
        parent::boot();

        static::deleting(function ($entity) {
            $entity->attribute_values()->delete();
        });
    }
}
