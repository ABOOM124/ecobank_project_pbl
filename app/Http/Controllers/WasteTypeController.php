<?php

namespace App\Http\Controllers;

use App\Models\WasteType;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

/**
 * Controller API CRUD daftar harga dan jenis sampah (/api/prices).
 */
class WasteTypeController extends Controller
{
    /**
     * Mengembalikan seluruh jenis sampah aktif terurut berdasarkan kategori dan nama (GET /api/prices).
     */
    public function index(): JsonResponse
    {
        $daftarSampah = WasteType::query()
            ->where('aktif', true)
            ->orderBy('kategori')
            ->orderBy('nama_sampah')
            ->get()
            ->map(fn (WasteType $item): array => $this->present($item));

        return response()->json(['data' => $daftarSampah]);
    }

    /**
     * Menambahkan jenis sampah baru jika belum ada kombinasi kategori & nama yang sama (POST /api/prices).
     */
    public function store(Request $request): JsonResponse
    {
        $data = $this->validasiInput($request);
        if ($data instanceof JsonResponse) {
            return $data;
        }

        $sudahAda = WasteType::query()
            ->where('kategori', $data['category'])
            ->where('nama_sampah', $data['name'])
            ->exists();

        if ($sudahAda) {
            return response()->json(['error' => 'Jenis sampah tersebut sudah terdaftar.'], 409);
        }

        $item = WasteType::create([
            'nama_sampah' => $data['name'],
            'kategori' => $data['category'],
            'harga_per_kg' => $data['price'],
            'aktif' => true,
        ]);

        return response()->json(['data' => $this->present($item)], 201);
    }

    /**
     * Memperbarui nama, kategori, atau harga jenis sampah tertentu (PUT /api/prices/{id}).
     */
    public function update(Request $request, int $id): JsonResponse
    {
        $item = WasteType::where('aktif', true)->find($id);
        if (! $item) {
            return response()->json(['error' => 'Jenis sampah tidak ditemukan.'], 404);
        }

        $data = $this->validasiInput($request);
        if ($data instanceof JsonResponse) {
            return $data;
        }

        $duplikat = WasteType::query()
            ->where('kategori', $data['category'])
            ->where('nama_sampah', $data['name'])
            ->whereKeyNot($item->id_sampah)
            ->exists();

        if ($duplikat) {
            return response()->json(['error' => 'Jenis sampah tersebut sudah terdaftar.'], 409);
        }

        $item->update([
            'nama_sampah' => $data['name'],
            'kategori' => $data['category'],
            'harga_per_kg' => $data['price'],
        ]);

        return response()->json(['data' => $this->present($item)]);
    }

    /**
     * Menghapus jenis sampah secara aman jika belum pernah digunakan di transaksi (DELETE /api/prices/{id}).
     */
    public function destroy(int $id): JsonResponse
    {
        return DB::transaction(function () use ($id): JsonResponse {
            $item = WasteType::where('aktif', true)->lockForUpdate()->find($id);
            if (! $item) {
                return response()->json(['error' => 'Jenis sampah tidak ditemukan.'], 404);
            }

            // Jangan hapus jenis sampah yang sudah pernah masuk transaksi agar riwayat tetap utuh.
            $jumlahDipakai = DB::table('detail_transaksi')->where('id_sampah', $id)->count();
            if ($jumlahDipakai > 0) {
                return response()->json([
                    'error' => "{$item->nama_sampah} tidak dapat dihapus karena sudah dipakai {$jumlahDipakai} transaksi. Riwayat transaksi harus dipertahankan.",
                ], 409);
            }

            $item->delete();

            return response()->json(['data' => ['id' => $id, 'deleted' => true]]);
        });
    }

    /**
     * Memvalidasi payload tambah/ubah jenis sampah (nama, kategori yang diizinkan, harga > 0).
     */
    private function validasiInput(Request $request): array|JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'name' => ['required', 'string', 'max:80'],
            'category' => ['required', Rule::in(config('ecobank.kategori_sampah'))],
            'price' => ['required', 'integer', 'min:1'],
        ]);

        return $validator->fails()
            ? $this->validationError($validator)
            : $validator->validated();
    }

    /**
     * Memformat model WasteType menjadi struktur JSON standar untuk frontend.
     */
    private function present(WasteType $item): array
    {
        return [
            'id' => (int) $item->id_sampah,
            'name' => $item->nama_sampah,
            'category' => $item->kategori,
            'price' => (int) $item->harga_per_kg,
        ];
    }
}
