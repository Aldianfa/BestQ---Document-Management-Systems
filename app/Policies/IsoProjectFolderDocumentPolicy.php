<?php

namespace App\Policies;

use App\Models\IsoProjectFolderDocument;
use App\Models\User;

class IsoProjectFolderDocumentPolicy
{
    /**
     * Determine whether the user can view the document reference.
     */
    public function view(User $user, IsoProjectFolderDocument $document): bool
    {
        $assignment = $document->departmentFolder;
        if (! $assignment) {
            return false;
        }

        if ($user->isConsultantAdmin()) {
            return true;
        }

        if ($user->isOrganizationAdmin()) {
            return (int) $user->organization_id === (int) $assignment->department?->organization_id;
        }

        if ($user->isDepartmentPic()) {
            return (int) $user->department_id === (int) $assignment->department_id;
        }

        return false;
    }

    /**
     * Determine whether the user can update the document reference.
     */
    public function update(User $user, IsoProjectFolderDocument $document): bool
    {
        if ($user->isConsultantAdmin()) {
            return true;
        }

        $assignment = $document->departmentFolder;
        if (! $assignment) {
            return false;
        }

        if ($user->isDepartmentPic()) {
            return (int) $user->department_id === (int) $assignment->department_id;
        }

        return false;
    }

    /**
     * Determine whether the user can delete the document reference.
     */
    public function delete(User $user, IsoProjectFolderDocument $document): bool
    {
        if ($user->isConsultantAdmin()) {
            return true;
        }

        $assignment = $document->departmentFolder;
        if (! $assignment) {
            return false;
        }

        if ($user->isDepartmentPic()) {
            return (int) $user->department_id === (int) $assignment->department_id;
        }

        return false;
    }

    /**
     * Determine whether the user can review and approve/request revision for the document.
     */
    public function review(User $user, IsoProjectFolderDocument $document): bool
    {
        if ($user->isConsultantAdmin()) {
            return true;
        }

        $project = $document->departmentFolder?->projectFolder?->isoProject;
        if ($user->isOrganizationAdmin() && $user->organization_id && (int) $user->organization_id === (int) $project?->organization_id) {
            return true;
        }

        return false;
    }

    /**
     * Determine whether the user can resubmit a document after revision.
     */
    public function resubmit(User $user, IsoProjectFolderDocument $document): bool
    {
        if ($user->isConsultantAdmin()) {
            return true;
        }

        $assignment = $document->departmentFolder;
        if ($user->isDepartmentPic() && (int) $user->department_id === (int) $assignment?->department_id) {
            return true;
        }

        return false;
    }
}
