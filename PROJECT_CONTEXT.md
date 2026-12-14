# Project Context

## Project
- **Name:** ShelfFlow Library Management System
- **Tagline:** Borrow smarter. Read more.
- **Stack:** Laravel 12, Vue 3, Inertia 2, Tailwind CSS 3, Vite 6
- **Database:** XAMPP MariaDB (`library_management`)
- **Timezone:** `Asia/Manila`
- **Deadline:** December 18, 2026

## Completed Modules & Status
- **Authentication & Roles:** Laravel Auth + `users.role` (`admin` / `borrower`), `users.is_active`, `EnsureUserHasRole` (`role` middleware), borrower-only public registration, `app:create-admin` command, theme-aware Lavender Graphite split-screen Auth UI, root route redirects guests to login and authenticated roles to their dashboards, logout redirects to `/login`, inactive-account login/route blocking.
- **Shared Layout:** `ShelfFlowLayout.vue` (spacious surface sidebar with role-based navigation, active states, desktop collapse, mobile drawer, global header, profile menu, activity/borrower notifications, and theme switch).
- **Dashboards:** `Admin\DashboardController@index` (`admin/Dashboard.vue`) and `Borrower\DashboardController@index` (`borrower/Dashboard.vue`) with database-backed statistics.
- **Categories & Books:** `Admin\CategoryController` (`admin/Categories/Index.vue`), `Admin\BookController` (`admin/Books/Index.vue`, MariaDB `LONGBLOB` covers via `/books/{book}/cover`, `BookCoverPreviewModal.vue`).
- **Admin Book Inventory UI:** Database-backed summary of book titles, available copies, actively borrowed copies, and out-of-stock titles; responsive Grid/List views share the existing search, filters, pagination, cover preview, and CRUD actions.
- **Borrower Management:** `Admin\BorrowerController` (`admin/Borrowers/Index.vue`, `Show.vue`) — list, search, filter, details, activate/deactivate with confirmation modal and self-deactivation guard.
- **Borrowing & Active Borrowings:** `Borrower\BrowseBookController`, `Borrower\BorrowingController`, `Admin\BorrowingController` (`admin/Borrowings/Index.vue`, `Active.vue`), `borrower/Borrowings/Index.vue`, `History.vue`, `WorkingDayCalculator` (3 working days excluding weekends, max 3 active borrowings).
- **Return Inspection, Fines & Book Charges:** `Admin\ReturnController` (`admin/Returns/Index.vue` with Good/Damaged/Lost inspection modal), `Admin\FineController`, `Borrower\FineController` (₱5/working day overdue fine), `Admin\BookChargeController`, `Borrower\BookChargeController` (`admin/Charges/Index.vue`, `borrower/Charges/Index.vue`).
- **Admin Reports:** `Admin\ReportController` (`admin/Reports/Index.vue`) — date-range filtered borrowing volume, fines/charges collected & outstanding, inventory & condition summary.
- **Borrower Notifications:** `NotificationService`, `Borrower\NotificationController` (`borrower/Notifications/Index.vue`), unread bell badge, duplicate-safe due-soon & overdue reminders.
- **Admin Activity Notifications:** The existing database notification model now also records new borrower registrations, borrowing requests, and return requests for each active administrator. Event-specific unique keys prevent duplicates; the Admin header panel shows recent activity and unread totals, supports individual and bulk read actions, and opens the related admin page. Routes and notification queries are restricted to the signed-in administrator's own activity.
- **Light/Dark Theme:** Light is the default unless a preference is already saved. A shared theme composable persists Light, Dark, or System preference in local storage and applies the class-based theme before Inertia initializes. Shared CSS variables and Tailwind semantic colors use the Lavender Graphite palette; dark surfaces are muted graphite (`#292735`, `#393647`, `#322F3F`) with restrained lavender accents and reduced-motion-aware transitions. Poppins is the global interface font, loaded at weights 400/500/600 through Bunny Fonts and configured as Tailwind's sans family.
- **System Settings:** Admin-only `admin/settings` page configures borrowing period, active-book limit, and overdue fine rate. Defaults preserve the original rules (3 working days, 3 books, ₱5 per overdue working day); validated values persist in `library_settings` and apply to new approvals/return assessments. Existing loans and recorded fines are not recalculated.
- **Responsive UI:** Shared navigation uses a mobile drawer through tablet widths and collapses to the desktop sidebar at `lg`. Main content is width-constrained, dashboard and catalog grids reflow, data tables retain contained horizontal scrolling, and forms/confirmation dialogs/book previews fit small viewports. The Admin Dashboard activity grid declares a single-column base track to prevent intrinsic-width overflow on narrow screens.
- **Motion & Transitions:** Shared interactive controls use concise color/transform transitions; the sidebar, profile menu, unread notification indicators, custom modal overlays, Radix dialogs/dropdowns, and mobile active-borrowing cards animate subtly. Page content fades in without delaying Inertia navigation or remounting page state. Motion is reduced when `prefers-reduced-motion` is enabled. There is no separate toast system; existing flash feedback remains route-based.

