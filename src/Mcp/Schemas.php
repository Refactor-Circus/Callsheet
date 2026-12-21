<?php

declare(strict_types=1);

namespace RefactorCircus\Callsheet\Mcp;

use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\JsonSchema\Types\Type;

/**
 * Input schema pieces several tools share.
 */
final class Schemas
{
    /**
     * @return array<string, Type>
     */
    public static function contactFields(JsonSchema $schema): array
    {
        $fields = ['kind' => $schema->string()->enum(['person', 'organization'])->description('Defaults to person.')];

        foreach (['full_name', 'honorific_prefix', 'given_name', 'additional_name', 'family_name', 'honorific_suffix', 'nickname', 'organization', 'organization_unit', 'job_title', 'label'] as $field) {
            $fields[$field] = $schema->string();
        }

        $fields['note'] = $schema->string()->description('Only while callsheet.fields.note is on.');

        return $fields;
    }

    /**
     * The generic address fields. Which are required, and what they hold,
     * depends on the country: call show-country first for a non-US country.
     *
     * @return array<string, Type>
     */
    public static function addressFields(JsonSchema $schema, bool $create): array
    {
        $country = $schema->string()->description('ISO 3166-1 alpha-2, such as US, GB or JP.');

        return [
            'country_code' => $create ? $country->required() : $country,
            'address_line1' => $schema->string()->description('Street and number.'),
            'address_line2' => $schema->string(),
            'address_line3' => $schema->string(),
            'locality' => $schema->string()->description('City or town.'),
            'dependent_locality' => $schema->string()->description('District or neighbourhood, where the country uses one.'),
            'administrative_area' => $schema->string()->description('State, province or prefecture: a subdivision code or name from show-country.'),
            'postal_code' => $schema->string(),
            'sorting_code' => $schema->string()->description('CEDEX and similar, where the country uses one.'),
            'organization' => $schema->string(),
            'recipient' => $schema->string(),
            'locale' => $schema->string()->description('The script the address is written in, such as ja or ja-Latn.'),
            'is_residential' => $schema->boolean(),
            'purposes' => $schema->array()->items($schema->string())->description('From callsheet.purposes.addresses, such as shipping or billing.'),
            'label' => $schema->string(),
        ];
    }

    /**
     * @return array<string, Type>
     */
    public static function contactPointFields(JsonSchema $schema, bool $create): array
    {
        $kind = $schema->string()->enum(['phone', 'email', 'url', 'handle']);
        $value = $schema->string()->description('A phone in any common format (add country when it has no +code), an email, a URL or a handle.');

        return [
            ...($create ? ['kind' => $kind->required(), 'value' => $value->required()] : ['value' => $value]),
            'country' => $schema->string()->description('ISO 3166-1 alpha-2 region for a phone written without its +code.'),
            'extension' => $schema->string(),
            'service' => $schema->string()->description('For a handle: the service, such as skype or slack.'),
            'purposes' => $schema->array()->items($schema->string())->description('From callsheet.purposes.contact_points, such as work or mobile.'),
            'label' => $schema->string(),
            'primary' => $schema->boolean()->description('Make it the primary point of its kind and purpose.'),
        ];
    }

    /**
     * @return array<string, Type>
     */
    public static function scope(JsonSchema $schema): array
    {
        return [
            'scope_type' => $schema->string()->description('A scope alias from callsheet.scopes, to share with its members. Requires scope_id.'),
            'scope_id' => $schema->string(),
        ];
    }

    /**
     * @return array<string, Type>
     */
    public static function holder(JsonSchema $schema): array
    {
        return [
            'holder_type' => $schema->string()->description('Whose defaults: an owner or scope alias. Defaults to you. Requires holder_id.'),
            'holder_id' => $schema->string(),
        ];
    }

    /**
     * @return array<string, Type>
     */
    public static function ids(JsonSchema $schema): array
    {
        return ['ids' => $schema->array()->items($schema->string())->description('Up to callsheet.lookup.max_ids ids; one row comes back per id, in order.')->required()];
    }
}
