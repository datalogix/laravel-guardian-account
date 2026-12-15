<script setup lang="ts">
import { useForm } from "@inertiajs/vue3";
import { provide, ref } from "vue";
import AuthenticatedLayout from "./components/AuthenticatedLayout.vue";
import AccountSelect from "./components/AccountSelect.vue";
import Button from "./components/Button.vue";
import Field from "./components/Field.vue";
import GuardianSlot from "./components/GuardianSlot.vue";
import {
    profileFormKey,
    type ProfileFormData,
    type ProfileValues,
} from "./components/profileForm";
import { useTranslator } from "./components/useTranslator";

const t = useTranslator();

const props = defineProps<{
    profile: ProfileValues;
    locales: Record<string, string>;
    avatar: { maxSize: number } | null;
    timezones: Record<string, Record<string, string>>;
    status: string | null;
    endpoints: { submit: string };
}>();

const form = useForm<ProfileFormData>({
    name: props.profile.name,
    locale: props.profile.locale,
    timezone: props.profile.timezone,
    fields: props.profile.fields,
    avatar: null,
    remove_avatar: false,
});
const preview = ref<string | null>(props.profile.avatar);

function pickAvatar(event: Event) {
    const file = (event.target as HTMLInputElement).files?.[0] ?? null;

    form.avatar = file;
    form.remove_avatar = false;
    preview.value = file ? URL.createObjectURL(file) : props.profile.avatar;
}

function removeAvatar() {
    form.avatar = null;
    form.remove_avatar = true;
    preview.value = null;
}

provide(profileFormKey, form);

function submit() {
    form.post(props.endpoints.submit, {
        preserveScroll: true,
        onSuccess: () => form.reset("avatar", "remove_avatar"),
    });
}
</script>

<template>
    <AuthenticatedLayout
        :title="t('Profile')"
        :description="t('How you appear and how the application talks to you.')"
        :status="status"
    >
        <form class="space-y-4" @submit.prevent="submit">
            <div v-if="avatar" class="space-y-1.5">
                <label
                    for="avatar"
                    class="block text-sm font-medium text-zinc-700 dark:text-zinc-200"
                    >{{ t("Photo") }}</label
                >

                <div class="flex items-center gap-4">
                    <img
                        v-if="preview"
                        :src="preview"
                        alt=""
                        class="size-16 shrink-0 rounded-full object-cover"
                    />
                    <div
                        v-else
                        class="size-16 shrink-0 rounded-full bg-zinc-200 dark:bg-zinc-800"
                    />

                    <input
                        id="avatar"
                        name="avatar"
                        type="file"
                        accept="image/png,image/jpeg,image/webp"
                        class="text-sm text-zinc-600 dark:text-zinc-400"
                        @change="pickAvatar"
                    />

                    <Button
                        v-if="preview"
                        variant="secondary"
                        @click="removeAvatar"
                        >{{ t("Remove photo") }}</Button
                    >
                </div>

                <p class="text-sm text-zinc-500">
                    {{
                        t("PNG, JPEG or WebP, up to :size KB.", {
                            size: avatar.maxSize,
                        })
                    }}
                </p>
                <p
                    v-if="form.errors.avatar"
                    role="alert"
                    class="text-sm text-red-600 dark:text-red-400"
                >
                    {{ form.errors.avatar }}
                </p>
            </div>

            <Field
                v-model="form.name"
                name="name"
                :label="t('Name')"
                autocomplete="name"
                :error="form.errors.name"
                autofocus
            />

            <AccountSelect
                v-if="Object.keys(locales).length"
                v-model="form.locale"
                name="locale"
                :label="t('Language')"
                :options="locales"
                :placeholder="t('The default one')"
                :error="form.errors.locale"
            />

            <AccountSelect
                v-if="Object.keys(timezones).length"
                v-model="form.timezone"
                name="timezone"
                :label="t('Time zone')"
                :options="timezones"
                :placeholder="t('The default one')"
                :error="form.errors.timezone"
            />

            <GuardianSlot place="profile.fields" />

            <Button type="submit" full :processing="form.processing">{{
                t("Save")
            }}</Button>
        </form>
    </AuthenticatedLayout>
</template>
