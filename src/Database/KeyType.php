<?php

declare(strict_types=1);

namespace Larawell\Base\Database;

use Illuminate\Support\Str;
use InvalidArgumentException;

/**
 * Type of the primary keys of lara-well tables, configured in `base.database.key_type`.
 */
enum KeyType: string
{
    case Ulid = 'ulid';
    case Uuid = 'uuid';
    case Id = 'id';

    /**
     * @throws InvalidArgumentException when the configured value is not a known key type
     */
    public static function current(): self
    {
        $value = config('base.database.key_type', 'ulid');
        $type = is_string($value) ? self::tryFrom($value) : null;

        return $type ?? throw new InvalidArgumentException(sprintf(
            'Invalid [base.database.key_type] value [%s]. Use one of: %s.',
            is_scalar($value) ? (string) $value : get_debug_type($value),
            implode(', ', array_column(self::cases(), 'value')),
        ));
    }

    /**
     * New key value, or null when the database generates it (auto-increment).
     */
    public function generate(): ?string
    {
        return match ($this) {
            self::Ulid => strtolower((string) Str::ulid()),
            self::Uuid => (string) Str::uuid7(),
            self::Id => null,
        };
    }

    public function isValid(mixed $value): bool
    {
        return match ($this) {
            self::Ulid => is_string($value) && Str::isUlid($value),
            self::Uuid => is_string($value) && Str::isUuid($value),
            self::Id => is_int($value) ? $value > 0 : (is_string($value) && ctype_digit($value) && (int) $value > 0),
        };
    }

    /**
     * Laravel validation rule for a value of this key type.
     */
    public function validationRule(): string
    {
        return match ($this) {
            self::Ulid => 'ulid',
            self::Uuid => 'uuid',
            self::Id => 'integer',
        };
    }
}
