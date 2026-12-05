# Design Document

## ISO DMS --- Project Folder & Google Drive Link Management

**Document version:** 1.0\
**Status:** MVP design baseline\
**Date:** 19 November 2026

------------------------------------------------------------------------

## 1. Design Objectives

The design should make the folder structure familiar to university
departments while keeping project configuration controlled by the
Consultant Admin.

The primary user experience is: 1. Consultant creates an ISO project. 2.
The system generates required folders and assigns them to departments.
3. Consultant optionally adds optional standard folders and custom
folders. 4. Department PIC opens an assigned folder. 5. Department PIC
registers Google Drive links inside that folder.

The application is a document-reference manager in the MVP, not a
file-storage product and not yet a document-review platform.

### 1.1 Visual & UX Philosophy: Institutional, Professional, Clean & Engaging (Anti-"AI Slop" & Anti-Stiff)

**Target Audience:** University and organizational staff and Department PICs aged **40–50 years old**.
The interface must be calm, professional, trustworthy, predictable, engaging, and easy on the eyes.

**Refined UX & Visual Principles:**
1. **Balanced, Refined Border Radius (`rounded-lg` / `rounded-xl` for cards, `rounded-md` for inputs/buttons)**:
   - Avoid extreme boxiness/stiffness (no harsh Windows 95 brutalist grid) while strictly avoiding modern "AI slop" (no cartoonish pills, no neon gradients, no glassmorphism).
   - Use soft, crisp modern geometry with subtle borders (`border-slate-200/80`) and gentle elevation (`shadow-xs`).
2. **Clean, Cohesive Enterprise Color Palette**:
   - Deep slate/navy header (`#0f172a`), airy background (`#f8fafc`), crisp card surfaces (`#ffffff`).
   - Soft, tinted status badges with indicator dots (e.g., emerald for active, amber for optional, blue for standard).
3. **High Contrast & Legible Typography**:
   - High text contrast (`text-slate-900` / `text-slate-800` on light backgrounds).
   - Comfortable typography: Body text $\ge 14\text{px}$, relaxed leading, clear visual hierarchy.
4. **Intuitive Visual Cues with Explicit Action Labels**:
   - Meaningful SVG icons (folder, building, user, external drive link, shield, plus) paired *with* explicit text labels.
   - Every action clearly describes its outcome (e.g. `[+ Tambah Organisasi Baru]`, `[Buka di Google Drive ↗]`, `[Kelola Unit →]`).
5. **Airy, Clean Tables Without Distracting Vertical Grid Lines**:
   - Clean horizontal dividers (`divide-y divide-slate-100`) and comfortable cell padding (`py-4 px-6`).
   - Generous whitespace and scannable row hierarchy without stiff vertical cell borders.
   - Clear, persistent breadcrumbs (e.g. `Proyek ISO > FEBI > Folder Standar 01`) so users always know where they are.
   - Simple modal dialogs with prominent confirmation messaging, explaining clearly that Google Drive files are never modified.

## 2. Information Architecture & Navigation Layout

The application utilizes a **Google Drive Concept** combined with a **Collapsible Sidebar Layout**:
- **Google Drive Explorer Experience**:
  - **Dual View Modes (Grid & List)**: Users can toggle between **Grid View** (Google Drive folder cards with official folder geometry and color coding) and **List View** (structured tabular list) instantly without page reload. The preference is persisted in `localStorage`.
  - **Color-Coded Folder Geometry**:
    - **Blue Folders (`#1A73E8`)**: Folder Standar Wajib (Auto-generated).
    - **Amber Folders (`#F4B400`)**: Folder Standar Opsional.
    - **Purple Folders (`#9333EA`)**: Folder Kustom Proyek.
  - **In-Folder File View**: When opening a folder, files are displayed as Google Docs document cards with preview icons, creator, date, direct link to Google Drive (`↗`), and management actions.
  - **Fast Real-time Search & Filter Chips**: Real-time filtering by folder name and category chips (`Semua`, `Wajib`, `Opsional`, `Kustom`).
- **Left Sidebar**:
  - Houses the BestQ DMS branding, grouped navigational links (Menu Utama & Master Data), and the user session / logout card at the footer.
  - **Collapsible / Toggleable**: Can be toggled open or closed via the hamburger button in the topbar. State is persisted in `localStorage` across page loads on desktop, and behaves as a slide-over drawer with backdrop overlay on mobile devices.
- **Top Minimal Appbar**:
  - Contains the sidebar toggle button, integrated breadcrumb trail, organization/unit affiliation badges, and logout shortcut.
- **Scrollable Main Workspace**:
  - Dedicated container for notifications, view contents, and footer.

### Consultant Admin Navigation

-   Dashboard
-   Organizations
    -   Organization details
    -   Departments
-   ISO Standards
    -   Standard details
    -   Standard folder templates
