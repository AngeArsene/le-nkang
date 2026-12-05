<?php

namespace App\ValueObjects;

use Illuminate\Support\Str;
use InvalidArgumentException;

/**
 * Represents a valid UUID assigned to one visitor.
 */
final readonly class VisitorId
{
    /**
     * An instance is always valid: enforce every rule here, never downstream.
     *
     * @throws InvalidArgumentException If the provided value is not a UUID.
     */
    public function __construct(
        /** Valid UUID assigned to the visitor. */
        public readonly string $value,
    )
    {
        if (! Str::isUuid($value)) {
            throw new InvalidArgumentException("Invalid visitor ID [{$value}].");
        }
    }

    /**
     * Return the visitor UUID as a string.
     */
    public function __toString(): string
    {
        return $this->value;
    }

    /**
     * Determine whether this visitor UUID equals another instance.
     */
    public function equals(self $other): bool
    {
        return $this->value === $other->value;
    }
}
