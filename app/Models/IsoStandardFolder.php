<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class IsoStandardFolder extends Model
{
    use HasFactory;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'iso_standard_id',
        'folder_name',
        'description',
        'is_required',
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
            'is_required' => 'boolean',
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
     * Default ISO clauses inherited when documents are uploaded to this template folder.
     */
    public function clauses(): BelongsToMany
    {
        return $this->belongsToMany(
            IsoStandardClause::class,
            'iso_standard_folder_clause',
            'iso_standard_folder_id',
            'iso_standard_clause_id'
        )->orderBy('sort_order')->orderBy('clause_code');
    }

    /**
     * Project folders instantiated from this template.
     */
    public function projectFolders(): HasMany
    {
        return $this->hasMany(IsoProjectFolder::class);
    }
}
