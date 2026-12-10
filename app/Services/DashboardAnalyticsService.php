<?php

namespace App\Services;

use App\Contract\Repositories\IsoProjectRepositoryContract;
use App\Enums\DocumentReviewStatus;
use App\Models\IsoProject;
use App\Models\IsoProjectDepartmentFolder;
use App\Models\IsoProjectFolderDocument;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Collection;

class DashboardAnalyticsService
{
    /**
     * Create a new service instance.
     */
    public function __construct(
        protected IsoProjectRepositoryContract $projectRepository,
    ) {
    }

    /**
     * Gather actionable task lists for a Department PIC (revisions needed & empty required folders).
     *
     * @return array{
     *     projects: Collection<int, IsoProject>,
     *     selectedProject: ?IsoProject,
     *     revisionDocuments: Collection<int, array<string, mixed>>,
     *     emptyRequiredFolders: Collection<int, IsoProjectDepartmentFolder>,
     *     emptyOtherFolders: Collection<int, IsoProjectDepartmentFolder>,
     *     pendingDocuments: Collection<int, array<string, mixed>>,
     *     approvedDocuments: Collection<int, array<string, mixed>>,
     *     summary: array{
     *         revision_count: int,
     *         empty_required_count: int,
     *         pending_count: int,
     *         approved_count: int,
     *         total_folders: int,
     *         filled_folders: int
     *     }
     * }
     */
    public function getPicTasksData(User $pic, ?int $projectId = null): array
    {
        if (! $pic->department_id) {
            throw new AuthorizationException('Akun Anda belum terhubung ke unit kerja mana pun.');
        }

        $projects = $this->projectRepository->allForDepartment($pic->department_id);
        $selectedProject = $projectId
            ? $projects->firstWhere('id', $projectId)
            : null;

        $query = IsoProjectDepartmentFolder::query()
            ->where('department_id', $pic->department_id)
            ->with([
                'projectFolder.isoProject.isoStandard',
                'projectFolder.isoProject.googleDriveConnection',
                'projectFolder.isoStandardFolder',
                'documents' => fn ($q) => $q->with('reviewer')->latest('updated_at'),
            ]);

        if ($selectedProject) {
            $query->whereHas('projectFolder', fn ($q) => $q->where('iso_project_id', $selectedProject->id));
        }

        $assignments = $query->get();

        $revisionDocuments = collect();
        $pendingDocuments = collect();
        $approvedDocuments = collect();
        $emptyRequiredFolders = collect();
        $emptyOtherFolders = collect();
        $filledFolders = 0;

        foreach ($assignments as $assignment) {
            $projFolder = $assignment->projectFolder;
            $project = $projFolder?->isoProject;
            $isRequired = $projFolder?->isStandard() && (bool) $projFolder?->isoStandardFolder?->is_required;

            if ($assignment->documents->isEmpty()) {
                if ($isRequired) {
                    $emptyRequiredFolders->push($assignment);
                } else {
                    $emptyOtherFolders->push($assignment);
                }
            } else {
                $filledFolders++;
            }

            foreach ($assignment->documents as $doc) {
                $item = [
                    'document' => $doc,
                    'assignment' => $assignment,
                    'folder_name' => $projFolder?->folder_name ?? '-',
                    'project_name' => $project?->project_name ?? '-',
                    'is_required' => $isRequired,
                ];

                if ($doc->status === DocumentReviewStatus::NeedsRevision) {
                    $revisionDocuments->push($item);
                } elseif ($doc->status === DocumentReviewStatus::Approved) {
                    $approvedDocuments->push($item);
                } else {
                    $pendingDocuments->push($item);
                }
            }
        }

        $revisionDocuments = $revisionDocuments
            ->sortByDesc(fn (array $item) => $item['document']->reviewed_at?->timestamp ?? 0)
            ->values();

        $emptyRequiredFolders = $emptyRequiredFolders
            ->sortBy(fn (IsoProjectDepartmentFolder $a) => ($a->projectFolder?->sort_order ?? 999) . '-' . ($a->projectFolder?->folder_name ?? ''))
            ->values();

        $emptyOtherFolders = $emptyOtherFolders
            ->sortBy(fn (IsoProjectDepartmentFolder $a) => $a->projectFolder?->folder_name ?? '')
            ->values();

        return [
            'projects' => $projects,
            'selectedProject' => $selectedProject,
            'revisionDocuments' => $revisionDocuments,
            'emptyRequiredFolders' => $emptyRequiredFolders,
            'emptyOtherFolders' => $emptyOtherFolders,
            'pendingDocuments' => $pendingDocuments->values(),
            'approvedDocuments' => $approvedDocuments->values(),
            'summary' => [
                'revision_count' => $revisionDocuments->count(),
                'empty_required_count' => $emptyRequiredFolders->count(),
                'pending_count' => $pendingDocuments->count(),
                'approved_count' => $approvedDocuments->count(),
                'total_folders' => $assignments->count(),
                'filled_folders' => $filledFolders,
            ],
        ];
    }

