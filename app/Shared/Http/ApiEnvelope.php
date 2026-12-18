<?php

namespace App\Shared\Http;

use Illuminate\Http\JsonResponse;

/**
 * Single writer of the `{code, success, message, ...body, server_time}` response envelope:
 * error responses and every ApiResource response go through envelope().
 * DOKU webhooks are the exception: they answer in DOKU's own format.
 */
final class ApiEnvelope
{
    /**
     * @param  array<string, mixed>|null  $data
     * @param  array<string, string>  $headers
     */
    public static function error(int $code, string $message, ?array $data = null, array $headers = []): JsonResponse
    {
        $body = $data !== null ? ['data' => $data] : [];

        return response()->json(self::envelope($code, false, $message, $body), $code, $headers);
    }

    /**
     * @param  array<string, mixed>  $body  Keys placed between `message` and `server_time`, in order.
     * @return array<string, mixed>
     */
    public static function envelope(int $code, bool $success, string $message, array $body): array
    {
        return ['code' => $code, 'success' => $success, 'message' => $message, ...$body, 'server_time' => now()->toDateTimeString()];
    }
}
