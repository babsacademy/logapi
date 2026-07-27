@extends('layouts.app')
@section('title', 'Étiquette · '.$equipement->nom)
@section('content')
<div class="print-controls page-header"><div><p class="eyebrow">Étiquette QR</p><h1 class="page-title">{{ $equipement->nom }}</h1><p class="page-description">Aperçu avant impression de l’étiquette d’inventaire.</p></div><div class="flex gap-3"><a href="{{ route('equipements.show', $equipement) }}" class="btn-secondary">Retour</a><button type="button" data-print-page class="btn-primary">IMPRIMER</button></div></div>
<div class="label-sheet mx-auto mt-8 max-w-sm">@include('equipements._label', ['equipement' => $equipement])</div>
@endsection
