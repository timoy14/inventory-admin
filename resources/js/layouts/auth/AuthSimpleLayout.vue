<script setup>
import { Link, usePage } from '@inertiajs/vue3';
import { computed } from 'vue';
import AppLogoIcon from '@/components/AppLogoIcon.vue';
import { route } from '@/lib/route';

defineProps({
    title: String,
    description: String,
});

const page = usePage();
const storeName = computed(
    () => page.props.settings?.store_name ?? page.props.name,
);
</script>

<template>
    <div
        class="flex min-h-svh flex-col items-center justify-center bg-gradient-to-br from-violet-100 via-white to-fuchsia-50 p-6 md:p-10 dark:from-violet-950 dark:via-background dark:to-background"
    >
        <div class="w-full max-w-md">
            <div
                class="flex flex-col gap-8 rounded-2xl bg-card p-8 shadow-lg ring-1 ring-violet-100 dark:ring-white/10"
            >
                <div class="flex flex-col items-center gap-4">
                    <Link
                        :href="route('home')"
                        class="flex flex-col items-center gap-3 font-medium"
                    >
                        <span
                            class="flex size-11 items-center justify-center rounded-xl bg-violet-600 text-white shadow-sm"
                        >
                            <AppLogoIcon class="size-6 fill-current" />
                        </span>
                        <span class="text-sm font-semibold text-violet-700">{{
                            storeName
                        }}</span>
                    </Link>
                    <div class="space-y-2 text-center">
                        <h1
                            class="text-2xl font-semibold tracking-tight text-gray-900 dark:text-white"
                        >
                            {{ title }}
                        </h1>
                        <p class="text-center text-sm text-muted-foreground">
                            {{ description }}
                        </p>
                    </div>
                </div>
                <slot />
            </div>
        </div>
    </div>
</template>
