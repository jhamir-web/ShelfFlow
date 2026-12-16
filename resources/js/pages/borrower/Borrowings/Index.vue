<script setup lang="ts">
import StatusBadge from '@/components/StatusBadge.vue';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogClose,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import { useBorrowingRealtime } from '@/composables/useBorrowingRealtime';
import ShelfFlowLayout from '@/layouts/ShelfFlowLayout.vue';
import { type BreadcrumbItem } from '@/types';
import { Head, Link, router, useForm } from '@inertiajs/vue3';
import { BookMarked, LoaderCircle, XCircle } from 'lucide-vue-next';
import { computed, ref } from 'vue';

interface Borrowing {
    id: number;
    status: 'pending' | 'approved' | 'rejected' | 'returned';
    is_overdue: boolean;
    return_status: 'none' | 'requested' | 'confirmed';
    requested_at: string;
    borrowed_at: string | null;
    due_date: string | null;
    returned_at: string | null;
    book: {
        id: number;
        title: string;
        author: string;
        isbn: string;
    };
    fine?: {
        id: number;
        overdue_days: number;
        amount: string;
        status: 'unpaid' | 'paid';
    } | null;
}

interface PaginationLink {
    url: string | null;
    label: string;
    active: boolean;
}

interface Props {
    borrowings: {
        data: Borrowing[];
        links: PaginationLink[];
        total: number;
        from: number | null;
        to: number | null;
    };
    filters: {
        status: string;
    };
}

const props = defineProps<Props>();
const overdueBorrowings = computed(() => props.borrowings.data.filter((borrowing) => borrowing.is_overdue));

const breadcrumbs: BreadcrumbItem[] = [{ title: 'Borrower', href: route('borrower.dashboard') }, { title: 'My Borrowings' }];

const statusFilter = ref(props.filters.status ?? '');
const cancelForm = useForm({});
const returnForm = useForm({});
const returnConfirmationOpen = ref(false);
const borrowingToReturn = ref<Borrowing | null>(null);

useBorrowingRealtime(['borrowings']);

const applyFilter = () => {
    router.get(route('borrower.borrowings.index'), { status: statusFilter.value || undefined }, { preserveState: true, replace: true });
};

const cancelRequest = (borrowing: Borrowing) => {
    cancelForm.delete(route('borrower.borrowings.destroy', borrowing.id), {
        preserveScroll: true,
    });
};

const requestReturn = (borrowing: Borrowing) => {
    borrowingToReturn.value = borrowing;
    returnConfirmationOpen.value = true;
};

const confirmReturnRequest = () => {
    const borrowing = borrowingToReturn.value;
    if (!borrowing) return;

    returnForm.post(route('borrower.borrowings.return-request', borrowing.id), {
        preserveScroll: true,
        onSuccess: () => {
            returnConfirmationOpen.value = false;
            borrowingToReturn.value = null;
        },
    });
};

const formatDate = (value: string | null) => {
    if (!value) return '—';
    return new Date(value).toLocaleDateString('en-US', {
        year: 'numeric',
        month: 'short',
        day: 'numeric',
    });
};
</script>

