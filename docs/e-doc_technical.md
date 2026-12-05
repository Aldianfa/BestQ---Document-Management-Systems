# Technical Design Document

## ISO DMS --- Project Folder & Google Drive Link Management

**Document version:** 1.0\
**Status:** MVP technical baseline\
**Date:** 19 November 2026

------------------------------------------------------------------------

## 1. Technical Overview

The MVP manages ISO project folder configuration and Google Drive
document references.

The application does not upload files and does not integrate with Google
Drive API. Users manually upload files to their organization's Google
Drive, copy a share URL, and register that URL in ISO DMS.

### 1.1 System responsibilities

ISO DMS: - Stores organizations, departments, ISO standards, and folder
templates. - Creates project-level folder snapshots. - Assigns project
folders to departments. - Stores document names, Google Drive URLs,
optional extracted file IDs, and descriptions. - Enforces authorization
and data integrity.

Google Drive: - Stores the actual files. - Controls file sharing
permissions. - Handles file preview and download.

## 2. Proposed Architecture

The backend architecture follows the **Contract-Repository Pattern** (as adopted in the `medicare-backend-monolith` project) to maintain clean separation of concerns, high testability, and decoupled data access.

### 2.1 Layer Breakdown

```
[Presentation / UI] -> Livewire Components / HTTP Controllers
          ↓
[Application Services / Actions] -> Business orchestration & transactions
          ↓
[Contract Interfaces (App\Contract\Repositories)] -> Repository Contracts
          ↓
[Concrete Repositories (App\Repositories)] -> Eloquent implementation
          ↓
[Eloquent Models & Database] -> Persistence layer
```

1. **Presentation Layer**:
   - Livewire components / HTTP Controllers handling user interactions and request responses.
   - Form Requests / Livewire validation rules for incoming payload validation.
   - Authorization Policies checking role and department boundaries.

2. **Application / Service Layer (`app/Services/` or `app/Actions/`)**:
   - Orchestrates multi-step business logic and database transactions.
   - Depends on Repository Contracts (interfaces) via dependency injection.
   - Core services:
     - `CreateIsoProjectService` / `CreateIsoProjectAction`
     - `GenerateRequiredProjectFoldersService` / `GenerateRequiredProjectFoldersAction`
     - `AddOptionalStandardFolderService`
     - `CreateCustomProjectFolderService`
     - `AssignProjectFolderToDepartmentsService`
     - `ManageProjectFolderDocumentService`

3. **Contracts Layer (`app/Contract/Repositories/`)**:
   - Defines standard interfaces for data retrieval, persistence, and querying.
   - Decouples controllers/services from direct Eloquent query builder chains.
   - Key contracts:
     - `OrganizationRepositoryContract`
     - `DepartmentRepositoryContract`
     - `IsoStandardRepositoryContract`
     - `IsoStandardFolderRepositoryContract`
     - `IsoProjectRepositoryContract`
     - `IsoProjectFolderRepositoryContract`
     - `IsoProjectDepartmentFolderRepositoryContract`
     - `IsoProjectFolderDocumentRepositoryContract`

4. **Concrete Repositories (`app/Repositories/`)**:
   - Implements the respective Repository Contracts.
   - Encapsulates Eloquent queries, eager loading, filtering, and data hydration.

5. **IoC Container Bindings (`app/Providers/RepositoryServiceProvider.php` or `AppServiceProvider.php`)**:
   - Binds repository interfaces to their concrete implementations:
     ```php
     $this->app->bind(IsoProjectRepositoryContract::class, IsoProjectRepository::class);
     $this->app->bind(IsoProjectFolderRepositoryContract::class, IsoProjectFolderRepository::class);
     // ...
     ```

6. **Persistence Layer**:
   - Eloquent Models (`app/Models/`) representing domain entities.
   - Relational database schema with strict foreign keys and uniqueness constraints.

## 3. Entity Relationship Model

