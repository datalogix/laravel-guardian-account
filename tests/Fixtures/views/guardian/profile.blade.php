<div>
    <x-guardian::slot place="profile.top" />
    <x-guardian::slot place="profile.before" />
    guardian test page: profile {{ $name }} {{ $locale }} {{ $timezone }} {{ implode(",", array_keys($locales)) }} {{ is_string($avatar) ? $avatar : "" }}
    <x-guardian::slot place="profile.after" />
</div>
