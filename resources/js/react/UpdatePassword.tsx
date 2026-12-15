import { useForm } from "@inertiajs/react";
import type { FormEvent } from "react";
import AuthenticatedLayout from "./components/AuthenticatedLayout";
import Button from "./components/Button";
import Field from "./components/Field";
import { useTranslator } from "./components/useTranslator";

interface Props {
    requiresCurrentPassword: boolean;
    status: string | null;
    endpoints: { submit: string };
}

export default function UpdatePassword({
    requiresCurrentPassword,
    status,
    endpoints,
}: Props) {
    const t = useTranslator();

    const { data, setData, post, processing, errors, reset } = useForm({
        current_password: "",
        password: "",
        password_confirmation: "",
    });

    function submit(event: FormEvent) {
        event.preventDefault();
        post(endpoints.submit, {
            preserveScroll: true,
            onFinish: () =>
                reset("current_password", "password", "password_confirmation"),
        });
    }

    return (
        <AuthenticatedLayout
            title={t("Update password")}
            description={
                requiresCurrentPassword
                    ? t("Enter your current password, then choose a new one.")
                    : t("Choose a new password for your account")
            }
            status={status}
        >
            <form className="space-y-4" onSubmit={submit}>
                {requiresCurrentPassword && (
                    <Field
                        name="current_password"
                        label={t("Current password")}
                        type="password"
                        autoComplete="current-password"
                        value={data.current_password}
                        onChange={(value) => setData("current_password", value)}
                        error={errors.current_password}
                        autoFocus
                    />
                )}

                <Field
                    name="password"
                    label={t("New password")}
                    type="password"
                    autoComplete="new-password"
                    value={data.password}
                    onChange={(value) => setData("password", value)}
                    error={errors.password}
                    autoFocus={!requiresCurrentPassword}
                />

                <Field
                    name="password_confirmation"
                    label={t("Confirm new password")}
                    type="password"
                    autoComplete="new-password"
                    value={data.password_confirmation}
                    onChange={(value) =>
                        setData("password_confirmation", value)
                    }
                    error={errors.password_confirmation}
                />

                <Button type="submit" full processing={processing}>
                    {t("Update password")}
                </Button>
            </form>
        </AuthenticatedLayout>
    );
}
