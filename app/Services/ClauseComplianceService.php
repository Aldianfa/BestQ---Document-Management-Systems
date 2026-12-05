<?php

namespace App\Services;

use App\Enums\DocumentReviewStatus;
use App\Models\IsoProject;
use App\Models\IsoProjectClauseAssessment;
use App\Models\IsoProjectFolderDocument;
use App\Models\IsoStandardClause;

class ClauseComplianceService
{
    /**
     * Build the full Clause Compliance Matrix for an ISO project.
     *
     * Evaluation follows Cara 2:
     * - Source of truth is strictly documents mapped via iso_document_clauses.
     * - Automatic status compares approved documents against clause.min_documents.
     * - Consultant/Organization Admin can apply a per-project manual override
     *   ('fulfilled' or 'partial') with audit notes, or reset back to auto (null).
     *
     * @return array{
     *     summary: array{
     *         total_clauses: int,
     *         mandatory_clauses: int,
     *         fulfilled_mandatory_clauses: int,
     *         fulfilled_count: int,
     *         partial_count: int,
     *         in_review_count: int,
     *         needs_revision_count: int,
     *         gap_count: int,
     *         compliance_percent: int
     *     },
     *     rows: list<array<string, mixed>>
     * }
     */
    public function buildForProject(IsoProject $project): array
    {
        $project->loadMissing([
            'isoStandard.clauses',
            'clauseAssessments.assessor',
            'folders.departmentFolders.department',
            'folders.departmentFolders.documents.clauses',
            'folders.departmentFolders.documents.reviewer',
            'folders.departmentFolders.documents.creator',
        ]);

        $clauses = $project->isoStandard?->clauses ?? collect();
        $assessmentsByClause = $project->clauseAssessments->keyBy('iso_standard_clause_id');

        /** @var array<int, list<array<string, mixed>>> $docsByClause */
        $docsByClause = [];

        foreach ($project->folders as $folder) {
            foreach ($folder->departmentFolders as $assignment) {
                $dept = $assignment->department;

                foreach ($assignment->documents as $doc) {
                    /** @var IsoProjectFolderDocument $doc */
                    foreach ($doc->clauses as $clause) {
                        $docsByClause[$clause->id][] = [
                            'document' => $doc,
                            'department_id' => $dept?->id,
                            'department_name' => $dept?->name ?? 'Unit',
                            'department_code' => $dept?->code ?? '-',
                            'folder_name' => $folder->folder_name,
                            'assignment_id' => $assignment->id,
                        ];
                    }
                }
            }
        }

        $rows = [];
        $mandatoryTotal = 0;
        $fulfilledMandatory = 0;
        $fulfilledCount = 0;
        $partialCount = 0;
        $inReviewCount = 0;
        $needsRevisionCount = 0;
        $gapCount = 0;

        foreach ($clauses as $clause) {
            /** @var IsoStandardClause $clause */
            $evidenceItems = $docsByClause[$clause->id] ?? [];
            $approvedCount = 0;
            $pendingCount = 0;
            $revisionCount = 0;
            $unitNames = [];

            foreach ($evidenceItems as $item) {
                /** @var IsoProjectFolderDocument $doc */
                $doc = $item['document'];
                if ($doc->status === DocumentReviewStatus::Approved) {
                    $approvedCount++;
                } elseif ($doc->status === DocumentReviewStatus::NeedsRevision) {
                    $revisionCount++;
                } else {
                    $pendingCount++;
                }

                if ($item['department_name'] !== '') {
                    $unitNames[$item['department_name']] = true;
                }
            }

            $minDocuments = max(1, (int) $clause->min_documents);
            $autoStatus = $this->resolveAutomaticStatus(
                approvedCount: $approvedCount,
                pendingCount: $pendingCount,
                revisionCount: $revisionCount,
                minDocuments: $minDocuments,
            );

            /** @var IsoProjectClauseAssessment|null $assessment */
            $assessment = $assessmentsByClause->get($clause->id);
            $overrideStatus = $assessment?->override_status;
            $isManualOverride = in_array($overrideStatus, ['fulfilled', 'partial'], true);
            $finalStatus = $isManualOverride ? (string) $overrideStatus : $autoStatus;

            if ($clause->is_mandatory) {
                $mandatoryTotal++;
                if ($finalStatus === 'fulfilled') {
                    $fulfilledMandatory++;
                }
            }

            match ($finalStatus) {
                'fulfilled' => $fulfilledCount++,
                'partial' => $partialCount++,
                'in_review' => $inReviewCount++,
                'needs_revision' => $needsRevisionCount++,
                default => $gapCount++,
            };

            $rows[] = [
                'clause' => $clause,
                'min_documents' => $minDocuments,
                'total_documents' => count($evidenceItems),
                'approved_count' => $approvedCount,
                'pending_count' => $pendingCount,
                'revision_count' => $revisionCount,
                'contributing_units' => array_keys($unitNames),
                'contributing_units_count' => count($unitNames),
                'auto_status' => $autoStatus,
                'status' => $finalStatus,
                'status_label' => $this->statusLabel($finalStatus),
                'is_manual_override' => $isManualOverride,
                'override_status' => $overrideStatus,
                'assessment_notes' => $assessment?->notes,
                'assessed_by_name' => $assessment?->assessor?->name,
                'assessed_at' => $assessment?->assessed_at,
                'documents' => $evidenceItems,
            ];
        }

        $compliancePercent = $mandatoryTotal > 0
            ? (int) round(($fulfilledMandatory / $mandatoryTotal) * 100)
            : 0;

        return [
            'summary' => [
                'total_clauses' => $clauses->count(),
                'mandatory_clauses' => $mandatoryTotal,
                'fulfilled_mandatory_clauses' => $fulfilledMandatory,
                'fulfilled_count' => $fulfilledCount,
                'partial_count' => $partialCount,
                'in_review_count' => $inReviewCount,
                'needs_revision_count' => $needsRevisionCount,
                'gap_count' => $gapCount,
                'compliance_percent' => $compliancePercent,
            ],
            'rows' => $rows,
        ];
    }

    /**
     * Resolve automatic compliance status from document review counts and target minimum.
     */
    public function resolveAutomaticStatus(
        int $approvedCount,
        int $pendingCount,
        int $revisionCount,
        int $minDocuments,
    ): string {
        if ($approvedCount >= $minDocuments) {
            return 'fulfilled';
        }

        if ($approvedCount > 0) {
            return 'partial';
        }

        if ($pendingCount > 0) {
            return 'in_review';
        }

        if ($revisionCount > 0) {
            return 'needs_revision';
        }

        return 'gap';
    }

    /**
     * Human-readable Indonesian label for a clause compliance status.
     */
    public function statusLabel(string $status): string
    {
        return match ($status) {
            'fulfilled' => 'Terpenuhi',
            'partial' => 'Sebagian Terpenuhi',
            'in_review' => 'Dalam Review',
            'needs_revision' => 'Perlu Revisi',
            default => 'Belum Ada Bukti',
        };
    }
}
