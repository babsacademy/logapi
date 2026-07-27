@extends('layouts.app')
@section('title', 'Étiquettes QR')
@section('content')
<div class="print-controls page-header"><div><p class="eyebrow">Impression groupée</p><h1 class="page-title">{{ $equipements->count() }} étiquette(s)</h1><p class="page-description">Vérifiez la sélection puis lancez l’impression depuis votre navigateur.</p></div><div class="flex gap-3"><a href="{{ route('equipements.index') }}" class="btn-secondary">Retour</a><button type="button" data-print-page class="btn-primary">IMPRIMER</button></div></div>
<div class="label-sheet mt-8 grid gap-5 sm:grid-cols-2 xl:grid-cols-3">@foreach($equipements as $equipement) @include('equipements._label', ['equipement' => $equipement]) @endforeach</div>
@endsection
