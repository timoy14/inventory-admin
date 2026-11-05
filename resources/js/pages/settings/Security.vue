<script setup>
import { Form } from '@inertiajs/vue3';
import SettingsShell from '@/components/admin/SettingsShell.vue';
import Heading from '@/components/Heading.vue';
import InputError from '@/components/InputError.vue';
import PasswordInput from '@/components/PasswordInput.vue';
import { Button } from '@/components/ui/button';
import { Label } from '@/components/ui/label';
import ManageTwoFactor from '@/components/ManageTwoFactor.vue';
import { route } from '@/lib/route';

const props = defineProps({
    passwordRules: { type: String, required: true },
    canManageTwoFactor: Boolean,
    requiresConfirmation: Boolean,
    twoFactorEnabled: Boolean,
});
</script>

<template>
    <SettingsShell
        title="Security"
        subtitle="Password and two-factor authentication."
    >
        <div class="space-y-6">
            <div
                class="max-w-2xl rounded-xl bg-card p-5 shadow-sm ring-1 ring-violet-100 sm:p-6 dark:ring-white/10"
            >
                <div class="space-y-6">
                    <Heading
                        variant="small"
                        title="Update password"
                        description="Ensure your account is using a long, random password to stay secure"
                    />

                    <Form
                        :action="route('user-password.update')"
                        method="put"
                        :options="{
                            preserveScroll: true,
                        }"
                        reset-on-success
                        :reset-on-error="[
                            'password',
                            'password_confirmation',
                            'current_password',
                        ]"
                        class="space-y-6"
                        v-slot="{ errors, processing }"
                    >
                        <div class="grid gap-2">
                            <Label for="current_password"
                                >Current password</Label
                            >
                            <PasswordInput
                                id="current_password"
                                name="current_password"
                                class="mt-1 block w-full"
                                autocomplete="current-password"
                                placeholder="Current password"
                            />
                            <InputError :message="errors.current_password" />
                        </div>

                        <div class="grid gap-2">
                            <Label for="password">New password</Label>
                            <PasswordInput
                                id="password"
                                name="password"
                                class="mt-1 block w-full"
                                autocomplete="new-password"
                                placeholder="New password"
                                :passwordrules="props.passwordRules"
                            />
                            <InputError :message="errors.password" />
                        </div>

                        <div class="grid gap-2">
                            <Label for="password_confirmation"
                                >Confirm password</Label
                            >
                            <PasswordInput
                                id="password_confirmation"
                                name="password_confirmation"
                                class="mt-1 block w-full"
                                autocomplete="new-password"
                                placeholder="Confirm password"
                                :passwordrules="props.passwordRules"
                            />
                            <InputError
                                :message="errors.password_confirmation"
                            />
                        </div>

                        <div class="flex items-center gap-4">
                            <Button
                                :disabled="processing"
                                data-test="update-password-button"
                            >
                                Save
                            </Button>
                        </div>
                    </Form>
                </div>
            </div>
        </div>

        <div
            v-if="canManageTwoFactor"
            class="mt-6 max-w-2xl rounded-xl bg-card p-5 shadow-sm ring-1 ring-violet-100 sm:p-6 dark:ring-white/10"
        >
            <ManageTwoFactor
                :canManageTwoFactor="canManageTwoFactor"
                :requiresConfirmation="requiresConfirmation"
                :twoFactorEnabled="twoFactorEnabled"
            />
        </div>
    </SettingsShell>
</template>
