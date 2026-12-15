<div>
    <x-guardian::slot place="account.top" />
    <x-guardian::slot place="account.before" />
    guardian test page: account
    @foreach ($links as $link) {{ $link['url'] }} @endforeach
    <x-guardian::slot place="account.after" />
</div>
