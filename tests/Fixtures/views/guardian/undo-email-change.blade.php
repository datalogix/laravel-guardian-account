<div>
    <x-guardian::slot place="undo-email-change.top" />
    <x-guardian::slot place="undo-email-change.before" />
    guardian test page: undo-email-change {{ $state }} {{ $previousEmail }} {{ $currentEmail }}
    <x-guardian::slot place="undo-email-change.after" />
</div>
