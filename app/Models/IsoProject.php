<?php

namespace App\Models;

use App\Enums\ProjectStatus;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class IsoProject extends Model
{
    use HasFactory;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'organization_id',
        'iso_standard_id',
        'project_name',
        'status',
        'start_date',
        'end_date',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => ProjectStatus::class,
            'start_date' => 'date',
            'end_date' => 'date',
        ];
    }

    /**
     * Organization owning this project.
     */
    public function organization(): BelongsTo
    {
        return $this->belongsTo(Organization::class);
    }

    /**
     * ISO standard implemented by this project.
     */
    public function isoStandard(): BelongsTo
    {
        return $this->belongsTo(IsoStandard::class);
    }

    /**
     * Folders created under this project.
     */
    public function folders(): HasMany
    {
        return $this->hasMany(IsoProjectFolder::class);
    }

    /**
     * Standard-derived folders in this project.
     */
    public function standardFolders(): HasMany
    {
        return $this->hasMany(IsoProjectFolder::class)->where('folder_type', 'standard');
    }

    /**
     * Custom folders in this project.
     */
    public function customFolders(): HasMany
    {
        return $this->hasMany(IsoProjectFolder::class)->where('folder_type', 'custom');
    }

    /**
     * Per-project clause assessments / manual overrides.
     */
    public function clauseAssessments(): HasMany
    {
        return $this->hasMany(IsoProjectClauseAssessment::class, 'iso_project_id');
    }

    /**
     * Google Drive OAuth connection bound to this project.
     */
    public function googleDriveConnection(): HasOne
    {
        return $this->hasOne(ProjectGoogleDriveConnection::class, 'iso_project_id');
    }

    /**
     * Consultants assigned to handle this ISO project.
     */
    public function consultants(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'iso_project_consultants', 'iso_project_id', 'user_id')
            ->withTimestamps();
    }

    /**
     * Client users (Organization Admin / Department PIC) explicitly assigned to this project.
     */
    public function assignedUsers(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'iso_project_users', 'iso_project_id', 'user_id')
            ->withTimestamps();
    }

    /**
     * Determine whether the given user is assigned as a consultant on this project.
     */
    public function hasAssignedConsultant(User $user): bool
    {
        if ($this->relationLoaded('consultants')) {
            return $this->consultants->contains('id', $user->id);
        }

        return $this->consultants()->where('users.id', $user->id)->exists();
    }

    /**
     * Determine whether the given client user is explicitly assigned to this project.
     */
    public function hasAssignedClientUser(User $user): bool
    {
        if ($this->relationLoaded('assignedUsers')) {
            return $this->assignedUsers->contains('id', $user->id);
        }

        return $this->assignedUsers()->where('users.id', $user->id)->exists();
    }

    /**
     * Determine whether this project has an active Google Drive connection.
     */
    public function hasGoogleDriveConnected(): bool
    {
        if ($this->relationLoaded('googleDriveConnection')) {
            return $this->googleDriveConnection !== null;
        }

        return $this->googleDriveConnection()->exists();
    }
}
