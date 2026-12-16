<script setup lang="ts">
import InputError from '@/components/InputError.vue';
import StatusBadge from '@/components/StatusBadge.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { useBorrowingRealtime } from '@/composables/useBorrowingRealtime';
import { useDebouncedInertiaSearch } from '@/composables/useDebouncedInertiaSearch';
import ShelfFlowLayout from '@/layouts/ShelfFlowLayout.vue';
import { type BreadcrumbItem } from '@/types';
import { Head, Link, router, useForm } from '@inertiajs/vue3';
import { Check, ClipboardList, LoaderCircle, Search, X } from 'lucide-vue-next';
import { ref, watch } from 'vue';

interface Borrowing {
    id: number;
    status: 'pending' | 'approved' | 'rejected' | 'returned';
    requested_at: string;
    borrowed_at: string | null;
    due_date: string | null;
    borrower_name: string | null;
    borrower_email: string | null;
    user: {
        id: number;
        name: string;
        email: string;
    } | null;
    book: {
        id: number;
        title: string;
        author: string;
        isbn: string;
        available_copies: number;
        total_copies: number;
    };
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
        search: string;
    };
}

const props = defineProps<Props>();

const breadcrumbs: BreadcrumbItem[] = [{ title: 'Admin', href: route('admin.dashboard') }, { title: 'Borrow Requests' }];

const search = ref(props.filters.search ?? '');
const status = ref(props.filters.status ?? '');
const { isLoading: isSearching, hasError: searchFailed, visit: scheduleSearch } = useDebouncedInertiaSearch();
const actionForm = useForm({});
const rejectForm = useForm({ remarks: '' });
const rejectingItem = ref<Borrowing | null>(null);

useBorrowingRealtime(['borrowings']);

const applyFilters = (delay = 0) => {
    scheduleSearch(
        (callbacks) =>
            router.get(
                route('admin.borrowings.index'),
                {
                    search: search.value || undefined,
                    status: status.value || undefined,
                },
                {
                    only: ['borrowings', 'filters'],
                    preserveState: true,
                    preserveScroll: true,
                    replace: true,
                    ...callbacks,
                },
            ),
        delay,
    );
};

watch(search, () => applyFilters(300), { flush: 'sync' });

const approveRequest = (id: number) => {
    actionForm.post(route('admin.borrowings.approve', id), { preserveScroll: true });
};

const rejectRequest = (id: number) => {
    rejectingItem.value = props.borrowings.data.find((item) => item.id === id) ?? null;
    rejectForm.reset();
    rejectForm.clearErrors();
};

