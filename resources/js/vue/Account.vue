<script setup lang="ts">
import { Link } from '@inertiajs/vue3'
import SignedInLayout from './components/SignedInLayout.vue'
import type { SignedInPage } from './components/types'
import { useTranslator } from './components/translate'

const t = useTranslator()

defineProps<{
    links: SignedInPage[]
    status: string | null
}>()
</script>

<template>
    <SignedInLayout :title="t('Account')" :description="t('Manage how you sign in and keep your account safe.')" :status="status">
        <nav class="divide-y divide-zinc-200 dark:divide-zinc-700">
            <Link
                v-for="link in links"
                :key="link.page"
                :href="link.url"
                class="flex items-center justify-between py-3 text-sm font-medium hover:underline"
                :class="link.danger ? 'text-red-600 dark:text-red-400' : 'text-zinc-900 dark:text-zinc-100'"
            >
                {{ link.label }}
                <span aria-hidden="true">›</span>
            </Link>
        </nav>
    </SignedInLayout>
</template>
