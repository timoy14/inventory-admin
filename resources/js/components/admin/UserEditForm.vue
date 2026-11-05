<script setup>
import { Link, useForm } from '@inertiajs/vue3';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';

const props = defineProps({
    user: { type: Object, required: true },
    // Resource base, e.g. /admin/customers
    baseUrl: { type: String, required: true },
    withShop: Boolean,
});

const form = useForm({
    name: props.user.name,
    email: props.user.email,
    phone: props.user.phone ?? '',
    shop_name: props.user.shop_name ?? '',
});

const fieldClass =
    'h-9 w-full rounded-lg border border-input bg-card px-3 text-sm shadow-xs outline-none focus-visible:border-violet-500 focus-visible:ring-[3px] focus-visible:ring-violet-500/30';

function submit() {
    form.transform((d) => {
        const data = {
            name: d.name,
            email: d.email,
            phone: d.phone || null,
        };

        if (props.withShop) {
            data.shop_name = d.shop_name || null;
        }

        return data;
    }).put(`${props.baseUrl}/${props.user.id}`);
}
</script>

<template>
    <form class="space-y-6 pb-24" @submit.prevent="submit">
        <section
            class="rounded-xl bg-card p-5 shadow-sm ring-1 ring-violet-100 sm:p-6 dark:ring-white/10"
        >
            <h2 class="text-base font-semibold text-foreground">Profile</h2>
            <p class="mb-5 text-sm text-muted-foreground">
                Contact details. Status is changed from the detail page.
            </p>
            <div class="grid gap-5 md:grid-cols-2">
                <div class="space-y-2">
                    <Label for="name" class="text-gray-700">Name</Label>
                    <Input
                        id="name"
                        v-model="form.name"
                        :class="fieldClass"
                        required
                    />
                    <p v-if="form.errors.name" class="text-sm text-red-600">
                        {{ form.errors.name }}
                    </p>
                </div>
                <div class="space-y-2">
                    <Label for="email" class="text-gray-700">Email</Label>
                    <Input
                        id="email"
                        v-model="form.email"
                        type="email"
                        :class="fieldClass"
                        required
                    />
                    <p v-if="form.errors.email" class="text-sm text-red-600">
                        {{ form.errors.email }}
                    </p>
                </div>
                <div class="space-y-2">
                    <Label for="phone" class="text-gray-700">Phone</Label>
                    <Input
                        id="phone"
                        v-model="form.phone"
                        :class="fieldClass"
                    />
                    <p v-if="form.errors.phone" class="text-sm text-red-600">
                        {{ form.errors.phone }}
                    </p>
                </div>
                <div v-if="withShop" class="space-y-2">
                    <Label for="shop_name" class="text-gray-700"
                        >Shop name</Label
                    >
                    <Input
                        id="shop_name"
                        v-model="form.shop_name"
                        :class="fieldClass"
                    />
                    <p
                        v-if="form.errors.shop_name"
                        class="text-sm text-red-600"
                    >
                        {{ form.errors.shop_name }}
                    </p>
                </div>
            </div>
        </section>

        <div
            class="fixed inset-x-0 bottom-0 z-20 border-t border-violet-100 bg-white/90 backdrop-blur lg:left-64 dark:border-white/10 dark:bg-background/90"
        >
            <div
                class="mx-auto flex max-w-7xl items-center justify-end gap-3 px-4 py-3 sm:px-6 lg:px-8"
            >
                <Button as-child variant="outline">
                    <Link :href="`${baseUrl}/${user.id}`">Cancel</Link>
                </Button>
                <Button type="submit" :disabled="form.processing">
                    Save changes
                </Button>
            </div>
        </div>
    </form>
</template>
