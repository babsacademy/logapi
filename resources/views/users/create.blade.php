@extends('layouts.app')
@section('title','Nouvel utilisateur')
@section('content')
<header class="page-header"><div><p class="eyebrow">Accès · Nouveau</p><h1 class="page-title">Créer un utilisateur</h1><p class="page-description">Attribuez uniquement les permissions nécessaires à sa fonction.</p></div></header>
<form method="POST" action="{{ route('users.store') }}" class="form-card mt-7">@include('users._form')</form>
@endsection
