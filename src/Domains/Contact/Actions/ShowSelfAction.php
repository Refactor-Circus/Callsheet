<?php

declare(strict_types=1);

namespace RefactorCircus\Callsheet\Domains\Contact\Actions;

use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\ValidationException;
use RefactorCircus\Callsheet\Domains\Contact\Events\SelfContactShowingActionEvent;
use RefactorCircus\Callsheet\Domains\Contact\Events\SelfContactShowingFailedActionEvent;
use RefactorCircus\Callsheet\Domains\Contact\Events\SelfContactShownActionEvent;
use RefactorCircus\Callsheet\Domains\Contact\Models\ContactModel;
use RefactorCircus\Callsheet\Domains\Contact\Services\SelfCards;
use RefactorCircus\Callsheet\Support\Results;
use RefactorCircus\Keystone\Actions\Action;
use Throwable;

final class ShowSelfAction extends Action
{
    public function __construct(
        private readonly SelfCards $cards,
        private readonly ShowContactAction $show,
    ) {}

    /**
     * The user's own card ("My Card"), made on first use.
     */
    protected function handle(?Authenticatable $user): ContactModel
    {
        SelfContactShowingActionEvent::dispatch($user);

        try {
            $owner = $user instanceof Model ? $user
                : throw ValidationException::withMessages(['owner_type' => __('callsheet::validation.owner_required')]);

            $contact = Results::of($this->show->execute($this->cards->for($owner), $user), ContactModel::class);
        } catch (Throwable $exception) {
            SelfContactShowingFailedActionEvent::dispatch($exception, $user);

            throw $exception;
        }

        SelfContactShownActionEvent::dispatch($user);

        return $contact;
    }
}
