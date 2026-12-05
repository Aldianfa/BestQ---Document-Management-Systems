# Product Requirements Document (PRD)

## ISO DMS --- Project Folder & Google Drive Link Management

**Document version:** 1.0\
**Status:** MVP scope agreed\
**Date:** 19 November 2026

------------------------------------------------------------------------

## 1. Product Overview

ISO DMS is a web application that helps consultants and organizations
manage ISO implementation projects, organize department-level document
collection, and monitor the availability of supporting documents.

For the initial MVP, the application does **not** upload or store
physical files. Organizations continue uploading files to their own
Google Drive. Department PICs copy the Google Drive URL and register it
in ISO DMS under the relevant project folder.

ISO DMS stores folder configuration, department assignments, document
metadata, and Google Drive links. Google Drive remains the physical file
storage provider.

### 1.1 Product principle

-   ISO DMS manages the structure and references to documents.
-   Google Drive stores the actual files.
-   A folder or a registered link does not, by itself, prove ISO
    compliance.
-   Document submission, consultant review, approval, and revision
    workflow are outside the initial MVP.

## 2. Goals and Success Criteria

### 2.1 Goals

1.  Allow Consultant Admins to create ISO projects for organizations.
2.  Generate project folders from the selected ISO standard's folder
    templates.
3.  Automatically assign required standard folders to all departments in
    the project organization.
4.  Allow optional standard folders to be added deliberately by a
    Consultant Admin.
5.  Allow project-specific custom folders to be created and assigned to
    all or selected departments.
6.  Allow Department PICs to register Google Drive document links inside
    their assigned folders.
7.  Allow authorized users to open, edit, and remove document references
    without modifying the original Google Drive files.

### 2.2 MVP success criteria

-   A project can be created with an organization and one ISO standard.
-   Required folders are generated once and assigned to every eligible
    project department.
-   Optional standard folders are not generated automatically.
-   A Consultant Admin can add an optional standard folder and assign it
    to all or selected departments.
-   A Consultant Admin can create a custom folder that is scoped to one
    project.
-   A Department PIC can only see and manage folders assigned to their
    department, subject to permissions.
-   A Department PIC can add a document name and Google Drive URL to an
    assigned folder.
-   The system prevents invalid or duplicate folder assignments and
    validates that assigned departments belong to the project
    organization.
-   Deleting a document record in ISO DMS never deletes the original
    Google Drive file.

## 3. Users and Roles

### 3.1 Consultant Admin

-   Creates and configures ISO projects.
-   Selects the organization and ISO standard.
-   Manages project folder configuration.
-   Adds optional standard folders.
-   Creates project-specific custom folders.
-   Assigns folders to all or selected departments.
-   Views project folder and document-link information.

### 3.2 Organization Admin

-   Manages the organization's department data, subject to
    organization-level permissions.
-   Views project folder assignments for the organization's departments.
-   Does not automatically receive permission to change consultant-owned
    project configuration unless explicitly granted.

### 3.3 Department PIC

-   Views ISO projects and folders assigned to their department.
-   Registers Google Drive document links in those folders.
-   Edits document metadata and links.
-   Removes document references when permitted.
-   Opens the original document in Google Drive.

### 3.4 System

-   Generates required project folders and assignments.
-   Enforces data integrity and access rules.
-   Validates Google Drive URL format.
-   Maintains creation and update metadata.

## 4. Scope

### 4.1 In scope --- MVP

-   Organization and department association.
-   ISO standard and standard-folder templates.
-   ISO project creation.
-   Automatic generation of required standard folders.
-   Manual addition of optional standard folders.
-   Creation of project-specific custom folders.
-   Assignment to all or selected project departments.
-   Department-level folder listing.
-   Manual Google Drive URL registration.
-   Document metadata management: create, view, edit, and delete
    reference.
-   Open Google Drive link in a new browser context.
-   Basic validation, authorization, and audit metadata.

### 4.2 Out of scope --- MVP

-   Uploading files from ISO DMS to Google Drive or application storage.
-   Google OAuth connection and Google Drive API integration.
-   Automatic Drive folder creation or synchronization.
-   Automatic retrieval of file name, MIME type, owner, or modified time
    from Google Drive.
-   Google Drive permission verification.
-   Webhooks or background synchronization.
-   ISO requirement/evidence mapping.
-   `document_submissions`, `document_submission_items`, and
    `document_reviews`.
-   Consultant approval, rejection, revision, and resubmission workflow.
-   Automatic assessment of ISO compliance.
-   Automatic assignment policy for departments added after project
    creation; this requires a separately agreed business rule.

## 5. Domain Concepts

### 5.1 Standard folder template

A reusable folder definition attached to an ISO standard.

-   `is_required = true`: automatically copied into a new project and
    assigned to all departments in that project organization.
