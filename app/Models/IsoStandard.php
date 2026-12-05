<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class IsoStandard extends Model
{
    use HasFactory;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'code',
        'version',
        'description',
        'is_active',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
        ];
    }

    /**
     * Folder templates belonging to this standard.
     */
    public function folderTemplates(): HasMany
    {
        return $this->hasMany(IsoStandardFolder::class)->orderBy('sort_order');
    }

    /**
     * Required folder templates for auto-generation.
     */
    public function requiredFolderTemplates(): HasMany
    {
        return $this->hasMany(IsoStandardFolder::class)
            ->where('is_required', true)
            ->orderBy('sort_order');
    }

    /**
     * Optional folder templates.
     */
    public function optionalFolderTemplates(): HasMany
    {
        return $this->hasMany(IsoStandardFolder::class)
            ->where('is_required', false)
            ->orderBy('sort_order');
    }

    /**
     * Clauses defined under this ISO standard.
     */
    public function clauses(): HasMany
    {
        return $this->hasMany(IsoStandardClause::class)
            ->orderBy('sort_order')
            ->orderBy('clause_code');
    }

    /**
     * ISO projects implementing this standard.
     */
    public function projects(): HasMany
    {
        return $this->hasMany(IsoProject::class);
    }
}
