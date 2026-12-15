@php
    $preview = match (true) {
        $avatar instanceof \Livewire\Features\SupportFileUploads\TemporaryUploadedFile => $avatar->isPreviewable() ? $avatar->temporaryUrl() : null,
        is_string($avatar) => \Datalogix\GuardianAccount\AccountPlugin::get()->getProfileAvatarUrl(guardian()->user()),
        default => null,
    };
    $select = 'block w-full rounded-md border bg-white px-3 py-2 text-sm text-zinc-900 shadow-sm focus:outline-none focus:ring-2 dark:bg-zinc-950 dark:text-zinc-100';
@endphp
<x-guardian::card
    page="profile"
    :title="__('Profile')"
    :description="__('How you appear and how the application talks to you.')"
>
    <form wire:submit="submit" class="space-y-4">
        @if ($hasAvatar)
            <div class="space-y-1.5">
                <label
                    for="avatar"
                    class="block text-sm font-medium text-zinc-700 dark:text-zinc-200"
                >{{ __('Photo') }}</label>

                <div class="flex items-center gap-4">
                    @if ($preview)
                        <img src="{{ $preview }}" alt="" class="size-16 shrink-0 rounded-full object-cover" />
                    @else
                        <div class="size-16 shrink-0 rounded-full bg-zinc-200 dark:bg-zinc-800"></div>
                    @endif

                    <input
                        id="avatar"
                        name="avatar"
                        type="file"
                        accept="image/png,image/jpeg,image/webp"
                        wire:model="avatar"
                        class="text-sm text-zinc-600 dark:text-zinc-400"
                    />

                    @if ($avatar)
                        <x-guardian::button
                            variant="secondary"
                            wire:click="$set('avatar', null)"
                        >{{ __('Remove photo') }}</x-guardian::button>
                    @endif
                </div>

                <p class="text-sm text-zinc-500">
                    {{ __('PNG, JPEG or WebP, up to :size KB.', ['size' => $avatarMaxSize]) }}
                </p>
                @error('avatar')
                    <p role="alert" class="text-sm text-red-600 dark:text-red-400">{{ $message }}</p>
                @enderror
            </div>
        @endif

        <x-guardian::field :label="__('Name')" name="name" autocomplete="name" autofocus />

        @foreach (array_filter(['locale' => [__('Language'), $locales], 'timezone' => [__('Time zone'), $timezones]], fn (array $choice) => $choice[1] !== []) as $name => [$label, $options])
            <div class="space-y-1.5">
                <label
                    for="{{ $name }}"
                    class="block text-sm font-medium text-zinc-700 dark:text-zinc-200"
                >{{ $label }}</label>

                <select
                    id="{{ $name }}"
                    name="{{ $name }}"
                    wire:model="{{ $name }}"
                    @error($name) aria-invalid="true" aria-describedby="{{ $name }}-error" @enderror
                    @class([
                        $select,
                        $errors->has($name)
                            ? 'border-red-500 focus:ring-red-500/30'
                            : 'border-zinc-300 focus:ring-zinc-900/20 dark:border-zinc-700 dark:focus:ring-white/20',
                    ])
                >
                    <option value="">{{ __('The default one') }}</option>
                    @foreach ($options as $value => $option)
                        @if (is_array($option))
                            <optgroup label="{{ $value }}">
                                @foreach ($option as $inner => $text)
                                    <option value="{{ $inner }}">{{ $text }}</option>
                                @endforeach
                            </optgroup>
                        @else
                            <option value="{{ $value }}">{{ $option }}</option>
                        @endif
                    @endforeach
                </select>

                @error($name)
                    <p id="{{ $name }}-error" role="alert" class="text-sm text-red-600 dark:text-red-400">
                        {{ $message }}
                    </p>
                @enderror
            </div>
        @endforeach

        <x-guardian::slot place="profile.fields" />

        <x-guardian::button type="submit" full>{{ __('Save') }}</x-guardian::button>
    </form>
</x-guardian::card>
