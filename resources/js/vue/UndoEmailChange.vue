<script setup lang="ts">
import { Link, useForm } from "@inertiajs/vue3";
import { computed } from "vue";
import Alert from "./components/Alert.vue";
import AuthLayout from "./components/AuthLayout.vue";
import Button from "./components/Button.vue";
import { useTranslator } from "./components/useTranslator";

const t = useTranslator();

const props = defineProps<{
    state: "valid" | "expired" | "invalid";
    previousEmail: string | null;
    currentEmail: string | null;
    loginUrl: string | null;
    status: string | null;
    endpoints: { submit: string };
}>();

const form = useForm({});
const error = computed(
    () => (form.errors as Record<string, string | undefined>).email,
);

function submit() {
    form.post(props.endpoints.submit);
}
</script>

<template>
    <AuthLayout :title="t('Undo the e-mail change')" :status="status">
        <form
            v-if="state === 'valid'"
            class="space-y-4"
            @submit.prevent="submit"
        >
            <p class="text-sm text-zinc-600 dark:text-zinc-400">
                {{
                    t("The e-mail of your account was changed to :email.", {
                        email: currentEmail ?? "",
                    })
                }}
                {{
                    t(
                        "If it wasn't you, undo it: your account gets :previous back, and every session is logged out.",
                        { previous: previousEmail ?? "" },
                    )
                }}
            </p>

            <Alert v-if="error" variant="danger">{{ error }}</Alert>

            <Button
                type="submit"
                variant="danger"
                full
                :processing="form.processing"
                >{{ t("Undo the change") }}</Button
            >
        </form>

        <Alert v-else-if="state === 'expired'" variant="danger">{{
            t("This link expired. Contact us to get your account back.")
        }}</Alert>

        <Alert v-else variant="danger">
            {{
                t(
                    "This link no longer undoes the change: the e-mail was changed again, or the change was already undone.",
                )
            }}
        </Alert>

        <template v-if="loginUrl" #footer>
            <Link
                :href="loginUrl"
                class="font-medium text-zinc-900 underline underline-offset-4 hover:no-underline dark:text-zinc-100"
            >
                {{ t("Log in") }}
            </Link>
        </template>
    </AuthLayout>
</template>
