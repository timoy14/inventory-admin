<script setup>
import { router } from '@inertiajs/vue3';
import { computed, ref } from 'vue';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';

const props = defineProps({
    // Status route, e.g. /admin/customers/3/status
    url: { type: String, required: true },
    name: { type: String, required: true },
    status: { type: String, required: true },
    noun: { type: String, default: 'user' },
    size: { type: String, default: 'default' },
    iconOnly: { type: Boolean, default: false },
});

const open = ref(false);
const processing = ref(false);

const suspending = computed(() => props.status !== 'suspended');

function confirm() {
    processing.value = true;
    router.patch(
        props.url,
        { status: suspending.value ? 'suspended' : 'active' },
        {
            preserveScroll: true,
            onSuccess: () => (open.value = false),
            onFinish: () => (processing.value = false),
        },
    );
}
</script>

<template>
    <Button
        :variant="suspending ? 'outline' : 'default'"
        :size="size"
        :class="suspending ? 'text-red-600 hover:text-red-700' : undefined"
        :aria-label="`${suspending ? 'Suspend' : 'Activate'} ${name}`"
        @click="open = true"
    >
        {{ suspending ? 'Suspend' : 'Activate' }}
    </Button>

    <Dialog v-model:open="open">
        <DialogContent>
            <DialogHeader>
                <DialogTitle>
                    {{ suspending ? 'Suspend' : 'Activate' }} {{ noun }}
                </DialogTitle>
                <DialogDescription v-if="suspending">
                    Suspend "{{ name }}"? They will be signed out of the API
                    immediately and cannot sign in until reactivated.
                </DialogDescription>
                <DialogDescription v-else>
                    Reactivate "{{ name }}"? They will be able to sign in again.
                </DialogDescription>
            </DialogHeader>
            <DialogFooter>
                <Button variant="outline" @click="open = false">Cancel</Button>
                <Button
                    :variant="suspending ? 'destructive' : 'default'"
                    :disabled="processing"
                    @click="confirm"
                >
                    {{ suspending ? 'Suspend' : 'Activate' }}
                </Button>
            </DialogFooter>
        </DialogContent>
    </Dialog>
</template>
