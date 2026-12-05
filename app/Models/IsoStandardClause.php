<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class IsoStandardClause extends Model
{
    use HasFactory;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'iso_standard_id',
        'clause_code',
        'title',
        'description',
        'is_mandatory',
        'min_documents',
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
            'is_mandatory' => 'boolean',
            'min_documents' => 'integer',
            'sort_order' => 'integer',
        ];
    }

    /**
     * Parent ISO standard.
     */
    public function isoStandard(): BelongsTo
    {
        return $this->belongsTo(IsoStandard::class);
    }

    /**
     * Standard folder templates that inherit this clause by default.
     */
    public function standardFolders(): BelongsToMany
    {
        return $this->belongsToMany(
            IsoStandardFolder::class,
            'iso_standard_folder_clause',
            'iso_standard_clause_id',
            'iso_standard_folder_id'
        );
    }

    /**
     * Project documents mapped to this clause.
     */
    public function documents(): BelongsToMany
    {
        return $this->belongsToMany(
            IsoProjectFolderDocument::class,
            'iso_document_clauses',
            'iso_standard_clause_id',
            'iso_project_folder_document_id'
        )->withTimestamps();
    }

    /**
     * Per-project manual assessments/overrides for this clause.
     */
    public function projectAssessments(): HasMany
    {
        return $this->hasMany(IsoProjectClauseAssessment::class, 'iso_standard_clause_id');
    }
}
