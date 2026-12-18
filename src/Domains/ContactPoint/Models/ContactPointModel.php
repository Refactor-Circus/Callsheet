<?php

declare(strict_types=1);

namespace RefactorCircus\Callsheet\Domains\ContactPoint\Models;

use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;
use RefactorCircus\Callsheet\Domains\Contact\Models\ContactModel;
use RefactorCircus\Callsheet\Domains\ContactPoint\Enums\ContactPointKind;
use RefactorCircus\Callsheet\Support\Tables;
use RefactorCircus\Keystone\Models\Concerns\DispatchesModelEvents;

/**
 * A phone, email, URL or handle of one contact, normalised to its standard
 * (E.164, RFC 5321 with an IDNA domain, an http(s) URL, a service handle).
 * `verified_at` and `verification_source` are written only by
 * RecordContactPointVerificationAction.
 *
 * @property string $id
 * @property string $contact_id
 * @property ContactPointKind $kind
 * @property string|null $value
 * @property string|null $raw_value
 * @property string $comparison_key
 * @property bool $is_valid
 * @property string|null $country_code
 * @property string|null $number_type
 * @property string|null $extension
 * @property string|null $service
 * @property list<string>|null $purposes
 * @property string|null $label
 * @property bool $is_primary
 * @property Carbon|null $verified_at
 * @property string|null $verification_source
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read ContactModel $contact
 */
class ContactPointModel extends Model
{
    use DispatchesModelEvents;
    use HasUlids;

    protected $guarded = [];

    protected $attributes = [
        'purposes' => '[]',
        'is_valid' => true,
        'is_primary' => false,
    ];

    public function getTable(): string
    {
        return Tables::name('contact_points');
    }

    public function getConnectionName(): ?string
    {
        return parent::getConnectionName() ?? Tables::connection();
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'kind' => ContactPointKind::class,
            'purposes' => 'array',
            'is_valid' => 'boolean',
            'is_primary' => 'boolean',
            'verified_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<ContactModel, $this>
     */
    public function contact(): BelongsTo
    {
        return $this->belongsTo(ContactModel::class, 'contact_id');
    }

    /**
     * @return list<string>
     */
    public function purposeList(): array
    {
        $purposes = $this->purposes;

        return array_values(array_filter(is_array($purposes) ? $purposes : [], is_string(...)));
    }
}
