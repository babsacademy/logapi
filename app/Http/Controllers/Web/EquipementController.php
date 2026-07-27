<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreEquipementRequest;
use App\Http\Requests\UpdateEquipementRequest;
use App\Http\Resources\EquipementResource;
use App\Models\Equipement;
use App\Models\SyncEvent;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class EquipementController extends Controller
{
    public function index(Request $request): View
    {
        Gate::authorize('viewAny', Equipement::class);

        $equipements = Equipement::query()
            ->when($request->filled('statut'), fn ($query) => $query->where('statut', $request->string('statut')))
            ->when($request->filled('categorie'), fn ($query) => $query->where('categorie', $request->string('categorie')))
            ->when($request->filled('localisation'), fn ($query) => $query->where('localisation', $request->string('localisation')))
            ->when($request->boolean('overdue'), fn ($query) => $query->overdue())
            ->when($request->filled('search'), function ($query) use ($request): void {
                $search = '%'.$request->string('search')->toString().'%';
                $query->where(fn ($query) => $query->where('nom', 'like', $search)->orWhere('serial', 'like', $search));
            })
            ->latest('updated_at')
            ->paginate(25)
            ->withQueryString();

        $categories = Equipement::query()->distinct()->orderBy('categorie')->pluck('categorie');
        $localisations = Equipement::query()->distinct()->orderBy('localisation')->pluck('localisation');

        return view('equipements.index', compact('equipements', 'categories', 'localisations'));
    }

    public function create(): View
    {
        Gate::authorize('create', Equipement::class);

        return view('equipements.create');
    }

    public function store(StoreEquipementRequest $request): RedirectResponse
    {
        Gate::authorize('create', Equipement::class);

        $equipement = Equipement::create([
            ...$request->validated(),
            'created_by' => $request->user()->id,
            'updated_by' => $request->user()->id,
        ]);
        $this->recordEvent($equipement, 'created');

        return redirect()->route('equipements.show', $equipement)->with('success', 'Équipement créé.');
    }

    public function show(Equipement $equipement): View
    {
        Gate::authorize('view', $equipement);
        $equipement->load(['mouvements' => fn ($query) => $query->latest('occurred_at'), 'creator', 'updater']);

        return view('equipements.show', compact('equipement'));
    }

    public function edit(Equipement $equipement): View
    {
        Gate::authorize('update', $equipement);

        return view('equipements.edit', compact('equipement'));
    }

    public function update(UpdateEquipementRequest $request, Equipement $equipement): RedirectResponse
    {
        Gate::authorize('update', $equipement);
        $equipement->update([...$request->validated(), 'updated_by' => $request->user()->id]);
        $this->recordEvent($equipement, 'updated');

        return redirect()->route('equipements.show', $equipement)->with('success', 'Équipement mis à jour.');
    }

    public function destroy(Equipement $equipement): RedirectResponse
    {
        Gate::authorize('delete', $equipement);
        $equipement->delete();
        $this->recordEvent($equipement, 'deleted');

        return redirect()->route('equipements.index')->with('success', 'Équipement archivé.');
    }

    private function recordEvent(Equipement $equipement, string $operation): void
    {
        SyncEvent::create([
            'model_type' => 'equipement',
            'model_uuid' => $equipement->uuid,
            'operation' => $operation,
            'payload' => EquipementResource::make($equipement)->resolve(),
        ]);
    }
}
