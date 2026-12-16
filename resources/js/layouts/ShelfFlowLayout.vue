<script setup lang="ts">
import { type AdminSidebarCounts, type BreadcrumbItem, type SharedData } from '@/types';
import { useAppearance } from '@/composables/useAppearance';
import { Link, router, usePage } from '@inertiajs/vue3';
import { onClickOutside } from '@vueuse/core';
import {
    Bell,
    BookMarked,
    BookOpen,
    Check,
    CheckCheck,
    ChevronLeft,
    ChevronRight,
    ClipboardList,
    FileBarChart,
    FolderTree,
    History,
    LayoutDashboard,
    LogOut,
    Menu,
    Moon,
    Receipt,
    RotateCcw,
    Settings,
    Sun,
    User,
    Users,
    X,
} from 'lucide-vue-next';
import { computed, ref } from 'vue';

interface Props {
    title: string;
    breadcrumbs?: BreadcrumbItem[];
}

withDefaults(defineProps<Props>(), {
    breadcrumbs: () => [],
});

interface NavItem {
    label: string;
    icon: any;
    routeName?: string;
    href?: string;
    active?: boolean;
    badgeKey?: keyof AdminSidebarCounts;
    badgeColor?: 'red' | 'amber' | 'blue';
    badgeCount?: number;
}

const page = usePage<SharedData>();
const user = computed(() => page.props.auth?.user ?? null);
const isAdmin = computed(() => user.value?.role === 'admin');
const adminNotifications = computed(() => page.props.adminNotifications ?? []);
const unreadNotificationsCount = computed(() => Number(page.props.unreadNotificationsCount ?? 0));
const adminSidebarCounts = computed(() => page.props.adminSidebarCounts ?? null);
const { isDark, updateAppearance } = useAppearance();

const sidebarCollapsed = ref(false);
const mobileMenuOpen = ref(false);
const profileMenuOpen = ref(false);
const adminNotificationMenuOpen = ref(false);
const profileMenuElement = ref<HTMLElement | null>(null);
const adminNotificationMenuElement = ref<HTMLElement | null>(null);

onClickOutside(profileMenuElement, () => {
    profileMenuOpen.value = false;
});

onClickOutside(adminNotificationMenuElement, () => {
    adminNotificationMenuOpen.value = false;
});

const toggleTheme = () => {
    updateAppearance(isDark.value ? 'light' : 'dark');
};

const markAdminNotificationAsRead = (id: number) => {
    router.post(route('admin.notifications.read', id), {}, { preserveScroll: true });
};

const markAllAdminNotificationsAsRead = () => {
    router.post(route('admin.notifications.read-all'), {}, { preserveScroll: true });
};

const adminActivityLabel = (type: string) => {
    switch (type) {
        case 'admin_registration':
            return 'Registration';
        case 'admin_borrowing_request':
            return 'Borrowing request';
        case 'admin_return_request':
            return 'Return request';
        default:
            return 'Activity';
    }
};

const formatNotificationDate = (value: string) =>
    new Date(value).toLocaleString('en-US', {
        timeZone: 'Asia/Manila',
        month: 'short',
        day: 'numeric',
        hour: 'numeric',
        minute: '2-digit',
    });

const adminNav: NavItem[] = [
    { label: 'Dashboard', icon: LayoutDashboard, routeName: 'admin.dashboard' },
    { label: 'Books Management', icon: BookOpen, routeName: 'admin.books.index' },
    { label: 'Categories', icon: FolderTree, routeName: 'admin.categories.index' },
    { label: 'Borrowers', icon: Users, routeName: 'admin.borrowers.index' },
    { label: 'Borrow Requests', icon: ClipboardList, routeName: 'admin.borrowings.index', badgeKey: 'pendingBorrowings', badgeColor: 'red' },
    { label: 'Active Borrowings', icon: BookMarked, routeName: 'admin.borrowings.active' },
    { label: 'Return Management', icon: RotateCcw, routeName: 'admin.returns.index', badgeKey: 'pendingReturns', badgeColor: 'amber' },
    { label: 'Fines', icon: Receipt, routeName: 'admin.fines.index' },
    { label: 'Book Charges', icon: Receipt, routeName: 'admin.charges.index', badgeKey: 'unpaidCharges', badgeColor: 'blue' },
    { label: 'Reports', icon: FileBarChart, routeName: 'admin.reports.index' },
    { label: 'System Settings', icon: Settings, routeName: 'admin.settings.edit' },
    { label: 'My Profile', icon: User, routeName: 'profile.edit' },
];

