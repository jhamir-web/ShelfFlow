import type { LucideIcon } from 'lucide-vue-next';
import type { PageProps } from '@inertiajs/core';

export interface Auth {
    user: User;
}

export interface BreadcrumbItem {
    title: string;
    href: string;
}

export interface NavItem {
    title: string;
    href: string;
    icon?: LucideIcon;
    isActive?: boolean;
}

export interface SharedData extends PageProps {
    name: string;
    quote: { message: string; author: string };
    auth: Auth;
    flash: {
        success?: string | null;
        error?: string | null;
        warning?: string | null;
        info?: string | null;
        temporaryPassword?: string | null;
    };
    idleTimeoutSeconds: number;
    unpaidFinesCount?: number;
    ziggy: {
        location: string;
        url: string;
        port: null | number;
        defaults: Record<string, unknown>;
        routes: Record<string, string>;
    };
    unreadNotificationsCount?: number;
    adminNotifications?: AdminActivityNotification[];
    adminSidebarCounts?: AdminSidebarCounts | null;
}

export interface AdminSidebarCounts {
    pendingBorrowings: number;
    pendingReturns: number;
    unpaidCharges: number;
    unpaidFines: number;
}

export interface AdminActivityNotification {
    id: number;
    type: string;
    title: string;
    message: string;
    read_at: string | null;
    created_at: string;
}

export interface User {
    id: number;
    name: string;
    email: string;
    avatar?: string | null;
    role?: string;
    email_verified_at: string | null;
    created_at: string;
    updated_at: string;
    must_change_password?: boolean;
    is_active?: boolean;
}

export type BreadcrumbItemType = BreadcrumbItem;
