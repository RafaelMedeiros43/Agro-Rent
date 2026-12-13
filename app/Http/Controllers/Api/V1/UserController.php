<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\UserRequest;
use App\Http\Resources\UserResource;
use App\Models\User;
use App\Services\UserService;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;

/**
 * API de utilizadores (RF21 + RF04): /api/v1/users, só para o admin (role:admin).
 */
class UserController extends Controller
{
    // Lista paginada; ?search= procura no nome, email ou NIF
    public function index(Request $request): AnonymousResourceCollection
    {
        $users = User::with('role')
            ->when($request->query('search'), function ($query, $search) {
                $query->where(function ($q) use ($search) {
                    $q->where('name', 'like', "%{$search}%")
                        ->orWhere('email', 'like', "%{$search}%")
                        ->orWhere('nif', $search);
                });
            })
            ->orderBy('name')
            ->paginate(15);

        return UserResource::collection($users);
    }

    // 201 com o utilizador criado (a palavra-passe é cifrada pelo cast "hashed")
    public function store(UserRequest $request)
    {
        $user = User::create($request->validated());

        return (new UserResource($user->load('role')))->response()->setStatusCode(201);
    }

    public function show(User $user): UserResource
    {
        return new UserResource($user->load('role'));
    }

    public function update(UserRequest $request, User $user): UserResource
    {
        $data = $request->validated();

        // Palavra-passe vazia = não muda
        if (empty($data['password'])) {
            unset($data['password']);
        }

        $user->update($data);

        return new UserResource($user->load('role'));
    }

    // 204 sem conteúdo; não pode apagar a própria conta (422, BusinessRuleException)
    public function destroy(Request $request, User $user, UserService $users): Response
    {
        $users->delete($request->user(), $user);

        return response()->noContent();
    }
}