## Verification
- **Automated Tests:** `php artisan test` — **90 passed (665 assertions)**, including new admin notification delivery, deduplication, access control, read-state, and destination checks.
- **Production Build:** `npm.cmd run build` — **succeeded** after the theme refinement and responsive dashboard grid fix. Vite reports the pre-existing outdated `caniuse-lite` data warning.
- **Routes:** `php artisan route:list --path=admin/notifications` — **3 admin-only notification routes verified**.
- **Frontend Lint:** Targeted ESLint on changed Vue/TypeScript files — **passed**.
- **Responsive Browser Review:** Checked Admin Dashboard and Books Management at 375px, 768px, and 1024px in the browser; document widths matched the usable viewport at every size with no horizontal page overflow. The dashboard review caught and fixed its implicit grid track sizing. Borrower and other module pages were not separately re-reviewed during this refinement.
- **Theme Browser Review:** Checked Admin Dashboard and Books Management in Light and Dark Mode. Confirmed Poppins loads, dark dashboard headings use readable theme colors, and dark card borders use the specified translucent Lavender Graphite token. Theme persistence remains in the existing localStorage-based appearance composable. Borrower and other module pages were not separately re-reviewed during this refinement.
- **Animation Browser Review:** Existing navigation, modal, dropdown, card, and reduced-motion checks remain from the previous UI pass; the refreshed shell/cards also use subtle color, elevation, and transform transitions.
- **Type Check:** Full `vue-tsc` remains blocked by existing invalid `tsconfig.json` type entries and unrelated starter-component/page diagnostics; the production build and targeted Vue lint pass.
- **Theme Review:** Theme initialization, persistence wiring, shared controls, and production compilation are verified; authenticated browser review of Borrower pages and the remaining Admin modules is still outstanding.

## Business Rules
- Maximum 3 active borrowed books per borrower; 3 working days duration (excluding weekends).
- Fine: ₱5 per overdue book per working day (excluding weekends and due date).
- Admin can adjust the borrowing period (1–30 working days), active-book limit (1–20), and fine rate (₱0–₱10,000 per working day); initial values remain those above.
- Admin approval required before issuing books; Admin confirmation required for physical returns.
- Good return restores 1 available copy; Damaged/Lost returns do not restore inventory and record a separate `BookCharge`.
- Unpaid fines or book charges and deactivated accounts block new borrowing requests.
- Public registration creates Borrower accounts only; Admin manually records cash payments.

## Design (Lavender Graphite Theme)
- **Light:** page `#F1EFF7`, surface `#FFFFFF`, secondary surface/sidebar `#F8F7FB` / `#FFFFFF`, primary text `#353047`, secondary text `#716D80`, accent `#8170B5`, accent hover `#705FA5`, soft accent `#DDD7EF`, border `#E3DFEC`.
- **Dark:** page `#292735`, surface `#393647`, elevated surface `#322F3F`, sidebar `#252331`, primary text `#EEEAF7`, secondary text `#B5AEC7`, accent `#A99AE0`, accent hover `#B9ACEA`, soft accent `#4C485E`, border `#494558`.
- **Status colors:** success `#43866A` / dark `#80B99B`; warning `#B98543` / dark `#D5AE70`; danger `#C45D69` / dark `#DF8994`.
- **Visual refinement:** Dark card borders use `rgba(190, 178, 220, 0.12)` and dividers use `rgba(190, 178, 220, 0.10)`, paired with softer card shadows. Restrained gradients highlight selected dashboard cards and active navigation; shared heading styles retain readable theme-aware text.
- Shared CSS variables and Tailwind semantic colors drive page surfaces, cards, navigation, controls, tables, and status colors without per-page theme logic. The shared appearance composable and pre-Inertia initialization preserve the selected theme.
- Updated the Admin/Borrower shell, sidebar active states, header controls, dropdowns, auth illustration, dashboard accents, table/input surfaces, and catalog cover frames; preserved existing routes, data, and business behavior.
- Responsive layouts retain the mobile drawer, existing table/card patterns, and fixed book-cover dimensions (200px mobile / 240px larger screens).
