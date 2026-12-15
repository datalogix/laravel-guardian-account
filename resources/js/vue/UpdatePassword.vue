<script setup lang="ts">
import { useForm } from "@inertiajs/vue3";
import AuthenticatedLayout from "./components/AuthenticatedLayout.vue";
import Button from "./components/Button.vue";
import Field from "./components/Field.vue";
import { useTranslator } from "./components/useTranslator";

const t = useTranslator();

const props = defineProps<{
    requiresCurrentPassword: boolean;
    status: string | null;
    endpoints: { submit: string };
}>();

const form = useForm({
    current_password: "",
    password: "",
    password_confirmation: "",
});

function submit() {
    form.post(props.endpoints.submit, {
        preserveScroll: true,
        onFinish: () =>
            form.reset("current_password", "password", "password_confirmation"),
    });
}
</script>

<template>
    <AuthenticatedLayout
        :title="t('Update password')"
        :description="
            requiresCurrentPassword
                ? t('Enter your current password, then choose a new one.')
                : t('Choose a new password for your account')
        "
        :status="status"
    >
        <form class="space-y-4" @submit.prevent="submit">
            <Field
                v-if="requiresCurrentPassword"
                v-model="form.current_password"
                name="current_password"
                :label="t('Current password')"
                type="password"
                autocomplete="current-password"
                :error="form.errors.current_password"
                autofocus
            />

            <Field
                v-model="form.password"
                name="password"
                :label="t('New password')"
                type="password"
                autocomplete="new-password"
                :error="form.errors.password"
                :autofocus="!requiresCurrentPassword"
            />

            <Field
                v-model="form.password_confirmation"
                name="password_confirmation"
                :label="t('Confirm new password')"
                type="password"
                autocomplete="new-password"
                :error="form.errors.password_confirmation"
            />

            <Button type="submit" full :processing="form.processing">{{
                t("Update password")
            }}</Button>
        </form>
    </AuthenticatedLayout>
</template>
