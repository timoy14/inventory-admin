<script setup>
import { useForm } from '@inertiajs/vue3';
import { Pencil, Plus, Trash2 } from '@lucide/vue';
import { ref } from 'vue';
import DataTable from '@/components/admin/DataTable.vue';
import PageHeader from '@/components/admin/PageHeader.vue';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import AdminLayout from '@/layouts/AdminLayout.vue';

defineProps({
    categories: { type: Array, required: true },
});

const columns = [
    { key: 'name', label: 'Name' },
    { key: 'slug', label: 'Slug' },
    { key: 'products_count', label: 'Products', align: 'right' },
    { key: 'actions', label: '', align: 'right' },
];

const createForm = useForm({ name: '' });

function create() {
    createForm.post('/admin/categories', {
        preserveScroll: true,
        onSuccess: () => createForm.reset(),
    });
}

const editing = ref(null);
const editOpen = ref(false);
const editForm = useForm({ name: '' });

function startEdit(category) {
    editing.value = category;
    editForm.name = category.name;
    editForm.clearErrors();
    editOpen.value = true;
}

function saveEdit() {
    if (!editing.value) {
        return;
    }

    editForm.put(`/admin/categories/${editing.value.id}`, {
        preserveScroll: true,
        onSuccess: () => (editOpen.value = false),
    });
}

const deleting = ref(null);
const deleteOpen = ref(false);
const deleteForm = useForm({});

function startDelete(category) {
    deleting.value = category;
    deleteOpen.value = true;
}

function confirmDelete() {
    if (!deleting.value) {
        return;
    }

    deleteForm.delete(`/admin/categories/${deleting.value.id}`, {
        preserveScroll: true,
        onSuccess: () => (deleteOpen.value = false),
    });
}
</script>

<template>
    <AdminLayout title="Categories">
        <PageHeader
            title="Categories"
            subtitle="Group products so they are easier to browse."
        />

        <form
            class="mb-6 rounded-xl bg-card p-5 shadow-sm ring-1 ring-violet-100 dark:ring-white/10"
            @submit.prevent="create"
        >
            <Label for="new-category" class="text-gray-700">New category</Label>
            <div class="mt-2 flex flex-col gap-3 sm:flex-row">
                <Input
                    id="new-category"
                    v-model="createForm.name"
                    placeholder="e.g. Home decor"
                    class="rounded-lg sm:max-w-sm"
                    :aria-invalid="!!createForm.errors.name"
                />
                <Button type="submit" :disabled="createForm.processing">
                    <Plus aria-hidden="true" /> Add category
                </Button>
            </div>
            <p v-if="createForm.errors.name" class="mt-2 text-sm text-red-600">
                {{ createForm.errors.name }}
            </p>
        </form>

        <DataTable
            :columns="columns"
            :rows="categories"
            empty-title="No categories yet"
            empty-hint="Add your first category above."
        >
            <template #cell-name="{ row }">
                <span class="font-medium">{{ row.name }}</span>
            </template>
            <template #cell-slug="{ row }">
                <span class="text-muted-foreground">{{ row.slug }}</span>
            </template>
            <template #cell-actions="{ row }">
                <div class="flex justify-end gap-1">
                    <Button
                        variant="ghost"
                        size="icon-sm"
                        :aria-label="`Edit ${row.name}`"
                        @click="startEdit(row)"
                    >
                        <Pencil />
                    </Button>
                    <Button
                        variant="ghost"
                        size="icon-sm"
                        class="text-red-600 hover:text-red-700"
                        :aria-label="`Delete ${row.name}`"
                        @click="startDelete(row)"
                    >
                        <Trash2 />
                    </Button>
                </div>
            </template>
        </DataTable>

        <Dialog v-model:open="editOpen">
            <DialogContent>
                <form class="space-y-4" @submit.prevent="saveEdit">
                    <DialogHeader>
                        <DialogTitle>Edit category</DialogTitle>
                        <DialogDescription>
                            Renaming also updates the category slug.
                        </DialogDescription>
                    </DialogHeader>
                    <div class="space-y-2">
                        <Label for="edit-category" class="text-gray-700"
                            >Name</Label
                        >
                        <Input
                            id="edit-category"
                            v-model="editForm.name"
                            class="rounded-lg"
                            :aria-invalid="!!editForm.errors.name"
                        />
                        <p
                            v-if="editForm.errors.name"
                            class="text-sm text-red-600"
                        >
                            {{ editForm.errors.name }}
                        </p>
                    </div>
                    <DialogFooter>
                        <Button
                            type="button"
                            variant="outline"
                            @click="editOpen = false"
                            >Cancel</Button
                        >
                        <Button type="submit" :disabled="editForm.processing"
                            >Save</Button
                        >
                    </DialogFooter>
                </form>
            </DialogContent>
        </Dialog>

        <Dialog v-model:open="deleteOpen">
            <DialogContent>
                <DialogHeader>
                    <DialogTitle>Delete category</DialogTitle>
                    <DialogDescription>
                        Delete "{{ deleting?.name }}"? Its
                        {{ deleting?.products_count ?? 0 }} product(s) will be
                        kept but left without a category.
                    </DialogDescription>
                </DialogHeader>
                <DialogFooter>
                    <Button variant="outline" @click="deleteOpen = false"
                        >Cancel</Button
                    >
                    <Button
                        variant="destructive"
                        :disabled="deleteForm.processing"
                        @click="confirmDelete"
                        >Delete</Button
                    >
                </DialogFooter>
            </DialogContent>
        </Dialog>
    </AdminLayout>
</template>
