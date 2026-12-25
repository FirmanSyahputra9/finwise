<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\LoginApiRequest;
use App\Http\Requests\Api\V1\RegisterApiRequest;
use App\Http\Requests\Api\V1\ResendApiVerificationRequest;
use App\Http\Resources\ApiUserResource;
use App\Models\User;
use App\Notifications\ApiVerifyEmail;
use Database\Seeders\DefaultCategorySeeder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;

class AuthController extends Controller
{
    public function login(LoginApiRequest $request): JsonResponse
    {
        $data = $request->validated();

        $user = User::query()->where('email', $data['email'])->first();
        if (! $user || ! Hash::check($data['password'], $user->password)) {
            return $this->error(__('api.invalid_credentials'), 'invalid_credentials', 401);
        }

        if (! $user->hasVerifiedEmail()) {
            return $this->error(__('api.email_not_verified'), 'email_not_verified', 403);
        }

        $token = $user->createToken(
            $data['device_name'],
            ['*'],
            now()->addDays((int) config('api.token_expiration_days', 30)),
        );

        return response()->json([
            'data' => [
                'token' => $token->plainTextToken,
                'token_type' => 'Bearer',
                'expires_at' => $token->accessToken->expires_at->toISOString(),
                'user' => (new ApiUserResource($user))->resolve($request),
            ],
        ]);
    }

    public function register(RegisterApiRequest $request, DefaultCategorySeeder $categories): JsonResponse
    {
        $data = $request->validated();

        $user = User::query()->create([
            'name' => $data['name'],
            'email' => $data['email'],
            'password' => $data['password'],
        ]);
        $categories->seedFor($user);

        try {
            $user->notify(new ApiVerifyEmail);
        } catch (\Throwable $exception) {
            report($exception);
            Log::error('API verification email send failed', [
                'user_id' => $user->id,
                'recipient_domain' => substr(strrchr((string) $user->email, '@') ?: '', 1),
                'exception' => $exception::class,
            ]);
        }

        return response()->json([
            'data' => ['user' => (new ApiUserResource($user))->resolve($request)],
            'message' => __('api.registration_requires_verification'),
        ], 201);
    }

    public function logout(Request $request): JsonResponse
    {
        $request->user()->currentAccessToken()->delete();

        return response()->json(['data' => null], 200);
    }

    public function verifyEmail(Request $request, int $id, string $hash): JsonResponse
    {
        $user = User::query()->findOrFail($id);
        abort_unless(hash_equals(sha1($user->getEmailForVerification()), $hash), 403);

        if (! $user->hasVerifiedEmail()) {
            $user->markEmailAsVerified();
        }

        return response()->json(['data' => null, 'message' => __('api.email_verified')]);
    }

    public function me(Request $request): JsonResponse
    {
        return response()->json(['data' => (new ApiUserResource($request->user()))->resolve($request)]);
    }

    public function resendVerification(ResendApiVerificationRequest $request): JsonResponse
    {
        $data = $request->validated();
        $user = User::query()->where('email', $data['email'])->first();

        if ($user && ! $user->hasVerifiedEmail()) {
            $user->notify(new ApiVerifyEmail);
        }

        return response()->json(['data' => null, 'message' => __('api.verification_link_if_account_exists')], 202);
    }

    /** @param array<string, list<string>>|null $errors */
    private function error(string $message, string $code, int $status, ?array $errors = null): JsonResponse
    {
        return response()->json([
            'error' => [
                'message' => $message,
                'code' => $code,
                'errors' => $errors ?? (object) [],
            ],
        ], $status);
    }
}
