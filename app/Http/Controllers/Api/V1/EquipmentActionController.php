<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\MovementActionRequest;
use App\Http\Resources\EquipementResource;
use App\Http\Resources\MouvementResource;
use App\Models\Equipement;
use App\Services\EquipmentWorkflow;
use App\Services\FailurePhotoService;
use Illuminate\Support\Facades\Gate;
use Throwable;

class EquipmentActionController extends Controller
{
    public function __construct(
        private readonly EquipmentWorkflow $workflow,
        private readonly FailurePhotoService $photos,
    ) {}

    public function emprunter(MovementActionRequest $request, Equipement $equipement)
    {
        Gate::authorize('borrow', $equipement);
        [$equipement, $movement] = $this->workflow->emprunter($equipement, $request->validated(), $request->user()->id);

        return $this->response($equipement, $movement);
    }

    public function retourner(MovementActionRequest $request, Equipement $equipement)
    {
        Gate::authorize('returnEquipment', $equipement);
        [$equipement, $movement] = $this->workflow->retourner($equipement, $request->validated(), $request->user()->id);

        return $this->response($equipement, $movement);
    }

    public function signaler(MovementActionRequest $request, Equipement $equipement)
    {
        Gate::authorize('report', $equipement);
        $data = $request->validated();
        $photoPath = $this->photos->store($request->file('photo'), $equipement);
        unset($data['photo']);
        $data['photo_path'] = $photoPath;

        try {
            [$equipement, $movement] = $this->workflow->signaler($equipement, $data, $request->user()->id);
        } catch (Throwable $exception) {
            $this->photos->delete($photoPath);

            throw $exception;
        }

        return $this->response($equipement, $movement);
    }

    public function maintenance(MovementActionRequest $request, Equipement $equipement)
    {
        Gate::authorize('maintain', $equipement);
        [$equipement, $movement] = $this->workflow->maintenance($equipement, $request->validated(), $request->user()->id);

        return $this->response($equipement, $movement);
    }

    public function remettreEnService(MovementActionRequest $request, Equipement $equipement)
    {
        Gate::authorize('maintain', $equipement);
        [$equipement, $movement] = $this->workflow->remettreEnService($equipement, $request->validated(), $request->user()->id);

        return $this->response($equipement, $movement);
    }

    public function reformer(MovementActionRequest $request, Equipement $equipement)
    {
        Gate::authorize('maintain', $equipement);
        [$equipement, $movement] = $this->workflow->reformer($equipement, $request->validated(), $request->user()->id);

        return $this->response($equipement, $movement);
    }

    private function response(Equipement $equipement, mixed $movement)
    {
        return response()->json([
            'equipement' => EquipementResource::make($equipement),
            'mouvement' => MouvementResource::make($movement),
        ]);
    }
}
