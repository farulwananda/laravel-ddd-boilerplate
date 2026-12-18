<?php

namespace App\Modules\Auth\Http\Client\Requests;

use Illuminate\Foundation\Http\FormRequest;

class GoogleLoginRequest extends FormRequest
{
    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'access_token' => ['required', 'string'],
            'device_name' => ['required', 'string', 'max:255'],
        ];
    }
}