``` mermaid
erDiagram
    ORGANIZATIONS ||--o{ DEPARTMENTS : has
    ORGANIZATIONS ||--o{ ISO_PROJECTS : owns
    ISO_STANDARDS ||--o{ ISO_STANDARD_FOLDERS : defines
    ISO_STANDARDS ||--o{ ISO_PROJECTS : uses
    ISO_PROJECTS ||--o{ ISO_PROJECT_FOLDERS : contains
    ISO_STANDARD_FOLDERS o|--o{ ISO_PROJECT_FOLDERS : template_source
    ISO_PROJECT_FOLDERS ||--o{ ISO_PROJECT_DEPARTMENT_FOLDERS : assigned_to
    DEPARTMENTS ||--o{ ISO_PROJECT_DEPARTMENT_FOLDERS : receives
    ISO_PROJECT_DEPARTMENT_FOLDERS ||--o{ ISO_PROJECT_FOLDER_DOCUMENTS : contains

    ORGANIZATIONS {
        bigint id PK
        string name
        string code
    }

    DEPARTMENTS {
        bigint id PK
        bigint organization_id FK
        string name
        string code
        boolean is_active
    }

    ISO_STANDARDS {
        bigint id PK
        string name
        string code
        string version
    }

    ISO_STANDARD_FOLDERS {
        bigint id PK
        bigint iso_standard_id FK
        string folder_name
        text description
        boolean is_required
        int sort_order
    }

    ISO_PROJECTS {
        bigint id PK
        bigint organization_id FK
        bigint iso_standard_id FK
        string project_name
        string status
        date start_date
        date end_date
    }

    ISO_PROJECT_FOLDERS {
        bigint id PK
        bigint iso_project_id FK
        bigint iso_standard_folder_id FK
        string folder_name
        text description
        string folder_type
    }

    ISO_PROJECT_DEPARTMENT_FOLDERS {
        bigint id PK
        bigint iso_project_folder_id FK
        bigint department_id FK
        string status
    }

    ISO_PROJECT_FOLDER_DOCUMENTS {
        bigint id PK
        bigint iso_project_department_folder_id FK
        string document_name
        text drive_url
        string drive_file_id
        text description
        bigint created_by FK
        timestamps created_at
        timestamps updated_at
    }
```

## 4. Table Design

The following is a logical schema. Adapt ID types, naming conventions,
user foreign keys, soft deletion, and timestamps to the existing
application.

### 4.1 `iso_standard_folders`

Purpose: reusable folder templates belonging to an ISO standard.

  Column                    Type                Notes
  ------------------------- ------------------- ---------------------------------------
  id                        bigint PK           Primary key
  iso_standard_id           bigint FK           References `iso_standards.id`
  folder_name               varchar(255)        Template name
  description               text nullable       Optional description
  is_required               boolean             Required templates are auto-generated
  sort_order                integer default 0   Display order
  created_at / updated_at   timestamps          Standard timestamps

Recommended constraint: - Unique `(iso_standard_id, folder_name)` if
folder names are unique within a standard.

### 4.2 `iso_projects`

Purpose: ISO implementation project for an organization.

  Column                    Type            Notes
  ------------------------- --------------- --------------------------
  id                        bigint PK       Primary key
  organization_id           bigint FK       Organization owner
  iso_standard_id           bigint FK       Selected standard
  project_name              varchar(255)    Project name
  status                    varchar(50)     Project lifecycle status
  start_date                date nullable   Optional
  end_date                  date nullable   Optional
  created_at / updated_at   timestamps      Standard timestamps

### 4.3 `iso_project_folders`

Purpose: project-level folder instances.

  ------------------------------------------------------------------------
  Column                   Type                    Notes
  ------------------------ ----------------------- -----------------------
  id                       bigint PK               Primary key

  iso_project_id           bigint FK               Project

  iso_standard_folder_id   bigint nullable FK      Null for custom folders

  folder_name              varchar(255)            Snapshot of folder name

  description              text nullable           Snapshot of description

  folder_type              varchar(30)             `standard` or `custom`

  created_at / updated_at  timestamps              Standard timestamps
  ------------------------------------------------------------------------

Rules: - Standard-derived folders reference their source template. -
Custom folders use `NULL` for `iso_standard_folder_id`. - Store
snapshots so changes to a master template do not silently change an
existing project. - Do not copy the template's `is_required` as an
independent project-level compliance status. The template's required
flag controls initial generation. If historical visibility is needed,
store a clearly named snapshot such as `source_is_required_snapshot`.

