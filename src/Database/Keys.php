<?php

declare(strict_types=1);

namespace Larawell\Base\Database;

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Schema\ColumnDefinition;
use Illuminate\Database\Schema\ForeignIdColumnDefinition;

/**
 * Migration helpers that create key columns of the configured type (`base.database.key_type`).
 */
final class Keys
{
    /**
     * Primary key column.
     */
    public static function primary(Blueprint $table, string $column = 'id'): ColumnDefinition
    {
        return match (KeyType::current()) {
            KeyType::Ulid => $table->ulid($column)->primary(),
            KeyType::Uuid => $table->uuid($column)->primary(),
            KeyType::Id => $table->id($column),
        };
    }

    /**
     * Foreign key column; call `->constrained()` on the result to add the constraint.
     */
    public static function foreign(Blueprint $table, string $column): ForeignIdColumnDefinition
    {
        return match (KeyType::current()) {
            KeyType::Ulid => $table->foreignUlid($column),
            KeyType::Uuid => $table->foreignUuid($column),
            KeyType::Id => $table->foreignId($column),
        };
    }

    /**
     * Plain column of the key type without a constraint.
     */
    public static function column(Blueprint $table, string $column): ColumnDefinition
    {
        return match (KeyType::current()) {
            KeyType::Ulid => $table->ulid($column),
            KeyType::Uuid => $table->uuid($column),
            KeyType::Id => $table->unsignedBigInteger($column),
        };
    }

    public static function morphs(Blueprint $table, string $name): void
    {
        match (KeyType::current()) {
            KeyType::Ulid => $table->ulidMorphs($name),
            KeyType::Uuid => $table->uuidMorphs($name),
            KeyType::Id => $table->numericMorphs($name),
        };
    }

    public static function nullableMorphs(Blueprint $table, string $name): void
    {
        match (KeyType::current()) {
            KeyType::Ulid => $table->nullableUlidMorphs($name),
            KeyType::Uuid => $table->nullableUuidMorphs($name),
            KeyType::Id => $table->nullableNumericMorphs($name),
        };
    }
}
