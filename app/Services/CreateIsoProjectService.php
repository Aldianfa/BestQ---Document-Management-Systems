<?php

namespace App\Services;

use App\Contract\Repositories\IsoProjectRepositoryContract;
use App\Contract\Repositories\IsoStandardRepositoryContract;
use App\Contract\Repositories\OrganizationRepositoryContract;
use App\Enums\ProjectStatus;
use App\Enums\UserRole;
use App\Models\IsoProject;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class CreateIsoProjectService
{
    /**
     * Create a new service instance.
     */
    public function __construct(
        protected IsoProjectRepositoryContract $isoProjectRepository,
        protected OrganizationRepositoryContract $organizationRepository,
        protected IsoStandardRepositoryContract $isoStandardRepository,
        protected GenerateRequiredProjectFoldersService $folderGenerationService,
    ) {
    }

    /**
     * Create an ISO Project and automatically generate its required folders and department assignments.
     *
     * @param array{
     *     organization_id: int,
     *     iso_standard_id: int,
     *     project_name: string,
     *     status?: ProjectStatus|string,
     *     start_date?: string|null,
     *     end_date?: string|null,
     *     consultant_ids?: list<int|string>
     * } $data
     * @return array{
     *     project: IsoProject,
     *     generation: array{
     *         folders_count: int,
     *         assignments_count: int,
     *         new_folders_count: int,
     *         new_assignments_count: int
     *     }
     * }
     *
     * @throws InvalidArgumentException
     */
    public function create(array $data): array
    {
        $organization = $this->organizationRepository->find($data['organization_id']);
        if (! $organization || ! $organization->is_active) {
            throw new InvalidArgumentException('Organisasi yang dipilih tidak ditemukan atau tidak aktif.');
        }

        $standard = $this->isoStandardRepository->find($data['iso_standard_id']);
        if (! $standard || ! $standard->is_active) {
            throw new InvalidArgumentException('Standar ISO yang dipilih tidak ditemukan atau tidak aktif.');
        }

        return DB::transaction(function () use ($data): array {
            $project = $this->isoProjectRepository->create([
                'organization_id' => $data['organization_id'],
                'iso_standard_id' => $data['iso_standard_id'],
                'project_name' => trim($data['project_name']),
                'status' => $data['status'] ?? ProjectStatus::Active,
                'start_date' => $data['start_date'] ?? null,
                'end_date' => $data['end_date'] ?? null,
            ]);

            $generationReport = $this->folderGenerationService->generate($project);

            if (! empty($data['consultant_ids']) && is_array($data['consultant_ids'])) {
                $validConsultantIds = User::query()
                    ->whereIn('id', array_map('intval', $data['consultant_ids']))
                    ->whereIn('role', [UserRole::Consultant, UserRole::ConsultantAdmin])
                    ->pluck('id')
                    ->all();

                $project->consultants()->sync($validConsultantIds);
            }

            return [
                'project' => $project,
                'generation' => $generationReport,
            ];
        });
    }
}
