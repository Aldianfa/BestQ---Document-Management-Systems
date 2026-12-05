<?php

namespace App\Services;

use App\Contract\Repositories\DepartmentRepositoryContract;
use App\Contract\Repositories\IsoProjectDepartmentFolderRepositoryContract;
use App\Contract\Repositories\IsoProjectFolderRepositoryContract;
use App\Contract\Repositories\IsoProjectRepositoryContract;
use App\Enums\FolderType;
use App\Models\IsoProjectFolder;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class CreateCustomProjectFolderService
{
    /**
     * Create a new service instance.
     */
    public function __construct(
        protected IsoProjectRepositoryContract $isoProjectRepository,
        protected DepartmentRepositoryContract $departmentRepository,
        protected IsoProjectFolderRepositoryContract $isoProjectFolderRepository,
        protected IsoProjectDepartmentFolderRepositoryContract $isoProjectDepartmentFolderRepository,
    ) {
    }

    /**
     * Create a project-scoped custom folder and assign it to departments.
     *
     * @param list<int> $departmentIds
     *
     * @throws InvalidArgumentException
     */
    public function create(
        int $projectId,
        string $folderName,
        ?string $description,
        string $assignmentMode,
        array $departmentIds = []
    ): IsoProjectFolder {
        $project = $this->isoProjectRepository->find($projectId);
        if (! $project) {
            throw new InvalidArgumentException('Proyek ISO tidak ditemukan.');
        }

        $trimmedName = trim($folderName);
        if ($trimmedName === '') {
            throw new InvalidArgumentException('Nama folder kustom wajib diisi.');
        }

        // Determine department assignments
        $targetDepartmentIds = [];

        if ($assignmentMode === 'all') {
            $activeDepartments = $this->departmentRepository->getByOrganization($project->organization_id, true);
            $targetDepartmentIds = $activeDepartments->pluck('id')->all();
        } elseif ($assignmentMode === 'selected') {
            if (empty($departmentIds)) {
                throw new InvalidArgumentException('Pilih minimal satu departemen untuk penugasan folder kustom.');
            }

            $valid = $this->departmentRepository->validateDepartmentsBelongToOrganization($departmentIds, $project->organization_id);
            if (! $valid) {
                throw new InvalidArgumentException('Satu atau lebih departemen yang dipilih bukan milik organisasi proyek ini.');
            }

            $targetDepartmentIds = array_values(array_unique($departmentIds));
        } else {
            throw new InvalidArgumentException('Mode penugasan tidak valid. Pilih "all" atau "selected".');
        }

        if (empty($targetDepartmentIds)) {
            throw new InvalidArgumentException('Tidak ada departemen aktif yang dapat menerima penugasan folder ini.');
        }

        return DB::transaction(function () use ($project, $trimmedName, $description, $targetDepartmentIds): IsoProjectFolder {
            $projectFolder = $this->isoProjectFolderRepository->create([
                'iso_project_id' => $project->id,
                'iso_standard_folder_id' => null,
                'folder_name' => $trimmedName,
                'description' => $description !== null ? trim($description) : null,
                'folder_type' => FolderType::Custom,
                'sort_order' => 999,
            ]);

            $this->isoProjectDepartmentFolderRepository->bulkAssign($projectFolder->id, $targetDepartmentIds);

            return $projectFolder;
        });
    }
}