-   `is_required = false`: not copied automatically. A Consultant Admin
    may add it manually to a project and choose its department
    assignments.

### 5.2 Project folder

A project-scoped instance of a folder. It can originate from a standard
template or be created as a custom folder.

-   Standard-derived folder: `iso_standard_folder_id` references the
    template.
-   Custom folder: `iso_standard_folder_id` is `NULL`.
-   Folder name and description are copied as snapshots so later
    template edits do not silently alter existing projects.

### 5.3 Project department folder assignment

A record that assigns one project folder to one department. A project
folder can be assigned to many departments, and a department can receive
many project folders.

### 5.4 Project folder document

A metadata record representing a document link registered under a
particular department-folder assignment. The physical file remains in
Google Drive.

## 6. Functional Requirements

### FR-01 --- Create ISO project

The Consultant Admin must be able to create a project by providing: -
Organization. - ISO standard. - Project name. - Start date and end date,
if applicable. - Project status.

Validation: - The organization and ISO standard must exist and be
active. - The project must reference one organization and one ISO
standard. - Project creation and required-folder generation must be
handled atomically or with a recoverable generation state.

### FR-02 --- Generate required folders

When a project is created: 1. Retrieve standard-folder templates for the
selected ISO standard. 2. Select templates where `is_required = true`.
3. Create one `iso_project_folders` record per selected template. 4.
Retrieve eligible departments belonging to the project organization. 5.
Create one `iso_project_department_folders` record for each
folder/department pair.

Example: 3 required folders and 4 eligible departments produce 3 project
folders and 12 assignment records.

The generation process must be idempotent. Retrying it must not create
duplicate project folders or assignments.

### FR-03 --- View standard folder templates

The Consultant Admin can view standard folders for the project's ISO
standard, including: - Folder name. - Description. - Required/optional
indicator. - Whether the template has already been added to the project.

### FR-04 --- Add optional standard folder

The Consultant Admin can add a template where `is_required = false`.

Flow: 1. Select an optional template not already included in the
project. 2. Select assignment mode: all departments or selected
departments. 3. Confirm the selection. 4. Create a project-folder
snapshot. 5. Create assignment records for the selected departments.

The same standard template must not be added more than once to one
project.

### FR-05 --- Create custom project folder

The Consultant Admin can create a folder that is not part of the
standard template.

Required input: - Folder name.

Optional input: - Description.

The Consultant Admin must assign the custom folder to all departments or
selected departments. The custom folder must only exist in the project
in which it was created.

### FR-06 --- Assign folder to all departments

The system creates an assignment for every eligible department belonging
to the project's organization.

### FR-07 --- Assign folder to selected departments

The Consultant Admin selects one or more departments from the project's
organization. The system rejects departments belonging to another
organization.

### FR-08 --- View project folder configuration

The Consultant Admin can view: - Project folders. - Source type:
standard or custom. - Required/optional origin where applicable. -
Assigned departments. - Number of assignments.

### FR-09 --- View department assignments

The Organization Admin can view folder assignments for departments in
their organization, within authorized projects.

### FR-10 --- View assigned folders

A Department PIC can view only the project folders assigned to the PIC's
department and accessible projects.

### FR-11 --- Add document link

A Department PIC can add a document reference under an assigned project
department folder.

Required input: - Document name. - Google Drive URL.

Optional input: - Description.

The system stores the URL as entered after safe
normalization/validation. It may extract a Drive file ID when the URL
format is recognized, but the file ID is not a substitute for the
original URL.

### FR-12 --- Edit document reference

An authorized Department PIC can update the document name, URL, and
description. The update changes only the ISO DMS metadata/reference. It
does not edit the Google Drive file.

### FR-13 --- Delete document reference

An authorized user can remove a document reference from ISO DMS. The UI
must clearly state that this does not delete the original Google Drive
file.

### FR-14 --- Open Google Drive document

The application provides an external link to open the stored URL. The
link should use safe external-link behavior and must not imply that the
application has verified access.

### FR-15 --- Authorization

The application must enforce server-side authorization for all read and
write operations. Hiding UI controls is not sufficient.

## 7. Business Rules

  -----------------------------------------------------------------------
  ID                                  Rule
  ----------------------------------- -----------------------------------
  BR-01                               A project references one
                                      organization and one ISO standard.

  BR-02                               Required standard folders are
                                      generated automatically for a new
                                      project.

  BR-03                               Each generated required folder is
                                      assigned to all eligible
                                      departments in the project
                                      organization.

  BR-04                               Optional standard folders are not
                                      generated automatically.

  BR-05                               Optional standard folders can be
                                      added manually by a Consultant
                                      Admin.

  BR-06                               Custom folders are project-scoped
                                      and do not propagate to other
                                      projects.

  BR-07                               A folder can be assigned to all or
                                      selected departments.

  BR-08                               Every assignment department must
                                      belong to the project's
                                      organization.

  BR-09                               A standard template can be
                                      instantiated only once per project.

  BR-10                               Folder template edits do not
                                      overwrite project-folder snapshots.

  BR-11                               A document reference belongs to one
                                      department-folder assignment.

  BR-12                               Deleting a document reference never
                                      deletes the source file in Google
                                      Drive.

  BR-13                               A registered Google Drive link is
                                      not proof of ISO compliance or
                                      reviewer approval.

  BR-14                               New-department assignment behavior
                                      for existing projects is not
                                      automatic until a policy is
                                      approved.
  -----------------------------------------------------------------------

