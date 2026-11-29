<?php

namespace App\Http\Controllers;

use Illuminate\Contracts\Validation\Validator;
use Illuminate\Http\JsonResponse;

/**
 * Base controller untuk seluruh controller web dan API EcoBank.
 */
abstract class Controller
{
    /**
     * Format respons error validasi agar konsisten di semua API controller.
     */
    protected function validationError(Validator $validator): JsonResponse
    {
        return response()->json([
            'error' => $validator->errors()->first(),
            'errors' => $validator->errors(),
        ], 422);
    }
}
