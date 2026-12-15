<script setup lang="ts">
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { useDebouncedInertiaSearch } from '@/composables/useDebouncedInertiaSearch';
import ShelfFlowLayout from '@/layouts/ShelfFlowLayout.vue';
import { type BreadcrumbItem } from '@/types';
import { Head, Link, router, useForm } from '@inertiajs/vue3';
import { Eye, LoaderCircle, Search, Users } from 'lucide-vue-next';
import { ref, watch } from 'vue';

interface Borrower {
    id: number;
    name: string;
    email: string;
    is_active: boolean;
    active_borrowings_count: number;
    pending_requests_count: number;
    unpaid_fines_sum: string | null;
    unpaid_charges_sum: string | null;
}

interface PaginationLink {
    url: string | null;
    label: string;
    active: boolean;
}

interface Props {
    borrowers: {
        data: Borrower[];
        links: PaginationLink[];
    };
    filters: {
        search: string;
        status: string;
    };
}

const props = defineProps<Props>();

const breadcrumbs: BreadcrumbItem[] = [{ title: 'Admin', href: route('admin.dashboard') }, { title: 'Borrowers' }];

const search = ref(props.filters.search ?? '');
const status = ref(props.filters.status ?? '');
const { isLoading: isSearching, hasError: searchFailed, visit: scheduleSearch } = useDebouncedInertiaSearch();
const deactivatingBorrower = ref<Borrower | null>(null);
const toggleForm = useForm({});

