<?php

namespace App\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

/**
 * Controller API pembaruan profil akun (digunakan oleh admin maupun anggota).
 */
class ProfileController extends Controller
{
    /**
     * Memvalidasi dan menyimpan perubahan profil serta password opsional (PUT /api/profile).
     */
    public function update(Request $request): JsonResponse
    {
        $user = $request->user();

        $validator = Validator::make($request->all(), [
            'name' => ['required', 'string', 'max:100'],
            'address' => ['sometimes', 'nullable', 'string', 'max:255'],
            'email' => [
                'required',
                'email',
                'max:254',
                Rule::unique('pengguna', 'email')->ignore($user->id_pengguna, 'id_pengguna'),
            ],
            'phone' => ['required', 'string', 'min:8', 'max:20', 'regex:/^[0-9+() -]{8,20}$/'],
            'district' => ['required', Rule::in(config('ecobank.kecamatan'))],
            'password' => ['nullable', 'string', 'min:8', 'max:72'],
            'currentPassword' => ['required_with:password', 'current_password'],
        ]);

        if ($validator->fails()) {
            return $this->validationError($validator);
        }

        $data = $validator->validated();

        // Pastikan panjang password tidak melewati batas 72 byte algoritma Bcrypt.
        if (isset($data['password']) && strlen($data['password']) > 72) {
            return response()->json([
                'error' => 'Password maksimal 72 byte.',
                'errors' => ['password' => ['Password maksimal 72 byte.']],
            ], 422);
        }

        $pembaruan = [
            'nama' => $data['name'],
            'email' => mb_strtolower($data['email'], 'UTF-8'),
            'telepon' => $data['phone'],
            'kecamatan' => $data['district'],
        ];

        if (array_key_exists('address', $data)) {
            $pembaruan['alamat'] = $data['address'];
        }

        if (filled($data['password'] ?? null)) {
            $pembaruan['password'] = $data['password'];
        }

        $user->update($pembaruan);

        return response()->json(['data' => [
            'id' => (int) $user->id_pengguna,
            'name' => $user->nama,
            'address' => $user->alamat,
            'email' => $user->email,
            'phone' => $user->telepon,
            'district' => $user->kecamatan,
            'role' => $user->peran,
        ]]);
    }
}
