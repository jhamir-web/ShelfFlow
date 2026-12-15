<script setup lang="ts">
import { BookOpen, X } from 'lucide-vue-next';
import { onBeforeUnmount, ref, watch } from 'vue';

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

const imageFailed = ref(false);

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

watch(
    () => props.src,
    () => {
        imageFailed.value = false;
    },
);

onBeforeUnmount(() => {
    document.body.style.overflow = '';
    window.removeEventListener('keydown', handleKeydown);
});
</script>

<template>
    <Teleport to="body">
        <Transition name="shelf-modal">
            <div
                v-if="open && src"
                role="dialog"
                aria-modal="true"
                :aria-label="alt"
                @click="emit('close')"
                class="backdrop-blur-xs fixed inset-0 z-[100] flex items-center justify-center overflow-y-auto bg-slate-950/85 p-3 sm:p-4"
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
                    v-if="!imageFailed"
                    :src="src"
                    :alt="alt"
                    @error="imageFailed = true"
                    @click.stop
                    class="shelf-modal-panel max-h-[85dvh] max-w-[94vw] rounded-lg object-contain shadow-2xl sm:max-w-[90vw]"
                />
                <div
                    v-else
                    role="img"
                    :aria-label="`${alt} unavailable`"
                    @click.stop
                    class="flex h-[60dvh] max-h-[85dvh] w-[40dvh] max-w-[94vw] items-center justify-center rounded-lg border border-white/20 bg-gradient-to-br from-[#393D3F] to-[#546A7B] text-[#C6C5B9] shadow-2xl"
                >
                    <BookOpen class="h-12 w-12" aria-hidden="true" />
                </div>
            </div>
        </Transition>
    </Teleport>
</template>
