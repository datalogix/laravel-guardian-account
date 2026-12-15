import { Link } from "@inertiajs/react";
import AuthenticatedLayout from "./components/AuthenticatedLayout";
import type { AuthenticatedPage } from "./components/types";
import { useTranslator } from "./components/useTranslator";

interface Props {
    links: AuthenticatedPage[];
    status: string | null;
}

export default function Account({ links, status }: Props) {
    const t = useTranslator();

    return (
        <AuthenticatedLayout
            title={t("Account")}
            description={t("Manage how you log in and keep your account safe.")}
            status={status}
        >
            <nav className="divide-y divide-zinc-200 dark:divide-zinc-700">
                {links.map((link) => (
                    <Link
                        key={link.page}
                        href={link.url}
                        className={`flex items-center justify-between py-3 text-sm font-medium hover:underline ${
                            link.isDangerous
                                ? "text-red-600 dark:text-red-400"
                                : "text-zinc-900 dark:text-zinc-100"
                        }`}
                    >
                        {link.label}
                        <span aria-hidden="true">›</span>
                    </Link>
                ))}
            </nav>
        </AuthenticatedLayout>
    );
}
