<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreMouvementRequest;
use App\Models\Equipement;
use App\Models\Mouvement;
use App\Services\EquipmentWorkflow;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class MouvementController extends Controller
{
    public function __construct(private readonly EquipmentWorkflow $workflow) {}

    public function index(Request $request): View
    {
        Gate::authorize('viewAny', Mouvement::class);

        $mouvements = Mouvement::query()
            ->with('equipement')
            ->when($request->filled('action'), fn ($query) => $query->where('action', $request->string('action')))
            ->latest('occurred_at')
            ->paginate(30)
            ->withQueryString();

        return view('mouvements.index', compact('mouvements'));
    }

    public function create(Request $request): View
    {
        Gate::authorize('create', Mouvement::class);
        $equipements = Equipement::orderBy('nom')->get(['id', 'uuid', 'nom', 'serial', 'statut']);
        $selectedUuid = $request->string('equipement')->toString();
        $equipementForAuthorization = new Equipement;
        $abilities = $this->actionAbilities();
        $actions = array_values(array_filter(
            Mouvement::ACTIONS,
            fn (string $action): bool => $action !== 'signalement'
                && $request->user()->can($abilities[$action], $equipementForAuthorization),
        ));
        $requestedAction = $request->string('action')->toString();
        $selectedAction = in_array($requestedAction, $actions, true) ? $requestedAction : ($actions[0] ?? null);

        return view('mouvements.create', compact('equipements', 'selectedUuid', 'actions', 'selectedAction'));
    }

    public function store(StoreMouvementRequest $request): RedirectResponse
    {
        Gate::authorize('create', Mouvement::class);
        $data = $request->validated();
        $equipement = Equipement::where('uuid', $data['equipment_uuid'])->firstOrFail();
        Gate::authorize($this->actionAbilities()[$data['action']], $equipement);

        match ($data['action']) {
            'emprunt' => $this->workflow->emprunter($equipement, $data, $request->user()->id),
            'retour' => $this->workflow->retourner($equipement, $data, $request->user()->id),
            'signalement' => $this->workflow->signaler($equipement, $data, $request->user()->id),
            'maintenance' => $this->workflow->maintenance($equipement, $data, $request->user()->id),
            'remise_service' => $this->workflow->remettreEnService($equipement, $data, $request->user()->id),
            'reforme' => $this->workflow->reformer($equipement, $data, $request->user()->id),
        };

        return redirect()->route('equipements.show', $equipement)->with('success', 'Mouvement enregistré.');
    }

    /** @return array<string, string> */
    private function actionAbilities(): array
    {
        return [
            'emprunt' => 'borrow',
            'retour' => 'returnEquipment',
            'signalement' => 'report',
            'maintenance' => 'maintain',
            'remise_service' => 'maintain',
            'reforme' => 'maintain',
        ];
    }
}
