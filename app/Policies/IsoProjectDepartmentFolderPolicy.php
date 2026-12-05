<?php

namespace App\Policies;

use App\Models\IsoProjectDepartmentFolder;
use App\Models\User;

class IsoProjectDepartmentFolderPolicy
{
    /**
     * Determine whether the user can view the folder assignment.
     */
    public function view(User $user, IsoProjectDepartmentFolder $assignment): bool
    {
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
     * Determine whether the user can manage (add) document references in this folder assignment.
     */
    public function manageDocuments(User $user, IsoProjectDepartmentFolder $assignment): bool
    {
        if ($user->isConsultantAdmin()) {
            return true;
        }

        if ($user->isDepartmentPic()) {
            return (int) $user->department_id === (int) $assignment->department_id;
        }

        return false;
    }
}