const applyFilters = (delay = 0) => {
    scheduleSearch(
        (callbacks) =>
            router.get(
                route('admin.borrowers.index'),
                {
                    search: search.value || undefined,
                    status: status.value || undefined,
                },
                {
                    only: ['borrowers', 'filters'],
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

const handleStatusClick = (b: Borrower) => {
    if (b.is_active) {
        deactivatingBorrower.value = b;
    } else {
        toggleForm.post(route('admin.borrowers.toggle-status', b.id), { preserveScroll: true });
    }
};

const confirmDeactivate = () => {
    if (!deactivatingBorrower.value) return;

    toggleForm.post(route('admin.borrowers.toggle-status', deactivatingBorrower.value.id), {
        preserveScroll: true,
        onSuccess: () => {
            deactivatingBorrower.value = null;
        },
    });
};

const totalUnpaid = (b: Borrower) => {
    return (Number(b.unpaid_fines_sum ?? 0) + Number(b.unpaid_charges_sum ?? 0)).toFixed(2);
};
</script>

<template>
    <Head title="Borrowers" />

    <ShelfFlowLayout title="Borrowers" :breadcrumbs="breadcrumbs">
        <div class="space-y-6">
            <div class="shelf-toolbar sm:flex-row sm:items-center">
                <form @submit.prevent="applyFilters" class="flex flex-1 flex-wrap items-center gap-2.5">
                    <div class="relative min-w-[220px] flex-1">
                        <Search class="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400" />
                        <Input
                            v-model="search"
                            type="text"
                            placeholder="Search by name or email..."
                            class="h-10 rounded-lg border-slate-300 pl-9 pr-9 text-sm focus-visible:ring-[#2563EB]"
                        />
                        <LoaderCircle
                            v-if="isSearching"
                            class="absolute right-3 top-1/2 h-4 w-4 -translate-y-1/2 animate-spin text-slate-400"
                            aria-label="Searching borrowers"
                        />
                    </div>
                    <select
                        v-model="status"
                        @change="applyFilters"
                        class="h-10 rounded-lg border border-slate-300 bg-white px-3 text-sm text-[#0F172A] focus:border-[#2563EB] focus:outline-none"
                    >
                        <option value="">All Accounts</option>
                        <option value="active">Active</option>
                        <option value="inactive">Deactivated</option>
                    </select>
                    <Button type="submit" variant="outline" class="h-10 rounded-lg border-slate-300 text-slate-700"> Filter </Button>
                </form>
            </div>
            <p v-if="searchFailed" role="alert" class="text-sm text-red-600">
                Could not load borrowers. Please try again.
            </p>

            <div class="shelf-table-shell">
                <div v-if="borrowers.data.length === 0" class="flex flex-col items-center justify-center px-6 py-16 text-center">
                    <Users class="h-10 w-10 text-slate-300" />
                    <h3 class="mt-4 text-base font-semibold text-[#0F172A]">No borrowers found</h3>
                    <p class="mt-1 text-sm text-slate-500">Registered borrowers will appear here.</p>
                </div>

                <div v-else class="overflow-x-auto">
                    <table class="w-full text-left text-sm">
                        <thead class="border-b border-slate-200 bg-slate-50 text-xs font-semibold uppercase tracking-wider text-slate-500">
                            <tr>
                                <th class="px-6 py-3.5">Borrower</th>
                                <th class="px-6 py-3.5">Active / Pending</th>
                                <th class="px-6 py-3.5">Unpaid Balance</th>
                                <th class="px-6 py-3.5">Status</th>
                                <th class="px-6 py-3.5 text-right">Actions</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-200">
                            <tr v-for="b in borrowers.data" :key="b.id" class="hover:bg-slate-50/70">
                                <td class="px-6 py-4">
                                    <p class="font-medium text-[#0F172A]">{{ b.name }}</p>
                                    <p class="text-xs text-slate-500">{{ b.email }}</p>
                                </td>
                                <td class="whitespace-nowrap px-6 py-4 text-slate-700">
                                    {{ b.active_borrowings_count }} active • {{ b.pending_requests_count }} pending
                                </td>
                                <td class="whitespace-nowrap px-6 py-4 font-medium text-[#0F172A]">₱{{ totalUnpaid(b) }}</td>
                                <td class="whitespace-nowrap px-6 py-4">
                                    <span
                                        :class="[
                                            'inline-flex rounded-full px-2.5 py-0.5 text-xs font-medium',
                                            b.is_active ? 'bg-emerald-50 text-emerald-700' : 'bg-red-50 text-red-700',
                                        ]"
                                    >
                                        {{ b.is_active ? 'Active' : 'Deactivated' }}
                                    </span>
                                </td>
                                <td class="whitespace-nowrap px-6 py-4 text-right">
                                    <div class="inline-flex items-center gap-2">
                                        <Link
                                            :href="route('admin.borrowers.show', b.id)"
                                            class="inline-flex h-8 items-center gap-1 rounded-lg border border-slate-200 px-2.5 text-xs font-medium text-slate-700 hover:bg-slate-100"
                                        >
                                            <Eye class="h-3.5 w-3.5" />
                                            View
                                        </Link>
                                        <Button
                                            type="button"
                                            size="sm"
                                            variant="outline"
                                            :disabled="toggleForm.processing"
                                            @click="handleStatusClick(b)"
                                            :class="[
                                                'h-8 rounded-lg px-2.5 text-xs',
                                                b.is_active
                                                    ? 'border-red-200 text-red-600 hover:bg-red-50'
                                                    : 'border-emerald-200 text-emerald-700 hover:bg-emerald-50',
                                            ]"
                                        >
                                            {{ b.is_active ? 'Deactivate' : 'Activate' }}
                                        </Button>
                                    </div>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <div
                    v-if="borrowers.links.length > 3"
                    class="flex flex-wrap items-center justify-end gap-1 border-t border-slate-200 bg-slate-50/60 px-6 py-3.5"
                >
                    <template v-for="link in borrowers.links" :key="link.label">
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

        <!-- Deactivation Confirmation Modal -->
        <Transition name="shelf-modal">
            <div
                v-if="deactivatingBorrower"
                class="fixed inset-0 z-50 flex items-center justify-center overflow-y-auto bg-slate-900/60 p-3 backdrop-blur-xs sm:p-4"
            >
            <div class="shelf-modal-panel my-4 max-h-[calc(100dvh-2rem)] w-full max-w-md overflow-y-auto rounded-xl border border-slate-200 bg-white p-4 shadow-xl sm:p-6">
                <h2 class="text-lg font-semibold text-[#0F172A]">Deactivate Borrower Account</h2>
                <p class="mt-2 text-sm text-slate-600">
                    Are you sure you want to deactivate <span class="font-semibold text-[#0F172A]">{{ deactivatingBorrower.name }}</span>? This borrower will no longer be able to access their account or submit new borrowing requests.
                </p>

                <div class="mt-6 flex justify-end gap-2">
                    <Button
                        type="button"
                        variant="outline"
                        :disabled="toggleForm.processing"
                        @click="deactivatingBorrower = null"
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
    </ShelfFlowLayout>
</template>
