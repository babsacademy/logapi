@extends('layouts.app')
@section('title','Mouvements')
@section('content')
<header class="page-header"><div><p class="eyebrow">Traçabilité</p><h1 class="page-title">Mouvements</h1><p class="page-description">Historique chronologique de toutes les sorties, entrées et interventions.</p></div>@can('create',App\Models\Mouvement::class)<a href="{{ route('mouvements.create') }}" class="btn-primary"><span class="text-base">+</span> Nouveau mouvement</a>@endcan</header>
<form class="filter-bar mt-7 sm:grid-cols-[minmax(14rem,20rem)_auto] sm:justify-start"><select name="action" class="field-control"><option value="">Toutes les actions</option>@foreach(App\Models\Mouvement::ACTIONS as $action)<option value="{{ $action }}" @selected(request('action')===$action)>{{ ucfirst(str_replace('_', ' ', $action)) }}</option>@endforeach</select><button class="btn-secondary">Filtrer</button></form>
<div class="table-shell mt-5 overflow-x-auto"><table class="data-table min-w-[760px]"><thead><tr><th>Action</th><th>Équipement</th><th>Agent / production</th><th class="text-right">Date</th><th class="w-12"></th></tr></thead><tbody>
@forelse($mouvements as $mouvement)
    <tr><td><span class="rounded-md bg-zinc-100 px-2.5 py-1.5 text-[10px] font-bold uppercase tracking-wider text-zinc-700">{{ str_replace('_', ' ', $mouvement->action) }}</span></td><td><a href="{{ route('equipements.show',$mouvement->equipement) }}" class="font-semibold hover:text-signal">{{ $mouvement->equipement->nom }}</a><span class="block text-xs text-zinc-400">{{ $mouvement->equipement->serial }}</span></td><td><p class="font-medium text-zinc-700">{{ $mouvement->agent }}</p><p class="text-xs text-zinc-400">{{ $mouvement->projet ?: 'Aucune production' }}</p></td><td class="text-right text-xs font-medium text-zinc-500">{{ $mouvement->occurred_at->format('d/m/Y · H:i') }}</td><td><a href="{{ route('equipements.show',$mouvement->equipement) }}" class="grid size-8 place-items-center rounded-lg border border-zinc-200 text-zinc-500 hover:border-signal hover:bg-signal hover:text-white">→</a></td></tr>
@empty
    <tr><td colspan="5" class="empty-state">Aucun mouvement enregistré.</td></tr>
@endforelse
</tbody></table></div><div class="mt-6">{{ $mouvements->links() }}</div>
@endsection
