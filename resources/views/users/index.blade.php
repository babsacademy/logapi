@extends('layouts.app')
@section('title','Utilisateurs')
@section('content')
<header class="page-header"><div><p class="eyebrow">Accès et rôles</p><h1 class="page-title">Utilisateurs</h1><p class="page-description">Contrôlez les accès au backoffice et les niveaux d’autorisation.</p></div><a href="{{ route('users.create') }}" class="btn-primary"><span class="text-base">+</span> Ajouter un utilisateur</a></header>
<div class="table-shell mt-7 overflow-x-auto"><table class="data-table min-w-[760px]"><thead><tr><th>Utilisateur</th><th>Adresse e-mail</th><th>Rôle</th><th>Autorisations</th><th class="text-right">Action</th></tr></thead><tbody>
@forelse($users as $user)
    <tr><td><div class="flex items-center gap-3"><span class="grid size-9 place-items-center rounded-full bg-ink text-xs font-extrabold text-white">{{ mb_strtoupper(mb_substr($user->name,0,1)) }}</span><div><p class="font-semibold">{{ $user->name }}</p><p class="text-xs text-zinc-400">Utilisateur #{{ $user->id }}</p></div></div></td><td class="text-zinc-600">{{ $user->email }}</td><td><span class="rounded-full {{ $user->role === 'admin' ? 'bg-red-100 text-red-700' : 'bg-zinc-100 text-zinc-700' }} px-2.5 py-1 text-[10px] font-bold uppercase tracking-wider">{{ $user->role }}</span></td><td><span class="text-xs font-semibold {{ $user->permissions === null ? 'text-zinc-500' : 'text-signal' }}">{{ $user->permissions === null ? 'Profil du rôle' : count($user->permissions).' droit(s) personnalisé(s)' }}</span></td><td class="text-right"><a href="{{ route('users.edit',$user) }}" class="text-xs font-bold text-signal hover:text-signal-dark">Modifier →</a></td></tr>
@empty
    <tr><td colspan="5" class="empty-state">Aucun utilisateur.</td></tr>
@endforelse
</tbody></table></div><div class="mt-6">{{ $users->links() }}</div>
@endsection