-   ISO Projects
    -   Project overview
    -   Folder configuration
    -   Department assignments
    -   Folder documents (read/monitor)

### Organization Admin

-   Dashboard
-   Departments
-   ISO Projects
    -   Project overview
    -   Department folder assignments
    -   Folder document list (read access according to permissions)

### Department PIC

-   My Projects
-   Project folders
-   Folder details
    -   Document list
    -   Add document
    -   Edit document reference

Navigation and page access must be permission-driven. Do not assume
every Organization Admin can edit Consultant-owned project settings.

## 3. Main User Journeys

### 3.1 Create project

1.  Consultant Admin opens ISO Projects.
2.  Clicks Create Project.
3.  Selects organization.
4.  Selects ISO standard.
5.  Enters project name and relevant dates.
6.  Reviews and confirms.
7.  System creates the project and generates required folders and
    assignments.
8.  Project overview displays generation result.

Suggested project creation feedback: - Project created. - X required
folders generated. - Y department assignments created. - Optional
templates can be added from Folder Configuration.

If generation fails, show a failure state and provide a safe retry
action. Do not show the project as fully configured until generation is
complete.

### 3.2 Configure project folders

The Folder Configuration page should have three conceptual sections:

**A. Generated standard folders** - Automatically generated from
templates where `is_required = true`. - Display folder name, source
standard, and assigned-department count. - Avoid presenting these as
optional actions.

**B. Optional standard folders** - Display templates where
`is_required = false` that have not yet been added to the project. -
Each row has an Add action. - On Add, open a configuration dialog to
choose all departments or selected departments.

**C. Custom project folders** - Provide a Create Custom Folder action. -
Custom folder form asks for folder name and optional description. -
After saving the folder details, prompt for assignment mode: all
departments or selected departments. - Make clear that custom folders
apply only to the current project.

Suggested folder row fields: - Folder name. - Source: Standard /
Custom. - Template required indicator, where relevant. - Assigned
departments count. - Actions: View assignments; Edit permitted metadata;
Manage assignments if the product policy allows it.

Do not imply that `is_required = false` means a folder is prohibited. It
means it is not automatically instantiated.

### 3.3 Department PIC views assigned folders

The Department PIC landing page should prioritize the PIC's department
and active projects.

Project folder list: - Folder name. - Short description, if available. -
Number of registered document links. - Last updated timestamp, if
useful. - Open folder action.

Only show folders for which the current PIC's department has an
assignment. Enforce this on the server, not only in the interface.

### 3.4 Add a Google Drive document link

Inside a department folder, show: - Folder breadcrumb and name. -
Document list. - Add Document action.

Add Document form: - Document Name --- required. - Google Drive URL ---
required. - Description --- optional.

Do not ask the user to select an ISO requirement in the MVP. The current
agreed interaction is simply to register the link inside the folder.

After save: - Return to the folder detail page or update the document
list in place. - Display the document name. - Display a Google Drive
indicator or link icon. - Provide Open, Edit, and Delete actions
according to permission.

### 3.5 Edit and delete a document reference

Edit: - Allow the PIC to update name, URL, and description. - Clearly
communicate that this changes the reference stored in ISO DMS only.

Delete: - Show a confirmation dialog. - Confirmation text: "This removes
the document reference from ISO DMS only. The original file in Google
Drive will not be deleted." - Do not call Google Drive APIs or attempt
to delete the remote file.

## 4. Screen Specifications

### Screen S-01 --- Create ISO Project

Fields: - Project name. - Organization. - ISO standard. - Start date (if
required by business policy). - End date (if required by business
policy).

Behavior: - Organization selection determines the available departments
for assignments. - ISO standard selection determines available
standard-folder templates. - On successful creation, trigger
required-folder generation. - Prevent duplicate submission while
processing.

### Screen S-02 --- Project Folder Configuration

Sections: 1. Required folders already generated. 2. Optional standard
folders available to add. 3. Custom folders created in this project.

Actions: - Add optional template. - Create custom folder. - View
department assignments.

Optional-folder dialog: - Folder details (read-only template snapshot
before adding). - Assignment mode: All departments / Selected
departments. - Multi-select department list when Selected is chosen. -
Confirmation summary before save.

Custom-folder dialog: - Folder name. - Description. - Assignment mode. -
Department multi-select when needed.

Validation: - Folder name required. - At least one department must be
selected. - Selected departments must belong to the project's
organization. - Prevent adding the same standard template twice.

### Screen S-03 --- Folder Assignment Detail

Display: - Project folder name. - Source type. - List of assigned
departments. - Assignment count.

For the MVP, assignment changes should be available only to Consultant
Admin unless a later policy explicitly delegates them.

If reassignment is allowed, warn that removing an assignment may affect
the department's visibility of its registered document references. Do
not silently delete document references.

