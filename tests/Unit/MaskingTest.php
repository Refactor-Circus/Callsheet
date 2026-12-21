<?php

declare(strict_types=1);

use RefactorCircus\Callsheet\Domains\ContactPoint\Enums\ContactPointKind;
use RefactorCircus\Callsheet\Domains\ContactPoint\Services\ContactPointMasking;

it('masks emails and phones, and leaves URLs and handles', function (ContactPointKind $kind, ?string $value, ?string $masked): void {
    expect(app(ContactPointMasking::class)->mask($kind, $value))->toBe($masked);
})->with([
    'email' => [ContactPointKind::Email, 'mary@example.com', 'm***@example.com'],
    'US phone' => [ContactPointKind::Phone, '+16502530123', '+1 ••• ••• 0123'],
    'UK phone' => [ContactPointKind::Phone, '+447911123456', '+44 ••• ••• 3456'],
    'url' => [ContactPointKind::Url, 'https://example.com', 'https://example.com'],
    'handle' => [ContactPointKind::Handle, 'ada', 'ada'],
    'invalid phone' => [ContactPointKind::Phone, null, null],
]);
