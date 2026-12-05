<?php

namespace App\Services;

use App\Contract\Repositories\DepartmentRepositoryContract;
use App\Contract\Repositories\IsoProjectDepartmentFolderRepositoryContract;
use App\Contract\Repositories\IsoProjectFolderRepositoryContract;
use App\Contract\Repositories\IsoStandardFolderRepositoryContract;
use App\Enums\FolderType;
use App\Models\IsoProject;
use Illuminate\Support\Facades\DB;

class GenerateRequiredProjectFoldersService
{
    /**
     * Create a new service instance with injected repository contracts.
     */
    public function __construct(
        protected IsoStandardFolderRepositoryContract $isoStandardFolderRepository,
        protected DepartmentRepositoryContract $departmentRepository,
        protected IsoProjectFolderRepositoryContract $isoProjectFolderRepository,
        protected IsoProjectDepartmentFolderRepositoryContract $isoProjectDepartmentFolderRepository,
    ) {
    }

    /**
     * Generate required standard folders and assign them to all active departments idempotently.
     *
     * @return array{
     *     folders_count: int,
     *     assignments_count: int,
     *     new_folders_count: int,
     *     new_assignments_count: int
     * }
     */
    public function generate(IsoProject $project): array
    {
        return DB::transaction(function () use ($project): array {
            // Retrieve all active departments belonging to the project's organization
            $departments = $this->departmentRepository->getByOrganization($project->organization_id, true);

            // Retrieve required folder templates defined for this ISO standard
            $requiredTemplates = $this->isoStandardFolderRepository->getRequiredByStandard($project->iso_standard_id);

            $totalFolders = 0;
            $totalAssignments = 0;
            $newFolders = 0;
            $newAssignments = 0;

            foreach ($requiredTemplates as $template) {
                // Instantiate or retrieve project folder snapshot
                $projectFolder = $this->isoProjectFolderRepository->firstOrCreate(
                    [
                        'iso_project_id' => $project->id,
                        'iso_standard_folder_id' => $template->id,
                    ],
                    [
                        'folder_name' => $template->folder_name,
                        'description' => $template->description,
                        'folder_type' => FolderType::Standard,
                        'sort_order' => $template->sort_order,
                    ]
                );

                $totalFolders++;
                if ($projectFolder->wasRecentlyCreated) {
                    $newFolders++;
                }

                // Assign this project folder to each active department
                foreach ($departments as $department) {
                    $assignment = $this->isoProjectDepartmentFolderRepository->firstOrCreate([
                        'iso_project_folder_id' => $projectFolder->id,
                        'department_id' => $department->id,
                    ]);

                    $totalAssignments++;
                    if ($assignment->wasRecentlyCreated) {
                        $newAssignments++;
                    }
                }
            }

            return [
                'folders_count' => $totalFolders,
                'assignments_count' => $totalAssignments,
                'new_folders_count' => $newFolders,
                'new_assignments_count' => $newAssignments,
            ];
        });
    }
}
