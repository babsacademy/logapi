<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\MouvementResource;
use App\Models\Equipement;
use App\Models\Mouvement;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class MovementController extends Controller
{
    public function index(Request $request)
    {
        Gate::authorize('viewAny', Mouvement::class);
        $query = Mouvement::query()->with('equipement');

        $query->when($request->filled('action'), fn ($query) => $query->where('action', $request->string('action')));
        $query->when($request->filled('since'), fn ($query) => $query->where('occurred_at', '>=', $request->date('since')));

        return MouvementResource::collection($query->latest('occurred_at')->paginate($request->integer('per_page', 50)));
    }

    public function forEquipment(Equipement $equipement)
    {
        Gate::authorize('view', $equipement);
        return MouvementResource::collection($equipement->mouvements()->with('equipement')->latest('occurred_at')->paginate(50));
    }
}
