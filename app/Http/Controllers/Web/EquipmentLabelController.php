<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Http\Requests\PrintEquipmentLabelsRequest;
use App\Models\Equipement;
use App\Services\QrCodeService;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class EquipmentLabelController extends Controller
{
    public function __construct(private readonly QrCodeService $qrCodeService) {}

    public function svg(Equipement $equipement): Response
    {
        Gate::authorize('view', $equipement);

        return response($this->qrCodeService->svg($equipement->uuid), 200, [
            'Content-Type' => 'image/svg+xml; charset=UTF-8',
            'Cache-Control' => 'private, max-age=86400',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    public function show(Equipement $equipement): View
    {
        Gate::authorize('printLabel', $equipement);

        return view('equipements.label', compact('equipement'));
    }

    public function index(PrintEquipmentLabelsRequest $request): View
    {
        Gate::authorize('printLabel', new Equipement);

        $equipements = Equipement::query()
            ->whereKey($request->validated('ids'))
            ->orderBy('nom')
            ->get();

        return view('equipements.labels', compact('equipements'));
    }
}
