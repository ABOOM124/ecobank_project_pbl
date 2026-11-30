<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;

class AuthController extends Controller
{
    public function me(Request $request): JsonResponse
    {
        $user = $request->user();

        return $user
            ? response()->json(['data' => $this->formatUser($user)])
            : response()->json(['error' => 'Silakan masuk ke akun EcoBank terlebih dahulu.'], 401);
    }

    public function handle(Request $request): JsonResponse
    {
        return match ($request->input('action')) {
            'login' => $this->login($request),
            'register' => $this->register($request),
            'logout' => $this->logout($request),
            default => response()->json(['error' => 'Aksi autentikasi tidak valid.'], 422),
        };
    }

    private function login(Request $request): JsonResponse
    {
        $data = $this->validateOrFail($request, [
            'email' => ['required', 'email', 'max:254'],
            'password' => ['required', 'string'],
            'remember' => ['boolean'],
        ]);
        if ($data instanceof JsonResponse) {
            return $data;
        }

        $email = mb_strtolower($data['email'], 'UTF-8');
        $user = User::where('email', $email)->first();

        if (! $user || ! Hash::check($data['password'], $user->password)) {
            return response()->json(['error' => 'Email atau password tidak sesuai.'], 401);
        }

        Auth::login($user, (bool) ($data['remember'] ?? false));
        $request->session()->regenerate();

        return response()->json(['data' => $this->formatUser($user)]);
    }

    private function register(Request $request): JsonResponse
    {
        $data = $this->validateOrFail($request, [
            'name' => ['required', 'string', 'max:100'],
            'address' => ['nullable', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:254', 'unique:pengguna,email'],
            'phone' => ['required', 'string', 'min:8', 'max:20', 'regex:/^[0-9+() -]{8,20}$/'],
            'district' => ['required', Rule::in(config('ecobank.kecamatan'))],
            'password' => ['required', 'string', 'min:8', 'max:72'],
        ]);
        if ($data instanceof JsonResponse) {
            return $data;
        }

        if (strlen($data['password']) > 72) {
            return response()->json([
                'error' => 'Password maksimal 72 byte.',
                'errors' => ['password' => ['Password maksimal 72 byte.']],
            ], 422);
        }

        $user = User::create([
            'nama' => $data['name'],
            'alamat' => $data['address'] ?? $data['district'],
            'email' => mb_strtolower($data['email'], 'UTF-8'),
            'telepon' => $data['phone'],
            'kecamatan' => $data['district'],
            'password' => $data['password'],
            'peran' => 'pengguna',
        ]);

        Auth::login($user);
        $request->session()->regenerate();

        return response()->json(['data' => $this->formatUser($user)], 201);
    }

    private function logout(Request $request): JsonResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return response()->json(['data' => ['loggedOut' => true]]);
    }
}
