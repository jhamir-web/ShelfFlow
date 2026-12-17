<script setup lang="ts">
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';

defineProps<{
    open: boolean;
    receiptUrl: string | null;
}>();

const emit = defineEmits<{
    'update:open': [value: boolean];
}>();
</script>

<template>
    <Dialog :open="open" @update:open="emit('update:open', $event)">
        <DialogContent class="max-w-4xl overflow-hidden p-0">
            <DialogHeader class="px-6 pt-5 pr-12">
                <DialogTitle>Payment receipt</DialogTitle>
                <DialogDescription>View, print, or download this confirmed payment receipt.</DialogDescription>
            </DialogHeader>
            <iframe
                v-if="open && receiptUrl"
                :key="receiptUrl"
                :src="receiptUrl"
                title="Payment receipt"
                class="h-[70vh] w-full border-0 bg-white"
            />
        </DialogContent>
    </Dialog>
</template>
