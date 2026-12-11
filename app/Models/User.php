<?php

namespace App\Models;

use App\Enums\UserRole;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'email',
        'password',
        'role',
        'organization_id',
        'department_id',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'role' => UserRole::class,
        ];
    }

    /**
     * Associated organization.
     */
    public function organization(): BelongsTo
    {
        return $this->belongsTo(Organization::class);
    }

    /**
     * Associated department.
     */
    public function department(): BelongsTo
    {
        return $this->belongsTo(Department::class);
    }

    /**
     * ISO projects assigned to this user as a Consultant.
     */
    public function assignedProjects(): BelongsToMany
    {
        return $this->belongsToMany(IsoProject::class, 'iso_project_consultants', 'user_id', 'iso_project_id')
            ->withTimestamps();
    }

    /**
     * ISO projects explicitly assigned to this client user (Organization Admin / Department PIC).
     */
    public function assignedClientProjects(): BelongsToMany
    {
        return $this->belongsToMany(IsoProject::class, 'iso_project_users', 'user_id', 'iso_project_id')
            ->withTimestamps();
    }

    /**
     * Check if user is a Consultant Admin (Super Admin).
     */
    public function isConsultantAdmin(): bool
    {
        return $this->role === UserRole::ConsultantAdmin;
    }

    /**
     * Check if user is a Consultant (assigned project consultant).
     */
    public function isConsultant(): bool
    {
        return $this->role === UserRole::Consultant;
    }

    /**
     * Check if user is any Best-Q consultant role (Consultant Admin or Consultant).
     */
    public function isAnyConsultant(): bool
    {
        return $this->isConsultantAdmin() || $this->isConsultant();
    }

    /**
     * Check if user is an Organization Admin.
     */
    public function isOrganizationAdmin(): bool
    {
        return $this->role === UserRole::OrganizationAdmin;
    }

    /**
     * Check if user is a Department PIC.
     */
    public function isDepartmentPic(): bool
    {
        return $this->role === UserRole::DepartmentPic;
    }

    /**
     * Determine whether this client user has explicit project-level assignments.
     */
    public function hasRestrictedProjectScope(): bool
    {
        if ($this->relationLoaded('assignedClientProjects')) {
            return $this->assignedClientProjects->isNotEmpty();
        }

        return $this->assignedClientProjects()->exists();
    }

    /**
     * Determine whether this user can access the given ISO project.
     */
    public function canAccessProject(IsoProject $project): bool
    {
        if ($this->isConsultantAdmin()) {
            return true;
        }

        if ($this->isConsultant()) {
            return $project->hasAssignedConsultant($this);
        }

        if ($this->isOrganizationAdmin()) {
            if ((int) $this->organization_id !== (int) $project->organization_id) {
                return false;
            }

            if ($this->hasRestrictedProjectScope()) {
                return $project->hasAssignedClientUser($this);
            }

            return true;
        }

        if ($this->isDepartmentPic() && $this->department_id) {
            if ((int) $this->organization_id !== (int) $project->organization_id) {
                return false;
            }

            if ($this->hasRestrictedProjectScope() && ! $project->hasAssignedClientUser($this)) {
                return false;
            }

            return $project->folders()
                ->whereHas('departmentFolders', fn ($q) => $q->where('department_id', $this->department_id))
                ->exists();
        }

        return false;
    }
}
