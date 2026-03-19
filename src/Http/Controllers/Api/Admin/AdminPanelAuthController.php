<?php

namespace Systha\adminpanel\Http\Controllers\Api\Admin;



use Illuminate\Contracts\Auth\Authenticatable as AuthenticatableContract;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Hash;
use Systha\Core\Models\Admin;
use Systha\adminpanel\Support\JwtService;

class AdminPanelAuthController extends Controller
{
    public function __construct(private readonly JwtService $jwtService)
    {
    }

    public function login(Request $request): JsonResponse
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        $user = $this->resolveUserByEmail($credentials['email']);
        if (!$user || !Hash::check($credentials['password'], (string) $user->password)) {
            return response()->json([
                'message' => 'Invalid email or password.',
            ], 401);
        }

        $tokenData = $this->jwtService->issueToken($user);

        return response()->json([
            'data' => [
                'token_type' => 'Bearer',
                'access_token' => $tokenData['token'],
                'expires_in' => $tokenData['expires_in'],
                'expires_at' => $tokenData['expires_at'],
                'user' => [
                    'id' => $user->getAuthIdentifier(),
                    'name' => $user->name,
                    'email' => $user->email,
                ],
            ],
        ]);
    }

    public function me(Request $request): JsonResponse
    {
        $user = $request->user();

        return response()->json([
            'data' => [
                'user' => [
                    'id' => $user?->getAuthIdentifier(),
                    'name' => $user?->name,
                    'email' => $user?->email,
                ],
            ],
        ]);
    }

    public function logout(): JsonResponse
    {
        return response()->json([
            'message' => 'Logged out.',
        ]);
    }

    private function resolveUserByEmail(string $email): ?AuthenticatableContract
    {
        $userModel = (string) config('adminpanel.auth.user_model', Admin::class);
        if (!class_exists($userModel)) {
            return null;
        }

        $user = $userModel::query()
            ->where('email', $email)
            ->where('is_active', true)
            ->first();
        if (!$user instanceof AuthenticatableContract) {
            return null;
        }

        return $user;
    }
}
