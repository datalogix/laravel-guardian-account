<script setup lang="ts">
defineProps<{
    label: string;
    name: string;
    // Nested ones are groups: { America: { 'America/Sao_Paulo': 'Sao Paulo' } }.
    options: Record<string, string | Record<string, string>>;
    placeholder: string;
    error?: string;
}>();

const model = defineModel<string | null>({ required: true });
</script>

<template>
    <div class="space-y-1.5">
        <label
            :for="name"
            class="block text-sm font-medium text-zinc-700 dark:text-zinc-200"
            >{{ label }}</label
        >

        <select
            :id="name"
            v-model="model"
            :name="name"
            :aria-invalid="error ? 'true' : undefined"
            :aria-describedby="error ? `${name}-error` : undefined"
            class="block w-full rounded-md border bg-white px-3 py-2 text-sm text-zinc-900 shadow-sm focus:ring-2 focus:outline-none dark:bg-zinc-950 dark:text-zinc-100"
            :class="
                error
                    ? 'border-red-500 focus:ring-red-500/30'
                    : 'border-zinc-300 focus:ring-zinc-900/20 dark:border-zinc-700 dark:focus:ring-white/20'
            "
        >
            <option :value="null">{{ placeholder }}</option>
            <template v-for="(option, value) in options" :key="value">
                <optgroup
                    v-if="typeof option === 'object'"
                    :label="String(value)"
                >
                    <option
                        v-for="(text, inner) in option"
                        :key="inner"
                        :value="inner"
                    >
                        {{ text }}
                    </option>
                </optgroup>
                <option v-else :value="value">{{ option }}</option>
            </template>
        </select>

        <p
            v-if="error"
            :id="`${name}-error`"
            role="alert"
            class="text-sm text-red-600 dark:text-red-400"
        >
            {{ error }}
        </p>
    </div>
</template>
