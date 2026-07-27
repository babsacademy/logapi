@extends('layouts.app')
@section('title','Nouveau mouvement')
@section('content')
<header class="page-header"><div><p class="eyebrow">Journal · Nouvelle opération</p><h1 class="page-title">Enregistrer un mouvement</h1><p class="page-description">Chaque opération modifie le statut du matériel et reste conservée dans l’historique.</p></div></header>
<form method="POST" action="{{ route('mouvements.store') }}" class="form-card mt-7">@csrf
    <div class="mb-6 rounded-lg border border-red-100 bg-red-50 px-4 py-3 text-xs leading-5 text-red-800"><strong>Important :</strong> pour un emprunt, renseignez obligatoirement la production et la date de retour prévue.</div>
    <div class="grid gap-5 md:grid-cols-2">
        <label class="field-label md:col-span-2">Équipement<select name="equipment_uuid" required class="field-control">@foreach($equipements as $equipement)<option value="{{ $equipement->uuid }}" @selected(old('equipment_uuid',$selectedUuid)===$equipement->uuid)>{{ $equipement->nom }} · {{ $equipement->serial }} · {{ ucfirst($equipement->statut) }}</option>@endforeach</select></label>
        <label class="field-label">Action<select name="action" class="field-control">@foreach($actions as $action)<option value="{{ $action }}" @selected(old('action', $selectedAction)===$action)>{{ ucfirst(str_replace('_', ' ', $action)) }}</option>@endforeach</select></label>
        <label class="field-label">Agent ou détenteur<input name="agent" value="{{ old('agent') }}" required class="field-control" placeholder="Nom complet"></label>
        <label class="field-label">Production<input name="production" value="{{ old('production') }}" class="field-control" placeholder="Obligatoire pour un emprunt"></label>
        <label class="field-label">Date réelle de l’opération<input name="occurred_at" type="datetime-local" value="{{ old('occurred_at') }}" class="field-control"></label>
        <label class="field-label">Retour prévu<input name="expected_return_at" type="datetime-local" value="{{ old('expected_return_at') }}" class="field-control"></label>
        <label class="field-label">Chef de production<input name="chef_production" value="{{ old('chef_production') }}" class="field-control" placeholder="Production extérieure"></label>
        <label class="field-label">Téléphone du chef<input name="chef_production_phone" value="{{ old('chef_production_phone') }}" class="field-control" placeholder="Production extérieure"></label>
        <label class="field-label md:col-span-2">Note<textarea name="note" rows="4" class="field-control" placeholder="Obligatoire pour une remise en service ou une réforme">{{ old('note') }}</textarea></label>
    </div>
    <div class="mt-7 flex flex-wrap gap-3"><button class="btn-primary">Enregistrer le mouvement</button><a href="{{ route('mouvements.index') }}" class="btn-secondary">Annuler</a></div>
</form>
@endsection
