<?php

namespace App\Support;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\ResourceCollection;

final class ApiResponse
{
    /**
     * @param  array<string, mixed>  $extra
     */
    public static function success(
        mixed $data = null,
        string $message = 'OK',
        int $status = 200,
        array $extra = []
    ): JsonResponse {
        $payload = ['success' => true, 'message' => $message];

        if ($data !== null) {
            $payload['data'] = $data;
        }

        return response()->json(array_merge($payload, $extra), $status);
    }

    public static function paginated(
        ResourceCollection $collection,
        string $message = 'OK',
        int $status = 200
    ): JsonResponse {
        $response = $collection->response()->getData(true);

        return response()->json([
            'success' => true,
            'message' => $message,
            'data' => $response['data'] ?? [],
            'meta' => $response['meta'] ?? null,
            'links' => $response['links'] ?? null,
        ], $status);
    }

    /**
     * @param  array<string, mixed>|null  $errors
     * @param  array<string, mixed>  $extra
     */
    public static function error(
        string $message,
        ?array $errors = null,
        int $status = 422,
        array $extra = []
    ): JsonResponse {
        $payload = ['success' => false, 'message' => $message];

        if ($errors !== null) {
            $payload['errors'] = $errors;
        }

        return response()->json(array_merge($payload, $extra), $status);
    }
}
