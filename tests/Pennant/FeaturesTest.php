<?php

declare(strict_types=1);

use Laravel\Pennant\Feature;
use RefactorCircus\Callsheet\Domains\Interchange\Actions\ExportContactsAction;
use RefactorCircus\Callsheet\Domains\Interchange\Data\ExportContactsData;
use RefactorCircus\Callsheet\Domains\Interchange\Data\ExportedContactsData;
use RefactorCircus\Callsheet\Domains\Interchange\Exceptions\VCardDisabledException;

it('defines a flag for each of its features', function (): void {
    expect(Feature::defined())->toContain('callsheet.api', 'callsheet.mcp', 'callsheet.history.api', 'callsheet.history.mcp', 'callsheet.cortex', 'callsheet.vcard');
});

it('refuses vCard work while the flag is off, for the one user who has it off', function (): void {
    [$on, $off] = [user(), user()];
    Feature::for($off)->deactivate('callsheet.vcard');

    $this->actingAs($on);
    expect(app(ExportContactsAction::class)->execute($on, ExportContactsData::from([])))->toBeInstanceOf(ExportedContactsData::class);

    $this->actingAs($off);
    app(ExportContactsAction::class)->execute($off, ExportContactsData::from([]));
})->throws(VCardDisabledException::class);

it('lets the flag win over the config switch', function (): void {
    config()->set('callsheet.vcard.enabled', false);
    Feature::for(null)->activate('callsheet.vcard');

    expect(app(ExportContactsAction::class)->execute(user(), ExportContactsData::from([])))->toBeInstanceOf(ExportedContactsData::class);
});
