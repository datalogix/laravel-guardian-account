import { useForm } from "@inertiajs/react";
import type { FormEvent } from "react";
import AuthenticatedLayout from "./components/AuthenticatedLayout";
import Button from "./components/Button";
import Field from "./components/Field";
import { useTranslator } from "./components/useTranslator";

interface Props {
    currentEmail: string | null;
    status: string | null;
    endpoints: { submit: string };
}

export default function ChangeEmail({
    currentEmail,
    status,
    endpoints,
}: Props) {
    const t = useTranslator();

    const { data, setData, post, processing, errors, reset } = useForm({
        email: "",
    });

    function submit(event: FormEvent) {
        event.preventDefault();
        post(endpoints.submit, {
            preserveScroll: true,
            onSuccess: () => reset("email"),
        });
    }

    return (
        <AuthenticatedLayout
            title={t("Change e-mail")}
            description={t(
                "We will send a link to the new address. Your e-mail changes once you open it.",
            )}
            status={status}
        >
            {currentEmail && (
                <p className="text-sm text-zinc-600 dark:text-zinc-400">
                    {t("Current e-mail: :email", { email: currentEmail })}
                </p>
            )}

            <form className="space-y-4" onSubmit={submit}>
                <Field
                    name="email"
                    label={t("New e-mail")}
                    type="email"
                    autoComplete="email"
                    value={data.email}
                    onChange={(value) => setData("email", value)}
                    error={errors.email}
                    autoFocus
                />

                <Button type="submit" full processing={processing}>
                    {t("Send link")}
                </Button>
            </form>
        </AuthenticatedLayout>
    );
}
