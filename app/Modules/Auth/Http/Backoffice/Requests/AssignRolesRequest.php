<?php

namespace App\Modules\Auth\Http\Backoffice\Requests;

use App\Modules\Auth\Domain\Enums\Role;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class AssignRolesRequest extends FormRequest
{
    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'roles' => ['present', 'array'],
            'roles.*' => ['distinct', Rule::enum(Role::class)],
        ];
    }

    /**
     * @return list<Role>
     */
    public function roles(): array
    {
        return array_values(array_map(fn (string $role): Role => Role::from($role), $this->validated('roles')));
    }
}