Recommended uniqueness: - Unique
`(iso_project_id, iso_standard_folder_id)` for standard-derived
folders. - Because many databases allow multiple NULLs in unique
indexes, custom-folder duplicate-name policy must be defined separately.
If custom names must be unique per project, add a suitable unique
constraint or normalized generated key according to the database engine.

### 4.4 `iso_project_department_folders`

Purpose: assignment of a project folder to a department.

  -----------------------------------------------------------------------
  Column                  Type                    Notes
  ----------------------- ----------------------- -----------------------
  id                      bigint PK               Primary key

  iso_project_folder_id   bigint FK               Project folder

  department_id           bigint FK               Assigned department

  status                  varchar(50) nullable    Optional operational
                                                  status; not an ISO
                                                  approval status

  created_at / updated_at timestamps              Standard timestamps
  -----------------------------------------------------------------------

Recommended constraint: - Unique
`(iso_project_folder_id, department_id)`.

Important invariant: - The assigned department must belong to the same
organization as the parent project. - A normal foreign key cannot
enforce this cross-table invariant by itself. Validate it in the
application service and, if needed, use composite keys/database
constraints or triggers.

### 4.5 `iso_project_folder_documents`

Purpose: document references registered under a department's assignment
of a project folder.

  ----------------------------------------------------------------------------------
  Column                             Type                    Notes
  ---------------------------------- ----------------------- -----------------------
  id                                 bigint PK               Primary key

  iso_project_department_folder_id   bigint FK               The department-folder
                                                             assignment

  document_name                      varchar(255)            Required display name

  drive_url                          text                    Required Google Drive
                                                             URL

  drive_file_id                      varchar(255) nullable   Extracted ID when
                                                             recognizable

  description                        text nullable           Optional

  created_by                         bigint FK nullable      User who added the
                                                             reference

  created_at / updated_at            timestamps              Standard timestamps
  ----------------------------------------------------------------------------------

Recommended indexes: - Index on `iso_project_department_folder_id`. -
Index on `created_by`. - Optional index on `drive_file_id` if
lookup/deduplication is needed.

Use soft deletes if the product needs recovery and an audit trail. If
soft deletes are used, ensure document counts exclude deleted records.

## 5. Folder Generation Algorithm

Run required-folder generation as part of the project-creation
application workflow.

Pseudo-code:

``` php
DB::transaction(function () use ($data) {
    $project = IsoProject::create($data);

    $departments = Department::query()
        ->where('organization_id', $project->organization_id)
        ->where('is_active', true)
        ->get();

    $templates = IsoStandardFolder::query()
        ->where('iso_standard_id', $project->iso_standard_id)
        ->where('is_required', true)
        ->orderBy('sort_order')
        ->get();

    foreach ($templates as $template) {
        $projectFolder = IsoProjectFolder::firstOrCreate(
            [
                'iso_project_id' => $project->id,
                'iso_standard_folder_id' => $template->id,
            ],
            [
                'folder_name' => $template->folder_name,
                'description' => $template->description,
                'folder_type' => 'standard',
            ]
        );

        foreach ($departments as $department) {
            IsoProjectDepartmentFolder::firstOrCreate([
                'iso_project_folder_id' => $projectFolder->id,
                'department_id' => $department->id,
            ]);
        }
    }
});
```

Implementation notes: - Treat the example as illustrative; adapt model
names and fields to the actual codebase. - Use unique constraints as the
final protection against concurrent duplicate creation. - For large
organizations, use bulk inserts with conflict handling. - If generation
is asynchronous, persist a generation status and make retries
idempotent. - Decide whether inactive departments should be excluded;
this document assumes only active departments are assigned.

## 6. Adding an Optional Standard Folder

Input: - Project ID. - Standard-folder template ID. - Assignment mode:
`all` or `selected`. - Department IDs when mode is `selected`.

Validation: 1. Project exists and caller can configure it. 2. Template
belongs to the project's ISO standard. 3. Template has
`is_required = false`. 4. Template is not already instantiated in the
project. 5. Every selected department belongs to the project's
organization and is eligible. 6. At least one department is assigned.

Transaction: 1. Create `iso_project_folders` snapshot. 2. Resolve
departments according to assignment mode. 3. Create
`iso_project_department_folders` records. 4. Commit.

## 7. Creating a Custom Folder