const borrowerNav: NavItem[] = [
    { label: 'Dashboard', icon: LayoutDashboard, routeName: 'borrower.dashboard' },
    { label: 'Browse Books', icon: BookOpen, routeName: 'borrower.books.index' },
    { label: 'My Borrowings', icon: BookMarked, routeName: 'borrower.borrowings.index' },
    { label: 'Borrowing History', icon: History, routeName: 'borrower.history.index' },
    { label: 'My Fines', icon: Receipt, routeName: 'borrower.fines.index' },
    { label: 'Book Charges', icon: Receipt, routeName: 'borrower.charges.index' },
    { label: 'Notifications', icon: Bell, routeName: 'borrower.notifications.index' },
    { label: 'My Profile', icon: User, routeName: 'profile.edit' },
];

const navItems = computed(() => {
    const items = isAdmin.value ? adminNav : borrowerNav;
    return items.map((item) => {
        const hasRoute = item.routeName && route().has(item.routeName);
        return {
            ...item,
            href: hasRoute ? route(item.routeName!) : undefined,
            active: hasRoute ? route().current(item.routeName!) : false,
            badgeCount: item.badgeKey && adminSidebarCounts.value ? adminSidebarCounts.value[item.badgeKey] : 0,
        };
    });
});

const badgeText = (count: number) => (count > 99 ? '99+' : String(count));

const badgeClasses = (color?: NavItem['badgeColor'], compact = false) => {
    const base = compact
        ? 'inline-flex h-4 min-w-4 shrink-0 items-center justify-center rounded-full px-0.5 text-[8px] font-semibold leading-none'
        : 'inline-flex h-5 min-w-5 shrink-0 items-center justify-center rounded-full px-1 text-[10px] font-semibold leading-none';
    const colors = {
        red: 'bg-red-100 text-red-700 dark:bg-red-900/70 dark:text-red-200',
        amber: 'bg-amber-100 text-amber-800 dark:bg-amber-900/70 dark:text-amber-200',
        blue: 'bg-blue-100 text-blue-700 dark:bg-blue-900/70 dark:text-blue-200',
    };

    return `${base} ${colors[color ?? 'blue']}`;
};

const navItemTitle = (item: NavItem) => {
    if (!sidebarCollapsed.value) return undefined;
    if (item.badgeCount) return `${item.label}: ${item.badgeCount}`;
    return item.label;
};

const logout = () => {
    router.post(route('logout'));
};
</script>

