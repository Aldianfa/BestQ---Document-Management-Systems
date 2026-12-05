<?php

namespace App\Http\Controllers;

use App\Models\IsoProject;
use App\Models\IsoProjectClauseAssessment;
use App\Models\IsoStandardClause;
use App\Services\ActivityLogService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;

class ProjectClauseAssessmentController extends Controller
{
    /**
     * Create a new controller instance.
     */
    public function __construct(
        protected ActivityLogService $activityLogService,
    ) {
    }

    /**
     * Update or reset manual compliance assessment for a project clause.
     */
    public function update(Request $request, IsoProject $project, IsoStandardClause $clause): RedirectResponse
    {
        $user = Auth::user();
        if (! $user || (! $user->isConsultantAdmin() && ! $user->isOrganizationAdmin())) {
            abort(403, 'Hanya Consultant Admin atau Admin Organisasi yang dapat menetapkan verifikasi akhir klausul.');
        }

        Gate::authorize('view', $project);

        if ($clause->iso_standard_id !== $project->iso_standard_id) {
            abort(404, 'Klausul tidak termasuk dalam standar ISO proyek ini.');
        }

        $validated = $request->validate([
            'override_status' => ['required', 'string', 'in:auto,fulfilled,partial'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ], [
            'override_status.required' => 'Mode verifikasi klausul wajib dipilih.',
            'override_status.in' => 'Mode verifikasi klausul tidak valid.',
        ]);

        $notes = isset($validated['notes']) && trim($validated['notes']) !== ''
            ? trim($validated['notes'])
            : null;

        if ($validated['override_status'] === 'auto') {
            IsoProjectClauseAssessment::query()
                ->where('iso_project_id', $project->id)
                ->where('iso_standard_clause_id', $clause->id)
                ->delete();

            $this->activityLogService->log(
                action: 'clause_assessment_reset',
                description: "{$user->name} mengembalikan status klausul {$clause->clause_code} pada proyek '{$project->project_name}' ke perhitungan otomatis.",
                loggable: $clause,
                userId: $user->id,
                organizationId: $project->organization_id,
                isoProjectId: $project->id,
                metadata: [
                    'clause_id' => $clause->id,
                    'clause_code' => $clause->clause_code,
                    'override_status' => null,
                ],
            );

            return back()->with('status', "Status klausul {$clause->clause_code} dikembalikan ke mode perhitungan otomatis.");
        }

        IsoProjectClauseAssessment::query()->updateOrCreate(
            [
                'iso_project_id' => $project->id,
                'iso_standard_clause_id' => $clause->id,
            ],
            [
                'override_status' => $validated['override_status'],
                'notes' => $notes,
                'assessed_by' => $user->id,
                'assessed_at' => now(),
            ]
        );

        $label = $validated['override_status'] === 'fulfilled' ? 'Terpenuhi (Manual)' : 'Sebagian Terpenuhi (Manual)';

        $this->activityLogService->log(
            action: 'clause_assessment_updated',
            description: "{$user->name} menetapkan status manual '{$label}' untuk klausul {$clause->clause_code} pada proyek '{$project->project_name}'.",
            loggable: $clause,
            userId: $user->id,
            organizationId: $project->organization_id,
            isoProjectId: $project->id,
            metadata: [
                'clause_id' => $clause->id,
                'clause_code' => $clause->clause_code,
                'override_status' => $validated['override_status'],
                'notes' => $notes,
            ],
        );

        return back()->with('status', "Verifikasi akhir klausul {$clause->clause_code} berhasil disimpan sebagai '{$label}'.");
    }
}
