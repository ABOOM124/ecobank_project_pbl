<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

/**
 * Controller API autentikasi EcoBank (cek sesi login, masuk, daftar akun baru, dan keluar).
 */
class AuthController extends Controller
{
    /**
     * Mengembalikan data profil pengguna yang sedang login (GET /api/auth/me).
     */
    public function me(Request $request): JsonResponse
    {
        $user = $request->user();

        return $user
            ? response()->json(['data' => $this->publicUser($user)])
            : response()->json(['error' => 'Silakan masuk ke akun EcoBank terlebih dahulu.'], 401);
    }

    /**
     * Dispatcher utama endpoint POST /api/auth berdasarkan field `action` (login, register, logout).
     */
    public function handle(Request $request): JsonResponse
    {
        return match ($request->input('action')) {
            'login' => $this->login($request),
            'register' => $this->register($request),
            'logout' => $this->logout($request),
            default => response()->json(['error' => 'Aksi autentikasi tidak valid.'], 422),
        };
    }

    /**
     * Memverifikasi email dan password lalu membuat sesi login Laravel.
     */
    private function login(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'email' => ['required', 'email', 'max:254'],
            'password' => ['required', 'string'],
            'remember' => ['sometimes', 'boolean'],
        ]);

        if ($validator->fails()) {
            return $this->validationError($validator);
        }

        $data = $validator->validated();
        $email = mb_strtolower($data['email'], 'UTF-8');
        $user = User::where('email', $email)->first();

        if (! $user || ! Hash::check($data['password'], $user->password)) {
            return response()->json(['error' => 'Email atau password tidak sesuai.'], 401);
        }

        Auth::login($user, (bool) ($data['remember'] ?? false));
        $request->session()->regenerate();

        return response()->json(['data' => $this->publicUser($user)]);
    }

    /**
     * Mendaftarkan akun anggota baru (`peran = pengguna`) dan langsung meloginkannya.
     */
    private function register(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'name' => ['required', 'string', 'max:100'],
            'address' => ['sometimes', 'nullable', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:254', 'unique:pengguna,email'],
            'phone' => ['required', 'string', 'min:8', 'max:20', 'regex:/^[0-9+() -]{8,20}$/'],
            'district' => ['required', Rule::in(config('ecobank.kecamatan'))],
            'password' => ['required', 'string', 'min:8', 'max:72'],
        ]);

        if ($validator->fails()) {
            return $this->validationError($validator);
        }

        $data = $validator->validated();

        // Bcrypt hanya membaca maksimal 72 byte (penting untuk karakter non-ASCII).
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

        return response()->json(['data' => $this->publicUser($user)], 201);
    }

    /**
     * Mengakhiri sesi pengguna, menghapus data sesi, dan meregenerasi CSRF token.
     */
    private function logout(Request $request): JsonResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return response()->json(['data' => ['loggedOut' => true]]);
    }

    /**
     * Memformat data model User menjadi payload JSON publik yang aman untuk frontend.
     */
    private function publicUser(User $user): array
    {
        return [
            'id' => (int) $user->id_pengguna,
            'name' => $user->nama,
            'address' => $user->alamat,
            'email' => $user->email,
            'phone' => $user->telepon,
            'district' => $user->kecamatan,
            'role' => $user->peran,
        ];
    }
}
