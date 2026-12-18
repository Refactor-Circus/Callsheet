<?php

declare(strict_types=1);

namespace RefactorCircus\Callsheet\Testing;

use RefactorCircus\Callsheet\Domains\Address\Contracts\AddressVerifier;
use RefactorCircus\Callsheet\Domains\Address\Data\AddressFieldsData;
use RefactorCircus\Callsheet\Domains\Address\Data\AddressVerificationData;
use RefactorCircus\Callsheet\Domains\Address\Enums\VerificationStatus;
use Throwable;

/**
 * An AddressVerifier for tests: answers the scripted results in turn (the
 * last one repeats), or throws a scripted exception, and remembers every
 * address it was asked about.
 *
 *     $fake = FakeAddressVerifier::install()->returns(new AddressVerificationData(...));
 */
final class FakeAddressVerifier implements AddressVerifier
{
    /**
     * @var list<AddressVerificationData|Throwable>
     */
    private array $script = [];

    /**
     * @var list<AddressFieldsData>
     */
    public private(set) array $calls = [];

    public static function install(): self
    {
        $fake = new self;

        app()->instance(AddressVerifier::class, $fake);
        config()->set('callsheet.verification.driver', self::class);

        return $fake;
    }

    public function returns(AddressVerificationData|Throwable ...$results): self
    {
        $this->script = array_values([...$this->script, ...$results]);

        return $this;
    }

    public function verify(AddressFieldsData $address, ?string $locale = null): AddressVerificationData
    {
        $this->calls[] = $address;

        $next = count($this->script) > 1 ? array_shift($this->script) : ($this->script[0] ?? new AddressVerificationData(VerificationStatus::Verified, $this->name()));

        if ($next instanceof Throwable) {
            throw $next;
        }

        return $next;
    }

    public function name(): string
    {
        return 'fake';
    }
}
