<script setup lang="ts">
import { type SharedData } from '@/types';
import { usePage } from '@inertiajs/vue3';
import { computed, onBeforeUnmount, watch } from 'vue';

const page = usePage<SharedData>();
const userId = computed(() => page.props.auth.user?.id ?? null);
const timeoutMilliseconds = computed(() => page.props.idleTimeoutSeconds * 1000);
const heartbeatInterval = 60 * 1000;
let cleanup: (() => void) | null = null;

const csrfToken = () => {
    const cookie = document.cookie.split('; ').find((value) => value.startsWith('XSRF-TOKEN='));
    return cookie ? decodeURIComponent(cookie.slice('XSRF-TOKEN='.length)) : '';
};

const sendRequest = async (endpoint: string) => {
    return fetch(endpoint, {
        method: 'POST',
        credentials: 'same-origin',
        headers: {
            Accept: 'application/json',
            'X-Requested-With': 'XMLHttpRequest',
            'X-XSRF-TOKEN': csrfToken(),
        },
    });
};

const redirectToLogin = (expiredKey: string) => {
    localStorage.setItem(expiredKey, String(Date.now()));
    window.location.assign('/login');
};

watch(
    userId,
    (id) => {
        cleanup?.();
        cleanup = null;

        if (id === null) return;

        const activityKey = `shelfflow:last-activity:${id}`;
        const expiredKey = `shelfflow:session-expired:${id}`;
        let lastActivityAt = Date.now();
        let lastHeartbeatAt = Date.now();
        let timeout: ReturnType<typeof setTimeout>;
        let checkingExpiration = false;

        localStorage.removeItem(expiredKey);
        localStorage.setItem(activityKey, String(lastActivityAt));

        const scheduleExpiryCheck = () => {
            clearTimeout(timeout);
            const remaining = Math.max(0, timeoutMilliseconds.value - (Date.now() - lastActivityAt));
            timeout = setTimeout(checkExpiry, remaining === 0 ? 1000 : remaining);
        };

        const applyActivity = (timestamp: number, publish: boolean) => {
            if (!Number.isFinite(timestamp) || timestamp <= lastActivityAt) return;
            lastActivityAt = timestamp;
            if (publish) localStorage.setItem(activityKey, String(timestamp));
            scheduleExpiryCheck();
        };

        const heartbeat = async () => {
            const now = Date.now();
            if (now - lastHeartbeatAt < heartbeatInterval) return;
            lastHeartbeatAt = now;

            try {
                const response = await sendRequest('/session/activity');
                if (!response.ok) {
                    if (response.status === 401) redirectToLogin(expiredKey);
                    return;
                }

                const result = (await response.json()) as { lastActivityAt: number | null };
                if (result.lastActivityAt === null) {
                    redirectToLogin(expiredKey);
                    return;
                }

                applyActivity(result.lastActivityAt * 1000, true);
            } catch (error) {
                console.error('Unable to refresh the authenticated session activity.', error);
            }
        };

        const recordActivity = () => {
            const now = Date.now();
            if (now - lastActivityAt < 1000) return;
            applyActivity(now, true);
            void heartbeat();
        };

        const checkExpiry = async () => {
            if (checkingExpiration || Date.now() - lastActivityAt < timeoutMilliseconds.value) {
                scheduleExpiryCheck();
                return;
            }

            checkingExpiration = true;
            try {
                const response = await sendRequest('/session/expire');
                if (response.status === 401) {
                    redirectToLogin(expiredKey);
                    return;
                }

                if (!response.ok) {
                    scheduleExpiryCheck();
                    return;
                }

                const result = (await response.json()) as { lastActivityAt: number | null };
                if (result.lastActivityAt === null) {
                    redirectToLogin(expiredKey);
                    return;
                }

                const serverActivityAt = result.lastActivityAt * 1000;
                const sharedActivityAt = Number(localStorage.getItem(activityKey)) || 0;
                const latestActivityAt = Math.max(serverActivityAt, sharedActivityAt);
                if (latestActivityAt > lastActivityAt) {
                    applyActivity(latestActivityAt, true);
                } else {
                    scheduleExpiryCheck();
                }
            } catch (error) {
                console.error('Unable to check whether the authenticated session expired.', error);
                scheduleExpiryCheck();
            } finally {
                checkingExpiration = false;
            }
        };

        const handleStorage = (event: StorageEvent) => {
            if (event.key === expiredKey && event.newValue) {
                window.location.assign('/login');
                return;
            }
            if (event.key === activityKey && event.newValue) {
                applyActivity(Number(event.newValue), false);
            }
        };

        const handleVisibility = () => {
            if (document.visibilityState === 'visible') {
                const sharedActivity = Number(localStorage.getItem(activityKey));
                if (sharedActivity) applyActivity(sharedActivity, false);
                scheduleExpiryCheck();
            }
        };

        document.addEventListener('pointerdown', recordActivity, { passive: true });
        document.addEventListener('pointermove', recordActivity, { passive: true });
        document.addEventListener('keydown', recordActivity);
        document.addEventListener('touchstart', recordActivity, { passive: true });
        document.addEventListener('wheel', recordActivity, { passive: true });
        window.addEventListener('storage', handleStorage);
        document.addEventListener('visibilitychange', handleVisibility);
        scheduleExpiryCheck();

        cleanup = () => {
            clearTimeout(timeout);
            document.removeEventListener('pointerdown', recordActivity);
            document.removeEventListener('pointermove', recordActivity);
            document.removeEventListener('keydown', recordActivity);
            document.removeEventListener('touchstart', recordActivity);
            document.removeEventListener('wheel', recordActivity);
            window.removeEventListener('storage', handleStorage);
            document.removeEventListener('visibilitychange', handleVisibility);
        };
    },
    { immediate: true },
);

onBeforeUnmount(() => cleanup?.());
</script>

<template>
    <span class="hidden" aria-hidden="true" />
</template>
