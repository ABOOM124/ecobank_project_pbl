<?php

namespace App\Http\Controllers;

use App\Models\Transaction;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Mengelola seluruh proses autentikasi akun EcoBank: halaman masuk, login, pendaftaran, dan keluar.
 */
class AutentikasiController extends Controller
{
    /**
     * Menampilkan halaman masuk/daftar untuk tamu, atau langsung mengarahkan pengguna
     * yang sudah login ke dashboard sesuai perannya.
     */
    public function tampilkanMasuk(Request $request): View|RedirectResponse
    {
        $pengguna = $request->user();
        if ($pengguna) {
            if ($pengguna->isAdmin()) {
                return redirect()->route('admin.dashboard');
            }

            return redirect()->route('user.home');
        }

        // Ambil ringkasan statistik asli untuk panel informasi di sisi kiri halaman masuk.
        return view('login', [
            'statistikMasuk' => $this->ambilStatistikMasuk(),
        ]);
    }

    /**
     * Menampilkan halaman lupa password untuk tamu, atau mengarahkan pengguna
     * yang sudah login ke dashboard sesuai perannya.
     */
    public function tampilkanLupaPassword(Request $request): View|RedirectResponse
    {
        $pengguna = $request->user();
        if ($pengguna) {
            if ($pengguna->isAdmin()) {
                return redirect()->route('admin.dashboard');
            }

            return redirect()->route('user.home');
        }

        return view('lupa-password', [
            'statistikMasuk' => $this->ambilStatistikMasuk(),
        ]);
    }

    /**
     * Mengubah password akun berdasarkan kecocokan email dan nomor telepon terdaftar.
     */
    public function resetPassword(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'email' => ['required', 'email', 'max:254'],
            'phone' => ['required', 'string', 'min:8', 'max:20'],
            'password' => ['required', 'string', 'min:8', 'max:72', 'confirmed'],
        ]);

        $email = mb_strtolower(trim($data['email']), 'UTF-8');
        $telepon = trim($data['phone']);

        $pengguna = User::where('email', $email)
            ->where('telepon', $telepon)
            ->first();

        if (! $pengguna) {
            return back()
                ->withErrors(['email' => 'Email atau nomor telepon tidak cocok dengan akun terdaftar.'])
                ->withInput($request->only('email', 'phone'));
        }

        $pengguna->password = $data['password'];
        $pengguna->remember_token = null;
        $pengguna->save();

        return redirect()
            ->route('login')
            ->with('success', 'Password berhasil diubah. Silakan masuk dengan password baru.');
    }

    /**
     * Mengambil ringkasan statistik asli untuk panel informasi sisi kiri halaman autentikasi.
     */
    private function ambilStatistikMasuk(): array
    {
        $totalBeratSampah = (float) DB::table('transaksi')
            ->join('detail_transaksi', 'detail_transaksi.id_transaksi', '=', 'transaksi.id_transaksi')
            ->where('transaksi.status', 'approved')
            ->sum('detail_transaksi.berat_kg');

        $jumlahPengguna = User::anggota()->count();
        $jumlahSetoran = Transaction::where('status', 'approved')->count();

        return [
            'totalBeratSampah' => $totalBeratSampah,
            'jumlahPengguna' => $jumlahPengguna,
            'jumlahSetoran' => $jumlahSetoran,
        ];
    }

    /**
     * Memverifikasi email dan password pengguna lalu memulai sesi login.
     */
    public function masuk(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'email' => ['required', 'email', 'max:254'],
            'password' => ['required', 'string'],
            'remember' => ['nullable', 'boolean'],
        ]);

        $email = mb_strtolower($data['email'], 'UTF-8');
        $pengguna = User::where('email', $email)->first();

        if (! $pengguna || ! Hash::check($data['password'], $pengguna->password)) {
            return back()
                ->withErrors(['email' => 'Email atau password tidak sesuai.'])
                ->withInput($request->only('email', 'remember'))
                ->with('auth_mode', 'login');
        }

        Auth::login($pengguna, $request->boolean('remember'));
        $request->session()->regenerate();

        if ($pengguna->isAdmin()) {
            return redirect()->route('admin.dashboard');
        }

        return redirect()->route('user.home');
    }

    /**
     * Mendaftarkan anggota baru EcoBank lalu langsung login ke halaman beranda anggota.
     */
    public function daftar(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'address' => ['nullable', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:254', 'unique:pengguna,email'],
            'phone' => ['required', 'string', 'min:8', 'max:20', 'regex:/^[0-9+() -]{8,20}$/'],
            'district' => ['required', Rule::in(config('ecobank.kecamatan'))],
            'password' => ['required', 'string', 'min:8', 'max:72', 'confirmed'],
        ]);

        // Algoritma bcrypt hanya membaca maksimal 72 byte password, jadi panjang byte dicek secara eksplisit.
        if (strlen($data['password']) > 72) {
            return back()
                ->withErrors(['password' => 'Password maksimal 72 byte.'])
                ->withInput($request->except('password', 'password_confirmation'))
                ->with('auth_mode', 'register');
        }

        $pengguna = User::create([
            'nama' => $data['name'],
            'alamat' => $data['address'] ?? null,
            'email' => mb_strtolower($data['email'], 'UTF-8'),
            'telepon' => $data['phone'],
            'kecamatan' => $data['district'],
            'password' => $data['password'],
            'peran' => 'pengguna',
        ]);

        Auth::login($pengguna);
        $request->session()->regenerate();

        return redirect()->route('user.home');
    }

    /**
     * Mengakhiri sesi login pengguna secara aman dan mengarahkan kembali ke halaman masuk.
     */
    public function keluar(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login')->with('success', 'Anda telah keluar dari akun EcoBank.');
    }
}
