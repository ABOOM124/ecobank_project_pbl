<?php

namespace App\Http\Controllers;

use App\Models\WasteType;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class WasteTypeController extends Controller
{
    public function index(): JsonResponse
    {
        $items = WasteType::where('aktif', true)
            ->orderBy('kategori')
            ->orderBy('nama_sampah')
            ->get()
            ->map(fn (WasteType $item): array => $this->present($item));

        return response()->json(['data' => $items]);
    }

    public function store(Request $request): JsonResponse
    {
        $data = $this->validateWasteType($request);
        if ($data instanceof JsonResponse) {
            return $data;
        }

        if ($this->isDuplicate($data['category'], $data['name'])) {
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

    public function update(Request $request, int $id): JsonResponse
    {
        $item = WasteType::where('aktif', true)->find($id);
        if (! $item) {
            return response()->json(['error' => 'Jenis sampah tidak ditemukan.'], 404);
        }

        $data = $this->validateWasteType($request);
        if ($data instanceof JsonResponse) {
            return $data;
        }

        if ($this->isDuplicate($data['category'], $data['name'], $item->id_sampah)) {
            return response()->json(['error' => 'Jenis sampah tersebut sudah terdaftar.'], 409);
        }

        $item->update([
            'nama_sampah' => $data['name'],
            'kategori' => $data['category'],
            'harga_per_kg' => $data['price'],
        ]);

        return response()->json(['data' => $this->present($item)]);
    }

    public function destroy(int $id): JsonResponse
    {
        return DB::transaction(function () use ($id): JsonResponse {
            $item = WasteType::where('aktif', true)->lockForUpdate()->find($id);
            if (! $item) {
                return response()->json(['error' => 'Jenis sampah tidak ditemukan.'], 404);
            }

            $usedCount = DB::table('detail_transaksi')->where('id_sampah', $id)->count();
            if ($usedCount > 0) {
                return response()->json([
                    'error' => "{$item->nama_sampah} tidak dapat dihapus karena sudah dipakai {$usedCount} transaksi. Riwayat transaksi harus dipertahankan.",
                ], 409);
            }

            $item->delete();

            return response()->json(['data' => ['id' => $id, 'deleted' => true]]);
        });
    }

    private function validateWasteType(Request $request): array|JsonResponse
    {
        return $this->validateOrFail($request, [
            'name' => ['required', 'string', 'max:80'],
            'category' => ['required', Rule::in(config('ecobank.kategori_sampah'))],
            'price' => ['required', 'integer', 'min:1'],
        ]);
    }

    private function isDuplicate(string $category, string $name, ?int $ignoreId = null): bool
    {
        return WasteType::where('kategori', $category)
            ->where('nama_sampah', $name)
            ->when($ignoreId !== null, fn ($q) => $q->whereKeyNot($ignoreId))
            ->exists();
    }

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
