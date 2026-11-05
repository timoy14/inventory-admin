<script setup>
import { cardClass } from '@/lib/adminClasses';
import { useForm } from '@inertiajs/vue3';
import SettingsShell from '@/components/admin/SettingsShell.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';

const props = defineProps({
    values: { type: Object, required: true },
});

const form = useForm({
    store_name: props.values.store_name,
    currency_code: props.values.currency_code,
    currency_symbol: props.values.currency_symbol,
    low_stock_threshold: props.values.low_stock_threshold,
    test_mode_message: props.values.test_mode_message,
});

function submit() {
    form.put('/admin/settings', { preserveScroll: true });
}

const fieldClass =
    'rounded-lg focus-visible:border-violet-500 focus-visible:ring-violet-500/30';
</script>

<template>
    <SettingsShell
        title="Settings"
        subtitle="Store details, inventory rules and your admin account."
    >
        <form class="space-y-6 pb-24" @submit.prevent="submit">
            <section :class="cardClass">
                <h2 class="text-base font-semibold text-foreground">Store</h2>
                <p class="mb-5 text-sm text-muted-foreground">
                    How your store is named and how prices are shown.
                </p>
                <div class="grid gap-5 md:grid-cols-2">
                    <div class="space-y-2 md:col-span-2">
                        <Label for="store_name" class="text-gray-700"
                            >Store name</Label
                        >
                        <Input
                            id="store_name"
                            v-model="form.store_name"
                            :class="fieldClass"
                            maxlength="100"
                            required
                        />
                        <p
                            v-if="form.errors.store_name"
                            class="text-sm text-red-600"
                        >
                            {{ form.errors.store_name }}
                        </p>
                    </div>
                    <div class="space-y-2">
                        <Label for="currency_code" class="text-gray-700"
                            >Currency code</Label
                        >
                        <Input
                            id="currency_code"
                            v-model="form.currency_code"
                            :class="[fieldClass, 'uppercase']"
                            maxlength="3"
                            placeholder="USD"
                            required
                        />
                        <p class="text-xs text-muted-foreground">
                            Three uppercase letters, for example USD.
                        </p>
                        <p
                            v-if="form.errors.currency_code"
                            class="text-sm text-red-600"
                        >
                            {{ form.errors.currency_code }}
                        </p>
                    </div>
                    <div class="space-y-2">
                        <Label for="currency_symbol" class="text-gray-700"
                            >Currency symbol</Label
                        >
                        <Input
                            id="currency_symbol"
                            v-model="form.currency_symbol"
                            :class="fieldClass"
                            maxlength="5"
                            placeholder="$"
                            required
                        />
                        <p
                            v-if="form.errors.currency_symbol"
                            class="text-sm text-red-600"
                        >
                            {{ form.errors.currency_symbol }}
                        </p>
                    </div>
                </div>
            </section>

            <section :class="cardClass">
                <h2 class="text-base font-semibold text-foreground">
                    Inventory
                </h2>
                <p class="mb-5 text-sm text-muted-foreground">
                    Products at or below this stock level are flagged as low.
                </p>
                <div class="grid gap-5 md:grid-cols-2">
                    <div class="space-y-2">
                        <Label for="low_stock_threshold" class="text-gray-700"
                            >Low-stock threshold</Label
                        >
                        <Input
                            id="low_stock_threshold"
                            v-model.number="form.low_stock_threshold"
                            type="number"
                            min="0"
                            max="1000"
                            :class="[fieldClass, 'tabular-nums']"
                            required
                        />
                        <p
                            v-if="form.errors.low_stock_threshold"
                            class="text-sm text-red-600"
                        >
                            {{ form.errors.low_stock_threshold }}
                        </p>
                    </div>
                </div>
            </section>

            <section :class="cardClass">
                <h2 class="text-base font-semibold text-foreground">
                    Checkout
                </h2>
                <p class="mb-5 text-sm text-muted-foreground">
                    The mobile app shows this message to customers on checkout.
                </p>
                <div class="space-y-2">
                    <Label for="test_mode_message" class="text-gray-700"
                        >Test-mode message</Label
                    >
                    <textarea
                        id="test_mode_message"
                        v-model="form.test_mode_message"
                        rows="3"
                        maxlength="500"
                        required
                        class="w-full rounded-lg border border-input bg-card px-3 py-2 text-sm shadow-xs outline-none focus-visible:border-violet-500 focus-visible:ring-[3px] focus-visible:ring-violet-500/30"
                    />
                    <p
                        v-if="form.errors.test_mode_message"
                        class="text-sm text-red-600"
                    >
                        {{ form.errors.test_mode_message }}
                    </p>
                </div>
            </section>

            <div
                class="fixed inset-x-0 bottom-0 z-20 border-t border-violet-100 bg-white/90 backdrop-blur lg:left-64 dark:border-white/10 dark:bg-background/90"
            >
                <div
                    class="mx-auto flex max-w-7xl items-center justify-end gap-3 px-4 py-3 sm:px-6 lg:px-8"
                >
                    <Button
                        type="button"
                        variant="outline"
                        :disabled="!form.isDirty || form.processing"
                        @click="form.reset()"
                    >
                        Reset
                    </Button>
                    <Button type="submit" :disabled="form.processing">
                        Save settings
                    </Button>
                </div>
            </div>
        </form>
    </SettingsShell>
</template>