## 8. Data Model Summary

Core tables: - `organizations` - `departments` - `iso_standards` -
`iso_standard_folders` - `iso_projects` - `iso_project_folders` -
`iso_project_department_folders` - `iso_project_folder_documents`

Key relationships: - Organization has many departments and projects. -
ISO standard has many standard-folder templates and projects. - Project
has many project folders. - Project folder may reference one
standard-folder template; custom folders have no template reference. -
Project folder has many department-folder assignments. - Department has
many project-folder assignments. - Department-folder assignment has many
document-link records.

## 9. Acceptance Criteria

### Project creation and generation

-   [ ] Consultant Admin can create a project with an organization and
    ISO standard.
-   [ ] Only templates with `is_required = true` are automatically
    instantiated.
-   [ ] Every generated required folder is assigned to all eligible
    departments in the project organization.
-   [ ] Re-running generation does not create duplicates.
-   [ ] A failure does not leave the project in a misleading
    fully-configured state.

### Optional and custom folders

-   [ ] Optional templates are absent immediately after project creation
    unless separately selected.
-   [ ] Consultant Admin can add an optional template.
-   [ ] Consultant Admin can assign an optional template to all
    departments.
-   [ ] Consultant Admin can assign an optional template to selected
    departments.
-   [ ] Consultant Admin can create a custom folder.
-   [ ] A custom folder is not visible in another project.
-   [ ] Duplicate standard-template instantiation is prevented.

### Document links

-   [ ] Department PIC can see only folders assigned to their
    department.
-   [ ] Department PIC can add a document name and Google Drive URL.
-   [ ] Invalid or unsupported URL formats are rejected with a useful
    message.
-   [ ] Department PIC can edit a document reference.
-   [ ] Department PIC can delete a document reference if authorized.
-   [ ] Deletion leaves the original Drive file untouched.
-   [ ] Authorized users can open the stored link.

## 10. Non-Functional Requirements

-   Enforce tenant/organization and project-level access boundaries.
-   Use database transactions for project folder generation and
    assignment creation.
-   Architect the backend with the **Contract-Repository pattern** (IoC container-bound interfaces and repositories) for clean separation and high testability.
-   UI ergonomics tailored for 40–50 year old organizational users: minimal border-radius (`rounded-none` or `rounded-sm`), high visual contrast, clear typography, explicit action labels, and zero "AI slop" or distracting animations.
-   Add indexes to foreign keys and frequently filtered columns.
-   Use pagination for folder document lists.
-   Validate and escape user-provided names and descriptions.
-   Treat external URLs as untrusted input.
-   Log important configuration changes where auditability is required.
-   Avoid storing Google credentials or requesting broad Drive
    permissions in the MVP.
-   Provide clear error handling for partial failures.

## 11. Risks and Mitigations

  -----------------------------------------------------------------------
  Risk                                Mitigation
  ----------------------------------- -----------------------------------
  Reviewer cannot open a Drive link   Explain that the owner must grant
                                      access; do not claim access has
                                      been checked.

  Wrong or malformed URL              Validate allowed Google Drive URL
                                      patterns and provide clear
                                      feedback.

  Duplicate folders or assignments    Database unique constraints and
                                      idempotent service logic.

  Department from another             Validate project organization
  organization is assigned            ownership on the server.

  User assumes a registered link is   Label it as a document reference,
  approved evidence                   not compliance approval.

  Template changes alter active       Store project-level snapshots.
  projects                            

  A user deletes a reference          Confirmation copy must state that
  expecting Drive file deletion       only the reference is removed.
  -----------------------------------------------------------------------

## 12. Future Enhancements

Potential future modules, subject to separate requirements: 1. Google
OAuth and Drive API connection. 2. Drive folder mapping and
synchronization. 3. Automatic retrieval of file metadata and permission
checks. 4. ISO requirement catalogue and requirement-to-document
mapping. 5. Document-based submission workflow. 6.
`document_submissions`, `document_submission_items`, and
`document_reviews`. 7. Review decisions: approved, revision required,
rejected. 8. Revision history and audit trail. 9. Compliance dashboards
and reports.

These future modules must not be assumed to exist in the MVP.
