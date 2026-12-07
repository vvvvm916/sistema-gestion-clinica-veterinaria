<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class UsuarioController extends Controller
{
    private const ROLES = ['administrador', 'veterinario', 'recepcionista'];

    public function index(): View
    {
        return view('usuarios.index', [
            'usuarios' => User::query()->orderBy('name')->get(),
            'roles' => self::ROLES,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'string', 'min:8'],
            'role' => ['required', Rule::in(self::ROLES)],
            'active' => ['required', 'boolean'],
        ]);
        $data['password'] = Hash::make($data['password']);

        User::create($data);

        return to_route('usuarios.index')->with('success', 'Usuario creado correctamente.');
    }

    public function update(Request $request, User $user): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($user)],
            'role' => ['required', Rule::in(self::ROLES)],
            'active' => ['required', 'boolean'],
        ]);

        if ($user->is($request->user()) && ! $request->boolean('active')) {
            return to_route('usuarios.index')->with('error', 'No puedes desactivar tu propia cuenta.');
        }

        $user->update($data);

        return to_route('usuarios.index')->with('success', 'Usuario actualizado correctamente.');
    }

    public function toggleActive(User $user): RedirectResponse
    {
        if ($user->is(auth()->user())) {
            return to_route('usuarios.index')->with('error', 'No puedes desactivar tu propia cuenta.');
        }

        $user->update(['active' => ! $user->active]);

        return to_route('usuarios.index')->with('success', 'Estado de usuario actualizado.');
    }
}
