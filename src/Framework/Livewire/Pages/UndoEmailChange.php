<?php

namespace Datalogix\GuardianAccount\Framework\Livewire\Pages;

use Datalogix\Guardian\Framework\Livewire\Pages\Page;
use Datalogix\GuardianAccount\AccountPlugin;
use Datalogix\GuardianAccount\Actions\UndoEmailChange as UndoEmailChangeAction;
use Datalogix\GuardianAccount\Exceptions\ChangeEmailException;
use Datalogix\GuardianAccount\Support\Auth\EmailChangeUndo;
use Illuminate\Http\Request;
use Livewire\Attributes\Locked;

class UndoEmailChange extends Page
{
    #[Locked]
    public string $userId = '';

    #[Locked]
    public string $to = '';

    #[Locked]
    public string $from = '';

    #[Locked]
    public int $expires = 0;

    #[Locked]
    public string $state = 'invalid';

    #[Locked]
    public ?string $previousEmail = null;

    #[Locked]
    public ?string $currentEmail = null;

    /**
     * The signed link is checked on opening; undoing then checks the e-mail is still the one it was made for.
     */
    public function mount(): void
    {
        $undo = app(EmailChangeUndo::class);
        // The link as it was opened: its signature covers the URL of the page and the query.
        $link = Request::create(AccountPlugin::get()->getUndoEmailChangeFeature()->getUrl().'?'.http_build_query(request()->query()));
        [$this->state, , $previous, $current] = $undo->linkState($link);

        $this->userId = (string) request()->query('user');
        $this->to = (string) request()->query('to');
        $this->from = (string) request()->query('from');
        $this->expires = (int) request()->query('expires');
        $this->previousEmail = $previous;
        $this->currentEmail = $undo->mask($current);
    }

    /**
     * @return mixed
     */
    public function submit()
    {
        if ($this->state !== 'valid' || ($this->expires > 0 && now()->getTimestamp() > $this->expires)) {
            $this->state = $this->state === 'valid' ? 'expired' : $this->state;

            return null;
        }

        try {
            app(UndoEmailChangeAction::class)($this->userId, $this->to, $this->from);
        } catch (ChangeEmailException $exception) {
            $this->flashFailure($exception);
            $this->state = 'invalid';

            return null;
        }

        return AccountPlugin::get()->getUndoEmailChangeFeature()->makeResponse();
    }
}
