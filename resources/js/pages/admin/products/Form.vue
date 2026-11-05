<script setup>
import { cardClass } from '@/lib/adminClasses';
import { Link, useForm } from '@inertiajs/vue3';
import { ImagePlus, RotateCcw, X } from '@lucide/vue';
import { computed, onBeforeUnmount, ref } from 'vue';
import PageHeader from '@/components/admin/PageHeader.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import AdminLayout from '@/layouts/AdminLayout.vue';

const MAX_IMAGES = 5;

const props = defineProps({
    product: { type: [Object, null], required: true },
    categories: { type: Array, required: true },
    sellers: { type: Array, required: true },
});

const isEdit = computed(() => props.product !== null);

const form = useForm({
    name: props.product?.name ?? '',
    description: props.product?.description ?? '',
    category_id: props.product?.category_id ?? '',
    seller_id: props.product?.seller_id ?? '',
    sku: props.product?.sku ?? '',
    price: props.product?.price ?? '',
    stock: props.product?.stock ?? 0,
    status: props.product?.status ?? 'active',
    images: [],
    remove_images: [],
});

const existing = props.product?.images ?? [];
const newPreviews = ref([]);
const fileInput = ref(null);

const keptCount = computed(
    () =>
        existing.filter((i) => !form.remove_images.includes(i.path)).length +
        newPreviews.value.length,
);
const canAddMore = computed(() => keptCount.value < MAX_IMAGES);

function toggleRemove(path) {
    form.remove_images = form.remove_images.includes(path)
        ? form.remove_images.filter((p) => p !== path)
        : [...form.remove_images, path];
}

function addFiles(files) {
    for (const file of Array.from(files ?? [])) {
        if (!canAddMore.value || !file.type.startsWith('image/')) {
            continue;
        }

        newPreviews.value.push({ file, url: URL.createObjectURL(file) });
    }

    form.images = newPreviews.value.map((p) => p.file);

    if (fileInput.value) {
        fileInput.value.value = '';
    }
}

function removeNew(index) {
    URL.revokeObjectURL(newPreviews.value[index].url);
    newPreviews.value.splice(index, 1);
    form.images = newPreviews.value.map((p) => p.file);
}

function onDrop(event) {
    addFiles(event.dataTransfer?.files ?? null);
}

onBeforeUnmount(() =>
    newPreviews.value.forEach((p) => URL.revokeObjectURL(p.url)),
);

const imageFileErrors = computed(() =>
    Object.entries(form.errors)
        .filter(([key]) => /^(images|remove_images)\./.test(key))
        .map(([, message]) => message),
);

function submit() {
    if (props.product) {
        // PUT with files needs method spoofing to be parsed by PHP.
        form.transform((d) => ({ ...d, _method: 'put' })).post(
            `/admin/products/${props.product.id}`,
            { forceFormData: true, preserveScroll: true },
        );
    } else {
        form.post('/admin/products', {
            forceFormData: true,
            preserveScroll: true,
        });
    }
}

const fieldClass =
    'rounded-lg focus-visible:border-violet-500 focus-visible:ring-violet-500/30';
const selectClass =
    'h-9 w-full rounded-lg border border-input bg-card px-3 text-sm shadow-xs outline-none focus-visible:border-violet-500 focus-visible:ring-[3px] focus-visible:ring-violet-500/30';
</script>

