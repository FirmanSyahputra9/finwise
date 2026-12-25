<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Notifications\PendingEmailChangeNotification;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class ProfileSecurityController extends Controller
{
    private function authenticate(Request $request): User
    {
        $data = $request->validate(['current_password' => 'required|string|max:1024']);
        $user = $request->user();
        if (! Hash::check($data['current_password'], $user->password)) {
            throw ValidationException::withMessages(['current_password' => __('ui.password_incorrect')]);
        }

        return $user;
    }

    public function password(Request $request): JsonResponse
    {
        $user = $this->authenticate($request);
        $data = $request->validate(['password' => 'required|string|min:8|max:72|confirmed|different:current_password']);
        DB::transaction(function () use ($user, $data): void {
            $user->forceFill(['password' => Hash::make($data['password']), 'remember_token' => Str::random(60)])->save();
            $user->mobilePushTokens()->delete();
            $user->tokens()->delete();
        });
        Cache::forget('mobile-email:'.$user->id);

        return response()->json(['data' => ['reauthenticate' => true]]);
    }

    public function email(Request $request): JsonResponse
    {
        $user = $this->authenticate($request);
        $data = $request->validate(['email' => 'required|string|email|max:255']);
        $address = mb_strtolower($data['email']);
        abort_if(User::query()->whereRaw('LOWER(email) = ?', [$address])->exists(), 422);
        $token = Str::random(64);
        $key = 'mobile-email:'.$user->id;
        $url = URL::temporarySignedRoute('api.v1.email.confirm', now()->addHour(), ['id' => $user->id, 'token' => $token]);
        Cache::put($key, ['token' => $token, 'email' => $address, 'previous' => $user->email], now()->addHour());
        try {
            Notification::route('mail', $address)->notify(new PendingEmailChangeNotification($url));
        } catch (\Throwable $e) {
            Cache::forget($key);
            abort(503);
        }

        return response()->json(['data' => ['pending' => true]], 202);
    }

    public function cancel(Request $request): JsonResponse
    {
        Cache::forget('mobile-email:'.$request->user()->id);

        return response()->json(['data' => ['pending' => false]]);
    }

    public function confirm(int $id, string $token): JsonResponse
    {
        $key = 'mobile-email:'.$id;
        DB::transaction(function () use ($id, $token, $key): void {
            $user = User::query()->lockForUpdate()->findOrFail($id);
            $data = Cache::get($key);
            abort_unless(is_array($data) && hash_equals($data['token'], $token) && $data['previous'] === $user->email, 410);
            abort_if(User::query()->whereRaw('LOWER(email) = ?', [$data['email']])->exists(), 409);
            $user->forceFill(['email' => $data['email'], 'email_verified_at' => now()])->save();
            $user->mobilePushTokens()->delete();
            $user->tokens()->delete();
            Cache::forget($key);
        });

        return response()->json(['data' => ['changed' => true, 'reauthenticate' => true]]);
    }
}