<template>
    <Head title="My Borrowings" />

    <ShelfFlowLayout title="My Borrowings" :breadcrumbs="breadcrumbs">
        <div class="space-y-6">
            <div class="shelf-toolbar flex-row items-center justify-between">
                <select
                    v-model="statusFilter"
                    @change="applyFilter"
                    class="h-10 rounded-lg border border-slate-300 bg-white px-3 text-sm text-[#0F172A] focus:border-[#2563EB] focus:outline-none"
                >
                    <option value="">All Statuses</option>
                    <option value="pending">Pending</option>
                    <option value="approved">Approved</option>
                    <option value="rejected">Rejected</option>
                    <option value="returned">Returned</option>
                </select>

                <Link
                    :href="route('borrower.books.index')"
                    class="inline-flex h-10 items-center rounded-lg bg-[#2563EB] px-4 text-sm font-medium text-white hover:bg-[#1D4ED8]"
                >
                    Browse Books
                </Link>
            </div>

            <div
                v-if="overdueBorrowings.length"
                role="alert"
                class="rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-red-900 dark:border-red-900/60 dark:bg-red-950/30 dark:text-red-200"
            >
                <p class="font-semibold">{{ overdueBorrowings.length === 1 ? 'Overdue book' : 'Overdue books' }}</p>
                <p class="mt-1 text-sm">
                    {{ overdueBorrowings.map((borrowing) => borrowing.book.title).join(', ') }}
                    {{ overdueBorrowings.length === 1 ? 'is overdue. Please return it to avoid additional fines.' : 'are overdue. Please return them to avoid additional fines.' }}
                </p>
            </div>

            <div class="shelf-table-shell">
                <div v-if="borrowings.data.length === 0" class="flex flex-col items-center justify-center px-6 py-16 text-center">
                    <BookMarked class="h-10 w-10 text-slate-300" />
                    <h3 class="mt-4 text-base font-semibold text-[#0F172A]">No borrowing records</h3>
                    <p class="mt-1 text-sm text-slate-500">Browse the catalog to request your first book.</p>
                </div>

                <div v-else class="overflow-x-auto">
                    <table class="w-full text-left text-sm">
                        <thead class="border-b border-slate-200 bg-slate-50 text-xs font-semibold uppercase tracking-wider text-slate-500">
                            <tr>
                                <th class="px-6 py-3.5">Book</th>
                                <th class="px-6 py-3.5">Status</th>
                                <th class="px-6 py-3.5">Requested</th>
                                <th class="px-6 py-3.5">Due Date</th>
                                <th class="px-6 py-3.5 text-right">Actions</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-200">
                            <tr
                                v-for="item in borrowings.data"
                                :key="item.id"
                                :class="[
                                    'hover:bg-slate-50/70 dark:hover:bg-slate-800/50',
                                    item.is_overdue ? 'bg-red-50/70 dark:bg-red-950/25 hover:bg-red-100/70 dark:hover:bg-red-950/45' : '',
                                ]"
                            >
                                <td class="px-6 py-4">
                                    <p class="font-medium text-[#0F172A]">{{ item.book.title }}</p>
                                    <p class="text-xs text-slate-500">{{ item.book.author }} • {{ item.book.isbn }}</p>
                                </td>
                                <td class="whitespace-nowrap px-6 py-4">
                                    <div class="flex flex-col gap-1">
                                        <StatusBadge :status="item.status" />
                                        <StatusBadge v-if="item.is_overdue" status="overdue" label="Overdue" />
                                        <span v-if="item.return_status === 'requested'" class="text-xs font-medium text-blue-600">
                                            Return requested
                                        </span>
                                        <div v-if="item.fine" class="flex items-center gap-2 text-xs">
                                            <span class="font-medium text-red-600">Fine: ₱{{ item.fine.amount }}</span>
                                            <StatusBadge :status="item.fine.status" />
                                        </div>
                                    </div>
                                </td>
                                <td class="whitespace-nowrap px-6 py-4 text-slate-600">
                                    {{ formatDate(item.requested_at) }}
                                </td>
                                <td
                                    :class="[
                                        'whitespace-nowrap px-6 py-4',
                                        item.is_overdue ? 'font-semibold text-red-700 dark:text-red-300' : 'text-slate-600',
                                    ]"
                                >
                                    {{ formatDate(item.due_date) }}
                                    <span v-if="item.is_overdue" class="block text-xs font-medium">Past due</span>
                                </td>
                                <td class="whitespace-nowrap px-6 py-4 text-right">
                                    <Button
                                        v-if="item.status === 'pending'"
                                        type="button"
                                        variant="outline"
                                        size="sm"
                                        :disabled="cancelForm.processing"
                                        @click="cancelRequest(item)"
                                        class="rounded-lg border-red-200 text-xs text-red-600 hover:bg-red-50"
                                    >
                                        <LoaderCircle v-if="cancelForm.processing" class="mr-1.5 h-3.5 w-3.5 animate-spin" />
                                        <XCircle v-else class="mr-1.5 h-3.5 w-3.5" />
                                        Cancel
                                    </Button>
                                    <Button
                                        v-else-if="item.status === 'approved' && item.return_status === 'none'"
                                        type="button"
                                        size="sm"
                                        :disabled="returnForm.processing"
                                        @click="requestReturn(item)"
                                        class="rounded-lg bg-[#2563EB] text-xs text-white hover:bg-[#1D4ED8]"
                                    >
                                        Request Return
                                    </Button>
                                    <span v-else class="text-xs text-slate-400">—</span>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <div
                    v-if="borrowings.links.length > 3"
                    class="flex flex-wrap items-center justify-end gap-1 border-t border-slate-200 bg-slate-50/60 px-6 py-3.5"
                >
                    <template v-for="link in borrowings.links" :key="link.label">
                        <Link
                            v-if="link.url"
                            :href="link.url"
                            preserve-scroll
                            :class="[
                                'rounded-lg px-3 py-1.5 text-xs font-medium',
                                link.active ? 'bg-[#2563EB] text-white' : 'border border-slate-200 bg-white text-slate-700 hover:bg-slate-100',
                            ]"
                        >
                            <span v-html="link.label" />
                        </Link>
                        <span v-else class="rounded-lg border border-slate-200 bg-slate-100 px-3 py-1.5 text-xs text-slate-400" v-html="link.label" />
                    </template>
                </div>
            </div>
        </div>

        <Dialog v-model:open="returnConfirmationOpen">
            <DialogContent>
                <DialogHeader>
                    <DialogTitle>Request to return this book?</DialogTitle>
                    <DialogDescription>
                        This sends a return request to the library. The book will remain checked out until library staff confirm its return.
                    </DialogDescription>
                </DialogHeader>
                <DialogFooter>
                    <DialogClose as-child>
                        <Button type="button" variant="outline" :disabled="returnForm.processing">Cancel</Button>
                    </DialogClose>
                    <Button type="button" :disabled="returnForm.processing" @click="confirmReturnRequest">
                        <LoaderCircle v-if="returnForm.processing" class="mr-2 h-4 w-4 animate-spin" />
                        Confirm return request
                    </Button>
                </DialogFooter>
            </DialogContent>
        </Dialog>
    </ShelfFlowLayout>
</template>
