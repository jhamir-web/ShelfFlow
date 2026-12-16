<script setup lang="ts">
import { type SharedData } from '@/types';
import { usePage } from '@inertiajs/vue3';
import { AlertCircle, CheckCircle2, Info, TriangleAlert, X } from 'lucide-vue-next';
import { onBeforeUnmount, onMounted, ref, watch } from 'vue';

type Variant = 'success' | 'error' | 'warning' | 'info';

interface NotificationDetail {
    variant: Variant;
    message: string;
}

interface Toast {
    id: number;
    variant: Variant;
    message: string;
}

const page = usePage<SharedData>();
const notifications = ref<Toast[]>([]);
const timers = new Map<number, ReturnType<typeof setTimeout>>();
let nextId = 0;

const iconFor = (variant: Variant) => {
    switch (variant) {
        case 'success':
            return CheckCircle2;
        case 'error':
            return AlertCircle;
        case 'warning':
            return TriangleAlert;
        default:
            return Info;
    }
};

const dismiss = (id: number) => {
    const timer = timers.get(id);
    if (timer) clearTimeout(timer);
    timers.delete(id);
    notifications.value = notifications.value.filter((toast) => toast.id !== id);
};

const notify = (variant: Variant, value: unknown) => {
    if (typeof value !== 'string' || value.trim() === '') return;
    const message = value.trim();

    const existing = notifications.value.find((toast) => toast.variant === variant && toast.message === message);
    if (existing) dismiss(existing.id);

    const id = ++nextId;
    notifications.value.push({ id, variant, message });
    timers.set(
        id,
        setTimeout(() => dismiss(id), variant === 'error' || variant === 'warning' ? 8000 : 5000),
    );
};

const handleNotification = (event: Event) => {
    const detail = (event as CustomEvent<NotificationDetail>).detail;
    if (!detail) return;
    notify(detail.variant, detail.message);
};

watch(
    () => page.props.flash,
    (flash) => {
        if (!flash) return;
        for (const variant of ['success', 'error', 'warning', 'info'] as const) {
            notify(variant, flash[variant]);
        }
    },
    { immediate: true, deep: true },
);

watch(
    () => page.props.errors,
    (errors) => {
        if (!errors) return;
        const entries = Object.entries(errors).filter(([, message]) => typeof message === 'string' && message.trim() !== '');
        const preferred = entries.find(([key]) => key.startsWith('cover_image')) ?? entries[0];
        if (preferred) notify('error', preferred[1]);
    },
    { immediate: true, deep: true },
);

onMounted(() => {
    window.addEventListener('shelfflow:notification', handleNotification);
});

onBeforeUnmount(() => {
    window.removeEventListener('shelfflow:notification', handleNotification);
    for (const timer of timers.values()) clearTimeout(timer);
});
</script>

<template>
    <div class="pointer-events-none fixed right-4 top-4 z-[200] flex w-[min(90vw,24rem)] flex-col gap-3 sm:right-6 sm:top-6">
        <TransitionGroup name="toast" tag="div" class="flex flex-col gap-3">
            <section
                v-for="notification in notifications"
                :key="notification.id"
                :role="notification.variant === 'error' ? 'alert' : 'status'"
                aria-live="polite"
                class="pointer-events-auto flex items-start gap-3 rounded-xl border border-border bg-background p-4 text-foreground shadow-lg"
            >
                <component
                    :is="iconFor(notification.variant)"
                    :class="[
                        'mt-0.5 h-5 w-5 shrink-0',
                        notification.variant === 'success' && 'text-emerald-600 dark:text-emerald-400',
                        notification.variant === 'error' && 'text-red-600 dark:text-red-400',
                        notification.variant === 'warning' && 'text-amber-600 dark:text-amber-400',
                        notification.variant === 'info' && 'text-blue-600 dark:text-blue-400',
                    ]"
                    aria-hidden="true"
                />
                <p class="min-w-0 flex-1 text-sm leading-5">{{ notification.message }}</p>
                <button
                    type="button"
                    class="rounded-md p-1 text-muted-foreground transition hover:bg-muted hover:text-foreground focus:outline-none focus:ring-2 focus:ring-ring"
                    aria-label="Dismiss notification"
                    @click="dismiss(notification.id)"
                >
                    <X class="h-4 w-4" aria-hidden="true" />
                </button>
            </section>
        </TransitionGroup>
    </div>
</template>

<style scoped>
.toast-enter-active,
.toast-leave-active,
.toast-move {
    transition:
        opacity 180ms ease,
        transform 180ms ease;
}

.toast-enter-from,
.toast-leave-to {
    opacity: 0;
    transform: translateY(-0.5rem);
}

@media (prefers-reduced-motion: reduce) {
    .toast-enter-active,
    .toast-leave-active,
    .toast-move {
        transition: none;
    }
}
</style>
