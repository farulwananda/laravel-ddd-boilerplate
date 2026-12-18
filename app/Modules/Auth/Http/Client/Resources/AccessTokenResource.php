<?php

namespace App\Modules\Auth\Http\Client\Resources;

use App\Modules\Auth\Application\Data\TokenPairData;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @property TokenPairData $resource
 */
class AccessTokenResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'token_type' => 'Bearer',
            'access_token' => $this->resource->accessToken,
            'access_token_expires_at' => $this->resource->accessTokenExpiresAt->toIso8601String(),
            'expires_in' => $this->resource->accessTokenExpiresAt->getTimestamp() - now()->getTimestamp(),
            'refresh_token' => $this->resource->refreshToken,
            'refresh_token_expires_at' => $this->resource->refreshTokenExpiresAt->toIso8601String(),
            'user' => UserResource::make($this->resource->user),
        ];
    }
}
