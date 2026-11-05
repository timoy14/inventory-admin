<script setup>
import { Head, Link, router, usePage } from '@inertiajs/vue3';
import { LogOut, Menu, Settings } from '@lucide/vue';
import { computed, onUnmounted, ref } from 'vue';
import AdminSidebarNav from '@/components/admin/AdminSidebarNav.vue';
import FlashMessage from '@/components/admin/FlashMessage.vue';
import AppLogoIcon from '@/components/AppLogoIcon.vue';
import { Avatar, AvatarFallback } from '@/components/ui/avatar';
import { Button } from '@/components/ui/button';
import {
    DropdownMenu,
    DropdownMenuContent,
    DropdownMenuItem,
    DropdownMenuLabel,
    DropdownMenuSeparator,
    DropdownMenuTrigger,
} from '@/components/ui/dropdown-menu';
import {
    Sheet,
    SheetContent,
    SheetDescription,
    SheetTitle,
} from '@/components/ui/sheet';
import { useInitials } from '@/composables/useInitials';
import { route } from '@/lib/route';

defineProps({
    title: { type: String, required: true },
});

const page = usePage();
const { getInitials } = useInitials();

const user = computed(() => page.props.auth.user);
const storeName = computed(() => page.props.settings.store_name);

const drawerOpen = ref(false);

// Close the mobile drawer after navigating.
onUnmounted(
    router.on('navigate', () => {
        drawerOpen.value = false;
    }),
);

function handleLogout() {
    router.flushAll();
}
</script>

<template>
    <Head :title="title" />

    <div
        class="min-h-svh bg-gradient-to-b from-violet-50/60 to-white dark:from-transparent dark:to-transparent"
    >
        <!-- Desktop sidebar -->
        <aside
            class="fixed inset-y-0 left-0 z-30 hidden w-64 flex-col gap-6 border-r border-violet-100 bg-sidebar p-4 lg:flex dark:border-white/10"
        >
            <div class="flex h-10 items-center gap-3 px-2">
                <span
                    class="flex size-9 shrink-0 items-center justify-center rounded-lg bg-violet-600 text-white shadow-sm"
                >
                    <AppLogoIcon class="size-5 fill-current" />
                </span>
                <span
                    class="truncate text-sm font-semibold tracking-tight text-gray-900 dark:text-white"
                    >{{ storeName }}</span
                >
            </div>
            <AdminSidebarNav />
        </aside>

        <!-- Mobile drawer -->
        <Sheet v-model:open="drawerOpen">
            <SheetContent
                side="left"
                class="w-64 gap-6 border-violet-100 bg-sidebar p-4 lg:hidden dark:border-white/10"
            >
                <SheetTitle class="flex h-10 items-center gap-3 px-2">
                    <span
                        class="flex size-9 shrink-0 items-center justify-center rounded-lg bg-violet-600 text-white shadow-sm"
                    >
                        <AppLogoIcon class="size-5 fill-current" />
                    </span>
                    <span class="truncate text-sm font-semibold">{{
                        storeName
                    }}</span>
                </SheetTitle>
                <SheetDescription class="sr-only">
                    Admin navigation
                </SheetDescription>
                <AdminSidebarNav />
            </SheetContent>
        </Sheet>

        <div class="flex min-h-svh min-w-0 flex-col lg:pl-64">
            <header
                class="sticky top-0 z-20 flex h-16 items-center gap-3 border-b border-violet-100 bg-white/80 px-4 backdrop-blur sm:px-6 lg:px-8 dark:border-white/10 dark:bg-background/80"
            >
                <Button
                    variant="ghost"
                    size="icon"
                    class="lg:hidden"
                    aria-label="Open navigation"
                    @click="drawerOpen = true"
                >
                    <Menu class="size-5" />
                </Button>

                <h2
                    class="min-w-0 flex-1 truncate text-base font-semibold tracking-tight text-gray-900 dark:text-white"
                >
                    {{ title }}
                </h2>

                <span
                    class="hidden max-w-48 truncate text-sm text-gray-500 sm:inline"
                    >{{ storeName }}</span
                >

                <DropdownMenu>
                    <DropdownMenuTrigger as-child>
                        <Button
                            variant="ghost"
                            class="h-10 gap-2 rounded-full px-1 sm:pr-3"
                            aria-label="Account menu"
                            data-test="account-menu"
                        >
                            <Avatar class="size-8">
                                <AvatarFallback
                                    class="bg-violet-100 text-xs font-semibold text-violet-700"
                                >
                                    {{ getInitials(user.name) }}
                                </AvatarFallback>
                            </Avatar>
                            <span
                                class="hidden max-w-32 truncate text-sm font-medium sm:inline"
                                >{{ user.name }}</span
                            >
                        </Button>
                    </DropdownMenuTrigger>
                    <DropdownMenuContent align="end" class="w-56">
                        <DropdownMenuLabel class="font-normal">
                            <p class="truncate text-sm font-medium">
                                {{ user.name }}
                            </p>
                            <p class="truncate text-xs text-muted-foreground">
                                {{ user.email }}
                            </p>
                        </DropdownMenuLabel>
                        <DropdownMenuSeparator />
                        <DropdownMenuItem as-child>
                            <Link
                                href="/admin/settings"
                                class="w-full cursor-pointer"
                            >
                                <Settings class="mr-2 size-4" />
                                Settings
                            </Link>
                        </DropdownMenuItem>
                        <DropdownMenuItem as-child>
                            <Link
                                :href="route('logout')"
                                method="post"
                                as="button"
                                class="w-full cursor-pointer"
                                data-test="logout-button"
                                @click="handleLogout"
                            >
                                <LogOut class="mr-2 size-4" />
                                Log out
                            </Link>
                        </DropdownMenuItem>
                    </DropdownMenuContent>
                </DropdownMenu>
            </header>

            <main
                class="mx-auto w-full max-w-7xl min-w-0 flex-1 px-4 py-8 sm:px-6 lg:px-8"
            >
                <slot />
            </main>
        </div>

        <FlashMessage />
    </div>
</template>