<template>
    <AdminLayout :title="isEdit ? 'Edit product' : 'New product'">
        <PageHeader
            :title="isEdit ? 'Edit product' : 'New product'"
            :subtitle="
                isEdit
                    ? 'Update details, pricing and photos.'
                    : 'Add a product to your catalog.'
            "
        />

        <form class="space-y-6 pb-24" @submit.prevent="submit">
            <section :class="cardClass">
                <h2 class="text-base font-semibold text-foreground">
                    Basic information
                </h2>
                <p class="mb-5 text-sm text-muted-foreground">
                    The name and description customers will see.
                </p>
                <div class="grid gap-5 md:grid-cols-2">
                    <div class="space-y-2 md:col-span-2">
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
                    <div class="space-y-2 md:col-span-2">
                        <Label for="description" class="text-gray-700"
                            >Description</Label
                        >
                        <textarea
                            id="description"
                            v-model="form.description"
                            rows="4"
                            class="w-full rounded-lg border border-input bg-card px-3 py-2 text-sm shadow-xs outline-none focus-visible:border-violet-500 focus-visible:ring-[3px] focus-visible:ring-violet-500/30"
                        />
                        <p
                            v-if="form.errors.description"
                            class="text-sm text-red-600"
                        >
                            {{ form.errors.description }}
                        </p>
                    </div>
                    <div class="space-y-2">
                        <Label for="category_id" class="text-gray-700"
                            >Category</Label
                        >
                        <select
                            id="category_id"
                            v-model="form.category_id"
                            :class="selectClass"
                        >
                            <option value="">No category</option>
                            <option
                                v-for="c in categories"
                                :key="c.id"
                                :value="c.id"
                            >
                                {{ c.name }}
                            </option>
                        </select>
                        <p
                            v-if="form.errors.category_id"
                            class="text-sm text-red-600"
                        >
                            {{ form.errors.category_id }}
                        </p>
                    </div>
                    <div class="space-y-2">
                        <Label for="seller_id" class="text-gray-700"
                            >Seller</Label
                        >
                        <select
                            id="seller_id"
                            v-model="form.seller_id"
                            :class="selectClass"
                        >
                            <option value="">No seller (store product)</option>
                            <option
                                v-for="s in sellers"
                                :key="s.id"
                                :value="s.id"
                            >
                                {{ s.name }}
                            </option>
                        </select>
                        <p
                            v-if="form.errors.seller_id"
                            class="text-sm text-red-600"
                        >
                            {{ form.errors.seller_id }}
                        </p>
                    </div>
                </div>
            </section>

            <section :class="cardClass">
                <h2 class="text-base font-semibold text-foreground">
                    Pricing and inventory
                </h2>
                <p class="mb-5 text-sm text-muted-foreground">
                    SKU must be unique, including deleted products.
                </p>
                <div class="grid gap-5 md:grid-cols-2">
                    <div class="space-y-2">
                        <Label for="sku" class="text-gray-700">SKU</Label>
                        <Input
                            id="sku"
                            v-model="form.sku"
                            :class="fieldClass"
                            required
                        />
                        <p v-if="form.errors.sku" class="text-sm text-red-600">
                            {{ form.errors.sku }}
                        </p>
                    </div>
                    <div class="space-y-2">
                        <Label for="status" class="text-gray-700">Status</Label>
                        <select
                            id="status"
                            v-model="form.status"
                            :class="selectClass"
                        >
                            <option value="active">Active</option>
                            <option value="inactive">Inactive</option>
                        </select>
                        <p
                            v-if="form.errors.status"
                            class="text-sm text-red-600"
                        >
                            {{ form.errors.status }}
                        </p>
                    </div>
                    <div class="space-y-2">
                        <Label for="price" class="text-gray-700">Price</Label>
                        <Input
                            id="price"
                            v-model="form.price"
                            type="number"
                            min="0"
                            step="0.01"
                            class="tabular-nums"
                            :class="fieldClass"
                            required
                        />
                        <p
                            v-if="form.errors.price"
                            class="text-sm text-red-600"
                        >
                            {{ form.errors.price }}
                        </p>
                    </div>
                    <div class="space-y-2">
                        <Label for="stock" class="text-gray-700">Stock</Label>
                        <Input
                            id="stock"
                            v-model="form.stock"
                            type="number"
                            min="0"
                            step="1"
                            class="tabular-nums"
                            :class="fieldClass"
                            required
                        />
                        <p
                            v-if="form.errors.stock"
                            class="text-sm text-red-600"
                        >
                            {{ form.errors.stock }}
                        </p>
                    </div>
                </div>
            </section>

            <section :class="cardClass">
                <h2 class="text-base font-semibold text-foreground">Images</h2>
                <p class="mb-5 text-sm text-muted-foreground">
                    Up to {{ MAX_IMAGES }} images, 2 MB each. The first one is
                    the cover.
                </p>

                <ul
                    v-if="existing.length || newPreviews.length"
                    class="mb-4 grid grid-cols-2 gap-4 sm:grid-cols-3 md:grid-cols-5"
                >
                    <li
                        v-for="image in existing"
                        :key="image.path"
                        class="relative aspect-square overflow-hidden rounded-xl ring-1 ring-violet-100 dark:ring-white/10"
                    >
                        <img
                            :src="image.url"
                            alt="Product image"
                            class="size-full object-cover transition"
                            :class="{
                                'opacity-40 grayscale':
                                    form.remove_images.includes(image.path),
                            }"
                        />
                        <button
                            type="button"
                            class="absolute top-2 right-2 inline-flex size-7 items-center justify-center rounded-full bg-white/90 text-gray-700 shadow-sm ring-1 ring-gray-200 hover:bg-white focus-visible:ring-2 focus-visible:ring-violet-500 focus-visible:outline-none"
                            :aria-label="
                                form.remove_images.includes(image.path)
                                    ? 'Keep image'
                                    : 'Remove image'
                            "
                            :aria-pressed="
                                form.remove_images.includes(image.path)
                            "
                            @click="toggleRemove(image.path)"
                        >
                            <RotateCcw
                                v-if="form.remove_images.includes(image.path)"
                                class="size-4"
                            />
                            <X v-else class="size-4" />
                        </button>
                        <span
                            v-if="form.remove_images.includes(image.path)"
                            class="absolute inset-x-0 bottom-0 bg-red-600/90 py-1 text-center text-xs font-medium text-white"
                            >Will be removed</span
                        >
                    </li>
                    <li
                        v-for="(preview, index) in newPreviews"
                        :key="preview.url"
                        class="relative aspect-square overflow-hidden rounded-xl ring-1 ring-violet-200"
                    >
                        <img
                            :src="preview.url"
                            alt="New image preview"
                            class="size-full object-cover"
                        />
                        <button
                            type="button"
                            class="absolute top-2 right-2 inline-flex size-7 items-center justify-center rounded-full bg-white/90 text-gray-700 shadow-sm ring-1 ring-gray-200 hover:bg-white focus-visible:ring-2 focus-visible:ring-violet-500 focus-visible:outline-none"
                            aria-label="Discard new image"
                            @click="removeNew(index)"
                        >
                            <X class="size-4" />
                        </button>
                        <span
                            class="absolute inset-x-0 bottom-0 bg-violet-600/90 py-1 text-center text-xs font-medium text-white"
                            >New</span
                        >
                    </li>
                </ul>

                <label
                    v-if="canAddMore"
                    for="images"
                    class="flex cursor-pointer flex-col items-center justify-center gap-2 rounded-xl border-2 border-dashed border-violet-200 bg-violet-50/40 px-6 py-8 text-center transition focus-within:ring-2 focus-within:ring-violet-500 hover:border-violet-400 hover:bg-violet-50"
                    @dragover.prevent
                    @drop.prevent="onDrop"
                >
                    <ImagePlus
                        class="size-8 text-violet-500"
                        aria-hidden="true"
                    />
                    <span class="text-sm font-medium text-gray-700">
                        Drop images here or
                        <span class="text-violet-700">browse</span>
                    </span>
                    <span class="text-xs text-gray-500"
                        >PNG, JPG or WebP up to 2 MB</span
                    >
                    <input
                        id="images"
                        ref="fileInput"
                        type="file"
                        accept="image/*"
                        multiple
                        class="sr-only"
                        @change="addFiles($event.target.files)"
                    />
                </label>
                <p v-else class="text-sm text-gray-500">
                    Image limit reached. Remove one to add another.
                </p>

                <p v-if="form.errors.images" class="mt-3 text-sm text-red-600">
                    {{ form.errors.images }}
                </p>
                <p
                    v-for="message in imageFileErrors"
                    :key="message"
                    class="mt-3 text-sm text-red-600"
                >
                    {{ message }}
                </p>
            </section>

            <div
                class="fixed inset-x-0 bottom-0 z-20 border-t border-violet-100 bg-white/90 backdrop-blur lg:left-64 dark:border-white/10 dark:bg-background/90"
            >
                <div
                    class="mx-auto flex max-w-7xl items-center justify-end gap-3 px-4 py-3 sm:px-6 lg:px-8"
                >
                    <Button as-child variant="outline">
                        <Link href="/admin/products">Cancel</Link>
                    </Button>
                    <Button type="submit" :disabled="form.processing">
                        {{ isEdit ? 'Save changes' : 'Create product' }}
                    </Button>
                </div>
            </div>
        </form>
    </AdminLayout>
</template>
