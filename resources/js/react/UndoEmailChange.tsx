import { Link, useForm } from "@inertiajs/react";
import type { FormEvent } from "react";
import Alert from "./components/Alert";
import AuthLayout from "./components/AuthLayout";
import Button from "./components/Button";
import { useTranslator } from "./components/useTranslator";

interface Props {
    state: "valid" | "expired" | "invalid";
    previousEmail: string | null;
    currentEmail: string | null;
    loginUrl: string | null;
    status: string | null;
    endpoints: { submit: string };
}

export default function UndoEmailChange({
    state,
    previousEmail,
    currentEmail,
    loginUrl,
    status,
    endpoints,
}: Props) {
    const t = useTranslator();

    const { post, processing, errors } = useForm({});

    function submit(event: FormEvent) {
        event.preventDefault();
        post(endpoints.submit);
    }

    return (
        <AuthLayout
            title={t("Undo the e-mail change")}
            status={status}
            footer={
                loginUrl && (
                    <Link
                        href={loginUrl}
                        className="font-medium text-zinc-900 underline underline-offset-4 hover:no-underline dark:text-zinc-100"
                    >
                        {t("Log in")}
                    </Link>
                )
            }
        >
            {state === "valid" ? (
                <form className="space-y-4" onSubmit={submit}>
                    <p className="text-sm text-zinc-600 dark:text-zinc-400">
                        {t(
                            "The e-mail of your account was changed to :email.",
                            { email: currentEmail ?? "" },
                        )}{" "}
                        {t(
                            "If it wasn't you, undo it: your account gets :previous back, and every session is logged out.",
                            { previous: previousEmail ?? "" },
                        )}
                    </p>

                    {(errors as Record<string, string | undefined>).email && (
                        <Alert variant="danger">
                            {
                                (errors as Record<string, string | undefined>)
                                    .email
                            }
                        </Alert>
                    )}

                    <Button
                        type="submit"
                        variant="danger"
                        full
                        processing={processing}
                    >
                        {t("Undo the change")}
                    </Button>
                </form>
            ) : state === "expired" ? (
                <Alert variant="danger">
                    {t(
                        "This link expired. Contact us to get your account back.",
                    )}
                </Alert>
            ) : (
                <Alert variant="danger">
                    {t(
                        "This link no longer undoes the change: the e-mail was changed again, or the change was already undone.",
                    )}
                </Alert>
            )}
        </AuthLayout>
    );
}
