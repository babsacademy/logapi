@extends('layouts.app')
@section('title', 'Tableau de bord')
@section('content')
<header class="page-header">
    <div><p class="eyebrow">Vue d’ensemble</p><h1 class="page-title">État de la régie</h1><p class="page-description">Suivez la disponibilité du parc, les retours attendus et les dernières opérations.</p></div>
    <div class="flex flex-wrap gap-2">
        @can('create', App\Models\Mouvement::class)<a href="{{ route('mouvements.create') }}" class="btn-secondary">Nouveau mouvement</a>@endcan
        @if(auth()->user()->can('report', new App\Models\Equipement))<a href="{{ route('failures.create') }}" class="btn-primary"><span class="size-2 rounded-full bg-white"></span> Signaler une panne</a>@endif
    </div>
</header>

<section class="mt-8 grid gap-4 sm:grid-cols-2 xl:grid-cols-3 2xl:grid-cols-6" aria-label="Indicateurs du parc">
    @foreach ([
        ['total','Total du parc','Tous les équipements'],
        ['disponible','Disponibles','Prêts à sortir'],
        ['emprunte','Empruntés','Actuellement détenus'],
        ['maintenance','Maintenance','Indisponibles'],
        ['overdue','En retard','Action requise'],
    ] as [$key,$label,$caption])
        <article class="surface relative overflow-hidden p-5 {{ $key === 'overdue' && $stats[$key] > 0 ? 'border-red-200 bg-red-50' : '' }}">
            <span class="absolute inset-x-0 top-0 h-1 {{ $key === 'overdue' || $key === 'maintenance' ? 'bg-signal' : 'bg-ink' }}"></span>
            <div class="flex items-start justify-between gap-3"><div><p class="text-xs font-bold text-zinc-800">{{ $label }}</p><p class="mt-1 text-[11px] text-zinc-500">{{ $caption }}</p></div><span class="grid size-7 place-items-center rounded-md {{ $key === 'overdue' || $key === 'maintenance' ? 'bg-red-100 text-red-700' : 'bg-zinc-100 text-zinc-500' }} text-xs font-black">{{ str_pad((string)($loop->iteration), 2, '0', STR_PAD_LEFT) }}</span></div>
            <p class="mt-7 text-4xl font-extrabold tracking-[-0.06em] {{ $key === 'overdue' && $stats[$key] > 0 ? 'text-signal' : 'text-ink' }}">{{ $stats[$key] }}</p>
        </article>
    @endforeach
    <article class="surface relative overflow-hidden p-5">
        <span class="absolute inset-x-0 top-0 h-1 bg-ink"></span>
        <div class="flex items-start justify-between gap-3"><div><p class="text-xs font-bold text-zinc-800">Valeur du parc</p><p class="mt-1 text-[11px] text-zinc-500">Patrimoine inventorié</p></div><span class="grid size-7 place-items-center rounded-md bg-zinc-100 text-xs font-black text-zinc-500">06</span></div>
        <p class="mt-7 text-2xl font-extrabold tracking-[-0.04em] text-ink">{{ number_format((float) $stats['total_value'], 0, ',', ' ') }} <span class="text-xs tracking-normal text-zinc-500">FCFA</span></p>
    </article>
</section>

@if($overdueEquipments->isNotEmpty())
<section class="mt-8 overflow-hidden rounded-xl border border-red-200 bg-white shadow-sm">
    <div class="flex flex-wrap items-center justify-between gap-4 bg-signal px-5 py-4 text-white sm:px-6">
        <div><p class="text-[10px] font-extrabold uppercase tracking-[0.18em] text-white/70">ALERTE RETARD</p><h2 class="mt-1 text-lg font-bold">Retours attendus dépassés</h2></div>
        <a href="{{ route('equipements.index', ['overdue' => 1]) }}" class="rounded-lg border border-white/30 px-4 py-2 text-xs font-bold hover:bg-white hover:text-signal">Voir tous les retards</a>
    </div>
    <div class="divide-y divide-zinc-100">
        @foreach($overdueEquipments as $equipement)
            <a href="{{ route('equipements.show', $equipement) }}" class="grid gap-3 px-5 py-4 hover:bg-red-50 sm:grid-cols-[1fr_1fr_auto] sm:items-center sm:px-6">
                <span><strong class="block text-sm">{{ $equipement->nom }}</strong><small class="text-xs text-zinc-500">{{ $equipement->serial }}</small></span>
                <span><small class="block text-[10px] font-bold uppercase tracking-wider text-zinc-400">Détenteur</small><span class="text-sm font-medium">{{ $equipement->current_holder }}</span></span>
                <span class="status-badge status-overdue">{{ $equipement->overdueDays() }} j de retard</span>
            </a>
        @endforeach
    </div>
</section>
@endif

<section class="mt-8">
    <div class="mb-4 flex items-center justify-between gap-4"><div><h2 class="section-title">Derniers mouvements</h2><p class="mt-1 text-xs text-zinc-500">Les huit opérations les plus récentes</p></div><a href="{{ route('mouvements.index') }}" class="text-xs font-bold text-signal hover:text-signal-dark">Tout voir →</a></div>
    <div class="table-shell overflow-x-auto">
        <table class="data-table min-w-[680px]"><thead><tr><th>Action</th><th>Équipement</th><th>Agent</th><th class="text-right">Date</th></tr></thead><tbody>
        @forelse($mouvements as $mouvement)
            <tr><td><span class="rounded-md bg-zinc-100 px-2.5 py-1.5 text-[10px] font-bold uppercase tracking-wider text-zinc-700">{{ str_replace('_', ' ', $mouvement->action) }}</span></td><td><a href="{{ route('equipements.show', $mouvement->equipement) }}" class="font-semibold hover:text-signal">{{ $mouvement->equipement->nom }}</a><span class="block text-xs text-zinc-400">{{ $mouvement->equipement->serial }}</span></td><td class="text-zinc-600">{{ $mouvement->agent }}</td><td class="text-right text-xs font-medium text-zinc-500">{{ $mouvement->occurred_at->format('d/m/Y · H:i') }}</td></tr>
        @empty
            <tr><td colspan="4" class="empty-state">Aucun mouvement enregistré.</td></tr>
        @endforelse
        </tbody></table>
    </div>
</section>
@endsection
