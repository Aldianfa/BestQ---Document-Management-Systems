# Implementation Phase Roadmap & Progress Tracker

## ISO DMS --- Project Folder & Google Drive Link Management

- **Last Updated:** 19 November 2026
- **Architecture Standard:** Contract-Repository Pattern (inspired by `medicare-backend-monolith`)
- **Design Standard:** Formal, Institutional, Clean Enterprise (Modern, Engaging, Anti-"AI Slop", Balanced Rounding `rounded-lg`/`rounded-md`, Airy Tables) for 40–50 YO users

---

## Progress Overview

| Phase | Description | Status | Completion Date |
| :--- | :--- | :---: | :---: |
| **Phase 0** | Foundation, Tooling & Design System Setup | ✅ Completed | 19 Nov 2026 |
| **Phase 1** | Database Schema & Migrations | ✅ Completed | 19 Nov 2026 |
| **Phase 2** | Contract-Repository Layer & Eloquent Models | ✅ Completed | 19 Nov 2026 |
| **Phase 3** | Domain Services & Business Logic Orchestration | ✅ Completed | 19 Nov 2026 |
| **Phase 4** | Seeders & Realistic Testing Baseline | ✅ Completed | 19 Nov 2026 |
| **Phase 5** | Formal UI / UX Implementation (Livewire/Blade) | ✅ Completed | 19 Nov 2026 |
| **Phase 6** | Authorization Policies & Boundary Enforcement | ✅ Completed | 19 Nov 2026 |
| **Phase 7** | Quality Assurance, Idempotency & Edge-case Verification | ✅ Completed | 19 Nov 2026 |
| **Phase 8** | Master Data Management CRUD (Consultant Admin Exclusive) | ✅ Completed | 19 Nov 2026 |
| **Phase 9** | Document Review Workflow & Audit Activity Logs | ✅ Completed | 23 Nov 2026 |

---

## Detailed Phase Breakdown

### Phase 0: Foundation, Tooling & Design System Setup
> **Goal:** Prepare development prerequisites, project tooling, and configure styling tokens to enforce the anti-"AI slop" formal aesthetic.

- [x] **0.1** Verify PHP (>= 8.3), Composer, Node.js, and database connection.
- [x] **0.2** Setup environment variables (`.env`) for local database (`mysql` / `sqlite`).
- [x] **0.3** Configure Tailwind CSS / styling tokens:
  - Enforce `rounded-none` / `rounded-sm` (0–2px radius).
  - Define high-contrast slate/neutral corporate color palette.
  - Set base font size ($\ge$ 14–15px) and comfortable line heights.
- [x] **0.4** Register application baseline service providers & install Laravel Boost.

---

### Phase 1: Database Schema & Migrations
> **Goal:** Build relational migrations strictly aligned with the PRD and ERD, enforcing foreign keys, indexes, and unique constraints.

- [x] **1.1** `organizations` migration (id, name, code, timestamps).
- [x] **1.2** `departments` migration (id, organization_id, name, code, is_active, timestamps).
- [x] **1.3** `iso_standards` migration (id, name, code, version, timestamps).
- [x] **1.4** `iso_standard_folders` migration (id, iso_standard_id, folder_name, description, is_required, sort_order, timestamps + unique constraint `[iso_standard_id, folder_name]`).
- [x] **1.5** `iso_projects` migration (id, organization_id, iso_standard_id, project_name, status, start_date, end_date, timestamps).
- [x] **1.6** `iso_project_folders` migration (id, iso_project_id, iso_standard_folder_id nullable, folder_name, description, folder_type: `standard|custom`, timestamps + unique constraint `[iso_project_id, iso_standard_folder_id]`).
- [x] **1.7** `iso_project_department_folders` migration (id, iso_project_folder_id, department_id, status, timestamps + unique constraint `[iso_project_folder_id, department_id]`).
- [x] **1.8** `iso_project_folder_documents` migration (id, iso_project_department_folder_id, document_name, drive_url, drive_file_id nullable, description, created_by, soft_deletes, timestamps).
- [x] **1.9** Execute and verify all migrations cleanly.

---

### Phase 2: Contract-Repository Layer & Eloquent Models
> **Goal:** Establish clean separation of concerns using interfaces in `app/Contract/Repositories` and implementations in `app/Repositories`.

- [x] **2.1** Define Repository Contracts (`app/Contract/Repositories/`):
  - `OrganizationRepositoryContract`
  - `DepartmentRepositoryContract`
  - `IsoStandardRepositoryContract`
  - `IsoStandardFolderRepositoryContract`
  - `IsoProjectRepositoryContract`
  - `IsoProjectFolderRepositoryContract`
  - `IsoProjectDepartmentFolderRepositoryContract`
  - `IsoProjectFolderDocumentRepositoryContract`
