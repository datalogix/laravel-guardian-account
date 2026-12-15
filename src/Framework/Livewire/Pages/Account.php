<?php

namespace Datalogix\GuardianAccount\Framework\Livewire\Pages;

use Datalogix\Guardian\Framework\Livewire\Pages\Page;
use Datalogix\Guardian\Guardian;

class Account extends Page
{
    protected function getViewData(): array
    {
        return [
            'links' => Guardian::getAuthenticatedPages(),
        ];
    }
}
