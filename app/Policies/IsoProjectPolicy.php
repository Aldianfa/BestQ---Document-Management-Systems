<?php

namespace App\Policies;

use App\Models\IsoProject;
use App\Models\User;

class IsoProjectPolicy
{
    /**
     * Determine whether the user can view any projects.
     */
    public function viewAny(User $user): bool
    {
        return true;
    }

    /**
     * Determine whether the user can view the specific project.
     */
    public function view(User $user, IsoProject $project): bool
    {
        if ($user->isConsultantAdmin()) {
            return true;
        }

        if ($user->isOrganizationAdmin()) {
            return (int) $user->organization_id === (int) $project->organization_id;
        }

        if ($user->isDepartmentPic() && $user->department_id) {
            return $project->folders()
                ->whereHas('departmentFolders', fn ($q) => $q->where('department_id', $user->department_id))
                ->exists();
        }

        return false;
    }

    /**
     * Determine whether the user can create projects.
     */
    public function create(User $user): bool
    {
        return $user->isConsultantAdmin();
    }

    /**
     * Determine whether the user can update the project.
     */
    public function update(User $user, IsoProject $project): bool
    {
        return $user->isConsultantAdmin();
    }

    /**
     * Determine whether the user can configure folders in the project.
     */
    public function configureFolders(User $user, IsoProject $project): bool
    {
        return $user->isConsultantAdmin();
    }

    /**
     * Determine whether the user can connect or disconnect Google Drive for the project.
     */
    public function manageGoogleDrive(User $user, IsoProject $project): bool
    {
        if ($user->isConsultantAdmin()) {
            return true;
        }

        if ($user->isOrganizationAdmin()) {
            return (int) $user->organization_id === (int) $project->organization_id;
        }

        return false;
    }
}
