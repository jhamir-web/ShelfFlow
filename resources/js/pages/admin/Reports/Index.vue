<script setup lang="ts">
import StatusBadge from '@/components/StatusBadge.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import ShelfFlowLayout from '@/layouts/ShelfFlowLayout.vue';
import { type BreadcrumbItem } from '@/types';
import { Head, Link, router } from '@inertiajs/vue3';
import { Download, Eye, FileBarChart, LoaderCircle, X } from 'lucide-vue-next';
import { ref } from 'vue';

interface ReportPreview {
    title: string;
    headers: string[];
    rows: Array<Array<string | number | null>>;
    previewLimit: number;
}

interface Props {
    summary: {
        totalRequests: number;
        approved: number;
        returned: number;
        rejected: number;
        pending: number;
        overdueActive: number;
        damagedReturns: number;
        lostReturns: number;
        finesCollected: number;
        finesUnpaid: number;
        chargesCollected: number;
        chargesUnpaid: number;
        totalCollected: number;
        totalOutstanding: number;
        totalBooks: number;
        totalCopies: number;
        availableCopies: number;
    };
    transactions: {
        data: Array<{
            id: number;
            status: string;
            condition: string | null;
            requested_at: string;
            due_date: string | null;
            returned_at: string | null;
            borrower_name: string | null;
            borrower_email: string | null;
            user: { name: string; email: string } | null;
            book: { title: string; isbn: string };
        }>;
        links: Array<{ url: string | null; label: string; active: boolean }>;
    };
    filters: {
        start_date: string;
        end_date: string;
    };
}

const props = defineProps<Props>();

const breadcrumbs: BreadcrumbItem[] = [{ title: 'Admin', href: route('admin.dashboard') }, { title: 'Reports' }];

const startDate = ref(props.filters.start_date ?? '');
const endDate = ref(props.filters.end_date ?? '');
const exportType = ref('borrowings');
const exportFormat = ref('csv');
const preview = ref<ReportPreview | null>(null);
const previewDownloadHref = ref('');
const previewDialogOpen = ref(false);
const isPreviewLoading = ref(false);
const previewError = ref('');

const applyFilters = () => {
    router.get(
        route('admin.reports.index'),
        {
            start_date: startDate.value || undefined,
            end_date: endDate.value || undefined,
        },
        { preserveState: true, replace: true },
    );
};

const resetFilters = () => {
    startDate.value = '';
    endDate.value = '';
    applyFilters();
};

const formatCurrency = (val: number) => `₱${val.toFixed(2)}`;

const formatDate = (value: string | null) => {
    if (!value) return '—';
    return new Date(value).toLocaleDateString('en-US', {
        timeZone: 'Asia/Manila',
        year: 'numeric',
        month: 'short',
        day: 'numeric',
    });
};

const exportHref = () =>
    route('admin.reports.export', {
        type: exportType.value,
        format: exportFormat.value,
        start_date: startDate.value || undefined,
        end_date: endDate.value || undefined,
    });

const loadPreview = async () => {
    if (isPreviewLoading.value) return;

    const type = exportType.value;
    const format = exportFormat.value;
    const start = startDate.value;
    const end = endDate.value;
    previewError.value = '';
    isPreviewLoading.value = true;

    try {
        const response = await fetch(
            route('admin.reports.preview', {
                type,
                start_date: start || undefined,
                end_date: end || undefined,
            }),
            { headers: { Accept: 'application/json' }, credentials: 'same-origin' },
        );
        const result = (await response.json()) as ReportPreview & { message?: string };
        if (!response.ok) {
            throw new Error(result.message ?? 'Could not load the report preview.');
        }

        preview.value = result;
        previewDownloadHref.value = route('admin.reports.export', {
            type,
            format,
            start_date: start || undefined,
            end_date: end || undefined,
        });
        previewDialogOpen.value = true;
    } catch (error) {
        previewError.value = error instanceof Error ? error.message : 'Could not load the report preview.';
    } finally {
        isPreviewLoading.value = false;
    }
};
</script>

