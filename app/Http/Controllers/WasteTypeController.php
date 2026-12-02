<?php

namespace App\Http\Controllers;

use App\Models\WasteType;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class WasteTypeController extends Controller
{
    public function index(Request $request): View
    {
        $search = trim((string) $request->query('q', ''));

        $allItems = WasteType::where('aktif', true)
            ->orderBy('kategori')
            ->orderBy('nama_sampah')
            ->get();

        $keyword = mb_strtolower($search, 'UTF-8');
        $filteredItems = $keyword === ''
            ? $allItems
            : $allItems->filter(function (WasteType $item) use ($keyword): bool {
                $haystack = mb_strtolower("{$item->nama_sampah} {$item->kategori}", 'UTF-8');

                return str_contains($haystack, $keyword);
            })->values();

        return view('admin.prices', [
            'totalActiveCount' => $allItems->count(),
            'allCountsByCategory' => $allItems->groupBy('kategori')->map->count(),
            'itemsByCategory' => $filteredItems->groupBy('kategori'),
            'search' => $search,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validateWasteType($request);

        if ($this->isDuplicate($data['category'], $data['name'])) {
            return redirect()->route('admin.prices')
                ->withErrors(['name' => 'Jenis sampah tersebut sudah terdaftar.'])
                ->withInput();
        }

        $item = WasteType::create([
            'nama_sampah' => $data['name'],
            'kategori' => $data['category'],
            'harga_per_kg' => $data['price'],
            'aktif' => true,
        ]);

        return redirect()->route('admin.prices')->with(
            'success',
            "{$item->nama_sampah} disimpan dengan harga Rp ".number_format((int) $item->harga_per_kg, 0, ',', '.').'/kg.',
        );
    }

    public function update(Request $request, int $id): RedirectResponse
    {
        $item = WasteType::where('aktif', true)->find($id);
        if (! $item) {
            abort(404);
        }

        $data = $this->validateWasteType($request);

        if ($this->isDuplicate($data['category'], $data['name'], $item->id_sampah)) {
            return redirect()->route('admin.prices')
                ->withErrors(['name' => 'Jenis sampah tersebut sudah terdaftar.'])
                ->withInput();
        }

        $item->update([
            'nama_sampah' => $data['name'],
            'kategori' => $data['category'],
            'harga_per_kg' => $data['price'],
        ]);

        return redirect()->route('admin.prices')->with(
            'success',
            "{$item->nama_sampah} disimpan dengan harga Rp ".number_format((int) $item->harga_per_kg, 0, ',', '.').'/kg.',
        );
    }

    public function destroy(int $id): RedirectResponse
    {
        $result = DB::transaction(function () use ($id): array {
            $item = WasteType::where('aktif', true)->lockForUpdate()->find($id);
            if (! $item) {
                abort(404);
            }

            $usedCount = DB::table('detail_transaksi')->where('id_sampah', $id)->count();
            if ($usedCount > 0) {
                return [
                    'error' => "{$item->nama_sampah} tidak dapat dihapus karena sudah dipakai {$usedCount} transaksi. Riwayat transaksi harus dipertahankan.",
                ];
            }

            $name = $item->nama_sampah;
            $item->delete();

            return ['deletedName' => $name];
        });

        if (isset($result['error'])) {
            return redirect()->route('admin.prices')
                ->withErrors(['price' => $result['error']]);
        }

        return redirect()->route('admin.prices')
            ->with('success', "{$result['deletedName']} berhasil dihapus.");
    }

    private function validateWasteType(Request $request): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'max:80'],
            'category' => ['required', Rule::in(config('ecobank.kategori_sampah'))],
            'price' => ['required', 'integer', 'min:1', 'max:10000000'],
        ]);
    }

    private function isDuplicate(string $category, string $name, ?int $ignoreId = null): bool
    {
        return WasteType::where('kategori', $category)
            ->where('nama_sampah', $name)
            ->when($ignoreId !== null, fn ($q) => $q->whereKeyNot($ignoreId))
            ->exists();
    }
}
