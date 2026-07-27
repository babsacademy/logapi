@extends('layouts.app')
@section('title','Nouvel équipement')
@section('content')
<header class="page-header"><div><p class="eyebrow">Inventaire · Nouveau</p><h1 class="page-title">Ajouter un équipement</h1><p class="page-description">Créez la fiche du matériel. Son identifiant QR sera généré automatiquement.</p></div></header>
<form method="POST" action="{{ route('equipements.store') }}" class="form-card mt-7">@include('equipements._form')</form>
@endsection
