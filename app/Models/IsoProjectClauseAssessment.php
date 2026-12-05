<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class IsoProjectClauseAssessment extends Model
{
    use HasFactory;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'iso_project_id',
        'iso_standard_clause_id',
        'override_status',
        'notes',
        'assessed_by',
        'assessed_at',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'assessed_at' => 'datetime',
        ];
    }

    /**
     * Parent ISO project.
     */
    public function project(): BelongsTo
    {
        return $this->belongsTo(IsoProject::class, 'iso_project_id');
    }

    /**
     * Assessed ISO standard clause.
     */
    public function clause(): BelongsTo
    {
        return $this->belongsTo(IsoStandardClause::class, 'iso_standard_clause_id');
    }

    /**
     * Consultant or admin who recorded the manual assessment.
     */
    public function assessor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assessed_by');
    }
}
