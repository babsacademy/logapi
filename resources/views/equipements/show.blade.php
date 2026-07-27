@extends('layouts.app')
@section('title',$equipement->nom)
@section('content')
@php
    $statusClass = $equipement->isOverdue() ? 'status-overdue' : match($equipement->statut) {
        'disponible' => 'status-available', 'emprunte' => 'status-loaned', 'maintenance' => 'status-maintenance', default => 'status-retired'
    };
@endphp
<header class="page-header">
    <div><p class="eyebrow">{{ $equipement->categorie }} · {{ $equipement->serial }}</p><h1 class="page-title">{{ $equipement->nom }}</h1><div class="mt-3"><span class="status-badge {{ $statusClass }}">{{ $equipement->isOverdue() ? 'en retard' : $equipement->statut }}</span></div></div>
    <div class="flex flex-wrap gap-2">@can('printLabel',$equipement)<a href="{{ route('equipements.label',$equipement) }}" class="btn-secondary">QR / Imprimer</a>@endcan @can('update',$equipement)<a href="{{ route('equipements.edit',$equipement) }}" class="btn-secondary">Modifier</a>@endcan @can('report',$equipement)<a href="{{ route('failures.create',['equipement'=>$equipement->uuid]) }}" class="btn-danger-ghost">Signaler une panne</a>@endcan @if(auth()->user()->can('borrow',$equipement) || auth()->user()->can('returnEquipment',$equipement) || auth()->user()->can('maintain',$equipement))<a href="{{ route('mouvements.create',['equipement'=>$equipement->uuid]) }}" class="btn-primary"><span class="text-base">+</span> Mouvement</a>@endif</div>
</header>

@if($equipement->isOverdue())
    <div class="mt-7 flex flex-wrap items-center justify-between gap-4 rounded-xl bg-signal px-5 py-4 text-white shadow-lg shadow-red-900/15"><div><p class="text-[10px] font-extrabold uppercase tracking-[0.16em] text-white/70">Retour en retard</p><p class="mt-1 font-semibold">{{ $equipement->overdueDays() }} jour(s) de retard · attendu le {{ $equipement->expected_return_at->format('d/m/Y à H:i') }}</p></div><span class="rounded-lg bg-white/15 px-3 py-2 text-xs font-bold">Action requise</span></div>
@endif

<section class="mt-7 grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
    <article class="surface p-5"><p class="text-[10px] font-bold uppercase tracking-[0.14em] text-zinc-400">Détenteur actuel</p><p class="mt-3 text-lg font-bold text-ink">{{ $equipement->current_holder ?? 'Aucun détenteur' }}</p>@if($equipement->current_project)<p class="mt-1 text-xs text-zinc-500">{{ $equipement->current_project }}</p>@endif</article>
    <article class="surface p-5"><p class="text-[10px] font-bold uppercase tracking-[0.14em] text-zinc-400">Retour prévu</p><p class="mt-3 text-lg font-bold {{ $equipement->isOverdue() ? 'text-signal' : 'text-ink' }}">{{ $equipement->expected_return_at?->format('d/m/Y') ?? 'Non planifié' }}</p><p class="mt-1 text-xs text-zinc-500">{{ $equipement->expected_return_at?->format('H:i') ?? '—' }}</p></article>
    <article class="surface p-5"><p class="text-[10px] font-bold uppercase tracking-[0.14em] text-zinc-400">Localisation</p><p class="mt-3 text-lg font-bold text-ink">{{ $equipement->localisation }}</p><p class="mt-1 text-xs text-zinc-500">Emplacement enregistré</p></article>
    <article class="surface p-5"><p class="text-[10px] font-bold uppercase tracking-[0.14em] text-zinc-400">Valeur</p><p class="mt-3 text-lg font-bold text-ink">{{ number_format((float)$equipement->valeur,0,',',' ') }} FCFA</p><p class="mt-1 text-xs text-zinc-500">Valeur d’inventaire</p></article>
</section>

