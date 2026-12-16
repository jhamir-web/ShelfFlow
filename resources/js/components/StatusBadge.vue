<script setup lang="ts">
import { computed } from 'vue';

const props = defineProps<{
    status: string;
    label?: string;
}>();

const statusStyles: Record<string, string> = {
    pending: 'bg-amber-100 text-amber-800 dark:bg-amber-900/30 dark:text-amber-200',
    requested: 'bg-amber-100 text-amber-800 dark:bg-amber-900/30 dark:text-amber-200',
    approved: 'bg-blue-100 text-blue-800 dark:bg-blue-900/30 dark:text-blue-200',
    active: 'bg-blue-100 text-blue-800 dark:bg-blue-900/30 dark:text-blue-200',
    borrowed: 'bg-blue-100 text-blue-800 dark:bg-blue-900/30 dark:text-blue-200',
    returned: 'bg-emerald-100 text-emerald-800 dark:bg-emerald-900/30 dark:text-emerald-200',
    confirmed: 'bg-emerald-100 text-emerald-800 dark:bg-emerald-900/30 dark:text-emerald-200',
    paid: 'bg-emerald-100 text-emerald-800 dark:bg-emerald-900/30 dark:text-emerald-200',
    good: 'bg-emerald-100 text-emerald-800 dark:bg-emerald-900/30 dark:text-emerald-200',
    rejected: 'bg-red-100 text-red-800 dark:bg-red-900/30 dark:text-red-200',
    lost: 'bg-red-100 text-red-800 dark:bg-red-900/30 dark:text-red-200',
    unpaid: 'bg-red-100 text-red-800 dark:bg-red-900/30 dark:text-red-200',
    overdue: 'bg-red-100 text-red-800 dark:bg-red-900/30 dark:text-red-200',
    on_time: 'bg-emerald-100 text-emerald-800 dark:bg-emerald-900/30 dark:text-emerald-200',
    damaged: 'bg-orange-100 text-orange-800 dark:bg-orange-900/30 dark:text-orange-200',
    partially_paid: 'bg-amber-100 text-amber-800 dark:bg-amber-900/30 dark:text-amber-200',
    partial: 'bg-amber-100 text-amber-800 dark:bg-amber-900/30 dark:text-amber-200',
    cancelled: 'bg-slate-100 text-slate-700 dark:bg-slate-800 dark:text-slate-300',
    none: 'bg-slate-100 text-slate-700 dark:bg-slate-800 dark:text-slate-300',
};

const labels: Record<string, string> = {
    partially_paid: 'Partially Paid',
    partial: 'Partially Paid',
};

const badgeClass = computed(() => statusStyles[props.status.toLowerCase()] ?? statusStyles.none);
const badgeLabel = computed(() => props.label ?? labels[props.status.toLowerCase()] ?? props.status.replaceAll('_', ' '));
</script>

<template>
    <span :class="['inline-flex w-fit items-center rounded-full px-2.5 py-0.5 text-xs font-medium capitalize', badgeClass]">
        {{ badgeLabel }}
    </span>
</template>
