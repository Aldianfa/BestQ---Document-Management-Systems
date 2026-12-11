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
        $project = $assignment?->projectFolder?->isoProject;
        if (! $assignment || ! $project || ! $user->canAccessProject($project)) {
            return false;
        }

        if ($user->isAnyConsultant() || $user->isOrganizationAdmin()) {
            return true;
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
        return $this->canModifyDocument($user, $document);
    }

    /**
     * Determine whether the user can delete the document reference.
     */
    public function delete(User $user, IsoProjectFolderDocument $document): bool
    {
        return $this->canModifyDocument($user, $document);
    }

    /**
     * Determine whether the user can review and approve/request revision for the document.
     */
    public function review(User $user, IsoProjectFolderDocument $document): bool
    {
        $project = $document->departmentFolder?->projectFolder?->isoProject;
        if (! $project || ! $user->canAccessProject($project)) {
            return false;
        }

        return $user->isAnyConsultant() || $user->isOrganizationAdmin();
    }

    /**
     * Determine whether the user can resubmit a document after revision.
     */
    public function resubmit(User $user, IsoProjectFolderDocument $document): bool
    {
        return $this->canModifyDocument($user, $document);
    }

    /**
     * Shared authorization check for modifying or resubmitting a document reference.
     */
    protected function canModifyDocument(User $user, IsoProjectFolderDocument $document): bool
    {
        $assignment = $document->departmentFolder;
        $project = $assignment?->projectFolder?->isoProject;
        if (! $assignment || ! $project || ! $user->canAccessProject($project)) {
            return false;
        }

        if ($user->isAnyConsultant()) {
            return true;
        }

        return $user->isDepartmentPic()
            && (int) $user->department_id === (int) $assignment->department_id;
    }
}