<template>
    <Head title="Reports" />

    <ShelfFlowLayout title="Reports" :breadcrumbs="breadcrumbs">
        <div class="space-y-6">
            <!-- Date Range Filter -->
            <div class="shelf-toolbar sm:flex-row sm:items-end sm:justify-between">
                <form @submit.prevent="applyFilters" class="flex flex-wrap items-end gap-3">
                    <div>
                        <label class="mb-1 block text-xs font-medium text-slate-600">Start Date</label>
                        <Input v-model="startDate" type="date" class="h-10 rounded-lg border-slate-300" />
                    </div>
                    <div>
                        <label class="mb-1 block text-xs font-medium text-slate-600">End Date</label>
                        <Input v-model="endDate" type="date" class="h-10 rounded-lg border-slate-300" />
                    </div>
                    <Button type="submit" class="h-10 rounded-lg bg-[#2563EB] text-white hover:bg-[#1D4ED8]"> Apply Range </Button>
                    <Button
                        v-if="filters.start_date || filters.end_date"
                        type="button"
                        variant="outline"
                        @click="resetFilters"
                        class="h-10 rounded-lg border-slate-300"
                    >
                        Reset
                    </Button>
                    <div>
                        <label for="report-type" class="mb-1 block text-xs font-medium text-slate-600">Report</label>
                        <select
                            id="report-type"
                            v-model="exportType"
                            class="h-10 rounded-lg border border-slate-300 bg-white px-3 text-sm text-[#0F172A]"
                        >
                            <option value="borrowings">Borrowing transactions</option>
                            <option value="returned">Returned books</option>
                            <option value="overdue">Overdue books</option>
                            <option value="damaged-lost">Damaged and lost</option>
                            <option value="charges">Book charges</option>
                            <option value="payments">Payment transactions</option>
                            <option value="outstanding">Outstanding charges</option>
                        </select>
                    </div>
                    <div>
                        <label for="report-format" class="mb-1 block text-xs font-medium text-slate-600">Format</label>
                        <select
                            id="report-format"
                            v-model="exportFormat"
                            class="h-10 rounded-lg border border-slate-300 bg-white px-3 text-sm text-[#0F172A]"
                        >
                            <option value="csv">CSV</option>
                            <option value="xlsx">Excel (.xlsx)</option>
                            <option value="pdf">PDF</option>
                        </select>
                    </div>
                    <Button
                        type="button"
                        variant="outline"
                        class="h-10 rounded-lg border-slate-300"
                        :disabled="isPreviewLoading"
                        @click="loadPreview"
                    >
                        <LoaderCircle v-if="isPreviewLoading" class="mr-2 h-4 w-4 animate-spin" />
                        <Eye v-else class="mr-2 h-4 w-4" />
                        Preview Report
                    </Button>
                    <a
                        :href="exportHref()"
                        class="inline-flex h-10 items-center rounded-lg bg-[#2563EB] px-4 text-sm font-medium text-white hover:bg-[#1D4ED8]"
                    >
                        Export Report
                    </a>
                </form>
            </div>
            <p v-if="previewError" role="alert" class="text-sm text-red-600">{{ previewError }}</p>

            <!-- Summary Cards -->
            <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                <div class="shelf-surface p-5">
                    <p class="text-xs font-medium uppercase tracking-wider text-slate-500">Borrowing Volume</p>
                    <p class="mt-2 text-2xl font-bold text-[#0F172A]">{{ summary.totalRequests }}</p>
                    <p class="mt-1 text-xs text-slate-500">
                        {{ summary.approved }} active • {{ summary.returned }} returned • {{ summary.pending }} pending
                    </p>
                </div>

                <div class="shelf-surface p-5">
                    <p class="text-xs font-medium uppercase tracking-wider text-slate-500">Total Collected</p>
                    <p class="mt-2 text-2xl font-bold text-emerald-600">{{ formatCurrency(summary.totalCollected) }}</p>
                    <p class="mt-1 text-xs text-slate-500">
                        Fines {{ formatCurrency(summary.finesCollected) }} • Charges {{ formatCurrency(summary.chargesCollected) }}
                    </p>
                </div>

                <div class="shelf-surface p-5">
                    <p class="text-xs font-medium uppercase tracking-wider text-slate-500">Total Outstanding</p>
                    <p class="mt-2 text-2xl font-bold text-red-600">{{ formatCurrency(summary.totalOutstanding) }}</p>
                    <p class="mt-1 text-xs text-slate-500">
                        Fines {{ formatCurrency(summary.finesUnpaid) }} • Charges {{ formatCurrency(summary.chargesUnpaid) }}
                    </p>
                </div>

                <div class="shelf-surface p-5">
                    <p class="text-xs font-medium uppercase tracking-wider text-slate-500">Inventory & Condition</p>
                    <p class="mt-2 text-2xl font-bold text-[#0F172A]">{{ summary.availableCopies }} / {{ summary.totalCopies }}</p>
                    <p class="mt-1 text-xs text-slate-500">{{ summary.damagedReturns }} damaged • {{ summary.lostReturns }} lost</p>
                </div>
            </div>

            <!-- Transactions Table -->
            <div class="shelf-table-shell">
                <div class="border-b border-slate-200 px-6 py-4">
                    <h2 class="text-base font-semibold text-[#0F172A]">Borrowing Transactions</h2>
                </div>

                <div v-if="transactions.data.length === 0" class="flex flex-col items-center justify-center px-6 py-16 text-center">
                    <FileBarChart class="h-10 w-10 text-slate-300" />
                    <h3 class="mt-4 text-base font-semibold text-[#0F172A]">No transactions in range</h3>
                    <p class="mt-1 text-sm text-slate-500">Try clearing or adjusting the date filters.</p>
                </div>

                <div v-else class="overflow-x-auto">
                    <table class="w-full text-left text-sm">
                        <thead class="border-b border-slate-200 bg-slate-50 text-xs font-semibold uppercase tracking-wider text-slate-500">
                            <tr>
                                <th class="px-6 py-3.5">Borrower</th>
                                <th class="px-6 py-3.5">Book</th>
                                <th class="px-6 py-3.5">Status</th>
                                <th class="px-6 py-3.5">Condition</th>
                                <th class="px-6 py-3.5">Requested</th>
                                <th class="px-6 py-3.5">Returned</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-200">
                            <tr v-for="tx in transactions.data" :key="tx.id" class="hover:bg-slate-50/70">
                                <td class="px-6 py-4">
                                    <p class="font-medium text-[#0F172A]">{{ tx.user?.name ?? tx.borrower_name ?? 'Deleted borrower' }}</p>
                                    <p class="text-xs text-slate-500">{{ tx.user?.email ?? tx.borrower_email ?? 'Account deleted' }}</p>
                                </td>
                                <td class="px-6 py-4">
                                    <p class="font-medium text-[#0F172A]">{{ tx.book.title }}</p>
                                    <p class="text-xs text-slate-500">{{ tx.book.isbn }}</p>
                                </td>
                                <td class="whitespace-nowrap px-6 py-4"><StatusBadge :status="tx.status" /></td>
                                <td class="whitespace-nowrap px-6 py-4">
                                    <StatusBadge v-if="tx.condition" :status="tx.condition" />
                                    <span v-else class="text-slate-400">—</span>
                                </td>
                                <td class="whitespace-nowrap px-6 py-4 text-slate-600">{{ formatDate(tx.requested_at) }}</td>
                                <td class="whitespace-nowrap px-6 py-4 text-slate-600">{{ formatDate(tx.returned_at) }}</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
                <div
                    v-if="transactions.links.length > 3"
                    class="flex flex-wrap items-center justify-end gap-1 border-t border-slate-200 bg-slate-50/60 px-6 py-3.5"
                >
                    <template v-for="link in transactions.links" :key="link.label">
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

        <div
            v-if="previewDialogOpen && preview"
            class="fixed inset-0 z-50 flex items-center justify-center overflow-y-auto bg-slate-900/60 p-3 backdrop-blur-xs sm:p-4"
            role="dialog"
            aria-modal="true"
            aria-labelledby="report-preview-title"
            @click.self="previewDialogOpen = false"
        >
            <section class="shelf-surface flex max-h-[90vh] w-full max-w-6xl flex-col overflow-hidden rounded-xl shadow-xl">
                <header class="flex items-start justify-between border-b border-slate-200 px-5 py-4">
                    <div>
                        <h2 id="report-preview-title" class="text-lg font-semibold text-[#0F172A]">{{ preview.title }}</h2>
                        <p class="mt-1 text-sm text-slate-500">
                            Previewing up to {{ preview.previewLimit }} rows. The downloaded report includes all matching records.
                        </p>
                    </div>
                    <button
                        type="button"
                        aria-label="Close report preview"
                        class="rounded-lg p-2 text-slate-500 hover:bg-slate-100 hover:text-slate-700"
                        @click="previewDialogOpen = false"
                    >
                        <X class="h-5 w-5" />
                    </button>
                </header>

                <div v-if="preview.rows.length === 0" class="px-6 py-12 text-center text-sm text-slate-500">
                    No records match the selected report and date range.
                </div>
                <div v-else class="overflow-auto">
                    <table class="w-full min-w-max text-left text-sm">
                        <thead class="sticky top-0 border-b border-slate-200 bg-slate-50 text-xs font-semibold uppercase tracking-wider text-slate-500">
                            <tr>
                                <th v-for="header in preview.headers" :key="header" class="px-4 py-3">{{ header }}</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-200">
                            <tr v-for="(row, rowIndex) in preview.rows" :key="rowIndex" class="hover:bg-slate-50/70">
                                <td v-for="(value, columnIndex) in row" :key="columnIndex" class="max-w-sm whitespace-pre-wrap px-4 py-3 text-slate-700">
                                    {{ value ?? '—' }}
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <footer class="flex justify-end gap-2 border-t border-slate-200 px-5 py-4">
                    <Button type="button" variant="outline" @click="previewDialogOpen = false">Close</Button>
                    <a
                        :href="previewDownloadHref"
                        class="inline-flex h-10 items-center rounded-lg bg-[#2563EB] px-4 text-sm font-medium text-white hover:bg-[#1D4ED8]"
                    >
                        <Download class="mr-2 h-4 w-4" />
                        Download Report
                    </a>
                </footer>
            </section>
        </div>
    </ShelfFlowLayout>
</template>
