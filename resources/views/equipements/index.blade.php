@extends('layouts.app')
@section('title', 'Équipements')
@section('content')
<header class="page-header">
    <div><p class="eyebrow">Inventaire central</p><h1 class="page-title">Équipements</h1><p class="page-description">Recherchez, filtrez et gérez tout le matériel de la régie.</p></div>
    @can('create', App\Models\Equipement::class)<a href="{{ route('equipements.create') }}" class="btn-primary"><span class="text-base leading-none">+</span> Ajouter un équipement</a>@endcan
</header>

<form class="filter-bar mt-7 lg:grid-cols-[minmax(14rem,1fr)_13rem_13rem_auto_auto] lg:items-center">
    <label class="relative"><span class="sr-only">Rechercher</span><span class="pointer-events-none absolute left-4 top-1/2 -translate-y-1/2 text-zinc-400">⌕</span><input name="search" value="{{ request('search') }}" placeholder="Nom ou numéro de série" class="field-control pl-10"></label>
    <select name="statut" class="field-control"><option value="">Tous les statuts</option>@foreach(App\Models\Equipement::STATUTS as $statut)<option value="{{ $statut }}" @selected(request('statut')===$statut)>{{ ucfirst($statut) }}</option>@endforeach</select>
    <select name="categorie" class="field-control"><option value="">Toutes les catégories</option>@foreach($categories as $categorie)<option value="{{ $categorie }}" @selected(request('categorie')===$categorie)>{{ $categorie }}</option>@endforeach</select>
    <label class="flex min-h-12 items-center gap-2 rounded-lg border border-zinc-200 bg-zinc-50 px-4 text-xs font-semibold text-zinc-700"><input type="checkbox" name="overdue" value="1" @checked(request()->boolean('overdue')) class="size-4 accent-signal"> Retards uniquement</label>
    <button class="btn-secondary">Filtrer</button>
</form>

<form method="GET" action="{{ route('equipements.labels') }}" class="mt-5">
    @can('printLabel', new App\Models\Equipement)
    <div class="mb-3 flex flex-wrap items-center justify-between gap-3"><p class="text-xs text-zinc-500"><strong class="text-zinc-700">Impression QR :</strong> sélectionnez jusqu’à 100 équipements.</p><button class="btn-secondary min-h-9 px-4 py-2">Imprimer la sélection</button></div>
    @endcan
    <div class="table-shell overflow-x-auto">
        <table class="data-table min-w-[980px]"><thead><tr><th class="w-12">QR</th><th>Matériel</th><th>Catégorie</th><th>Statut / détenteur</th><th>Retour prévu</th><th>Localisation</th><th class="w-12"></th></tr></thead><tbody>
        @forelse($equipements as $equipement)
            @php
                $statusClass = $equipement->isOverdue() ? 'status-overdue' : match($equipement->statut) {
                    'disponible' => 'status-available', 'emprunte' => 'status-loaned', 'maintenance' => 'status-maintenance', default => 'status-retired'
                };
            @endphp
            <tr>
                <td>@can('printLabel',$equipement)<input type="checkbox" name="ids[]" value="{{ $equipement->id }}" aria-label="Sélectionner {{ $equipement->nom }}" class="size-4 accent-signal">@else<span class="text-zinc-300">—</span>@endcan</td>
                <td><a href="{{ route('equipements.show',$equipement) }}" class="font-semibold text-ink hover:text-signal">{{ $equipement->nom }}</a><span class="mt-0.5 block text-xs text-zinc-400">{{ $equipement->serial }}</span></td>
                <td class="text-zinc-600">{{ $equipement->categorie }}</td>
                <td><span class="status-badge {{ $statusClass }}">{{ $equipement->isOverdue() ? 'en retard' : $equipement->statut }}</span>@if($equipement->current_holder)<span class="mt-1.5 block text-xs font-medium text-zinc-500">{{ $equipement->current_holder }}</span>@endif</td>
                <td class="text-xs {{ $equipement->isOverdue() ? 'font-bold text-signal' : 'font-medium text-zinc-500' }}">{{ $equipement->expected_return_at?->format('d/m/Y · H:i') ?? '—' }}@if($equipement->isOverdue())<span class="block">{{ $equipement->overdueDays() }} jour(s)</span>@endif</td>
                <td class="text-zinc-600">{{ $equipement->localisation }}</td>
                <td><a href="{{ route('equipements.show',$equipement) }}" aria-label="Voir {{ $equipement->nom }}" class="grid size-8 place-items-center rounded-lg border border-zinc-200 text-zinc-500 hover:border-signal hover:bg-signal hover:text-white">→</a></td>
            </tr>
        @empty
            <tr><td colspan="7" class="empty-state">Aucun équipement ne correspond aux filtres.</td></tr>
        @endforelse
        </tbody></table>
    </div>
</form>
<div class="mt-6">{{ $equipements->links() }}</div>
@endsection
