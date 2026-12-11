<script setup lang="ts">
import { X } from 'lucide-vue-next';
import { onBeforeUnmount, watch } from 'vue';

interface Props {
    open: boolean;
    src: string | null;
    alt?: string;
}

const props = withDefaults(defineProps<Props>(), {
    alt: 'Book cover preview',
});

const emit = defineEmits<{
    close: [];
}>();

const handleKeydown = (event: KeyboardEvent) => {
    if (event.key === 'Escape' && props.open) {
        emit('close');
    }
};

watch(
    () => props.open,
    (isOpen) => {
        if (isOpen) {
            document.body.style.overflow = 'hidden';
            window.addEventListener('keydown', handleKeydown);
        } else {
            document.body.style.overflow = '';
            window.removeEventListener('keydown', handleKeydown);
        }
    },
    { immediate: true },
);

onBeforeUnmount(() => {
    document.body.style.overflow = '';
    window.removeEventListener('keydown', handleKeydown);
});
</script>

<template>
    <Teleport to="body">
        <Transition
            enter-active-class="transition-opacity duration-150"
            enter-from-class="opacity-0"
            enter-to-class="opacity-100"
            leave-active-class="transition-opacity duration-150"
            leave-from-class="opacity-100"
            leave-to-class="opacity-0"
        >
            <div
                v-if="open && src"
                role="dialog"
                aria-modal="true"
                :aria-label="alt"
                @click="emit('close')"
                class="fixed inset-0 z-[100] flex items-center justify-center bg-slate-950/85 p-4 backdrop-blur-xs"
            >
                <button
                    type="button"
                    @click.stop="emit('close')"
                    aria-label="Close cover preview"
                    class="fixed right-4 top-4 z-10 flex h-10 w-10 items-center justify-center rounded-full bg-white/15 text-white transition-colors hover:bg-white/25 focus:outline-none focus:ring-2 focus:ring-white"
                >
                    <X class="h-5 w-5" />
                </button>

                <img
                    :src="src"
                    :alt="alt"
                    @click.stop
                    class="max-h-[85dvh] max-w-[90vw] rounded-lg object-contain shadow-2xl"
                />
            </div>
        </Transition>
    </Teleport>
</template>
