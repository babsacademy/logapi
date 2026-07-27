@extends('layouts.app')
@section('title','Modifier '.$user->name)
@section('content')
<header class="page-header"><div><p class="eyebrow">Accès · Modification</p><h1 class="page-title">{{ $user->name }}</h1><p class="page-description">Mettez à jour son identité, son rôle ou son mot de passe.</p></div></header>
<form method="POST" action="{{ route('users.update',$user) }}" class="form-card mt-7">@include('users._form')</form>
@if(auth()->id()!==$user->id)<form method="POST" action="{{ route('users.destroy',$user) }}" class="mt-5 max-w-4xl" onsubmit="return confirm('Supprimer cet utilisateur ?')">@csrf @method('DELETE')<button class="btn-danger-ghost">Supprimer l’utilisateur</button></form>@endif
@endsection