Input: - Project ID. - Folder name. - Optional description. - Assignment
mode: `all` or `selected`. - Department IDs when mode is `selected`.

Set: - `iso_standard_folder_id = NULL` - `folder_type = custom`

Custom folders are project-scoped. Never write them into
`iso_standard_folders` unless a separate feature explicitly promotes a
project folder to a reusable template.

## 8. Document Link Management

### 8.1 Add document reference

Endpoint concept:
`POST /api/project-department-folders/{assignment}/documents`

Request:

``` json
{
  "document_name": "Analisis Jabatan Kepala Biro AUAK",
  "drive_url": "https://drive.google.com/file/d/FILE_ID/view",
  "description": "Dokumen analisis jabatan tahun 2026"
}
```

Processing: 1. Authenticate user. 2. Authorize access to the assignment.
3. Validate document name and URL. 4. Optionally extract `drive_file_id`
from recognized URL formats. 5. Create `iso_project_folder_documents`.
6. Return the saved document reference.

### 8.2 Update document reference

Endpoint concept: `PUT /api/project-folder-documents/{document}`

Allow updates to: - `document_name` - `drive_url` - `description`

Do not attempt to update the remote Drive file.

### 8.3 Delete document reference

Endpoint concept: `DELETE /api/project-folder-documents/{document}`

Behavior: - Authorize the user. - Delete or soft-delete the ISO DMS
reference. - Never call Google Drive delete APIs. - Return a message
clarifying that the original Drive file remains untouched.

### 8.4 Open document

Frontend uses the stored `drive_url` as an external destination. Use
safe external-link handling. The application cannot guarantee that the
current user has permission to open the file.

## 9. Google Drive URL Validation

MVP validation is syntactic only. It does not verify file existence or
access permissions.

Accept supported Google Drive URL forms, for example: -
`https://drive.google.com/file/d/{fileId}/view` -
`https://docs.google.com/document/d/{fileId}/edit` -
`https://docs.google.com/spreadsheets/d/{fileId}/edit` -
`https://docs.google.com/presentation/d/{fileId}/edit` -
`https://drive.google.com/drive/folders/{folderId}` only if folder links
are intentionally supported as document references.

Implementation guidance: - Parse URLs rather than relying only on a
loose substring check. - Allow only HTTPS. - Use an explicit host
allowlist such as `drive.google.com` and the required `docs.google.com`
document hosts. - Reject unrelated domains, `javascript:` URLs,
credentials in URLs, and malformed values. - Do not fetch the URL from
the server. Avoid creating an SSRF vector. - Preserve the submitted URL
or store a safe canonical form. - Treat extracted file/folder IDs as
opaque identifiers. - Do not assume every Google Drive URL contains a
file ID in the same path shape.

Product decision: - If folder links are not required for the MVP, accept
only file/document links initially. This avoids ambiguity between a
folder reference and an individual document reference.

## 10. Authorization and Data Isolation

Authorization must be enforced in policies and service-layer queries.

Examples: - Consultant Admin can configure projects within their
consultant scope. - Organization Admin can access only their
organization. - Department PIC can access only assignments for their own
department. - A PIC cannot create a document reference under another
department's assignment by changing an ID in the request. - Every
document lookup should be scoped through its assignment, project,
organization, and authenticated user's access.

Never trust organization IDs or department IDs supplied by the client
without checking ownership.

## 11. API / Application Use Cases

Suggested endpoints; adapt to the existing API style.

  ----------------------------------------------------------------------------------------------------------
  Method                  Path                                                       Purpose
  ----------------------- ---------------------------------------------------------- -----------------------
  POST                    `/api/iso-projects`                                        Create project and
                                                                                     generate required
                                                                                     folders

  GET                     `/api/iso-projects/{project}/folders`                      List project folders

  GET                     `/api/iso-projects/{project}/available-standard-folders`   List optional templates
                                                                                     not yet added

  POST                    `/api/iso-projects/{project}/standard-folders`             Add optional standard
                                                                                     folder

  POST                    `/api/iso-projects/{project}/custom-folders`               Create custom folder

  GET                     `/api/project-folders/{folder}/assignments`                View department
                                                                                     assignments

  GET                     `/api/my/department-folder-assignments`                    List folders assigned
                                                                                     to current PIC
                                                                                     department

  GET                     `/api/project-department-folders/{assignment}/documents`   List document
                                                                                     references

  POST                    `/api/project-department-folders/{assignment}/documents`   Add document link

  PUT                     `/api/project-folder-documents/{document}`                 Edit document reference

  DELETE                  `/api/project-folder-documents/{document}`                 Remove document
                                                                                     reference
  ----------------------------------------------------------------------------------------------------------

