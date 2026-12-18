<?php

namespace App\Http\Controllers\Api\V1\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\RegisterRequest;
use App\Http\Resources\UserResource;
use App\Http\Services\AuthService;
use App\Traits\Loggable;
use Illuminate\Http\JsonResponse;

class RegisterController extends Controller
{
    use Loggable;

    public function __construct(private readonly AuthService $authService)
    {
    }

    /**
     * Register a new user and return an access token.
     */
    public function __invoke(RegisterRequest $request): JsonResponse
    {
        try {
            $result = $this->authService->register($request->validated());

            return $this->success([
                'user' => (new UserResource($result['user']))->resolve(),
                'access_token' => $result['access_token'],
                'token_type' => 'Bearer',
            ], statusCode: 201);
            // @codeCoverageIgnoreStart
        } catch (\Throwable $e) {
            $this->error($e->getMessage());
            return $this->failure(__('common.errors.something_went_wrong'), 500);
        }
        // @codeCoverageIgnoreEnd
    }
}
