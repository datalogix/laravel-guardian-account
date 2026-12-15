<script setup lang="ts">
import { useForm } from "@inertiajs/vue3";
import AuthenticatedLayout from "./components/AuthenticatedLayout.vue";
import Button from "./components/Button.vue";
import Field from "./components/Field.vue";
import { useTranslator } from "./components/useTranslator";

const t = useTranslator();

const props = defineProps<{
    currentEmail: string | null;
    status: string | null;
    endpoints: { submit: string };
}>();

const form = useForm({ email: "" });

function submit() {
    form.post(props.endpoints.submit, {
        preserveScroll: true,
        onSuccess: () => form.reset("email"),
    });
}
</script>

<template>
    <AuthenticatedLayout
        :title="t('Change e-mail')"
        :description="
            t(
                'We will send a link to the new address. Your e-mail changes once you open it.',
            )
        "
        :status="status"
    >
        <p v-if="currentEmail" class="text-sm text-zinc-600 dark:text-zinc-400">
            {{ t("Current e-mail: :email", { email: currentEmail }) }}
        </p>

        <form class="space-y-4" @submit.prevent="submit">
            <Field
                v-model="form.email"
                name="email"
                :label="t('New e-mail')"
                type="email"
                autocomplete="email"
                :error="form.errors.email"
                autofocus
            />

            <Button type="submit" full :processing="form.processing">{{
                t("Send link")
            }}</Button>
        </form>
    </AuthenticatedLayout>
</template>