- [x] **2.2** Create Eloquent Models with explicit relationships (`app/Models/`):
  - `Organization`, `Department`
  - `IsoStandard`, `IsoStandardFolder`
  - `IsoProject`, `IsoProjectFolder`
  - `IsoProjectDepartmentFolder`, `IsoProjectFolderDocument`
  - Enums: `UserRole`, `FolderType`, `ProjectStatus`
- [x] **2.3** Implement Concrete Repositories (`app/Repositories/`):
  - Methods for querying, transactional saving, bulk inserting, and scoped retrieval.
- [x] **2.4** Create and register `app/Providers/RepositoryServiceProvider.php` to bind contracts to concrete classes.

---

### Phase 3: Domain Services & Business Logic Orchestration
> **Goal:** Encapsulate business rules and multi-step transactions in dedicated, testable domain actions/services.

- [x] **3.1** `GenerateRequiredProjectFoldersService`:
  - Fetch active departments for project's organization.
  - Fetch templates where `is_required = true`.
  - Atomically create project folder snapshots and department assignments.
  - Enforce **strict idempotency** (safe to retry without duplicates).
- [x] **3.2** `CreateIsoProjectService`:
  - Validate project inputs & relationships.
  - Create project record and invoke folder generation atomically.
- [x] **3.3** `AddOptionalStandardFolderService`:
  - Validate template belongs to standard and `is_required = false`.
  - Verify template not already instantiated in project.
  - Create project folder snapshot and assign to all or selected departments.
- [x] **3.4** `CreateCustomProjectFolderService`:
  - Create custom folder snapshot (`iso_standard_folder_id = null`, `folder_type = custom`).
  - Assign to all or selected departments within organization.
- [x] **3.5** `GoogleDriveUrlValidator`:
  - Syntactic regex & URL parsing.
  - Allow HTTPS only.
  - Host allowlist (`drive.google.com`, `docs.google.com`).
  - Safe extraction of `drive_file_id`.
  - Reject SSRF, credentials in URL, and non-Google domains.
- [x] **3.6** `ProjectFolderDocumentService`:
  - Create document reference record with normalized URL.
  - Update document metadata and URL.
  - Soft-delete document reference with explicit non-deletion guarantee for Google Drive files.

---

### Phase 4: Seeders & Realistic Testing Baseline
> **Goal:** Provide realistic test data simulating university departments and ISO standards.

- [x] **4.1** Organization & Departments Seeder:
  - Primary University: *Universitas Sains dan Teknologi Nusantara* (`UNS-TEK`) with 7 active and 1 inactive departments (BAAK, BAUK, LPMI, LPPM, FTI, FEB, UPT Perpustakaan).
  - Secondary Organization: *Politeknik Mega Mandiri* for tenant boundary testing.
- [x] **4.2** ISO Standard & Standard Folder Seeder:
  - **ISO 9001:2015**: 5 Required Folders + 4 Optional Folders.
  - **ISO 27001:2022**: 4 Required Folders + 1 Optional Folder.
- [x] **4.3** Test User Seeder:
  - Consultant Admin: `consultant@bestq.id` (password: `password`).
  - Org Admin: `admin.org@kampus.ac.id` (password: `password`).
  - Dept PICs: `pic.akademik@kampus.ac.id`, `pic.keuangan@kampus.ac.id`, `pic.lpmi@kampus.ac.id` (password: `password`).
- [x] **4.4** Sample Project Seeder:
  - Active ISO 9001:2015 project created with 5 required folders, 1 optional folder, and 1 custom folder instantiated and assigned across all active departments, plus sample Google Drive document links.

---

### Phase 5: Formal UI / UX Implementation (Livewire/Blade)
> **Goal:** Deliver a formal, clear, accessible, and fast interface tailored for 40–50 year old users (sharp borders, high contrast, explicit text buttons).

- [x] **5.1** Base Layout & Navigation:
  - Institutional header & clear navigation bar.
  - Persistent breadcrumb bar on all screens.
  - High-contrast slate typography (`text-slate-900`) with crisp `border-slate-300` dividers (`rounded-sm`).
- [x] **5.2** Consultant Admin Screens:
  - **Project List & Creation:** Clean table and accessible modal with organization & ISO standard selectors.
  - **Project Folder Configuration:**
    - Section A: Required generated standard folders with department count.
    - Section B: Available optional standard folders with `[+ Tambah Folder]` modal.
    - Section C: Custom folders with `[+ Buat Folder Kustom]` modal.
    - Department assignment selection (All vs. Selected).
