<script setup lang="ts">
import { Button } from '@/components/ui/button';
import ShelfFlowLayout from '@/layouts/ShelfFlowLayout.vue';
import { type BreadcrumbItem } from '@/types';
import { Head, Link, useForm } from '@inertiajs/vue3';
import { ArrowLeft, LoaderCircle } from 'lucide-vue-next';
import { ref } from 'vue';

interface Props {
    borrower: {
        id: number;
        name: string;
        email: string;
        is_active: boolean;
        created_at: string;
    };
    borrowings: Array<{
        id: number;
        status: string;
        return_status: string;
        condition: string | null;
        due_date: string | null;
        book: { title: string; isbn: string };
    }>;
    fines: Array<{
        id: number;
        overdue_days: number;
        amount: string;
        status: string;
        borrowing: { book: { title: string } };
    }>;
    charges: Array<{
        id: number;
        charge_type: string;
        amount: string;
        reason: string;
        status: string;
        book: { title: string };
    }>;
    summary: {
        activeBorrowings: number;
        pendingRequests: number;
        unpaidFines: number;
        unpaidCharges: number;
    };
}

const props = defineProps<Props>();

const breadcrumbs: BreadcrumbItem[] = [
    { title: 'Admin', href: route('admin.dashboard') },
    { title: 'Borrowers', href: route('admin.borrowers.index') },
    { title: props.borrower.name },
];

const showDeactivateModal = ref(false);
const toggleForm = useForm({});

const handleStatusClick = () => {
    if (props.borrower.is_active) {
        showDeactivateModal.value = true;
    } else {
        toggleForm.post(route('admin.borrowers.toggle-status', props.borrower.id), { preserveScroll: true });
    }
};

const confirmDeactivate = () => {
    toggleForm.post(route('admin.borrowers.toggle-status', props.borrower.id), {
        preserveScroll: true,
        onSuccess: () => {
            showDeactivateModal.value = false;
        },
    });
};
</script>

<template>
    <Head :title="`Borrower: ${borrower.name}`" />

    <ShelfFlowLayout :title="borrower.name" :breadcrumbs="breadcrumbs">
        <div class="space-y-6">
            <div class="shadow-xs flex flex-col gap-4 rounded-xl border border-slate-200 bg-white p-5 sm:flex-row sm:items-center sm:justify-between">
                <div>
                    <div class="flex items-center gap-3">
                        <h2 class="text-lg font-semibold text-[#0F172A]">{{ borrower.name }}</h2>
                        <span
                            :class="[
                                'inline-flex rounded-full px-2.5 py-0.5 text-xs font-medium',
                                borrower.is_active ? 'bg-emerald-50 text-emerald-700' : 'bg-red-50 text-red-700',
                            ]"
                        >
                            {{ borrower.is_active ? 'Active' : 'Deactivated' }}
                        </span>
                    </div>
                    <p class="mt-1 text-sm text-slate-500">{{ borrower.email }}</p>
                </div>

                <div class="flex items-center gap-2">
                    <Link
                        :href="route('admin.borrowers.index')"
                        class="inline-flex h-9 items-center gap-1.5 rounded-lg border border-slate-200 px-3 text-xs font-medium text-slate-700 hover:bg-slate-100"
                    >
                        <ArrowLeft class="h-3.5 w-3.5" />
                        Back
                    </Link>
                    <Button
                        type="button"
                        size="sm"
                        :disabled="toggleForm.processing"
                        @click="handleStatusClick"
                        :class="borrower.is_active ? 'bg-red-600 text-white hover:bg-red-700' : 'bg-emerald-600 text-white hover:bg-emerald-700'"
                    >
                        {{ borrower.is_active ? 'Deactivate Account' : 'Activate Account' }}
                    </Button>
                </div>
            </div>

            <div class="grid gap-4 sm:grid-cols-4">
                <div class="shadow-xs rounded-xl border border-slate-200 bg-white p-4">
                    <p class="text-xs text-slate-500">Active Borrowings</p>
                    <p class="mt-1 text-xl font-bold text-[#0F172A]">{{ summary.activeBorrowings }}</p>
                </div>
                <div class="shadow-xs rounded-xl border border-slate-200 bg-white p-4">
                    <p class="text-xs text-slate-500">Pending Requests</p>
                    <p class="mt-1 text-xl font-bold text-[#0F172A]">{{ summary.pendingRequests }}</p>
                </div>
                <div class="shadow-xs rounded-xl border border-slate-200 bg-white p-4">
                    <p class="text-xs text-slate-500">Unpaid Overdue Fines</p>
                    <p class="mt-1 text-xl font-bold text-red-600">₱{{ summary.unpaidFines.toFixed(2) }}</p>
                </div>
                <div class="shadow-xs rounded-xl border border-slate-200 bg-white p-4">
                    <p class="text-xs text-slate-500">Unpaid Book Charges</p>
                    <p class="mt-1 text-xl font-bold text-red-600">₱{{ summary.unpaidCharges.toFixed(2) }}</p>
                </div>
            </div>

            <div class="shadow-xs rounded-xl border border-slate-200 bg-white p-5">
                <h3 class="mb-4 text-base font-semibold text-[#0F172A]">Borrowing History</h3>
                <p v-if="borrowings.length === 0" class="text-sm text-slate-500">No borrowing records yet.</p>
                <div v-else class="overflow-x-auto">
                    <table class="w-full text-left text-sm">
                        <thead class="border-b border-slate-200 text-xs uppercase text-slate-500">
                            <tr>
                                <th class="py-2 pr-4">Book</th>
                                <th class="py-2 pr-4">Status</th>
                                <th class="py-2 pr-4">Condition</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            <tr v-for="b in borrowings" :key="b.id">
                                <td class="py-2.5 pr-4 font-medium text-[#0F172A]">{{ b.book.title }}</td>
                                <td class="py-2.5 pr-4 capitalize text-slate-600">{{ b.status }}</td>
                                <td class="py-2.5 pr-4 capitalize text-slate-600">{{ b.condition ?? '—' }}</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <!-- Deactivation Confirmation Modal -->
        <div
            v-if="showDeactivateModal"
            class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/60 p-4 backdrop-blur-xs"
        >
            <div class="w-full max-w-md rounded-xl border border-slate-200 bg-white p-6 shadow-xl">
                <h2 class="text-lg font-semibold text-[#0F172A]">Deactivate Borrower Account</h2>
                <p class="mt-2 text-sm text-slate-600">
                    Are you sure you want to deactivate <span class="font-semibold text-[#0F172A]">{{ borrower.name }}</span>? This borrower will no longer be able to access their account or submit new borrowing requests.
                </p>

                <div class="mt-6 flex justify-end gap-2">
                    <Button
                        type="button"
                        variant="outline"
                        :disabled="toggleForm.processing"
                        @click="showDeactivateModal = false"
                        class="rounded-lg border-slate-300"
                    >
                        Cancel
                    </Button>
                    <Button
                        type="button"
                        :disabled="toggleForm.processing"
                        @click="confirmDeactivate"
                        class="rounded-lg bg-red-600 text-white hover:bg-red-700"
                    >
                        <LoaderCircle v-if="toggleForm.processing" class="mr-2 h-4 w-4 animate-spin" />
                        Confirm Deactivation
                    </Button>
                </div>
            </div>
        </div>
    </ShelfFlowLayout>
</template>
