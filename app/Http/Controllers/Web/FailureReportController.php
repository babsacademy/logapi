<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreFailureReportRequest;
use App\Models\Equipement;
use App\Models\Mouvement;
use App\Services\EquipmentWorkflow;
use App\Services\FailurePhotoService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;
use Throwable;

class FailureReportController extends Controller
{
    public function __construct(
        private readonly EquipmentWorkflow $workflow,
        private readonly FailurePhotoService $photos,
    ) {}

    public function create(Request $request): View
    {
        Gate::authorize('report', new Equipement);

        $equipements = Equipement::query()
            ->where('statut', '!=', 'reforme')
            ->orderBy('nom')
            ->get(['id', 'uuid', 'nom', 'serial', 'statut', 'current_holder']);
        $selectedUuid = $request->string('equipement')->toString();
        $issueTypes = Mouvement::ISSUE_TYPES;
        $urgencies = Mouvement::URGENCIES;

        return view('failures.create', compact('equipements', 'selectedUuid', 'issueTypes', 'urgencies'));
    }

    public function store(StoreFailureReportRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $equipement = Equipement::where('uuid', $data['equipment_uuid'])->firstOrFail();
        Gate::authorize('report', $equipement);

        $photoPath = $this->photos->store($request->file('photo'), $equipement);
        unset($data['photo']);
        $data['photo_path'] = $photoPath;

        try {
            $this->workflow->signaler($equipement, $data, $request->user()->id);
        } catch (Throwable $exception) {
            $this->photos->delete($photoPath);

            throw $exception;
        }

        return redirect()->route('equipements.show', $equipement)
            ->with('success', 'Panne signalée. L’équipement est maintenant indisponible.');
    }
}
