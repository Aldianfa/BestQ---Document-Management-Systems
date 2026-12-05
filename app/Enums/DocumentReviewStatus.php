<?php

namespace App\Enums;

enum DocumentReviewStatus: string
{
    case Pending = 'pending';
    case InReview = 'in_review';
    case Approved = 'approved';
    case NeedsRevision = 'needs_revision';

    /**
     * Get the human-readable label for the review status.
     */
    public function label(): string
    {
        return match ($this) {
            self::Pending => 'Menunggu Review',
            self::InReview => 'Sedang Ditinjau',
            self::Approved => 'Terverifikasi',
            self::NeedsRevision => 'Perlu Revisi',
        };
    }

    /**
     * Get badge color styling classes for the status.
     */
    public function badgeClass(): string
    {
        return match ($this) {
            self::Pending => 'bg-blue-50 text-blue-700 border-blue-200/60',
            self::InReview => 'bg-indigo-50 text-indigo-700 border-indigo-200/60',
            self::Approved => 'bg-emerald-50 text-emerald-700 border-emerald-200/60',
            self::NeedsRevision => 'bg-amber-50 text-amber-800 border-amber-200/70',
        };
    }
}
