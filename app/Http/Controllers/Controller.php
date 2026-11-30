<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Contracts\Validation\Validator as ValidatorContract;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

abstract class Controller
{
    protected function validateOrFail(Request $request, array $rules): array|JsonResponse
    {
        $validator = Validator::make($request->all(), $rules);

        return $validator->fails()
            ? $this->validationError($validator)
            : $validator->validated();
    }

    protected function validationError(ValidatorContract $validator): JsonResponse
    {
        return response()->json([
            'error' => $validator->errors()->first(),
            'errors' => $validator->errors(),
        ], 422);
    }

    protected function formatUser(User $user): array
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
