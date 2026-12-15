<script setup lang="ts">
import { BookOpen } from 'lucide-vue-next';
import { ref, watch } from 'vue';

const props = defineProps<{
    src: string | null;
    alt: string;
}>();

const failed = ref(false);

watch(
    () => props.src,
    () => {
        failed.value = false;
    },
);
</script>

<template>
    <div class="relative aspect-[2/3] shrink-0 overflow-hidden rounded-lg border border-border bg-muted">
        <img
            v-if="props.src && !failed"
            :src="props.src"
            :alt="props.alt"
            loading="lazy"
            decoding="async"
            class="h-full w-full object-cover"
            @error="failed = true"
        />
        <div
            v-else
            role="img"
            :aria-label="`${props.alt} unavailable`"
            class="flex h-full w-full flex-col items-center justify-center gap-1 bg-gradient-to-br from-[#393D3F] to-[#546A7B] text-white"
        >
            <BookOpen class="h-5 w-5 text-[#C6C5B9]" aria-hidden="true" />
            <span class="text-[7px] font-semibold tracking-wide">ShelfFlow</span>
        </div>
    </div>
</template>
