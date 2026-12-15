<div class="space-y-6">
    <x-guardian::slot place="change-email.top" />

    <tk:form.section
        title:level="1"
        :toast="false"
        :title="__('Change e-mail')"
        :subtitle="__('We will send a link to the new address. Your e-mail changes once you open it.')"
    >
        <x-guardian::slot place="change-email.before" />

        @if ($currentEmail)
            <tk:text :label="__('Current e-mail: :email', ['email' => $currentEmail])" />
        @endif

        <tk:input
            :label="__('New e-mail')"
            placeholder
            type="email"
            name="email"
            required
            autocomplete="email"
            autofocus
        />

        <tk:submit :label="__('Send link')" class="w-full" variant="accent" />
    </tk:form.section>

    <x-guardian::slot place="change-email.after" />
</div>
