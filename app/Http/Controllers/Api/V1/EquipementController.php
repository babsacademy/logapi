<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreEquipementRequest;
use App\Http\Requests\UpdateEquipementRequest;
use App\Http\Resources\EquipementResource;
use App\Models\Equipement;
use App\Models\SyncEvent;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;

class EquipementController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        Gate::authorize('viewAny', Equipement::class);
        $query = Equipement::query();

        $query->when($request->filled('statut'), fn ($query) => $query->where('statut', $request->string('statut')));
        $query->when($request->filled('categorie'), fn ($query) => $query->where('categorie', $request->string('categorie')));
        $query->when($request->filled('updated_since'), fn ($query) => $query->where('updated_at', '>=', $request->date('updated_since')));
        $query->when($request->boolean('overdue'), fn ($query) => $query->overdue());
        $query->when($request->filled('search'), function ($query) use ($request) {
            $search = '%'.$request->string('search')->toString().'%';
            $query->where(fn ($query) => $query
                ->where('nom', 'like', $search)
                ->orWhere('serial', 'like', $search)
                ->orWhere('localisation', 'like', $search));
        });

        return EquipementResource::collection($query->latest('updated_at')->paginate(min($request->integer('per_page', 50), 100)));
    }

    public function store(StoreEquipementRequest $request)
    {
        Gate::authorize('create', Equipement::class);
        $equipement = Equipement::create([
            ...$request->validated(),
            'created_by' => $request->user()->id,
            'updated_by' => $request->user()->id,
        ]);

        $this->recordSyncEvent($equipement, 'created');

        return EquipementResource::make($equipement)->response()->setStatusCode(201);
    }

    public function show(Equipement $equipement)
    {
        Gate::authorize('view', $equipement);
        return EquipementResource::make($equipement);
    }

    public function update(UpdateEquipementRequest $request, Equipement $equipement)
    {
        Gate::authorize('update', $equipement);
        $equipement->fill($request->validated());
        $equipement->updated_by = $request->user()->id;
        $equipement->save();

        $this->recordSyncEvent($equipement, 'updated');

        return EquipementResource::make($equipement);
    }

    public function destroy(Request $request, Equipement $equipement): Response
    {
        Gate::authorize('delete', $equipement);

        $equipement->delete();
        $this->recordSyncEvent($equipement, 'deleted');

        return response()->noContent();
    }

    private function recordSyncEvent(Equipement $equipement, string $operation): void
    {
        SyncEvent::create([
            'model_type' => 'equipement',
            'model_uuid' => $equipement->uuid,
            'operation' => $operation,
            'payload' => EquipementResource::make($equipement)->resolve(),
        ]);
    }
}
