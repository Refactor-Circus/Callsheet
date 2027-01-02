<?php

declare(strict_types=1);

namespace RefactorCircus\Callsheet\Domains\Book\Actions;

use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Contracts\Config\Repository as Config;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\ValidationException;
use RefactorCircus\Callsheet\Domains\Book\Data\BookData;
use RefactorCircus\Callsheet\Domains\Book\Data\DuplicateCandidateData;
use RefactorCircus\Callsheet\Domains\Book\Data\FindDuplicateContactsData;
use RefactorCircus\Callsheet\Domains\Book\Events\DuplicateContactsFindingActionEvent;
use RefactorCircus\Callsheet\Domains\Book\Events\DuplicateContactsFindingFailedActionEvent;
use RefactorCircus\Callsheet\Domains\Book\Events\DuplicateContactsFoundActionEvent;
use RefactorCircus\Callsheet\Domains\Book\Services\DuplicateScoring;
use RefactorCircus\Keystone\Actions\Action;
use Throwable;

final class FindDuplicateContactsAction extends Action
{
    public function __construct(
        private readonly DuplicateScoring $scoring,
        private readonly Config $config,
    ) {}

    /**
     * Pairs of contacts in one book that may be the same, scored at or
     * above `duplicates.threshold`, best first. Never across books.
     *
     * @return list<DuplicateCandidateData>
     */
    protected function handle(?Authenticatable $user, FindDuplicateContactsData $data): array
    {
        DuplicateContactsFindingActionEvent::dispatch($user, $data);

        try {
            $book = match (true) {
                $data->contact !== null => BookData::of($data->contact),
                $data->scope !== null => BookData::scope($data->scope),
                $user instanceof Model => BookData::owner($user),
                default => throw ValidationException::withMessages(['scope_type' => __('callsheet::validation.owner_required')]),
            };

            $contacts = $book->contacts()->with(['addresses', 'contactPoints'])->orderBy('id')->get()->values();
            $configured = $this->config->get('callsheet.duplicates.threshold', 0.6);
            $threshold = is_numeric($configured) ? (float) $configured : 0.6;
            $candidates = [];

            foreach ($contacts as $i => $first) {
                if ($data->contact !== null && ! $first->is($data->contact)) {
                    continue;
                }

                foreach ($contacts as $j => $second) {
                    if ($first->is($second) || ($data->contact === null && $j <= $i)) {
                        continue;
                    }

                    ['score' => $score, 'reasons' => $reasons] = $this->scoring->score($first, $second);

                    if ($score >= $threshold) {
                        $candidates[] = new DuplicateCandidateData($first, $second, $score, $reasons);
                    }
                }
            }

            usort($candidates, static fn (DuplicateCandidateData $a, DuplicateCandidateData $b): int => $b->score <=> $a->score ?: strcmp($a->duplicate->id, $b->duplicate->id));
        } catch (Throwable $exception) {
            DuplicateContactsFindingFailedActionEvent::dispatch($exception, $user, $data);

            throw $exception;
        }

        DuplicateContactsFoundActionEvent::dispatch($user, count($candidates));

        return $candidates;
    }
}
