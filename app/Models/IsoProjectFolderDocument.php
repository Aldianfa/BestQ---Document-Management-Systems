<?php

namespace App\Models;

use App\Enums\DocumentReviewStatus;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class IsoProjectFolderDocument extends Model
{
    use HasFactory, SoftDeletes;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'iso_project_department_folder_id',
        'document_name',
        'drive_url',
        'drive_file_id',
        'original_filename',
        'mime_type',
        'file_size',
        'description',
        'status',
        'review_notes',
        'reviewed_by',
        'reviewed_at',
        'resubmitted_at',
        'created_by',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => DocumentReviewStatus::class,
            'reviewed_at' => 'datetime',
            'resubmitted_at' => 'datetime',
        ];
    }

    /**
     * Parent department folder assignment.
     */
    public function departmentFolder(): BelongsTo
    {
        return $this->belongsTo(IsoProjectDepartmentFolder::class, 'iso_project_department_folder_id');
    }

    /**
     * User who registered the document reference.
     */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * ISO standard clauses linked to this document.
     */
    public function clauses(): BelongsToMany
    {
        return $this->belongsToMany(
            IsoStandardClause::class,
            'iso_document_clauses',
            'iso_project_folder_document_id',
            'iso_standard_clause_id'
        )->withTimestamps()->orderBy('sort_order')->orderBy('clause_code');
    }

    /**
     * User who reviewed the document reference.
     */
    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    /**
     * Check if the document is approved/verified.
     */
    public function isApproved(): bool
    {
        return $this->status === DocumentReviewStatus::Approved;
    }

    /**
     * Check if the document needs revision.
     */
    public function needsRevision(): bool
    {
        return $this->status === DocumentReviewStatus::NeedsRevision;
    }

    /**
     * Check if the document is pending review.
     */
    public function isPending(): bool
    {
        return $this->status === DocumentReviewStatus::Pending;
    }

    /**
     * Format stored file size into a human-readable string.
     */
    public function formattedFileSize(): ?string
    {
        if ($this->file_size === null) {
            return null;
        }

        $bytes = (int) $this->file_size;

        if ($bytes < 1024) {
            return $bytes . ' B';
        }

        if ($bytes < 1048576) {
            return round($bytes / 1024, 1) . ' KB';
        }

        return round($bytes / 1048576, 2) . ' MB';
    }
}
