<?php

namespace App\Services;

use App\Contract\Repositories\DepartmentRepositoryContract;
use App\Contract\Repositories\IsoProjectDepartmentFolderRepositoryContract;
use App\Contract\Repositories\IsoProjectFolderRepositoryContract;
use App\Contract\Repositories\IsoProjectRepositoryContract;
use App\Contract\Repositories\IsoStandardFolderRepositoryContract;
use App\Enums\FolderType;
use App\Models\IsoProjectFolder;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class AddOptionalStandardFolderService
{
    /**
     * Create a new service instance.
     */
    public function __construct(
        protected IsoProjectRepositoryContract $isoProjectRepository,
        protected IsoStandardFolderRepositoryContract $isoStandardFolderRepository,
        protected DepartmentRepositoryContract $departmentRepository,
        protected IsoProjectFolderRepositoryContract $isoProjectFolderRepository,
        protected IsoProjectDepartmentFolderRepositoryContract $isoProjectDepartmentFolderRepository,
    ) {
    }

    /**
     * Add an optional standard folder to a project and assign it to departments.
     *
     * @param list<int> $departmentIds
     *
     * @throws InvalidArgumentException
     */
    public function add(
        int $projectId,
        int $isoStandardFolderId,
        string $assignmentMode,
        array $departmentIds = []
    ): IsoProjectFolder {
        $project = $this->isoProjectRepository->find($projectId);
        if (! $project) {
            throw new InvalidArgumentException('Proyek ISO tidak ditemukan.');
        }

        $template = $this->isoStandardFolderRepository->find($isoStandardFolderId);
        if (! $template) {
            throw new InvalidArgumentException('Template folder standar tidak ditemukan.');
        }

        if ($template->iso_standard_id !== $project->iso_standard_id) {
            throw new InvalidArgumentException('Template folder ini tidak termasuk dalam standar ISO proyek ini.');
        }

        if ($template->is_required) {
            throw new InvalidArgumentException('Folder standar wajib sudah di-generate secara otomatis.');
        }

        if ($this->isoProjectFolderRepository->existsForTemplate($projectId, $isoStandardFolderId)) {
            throw new InvalidArgumentException('Folder standar ini sudah pernah ditambahkan ke proyek ini.');
        }

        // Determine department assignments
        $targetDepartmentIds = [];

        if ($assignmentMode === 'all') {
            $activeDepartments = $this->departmentRepository->getByOrganization($project->organization_id, true);
            $targetDepartmentIds = $activeDepartments->pluck('id')->all();
        } elseif ($assignmentMode === 'selected') {
            if (empty($departmentIds)) {
                throw new InvalidArgumentException('Pilih minimal satu departemen untuk penugasan folder.');
            }

            $valid = $this->departmentRepository->validateDepartmentsBelongToOrganization($departmentIds, $project->organization_id);
            if (! $valid) {
                throw new InvalidArgumentException('Satu atau lebih departemen yang dipilih tidak valid atau bukan milik organisasi proyek ini.');
            }

            $targetDepartmentIds = array_values(array_unique($departmentIds));
        } else {
            throw new InvalidArgumentException('Mode penugasan tidak valid. Pilih "all" atau "selected".');
        }

        if (empty($targetDepartmentIds)) {
            throw new InvalidArgumentException('Tidak ada departemen aktif yang dapat menerima penugasan folder ini.');
        }

        return DB::transaction(function () use ($project, $template, $targetDepartmentIds): IsoProjectFolder {
            $projectFolder = $this->isoProjectFolderRepository->create([
                'iso_project_id' => $project->id,
                'iso_standard_folder_id' => $template->id,
                'folder_name' => $template->folder_name,
                'description' => $template->description,
                'folder_type' => FolderType::Standard,
                'sort_order' => $template->sort_order,
            ]);

            $this->isoProjectDepartmentFolderRepository->bulkAssign($projectFolder->id, $targetDepartmentIds);

            return $projectFolder;
        });
    }
}
