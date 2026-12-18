<?php

declare(strict_types=1);

namespace RefactorCircus\Callsheet\Domains\Contact\Resources;

use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\Http\Request;
use Illuminate\JsonSchema\Types\Type;
use RefactorCircus\Callsheet\Domains\Address\Resources\AddressResource;
use RefactorCircus\Callsheet\Domains\Book\Resources\DuplicateCandidateResource;
use RefactorCircus\Callsheet\Domains\Contact\Models\ContactModel;
use RefactorCircus\Callsheet\Domains\ContactPoint\Resources\ContactPointResource;
use RefactorCircus\Keystone\Http\Resources\JsonResource;

/**
 * @mixin ContactModel
 *
 * @property ContactModel $resource
 */
final class ContactResource extends JsonResource
{
    /**
     * @return array<string, Type>
     */
    public static function schema(JsonSchema $schema): array
    {
        return [
            'id' => $schema->string()->required(),
            'kind' => $schema->string()->enum(['person', 'organization'])->required(),
            'display_name' => $schema->string()->description('The name to show: full name, else organization, else label.')->required(),
            'full_name' => $schema->string()->nullable()->required(),
            'honorific_prefix' => $schema->string()->nullable()->required(),
            'given_name' => $schema->string()->nullable()->required(),
            'additional_name' => $schema->string()->nullable()->required(),
            'family_name' => $schema->string()->nullable()->required(),
            'honorific_suffix' => $schema->string()->nullable()->required(),
            'nickname' => $schema->string()->nullable()->required(),
            'organization' => $schema->string()->nullable()->required(),
            'organization_unit' => $schema->string()->nullable()->required(),
            'job_title' => $schema->string()->nullable()->required(),
            'label' => $schema->string()->nullable()->required(),
            'note' => $schema->string()->nullable()->description('Only while callsheet.fields.note is on.'),
            'owner_type' => $schema->string()->required(),
            'owner_id' => $schema->string()->required(),
            'scope_type' => $schema->string()->nullable()->required(),
            'scope_id' => $schema->string()->nullable()->required(),
            'is_self' => $schema->boolean()->description('The owner\'s own card.')->required(),
            'is_shared' => $schema->boolean()->description('Shared with a scope\'s members.')->required(),
            'external_source' => $schema->string()->nullable()->required(),
            'external_id' => $schema->string()->nullable()->required(),
            'addresses' => $schema->array()->items($schema->object(AddressResource::schema($schema)))->description('When loaded; pass address_id to address tools.'),
            'contact_points' => $schema->array()->items($schema->object(ContactPointResource::schema($schema)))->description('When loaded.'),
            'possible_duplicates' => $schema->array()->items($schema->object(DuplicateCandidateResource::schema($schema)))->description('On create, when duplicates.on_create is suggest.'),
            'last_used_at' => $schema->string()->nullable()->required(),
            'created_at' => $schema->string()->nullable()->required(),
            'updated_at' => $schema->string()->nullable()->required(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $contact = $this->resource;

        return [
            'id' => $contact->id,
            'kind' => $contact->kind->value,
            'display_name' => $contact->displayName(),
            'full_name' => $contact->full_name,
            'honorific_prefix' => $contact->honorific_prefix,
            'given_name' => $contact->given_name,
            'additional_name' => $contact->additional_name,
            'family_name' => $contact->family_name,
            'honorific_suffix' => $contact->honorific_suffix,
            'nickname' => $contact->nickname,
            'organization' => $contact->organization,
            'organization_unit' => $contact->organization_unit,
            'job_title' => $contact->job_title,
            'label' => $contact->label,
            'note' => $this->when(config('callsheet.fields.note') === true, $contact->note),
            'owner_type' => $contact->owner_type,
            'owner_id' => $contact->owner_id,
            'scope_type' => $contact->scope_type,
            'scope_id' => $contact->scope_id,
            'is_self' => $contact->isSelf(),
            'is_shared' => $contact->isShared(),
            'external_source' => $contact->external_source,
            'external_id' => $contact->external_id,
            'addresses' => $this->whenLoaded('addresses', fn (): array => AddressResource::collection($contact->addresses)->resolve($request)),
            'contact_points' => $this->whenLoaded('contactPoints', fn (): array => ContactPointResource::collection($contact->contactPoints)->resolve($request)),
            'possible_duplicates' => $this->when($contact->possibleDuplicates !== null, fn (): array => DuplicateCandidateResource::collection($contact->possibleDuplicates ?? [])->resolve($request)),
            'last_used_at' => $contact->last_used_at?->toIso8601String(),
            'created_at' => $contact->created_at?->toIso8601String(),
            'updated_at' => $contact->updated_at?->toIso8601String(),
        ];
    }
}
