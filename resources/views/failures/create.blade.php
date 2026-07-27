@extends('layouts.app')
@section('title', 'Signaler une panne')
@section('content')
<header class="page-header">
    <div>
        <p class="eyebrow">Incident matériel</p>
        <h1 class="page-title">Signaler une panne</h1>
        <p class="page-description">Décrivez le problème constaté. Le matériel sera immédiatement rendu indisponible.</p>
    </div>
    <a href="{{ route('dashboard') }}" class="btn-secondary">Annuler</a>
</header>

<div class="mt-7 grid gap-6 xl:grid-cols-[minmax(0,1fr)_20rem]">
    <form method="POST" action="{{ route('failures.store') }}" enctype="multipart/form-data" class="form-card">
        @csrf

        <div class="flex items-start gap-3 rounded-xl border border-red-200 bg-red-50 px-4 py-4 text-sm text-red-900">
            <span class="mt-0.5 grid size-6 shrink-0 place-items-center rounded-full bg-signal text-xs font-black text-white">!</span>
            <p><strong class="block">Effet immédiat</strong><span class="mt-1 block text-xs leading-5 text-red-700">Après validation, cet équipement passera en maintenance et aucun nouvel emprunt ne sera autorisé.</span></p>
        </div>

        <div class="mt-6 grid gap-5 md:grid-cols-2">
            <label class="field-label md:col-span-2">Équipement concerné
                <select name="equipment_uuid" required class="field-control">
                    <option value="">Choisir un équipement</option>
                    @foreach($equipements as $equipement)
                        <option value="{{ $equipement->uuid }}" @selected(old('equipment_uuid', $selectedUuid) === $equipement->uuid)>{{ $equipement->nom }} · {{ $equipement->serial }} · {{ ucfirst($equipement->statut) }}</option>
                    @endforeach
                </select>
                @error('equipment_uuid')<span class="field-error">{{ $message }}</span>@enderror
            </label>

            <label class="field-label">Agent qui signale
                <input name="agent" value="{{ old('agent', auth()->user()->name) }}" required class="field-control" autocomplete="name">
                @error('agent')<span class="field-error">{{ $message }}</span>@enderror
            </label>

            <label class="field-label">Date et heure du constat
                <input name="occurred_at" type="datetime-local" max="{{ now()->format('Y-m-d\TH:i') }}" value="{{ old('occurred_at', now()->format('Y-m-d\TH:i')) }}" required class="field-control">
                @error('occurred_at')<span class="field-error">{{ $message }}</span>@enderror
            </label>

            <label class="field-label md:col-span-2">Type de problème
                <select name="issue_type" required class="field-control">
                    <option value="">Sélectionner la catégorie de panne</option>
                    @foreach($issueTypes as $value => $label)
                        <option value="{{ $value }}" @selected(old('issue_type') === $value)>{{ $label }}</option>
                    @endforeach
                </select>
                @error('issue_type')<span class="field-error">{{ $message }}</span>@enderror
            </label>
        </div>

        <fieldset class="mt-6">
            <legend class="field-label">Niveau d’urgence</legend>
            <div class="mt-2 grid gap-3 sm:grid-cols-2 xl:grid-cols-4">
                @foreach($urgencies as $value => $label)
                    <label class="flex cursor-pointer items-center gap-3 rounded-xl border border-zinc-200 bg-white p-4 text-xs font-bold text-zinc-700 hover:border-red-300 has-checked:border-signal has-checked:bg-red-50 has-checked:text-signal">
                        <input type="radio" name="urgency" value="{{ $value }}" @checked(old('urgency', 'normal') === $value) class="size-4 accent-signal">
                        <span>{{ $label }}</span>
                    </label>
                @endforeach
            </div>
            @error('urgency')<span class="field-error">{{ $message }}</span>@enderror
        </fieldset>

        <label class="field-label mt-6">Description de la panne
            <textarea name="note" rows="6" required minlength="10" maxlength="5000" class="field-control" placeholder="Décrivez précisément les symptômes, les tests déjà effectués et les circonstances du problème…">{{ old('note') }}</textarea>
            <span class="mt-1 block text-[11px] font-normal leading-4 text-zinc-400">Minimum 10 caractères. N’indiquez aucun mot de passe ni information sensible.</span>
            @error('note')<span class="field-error">{{ $message }}</span>@enderror
        </label>

        <label class="mt-6 block cursor-pointer rounded-xl border border-dashed border-zinc-300 bg-zinc-50 p-5 hover:border-red-300 hover:bg-red-50/40">
            <span class="block text-xs font-bold text-ink">Photo du problème <span class="font-normal text-zinc-400">(facultative)</span></span>
            <span class="mt-1 block text-[11px] leading-4 text-zinc-500">JPG, PNG ou WebP · 5 Mo maximum · accès protégé</span>
            <input type="file" name="photo" accept="image/jpeg,image/png,image/webp" class="mt-3 block w-full text-xs text-zinc-500 file:mr-3 file:rounded-lg file:border-0 file:bg-ink file:px-4 file:py-2.5 file:text-xs file:font-bold file:text-white hover:file:bg-signal">
            @error('photo')<span class="field-error">{{ $message }}</span>@enderror
        </label>

        <div class="mt-7 flex flex-wrap gap-3">
            <button class="btn-primary">Enregistrer et mettre en maintenance</button>
            <a href="{{ route('dashboard') }}" class="btn-secondary">Annuler</a>
        </div>
    </form>

    <aside class="grid content-start gap-4">
        <section class="rounded-xl bg-ink p-5 text-white">
            <p class="text-[10px] font-extrabold uppercase tracking-[0.16em] text-red-400">Procédure</p>
            <ol class="mt-4 grid gap-4 text-xs leading-5 text-white/65">
                <li class="flex gap-3"><span class="grid size-6 shrink-0 place-items-center rounded-full bg-signal text-[10px] font-black text-white">1</span><span>Identifier précisément le matériel concerné.</span></li>
                <li class="flex gap-3"><span class="grid size-6 shrink-0 place-items-center rounded-full bg-white/10 text-[10px] font-black text-white">2</span><span>Décrire les symptômes sans tenter une réparation dangereuse.</span></li>
                <li class="flex gap-3"><span class="grid size-6 shrink-0 place-items-center rounded-full bg-white/10 text-[10px] font-black text-white">3</span><span>Remettre le matériel au responsable technique si vous le détenez.</span></li>
            </ol>
        </section>
        <section class="surface p-5">
            <h2 class="text-sm font-bold text-ink">Confidentialité</h2>
            <p class="mt-2 text-xs leading-5 text-zinc-500">La photo est stockée dans un espace privé. Seuls les utilisateurs autorisés à consulter le parc pourront l’ouvrir.</p>
        </section>
    </aside>
</div>
@endsection
