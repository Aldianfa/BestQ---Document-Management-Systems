<?php

namespace App\Providers;

use App\Contract\Repositories\DepartmentRepositoryContract;
use App\Contract\Repositories\IsoProjectDepartmentFolderRepositoryContract;
use App\Contract\Repositories\IsoProjectFolderDocumentRepositoryContract;
use App\Contract\Repositories\IsoProjectFolderRepositoryContract;
use App\Contract\Repositories\IsoProjectRepositoryContract;
use App\Contract\Repositories\IsoStandardFolderRepositoryContract;
use App\Contract\Repositories\IsoStandardRepositoryContract;
use App\Contract\Repositories\OrganizationRepositoryContract;
use App\Contract\Repositories\UserRepositoryContract;
use App\Contract\Services\GoogleDriveServiceContract;
use App\Repositories\DepartmentRepository;
use App\Repositories\IsoProjectDepartmentFolderRepository;
use App\Repositories\IsoProjectFolderDocumentRepository;
use App\Repositories\IsoProjectFolderRepository;
use App\Repositories\IsoProjectRepository;
use App\Repositories\IsoStandardFolderRepository;
use App\Repositories\IsoStandardRepository;
use App\Repositories\OrganizationRepository;
use App\Repositories\UserRepository;
use App\Services\GoogleDriveService;
use Illuminate\Support\ServiceProvider;

class RepositoryServiceProvider extends ServiceProvider
{
    /**
     * All of the container bindings that should be registered.
     *
     * @var array<class-string, class-string>
     */
    public array $bindings = [
        OrganizationRepositoryContract::class => OrganizationRepository::class,
        DepartmentRepositoryContract::class => DepartmentRepository::class,
        IsoStandardRepositoryContract::class => IsoStandardRepository::class,
        IsoStandardFolderRepositoryContract::class => IsoStandardFolderRepository::class,
        IsoProjectRepositoryContract::class => IsoProjectRepository::class,
        IsoProjectFolderRepositoryContract::class => IsoProjectFolderRepository::class,
        IsoProjectDepartmentFolderRepositoryContract::class => IsoProjectDepartmentFolderRepository::class,
        IsoProjectFolderDocumentRepositoryContract::class => IsoProjectFolderDocumentRepository::class,
        UserRepositoryContract::class => UserRepository::class,
        GoogleDriveServiceContract::class => GoogleDriveService::class,
    ];

    /**
     * Register any application services.
     */
    public function register(): void
    {
        // Bindings are registered automatically from $bindings
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        //
    }
}
