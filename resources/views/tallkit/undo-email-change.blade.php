<div class="space-y-6">
    <x-guardian::slot place="undo-email-change.top" />

    @if ($state === 'valid')
        <tk:form.section title:level="1" :toast="false" :title="__('Undo the e-mail change')">
            <x-guardian::slot place="undo-email-change.before" />

            <tk:text>
                {{ __('The e-mail of your account was changed to :email.', ['email' => $currentEmail]) }} {{ __('If it wasn\'t you, undo it: your account gets :previous back, and every session is logged out.', ['previous' => $previousEmail]) }}
            </tk:text>

            <tk:submit :label="__('Undo the change')" class="w-full" variant="danger" />
        </tk:form.section>
    @else
        <tk:section title:level="1" :title="__('Undo the e-mail change')">
            <x-guardian::slot place="undo-email-change.before" />

            <tk:alert
                type="danger"
                :message="$state === 'expired'
                    ? __('This link expired. Contact us to get your account back.')
                    : __(
                          'This link no longer undoes the change: the e-mail was changed again, or the change was already undone.',
                      )"
            />
        </tk:section>
    @endif

    <x-guardian::slot place="undo-email-change.after" />

    @if ($loginUrl = guardian()->getLoginUrl())
        <tk:separator />

        <div class="flex justify-center">
            <tk:link :label="__('Log in')" :href="$loginUrl" />
        </div>
    @endif
</div>
