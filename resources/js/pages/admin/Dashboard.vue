<script setup lang="ts">
import ShelfFlowLayout from '@/layouts/ShelfFlowLayout.vue';
import { type BreadcrumbItem } from '@/types';
import { Head } from '@inertiajs/vue3';

const breadcrumbs: BreadcrumbItem[] = [
    {
        title: 'Admin',
    },
    {
        title: 'Dashboard',
        href: route('admin.dashboard'),
    },
];
</script>

<template>
    <Head title="Admin Dashboard" />

    <ShelfFlowLayout title="Admin Dashboard" :breadcrumbs="breadcrumbs">
        <div class="rounded-xl border border-slate-200 bg-[#FFFFFF] p-6 shadow-xs">
            <h2 class="text-lg font-semibold text-[#0F172A]">Welcome to ShelfFlow Admin</h2>
            <p class="mt-2 text-sm text-slate-600">
                Library management modules will appear here as they are implemented.
            </p>
        </div>
    </ShelfFlowLayout>
</template>
