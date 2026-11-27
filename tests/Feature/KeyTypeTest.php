<?php

declare(strict_types=1);

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Larawell\Base\Database\Concerns\HasKey;
use Larawell\Base\Database\Keys;
use Larawell\Base\Database\KeyType;

class KeyedParent extends Model
{
    use HasKey;

    protected $table = 'key_parents';

    protected $guarded = [];

    public $timestamps = false;
}

function buildKeyTables(): void
{
    Schema::dropIfExists('key_children');
    Schema::dropIfExists('key_parents');
    Schema::create('key_parents', function (Blueprint $table): void {
        Keys::primary($table);
        $table->string('name')->nullable();
    });
    Schema::create('key_children', function (Blueprint $table): void {
        Keys::primary($table);
        Keys::foreign($table, 'parent_id')->constrained('key_parents');
        Keys::column($table, 'owner_id')->nullable()->index();
        Keys::morphs($table, 'subject');
        Keys::nullableMorphs($table, 'target');
    });
}

function columnType(string $table, string $column): string
{
    return collect(Schema::getColumns($table))->firstWhere('name', $column)['type_name'];
}

it('creates columns of the configured type', function (string $type, array $expected): void {
    config()->set('base.database.key_type', $type);
    buildKeyTables();

    foreach ($expected as $column => $name) {
        [$table, $col] = explode('.', $column);
        expect(columnType($table, $col))->toBe($name);
    }
})->with([
    'ulid' => ['ulid', ['key_parents.id' => 'varchar', 'key_children.parent_id' => 'varchar', 'key_children.owner_id' => 'varchar', 'key_children.subject_id' => 'varchar', 'key_children.target_id' => 'varchar']],
    'uuid' => ['uuid', ['key_parents.id' => 'varchar', 'key_children.parent_id' => 'varchar', 'key_children.owner_id' => 'varchar', 'key_children.subject_id' => 'varchar', 'key_children.target_id' => 'varchar']],
    'id' => ['id', ['key_parents.id' => 'integer', 'key_children.parent_id' => 'integer', 'key_children.owner_id' => 'integer', 'key_children.subject_id' => 'integer', 'key_children.target_id' => 'integer']],
]);

it('gives a model the right key', function (string $type, callable $check): void {
    config()->set('base.database.key_type', $type);
    buildKeyTables();

    $first = KeyedParent::query()->create(['name' => 'a']);
    $second = KeyedParent::query()->create(['name' => 'b']);

    $check($first, $second);
})->with([
    'ulid' => ['ulid', function (Model $a): void {
        expect($a->getKey())->toBeString()->toHaveLength(26)->and(strtolower($a->getKey()))->toBe($a->getKey())
            ->and($a->getIncrementing())->toBeFalse()->and($a->getKeyType())->toBe('string');
    }],
    'uuid' => ['uuid', function (Model $a): void {
        expect(Str::isUuid($a->getKey()))->toBeTrue()->and($a->getIncrementing())->toBeFalse();
    }],
    'id' => ['id', function (Model $a, Model $b): void {
        expect($a->getKey())->toBe(1)->and($b->getKey())->toBe(2)
            ->and($a->uniqueIds())->toBe([])->and($a->getIncrementing())->toBeTrue()->and($a->getKeyType())->toBe('int');
    }],
]);

it('validates keys by type', function (): void {
    expect(KeyType::Ulid->isValid('01k9z0q2x3y4z5a6b7c8d9e0f1'))->toBeTrue()
        ->and(KeyType::Ulid->isValid('nope'))->toBeFalse()
        ->and(KeyType::Uuid->isValid((string) Str::uuid()))->toBeTrue()
        ->and(KeyType::Uuid->isValid('01k9z0q2x3y4z5a6b7c8d9e0f1'))->toBeFalse()
        ->and(KeyType::Id->isValid(5))->toBeTrue()
        ->and(KeyType::Id->isValid('5'))->toBeTrue()
        ->and(KeyType::Id->isValid('x'))->toBeFalse()
        ->and(KeyType::Id->isValid(0))->toBeFalse()
        ->and(KeyType::Ulid->validationRule())->toBe('ulid')
        ->and(KeyType::Uuid->validationRule())->toBe('uuid')
        ->and(KeyType::Id->validationRule())->toBe('integer')
        ->and(KeyType::Id->generate())->toBeNull();
});

it('defaults to ulid and rejects an invalid config value', function (): void {
    expect(KeyType::current())->toBe(KeyType::Ulid);

    config()->set('base.database.key_type', 'snowflake');
    KeyType::current();
})->throws(InvalidArgumentException::class, 'snowflake');
