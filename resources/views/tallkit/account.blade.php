<div class="space-y-6">
    <x-guardian::slot place="account.top" />

    <tk:section
        title:level="1"
        :title="__('Account')"
        :subtitle="__('Manage how you log in and keep your account safe.')"
        :separator="false"
    >
        <x-guardian::slot place="account.before" />

        <nav aria-label="{{ __('Account') }}" class="divide-y divide-zinc-800/10 dark:divide-white/20">
            @foreach ($links as $link)
                <a
                    @class([
                        'flex items-center justify-between py-3 text-sm font-medium hover:underline',
                        ($link['isDangerous'] ?? false) ? 'text-red-600 dark:text-red-400' : 'text-zinc-800 dark:text-white',
                    ])
                    href="{{ $link['url'] }}"
                >
                    {{ $link['label'] }}
                    <tk:icon name="chevron-right" class="size-4" />
                </a>
            @endforeach
        </nav>
    </tk:section>

    <x-guardian::slot place="account.after" />
</div>
