<?php

declare(strict_types=1);

namespace App\Traits;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Http\Resources\Json\ResourceCollection;

/**
 * Trait for consistent API response formatting.
 */
trait ApiResponseTrait
{
    /**
     * Return a success response.
     *
     * @param mixed $data Response data
     * @param string $message Success message
     * @param int $code HTTP status code
     */
    protected function success(mixed $data = null, string $message = 'Success', int $code = 200): JsonResponse
    {
        return response()->json([
            'success' => true,
            'message' => $message,
            'data' => $data,
        ], $code);
    }

    /**
     * Return an error response.
     *
     * @param string $message Error message
     * @param mixed $errors Error details
     * @param int $code HTTP status code
     */
    protected function error(string $message = 'Error', mixed $errors = null, int $code = 400): JsonResponse
    {
        $response = [
            'success' => false,
            'message' => $message,
        ];

        if ($errors !== null) {
            $response['errors'] = $errors;
        }

        return response()->json($response, $code);
    }

    /**
     * Return a paginated resource response.
     *
     * @param ResourceCollection $resource Paginated resource collection
     * @param string $message Success message
     */
    protected function paginated(ResourceCollection $resource, string $message = 'Success'): JsonResponse
    {
        return response()->json([
            'success' => true,
            'message' => $message,
            'data' => $resource->resolve(request()),
            'meta' => [
                'current_page' => $resource->resource->currentPage(),
                'last_page' => $resource->resource->lastPage(),
                'per_page' => $resource->resource->perPage(),
                'total' => $resource->resource->total(),
                'from' => $resource->resource->firstItem(),
                'to' => $resource->resource->lastItem(),
            ],
        ]);
    }
}
