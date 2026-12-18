<?php

declare(strict_types=1);

namespace RefactorCircus\Callsheet\Domains\Address\Services;

use Illuminate\Contracts\Config\Repository as Config;
use Illuminate\Contracts\Container\Container;
use Psr\Log\LoggerInterface;
use RefactorCircus\Callsheet\Domains\Address\Contracts\AddressVerifier;
use RefactorCircus\Callsheet\Domains\Address\Data\AddressVerificationData;
use RefactorCircus\Callsheet\Domains\Address\Enums\VerificationMode;
use RefactorCircus\Callsheet\Domains\Address\Enums\VerificationStatus;
use RefactorCircus\Callsheet\Domains\Address\Models\AddressModel;
use Throwable;

/**
 * Calls the configured verifier without ever failing the caller (D-014): a
 * driver exception becomes `verification_status: error` and a logged
 * warning. Drivers honour `verification.timeout_seconds` in their own HTTP
 * clients; Callsheet cannot cut a running call short.
 */
final class AddressVerification
{
    public function __construct(
        private readonly Container $container,
        private readonly Config $config,
        private readonly LoggerInterface $log,
    ) {}

    /**
     * Whether a driver is configured.
     */
    public function enabled(): bool
    {
        $driver = $this->config->get('callsheet.verification.driver');

        return is_string($driver) && $driver !== '';
    }

    public function mode(): VerificationMode
    {
        $mode = $this->config->get('callsheet.verification.mode');

        return $this->enabled() && is_string($mode) ? (VerificationMode::tryFrom($mode) ?? VerificationMode::Off) : VerificationMode::Off;
    }

    public function verify(AddressModel $address): AddressVerificationData
    {
        $verifier = $this->container->make(AddressVerifier::class);

        try {
            return $verifier->verify($address->fields(), $address->locale);
        } catch (Throwable $exception) {
            $this->log->warning('Callsheet address verification failed.', [
                'address_id' => $address->id,
                'provider' => $verifier->name(),
                'exception' => $exception::class,
                'message' => $exception->getMessage(),
            ]);

            return new AddressVerificationData(VerificationStatus::Error, $verifier->name());
        }
    }

    /**
     * The columns a verification result writes. The user's own fields are
     * never changed here; a corrected form waits in `verification_suggestion`.
     *
     * @return array<string, mixed>
     */
    public function columns(AddressVerificationData $result): array
    {
        $columns = [
            'verification_status' => $result->status,
            'verification_provider' => $result->provider,
            'verification_reference' => $result->reference,
            'verification_suggestion' => $result->suggestion === null ? null : array_filter(
                $result->suggestion->columns(),
                static fn (?string $value, string $key): bool => $value !== null && $key !== 'locale',
                ARRAY_FILTER_USE_BOTH,
            ),
            'verified_at' => $result->status->isVerified() ? now() : null,
            'verification_retain_until' => $result->retainUntil,
            'latitude' => $result->latitude,
            'longitude' => $result->longitude,
            'geocode_granularity' => $result->granularity,
        ];

        // The verifier's residential indicator, when it gives one, for
        // carrier surcharges; otherwise the user's answer stands.
        if ($result->isResidential !== null) {
            $columns['is_residential'] = $result->isResidential;
        }

        return $columns;
    }

    /**
     * The verification columns emptied, for when a postal field changes.
     *
     * @return array<string, null>
     */
    public static function cleared(): array
    {
        return array_fill_keys(AddressModel::VERIFICATION_COLUMNS, null);
    }
}
