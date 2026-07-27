<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Equipement;
use App\Models\Mouvement;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(): View
    {
        Gate::authorize('viewAny', Equipement::class);

        $stats = [
            'total' => Equipement::count(),
            'disponible' => Equipement::where('statut', 'disponible')->count(),
            'emprunte' => Equipement::where('statut', 'emprunte')->count(),
            'maintenance' => Equipement::where('statut', 'maintenance')->count(),
            'overdue' => Equipement::overdue()->count(),
            'total_value' => Equipement::sum('valeur'),
        ];

        $overdueEquipments = Equipement::overdue()->orderBy('expected_return_at')->limit(10)->get();
        $mouvements = Mouvement::with('equipement')->latest('occurred_at')->limit(8)->get();

        return view('dashboard', compact('stats', 'overdueEquipments', 'mouvements'));
    }
}
