<script setup>
import PageHeader from '@/components/admin/PageHeader.vue';
import UserEditForm from '@/components/admin/UserEditForm.vue';
import AdminLayout from '@/layouts/AdminLayout.vue';

defineProps({
    user: { type: Object, required: true },
});
</script>

<template>
    <AdminLayout title="Edit seller">
        <PageHeader title="Edit seller" :subtitle="user.name" />
        <UserEditForm :user="user" base-url="/admin/sellers" with-shop />
    </AdminLayout>
</template>
