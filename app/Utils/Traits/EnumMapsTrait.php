<?php

declare(strict_types=1);

namespace App\Utils\Traits;

/**
 * Trait for PHP 8.1+ Enum classes
 * Provides helper methods for working with enum cases
 * 
 * @template T of \UnitEnum
 */
trait EnumMapsTrait
{
    /**
     * Get all enum cases using reflection to avoid linter errors
     * @return array<\UnitEnum>
     */
    private static function getCases(): array
    {
        $reflection = new \ReflectionEnum(static::class);
        return $reflection->getCases();
    }

    /**
     * Get all enum values
     * @return array<int|string>
     */
    public static function values(): array
    {
        $values = [];
        foreach (self::getCases() as $case) {
            $values[] = $case->getValue();
        }
        return $values;
    }

    /**
     * Get all enum names
     * @return array<string>
     */
    public static function names(): array
    {
        $names = [];
        foreach (self::getCases() as $case) {
            $names[] = $case->getName();
        }
        return $names;
    }

    /**
     * Get associative array [value => name]
     * @return array<int|string, string>
     */
    public static function toArray(): array
    {
        $result = [];
        foreach (self::getCases() as $case) {
            $enumCase = $case->getValue();
            $result[$enumCase->value] = $enumCase->name;
        }
        return $result;
    }

    /**
     * Get array for UI select elements [value => label]
     * @return array<int|string, string>
     */
    public static function toSelectArray(): array
    {
        $result = [];
        foreach (self::getCases() as $case) {
            $enumCase = $case->getValue();
            $label = method_exists($enumCase, 'label') ? $enumCase->label() : $enumCase->name;
            $result[$enumCase->value] = $label;
        }
        return $result;
    }

    /**
     * Get human-readable label for enum case
     * Override this method in your enum to provide custom labels
     * @return string
     */
    public function label(): string
    {
        return match ($this) {
            default => $this->name
        };
    }
}
