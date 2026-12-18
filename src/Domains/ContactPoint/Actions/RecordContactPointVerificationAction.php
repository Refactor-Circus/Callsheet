<?php

declare(strict_types=1);

namespace RefactorCircus\Callsheet\Domains\ContactPoint\Actions;

use RefactorCircus\Callsheet\Domains\ContactPoint\Data\RecordContactPointVerificationData;
use RefactorCircus\Callsheet\Domains\ContactPoint\Events\ContactPointVerificationRecordedActionEvent;
use RefactorCircus\Callsheet\Domains\ContactPoint\Events\ContactPointVerificationRecordingActionEvent;
use RefactorCircus\Callsheet\Domains\ContactPoint\Models\ContactPointModel;
use RefactorCircus\Callsheet\Support\Tables;
use RefactorCircus\Keystone\Actions\Action;

final class RecordContactPointVerificationAction extends Action
{
    /**
     * Record that a contact point was confirmed to reach its owner, or
     * clear that record (D-013). The only writer of `verified_at` and
     * `verification_source`: never routed, never an MCP tool. Callsheet
     * sends no codes itself; an identity system (or an import) that did
     * calls this.
     */
    protected function handle(ContactPointModel $point, RecordContactPointVerificationData $data): ContactPointModel
    {
        ContactPointVerificationRecordingActionEvent::dispatch($point, $data);

        Tables::db()->transaction(fn (): bool => $point->forceFill([
            'verified_at' => $data->verifiedAt,
            'verification_source' => $data->verifiedAt === null ? null : $data->source,
        ])->save());

        ContactPointVerificationRecordedActionEvent::dispatch($point, $point->contact_id, $point->verification_source);

        return $point;
    }
}
