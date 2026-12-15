<div class="space-y-6">
    <x-guardian::slot place="profile.top" />

    <tk:form.section
        title:level="1"
        :toast="false"
        :title="__('Profile')"
        :subtitle="__('How you appear and how the application talks to you.')"
    >
        <x-guardian::slot place="profile.before" />

        @if ($hasAvatar)
            <tk:upload
                variant="avatar"
                :label="__('Photo')"
                name="avatar"
                accept="image/png,image/jpeg,image/webp"
                :max-size="$avatarMaxSize"
                :disk="$avatarDisk"
                :stored="$avatarDirectory ?? true"
            />
        @endif

        <tk:input :label="__('Name')" name="name" required autocomplete="name" autofocus />

        @if ($locales)
            <tk:select :label="__('Language')" :placeholder="__('The default one')" name="locale" :options="$locales" />
        @endif

        @if ($timezones)
            <tk:select
                :label="__('Time zone')"
                :placeholder="__('The default one')"
                name="timezone"
                :options="$timezones"
            />
        @endif

        <x-guardian::slot place="profile.fields" />

        <tk:submit :label="__('Save')" class="w-full" variant="accent" />
    </tk:form.section>

    <x-guardian::slot place="profile.after" />
</div>
