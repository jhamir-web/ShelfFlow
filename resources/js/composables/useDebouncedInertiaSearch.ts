import type { VisitHelperOptions } from '@inertiajs/core';
import { router } from '@inertiajs/vue3';
import { onBeforeUnmount, ref } from 'vue';

type SearchVisit = (options: VisitHelperOptions) => void;

export function useDebouncedInertiaSearch(defaultDelay = 300) {
    const isLoading = ref(false);
    const hasError = ref(false);
    let timer: ReturnType<typeof setTimeout> | undefined;
    let cancelActiveVisit: VoidFunction | undefined;
    let sequence = 0;
    let activeSequence = 0;

    const finish = (requestSequence: number) => {
        if (requestSequence !== sequence || activeSequence !== requestSequence) return;

        activeSequence = 0;
        cancelActiveVisit = undefined;
        isLoading.value = false;
    };

    const fail = () => {
        if (activeSequence === 0 || activeSequence !== sequence) return;

        hasError.value = true;
        finish(activeSequence);
    };

    const removeExceptionListener = router.on('exception', fail);
    const removeInvalidListener = router.on('invalid', fail);

    const cancel = () => {
        if (timer) clearTimeout(timer);
        timer = undefined;
        sequence += 1;
        activeSequence = 0;
        isLoading.value = false;

        const cancelVisit = cancelActiveVisit;
        cancelActiveVisit = undefined;
        cancelVisit?.();
    };

    const visit = (startVisit: SearchVisit, delay = defaultDelay) => {
        if (timer) clearTimeout(timer);

        sequence += 1;
        const requestSequence = sequence;
        activeSequence = 0;
        hasError.value = false;
        isLoading.value = false;

        const cancelPreviousVisit = cancelActiveVisit;
        cancelActiveVisit = undefined;
        cancelPreviousVisit?.();

        timer = setTimeout(
            () => {
                if (requestSequence !== sequence) return;

                activeSequence = requestSequence;
                isLoading.value = true;

                startVisit({
                    onCancelToken: ({ cancel: cancelVisit }) => {
                        if (requestSequence === sequence) cancelActiveVisit = cancelVisit;
                    },
                    onStart: () => {
                        if (requestSequence === sequence) isLoading.value = true;
                    },
                    onCancel: () => finish(requestSequence),
                    onError: () => {
                        if (requestSequence === sequence) hasError.value = true;
                    },
                    onFinish: () => finish(requestSequence),
                });
            },
            Math.max(0, delay),
        );
    };

    onBeforeUnmount(() => {
        cancel();
        removeExceptionListener();
        removeInvalidListener();
    });

    return { isLoading, hasError, visit, cancel };
}