- [x] **5.3** Department PIC Screens:
  - **My Assigned Folders:** Clean grid/table showing assigned project folders and registered document counts.
  - **Folder Detail View:** Structured table listing registered document links, date added, and explicit action buttons.
  - **Add/Edit Document Dialog:**
    - Input: Nama Dokumen (required), Tautan Google Drive (required), Deskripsi (optional).
    - Clear helper text explaining sharing permissions.
  - **Delete Document Confirmation Dialog:**
    - Explicit prominent warning: *"Hanya menghapus referensi di ISO DMS. File di Google Drive tetap aman dan tidak terhapus."*
- [x] **5.4** External Link Safety:
  - `rel="noopener noreferrer" target="_blank"` with explicit `[Buka di Google Drive ↗]` action button.

---

### Phase 6: Authorization Policies & Boundary Enforcement
> **Goal:** Strictly enforce tenant isolation, role privileges, and cross-department security on the server side.

- [x] **6.1** `IsoProjectPolicy`: Consultant Admin vs. Organization Admin vs. Department PIC visibility.
- [x] **6.2** `IsoProjectDepartmentFolderPolicy`: Ensure Department PIC can only access assignments belonging to their designated department.
- [x] **6.3** `IsoProjectFolderDocumentPolicy`: Ensure PICs can only add, edit, or delete documents within their own department folder.
- [x] **6.4** Cross-organization prevention: Prevent assigning a department to a project belonging to a different organization.

---

### Phase 7: Quality Assurance, Idempotency & Edge-case Verification
> **Goal:** Validate all acceptance criteria from PRD and verify system stability.

- [x] **7.1** Test idempotent folder generation (rerun generation and assert zero duplicate records).
- [x] **7.2** Test rejection of duplicate optional standard folder addition.
- [x] **7.3** Test URL validation rules (valid file share links, spreadsheet links, rejection of malicious/invalid URLs).
- [x] **7.4** Test document reference deletion (verify soft-delete, assert no remote HTTP call attempted).
- [x] **7.5** Manual UX check with 40–50 YO usability heuristics:
  - Contrast ratio verification ($\ge 4.5:1$).
  - Font size verification ($\ge 14\text{px}$).
  - All clickable actions clearly labeled (no standalone icons).
  - Confirmation modals clear and reassuring.
  - Automated tests passing across feature & unit suites.

---

### Phase 8: Master Data Management CRUD (Consultant Admin Exclusive)
> **Goal:** Provide full CRUD management for system foundations (Organizations, Departments, ISO Standards, ISO Standard Folders, and Users), strictly restricted to Consultant Admin.

- [x] **8.1** Middleware Protection:
  - `EnsureConsultantAdmin` middleware applied to `/master/*` routes (returns 403 Forbidden for Org Admin and Department PIC).
- [x] **8.2** Organizations & Departments CRUD:
  - Index view listing all organizations with department & active project counts.
  - Detail/Show view listing all departments under the organization with quick inline toggle for active/inactive status.
  - Modal form for creating new organizations (`name`, `code`).
  - Modal form for creating new departments (`name`, `code`, `is_active`).
- [x] **8.3** ISO Standards & Template Folders CRUD:
  - Index view listing all ISO standards with version, template folder counts (required vs. optional), and project usage count.
  - Detail/Show view displaying all template folders ordered by `sort_order`.
  - Inline modal to add template folders with explicit `is_required` toggle and sort order.
  - Modal form for registering new ISO standards (`name`, `code`, `version`).
- [x] **8.4** User Management CRUD:
  - Index view with role badge filters, organization filter, and search.
  - Detail table showing user name, email, role, affiliated organization, and department.
  - Modal form for registering new users (`name`, `email`, `password`, `role`, `organization_id`, `department_id`) with dynamic department selection based on chosen organization.
- [x] **8.5** Navigation & UI Consistency:
  - Top navigation bar updated with a "Master Data" dropdown menu visible exclusively to `ConsultantAdmin`.
  - Consistent anti-"AI slop" formal layout (`rounded-sm`, `border-slate-300`, high contrast, explicit text buttons).
- [x] **8.6** Automated Test Suite:
  - `MasterDataManagementTest.php` covering access control (403 for non-consultants, 200 for consultants), organization creation, department creation, ISO standard creation, ISO folder template creation, and user creation.
  - Total test suite: 38 tests with 142 assertions passing 100%.
