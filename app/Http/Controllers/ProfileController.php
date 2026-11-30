<?php

namespace App\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class ProfileController extends Controller
{
    public function update(Request $request): JsonResponse
    {
        $user = $request->user();

        $data = $this->validateOrFail($request, [
            'name' => ['required', 'string', 'max:100'],
            'address' => ['nullable', 'string', 'max:255'],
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
        if ($data instanceof JsonResponse) {
            return $data;
        }

        if (isset($data['password']) && strlen($data['password']) > 72) {
            return response()->json([
                'error' => 'Password maksimal 72 byte.',
                'errors' => ['password' => ['Password maksimal 72 byte.']],
            ], 422);
        }

        $updates = [
            'nama' => $data['name'],
            'email' => mb_strtolower($data['email'], 'UTF-8'),
            'telepon' => $data['phone'],
            'kecamatan' => $data['district'],
        ];

        if (array_key_exists('address', $data)) {
            $updates['alamat'] = $data['address'];
        }

        if (filled($data['password'] ?? null)) {
            $updates['password'] = $data['password'];
        }

        $user->update($updates);

        return response()->json(['data' => $this->formatUser($user)]);
    }
}