### Screen S-04 --- Department PIC Project Folders

Display: - Project name and ISO standard. - Department name. - Assigned
folder list. - Document count per folder.

Empty state: "No folders have been assigned to this department for this
project."

### Screen S-05 --- Department Folder Detail

Display: - Breadcrumb: Project / Department / Folder. - Folder name and
description. - Registered document list. - Add Document button.

Document list columns or card fields: - Document name. - Description
(optional). - Added by. - Date added / last updated. - Open link
action. - Edit and Delete actions where authorized.

Empty state: "No documents have been added to this folder yet. Add a
Google Drive link to register a document."

### Screen S-06 --- Add/Edit Document

Fields: - Document name (required). - Google Drive URL (required). -
Description (optional).

URL helper text: "Paste a share link copied from Google Drive. Make sure
the intended viewers have permission to access the file."

Actions: - Save. - Cancel.

On validation failure: - Keep entered values. - Explain the specific
issue, such as unsupported URL format.

## 5. Interaction and Content Rules

### 5.1 Folder source labels

Use clear labels: - Standard --- copied from an ISO standard template. -
Custom --- created specifically for this project.

For standard templates, show: - Required --- automatically generated. -
Optional --- added manually.

Do not use "Required" to imply that a document has been approved or that
the folder is compliant.

### 5.2 Document link labels

Use "Google Drive link" or "Open in Google Drive". Avoid "Uploaded file"
because ISO DMS did not upload the file.

### 5.3 Document count

The document count is the number of active document-reference records
under that department-folder assignment. It is not the number of files
in the physical Google Drive folder.

### 5.4 External-link behavior

-   Open external links in a new tab/window where supported.
-   Use safe external-link attributes in the frontend.
-   Display a notice that access depends on Google Drive sharing
    permissions.
-   Do not claim the link has been checked unless Drive API verification
    is implemented.

## 6. Permissions and Visibility

  -----------------------------------------------------------------------
  Action            Consultant Admin  Organization      Department PIC
                                      Admin             
  ----------------- ----------------- ----------------- -----------------
  Create ISO        Yes               No, unless        No
  project                             delegated         

  Configure project Yes               View only by      No
  folders                             default           

  Add optional      Yes               No by default     No
  standard folder                                       

  Create custom     Yes               No by default     No
  project folder                                        

  Assign folder to  Yes               View only by      No
  departments                         default           

  View organization Yes               Yes, own          Own department
  department                          organization      only
  assignments                                           

  View assigned     Yes               Authorized        Own department
  folders                             organization      only
                                      scope             

  Add document link According to      Only if delegated Yes, own
                    project access;                     department
                    normally monitor                    

  Edit own          According to      Only if delegated Yes
  department        permission                          
  document                                              
  reference                                             

  Delete document   According to      Only if delegated Yes, subject to
  reference         permission                          policy
  -----------------------------------------------------------------------

All permissions must be enforced in backend policies/services. The table
is the proposed default; final role delegation can be adjusted without
changing the data model.

## 7. States and Empty States

### Project generation

-   Not started.
-   Processing.
-   Completed.
-   Failed / retry required.

### Folder

-   No special compliance status in this MVP.
-   Display assignment information and document count only.

### Document reference

-   Active.
-   Deleted (soft-deleted if audit/recovery is required).

Do not display Submitted, Approved, Rejected, or Revision Required in
the MVP because document review workflow is not included.

## 8. Responsive and Accessibility Considerations

-   Folder and document lists should work on desktop and tablet.
-   On narrow screens, convert tables to stacked cards.
-   All form fields require visible labels.
-   Validation errors should be associated with their fields.
-   Do not rely on color alone for Required/Optional or Standard/Custom
    labels.
-   External-link actions should have accessible names.
-   Provide keyboard-accessible dialogs and multi-select controls.

## 9. UX Risks

  -----------------------------------------------------------------------
  Risk                                Design response
  ----------------------------------- -----------------------------------
  PIC thinks they must upload through Use "Add Document Link", not
  the app                             "Upload File".

  PIC assumes the app checks Drive    Show a permission reminder.
  permission                          

  User thinks deleting the link       Explicit confirmation copy.
  deletes the file                    

  Optional template is mistaken for a Explain it can be added manually.
  forbidden folder                    

  Same folder appears for multiple    Show department context clearly;
  departments                         each department has its own
                                      assignment and document list.

  User mistakes document count for    Define count as registered links in
  Drive folder count                  ISO DMS.
  -----------------------------------------------------------------------

## 10. Future Design Extensions

When separately approved: - Google Drive OAuth connection and folder
picker. - Drive folder mapping and synchronization. - Requirement-based
evidence mapping. - Document-based submission and review. - Revision
timeline and reviewer comments. - Compliance dashboard.

Do not add these controls to the MVP UI before their backend behavior
and business rules are defined.