    /**
     * Gather department readiness metrics for a project (for Consultant Admin & Organization Admin).
     *
     * @return array{
     *     projects: Collection<int, IsoProject>,
     *     selectedProject: ?IsoProject,
     *     departmentRows: Collection<int, array<string, mixed>>,
     *     summary: array{
     *         total_departments: int,
     *         ready_departments: int,
     *         not_started_departments: int,
     *         average_completion_percent: int,
     *         total_pending_docs: int,
     *         total_revision_docs: int,
     *         total_approved_docs: int,
     *         total_docs: int
     *     }
     * }
     *
     * @throws AuthorizationException
     */
    public function getProjectReadinessData(User $user, ?int $projectId = null): array
    {
        if (! $user->isConsultantAdmin() && ! $user->isOrganizationAdmin()) {
            throw new AuthorizationException('Akses terbatas untuk Consultant Admin dan Organization Admin.');
        }

        $projects = $user->isConsultantAdmin()
            ? $this->projectRepository->allForConsultant()
            : ($user->organization_id ? $this->projectRepository->allForOrganization($user->organization_id) : collect());

        $targetProjectId = $projectId ?? $projects->first()?->id;
        $selectedProject = null;

        if ($targetProjectId) {
            $selectedProject = $this->projectRepository->findWithFoldersAndAssignments((int) $targetProjectId);

            if (! $selectedProject) {
                throw new AuthorizationException('Proyek ISO tidak ditemukan.');
            }

            if ($user->isOrganizationAdmin() && (int) $selectedProject->organization_id !== (int) $user->organization_id) {
                throw new AuthorizationException('Anda tidak memiliki izin melihat rekap proyek organisasi lain.');
            }
        }

        $departmentRows = collect();

        if ($selectedProject && $selectedProject->organization) {
            $departments = $selectedProject->organization->activeDepartments;

            foreach ($departments as $dept) {
                $totalFolders = 0;
                $filledFolders = 0;
                $requiredTotal = 0;
                $requiredFilled = 0;
                $requiredApprovedFolders = 0;
                $totalDocs = 0;
                $pendingDocs = 0;
                $revisionDocs = 0;
                $approvedDocs = 0;

                foreach ($selectedProject->folders as $folder) {
                    $assignment = $folder->departmentFolders->firstWhere('department_id', $dept->id);
                    if (! $assignment) {
                        continue;
                    }

                    $totalFolders++;
                    $isRequired = $folder->isStandard() && (bool) $folder->isoStandardFolder?->is_required;
                    if ($isRequired) {
                        $requiredTotal++;
                    }

                    $docs = $assignment->documents;
                    $docCount = $docs->count();
                    $totalDocs += $docCount;

                    $folderPending = $docs->where('status', DocumentReviewStatus::Pending)->count();
                    $folderRevision = $docs->where('status', DocumentReviewStatus::NeedsRevision)->count();
                    $folderApproved = $docs->where('status', DocumentReviewStatus::Approved)->count();

                    $pendingDocs += $folderPending;
                    $revisionDocs += $folderRevision;
                    $approvedDocs += $folderApproved;

                    if ($docCount > 0) {
                        $filledFolders++;
                        if ($isRequired) {
                            $requiredFilled++;
                        }
                    }

                    if ($isRequired && $folderApproved > 0) {
                        $requiredApprovedFolders++;
                    }
                }

                $basisTotal = $requiredTotal > 0 ? $requiredTotal : $totalFolders;
                $basisFilled = $requiredTotal > 0 ? $requiredFilled : $filledFolders;
                $completionPercent = $basisTotal > 0 ? (int) round(($basisFilled / $basisTotal) * 100) : 0;

                if ($totalDocs === 0) {
                    $readinessStatus = 'not_started';
                    $readinessLabel = 'Belum Mulai';
                } elseif ($revisionDocs > 0) {
                    $readinessStatus = 'needs_revision';
                    $readinessLabel = 'Ada Revisi';
                } elseif (($requiredTotal > 0 && $requiredApprovedFolders === $requiredTotal && $pendingDocs === 0)
                    || ($requiredTotal === 0 && $totalFolders > 0 && $filledFolders === $totalFolders && $pendingDocs === 0 && $approvedDocs > 0)) {
                    $readinessStatus = 'ready';
                    $readinessLabel = 'Siap Audit';
                } else {
                    $readinessStatus = 'in_progress';
                    $readinessLabel = 'Dalam Proses';
                }

                $departmentRows->push([
                    'department' => $dept,
                    'total_folders' => $totalFolders,
                    'filled_folders' => $filledFolders,
                    'required_total' => $requiredTotal,
                    'required_filled' => $requiredFilled,
                    'required_approved_folders' => $requiredApprovedFolders,
                    'total_docs' => $totalDocs,
                    'pending_docs' => $pendingDocs,
                    'revision_docs' => $revisionDocs,
                    'approved_docs' => $approvedDocs,
                    'completion_percent' => $completionPercent,
                    'readiness_status' => $readinessStatus,
                    'readiness_label' => $readinessLabel,
                ]);
            }

            // Sort lagging units first (lowest completion, then most revisions, then alphabetical)
            $departmentRows = $departmentRows
                ->sortBy([
                    ['completion_percent', 'asc'],
                    ['revision_docs', 'desc'],
                    fn (array $a, array $b) => strcmp($a['department']->name, $b['department']->name),
                ])
                ->values();
        }

        $totalDepts = $departmentRows->count();
        $avgCompletion = $totalDepts > 0
            ? (int) round($departmentRows->avg('completion_percent'))
            : 0;

        return [
            'projects' => $projects,
            'selectedProject' => $selectedProject,
            'departmentRows' => $departmentRows,
            'summary' => [
                'total_departments' => $totalDepts,
                'ready_departments' => $departmentRows->where('readiness_status', 'ready')->count(),
                'not_started_departments' => $departmentRows->where('readiness_status', 'not_started')->count(),
                'average_completion_percent' => $avgCompletion,
                'total_pending_docs' => (int) $departmentRows->sum('pending_docs'),
                'total_revision_docs' => (int) $departmentRows->sum('revision_docs'),
                'total_approved_docs' => (int) $departmentRows->sum('approved_docs'),
                'total_docs' => (int) $departmentRows->sum('total_docs'),
            ],
        ];
    }

