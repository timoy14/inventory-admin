<script setup>
import { Link, usePage } from '@inertiajs/vue3';
import { computed } from 'vue';
import PageHeader from '@/components/admin/PageHeader.vue';
import AdminLayout from '@/layouts/AdminLayout.vue';
import { route } from '@/lib/route';

defineProps({
    title: { type: String, required: true },
    subtitle: String,
});

const tabs = [
    { label: 'Store', href: '/admin/settings' },
    { label: 'Profile', href: route('profile.edit') },
    { label: 'Security', href: route('security.edit') },
    { label: 'Appearance', href: route('appearance.edit') },
];

const page = usePage();
const currentPath = computed(
    () => new URL(page.url, 'http://localhost').pathname,
);
</script>

<template>
    <AdminLayout :title="title">
        <PageHeader :title="title" :subtitle="subtitle" />

        <nav
            class="-mt-2 mb-6 flex gap-1 overflow-x-auto border-b border-violet-100 dark:border-white/10"
            aria-label="Settings sections"
        >
            <Link
                v-for="tab in tabs"
                :key="tab.href"
                :href="tab.href"
                :aria-current="currentPath === tab.href ? 'page' : undefined"
                :class="[
                    '-mb-px shrink-0 border-b-2 px-4 py-2.5 text-sm font-medium whitespace-nowrap focus-visible:ring-2 focus-visible:ring-violet-500 focus-visible:outline-none',
                    currentPath === tab.href
                        ? 'border-violet-600 text-violet-700'
                        : 'border-transparent text-gray-500 hover:border-violet-200 hover:text-violet-700',
                ]"
            >
                {{ tab.label }}
            </Link>
        </nav>

        <slot />
    </AdminLayout>
</template>
