<?php

namespace App\Http\Controllers;

use App\Contract\Repositories\IsoProjectRepositoryContract;
use App\Contract\Repositories\OrganizationRepositoryContract;
use App\Services\ActivityLogService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class ActivityLogController extends Controller
{
    /**
     * Create a new controller instance.
     */
    public function __construct(
        protected ActivityLogService $activityLogService,
        protected IsoProjectRepositoryContract $projectRepository,
        protected OrganizationRepositoryContract $organizationRepository,
    ) {
    }

    /**
     * Display a paginated listing of system activity logs.
     */
    public function index(Request $request): View
    {
        $user = Auth::user();

        // Only Consultant Admin and Organization Admin can view audit logs
        if (! $user->isConsultantAdmin() && ! $user->isOrganizationAdmin()) {
            abort(403, 'Akses terbatas untuk Consultant Admin dan Organization Admin.');
        }

        $filters = [
            'project_id' => $request->filled('project_id') ? (int) $request->input('project_id') : null,
            'organization_id' => $request->filled('organization_id') ? (int) $request->input('organization_id') : null,
            'action' => $request->filled('action') ? $request->input('action') : null,
            'search' => $request->filled('search') ? $request->input('search') : null,
        ];

        $logs = $this->activityLogService->paginate($user, $filters, 20);

        $projects = $user->isConsultantAdmin()
            ? $this->projectRepository->allForConsultant()
            : $this->projectRepository->allForOrganization($user->organization_id);

        $organizations = $user->isConsultantAdmin()
            ? $this->organizationRepository->all(true)
            : collect();

        return view('activity-logs.index', compact('logs', 'projects', 'organizations', 'filters'));
    }
}
