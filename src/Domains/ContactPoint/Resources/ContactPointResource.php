<?php

declare(strict_types=1);

namespace RefactorCircus\Callsheet\Domains\ContactPoint\Resources;

use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\Http\Request;
use Illuminate\JsonSchema\Types\Type;
use RefactorCircus\Callsheet\Domains\ContactPoint\Contracts\PhoneNumbers;
use RefactorCircus\Callsheet\Domains\ContactPoint\Enums\ContactPointKind;
use RefactorCircus\Callsheet\Domains\ContactPoint\Enums\PhoneFormat;
use RefactorCircus\Callsheet\Domains\ContactPoint\Models\ContactPointModel;
use RefactorCircus\Callsheet\Domains\ContactPoint\Services\ContactPointMasking;
use RefactorCircus\Callsheet\Support\Access;
use RefactorCircus\Keystone\Http\Resources\JsonResource;

/**
 * A contact point, its value masked (`m***@example.com`,
 * `+1 ••• ••• 0123`) unless the actor may update the contact.
 *
 * @mixin ContactPointModel
 *
 * @property ContactPointModel $resource
 */
final class ContactPointResource extends JsonResource
{
    /**
     * @return array<string, Type>
     */
    public static function schema(JsonSchema $schema): array
    {
        return [
            'id' => $schema->string()->required(),
            'contact_id' => $schema->string()->required(),
            'kind' => $schema->string()->enum(['phone', 'email', 'url', 'handle'])->required(),
            'value' => $schema->string()->nullable()->description('E.164 for phones; masked unless you may update the contact.')->required(),
            'display' => $schema->string()->nullable()->description('Phones formatted for reading: national in their own country, else international.')->required(),
            'masked' => $schema->boolean()->required(),
            'country_code' => $schema->string()->nullable()->required(),
            'number_type' => $schema->string()->nullable()->required(),
            'sms_capable' => $schema->boolean()->required(),
            'extension' => $schema->string()->nullable()->required(),
            'service' => $schema->string()->nullable()->required(),
            'purposes' => $schema->array()->items($schema->string())->required(),
            'label' => $schema->string()->nullable()->required(),
            'is_primary' => $schema->boolean()->required(),
            'is_valid' => $schema->boolean()->description('False for a value kept raw by a lenient import.')->required(),
            'verification' => $schema->object([
                'verified_at' => $schema->string()->nullable()->required(),
                'source' => $schema->string()->nullable()->required(),
            ])->required(),
            'created_at' => $schema->string()->nullable()->required(),
            'updated_at' => $schema->string()->nullable()->required(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $point = $this->resource;
        $user = $request->user();
        $visible = Access::can($user instanceof Authenticatable ? $user : null, 'update', $point->contact);
        $value = $point->is_valid ? $point->value : $point->raw_value;

        return [
            'id' => $point->id,
            'contact_id' => $point->contact_id,
            'kind' => $point->kind->value,
            'value' => $visible ? $value : app(ContactPointMasking::class)->mask($point->kind, $value),
            'display' => $visible ? $this->display($point) : null,
            'masked' => ! $visible,
            'country_code' => $point->country_code,
            'number_type' => $point->number_type,
            'sms_capable' => in_array($point->number_type, ['mobile', 'fixed_line_or_mobile'], true),
            'extension' => $point->extension,
            'service' => $point->service,
            'purposes' => $point->purposeList(),
            'label' => $point->label,
            'is_primary' => $point->is_primary,
            'is_valid' => $point->is_valid,
            'verification' => ['verified_at' => $point->verified_at?->toIso8601String(), 'source' => $point->verification_source],
            'created_at' => $point->created_at?->toIso8601String(),
            'updated_at' => $point->updated_at?->toIso8601String(),
        ];
    }

    private function display(ContactPointModel $point): ?string
    {
        if ($point->kind !== ContactPointKind::Phone || ! $point->is_valid || $point->value === null) {
            return $point->is_valid ? $point->value : $point->raw_value;
        }

        $display = app(PhoneNumbers::class)->format($point->value, PhoneFormat::International);

        return $point->extension === null ? $display : $display.' ext. '.$point->extension;
    }
}
