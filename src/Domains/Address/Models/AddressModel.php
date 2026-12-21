<?php

declare(strict_types=1);

namespace RefactorCircus\Callsheet\Domains\Address\Models;

use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;
use RefactorCircus\Callsheet\Domains\Address\Data\AddressFieldsData;
use RefactorCircus\Callsheet\Domains\Address\Enums\GeocodeGranularity;
use RefactorCircus\Callsheet\Domains\Address\Enums\VerificationStatus;
use RefactorCircus\Callsheet\Domains\Address\Services\AddressFingerprint;
use RefactorCircus\Callsheet\Domains\Contact\Models\ContactModel;
use RefactorCircus\Callsheet\Support\Tables;
use RefactorCircus\Keystone\Models\Concerns\DispatchesModelEvents;

/**
 * One postal address of one contact, edited in place. Its fingerprint over
 * the postal fields keeps it unique per contact and finds duplicates; it is
 * never shared with another contact or book.
 *
 * @property string $id
 * @property string $contact_id
 * @property string $country_code
 * @property string|null $administrative_area
 * @property string|null $locality
 * @property string|null $dependent_locality
 * @property string|null $postal_code
 * @property string|null $sorting_code
 * @property string|null $address_line1
 * @property string|null $address_line2
 * @property string|null $address_line3
 * @property string|null $organization
 * @property string|null $recipient
 * @property bool|null $is_residential
 * @property string|null $locale
 * @property list<string>|null $purposes
 * @property string|null $label
 * @property string $fingerprint
 * @property list<array{code: string, field: string|null}>|null $validation_issues
 * @property VerificationStatus|null $verification_status
 * @property string|null $verification_provider
 * @property string|null $verification_reference
 * @property array<string, string|null>|null $verification_suggestion
 * @property Carbon|null $verified_at
 * @property Carbon|null $verification_retain_until
 * @property string|null $latitude
 * @property string|null $longitude
 * @property GeocodeGranularity|null $geocode_granularity
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read ContactModel $contact
 */
class AddressModel extends Model
{
    use DispatchesModelEvents;
    use HasUlids;

    /**
     * The columns verification and geocoding write, cleared when a postal
     * field changes.
     *
     * @var list<string>
     */
    public const array VERIFICATION_COLUMNS = [
        'verification_status', 'verification_provider', 'verification_reference', 'verification_suggestion',
        'verified_at', 'verification_retain_until', 'latitude', 'longitude', 'geocode_granularity', 'validation_issues',
    ];

    /**
     * The purposes this address is the viewer's default for, filled by the
     * read actions for AddressResource; never stored.
     *
     * @var list<string>|null
     */
    public ?array $defaultFor = null;

    protected $guarded = [];

    protected $attributes = [
        'purposes' => '[]',
    ];

    protected static function booted(): void
    {
        static::saving(static function (AddressModel $address): void {
            $address->country_code = strtoupper($address->country_code);
            $address->fingerprint = AddressFingerprint::of($address->fields());
        });
    }

    public function getTable(): string
    {
        return Tables::name('addresses');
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
            'purposes' => 'array',
            'is_residential' => 'boolean',
            'validation_issues' => 'array',
            'verification_status' => VerificationStatus::class,
            'verification_suggestion' => 'array',
            'verified_at' => 'datetime',
            'verification_retain_until' => 'datetime',
            'latitude' => 'decimal:7',
            'longitude' => 'decimal:7',
            'geocode_granularity' => GeocodeGranularity::class,
        ];
    }

    /**
     * @return BelongsTo<ContactModel, $this>
     */
    public function contact(): BelongsTo
    {
        return $this->belongsTo(ContactModel::class, 'contact_id');
    }

    public function fields(): AddressFieldsData
    {
        return AddressFieldsData::fromColumns($this->getAttributes());
    }

    /**
     * @return list<string>
     */
    public function purposeList(): array
    {
        $purposes = $this->purposes;

        return array_values(array_filter(is_array($purposes) ? $purposes : [], is_string(...)));
    }

    /**
     * Whether the address may stand for the purpose: it carries it, or it
     * carries none (a general address).
     */
    public function servesPurpose(string $purpose): bool
    {
        $purposes = $this->purposeList();

        return $purposes === [] || in_array($purpose, $purposes, true);
    }
}
