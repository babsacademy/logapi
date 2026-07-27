@csrf
@if(isset($user)) @method('PUT') @endif
@php
    $usesCustomPermissions = (bool) old('use_custom_permissions', isset($user) && $user->permissions !== null);
    $selectedPermissions = old('permissions', $usesCustomPermissions
        ? ($user->permissions ?? [])
        : App\Models\User::ROLE_PERMISSIONS[$user->role ?? 'agent']);
@endphp
<div class="grid gap-5 md:grid-cols-2">
    <label class="field-label">Nom complet<input name="name" value="{{ old('name',$user->name ?? '') }}" required class="field-control" placeholder="Prénom et nom"></label>
    <label class="field-label">Adresse e-mail<input type="email" name="email" value="{{ old('email',$user->email ?? '') }}" required class="field-control" placeholder="nom@logistv.sn"></label>
    <label class="field-label">Rôle<select name="role" class="field-control">@foreach(App\Models\User::ROLES as $role)<option value="{{ $role }}" @selected(old('role',$user->role ?? 'agent')===$role)>{{ ucfirst($role) }}</option>@endforeach</select></label>
    <div class="hidden md:block"></div>
    <label class="field-label">Mot de passe<input type="password" name="password" {{ isset($user) ? '' : 'required' }} class="field-control" placeholder="{{ isset($user) ? 'Laisser vide pour conserver' : '8 caractères minimum' }}"></label>
    <label class="field-label">Confirmation<input type="password" name="password_confirmation" {{ isset($user) ? '' : 'required' }} class="field-control" placeholder="Confirmer le mot de passe"></label>
</div>
<section class="mt-7 rounded-xl border border-zinc-200 bg-zinc-50 p-5 sm:p-6">
    <div class="flex flex-wrap items-start justify-between gap-3">
        <div><h2 class="text-sm font-bold text-ink">Autorisations opérationnelles</h2><p class="mt-1 max-w-2xl text-xs leading-5 text-zinc-500">Le rôle fournit un profil par défaut. Activez les droits personnalisés pour autoriser ou interdire précisément chaque action à cet utilisateur.</p></div>
        <span class="rounded-md bg-white px-2.5 py-1 text-[9px] font-bold uppercase tracking-wider text-zinc-500 shadow-sm">Sécurité serveur</span>
    </div>
    <div class="mt-5 grid gap-3 sm:grid-cols-2">
        <label class="flex cursor-pointer items-start gap-3 rounded-lg border border-zinc-200 bg-white p-4">
            <input type="radio" name="use_custom_permissions" value="0" @checked(! $usesCustomPermissions) class="mt-0.5 size-4 accent-signal">
            <span><strong class="block text-xs text-ink">Hériter du rôle</strong><small class="mt-1 block text-[11px] leading-4 text-zinc-500">Les droits suivront automatiquement le rôle choisi.</small></span>
        </label>
        <label class="flex cursor-pointer items-start gap-3 rounded-lg border border-red-200 bg-white p-4">
            <input type="radio" name="use_custom_permissions" value="1" @checked($usesCustomPermissions) class="mt-0.5 size-4 accent-signal">
            <span><strong class="block text-xs text-ink">Droits personnalisés</strong><small class="mt-1 block text-[11px] leading-4 text-zinc-500">Seules les autorisations cochées seront accordées.</small></span>
        </label>
    </div>
    <div class="mt-4 grid gap-2 sm:grid-cols-2 xl:grid-cols-3">
        @foreach(App\Models\User::permissionOptions() as $permission => $label)
            <label class="flex cursor-pointer items-center gap-3 rounded-lg border border-zinc-200 bg-white px-3 py-3 text-xs font-semibold text-zinc-700 hover:border-red-200">
                <input type="checkbox" name="permissions[]" value="{{ $permission }}" @checked(in_array($permission, $selectedPermissions, true)) class="size-4 shrink-0 accent-signal">
                <span>{{ $label }}</span>
            </label>
        @endforeach
    </div>
    <p class="mt-4 text-[11px] leading-5 text-zinc-500">Le rôle administrateur conserve toujours tous les droits afin d’éviter le verrouillage du backoffice.</p>
</section>
<div class="mt-7 flex flex-wrap gap-3"><button class="btn-primary">Enregistrer</button><a href="{{ route('users.index') }}" class="btn-secondary">Annuler</a></div>
