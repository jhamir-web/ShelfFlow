<script setup lang="ts">
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import ShelfFlowLayout from '@/layouts/ShelfFlowLayout.vue';
import { type BreadcrumbItem, type SharedData } from '@/types';
import { Head, Link, useForm, usePage } from '@inertiajs/vue3';
import { ArrowLeft, LoaderCircle, KeyRound, Trash2 } from 'lucide-vue-next';
import { computed, ref } from 'vue';
import InputError from '@/components/InputError.vue';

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
    { title: props.borrower.name, href: route('admin.borrowers.show', { borrower: props.borrower.id }) },
];

const showDeactivateModal = ref(false);
const showResetModal = ref(false);
const showDeleteModal = ref(false);
const showTemporaryPassword = ref(false);
const generatePassword = ref(true);
const toggleForm = useForm({});
const resetForm = useForm({ temporary_password: '' });
const deleteForm = useForm({});
const page = usePage<SharedData>();
const temporaryPassword = computed(() => page.props.flash.temporaryPassword ?? '');

const handleStatusClick = () => {
    if (props.borrower.is_active) {
        showDeactivateModal.value = true;
    } else {
        toggleForm.post(route('admin.borrowers.toggle-status', { borrower: props.borrower.id }), { preserveScroll: true });
    }
};

const confirmDeactivate = () => {
    toggleForm.post(route('admin.borrowers.toggle-status', { borrower: props.borrower.id }), {
        preserveScroll: true,
        onSuccess: () => {
            showDeactivateModal.value = false;
        },
    });
};

const resetPassword = () => {
    resetForm.transform((data) => ({
        temporary_password: generatePassword.value ? '' : data.temporary_password,
    })).post(route('admin.borrowers.reset-password', { borrower: props.borrower.id }), {
        preserveScroll: true,
        onSuccess: () => {
            showResetModal.value = false;
            showTemporaryPassword.value = true;
            resetForm.reset();
        },
    });
};

const deleteBorrower = () => {
    deleteForm.delete(route('admin.borrowers.destroy', { borrower: props.borrower.id }), {
        onSuccess: () => {
            showDeleteModal.value = false;
        },
    });
};
</script>

