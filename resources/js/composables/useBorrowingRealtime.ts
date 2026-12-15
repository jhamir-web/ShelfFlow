import type { SharedData } from '@/types';
import { router, usePage } from '@inertiajs/vue3';
import { useEcho } from '@laravel/echo-vue';

interface BorrowingLifecyclePayload {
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

export function useBorrowingRealtime(only: string[]) {
    const page = usePage<SharedData>();
    const user = page.props.auth.user;
    const channel = user.role === 'admin' ? 'admin' : `App.Models.User.${user.id}`;

    useEcho<BorrowingLifecyclePayload>(
        channel,
        '.borrowing.lifecycle',
        () => {
            router.reload({
                only,
            });
        },
        [],
        'private',
    );
}