const confirmReject = () => {
    if (!rejectingItem.value) return;

    rejectForm.post(route('admin.borrowings.reject', rejectingItem.value.id), {
        preserveScroll: true,
        onSuccess: () => {
            rejectingItem.value = null;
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
    <Head title="Borrow Requests" />

    <ShelfFlowLayout title="Borrow Requests" :breadcrumbs="breadcrumbs">
        <div class="space-y-6">
            <div class="shelf-toolbar sm:flex-row sm:items-center">
                <form @submit.prevent="applyFilters" class="flex flex-1 flex-wrap items-center gap-2.5">
                    <div class="relative min-w-[220px] flex-1">
                        <Search class="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400" />
                        <Input
                            v-model="search"
                            type="text"
                            placeholder="Search borrower or book..."
                            class="h-10 rounded-lg border-slate-300 pl-9 pr-9 text-sm focus-visible:ring-[#2563EB]"
                        />
                        <LoaderCircle
                            v-if="isSearching"
                            class="absolute right-3 top-1/2 h-4 w-4 -translate-y-1/2 animate-spin text-slate-400"
                            aria-label="Searching borrowing requests"
                        />
                    </div>
                    <select
                        v-model="status"
                        @change="applyFilters"
                        class="h-10 rounded-lg border border-slate-300 bg-white px-3 text-sm text-[#0F172A] focus:border-[#2563EB] focus:outline-none"
                    >
                        <option value="">All Statuses</option>
                        <option value="pending">Pending</option>
                        <option value="approved">Approved</option>
                        <option value="rejected">Rejected</option>
                        <option value="returned">Returned</option>
                    </select>
                    <Button type="submit" variant="outline" class="h-10 rounded-lg border-slate-300 text-slate-700"> Filter </Button>
                </form>
            </div>
            <p v-if="searchFailed" role="alert" class="text-sm text-red-600">Could not load borrowing requests. Please try again.</p>

            <div class="shelf-table-shell">
                <div v-if="borrowings.data.length === 0" class="flex flex-col items-center justify-center px-6 py-16 text-center">
                    <ClipboardList class="h-10 w-10 text-slate-300" />
                    <h3 class="mt-4 text-base font-semibold text-[#0F172A]">No borrowing requests found</h3>
                    <p class="mt-1 text-sm text-slate-500">Requests submitted by borrowers will appear here.</p>
                </div>

                <div v-else class="overflow-x-auto">
                    <table class="w-full text-left text-sm">
                        <thead class="border-b border-slate-200 bg-slate-50 text-xs font-semibold uppercase tracking-wider text-slate-500">
                            <tr>
                                <th class="px-6 py-3.5">Borrower</th>
                                <th class="px-6 py-3.5">Book</th>
                                <th class="px-6 py-3.5">Status</th>
                                <th class="px-6 py-3.5">Requested</th>
                                <th class="px-6 py-3.5">Due Date</th>
                                <th class="px-6 py-3.5 text-right">Actions</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-200">
                            <tr v-for="item in borrowings.data" :key="item.id" class="hover:bg-slate-50/70">
                                <td class="px-6 py-4">
                                    <p class="font-medium text-[#0F172A]">{{ item.user?.name ?? item.borrower_name ?? 'Deleted borrower' }}</p>
                                    <p class="text-xs text-slate-500">{{ item.user?.email ?? item.borrower_email ?? 'Account deleted' }}</p>
                                </td>
                                <td class="px-6 py-4">
                                    <p class="font-medium text-[#0F172A]">{{ item.book.title }}</p>
                                    <p class="text-xs text-slate-500">{{ item.book.available_copies }} / {{ item.book.total_copies }} avail</p>
                                </td>
                                <td class="whitespace-nowrap px-6 py-4">
                                    <StatusBadge :status="item.status" />
                                </td>
                                <td class="whitespace-nowrap px-6 py-4 text-slate-600">
                                    {{ formatDate(item.requested_at) }}
                                </td>
                                <td class="whitespace-nowrap px-6 py-4 text-slate-600">
                                    {{ formatDate(item.due_date) }}
                                </td>
                                <td class="whitespace-nowrap px-6 py-4 text-right">
                                    <div v-if="item.status === 'pending'" class="inline-flex items-center gap-2">
                                        <Button
                                            type="button"
                                            size="sm"
                                            :disabled="actionForm.processing || rejectForm.processing"
                                            @click="approveRequest(item.id)"
                                            class="h-8 rounded-lg bg-[#2563EB] px-3 text-xs text-white hover:bg-[#1D4ED8]"
                                        >
                                            <Check class="mr-1 h-3.5 w-3.5" />
                                            Approve
                                        </Button>
                                        <Button
                                            type="button"
                                            size="sm"
                                            variant="outline"
                                            :disabled="actionForm.processing || rejectForm.processing"
                                            @click="rejectRequest(item.id)"
                                            class="h-8 rounded-lg border-red-200 px-3 text-xs text-red-600 hover:bg-red-50"
                                        >
                                            <X class="mr-1 h-3.5 w-3.5" />
                                            Reject
                                        </Button>
                                    </div>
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

        <Transition name="shelf-modal">
            <div
                v-if="rejectingItem"
                class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/60 p-4"
                @click.self="rejectingItem = null"
            >
                <div class="shelf-modal-panel w-full max-w-md rounded-xl bg-white p-6 shadow-xl">
                    <div class="mb-5 flex items-start justify-between gap-4">
                        <div>
                            <h2 class="text-lg font-semibold text-[#0F172A]">Reject borrowing request?</h2>
                            <p class="mt-1 text-sm text-slate-500">
                                {{ rejectingItem.book.title }} for
                                {{ rejectingItem.user?.name ?? rejectingItem.borrower_name ?? 'this borrower' }}
                            </p>
                        </div>
                        <button type="button" aria-label="Close rejection dialog" @click="rejectingItem = null">
                            <X class="h-5 w-5 text-slate-400" />
                        </button>
                    </div>

                    <form class="space-y-4" @submit.prevent="confirmReject">
                        <div class="grid gap-1.5">
                            <label for="rejection-remarks" class="text-sm font-medium text-[#0F172A]">Reason for rejection</label>
                            <textarea
                                id="rejection-remarks"
                                v-model="rejectForm.remarks"
                                required
                                maxlength="1000"
                                rows="4"
                                placeholder="Explain why this request cannot be approved..."
                                class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-[#0F172A] focus:border-[#2563EB] focus:outline-none"
                            />
                            <InputError :message="rejectForm.errors.remarks" />
                        </div>
                        <div class="flex justify-end gap-2">
                            <Button type="button" variant="outline" @click="rejectingItem = null" class="rounded-lg border-slate-300">
                                Cancel
                            </Button>
                            <Button
                                type="submit"
                                :disabled="rejectForm.processing || !rejectForm.remarks.trim()"
                                class="rounded-lg bg-red-600 text-white hover:bg-red-700"
                            >
                                <LoaderCircle v-if="rejectForm.processing" class="mr-2 h-4 w-4 animate-spin" />
                                Confirm Rejection
                            </Button>
                        </div>
                    </form>
                </div>
            </div>
        </Transition>
    </ShelfFlowLayout>
</template>