<template>
    <Head :title="`Borrower: ${borrower.name}`" />

    <ShelfFlowLayout :title="borrower.name" :breadcrumbs="breadcrumbs">
        <div class="space-y-6">
            <div class="shelf-surface flex flex-col gap-4 p-5 sm:flex-row sm:items-center sm:justify-between">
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
                    <Button type="button" size="sm" variant="outline" @click="showResetModal = true">
                        <KeyRound class="mr-1.5 h-3.5 w-3.5" />
                        Reset Password
                    </Button>
                    <Button
                        type="button"
                        size="sm"
                        variant="destructive"
                        :disabled="deleteForm.processing"
                        @click="showDeleteModal = true"
                    >
                        <Trash2 class="mr-1.5 h-3.5 w-3.5" />
                        Delete Account
                    </Button>
                </div>
            </div>

            <div class="grid gap-4 sm:grid-cols-4">
                <div class="shelf-surface p-4">
                    <p class="text-xs text-slate-500">Active Borrowings</p>
                    <p class="mt-1 text-xl font-bold text-[#0F172A]">{{ summary.activeBorrowings }}</p>
                </div>
                <div class="shelf-surface p-4">
                    <p class="text-xs text-slate-500">Pending Requests</p>
                    <p class="mt-1 text-xl font-bold text-[#0F172A]">{{ summary.pendingRequests }}</p>
                </div>
                <div class="shelf-surface p-4">
                    <p class="text-xs text-slate-500">Unpaid Overdue Fines</p>
                    <p class="mt-1 text-xl font-bold text-red-600">₱{{ summary.unpaidFines.toFixed(2) }}</p>
                </div>
                <div class="shelf-surface p-4">
                    <p class="text-xs text-slate-500">Unpaid Book Charges</p>
                    <p class="mt-1 text-xl font-bold text-red-600">₱{{ summary.unpaidCharges.toFixed(2) }}</p>
                </div>
            </div>

            <div class="shelf-surface p-5">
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
        <Transition name="shelf-modal">
            <div
                v-if="showDeactivateModal"
                class="fixed inset-0 z-50 flex items-center justify-center overflow-y-auto bg-slate-900/60 p-3 backdrop-blur-xs sm:p-4"
            >
            <div class="shelf-modal-panel my-4 max-h-[calc(100dvh-2rem)] w-full max-w-md overflow-y-auto rounded-xl border border-slate-200 bg-white p-4 shadow-xl sm:p-6">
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
        </Transition>

        <Transition name="shelf-modal">
            <div v-if="showResetModal" class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/60 p-4">
                <form class="shelf-modal-panel w-full max-w-md rounded-xl border border-slate-200 bg-white p-5 shadow-xl" @submit.prevent="resetPassword">
                    <h2 class="text-lg font-semibold text-[#0F172A]">Reset borrower password</h2>
                    <p class="mt-2 text-sm text-slate-600">
                        Reset the password for <strong>{{ borrower.name }}</strong> ({{ borrower.email }}). They must change it after their next login.
                    </p>
                    <label class="mt-5 flex items-center gap-2 text-sm text-slate-700">
                        <input v-model="generatePassword" type="checkbox" class="rounded border-slate-300 text-blue-600 focus:ring-blue-500" />
                        Generate a secure temporary password
                    </label>
                    <div v-if="!generatePassword" class="mt-4 grid gap-2">
                        <Label for="temporary_password">Temporary password</Label>
                        <Input id="temporary_password" v-model="resetForm.temporary_password" type="password" autocomplete="new-password" />
                        <InputError :message="resetForm.errors.temporary_password" />
                    </div>
                    <div class="mt-6 flex justify-end gap-2">
                        <Button type="button" variant="outline" :disabled="resetForm.processing" @click="showResetModal = false">Cancel</Button>
                        <Button type="submit" :disabled="resetForm.processing">
                            <LoaderCircle v-if="resetForm.processing" class="mr-2 h-4 w-4 animate-spin" />
                            Reset password
                        </Button>
                    </div>
                </form>
            </div>
        </Transition>

        <Transition name="shelf-modal">
            <div v-if="showTemporaryPassword" class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/60 p-4">
                <div class="shelf-modal-panel w-full max-w-md rounded-xl border border-slate-200 bg-white p-5 shadow-xl">
                    <h2 class="text-lg font-semibold text-[#0F172A]">Temporary password</h2>
                    <p class="mt-2 text-sm text-slate-600">
                        Share this password securely with {{ borrower.name }}. It will not be shown again, and the borrower must change it after login.
                    </p>
                    <code class="mt-4 block break-all rounded-lg bg-slate-100 p-3 text-sm text-slate-900">{{ temporaryPassword }}</code>
                    <div class="mt-6 flex justify-end">
                        <Button type="button" @click="showTemporaryPassword = false">Done</Button>
                    </div>
                </div>
            </div>
        </Transition>

        <Transition name="shelf-modal">
            <div v-if="showDeleteModal" class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/60 p-4">
                <div class="shelf-modal-panel w-full max-w-md rounded-xl border border-slate-200 bg-white p-5 shadow-xl">
                    <h2 class="text-lg font-semibold text-[#0F172A]">Delete borrower account</h2>
                    <p class="mt-2 text-sm text-slate-600">
                        Permanently delete <strong>{{ borrower.name }}</strong> ({{ borrower.email }})? Active borrowings must first be resolved. Historical borrowing and financial records will be retained.
                    </p>
                    <InputError :message="deleteForm.errors.account" />
                    <div class="mt-6 flex justify-end gap-2">
                        <Button type="button" variant="outline" :disabled="deleteForm.processing" @click="showDeleteModal = false">Cancel</Button>
                        <Button type="button" variant="destructive" :disabled="deleteForm.processing" @click="deleteBorrower">
                            <LoaderCircle v-if="deleteForm.processing" class="mr-2 h-4 w-4 animate-spin" />
                            Delete borrower
                        </Button>
                    </div>
                </div>
            </div>
        </Transition>
    </ShelfFlowLayout>
</template>
