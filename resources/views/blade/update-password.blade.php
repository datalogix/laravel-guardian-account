<x-guardian::card
    page="update-password"
    :title="__('Update password')"
    :description="$requiresCurrentPassword ? __('Enter your current password, then choose a new one.') : __('Choose a new password for your account')"
>
    <form wire:submit="submit" class="space-y-4">
        @if ($requiresCurrentPassword)
            <x-guardian::field
                :label="__('Current password')"
                name="current_password"
                type="password"
                autocomplete="current-password"
                autofocus
            />
        @endif

        <x-guardian::field
            :label="__('New password')"
            name="password"
            type="password"
            autocomplete="new-password"
            :autofocus="! $requiresCurrentPassword"
        />

        <x-guardian::field
            :label="__('Confirm new password')"
            name="password_confirmation"
            type="password"
            autocomplete="new-password"
        />

        <x-guardian::button type="submit" full>{{ __('Update password') }}</x-guardian::button>
    </form>
</x-guardian::card>
