<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * @method static mixed attempt(array $credentials)
 * @method static mixed login(\Illuminate\Contracts\Auth\Authenticatable $user)
 * @method static void logout()
 * @method static string refresh()
 * @method static \Illuminate\Contracts\Auth\Authenticatable|null user()
 */
class AuthController extends Controller
{
    /**
     * @return \Tymon\JWTAuth\JWTGuard
     */
    private function guard()
    {
        /** @var \Tymon\JWTAuth\JWTGuard $guard */
        $guard = Auth::guard('api');
        return $guard;
    }

    /**
     * Register a new tenant + admin user.
     */
    public function register(Request $request): JsonResponse
    {
        $data = $request->validate([
            'tenant_name' => 'required|string|max:255',
            'name'        => 'required|string|max:255',
            'email'       => 'required|email|unique:users,email',
            'password'    => 'required|string|min:8|confirmed',
        ]);

        $tenant = Tenant::create([
            'name' => $data['tenant_name'],
            'slug' => Str::slug($data['tenant_name']) . '-' . Str::random(6),
            'plan' => 'free',
        ]);

        $user = User::create([
            'tenant_id' => $tenant->id,
            'name'      => $data['name'],
            'email'     => $data['email'],
            'password'  => Hash::make($data['password']),
        ]);

        $user->assignRole('admin');

        $token = $this->guard()->login($user);

        return response()->json([
            'token'  => $token,
            'user'   => $user,
            'tenant' => $tenant,
        ], 201);
    }

    /**
     * Login and return JWT token.
     */
    public function login(Request $request): JsonResponse
    {
        $credentials = $request->validate([
            'email'    => 'required|email',
            'password' => 'required|string',
        ]);

        $token = $this->guard()->attempt($credentials);

        if (!$token) {
            return response()->json(['message' => 'Invalid credentials'], 401);
        }

        /** @var User $user */
        $user = $this->guard()->user();

        if (!$user->is_active) {
            return response()->json(['message' => 'Account is deactivated'], 403);
        }

        return response()->json([
            'token'      => $token,
            'token_type' => 'bearer',
            'expires_in' => config('jwt.ttl') * 60,
            'user'       => $user->load('tenant'),
        ]);
    }

    public function me(): JsonResponse
    {
        /** @var User $user */
        $user = $this->guard()->user();

        return response()->json($user->load('tenant', 'roles'));
    }

    public function logout(): JsonResponse
    {
        $this->guard()->logout();

        return response()->json(['message' => 'Logged out successfully']);
    }

    public function refresh(): JsonResponse
    {
        $token = $this->guard()->refresh();

        return response()->json(['token' => $token]);
    }
}
