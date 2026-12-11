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
        return $user->canAccessProject($project);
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
        return $user->isConsultantAdmin()
            || ($user->isConsultant() && $project->hasAssignedConsultant($user));
    }

    /**
     * Determine whether the user can connect or disconnect Google Drive for the project.
     */
    public function manageGoogleDrive(User $user, IsoProject $project): bool
    {
        if ($user->isAnyConsultant() || $user->isOrganizationAdmin()) {
            return $user->canAccessProject($project);
        }

        return false;
    }
}