<div class="mt-7 grid gap-6 xl:grid-cols-[minmax(0,1fr)_20rem]">
    <section>
        <div class="mb-4"><h2 class="section-title">Historique des mouvements</h2><p class="mt-1 text-xs text-zinc-500">Journal complet et non modifiable de cet équipement.</p></div>
        <div class="surface overflow-hidden">
            <div class="divide-y divide-zinc-100">
            @forelse($equipement->mouvements as $mouvement)
                <article class="grid gap-3 p-5 hover:bg-zinc-50 sm:grid-cols-[9rem_minmax(0,1fr)_auto] sm:items-start">
                    <span class="w-fit rounded-md bg-zinc-100 px-2.5 py-1.5 text-[10px] font-bold uppercase tracking-wider text-zinc-700">{{ str_replace('_', ' ', $mouvement->action) }}</span>
                    <div>
                        <p class="text-sm font-semibold">{{ $mouvement->agent }} @if($mouvement->projet)<span class="font-normal text-zinc-400">· {{ $mouvement->projet }}</span>@endif</p>
                        @if($mouvement->action === 'signalement')
                            <div class="mt-2 flex flex-wrap gap-2">
                                <span class="rounded-md bg-red-50 px-2.5 py-1 text-[10px] font-bold uppercase tracking-wider text-red-700">{{ $mouvement->issueTypeLabel() ?? 'Panne' }}</span>
                                <span class="rounded-md bg-zinc-900 px-2.5 py-1 text-[10px] font-bold uppercase tracking-wider text-white">Urgence {{ mb_strtolower($mouvement->urgencyLabel() ?? 'non précisée') }}</span>
                            </div>
                        @endif
                        @if($mouvement->expected_return_at)<p class="mt-1 text-xs text-zinc-500">Retour prévu : {{ $mouvement->expected_return_at->format('d/m/Y à H:i') }}</p>@endif
                        @if($mouvement->note)<p class="mt-2 rounded-lg bg-zinc-50 p-3 text-xs leading-5 text-zinc-600">{{ $mouvement->note }}</p>@endif
                        @if($mouvement->photo_path)
                            <a href="{{ route('failures.photo', $mouvement) }}" target="_blank" rel="noopener" class="mt-3 block max-w-sm overflow-hidden rounded-xl border border-zinc-200 bg-zinc-50">
                                <img src="{{ route('failures.photo', $mouvement) }}" alt="Photo du signalement pour {{ $equipement->nom }}" class="max-h-56 w-full object-cover">
                                <span class="block px-3 py-2 text-[10px] font-bold uppercase tracking-wider text-zinc-500">Ouvrir la photo sécurisée</span>
                            </a>
                        @endif
                    </div>
                    <time class="text-xs font-medium text-zinc-400">{{ $mouvement->occurred_at->format('d/m/Y · H:i') }}</time>
                </article>
            @empty
                <p class="empty-state">Aucun mouvement enregistré.</p>
            @endforelse
            </div>
        </div>
    </section>
    <aside class="grid content-start gap-4">
        <section class="surface p-5"><h2 class="text-sm font-bold">Identification</h2><div class="mt-4 grid gap-4"><div><p class="text-[10px] font-bold uppercase tracking-wider text-zinc-400">UUID / QR</p><p class="mt-1 break-all text-xs font-medium leading-5 text-zinc-600">{{ $equipement->uuid }}</p></div><div><p class="text-[10px] font-bold uppercase tracking-wider text-zinc-400">Numéro de série</p><p class="mt-1 text-sm font-semibold">{{ $equipement->serial }}</p></div></div></section>
        @if($equipement->notes)<section class="surface p-5"><h2 class="text-sm font-bold">Notes</h2><p class="mt-3 text-sm leading-6 text-zinc-600">{{ $equipement->notes }}</p></section>@endif
        @can('delete',$equipement)<form method="POST" action="{{ route('equipements.destroy',$equipement) }}" onsubmit="return confirm('Archiver cet équipement ?')">@csrf @method('DELETE')<button class="btn-danger-ghost w-full justify-center">Archiver l’équipement</button></form>@endcan
    </aside>
</div>
@endsection
