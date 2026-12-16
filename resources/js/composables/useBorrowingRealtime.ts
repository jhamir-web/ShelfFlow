import { onBeforeUnmount } from 'vue';

export interface BorrowingLifecyclePayload {
    activity: string;
    borrowing_id: number;
    borrower_id: number;
    borrower_name: string | null;
    book_id: number;
    book_title: string;
    status: string;
    return_status: string;
    available_copies: number;
}

const borrowingRealtimeProps = new Map<symbol, string[]>();

export function getBorrowingRealtimeProps(): string[] {
    const props = new Set<string>();
    borrowingRealtimeProps.forEach((items) => items.forEach((item) => props.add(item)));

    return [...props];
}

export function useBorrowingRealtime(only: string[]) {
    const key = Symbol('borrowing-realtime-props');
    borrowingRealtimeProps.set(key, only);
    onBeforeUnmount(() => borrowingRealtimeProps.delete(key));
}
