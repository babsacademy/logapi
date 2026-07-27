@extends('layouts.app')
@section('title','Modifier '.$equipement->nom)
@section('content')
<header class="page-header"><div><p class="eyebrow">Inventaire · Modification</p><h1 class="page-title">{{ $equipement->nom }}</h1><p class="page-description">Mettez à jour les informations descriptives. Le statut se gère uniquement par les mouvements.</p></div></header>
<form method="POST" action="{{ route('equipements.update',$equipement) }}" class="form-card mt-7">@include('equipements._form')</form>
@endsection
