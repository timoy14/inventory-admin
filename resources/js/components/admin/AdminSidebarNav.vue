<script setup>
import { Link, usePage } from '@inertiajs/vue3';
import {
    FolderTree,
    LayoutDashboard,
    Package,
    Settings,
    ShoppingCart,
    Store,
    Users,
} from '@lucide/vue';
import { computed } from 'vue';

// Plain paths on purpose: most of these routes are created by later tasks.
const sections = [
    {
        label: 'Overview',
        items: [{ label: 'Dashboard', href: '/admin', icon: LayoutDashboard }],
    },
    {
        label: 'Catalog',
        items: [
            { label: 'Products', href: '/admin/products', icon: Package },
            {
                label: 'Categories',
                href: '/admin/categories',
                icon: FolderTree,
            },
        ],
    },
    {
        label: 'People',
        items: [
            { label: 'Customers', href: '/admin/customers', icon: Users },
            { label: 'Sellers', href: '/admin/sellers', icon: Store },
        ],
    },
    {
        label: 'Sales',
        items: [{ label: 'Orders', href: '/admin/orders', icon: ShoppingCart }],
    },
];

const settingsItem = {
    label: 'Settings',
    href: '/admin/settings',
    icon: Settings,
};

const page = usePage();
const path = computed(() => page.url.split('?')[0].replace(/\/+$/, '') || '/');

// Dashboard matches only exactly /admin; everything else matches by URL prefix.
function isActive(href) {
    return href === '/admin'
        ? path.value === '/admin'
        : path.value === href || path.value.startsWith(`${href}/`);
}

const linkClass = (href) => [
    'flex items-center gap-3 rounded-lg px-3 py-2 text-sm font-medium transition-colors focus-visible:ring-2 focus-visible:ring-violet-500 focus-visible:outline-none',
    isActive(href)
        ? 'bg-violet-600 text-white shadow-sm'
        : 'text-gray-600 hover:bg-violet-100 hover:text-violet-700 dark:text-gray-300 dark:hover:bg-white/10',
];
</script>

<template>
    <nav aria-label="Admin" class="flex flex-1 flex-col gap-6 overflow-y-auto">
        <div v-for="section in sections" :key="section.label">
            <p
                class="mb-2 px-3 text-xs font-semibold tracking-wider text-violet-400 uppercase"
            >
                {{ section.label }}
            </p>
            <ul class="space-y-1">
                <li v-for="item in section.items" :key="item.href">
                    <Link
                        :href="item.href"
                        :class="linkClass(item.href)"
                        :aria-current="isActive(item.href) ? 'page' : undefined"
                    >
                        <component
                            :is="item.icon"
                            class="size-4 shrink-0"
                            aria-hidden="true"
                        />
                        {{ item.label }}
                    </Link>
                </li>
            </ul>
        </div>

        <div class="mt-auto">
            <Link
                :href="settingsItem.href"
                :class="linkClass(settingsItem.href)"
                :aria-current="isActive(settingsItem.href) ? 'page' : undefined"
            >
                <component
                    :is="settingsItem.icon"
                    class="size-4 shrink-0"
                    aria-hidden="true"
                />
                {{ settingsItem.label }}
            </Link>
        </div>
    </nav>
</template>