## 12. Validation and Error Cases

  -----------------------------------------------------------------------
  Case                                Expected behavior
  ----------------------------------- -----------------------------------
  Required template already generated Return existing instance or reject
                                      duplicate safely

  Optional template is already in     Reject duplicate with clear
  project                             validation error

  Optional template belongs to        Reject
  another standard                    

  Selected department belongs to      Reject
  another organization                

  No department selected for selected Reject
  mode                                

  Empty document name                 Reject

  Invalid or non-HTTPS URL            Reject

  URL host is not allowed             Reject

  User lacks access to assignment     Return authorization failure

  Document reference is deleted       Do not delete Google Drive file

  Project folder generation partially Roll back or mark generation failed
  fails                               and support idempotent retry
  -----------------------------------------------------------------------

## 13. Testing Strategy

### Unit tests

-   Required template filtering.
-   Optional template cannot be auto-generated.
-   Drive URL parsing and host validation.
-   Assignment department ownership validation.
-   Folder type and template relationship rules.

### Feature tests

-   Create project and generate required folders.
-   Verify all active project departments receive required-folder
    assignments.
-   Retry generation and verify no duplicates.
-   Add optional folder to all departments.
-   Add optional folder to selected departments.
-   Create custom folder and verify project isolation.
-   Reject cross-organization department assignment.
-   Department PIC sees only their assigned folders.
-   Add, edit, and delete document references.
-   Verify deleting a reference does not trigger any remote file
    deletion.
-   Reject unauthorized access to another department's assignment.

### Concurrency tests

-   Concurrent required-folder generation does not create duplicate
    project folders.
-   Concurrent assignment requests do not create duplicate assignment
    rows.

## 14. Operational and Security Notes

-   Do not store Google OAuth tokens in the MVP.
-   Do not perform server-side HTTP requests to user-submitted Drive
    URLs.
-   Escape document names and descriptions when rendering.
-   Use HTTPS for the application.
-   Rate-limit document-reference creation if exposed through public
    APIs.
-   Record `created_by` and timestamps.
-   Consider an audit log for folder configuration and
    document-reference deletion.
-   Do not expose internal IDs as authorization credentials.

## 15. Future Architecture: Submission and Review

Do not create these tables as part of the current MVP unless product
scope changes.

Potential future tables: - `document_submissions`: one submission event
created by a Department PIC. - `document_submission_items`: documents
included in that submission. - `document_reviews`: reviewer decisions
and comments.

Recommended future relationship: - One submission can contain one or
more document references. - One submission can have multiple review
events over time. - Each review event records reviewer, decision,
comments, and timestamp. - A resubmission should preserve prior
submission and review history. - Submission/review status must remain
separate from folder assignment and Google Drive link existence.

A future document-based submission flow is preferred over forcing the
entire folder to be submitted at once. A PIC should be able to select
the subset of document references that is ready for review.

## 16. Open Decisions Before Production

1.  Should Google Drive folder URLs be accepted, or only individual
    file/document URLs?
2.  Should document references be soft-deleted or hard-deleted?
3.  Should Organization Admin be allowed to edit or delete department
    document references?
4.  What is the exact rule when a department is added after a project
    has been created?
5.  Should inactive departments retain historical assignments and
    document references?
6.  Are custom folder names required to be unique within a project?
7.  Should the app preserve every previous URL when a PIC changes a
    document link, or is an audit log sufficient?

Recommended MVP defaults: - Accept individual Google Drive file/document
links first. - Use soft deletion if recovery/audit requirements justify
it. - Let Department PIC manage their own department's references;
Organization Admin read-only unless delegated. - Do not auto-assign
newly added departments to existing projects until explicitly
configured. - Retain historical records when departments become
inactive. - Enforce standard-template uniqueness per project. - Keep
URL-change history for auditability if the project requires
traceability.
