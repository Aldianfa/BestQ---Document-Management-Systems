<?php

namespace App\Models;

use App\Enums\FolderType;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class IsoProjectFolder extends Model
{
    use HasFactory;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'iso_project_id',
        'iso_standard_folder_id',
        'folder_name',
        'description',
        'folder_type',
        'sort_order',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'folder_type' => FolderType::class,
            'sort_order' => 'integer',
        ];
    }

    /**
     * Parent ISO project.
     */
    public function isoProject(): BelongsTo
    {
        return $this->belongsTo(IsoProject::class);
    }

    /**
     * Source template if standard-derived.
     */
    public function isoStandardFolder(): BelongsTo
    {
        return $this->belongsTo(IsoStandardFolder::class);
    }

    /**
     * Department assignments for this folder.
     */
    public function departmentFolders(): HasMany
    {
        return $this->hasMany(IsoProjectDepartmentFolder::class);
    }

    /**
     * Check if this is a custom project folder.
     */
    public function isCustom(): bool
    {
        return $this->folder_type === FolderType::Custom;
    }

    /**
     * Check if this is a standard-derived folder.
     */
    public function isStandard(): bool
    {
        return $this->folder_type === FolderType::Standard;
    }
}