    /**
     * Gather prioritized review queue and action items for Consultant Admin or Organization Admin.
     *
     * @return array{
     *     projects: Collection<int, IsoProject>,
     *     selectedProject: ?IsoProject,
     *     pendingDocuments: Collection<int, array<string, mixed>>,
     *     disconnectedProjects: Collection<int, IsoProject>,
     *     revisionWaitingCount: int,
     *     summary: array{
     *         pending_count: int,
     *         resubmitted_count: int,
     *         new_submission_count: int,
     *         disconnected_projects_count: int,
     *         revision_waiting_count: int
     *     }
     * }
     *
     * @throws AuthorizationException
     */
    public function getAdminTasksData(User $admin, ?int $projectId = null): array
    {
        if (! $admin->isConsultantAdmin() && ! $admin->isOrganizationAdmin()) {
            throw new AuthorizationException('Akses terbatas untuk Consultant Admin dan Organization Admin.');
        }

        $projects = $admin->isConsultantAdmin()
            ? $this->projectRepository->allForConsultant()
            : ($admin->organization_id ? $this->projectRepository->allForOrganization($admin->organization_id) : collect());

        $selectedProject = null;
        if ($projectId !== null) {
            $selectedProject = $projects->firstWhere('id', $projectId);
            if (! $selectedProject) {
                throw new AuthorizationException('Anda tidak memiliki izin mengakses proyek ini.');
            }
        }

        $scopedProjectIds = $selectedProject
            ? [$selectedProject->id]
            : $projects->pluck('id')->all();

        $pendingDocuments = collect();
        $revisionWaitingCount = 0;

        if (! empty($scopedProjectIds)) {
            $docs = IsoProjectFolderDocument::query()
                ->where('status', DocumentReviewStatus::Pending)
                ->whereHas('departmentFolder.projectFolder', fn ($q) => $q->whereIn('iso_project_id', $scopedProjectIds))
                ->with([
                    'creator',
                    'clauses',
                    'departmentFolder.department',
                    'departmentFolder.projectFolder.isoStandardFolder.clauses',
                    'departmentFolder.projectFolder.isoProject.organization',
                    'departmentFolder.projectFolder.isoProject.isoStandard.clauses',
                ])
                ->get();

            $pendingDocuments = $docs->map(function (IsoProjectFolderDocument $doc): array {
                $assignment = $doc->departmentFolder;
                $projFolder = $assignment?->projectFolder;
                $project = $projFolder?->isoProject;
                $dept = $assignment?->department;
                $standardClauses = $project?->isoStandard?->clauses
                    ?->map(fn ($clause) => [
                        'id' => $clause->id,
                        'clause_code' => $clause->clause_code,
                        'title' => $clause->title,
                    ])
                    ->values()
                    ->all() ?? [];

                return [
                    'document' => $doc,
                    'is_resubmitted' => $doc->resubmitted_at !== null,
                    'folder_name' => $projFolder?->folder_name ?? '-',
                    'department_id' => $dept?->id,
                    'department_name' => $dept?->name ?? '-',
                    'department_code' => $dept?->code ?? '-',
                    'project_id' => $project?->id,
                    'project_name' => $project?->project_name ?? '-',
                    'organization_code' => $project?->organization?->code ?? '-',
                    'clause_ids' => $doc->clauses->pluck('id')->values()->all(),
                    'default_clause_ids' => $projFolder?->isoStandardFolder?->clauses?->pluck('id')->values()->all() ?? [],
                    'standard_clauses' => $standardClauses,
                ];
            })
                ->sortBy([
                    fn (array $a, array $b) => ($b['is_resubmitted'] <=> $a['is_resubmitted']),
                    fn (array $a, array $b) => ($a['document']->created_at?->timestamp ?? 0) <=> ($b['document']->created_at?->timestamp ?? 0),
                ])
                ->values();

            $revisionWaitingCount = IsoProjectFolderDocument::query()
                ->where('status', DocumentReviewStatus::NeedsRevision)
                ->whereHas('departmentFolder.projectFolder', fn ($q) => $q->whereIn('iso_project_id', $scopedProjectIds))
                ->count();
        }

        $scopedProjects = $selectedProject ? collect([$selectedProject]) : $projects;
        $disconnectedProjects = $scopedProjects
            ->filter(fn (IsoProject $p) => ! $p->hasGoogleDriveConnected())
            ->values();

        $resubmittedCount = $pendingDocuments->where('is_resubmitted', true)->count();

        return [
            'projects' => $projects,
            'selectedProject' => $selectedProject,
            'pendingDocuments' => $pendingDocuments,
            'disconnectedProjects' => $disconnectedProjects,
            'revisionWaitingCount' => $revisionWaitingCount,
            'summary' => [
                'pending_count' => $pendingDocuments->count(),
                'resubmitted_count' => $resubmittedCount,
                'new_submission_count' => $pendingDocuments->count() - $resubmittedCount,
                'disconnected_projects_count' => $disconnectedProjects->count(),
                'revision_waiting_count' => $revisionWaitingCount,
            ],
        ];
    }
}
