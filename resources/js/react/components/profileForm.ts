import type { InertiaFormProps } from "@inertiajs/react";
import { createContext, use } from "react";

export interface ProfileFormData {
    name: string;
    locale: string | null;
    timezone: string | null;
    // The fields of the application, from the `profile.fields` slot: `form.data.fields.phone`.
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

export const ProfileFormContext =
    createContext<InertiaFormProps<ProfileFormData> | null>(null);

/**
 * For the components of the `profile.fields` slot.
 */
export function useProfileForm(): InertiaFormProps<ProfileFormData> {
    const form = use(ProfileFormContext);

    if (!form) {
        throw new Error(
            "useProfileForm() is for the components of the profile.fields slot.",
        );
    }

    return form;
}
