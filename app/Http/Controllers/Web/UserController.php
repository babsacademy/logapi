<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreUserRequest;
use App\Http\Requests\UpdateUserRequest;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class UserController extends Controller
{
    public function index(): View
    {
        Gate::authorize('viewAny', User::class);
        $users = User::latest()->paginate(25);

        return view('users.index', compact('users'));
    }

    public function create(): View
    {
        Gate::authorize('create', User::class);

        return view('users.create');
    }

    public function store(StoreUserRequest $request): RedirectResponse
    {
        Gate::authorize('create', User::class);
        User::create($this->userData($request->validated()));

        return redirect()->route('users.index')->with('success', 'Utilisateur créé.');
    }

    public function edit(User $user): View
    {
        Gate::authorize('update', $user);

        return view('users.edit', compact('user'));
    }

    public function update(UpdateUserRequest $request, User $user): RedirectResponse
    {
        Gate::authorize('update', $user);
        $data = $request->validated();
        if (blank($data['password'] ?? null)) {
            $data = Arr::except($data, 'password');
        }
        $user->update($this->userData($data));

        return redirect()->route('users.index')->with('success', 'Utilisateur mis à jour.');
    }

    public function destroy(User $user): RedirectResponse
    {
        Gate::authorize('delete', $user);
        abort_if(auth()->id() === $user->id, 422, 'Vous ne pouvez pas supprimer votre propre compte.');
        $user->delete();

        return redirect()->route('users.index')->with('success', 'Utilisateur supprimé.');
    }

    /** @param array<string, mixed> $data */
    private function userData(array $data): array
    {
        $usesCustomPermissions = (bool) ($data['use_custom_permissions'] ?? false);
        $data['permissions'] = $usesCustomPermissions
            ? array_values(array_unique($data['permissions'] ?? []))
            : null;

        return Arr::except($data, 'use_custom_permissions');
    }
}
