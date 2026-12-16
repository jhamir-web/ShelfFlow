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

interface RealtimeRegistration {
    props: string[];
    activities?: string[];
}

const borrowingRealtimeProps = new Map<symbol, RealtimeRegistration>();

export function getBorrowingRealtimeProps(activity?: string): string[] {
    const props = new Set<string>();
    borrowingRealtimeProps.forEach((registration) => {
        if (activity && registration.activities && !registration.activities.includes(activity)) return;
        registration.props.forEach((item) => props.add(item));
    });

    return [...props];
}

export function useBorrowingRealtime(only: string[], activities?: string[]) {
    const key = Symbol('borrowing-realtime-props');
    borrowingRealtimeProps.set(key, { props: only, activities });
    onBeforeUnmount(() => borrowingRealtimeProps.delete(key));
}
