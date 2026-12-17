<script setup lang="ts">
import InputError from '@/components/InputError.vue';
import PaymentReceiptDialog from '@/components/PaymentReceiptDialog.vue';
import StatusBadge from '@/components/StatusBadge.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { useDebouncedInertiaSearch } from '@/composables/useDebouncedInertiaSearch';
import ShelfFlowLayout from '@/layouts/ShelfFlowLayout.vue';
import { type BreadcrumbItem } from '@/types';
import { Head, Link, router, useForm } from '@inertiajs/vue3';
import { Check, LoaderCircle, Receipt, Search, X } from 'lucide-vue-next';
import { ref, watch } from 'vue';

interface ChargeItem {
    id: number;
    charge_type: 'damage' | 'lost';
    amount: string;
    reason: string;
    status: 'unpaid' | 'paid';
    paid_at: string | null;
    payment: { receipt_number: string; paid_at: string } | null;
    user: { id: number; name: string; email: string } | null;
    borrowing: { borrower_name: string | null; borrower_email: string | null } | null;
    book: { id: number; title: string; isbn: string };
}

interface PaginationLink {
    url: string | null;
    label: string;
    active: boolean;
}

interface Props {
    charges: {
        data: ChargeItem[];
        links: PaginationLink[];
    };
    summary: {
        totalUnpaid: number;
        totalPaid: number;
    };
    filters: {
        status: string;
        search: string;
    };
}

const props = defineProps<Props>();

const breadcrumbs: BreadcrumbItem[] = [{ title: 'Admin', href: route('admin.dashboard') }, { title: 'Book Charges' }];

const status = ref(props.filters.status ?? '');
const search = ref(props.filters.search ?? '');
const { isLoading: isSearching, hasError: searchFailed, visit: scheduleSearch } = useDebouncedInertiaSearch();
const payForm = useForm({ payment_reference: '' });
const selectedCharge = ref<ChargeItem | null>(null);
const paymentDateLabel = ref('');
const receiptOpen = ref(false);
const receiptUrl = ref<string | null>(null);

