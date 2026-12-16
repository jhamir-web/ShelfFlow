<script setup lang="ts">
import { Button } from '@/components/ui/button';
import ShelfFlowLayout from '@/layouts/ShelfFlowLayout.vue';
import { type BreadcrumbItem } from '@/types';
import { Head, Link, useForm } from '@inertiajs/vue3';
import { Bell, Check, CheckCheck } from 'lucide-vue-next';

interface NotificationItem {
    id: number;
    type: string;
    title: string;
    message: string;
    read_at: string | null;
    created_at: string;
}

interface PaginationLink {
    url: string | null;
    label: string;
    active: boolean;
}

interface Props {
    notifications: {
        data: NotificationItem[];
        links: PaginationLink[];
    };
}

defineProps<Props>();

const breadcrumbs: BreadcrumbItem[] = [
    { title: 'Borrower', href: route('borrower.dashboard') },
    { title: 'Notifications' },
];

const form = useForm({});

const isUrgent = (notification: NotificationItem) => notification.type === 'overdue';

const markAsRead = (id: number) => {
    form.post(route('borrower.notifications.read', id), { preserveScroll: true });
};

const markAllAsRead = () => {
    form.post(route('borrower.notifications.read-all'), { preserveScroll: true });
};

const formatDate = (value: string) => {
    return new Date(value).toLocaleString('en-US', {
        timeZone: 'Asia/Manila',
        year: 'numeric',
        month: 'short',
        day: 'numeric',
        hour: 'numeric',
        minute: '2-digit',
    });
};
</script>

<template>
    <Head title="Notifications" />

    <ShelfFlowLayout title="Notifications" :breadcrumbs="breadcrumbs">
        <div class="space-y-6">
            <div class="shelf-toolbar sm:flex-row sm:items-center sm:justify-between">
                <p class="text-sm text-slate-600">Stay updated on your borrowing requests, due dates, returns, and fines.</p>
                <Button
                    v-if="notifications.data.some((n) => !n.read_at)"
                    type="button"
                    variant="outline"
                    size="sm"
                    :disabled="form.processing"
                    @click="markAllAsRead"
                    class="rounded-lg border-slate-300 text-xs"
                >
                    <CheckCheck class="mr-1.5 h-3.5 w-3.5" />
                    Mark all as read
                </Button>
            </div>

            <div class="shelf-table-shell">
                <div v-if="notifications.data.length === 0" class="flex flex-col items-center justify-center px-6 py-16 text-center">
                    <Bell class="h-10 w-10 text-slate-300" />
                    <h3 class="mt-4 text-base font-semibold text-[#0F172A]">No notifications</h3>
                    <p class="mt-1 text-sm text-slate-500">You're all caught up.</p>
                </div>

                <div v-else class="divide-y divide-slate-200">
                    <div
                        v-for="item in notifications.data"
                        :key="item.id"
                        :class="[
                            'flex items-start justify-between gap-4 px-6 py-4 transition-colors',
                            isUrgent(item)
                                ? !item.read_at
                                    ? 'bg-red-50/70 dark:bg-red-950/30'
                                    : 'bg-red-50/30 dark:bg-red-950/20'
                                : !item.read_at
                                  ? 'bg-blue-50/40'
                                  : 'bg-white',
                        ]"
                    >
                        <div class="min-w-0 flex-1">
                            <div class="flex items-center gap-2">
                                <Transition
                                    enter-active-class="transition duration-150 ease-out"
                                    enter-from-class="scale-75 opacity-0"
                                    enter-to-class="scale-100 opacity-100"
                                    leave-active-class="transition duration-100 ease-in"
                                    leave-from-class="scale-100 opacity-100"
                                    leave-to-class="scale-75 opacity-0"
                                >
                                    <span
                                        v-if="!item.read_at"
                                        :class="[
                                            'h-2 w-2 shrink-0 rounded-full',
                                            isUrgent(item) ? 'bg-red-600 dark:bg-red-400' : 'bg-[#2563EB]',
                                        ]"
                                    />
                                </Transition>
                                <p
                                    :class="[
                                        'break-words font-semibold',
                                        isUrgent(item) ? 'text-red-800 dark:text-red-200' : 'text-[#0F172A]',
                                    ]"
                                >
                                    {{ item.title }}
                                </p>
                                <span
                                    v-if="isUrgent(item)"
                                    class="rounded-full bg-red-100 px-2 py-0.5 text-[10px] font-semibold uppercase tracking-wide text-red-700 dark:bg-red-900/60 dark:text-red-200"
                                >
                                    Urgent
                                </span>
                            </div>
                            <p
                                :class="[
                                    'mt-1 break-words text-sm',
                                    isUrgent(item) ? 'text-red-800 dark:text-red-200' : 'text-slate-600',
                                ]"
                            >
                                {{ item.message }}
                            </p>
                            <p class="mt-1.5 text-xs text-slate-400">{{ formatDate(item.created_at) }}</p>
                        </div>

                        <Button
                            v-if="!item.read_at"
                            type="button"
                            variant="outline"
                            size="sm"
                            :disabled="form.processing"
                            @click="markAsRead(item.id)"
                            class="shrink-0 rounded-lg border-slate-200 text-xs"
                        >
                            <Check class="mr-1 h-3.5 w-3.5" />
                            Mark read
                        </Button>
                    </div>
                </div>

                <div v-if="notifications.links.length > 3" class="flex flex-wrap items-center justify-end gap-1 border-t border-slate-200 bg-slate-50/60 px-6 py-3.5">
                    <template v-for="link in notifications.links" :key="link.label">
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
    </ShelfFlowLayout>
</template>
