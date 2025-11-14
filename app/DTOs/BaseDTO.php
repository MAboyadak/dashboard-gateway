<?php

namespace App\DTOs;

use Illuminate\Contracts\Support\Arrayable;
use JsonSerializable;
use App\Helpers\Helpers;

abstract class BaseDTO implements Arrayable, JsonSerializable
{
    /**
     * Create DTO from array
     */
    public static function fromArray(array $data): static
    {
        return new static(...$data);
    }

    /**
     * Convert to array
     */
    public function toArray(): array
    {
        return get_object_vars($this);
    }

    /**
     * Convert to array with snake_case keys
     */
    public function toSnakeCaseArray(): array
    {
        $dtoArray = $this->toArray();
        return Helpers::toSnakeCaseArray($dtoArray);
    }

    /**
     * Convert to JSON
     */
    public function toJson($options = 0): string
    {
        return json_encode($this->jsonSerialize(), $options);
    }

    /**
     * JSON serialize
     */
    public function jsonSerialize(): array
    {
        return $this->toArray();
    }

    /**
     * Get only specified fields
     */
    public function only(array $fields): array
    {
        return array_intersect_key($this->toArray(), array_flip($fields));
    }

    /**
     * Get all except specified fields
     */
    public function except(array $fields): array
    {
        return array_diff_key($this->toArray(), array_flip($fields));
    }

    /**
     * Check if field exists
     */
    public function has(string $field): bool
    {
        return property_exists($this, $field);
    }

    /**
     * Get field value
     */
    public function get(string $field, mixed $default = null): mixed
    {
        return $this->has($field) ? $this->{$field} : $default;
    }
} 