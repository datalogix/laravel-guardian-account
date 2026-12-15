<script setup lang="ts">
import { Link } from "@inertiajs/vue3";
import AuthenticatedLayout from "./components/AuthenticatedLayout.vue";
import type { AuthenticatedPage } from "./components/types";
import { useTranslator } from "./components/useTranslator";

const t = useTranslator();

defineProps<{
    links: AuthenticatedPage[];
    status: string | null;
}>();
</script>

<template>
    <AuthenticatedLayout
        :title="t('Account')"
        :description="t('Manage how you log in and keep your account safe.')"
        :status="status"
    >
        <nav class="divide-y divide-zinc-200 dark:divide-zinc-700">
            <Link
                v-for="link in links"
                :key="link.page"
                :href="link.url"
                class="flex items-center justify-between py-3 text-sm font-medium hover:underline"
                :class="
                    link.isDangerous
                        ? 'text-red-600 dark:text-red-400'
                        : 'text-zinc-900 dark:text-zinc-100'
                "
            >
                {{ link.label }}
                <span aria-hidden="true">›</span>
            </Link>
        </nav>
    </AuthenticatedLayout>
</template>
