<script setup>
import AppearanceTabs from '@/components/AppearanceTabs.vue';
import SettingsShell from '@/components/admin/SettingsShell.vue';
import Heading from '@/components/Heading.vue';
</script>

<template>
    <SettingsShell
        title="Appearance"
        subtitle="Choose how the admin panel looks to you."
    >
        <div
            class="max-w-2xl rounded-xl bg-card p-5 shadow-sm ring-1 ring-violet-100 sm:p-6 dark:ring-white/10"
        >
            <Heading
                variant="small"
                title="Appearance settings"
                description="Update the appearance settings for your account"
            />
            <AppearanceTabs />
        </div>
    </SettingsShell>
</template>
