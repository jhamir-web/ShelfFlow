<script setup lang="ts">
import AppLayout from '@/layouts/AppLayout.vue';
import { type BreadcrumbItem } from '@/types';
import { Head } from '@inertiajs/vue3';

const breadcrumbs: BreadcrumbItem[] = [
    {
        title: 'Borrower Dashboard',
        href: '/borrower/dashboard',
    },
];
</script>

<template>
    <Head title="Borrower Dashboard" />

    <AppLayout :breadcrumbs="breadcrumbs">
        <div class="flex h-full flex-1 flex-col gap-4 rounded-xl p-4">
            <div class="rounded-xl border border-sidebar-border/70 p-6 dark:border-sidebar-border">
                <h1 class="text-xl font-semibold">Borrower Dashboard</h1>
                <p class="mt-2 text-sm text-muted-foreground">
                    ShelfFlow Library Management System — Borrower portal placeholder.
                </p>
            </div>
        </div>
    </AppLayout>
</template>
