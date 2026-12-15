import { useForm } from "@inertiajs/react";
import { useState, type ChangeEvent, type FormEvent } from "react";
import AuthenticatedLayout from "./components/AuthenticatedLayout";
import AccountSelect from "./components/AccountSelect";
import Button from "./components/Button";
import Field from "./components/Field";
import GuardianSlot from "./components/GuardianSlot";
import {
    ProfileFormContext,
    type ProfileFormData,
    type ProfileValues,
} from "./components/profileForm";
import { useTranslator } from "./components/useTranslator";

interface Props {
    profile: ProfileValues;
    locales: Record<string, string>;
    avatar: { maxSize: number } | null;
    timezones: Record<string, Record<string, string>>;
    status: string | null;
    endpoints: { submit: string };
}

export default function Profile({
    profile,
    locales,
    timezones,
    avatar,
    status,
    endpoints,
}: Props) {
    const t = useTranslator();

    const form = useForm<ProfileFormData>({
        name: profile.name,
        locale: profile.locale,
        timezone: profile.timezone,
        fields: profile.fields,
        avatar: null,
        remove_avatar: false,
    });
    const [preview, setPreview] = useState<string | null>(profile.avatar);

    function pickAvatar(event: ChangeEvent<HTMLInputElement>) {
        const file = event.target.files?.[0] ?? null;

        form.setData((data) => ({
            ...data,
            avatar: file,
            remove_avatar: false,
        }));
        setPreview(file ? URL.createObjectURL(file) : profile.avatar);
    }

    function removeAvatar() {
        form.setData((data) => ({
            ...data,
            avatar: null,
            remove_avatar: true,
        }));
        setPreview(null);
    }

    function submit(event: FormEvent) {
        event.preventDefault();
        form.post(endpoints.submit, {
            preserveScroll: true,
            onSuccess: () => form.reset("avatar", "remove_avatar"),
        });
    }

    return (
        <AuthenticatedLayout
            title={t("Profile")}
            description={t(
                "How you appear and how the application talks to you.",
            )}
            status={status}
        >
            <ProfileFormContext value={form}>
                <form className="space-y-4" onSubmit={submit}>
                    {avatar && (
                        <div className="space-y-1.5">
                            <label
                                htmlFor="avatar"
                                className="block text-sm font-medium text-zinc-700 dark:text-zinc-200"
                            >
                                {t("Photo")}
                            </label>

                            <div className="flex items-center gap-4">
                                {preview ? (
                                    <img
                                        src={preview}
                                        alt=""
                                        className="size-16 shrink-0 rounded-full object-cover"
                                    />
                                ) : (
                                    <div className="size-16 shrink-0 rounded-full bg-zinc-200 dark:bg-zinc-800" />
                                )}

                                <input
                                    id="avatar"
                                    name="avatar"
                                    type="file"
                                    accept="image/png,image/jpeg,image/webp"
                                    className="text-sm text-zinc-600 dark:text-zinc-400"
                                    onChange={pickAvatar}
                                />

                                {preview && (
                                    <Button
                                        variant="secondary"
                                        onClick={removeAvatar}
                                    >
                                        {t("Remove photo")}
                                    </Button>
                                )}
                            </div>

                            <p className="text-sm text-zinc-500">
                                {t("PNG, JPEG or WebP, up to :size KB.", {
                                    size: avatar.maxSize,
                                })}
                            </p>
                            {form.errors.avatar && (
                                <p
                                    role="alert"
                                    className="text-sm text-red-600 dark:text-red-400"
                                >
                                    {form.errors.avatar}
                                </p>
                            )}
                        </div>
                    )}

                    <Field
                        name="name"
                        label={t("Name")}
                        autoComplete="name"
                        value={form.data.name}
                        onChange={(value) => form.setData("name", value)}
                        error={form.errors.name}
                        autoFocus
                    />

                    {Object.keys(locales).length > 0 && (
                        <AccountSelect
                            name="locale"
                            label={t("Language")}
                            options={locales}
                            placeholder={t("The default one")}
                            value={form.data.locale}
                            onChange={(value) => form.setData("locale", value)}
                            error={form.errors.locale}
                        />
                    )}

                    {Object.keys(timezones).length > 0 && (
                        <AccountSelect
                            name="timezone"
                            label={t("Time zone")}
                            options={timezones}
                            placeholder={t("The default one")}
                            value={form.data.timezone}
                            onChange={(value) =>
                                form.setData("timezone", value)
                            }
                            error={form.errors.timezone}
                        />
                    )}

                    <GuardianSlot place="profile.fields" />

                    <Button type="submit" full processing={form.processing}>
                        {t("Save")}
                    </Button>
                </form>
            </ProfileFormContext>
        </AuthenticatedLayout>
    );
}
