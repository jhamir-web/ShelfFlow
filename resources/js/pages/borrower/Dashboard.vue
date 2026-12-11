<script setup lang="ts">
import ShelfFlowLayout from '@/layouts/ShelfFlowLayout.vue';
import { type BreadcrumbItem } from '@/types';
import { Head } from '@inertiajs/vue3';

const breadcrumbs: BreadcrumbItem[] = [
    {
        title: 'Borrower',
    },
    {
        title: 'Dashboard',
        href: route('borrower.dashboard'),
    },
];
</script>

<template>
    <Head title="Borrower Dashboard" />

    <ShelfFlowLayout title="Borrower Dashboard" :breadcrumbs="breadcrumbs">
        <div class="rounded-xl border border-slate-200 bg-[#FFFFFF] p-6 shadow-xs">
            <h2 class="text-lg font-semibold text-[#0F172A]">Welcome to ShelfFlow</h2>
            <p class="mt-2 text-sm text-slate-600">
                Browse books, manage your borrowings, and track due dates from your borrower portal.
            </p>
        </div>
    </ShelfFlowLayout>
</template>
