<?php

namespace App\Services;

use App\Support\FormatAngka;
use Illuminate\Support\Facades\DB;

/**
 * Menyusun papan peringkat kontributor dan jenis sampah terbanyak untuk bulan berjalan.
 * Hanya menghitung transaksi yang sudah disetujui (`approved`) dengan berat lebih dari 0 kg.
 */
class MonthlyRankingService
{
    /**
     * Membangun data peringkat 100 kontributor teratas, 4 material terbanyak,
     * serta posisi peringkat milik `$idPengguna` (jika diberikan) pada bulan berjalan.
     */
    public function build(?int $idPengguna = null): array
    {
        $awalBulan = now()->startOfMonth();
        $akhirBulan = $awalBulan->copy()->addMonth();

        // Ambil total berat per anggota dari transaksi yang sudah disetujui pada bulan ini.
        $semuaKontributor = DB::table('transaksi')
            ->join('pengguna', 'pengguna.id_pengguna', '=', 'transaksi.id_pengguna')
            ->join('detail_transaksi', 'detail_transaksi.id_transaksi', '=', 'transaksi.id_transaksi')
            ->whereNotExists(function ($query): void {
                $query->select(DB::raw(1))
                    ->from('pengurus')
                    ->whereColumn('pengurus.id_pengguna', 'pengguna.id_pengguna')
                    ->where('pengurus.aktif', true);
            })
            ->where('transaksi.status', 'approved')
            ->where('transaksi.tanggal', '>=', $awalBulan)
            ->where('transaksi.tanggal', '<', $akhirBulan)
            ->select(
                'pengguna.id_pengguna AS id',
                'pengguna.nama AS nama',
                DB::raw('SUM(detail_transaksi.berat_kg) AS total_berat'),
            )
            ->groupBy('pengguna.id_pengguna', 'pengguna.nama')
            ->havingRaw('SUM(detail_transaksi.berat_kg) > 0')
            ->orderByDesc('total_berat')
            ->orderBy('pengguna.nama')
            ->get();

        $totalKontributor = $semuaKontributor->count();
        $totalBeratBulanIni = 0.0;
        $dataUserSaatIni = null;

        foreach ($semuaKontributor as $baris) {
            $totalBeratBulanIni += (float) $baris->total_berat;
            if ($idPengguna !== null && (int) $baris->id === $idPengguna) {
                $dataUserSaatIni = $baris;
            }
        }

        // Batasi tampilan papan peringkat ke 100 kontributor teratas.
        $daftarPeringkat = collect();
        $podiumTeratas = [];
        $peringkatUser = null;
        $nomorUrut = 0;

        foreach ($semuaKontributor as $baris) {
            if ($nomorUrut >= 100) {
                break;
            }
            $nomorUrut++;

            $nama = trim((string) $baris->nama);
            if ($nama === '') {
                $nama = 'Kontributor';
            }
            $berat = (float) $baris->total_berat;

            $item = [
                'id' => (int) $baris->id,
                'peringkat' => $nomorUrut,
                'nama' => $nama,
                'inisial' => mb_strtoupper(mb_substr($nama, 0, 1)),
                'berat' => $berat,
                'labelBerat' => FormatAngka::berat($berat),
            ];

            $daftarPeringkat->push($item);

            if ($nomorUrut <= 3) {
                $podiumTeratas[$nomorUrut] = $item;
            }
            if ($idPengguna !== null && (int) $baris->id === $idPengguna) {
                $peringkatUser = $nomorUrut;
            }
        }

        // Ambil 4 jenis sampah paling banyak terkumpul dari setoran disetujui bulan ini.
        $semuaMaterial = DB::table('transaksi')
            ->join('pengguna', 'pengguna.id_pengguna', '=', 'transaksi.id_pengguna')
            ->join('detail_transaksi', 'detail_transaksi.id_transaksi', '=', 'transaksi.id_transaksi')
            ->join('jenis_sampah', 'jenis_sampah.id_sampah', '=', 'detail_transaksi.id_sampah')
            ->whereNotExists(function ($query): void {
                $query->select(DB::raw(1))
                    ->from('pengurus')
                    ->whereColumn('pengurus.id_pengguna', 'pengguna.id_pengguna')
                    ->where('pengurus.aktif', true);
            })
            ->where('transaksi.status', 'approved')
            ->where('transaksi.tanggal', '>=', $awalBulan)
            ->where('transaksi.tanggal', '<', $akhirBulan)
            ->select(
                'jenis_sampah.id_sampah',
                'jenis_sampah.nama_sampah AS nama',
                DB::raw('SUM(detail_transaksi.berat_kg) AS total_berat'),
            )
            ->groupBy('jenis_sampah.id_sampah', 'jenis_sampah.nama_sampah')
            ->havingRaw('SUM(detail_transaksi.berat_kg) > 0')
            ->orderByDesc('total_berat')
            ->orderBy('jenis_sampah.nama_sampah')
            ->get();

        $jumlahMaterial = $semuaMaterial->count();
        $peringkatSampah = collect();
        foreach ($semuaMaterial->take(4) as $baris) {
            $berat = (float) $baris->total_berat;
            $peringkatSampah->push([
                'nama' => $baris->nama,
                'berat' => $berat,
                'labelBerat' => FormatAngka::berat($berat),
            ]);
        }

        $barisPertama = $daftarPeringkat->first();
        $beratTertinggi = $barisPertama ? (float) $barisPertama['berat'] : 0.0;
        $beratUser = $dataUserSaatIni ? (float) $dataUserSaatIni->total_berat : 0.0;

        return [
            'daftarPeringkat' => $daftarPeringkat,
            'podiumTeratas' => $podiumTeratas,
            'totalKontributor' => $totalKontributor,
            'labelTotalBerat' => FormatAngka::berat($totalBeratBulanIni),
            'labelBeratTertinggi' => FormatAngka::berat($beratTertinggi),
            'jumlahMaterial' => $jumlahMaterial,
            'peringkatSampah' => $peringkatSampah,
            'penggunaSaatIni' => [
                'adaKontribusi' => $beratUser > 0,
                'peringkat' => $peringkatUser,
                'berat' => $beratUser,
                'labelBerat' => FormatAngka::berat($beratUser),
            ],
        ];
    }
}
