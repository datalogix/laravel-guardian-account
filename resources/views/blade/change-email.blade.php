<x-guardian::card
    page="change-email"
    :title="__('Change e-mail')"
    :description="__('We will send a link to the new address. Your e-mail changes once you open it.')"
>
    @if ($currentEmail)
        <p class="text-sm text-zinc-600 dark:text-zinc-400">
            {{ __('Current e-mail: :email', ['email' => $currentEmail]) }}
        </p>
    @endif

    <form wire:submit="submit" class="space-y-4">
        <x-guardian::field :label="__('New e-mail')" name="email" type="email" autocomplete="email" autofocus />

        <x-guardian::button type="submit" full>{{ __('Send link') }}</x-guardian::button>
    </form>
</x-guardian::card>
