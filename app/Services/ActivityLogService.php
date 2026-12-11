<?php

namespace App\Services;

use App\Models\ActivityLog;
use App\Models\IsoProject;
use App\Models\IsoProjectFolderDocument;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Pagination\LengthAwarePaginator;

class ActivityLogService
{
    /**
     * Record a new activity log entry.
     *
     * @param array<string, mixed> $metadata
     */
    public function log(
        string $action,
        string $description,
        ?Model $loggable = null,
        ?int $userId = null,
        ?int $organizationId = null,
        ?int $isoProjectId = null,
        array $metadata = [],
    ): ActivityLog {
        return ActivityLog::create([
            'user_id' => $userId,
            'organization_id' => $organizationId,
            'iso_project_id' => $isoProjectId,
            'loggable_type' => $loggable ? get_class($loggable) : null,
            'loggable_id' => $loggable?->getKey(),
            'action' => $action,
            'description' => $description,
            'metadata' => ! empty($metadata) ? $metadata : null,
            'created_at' => now(),
        ]);
    }

    /**
     * Convenience method to log an action on a document reference.
     *
     * @param array<string, mixed> $metadata
     */
    public function logDocumentAction(
        string $action,
        IsoProjectFolderDocument $document,
        ?User $user,
        string $description,
        array $metadata = [],
    ): ActivityLog {
        $deptFolder = $document->departmentFolder;
        $projFolder = $deptFolder?->projectFolder;
        $project = $projFolder?->isoProject;
        $dept = $deptFolder?->department;
        $orgId = $project?->organization_id ?? $user?->organization_id;

        $enrichedMetadata = array_merge([
            'document_name' => $document->document_name,
            'folder_name' => $projFolder?->folder_name,
            'department_name' => $dept?->name,
            'project_name' => $project?->project_name,
        ], $metadata);

        return $this->log(
            action: $action,
            description: $description,
            loggable: $document,
            userId: $user?->id,
            organizationId: $orgId,
            isoProjectId: $project?->id,
            metadata: $enrichedMetadata,
        );
    }

    /**
     * Get query builder scoped by user permissions and optional filters.
     *
     * @param array{
     *     project_id?: int|null,
     *     organization_id?: int|null,
     *     action?: string|null,
     *     search?: string|null
     * } $filters
     */
    public function getLogsQuery(User $user, array $filters = []): Builder
    {
        $query = ActivityLog::query()
            ->with(['user', 'organization', 'isoProject'])
            ->latest('created_at');

        // Scoping: Consultant Admin sees all; Consultant sees assigned projects; client users see org/assigned projects
        if ($user->isConsultant()) {
            $assignedProjectIds = $user->assignedProjects()->pluck('iso_projects.id')->all();
            $query->whereIn('iso_project_id', $assignedProjectIds);
        } elseif (($user->isOrganizationAdmin() || $user->isDepartmentPic()) && $user->organization_id) {
            $query->where('organization_id', $user->organization_id);

            if ($user->hasRestrictedProjectScope()) {
                $assignedClientProjectIds = $user->assignedClientProjects()->pluck('iso_projects.id')->all();
                $query->whereIn('iso_project_id', $assignedClientProjectIds);
            }
        }

        if (! empty($filters['project_id'])) {
            $query->where('iso_project_id', $filters['project_id']);
        }

        if (! empty($filters['organization_id']) && $user->isConsultantAdmin()) {
            $query->where('organization_id', $filters['organization_id']);
        }

        if (! empty($filters['action'])) {
            $query->where('action', $filters['action']);
        }

        if (! empty($filters['search'])) {
            $search = '%' . trim((string) $filters['search']) . '%';
            $query->where(function (Builder $q) use ($search) {
                $q->where('description', 'like', $search)
                    ->orWhereHas('user', fn (Builder $uq) => $uq->where('name', 'like', $search));
            });
        }

        return $query;
    }

    /**
     * Paginate activity logs for a user.
     *
     * @param array<string, mixed> $filters
     */
    public function paginate(User $user, array $filters = [], int $perPage = 25): LengthAwarePaginator
    {
        return $this->getLogsQuery($user, $filters)->paginate($perPage);
    }
}
