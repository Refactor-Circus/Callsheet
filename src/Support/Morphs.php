<?php

declare(strict_types=1);

namespace RefactorCircus\Callsheet\Support;

use Illuminate\Contracts\Config\Repository as Config;
use Illuminate\Database\Eloquent\Model;
use RefactorCircus\Callsheet\Exceptions\UnknownMorphException;

/**
 * Turns an owner, scope or holder named in an API or MCP call into a model.
 *
 * Only the models listed in `callsheet.owners` and `callsheet.scopes` can be
 * reached, by their alias (the array key) or their class, so a caller can
 * never make the package load an arbitrary class.
 */
final class Morphs
{
    public function __construct(private readonly Config $config) {}

    /**
     * @return array<string, array<int, string>>
     */
    public static function ownerRules(): array
    {
        return [
            'owner_type' => ['sometimes', 'nullable', 'string', 'max:191', 'required_with:owner_id'],
            'owner_id' => ['sometimes', 'nullable', 'string', 'max:191', 'required_with:owner_type'],
        ];
    }

    /**
     * @return array<string, array<int, string>>
     */
    public static function scopeRules(): array
    {
        return [
            'scope_type' => ['sometimes', 'nullable', 'string', 'max:191', 'required_with:scope_id'],
            'scope_id' => ['sometimes', 'nullable', 'string', 'max:191', 'required_with:scope_type'],
        ];
    }

    /**
     * @return array<string, array<int, string>>
     */
    public static function holderRules(): array
    {
        return [
            'holder_type' => ['sometimes', 'nullable', 'string', 'max:191', 'required_with:holder_id'],
            'holder_id' => ['sometimes', 'nullable', 'string', 'max:191', 'required_with:holder_type'],
        ];
    }

    /**
     * @param  array<array-key, mixed>  $data
     */
    public function ownerFrom(array $data): ?Model
    {
        return $this->pair($data, 'owner', ['owners']);
    }

    /**
     * @param  array<array-key, mixed>  $data
     */
    public function scopeFrom(array $data): ?Model
    {
        return $this->pair($data, 'scope', ['scopes']);
    }

    /**
     * A default's holder: any configured owner or scope.
     *
     * @param  array<array-key, mixed>  $data
     */
    public function holderFrom(array $data): ?Model
    {
        return $this->pair($data, 'holder', ['owners', 'scopes']);
    }

    /**
     * The model of a configured type with that key.
     *
     * @param  list<string>  $groups
     */
    public function find(array $groups, string $type, string $id): Model
    {
        foreach ($groups as $group) {
            $class = $this->lookup($group, $type);

            if ($class !== null) {
                return $class::query()->findOrFail($id);
            }
        }

        throw UnknownMorphException::notAllowed(implode(' or callsheet.', $groups), $type);
    }

    /**
     * The model class an alias or class names in a group, or null.
     *
     * @return class-string<Model>|null
     */
    public function lookup(string $group, string $type): ?string
    {
        $map = $this->config->get('callsheet.'.$group, []);

        if (! is_array($map)) {
            return null;
        }

        foreach ($map as $alias => $class) {
            if (is_string($class) && is_a($class, Model::class, true) && ($alias === $type || $class === $type)) {
                return $class;
            }
        }

        return null;
    }

    /**
     * A model's key as stored in a `*_id` morph column (always a string, so
     * integer and ULID keys mix in one column).
     */
    public static function key(Model $model): string
    {
        $key = $model->getKey();

        return is_int($key) || is_string($key) ? (string) $key : '';
    }

    /**
     * The "type|id" a model is remembered under.
     */
    public static function identity(Model $model): string
    {
        return $model->getMorphClass().'|'.self::key($model);
    }

    /**
     * @param  array<array-key, mixed>  $data
     * @param  list<string>  $groups
     */
    private function pair(array $data, string $prefix, array $groups): ?Model
    {
        $type = $data[$prefix.'_type'] ?? null;
        $id = $data[$prefix.'_id'] ?? null;

        if (! is_string($type) || ! is_scalar($id)) {
            return null;
        }

        return $this->find($groups, $type, (string) $id);
    }
}
