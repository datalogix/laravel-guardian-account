import { Link, usePage } from "@inertiajs/react";
import { useTranslator } from "../components/useTranslator";

export default function BackToAccount() {
    const t = useTranslator();
    const { accountUrl } = usePage<{ accountUrl?: string | null }>().props;

    if (!accountUrl) {
        return null;
    }

    return (
        <Link
            href={accountUrl}
            className="mb-4 inline-block text-sm text-zinc-600 underline underline-offset-4 hover:no-underline dark:text-zinc-400"
        >
            ← {t("Back to account")}
        </Link>
    );
}
