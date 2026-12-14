# Project Context

## Project
- **Name:** ShelfFlow Library Management System
- **Tagline:** Borrow smarter. Read more.
- **Stack:** Laravel 12, Vue 3, Inertia 2, Tailwind CSS 3, Vite 6
- **Database:** XAMPP MariaDB (`library_management`)
- **Timezone:** `Asia/Manila`
- **Deadline:** December 18, 2026

## Completed Modules & Status
- **Authentication & Roles:** Laravel Auth + `users.role` (`admin` / `borrower`), `users.is_active`, `EnsureUserHasRole` (`role` middleware), borrower-only public registration, `app:create-admin` command, Modern Navy split-screen Auth UI, logout redirecting to `/login`, inactive-account login/route blocking.
- **Shared Layout:** `ShelfFlowLayout.vue` (collapsible `#0F172A` sidebar, mobile drawer, role-based navigation, borrower notification bell).
- **Dashboards:** `Admin\DashboardController@index` (`admin/Dashboard.vue`) and `Borrower\DashboardController@index` (`borrower/Dashboard.vue`) with database-backed statistics.
- **Categories & Books:** `Admin\CategoryController` (`admin/Categories/Index.vue`), `Admin\BookController` (`admin/Books/Index.vue`, MariaDB `LONGBLOB` covers via `/books/{book}/cover`, `BookCoverPreviewModal.vue`).
- **Borrower Management:** `Admin\BorrowerController` (`admin/Borrowers/Index.vue`, `Show.vue`) — list, search, filter, details, activate/deactivate with confirmation modal and self-deactivation guard.
- **Borrowing & Active Borrowings:** `Borrower\BrowseBookController`, `Borrower\BorrowingController`, `Admin\BorrowingController` (`admin/Borrowings/Index.vue`, `Active.vue`), `borrower/Borrowings/Index.vue`, `History.vue`, `WorkingDayCalculator` (3 working days excluding weekends, max 3 active borrowings).
- **Return Inspection, Fines & Book Charges:** `Admin\ReturnController` (`admin/Returns/Index.vue` with Good/Damaged/Lost inspection modal), `Admin\FineController`, `Borrower\FineController` (₱5/working day overdue fine), `Admin\BookChargeController`, `Borrower\BookChargeController` (`admin/Charges/Index.vue`, `borrower/Charges/Index.vue`).
- **Admin Reports:** `Admin\ReportController` (`admin/Reports/Index.vue`) — date-range filtered borrowing volume, fines/charges collected & outstanding, inventory & condition summary.
- **Borrower Notifications:** `NotificationService`, `Borrower\NotificationController` (`borrower/Notifications/Index.vue`), unread bell badge, duplicate-safe due-soon & overdue reminders.

## Verification
- **Automated Tests:** `php artisan test` — **74 passed (519 assertions)**.
- **Production Build:** `npm.cmd run build` — **succeeded**.

## Business Rules
- Maximum 3 active borrowed books per borrower; 3 working days duration (excluding weekends).
- Fine: ₱5 per overdue book per working day (excluding weekends and due date).
- Admin approval required before issuing books; Admin confirmation required for physical returns.
- Good return restores 1 available copy; Damaged/Lost returns do not restore inventory and record a separate `BookCharge`.
- Unpaid fines or book charges and deactivated accounts block new borrowing requests.
- Public registration creates Borrower accounts only; Admin manually records cash payments.

## Design (Modern Navy Theme)
- **Navy:** `#0F172A` | **Primary:** `#2563EB` | **Accent:** `#60A5FA` | **Background:** `#F1F5F9` | **Surface:** `#FFFFFF`
