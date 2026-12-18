<?php

namespace App\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Validator;

abstract class Controller
{
    protected function validate(array $data, array $rules): true|JsonResponse
    {
        $validator = Validator::make($data, $rules);

        if ($validator->fails()) {
            return $this->failure(
                'Validation failed',
                422,
                $validator->errors()->toArray()
            );
        }

        return true;
    }

    /**
     * Return a failure response.
     */
    protected function failure(
        string $message = 'Operation failed',
        int $statusCode = 400,
        array $errors = []
    ): JsonResponse {
        return response()->json([
            'success' => false,
            'message' => $message,
            'errors' => $errors,
        ], $statusCode);
    }

    /**
     * Return a success response.
     *
     * @param mixed $data
     */
    protected function success(
        mixed $data = null,
        string $message = 'Operation successful',
        int $statusCode = 200
    ): JsonResponse {
        return response()->json([
            'success' => true,
            'message' => $message,
            'data' => $data,
        ], $statusCode);
    }

    protected function formatPaginatedResults(
        LengthAwarePaginator $result,
        $resource = null,
        ?callable $modifier = null
    ): array {
        $items = $result->items();
        if ($modifier) {
            $items = array_map($modifier, $items);
        }

        if ($resource) {
            $items = $resource::collection($items);
        }

        return [
            'current_page' => $result->currentPage(),
            'per_page' => $result->perPage(),
            'total' => $result->total(),
            'items' => $items,
        ];
    }

    protected function formatEsPaginatedResults(
        array $hits,
        $model,
        $resource,
        int $currentPage = 1,
        int $perPage = 10,
    ): array {
        $itemIds = [];

        foreach ($hits['hits'] as $document) {
            $itemIds[] = $document['_source']['id'];
        }

        $items = $resource::collection($model::find($itemIds)->sortBy(function ($model) use ($itemIds) {
            return array_search($model->id, $itemIds);
        }));

        return [
            'current_page' => $currentPage,
            'per_page' => $perPage,
            'total' => $hits['total']['value'],
            'items' => $items,
        ];
    }
}
