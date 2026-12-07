<?php

namespace App\Http\Controllers;

use App\Services\AvailableBalanceService;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Menangani halaman Beranda khusus anggota (pengguna) EcoBank.
 */
class BerandaAnggotaController extends Controller
{
    /**
     * Menampilkan saldo tersedia milik anggota dan 3 kartu panduan persiapan setor sampah.
     */
    public function index(Request $request, AvailableBalanceService $layananSaldo): View
    {
        $pengguna = $request->user();
        $saldoTersedia = $layananSaldo->forUser((int) $pengguna->id_pengguna);

        $daftarPanduan = [
            [
                'kategori' => 'Plastik',
                'judul' => 'Botol Plastik',
                'gambar' => 'images/panduan-botol-plastik.jpg',
                'alt' => 'Panduan memisahkan tutup botol, badan botol, dan label plastik sebelum disetor',
                'deskripsi' => 'Kosongkan dan bilas botol hingga bersih serta kering, lalu pisahkan tutup botol dan label plastiknya sebelum disetorkan.',
            ],
            [
                'kategori' => 'Kaca',
                'judul' => 'Botol Kaca',
                'gambar' => 'images/panduan-botol-kaca.jpg',
                'alt' => 'Panduan melepas tutup, melepas label, dan membilas botol kaca hingga bersih',
                'deskripsi' => 'Lepaskan tutup serta label, bilas bagian dalam hingga bersih, dan pastikan botol tetap utuh agar aman saat ditimbang.',
            ],
            [
                'kategori' => 'Kertas',
                'judul' => 'Kertas & Koran',
                'gambar' => 'images/panduan-kertas-koran.jpg',
                'alt' => 'Panduan melipat rapi dan mengikat tumpukan kertas atau koran yang kering dan bersih',
                'deskripsi' => 'Pastikan kertas atau koran kering, bersih, dan tidak berminyak, lalu lipat rapi serta ikat dengan tali agar mudah ditimbang.',
            ],
        ];

        return view('user.home', [
            'saldoTersedia' => $saldoTersedia,
            'daftarPanduan' => $daftarPanduan,
        ]);
    }
}
