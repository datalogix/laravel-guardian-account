import { Link } from '@inertiajs/react'
import SignedInLayout from './components/SignedInLayout'
import type { SignedInPage } from './components/types'
import { useTranslator } from './components/translate'

interface Props {
    links: SignedInPage[]
    status: string | null
}

export default function Account({ links, status }: Props) {
    const t = useTranslator()

    return (
        <SignedInLayout title={t('Account')} description={t('Manage how you sign in and keep your account safe.')} status={status}>
            <nav className="divide-y divide-zinc-200 dark:divide-zinc-700">
                {links.map((link) => (
                    <Link
                        key={link.page}
                        href={link.url}
                        className={`flex items-center justify-between py-3 text-sm font-medium hover:underline ${
                            link.danger ? 'text-red-600 dark:text-red-400' : 'text-zinc-900 dark:text-zinc-100'
                        }`}
                    >
                        {link.label}
                        <span aria-hidden="true">›</span>
                    </Link>
                ))}
            </nav>
        </SignedInLayout>
    )
}
