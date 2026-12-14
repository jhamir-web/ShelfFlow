<script setup lang="ts">
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import ShelfFlowLayout from '@/layouts/ShelfFlowLayout.vue';
import type { BreadcrumbItem } from '@/types';
import { Head, useForm } from '@inertiajs/vue3';

interface Props {
    settings: {
        borrowing_period_days: number;
        max_active_borrowings: number;
        fine_rate_per_working_day: number;
    };
}

const props = defineProps<Props>();

const breadcrumbs: BreadcrumbItem[] = [
    { title: 'Admin', href: route('admin.dashboard') },
    { title: 'System Settings', href: route('admin.settings.edit') },
];

const form = useForm({
    borrowing_period_days: props.settings.borrowing_period_days,
    max_active_borrowings: props.settings.max_active_borrowings,
    fine_rate_per_working_day: props.settings.fine_rate_per_working_day,
});

const saveSettings = () => {
    form.put(route('admin.settings.update'), { preserveScroll: true });
};
</script>

<template>
    <Head title="System Settings" />

    <ShelfFlowLayout title="System Settings" :breadcrumbs="breadcrumbs">
        <div class="mx-auto max-w-3xl space-y-6">
            <section class="shelf-surface p-4 sm:p-6">
                <div class="mb-6">
                    <h2 class="text-lg font-semibold text-[#0F172A]">Library borrowing rules</h2>
                    <p class="mt-1 text-sm text-slate-600">
                        These values are used when approving loans and calculating overdue fines. Changes apply to new approvals and future return assessments.
                    </p>
                </div>

                <form @submit.prevent="saveSettings" class="space-y-5">
                    <div class="grid gap-2">
                        <Label for="borrowing-period-days">Borrowing period (working days)</Label>
                        <Input
                            id="borrowing-period-days"
                            v-model.number="form.borrowing_period_days"
                            type="number"
                            min="1"
                            max="30"
                            required
                            class="w-full max-w-sm"
                        />
                        <p class="text-xs text-slate-500">The due date excludes the issuance date, Saturdays, and Sundays.</p>
                        <InputError :message="form.errors.borrowing_period_days" />
                    </div>

                    <div class="grid gap-2">
                        <Label for="max-active-borrowings">Maximum active books per borrower</Label>
                        <Input
                            id="max-active-borrowings"
                            v-model.number="form.max_active_borrowings"
                            type="number"
                            min="1"
                            max="20"
                            required
                            class="w-full max-w-sm"
                        />
                        <InputError :message="form.errors.max_active_borrowings" />
                    </div>

                    <div class="grid gap-2">
                        <Label for="fine-rate-per-working-day">Overdue fine per working day (₱)</Label>
                        <Input
                            id="fine-rate-per-working-day"
                            v-model.number="form.fine_rate_per_working_day"
                            type="number"
                            min="0"
                            max="10000"
                            step="0.01"
                            required
                            class="w-full max-w-sm"
                        />
                        <p class="text-xs text-slate-500">The due date and weekends are excluded from overdue-day totals.</p>
                        <InputError :message="form.errors.fine_rate_per_working_day" />
                    </div>

                    <div class="flex flex-wrap items-center gap-3 border-t border-slate-100 pt-5">
                        <Button type="submit" :disabled="form.processing" class="bg-[#2563EB] text-white hover:bg-[#1D4ED8]">
                            Save settings
                        </Button>
                        <p v-if="form.recentlySuccessful" role="status" class="text-sm font-medium text-emerald-700">
                            Settings saved.
                        </p>
                    </div>
                </form>
            </section>

            <p class="text-xs leading-relaxed text-slate-500">
                Existing loans and recorded fines are not recalculated when these settings change.
            </p>
        </div>
    </ShelfFlowLayout>
</template>
