<x-guardian::card page="undo-email-change" :title="__('Undo the e-mail change')">
    @if ($state === 'valid')
        <form wire:submit="submit" class="space-y-4">
            <p class="text-sm text-zinc-600 dark:text-zinc-400">
                {{ __('The e-mail of your account was changed to :email.', ['email' => $currentEmail ?? '']) }} {{ __('If it wasn\'t you, undo it: your account gets :previous back, and every session is logged out.', ['previous' => $previousEmail ?? '']) }}
            </p>

            <x-guardian::button type="submit" variant="danger" full>{{ __('Undo the change') }}</x-guardian::button>
        </form>
    @elseif ($state === 'expired')
        <x-guardian::alert variant="error">{{ __('This link expired. Contact us to get your account back.') }}</x-guardian::alert>
    @else
        <x-guardian::alert variant="error">
            {{ __('This link no longer undoes the change: the e-mail was changed again, or the change was already undone.') }}
        </x-guardian::alert>
    @endif

    @if ($loginUrl = guardian()->getLoginUrl())
        <x-slot:footer>
            <x-guardian::link :href="$loginUrl">{{ __('Log in') }}</x-guardian::link>
        </x-slot:footer>
    @endif
</x-guardian::card>
