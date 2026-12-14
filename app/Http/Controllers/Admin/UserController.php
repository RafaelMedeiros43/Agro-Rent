<?php

namespace App\Http\Controllers\Admin;

use App\Exceptions\BusinessRuleException;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\UserRequest;
use App\Models\Role;
use App\Models\User;
use App\Services\UserService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Administração de utilizadores (RF04): criar, consultar, editar, mudar o papel e remover.
 * Usa o mesmo UserRequest e o mesmo UserService da API (/api/v1/users).
 */
class UserController extends Controller
{
    // Lista paginada; ?search= procura no nome, email ou NIF
    public function index(Request $request): View
    {
        $search = $request->query('search');

        $users = User::with('role')
            ->search($search)
            ->orderBy('name')
            ->paginate(15)
            ->withQueryString(); // a pesquisa mantém-se ao mudar de página

        return view('admin.users.index', compact('users', 'search'));
    }

    public function create(): View
    {
        return view('admin.users.create', ['roles' => $this->roles()]);
    }

    // O cast "hashed" do User cifra a palavra-passe inicial
    public function store(UserRequest $request): RedirectResponse
    {
        $user = User::create($request->validated());

        return redirect()->route('admin.users.show', $user)->with('success', 'Utilizador criado.');
    }

    // Detalhe com os alugueres do utilizador (with: sem uma query por aluguer)
    public function show(User $user): View
    {
        $user->load(['role', 'rentals.machine.equipmentModel']);

        return view('admin.users.show', compact('user'));
    }

    public function edit(User $user): View
    {
        return view('admin.users.edit', ['user' => $user, 'roles' => $this->roles()]);
    }

    public function update(UserRequest $request, User $user): RedirectResponse
    {
        $data = $request->validated();

        // Palavra-passe vazia = fica a mesma
        if (empty($data['password'])) {
            unset($data['password']);
        }

        $user->update($data);

        return redirect()->route('admin.users.show', $user)->with('success', 'Utilizador atualizado.');
    }

    // Regras (não remover a própria conta nem quem tem alugueres) no UserService
    public function destroy(Request $request, User $user, UserService $users): RedirectResponse
    {
        try {
            $users->delete($request->user(), $user);
        } catch (BusinessRuleException $e) {
            return back()->with('error', $e->getMessage());
        }

        return redirect()->route('admin.users.index')->with('success', 'Utilizador removido.');
    }

    // Opções do campo "Papel": [id => "Administrador" | "Cliente"]
    private function roles(): array
    {
        return Role::orderBy('name')->get()->mapWithKeys(fn (Role $role) => [$role->id => $role->label()])->all();
    }
}