const applyFilters = (delay = 0) => {
    scheduleSearch(
        (callbacks) =>
            router.get(
                route('admin.charges.index'),
                {
                    status: status.value || undefined,
                    search: search.value || undefined,
                },
                {
                    only: ['charges', 'filters'],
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

const openPaymentConfirmation = (charge: ChargeItem) => {
    selectedCharge.value = charge;
    paymentDateLabel.value = new Date().toLocaleString();
    payForm.reset();
    payForm.clearErrors();
};

const confirmPaymentReceived = () => {
    if (!selectedCharge.value) return;

    const chargeId = selectedCharge.value.id;
    payForm.post(route('admin.charges.pay', { charge: chargeId }), {
        preserveScroll: true,
        onSuccess: () => {
            selectedCharge.value = null;
            receiptUrl.value = route('admin.charges.receipt', { charge: chargeId });
            receiptOpen.value = true;
        },
    });
};

const openReceipt = (charge: ChargeItem) => {
    receiptUrl.value = route('admin.charges.receipt', { charge: charge.id });
    receiptOpen.value = true;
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
    <Head title="Book Charges" />

    <ShelfFlowLayout title="Damaged & Lost Book Charges" :breadcrumbs="breadcrumbs">
        <div class="space-y-6">
            <div class="grid gap-4 sm:grid-cols-2">
                <div class="shelf-surface p-5">
                    <p class="text-xs font-medium uppercase tracking-wider text-slate-500">Outstanding Unpaid Charges</p>
                    <p class="mt-1 text-2xl font-bold text-red-600">₱{{ summary.totalUnpaid.toFixed(2) }}</p>
                </div>
                <div class="shelf-surface p-5">
                    <p class="text-xs font-medium uppercase tracking-wider text-slate-500">Total Collected</p>
                    <p class="mt-1 text-2xl font-bold text-emerald-600">₱{{ summary.totalPaid.toFixed(2) }}</p>
                </div>
            </div>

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
                            aria-label="Searching charges"
                        />
                    </div>
                    <select
                        v-model="status"
                        @change="applyFilters"
                        class="h-10 rounded-lg border border-slate-300 bg-white px-3 text-sm text-[#0F172A] focus:border-[#2563EB] focus:outline-none"
                    >
                        <option value="">All Statuses</option>
                        <option value="unpaid">Unpaid</option>
                        <option value="paid">Paid</option>
                    </select>
                    <Button type="submit" variant="outline" class="h-10 rounded-lg border-slate-300 text-slate-700"> Filter </Button>
                </form>
            </div>
            <p v-if="searchFailed" role="alert" class="text-sm text-red-600">Could not load charges. Please try again.</p>

            <div class="shelf-table-shell">
                <div v-if="charges.data.length === 0" class="flex flex-col items-center justify-center px-6 py-16 text-center">
                    <Receipt class="h-10 w-10 text-slate-300" />
                    <h3 class="mt-4 text-base font-semibold text-[#0F172A]">No book charges found</h3>
                    <p class="mt-1 text-sm text-slate-500">Damaged or lost book charges will appear here.</p>
                </div>

                <div v-else class="overflow-x-auto">
                    <table class="w-full text-left text-sm">
                        <thead class="border-b border-slate-200 bg-slate-50 text-xs font-semibold uppercase tracking-wider text-slate-500">
                            <tr>
                                <th class="px-6 py-3.5">Borrower</th>
                                <th class="px-6 py-3.5">Book</th>
                                <th class="px-6 py-3.5">Type & Reason</th>
                                <th class="px-6 py-3.5">Amount</th>
                                <th class="px-6 py-3.5">Status</th>
                                <th class="px-6 py-3.5 text-right">Actions</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-200">
                            <tr v-for="charge in charges.data" :key="charge.id" class="hover:bg-slate-50/70">
                                <td class="px-6 py-4">
                                    <p class="font-medium text-[#0F172A]">
                                        {{ charge.user?.name ?? charge.borrowing?.borrower_name ?? 'Deleted borrower' }}
                                    </p>
                                    <p class="text-xs text-slate-500">
                                        {{ charge.user?.email ?? charge.borrowing?.borrower_email ?? 'Account deleted' }}
                                    </p>
                                </td>
                                <td class="px-6 py-4">
                                    <p class="font-medium text-[#0F172A]">{{ charge.book.title }}</p>
                                    <p class="text-xs text-slate-500">{{ charge.book.isbn }}</p>
                                </td>
                                <td class="px-6 py-4">
                                    <span class="inline-flex rounded-full bg-slate-100 px-2 py-0.5 text-xs font-medium capitalize text-slate-700">
                                        {{ charge.charge_type }}
                                    </span>
                                    <p class="mt-1 text-xs text-slate-600">{{ charge.reason }}</p>
                                </td>
                                <td class="whitespace-nowrap px-6 py-4 font-semibold text-[#0F172A]">₱{{ charge.amount }}</td>
                                <td class="whitespace-nowrap px-6 py-4">
                                    <StatusBadge :status="charge.status" />
                                </td>
                                <td class="whitespace-nowrap px-6 py-4 text-right">
                                    <Button
                                        v-if="charge.status === 'unpaid'"
                                        type="button"
                                        size="sm"
                                        :disabled="payForm.processing"
                                        @click="openPaymentConfirmation(charge)"
                                        class="h-8 rounded-lg bg-[#2563EB] px-3 text-xs text-white hover:bg-[#1D4ED8]"
                                    >
                                        <Check class="mr-1.5 h-3.5 w-3.5" />
                                        Record Payment
                                    </Button>
                                    <button
                                        v-else-if="charge.payment"
                                        type="button"
                                        class="text-xs font-medium text-[#2563EB] hover:underline"
                                        @click="openReceipt(charge)"
                                    >
                                        View receipt · Paid {{ formatDate(charge.paid_at) }}
                                    </button>
                                    <span v-else class="text-xs text-slate-400">Paid {{ formatDate(charge.paid_at) }}</span>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <div
                    v-if="charges.links.length > 3"
                    class="flex flex-wrap items-center justify-end gap-1 border-t border-slate-200 bg-slate-50/60 px-6 py-3.5"
                >
                    <template v-for="link in charges.links" :key="link.label">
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
                v-if="selectedCharge"
                class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/60 p-4"
                @click.self="selectedCharge = null"
            >
                <div class="shelf-modal-panel w-full max-w-lg rounded-xl bg-white p-6 shadow-xl">
                    <div class="mb-5 flex items-start justify-between gap-4">
                        <div>
                            <h2 class="text-lg font-semibold text-[#0F172A]">Confirm payment received</h2>
                            <p class="mt-1 text-sm text-slate-500">Review the payment before recording it.</p>
                        </div>
                        <button type="button" aria-label="Close payment dialog" @click="selectedCharge = null">
                            <X class="h-5 w-5 text-slate-400" />
                        </button>
                    </div>

                    <dl class="grid grid-cols-2 gap-x-4 gap-y-3 rounded-lg bg-slate-50 p-4 text-sm">
                        <dt class="text-slate-500">Borrower</dt>
                        <dd class="text-right font-medium text-[#0F172A]">
                            {{ selectedCharge.user?.name ?? selectedCharge.borrowing?.borrower_name ?? 'Deleted borrower' }}
                        </dd>
                        <dt class="text-slate-500">Book</dt>
                        <dd class="text-right font-medium text-[#0F172A]">{{ selectedCharge.book.title }}</dd>
                        <dt class="text-slate-500">Charge description</dt>
                        <dd class="text-right text-[#0F172A]">{{ selectedCharge.reason }}</dd>
                        <dt class="text-slate-500">Total due</dt>
                        <dd class="text-right font-medium text-[#0F172A]">₱{{ selectedCharge.amount }}</dd>
                        <dt class="text-slate-500">Payment received</dt>
                        <dd class="text-right font-semibold text-emerald-700">₱{{ selectedCharge.amount }}</dd>
                        <dt class="text-slate-500">Payment date</dt>
                        <dd class="text-right text-[#0F172A]">{{ paymentDateLabel }}</dd>
                    </dl>

                    <form class="mt-4 space-y-4" @submit.prevent="confirmPaymentReceived">
                        <div class="grid gap-1.5">
                            <label for="payment-reference" class="text-sm font-medium text-[#0F172A]">
                                Payment reference <span class="font-normal text-slate-500">(optional)</span>
                            </label>
                            <Input
                                id="payment-reference"
                                v-model="payForm.payment_reference"
                                maxlength="100"
                                placeholder="Receipt or transaction number"
                            />
                            <InputError :message="payForm.errors.payment_reference" />
                            <InputError :message="payForm.errors.charge" />
                        </div>
                        <div class="flex justify-end gap-2">
                            <Button type="button" variant="outline" class="rounded-lg border-slate-300" @click="selectedCharge = null">
                                Cancel
                            </Button>
                            <Button type="submit" :disabled="payForm.processing" class="rounded-lg bg-[#2563EB] text-white hover:bg-[#1D4ED8]">
                                <LoaderCircle v-if="payForm.processing" class="mr-2 h-4 w-4 animate-spin" />
                                Confirm Payment Received
                            </Button>
                        </div>
                    </form>
                </div>
            </div>
        </Transition>

        <PaymentReceiptDialog v-model:open="receiptOpen" :receipt-url="receiptUrl" />
    </ShelfFlowLayout>
</template>
