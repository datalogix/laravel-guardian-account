<div class="space-y-6">
    <x-guardian::slot place="update-password.top" />

    <tk:form.section
        title:level="1"
        :toast="false"
        :title="__('Update password')"
        :subtitle="$requiresCurrentPassword
            ? __('Enter your current password, then choose a new one.')
            : __('Choose a new password for your account')"
    >
        <x-guardian::slot place="update-password.before" />

        @if ($requiresCurrentPassword)
            <tk:password
                :label="__('Current password')"
                placeholder
                name="current_password"
                required
                autocomplete="current-password"
                autofocus
            />
        @endif

        <tk:password
            :label="__('New password')"
            placeholder
            name="password"
            required
            autocomplete="new-password"
            :autofocus="! $requiresCurrentPassword"
        />

        <tk:password
            :label="__('Confirm new password')"
            placeholder
            name="password_confirmation"
            required
            autocomplete="new-password"
        />

        <tk:submit :label="__('Update password')" class="w-full" variant="accent" />
    </tk:form.section>

    <x-guardian::slot place="update-password.after" />
</div>
