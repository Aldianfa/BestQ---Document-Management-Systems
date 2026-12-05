<?php

namespace App\Models;

use App\Enums\ProjectStatus;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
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
