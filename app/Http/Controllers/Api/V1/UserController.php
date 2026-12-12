<?php

namespace App\Http\Controllers\Api\V1;

use App\Actions\Users\UpdateUser;
use App\Http\Controllers\Controller;
use App\Http\Requests\V1\ListUsersRequest;
use App\Http\Requests\V1\StoreUserRequest;
use App\Http\Requests\V1\UpdateUserRequest;
use App\Http\Resources\V1\UserResource;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Hash;

class UserController extends Controller
{
    public function __construct()
    {
        $this->authorizeResource(User::class);
    }

    public function index(ListUsersRequest $request): AnonymousResourceCollection
    {
        $users = User::query()
            ->with('roles')
            ->when($request->validated('q'), fn (Builder $query, string $term) => $query->search(['name', 'email'], $term))
            ->when($request->validated('role'), fn (Builder $query, string $role) => $query
                ->whereHas('roles', fn (Builder $query) => $query->where('name', $role)))
            ->when($request->has('is_active'), fn (Builder $query) => $query->where('is_active', $request->boolean('is_active')))
            ->orderBy('name')
            ->orderBy('id')
            ->paginate($request->validated('per_page', 20))
            ->withQueryString();

        return UserResource::collection($users);
    }

    /**
     * A new user has no roles, and so no access, until someone assigns them.
     */
    public function store(StoreUserRequest $request): UserResource
    {
        return new UserResource(User::query()->create([
            ...$request->validated(),
            'password' => Hash::make($request->validated('password')),
        ]));
    }

    public function show(User $user): UserResource
    {
        return new UserResource($user);
    }

    public function update(UpdateUserRequest $request, User $user, UpdateUser $updateUser): UserResource
    {
        return new UserResource($updateUser->handle($user, $request->validated()));
    }
}