<template>
    <div class="flex min-h-dvh min-w-0 bg-background text-foreground">
        <!-- Mobile Backdrop -->
        <Transition
            enter-active-class="transition-opacity duration-200"
            enter-from-class="opacity-0"
            enter-to-class="opacity-100"
            leave-active-class="transition-opacity duration-200"
            leave-from-class="opacity-100"
            leave-to-class="opacity-0"
        >
            <div
                v-if="mobileMenuOpen"
                @click="mobileMenuOpen = false"
                class="fixed inset-0 z-40 bg-slate-900/60 backdrop-blur-xs lg:hidden"
            />
        </Transition>

        <!-- Sidebar (Desktop + Mobile Drawer) -->
        <aside
            :class="[
                'fixed inset-y-0 left-0 z-50 flex flex-col border-r border-sidebar-border bg-sidebar text-sidebar-foreground shadow-xl transition-[width,transform,background-color] duration-200 ease-in-out lg:sticky lg:top-0 lg:bottom-auto lg:h-dvh lg:self-start lg:translate-x-0 lg:shadow-none',
                sidebarCollapsed ? 'lg:w-20' : 'lg:w-64',
                mobileMenuOpen ? 'w-64 translate-x-0' : 'w-64 -translate-x-full',
            ]"
        >
            <!-- Brand Header -->
            <div class="flex h-[4.25rem] items-center justify-between border-b border-sidebar-border px-4">
                <Link
                    :href="isAdmin ? route('admin.dashboard') : route('borrower.dashboard')"
                    class="flex items-center gap-3 overflow-hidden"
                >
                    <div class="shelf-brand-mark flex h-9 w-9 shrink-0 items-center justify-center rounded-xl shadow-sm">
                        <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M4 19.5v-15A2.5 2.5 0 0 1 6.5 2H20v20H6.5a2.5 2.5 0 0 1 0-5H20" />
                        </svg>
                    </div>
                    <span v-show="!sidebarCollapsed || mobileMenuOpen" class="truncate text-lg font-bold tracking-tight text-[#0F172A]">ShelfFlow</span>
                </Link>

                <button
                    type="button"
                    @click="mobileMenuOpen = false"
                    class="rounded-lg p-1.5 text-muted-foreground hover:bg-accent hover:text-foreground lg:hidden"
                    aria-label="Close sidebar"
                >
                    <X class="h-5 w-5" />
                </button>
            </div>

            <!-- Navigation -->
            <nav class="min-h-0 flex-1 space-y-1 overflow-y-auto px-3 py-5">
                <p v-show="!sidebarCollapsed || mobileMenuOpen" class="mb-3 px-3 text-[10px] font-semibold uppercase tracking-[0.16em] text-muted-foreground">
                    {{ isAdmin ? 'Library workspace' : 'My library' }}
                </p>
                <template v-for="item in navItems" :key="item.label">
                    <Link
                        v-if="item.href"
                        :href="item.href"
                        @click="mobileMenuOpen = false"
                        :class="[
                            'group flex items-center rounded-xl py-2.5 text-sm font-medium transition-[color,background-color,box-shadow] duration-150',
                            sidebarCollapsed && !mobileMenuOpen ? 'justify-center px-2' : 'gap-3 px-3',
                            item.active
                                ? 'shelf-nav-active text-sidebar-accent-foreground'
                                : 'text-sidebar-foreground hover:bg-accent hover:text-foreground',
                        ]"
                        :title="navItemTitle(item)"
                    >
                        <span class="relative flex h-5 w-5 shrink-0 items-center justify-center">
                            <component
                                :is="item.icon"
                                :class="['h-5 w-5 shrink-0 transition-colors duration-200', item.active ? 'text-sidebar-primary' : 'text-muted-foreground group-hover:text-primary']"
                            />
                            <span
                                v-if="item.badgeCount && sidebarCollapsed && !mobileMenuOpen"
                                :class="[badgeClasses(item.badgeColor, true), 'absolute -right-3 -top-2']"
                            >
                                {{ badgeText(item.badgeCount) }}
                            </span>
                        </span>
                        <span v-show="!sidebarCollapsed || mobileMenuOpen" class="flex min-w-0 flex-1 items-center justify-between gap-2">
                            <span class="truncate">{{ item.label }}</span>
                            <span v-if="item.badgeCount" :class="badgeClasses(item.badgeColor)">
                                {{ badgeText(item.badgeCount) }}
                            </span>
                        </span>
                    </Link>

                    <div
                        v-else
                        class="flex cursor-not-allowed items-center justify-between rounded-xl px-3 py-2.5 text-sm font-medium text-muted-foreground"
                        :title="sidebarCollapsed ? `${item.label} (Coming soon)` : 'Coming soon'"
                    >
                        <div class="flex items-center gap-3 overflow-hidden">
                            <component :is="item.icon" class="h-5 w-5 shrink-0 text-muted-foreground" />
                            <span v-show="!sidebarCollapsed || mobileMenuOpen" class="truncate">{{ item.label }}</span>
                        </div>
                    </div>
                </template>
            </nav>

            <!-- Collapse Toggle (Desktop) -->
            <div class="hidden border-t border-sidebar-border p-3 lg:block">
                <button
                    type="button"
                    @click="sidebarCollapsed = !sidebarCollapsed"
                    class="flex w-full items-center justify-center gap-2 rounded-xl px-3 py-2.5 text-xs font-medium text-muted-foreground transition-colors hover:bg-accent hover:text-foreground"
                >
                    <ChevronRight v-if="sidebarCollapsed" class="h-4 w-4" />
                    <template v-else>
                        <ChevronLeft class="h-4 w-4" />
                        <span>Collapse sidebar</span>
                    </template>
                </button>
            </div>
        </aside>

        <!-- Main Content Area -->
        <div class="flex min-w-0 flex-1 flex-col">
            <!-- Top Header -->
            <header class="sticky top-0 z-30 flex h-[4.25rem] items-center justify-between border-b border-border bg-sidebar/95 px-4 shadow-xs backdrop-blur-md sm:px-6 lg:px-8">
                <div class="flex min-w-0 flex-1 items-center gap-2 sm:gap-3">
                    <button
                        type="button"
                        @click="mobileMenuOpen = true"
                        class="rounded-xl p-2 text-muted-foreground hover:bg-accent lg:hidden"
                        aria-label="Open sidebar"
                    >
                        <Menu class="h-5 w-5" />
                    </button>

                    <div class="min-w-0">
                        <h1 class="shelf-page-title truncate text-base font-semibold tracking-tight text-foreground sm:text-lg">{{ title }}</h1>
                        <nav v-if="breadcrumbs.length" aria-label="Breadcrumb" class="hidden items-center gap-1.5 text-xs text-muted-foreground sm:flex">
                            <template v-for="(crumb, index) in breadcrumbs" :key="crumb.title">
                                <span v-if="index > 0" class="text-muted-foreground/60">/</span>
                                <Link
                                    v-if="crumb.href"
                                    :href="crumb.href"
                                    class="transition-colors hover:text-primary"
                                >
                                    {{ crumb.title }}
                                </Link>
                                <span v-else class="font-medium text-foreground">{{ crumb.title }}</span>
                            </template>
                        </nav>
                    </div>
                </div>

                <!-- User Profile Menu & Notification Bell -->
                <div class="flex shrink-0 items-center gap-1 sm:gap-2">
                    <button
                        type="button"
                        @click="toggleTheme"
                        :aria-label="isDark ? 'Switch to light mode' : 'Switch to dark mode'"
                        :aria-pressed="isDark"
                        :title="isDark ? 'Switch to light mode' : 'Switch to dark mode'"
                        class="rounded-xl p-2 text-muted-foreground hover:bg-accent hover:text-primary"
                    >
                        <Sun v-if="isDark" class="h-5 w-5" />
                        <Moon v-else class="h-5 w-5" />
                    </button>

                    <div v-if="isAdmin" ref="adminNotificationMenuElement" class="relative">
                        <button
                            type="button"
                            @click="adminNotificationMenuOpen = !adminNotificationMenuOpen"
                            :aria-expanded="adminNotificationMenuOpen"
                            aria-haspopup="dialog"
                            aria-controls="admin-notification-panel"
                            aria-label="Admin notifications"
                            class="relative rounded-xl p-2 text-muted-foreground hover:bg-accent hover:text-primary"
                        >
                            <Bell class="h-5 w-5" />
                            <span
                                v-if="unreadNotificationsCount > 0"
                                class="absolute right-1 top-1 flex h-4 min-w-4 items-center justify-center rounded-full bg-red-600 px-1 text-[10px] font-bold text-white"
                            >
                                {{ unreadNotificationsCount }}
                            </span>
                        </button>

                        <Transition
                            enter-active-class="transition duration-150 ease-out"
                            enter-from-class="translate-y-1 scale-95 opacity-0"
                            enter-to-class="translate-y-0 scale-100 opacity-100"
                            leave-active-class="transition duration-100 ease-in"
                            leave-from-class="translate-y-0 scale-100 opacity-100"
                            leave-to-class="translate-y-1 scale-95 opacity-0"
                        >
                            <section
                                v-if="adminNotificationMenuOpen"
                                id="admin-notification-panel"
                                role="dialog"
                                aria-label="Recent admin activity"
                                class="absolute right-0 z-50 mt-2 w-80 max-w-[calc(100vw-2rem)] overflow-hidden rounded-2xl border border-border bg-popover shadow-xl sm:w-96"
                            >
                                <div class="flex items-center justify-between gap-3 border-b border-border px-4 py-3">
                                    <div>
                                        <h2 class="text-sm font-semibold text-foreground">Recent activity</h2>
                                        <p class="mt-0.5 text-xs text-muted-foreground">Borrower account and book updates</p>
                                    </div>
                                    <button
                                        v-if="unreadNotificationsCount > 0"
                                        type="button"
                                        @click="markAllAdminNotificationsAsRead"
                                        class="shrink-0 rounded-md px-2 py-1 text-xs font-medium text-primary hover:bg-accent"
                                    >
                                        <CheckCheck class="mr-1 inline h-3.5 w-3.5" />
                                        Mark all read
                                    </button>
                                </div>

                                <div v-if="adminNotifications.length === 0" class="px-4 py-8 text-center">
                                    <Bell class="mx-auto h-7 w-7 text-muted-foreground" />
                                    <p class="mt-2 text-sm font-medium text-foreground">No activity yet</p>
                                    <p class="mt-1 text-xs text-muted-foreground">New registrations and book requests will appear here.</p>
                                </div>

                                <div v-else class="max-h-[min(60dvh,28rem)] overflow-y-auto divide-y divide-border">
                                    <article
                                        v-for="notification in adminNotifications"
                                        :key="notification.id"
                                        class="flex items-start gap-2 px-3 py-3"
                                    >
                                        <Link
                                            :href="route('admin.notifications.open', notification.id)"
                                            method="post"
                                            as="button"
                                            type="button"
                                            @click="adminNotificationMenuOpen = false"
                                            class="min-w-0 flex-1 rounded-lg p-1 text-left hover:bg-accent"
                                        >
                                            <span
                                                :class="[
                                                    'inline-flex rounded-full px-2 py-0.5 text-[10px] font-semibold',
                                                    notification.type === 'admin_registration'
                                                        ? 'bg-blue-50 text-blue-700'
                                                        : notification.type === 'admin_borrowing_request'
                                                          ? 'bg-emerald-50 text-emerald-700'
                                                          : 'bg-amber-50 text-amber-700',
                                                ]"
                                            >
                                                {{ adminActivityLabel(notification.type) }}
                                            </span>
                                            <p class="mt-1 truncate text-sm font-semibold text-foreground">{{ notification.title }}</p>
                                            <p class="mt-0.5 line-clamp-2 text-xs leading-5 text-muted-foreground">{{ notification.message }}</p>
                                            <time :datetime="notification.created_at" class="mt-1 block text-[11px] text-muted-foreground">
                                                {{ formatNotificationDate(notification.created_at) }}
                                            </time>
                                        </Link>

                                        <button
                                            v-if="!notification.read_at"
                                            type="button"
                                            @click="markAdminNotificationAsRead(notification.id)"
                                            :aria-label="`Mark ${notification.title} as read`"
                                            title="Mark as read"
                                            class="mt-1 rounded-md p-1.5 text-muted-foreground hover:bg-accent hover:text-primary"
                                        >
                                            <Check class="h-4 w-4" />
                                        </button>
                                    </article>
                                </div>
                            </section>
                        </Transition>
                    </div>

                    <Link
                        v-if="!isAdmin && route().has('borrower.notifications.index')"
                        :href="route('borrower.notifications.index')"
                        class="relative rounded-xl p-2 text-muted-foreground transition-colors hover:bg-accent hover:text-primary"
                        aria-label="Notifications"
                    >
                        <Bell class="h-5 w-5" />
                        <Transition
                            enter-active-class="transition duration-150 ease-out"
                            enter-from-class="scale-75 opacity-0"
                            enter-to-class="scale-100 opacity-100"
                            leave-active-class="transition duration-100 ease-in"
                            leave-from-class="scale-100 opacity-100"
                            leave-to-class="scale-75 opacity-0"
                        >
                            <span
                                v-if="(page.props.unreadNotificationsCount as number) > 0"
                                class="absolute right-1 top-1 flex h-4 min-w-4 items-center justify-center rounded-full bg-red-600 px-1 text-[10px] font-bold text-white"
                            >
                                {{ page.props.unreadNotificationsCount }}
                            </span>
                        </Transition>
                    </Link>

                    <div ref="profileMenuElement" class="relative">
                    <button
                        type="button"
                        @click="profileMenuOpen = !profileMenuOpen"
                        class="flex items-center gap-2.5 rounded-xl px-2 py-1.5 text-left transition-colors hover:bg-accent sm:gap-3 sm:px-2.5"
                    >
                        <div class="flex h-9 w-9 items-center justify-center overflow-hidden rounded-full bg-accent text-sm font-semibold text-accent-foreground">
                            <img v-if="user?.avatar" :src="user.avatar" :alt="`${user.name} profile picture`" class="h-full w-full object-cover" />
                            <span v-else>{{ user?.name?.charAt(0)?.toUpperCase() ?? 'U' }}</span>
                        </div>
                        <div class="hidden sm:block">
                            <p class="text-sm font-medium leading-none text-foreground">{{ user?.name }}</p>
                            <p class="mt-1 text-xs capitalize leading-none text-muted-foreground">{{ user?.role }}</p>
                        </div>
                    </button>

                    <Transition
                        enter-active-class="transition duration-150 ease-out"
                        enter-from-class="scale-95 opacity-0"
                        enter-to-class="scale-100 opacity-100"
                        leave-active-class="transition duration-100 ease-in"
                        leave-from-class="scale-100 opacity-100"
                        leave-to-class="scale-95 opacity-0"
                    >
                        <div
                            v-if="profileMenuOpen"
                            class="absolute right-0 mt-2 w-56 origin-top-right rounded-2xl border border-border bg-popover p-1.5 shadow-lg"
                        >
                            <div class="border-b border-border px-3 py-2 sm:hidden">
                                <p class="text-sm font-medium text-foreground">{{ user?.name }}</p>
                                <p class="text-xs capitalize text-muted-foreground">{{ user?.role }}</p>
                            </div>
                            <Link
                                :href="route('profile.edit')"
                                @click="profileMenuOpen = false"
                                class="flex items-center gap-2.5 rounded-lg px-3 py-2 text-sm text-foreground transition-colors hover:bg-accent"
                            >
                                <Settings class="h-4 w-4 text-muted-foreground" />
                                My Profile
                            </Link>
                            <button
                                type="button"
                                @click="logout"
                                class="flex w-full items-center gap-2.5 rounded-lg px-3 py-2 text-sm text-red-600 transition-colors hover:bg-red-50"
                            >
                                <LogOut class="h-4 w-4" />
                                Logout
                            </button>
                        </div>
                    </Transition>
                    </div>
                </div>
            </header>

            <!-- Page Content -->
            <main class="min-w-0 flex-1 p-4 sm:p-6 lg:p-8">
                <div class="mx-auto min-w-0 w-full max-w-[1600px]">
                    <slot />
                </div>
            </main>
        </div>
    </div>
</template>
