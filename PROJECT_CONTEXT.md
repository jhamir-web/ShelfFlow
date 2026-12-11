# Project Context

## Project
- **Name:** ShelfFlow Library Management System
- **Tagline:** Borrow smarter. Read more.
- **Stack:** Laravel 12, Vue 3, Inertia 2, Tailwind CSS 3, Vite 6
- **Database:** XAMPP MariaDB (`library_management`)
- **Deadline:** December 18, 2026 (development excludes weekends)

## Progress
- **Completed Phases:**
  - 1.1: Environment preparation
  - 1.2: VILT project initialization
  - 1.3: Database configuration (MariaDB)
  - 1.4: Finalize project setup
  - 1.5: Finalize project requirements
  - 2.1: Authentication and role management
  - 2.2: Authentication UI (refined)
  - 2.3: Shared Dashboard Layout
  - 3.1: Admin Category Management
  - 3.2: Admin Book Management
  - 4.1: Borrowing Requests and Admin Approval
  - 4.2: Return Management and Fine Calculation
- **Next Phase:** Dashboards, Borrower Management, and Reports

## Roles & Modules
- **Admin:** Dashboard, Book Management (CRUD, search, inventory), Categories, Borrower Management, Borrowing Requests, Return Requests, Overdue Books, Fine Management, Transaction History, Reports, Account Settings, Logout.
- **Borrower:** Dashboard, Browse/Search/Filter Books, My Borrowed Books, My Requests, Borrowing History, My Fines, Notifications, My Profile, Logout.

## Business Rules
- Maximum 3 active borrowed books per borrower.
- Borrowing duration: 3 working days (excluding weekends).
- Public registration creates Borrower accounts only; Admin accounts cannot be publicly registered.
- Admin approval is required before issuing books; Admin confirmation is required for physical returns.
- Support multiple copies per book: decrease available quantity upon approval/issuance; increase upon confirmed return.
- Fine: PHP 5 per overdue book per day.
- Block new borrowing requests when unpaid fines exist; borrowers with unpaid fines can still return books and access their accounts.
- Track borrowing status separately from fine payment status.

## Implementation Defaults
- **Timezone:** `Asia/Manila`
- **Duration Calculation:** Exclude issuance date from borrowing duration; exclude weekends from overdue fine calculations (no automatic public holiday exclusions).
- **Fine Payments:** Admin manually records cash fine payments.
- **Book Covers:** Stored in MariaDB `LONGBLOB` (`books.cover_image_data` + `cover_image_mime`) and served via `/books/{book}/cover`.

## Design (Modern Navy Theme)
- **Navy:** `#0F172A`
- **Primary:** `#2563EB`
- **Accent:** `#60A5FA`
- **Background:** `#F1F5F9`
- **Surface:** `#FFFFFF`

## Development Rules
- Build one module at a time.
- Reuse existing components.
- Avoid unnecessary dependencies.
- Test before proceeding.
