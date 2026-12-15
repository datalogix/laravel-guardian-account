<x-guardian::card
    page="account"
    :title="__('Account')"
    :description="__('Manage how you log in and keep your account safe.')"
>
    <nav aria-label="{{ __('Account') }}" class="divide-y divide-zinc-200 dark:divide-zinc-700">
        @foreach ($links as $link)
            <a
                href="{{ $link['url'] }}"
                @class([
                    'flex items-center justify-between py-3 text-sm font-medium hover:underline',
                    ($link['isDangerous'] ?? false) ? 'text-red-600 dark:text-red-400' : 'text-zinc-900 dark:text-zinc-100',
                ])
            >
                {{ $link['label'] }}
                <span aria-hidden="true">›</span>
            </a>
        @endforeach
    </nav>
</x-guardian::card>
