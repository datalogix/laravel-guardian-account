import type { InertiaForm } from "@inertiajs/vue3";
import type { InjectionKey } from "vue";

export interface ProfileFormData {
    name: string;
    locale: string | null;
    timezone: string | null;
    // The fields of the application, from the `profile.fields` slot: `form.fields.phone`.
    fields: Record<string, string | number | boolean | null>;
    // A new photo, or `remove_avatar` to take the current one away.
    avatar: File | null;
    remove_avatar: boolean;
}

/**
 * What the page gets: `avatar` is the URL of the current photo.
 */
export interface ProfileValues {
    name: string;
    locale: string | null;
    timezone: string | null;
    avatar: string | null;
    fields: Record<string, string | number | boolean | null>;
}

/**
 * For the components of the `profile.fields` slot: `const form = inject(profileFormKey)`.
 */
export const profileFormKey: InjectionKey<InertiaForm<ProfileFormData>> =
    Symbol("guardian:profile-form");
