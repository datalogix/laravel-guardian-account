<script setup lang="ts">
import { Link, usePage } from "@inertiajs/vue3";
import { computed } from "vue";
import { useTranslator } from "../components/useTranslator";

const t = useTranslator();
const page = usePage<{ accountUrl?: string | null }>();
const accountUrl = computed(() => page.props.accountUrl);
</script>

<template>
    <Link
        v-if="accountUrl"
        :href="accountUrl"
        class="mb-4 inline-block text-sm text-zinc-600 underline underline-offset-4 hover:no-underline dark:text-zinc-400"
    >
        ← {{ t("Back to account") }}
    </Link>
</template>
