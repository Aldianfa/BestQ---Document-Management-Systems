<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class IsoProjectDepartmentFolder extends Model
{
    use HasFactory;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'iso_project_folder_id',
        'department_id',
        'status',
        'drive_folder_id',
        'drive_folder_url',
    ];

    /**
     * Parent project folder.
     */
    public function projectFolder(): BelongsTo
    {
        return $this->belongsTo(IsoProjectFolder::class, 'iso_project_folder_id');
    }

    /**
     * Assigned department.
     */
    public function department(): BelongsTo
    {
        return $this->belongsTo(Department::class);
    }

    /**
     * Document links registered under this assignment.
     */
    public function documents(): HasMany
    {
        return $this->hasMany(IsoProjectFolderDocument::class, 'iso_project_department_folder_id');
    }

    /**
     * Count of active registered documents.
     */
    public function activeDocumentsCount(): int
    {
        return $this->documents()->count();
    }
}
