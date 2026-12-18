<?php

namespace App\Modules\Auth\Http\Backoffice\Controllers;

use App\Modules\Auth\Domain\Models\User;
use App\Modules\Auth\Http\Backoffice\Resources\UserResource;
use App\Shared\Http\ApiResource;
use App\Shared\Http\Controller;
use Illuminate\Http\Request;

class UserController extends Controller
{
    /**
     * Filters: `search` (name or email), `role` (role name).
     */
    public function index(Request $request): ApiResource
    {
        $users = User::query()
            ->with('roles')
            ->when($request->string('search')->trim()->toString(), fn ($query, string $search) => $query->where(
                fn ($query) => $query->where('name', 'like', "%{$search}%")->orWhere('email', 'like', "%{$search}%"),
            ))
            ->when($request->string('role')->toString(), fn ($query, string $role) => $query->role($role))
            ->latest('id')
            ->paginate(min($request->integer('per_page', 15), 100));

        return $this->paginated($users, UserResource::class);
    }

    public function show(User $user): ApiResource
    {
        return ApiResource::make(['data' => UserResource::make($user->load('roles'))]);
    }
}
