<?php

namespace Tests\Feature;

use App\Models\Pengurus;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AutentikasiOtorisasiTest extends TestCase
{
    use RefreshDatabase;

    public function test_uc01_registrasi_akun_user_baru_dengan_data_valid(): void
    {
        $response = $this->post(route('register.submit'), [
            'auth_mode' => 'register',
            'name' => 'Budi Santoso',
            'email' => 'Budi.Baru@Example.Test',
            'phone' => '081234567890',
            'district' => 'Batam Kota',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ]);

        $response->assertRedirect(route('user.home'));

        $user = User::where('email', 'budi.baru@example.test')->firstOrFail();

        $this->assertSame('Budi Santoso', $user->nama);
        $this->assertSame('budi.baru@example.test', $user->email);
        $this->assertSame('pengguna', $user->peran);
        $this->assertTrue(Hash::check('password123', $user->password));
        $this->assertDatabaseMissing('pengurus', [
            'id_pengguna' => $user->id_pengguna,
        ]);
        $this->assertFalse($user->isAdmin());
        $this->assertAuthenticatedAs($user);

        $this->get(route('user.home'))
            ->assertOk()
            ->assertSee('Budi Santoso');
    }

    public function test_uc01_registrasi_dengan_email_terdaftar_atau_field_wajib_kosong(): void
    {
        $this->makeUser('sudah-ada@example.test', 'pengguna', 'Pengguna Lama');

        // Sub-uji email duplikat
        $duplicateResponse = $this->from(route('login'))->post(route('register.submit'), [
            'auth_mode' => 'register',
            'name' => 'Pengguna Duplikat',
            'email' => 'sudah-ada@example.test',
            'phone' => '081298765432',
            'district' => 'Batam Kota',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ]);

        $duplicateResponse->assertRedirect(route('login'))
            ->assertSessionHasErrors('email');
        $this->assertStringContainsString(
            'sudah terdaftar',
            mb_strtolower(session('errors')->first('email')),
        );
        $this->assertGuest();
        $this->assertSame(1, User::count());

        // Sub-uji field wajib kosong
        $emptyResponse = $this->from(route('login'))->post(route('register.submit'), [
            'auth_mode' => 'register',
        ]);

        $emptyResponse->assertRedirect(route('login'))
            ->assertSessionHasErrors(['name', 'email', 'phone', 'district', 'password']);

        $errors = session('errors');
        foreach (['name', 'email', 'phone', 'district', 'password'] as $field) {
            $this->assertStringContainsString('wajib diisi', mb_strtolower($errors->first($field)));
        }
        $this->assertGuest();

        // Sub-uji konfirmasi password tidak cocok
        $mismatchResponse = $this->from(route('login'))->post(route('register.submit'), [
            'auth_mode' => 'register',
            'name' => 'Pengguna Baru',
            'email' => 'mismatch@example.test',
            'phone' => '081298765432',
            'district' => 'Batam Kota',
            'password' => 'password123',
            'password_confirmation' => 'berbeda123',
        ]);

        $mismatchResponse->assertRedirect(route('login'))
            ->assertSessionHasErrors('password');
        $this->assertGuest();
        $this->assertSame(1, User::count());
    }

    public function test_uc01_login_menggunakan_akun_pengurus_bawaan_sistem(): void
    {
        app(DatabaseSeeder::class)->run();

        $admin = User::where('email', 'admin@ecobank.id')->firstOrFail();
        $this->assertDatabaseHas('pengurus', [
            'id_pengguna' => $admin->id_pengguna,
            'aktif' => true,
        ]);

        $this->post(route('login.submit'), [
            'email' => 'admin@ecobank.id',
            'password' => 'admin12345',
        ])
            ->assertRedirect(route('admin.dashboard'));

        $this->assertAuthenticatedAs($admin);
        $this->get(route('admin.dashboard'))->assertOk();
    }

    public function test_uc01_login_akun_pengurus_dengan_status_nonaktif(): void
    {
        app(DatabaseSeeder::class)->run();

        $admin = User::where('email', 'admin@ecobank.id')->firstOrFail();
        Pengurus::where('id_pengguna', $admin->id_pengguna)->update(['aktif' => false]);

        $this->post(route('login.submit'), [
            'email' => 'admin@ecobank.id',
            'password' => 'admin12345',
        ])
            ->assertRedirect(route('user.home'));

        $this->assertAuthenticatedAs($admin);
        $this->assertFalse($admin->fresh()->isAdmin());

        $this->get(route('admin.dashboard'))->assertRedirect(route('user.home'));
        $this->get(route('admin.transactions'))->assertRedirect(route('user.home'));
        $this->get(route('user.home'))->assertOk();
    }

    public function test_uc01_uc02_autentikasi_dan_redirect_hak_akses_peran_user(): void
    {
        $user = $this->makeUser('role-user@example.test', 'pengguna', 'Anggota Uji');

        $this->post(route('login.submit'), [
            'email' => $user->email,
            'password' => 'password123',
        ])
            ->assertRedirect(route('user.home'));

        $this->assertAuthenticatedAs($user);

        // Mengakses halaman login saat sudah login sebagai User diarahkan ke user.home
        $this->get(route('login'))->assertRedirect(route('user.home'));

        foreach ([
            'user.home',
            'user.deposit',
            'user.history',
            'user.ranking',
            'user.withdrawals',
            'profile',
        ] as $routeName) {
            $this->get(route($routeName))->assertOk();
        }
    }

    public function test_uc01_uc02_autentikasi_dan_redirect_hak_akses_peran_pengurus(): void
    {
        $admin = $this->makeUser('role-admin@example.test', 'admin', 'Pengurus Uji');

        $this->post(route('login.submit'), [
            'email' => $admin->email,
            'password' => 'password123',
        ])
            ->assertRedirect(route('admin.dashboard'));

        $this->assertAuthenticatedAs($admin);

        // Mengakses halaman login saat sudah login sebagai Pengurus diarahkan ke admin.dashboard
        $this->get(route('login'))->assertRedirect(route('admin.dashboard'));

        // Halaman khusus User dialihkan kembali ke admin.dashboard
        foreach ([
            'user.home',
            'user.deposit',
            'user.history',
            'user.ranking',
            'user.withdrawals',
        ] as $userRoute) {
            $this->get(route($userRoute))->assertRedirect(route('admin.dashboard'));
        }

        $this->get(route('admin.dashboard'))->assertOk();
        $this->get(route('profile'))->assertOk();
    }

    public function test_uc01_uc02_pembatasan_akses_dashboard_pengurus_oleh_user(): void
    {
        $user = $this->makeUser('ordinary-user@example.test', 'pengguna', 'User Biasa');

        $adminRoutes = [
            'admin.dashboard',
            'admin.transactions',
            'admin.history',
            'admin.ranking',
            'admin.prices',
            'admin.members',
            'admin.withdrawals',
            'admin.reports',
            'admin.reports.export',
        ];

        $this->actingAs($user);
        foreach ($adminRoutes as $routeName) {
            $this->get(route($routeName))
                ->assertStatus(302)
                ->assertRedirect(route('user.home'));
        }

        // Akun dengan kolom pengguna.peran = 'admin' tanpa baris aktif di tabel pengurus tetap ditolak
        $fakeAdmin = $this->makeUser('fake-admin-role@example.test', 'pengguna', 'Admin Tanpa Pengurus');
        DB::table('pengguna')
            ->where('id_pengguna', $fakeAdmin->id_pengguna)
            ->update(['peran' => 'admin']);
        $fakeAdmin->refresh();

        $this->actingAs($fakeAdmin)
            ->get(route('admin.dashboard'))
            ->assertStatus(302)
            ->assertRedirect(route('user.home'));
    }

    public function test_uc01_login_dengan_kredensial_tidak_valid(): void
    {
        $user = $this->makeUser('valid-user@example.test', 'pengguna', 'User Valid');
        $admin = $this->makeUser('valid-admin@example.test', 'admin', 'Admin Valid');

        // (a) Email tidak terdaftar
        $this->from(route('login'))
            ->post(route('login.submit'), [
                'email' => 'tidak-terdaftar@example.test',
                'password' => 'password123',
            ])
            ->assertRedirect(route('login'))
            ->assertSessionHasErrors(['email' => 'Email atau password tidak sesuai.'])
            ->assertSessionHas('auth_mode', 'login');
        $this->assertGuest();

        // (b) Email user terdaftar dengan password salah
        $this->from(route('login'))
            ->post(route('login.submit'), [
                'email' => $user->email,
                'password' => 'salah-password',
            ])
            ->assertRedirect(route('login'))
            ->assertSessionHasErrors(['email' => 'Email atau password tidak sesuai.'])
            ->assertSessionHas('auth_mode', 'login');
        $this->assertGuest();

        // (c) Email pengurus terdaftar dengan password salah
        $this->from(route('login'))
            ->post(route('login.submit'), [
                'email' => $admin->email,
                'password' => 'salah-password',
            ])
            ->assertRedirect(route('login'))
            ->assertSessionHasErrors(['email' => 'Email atau password tidak sesuai.'])
            ->assertSessionHas('auth_mode', 'login');
        $this->assertGuest();

        // (d) Email dan password kosong
        $this->from(route('login'))
            ->post(route('login.submit'), [
                'email' => '',
                'password' => '',
            ])
            ->assertRedirect(route('login'))
            ->assertSessionHasErrors(['email', 'password']);
        $this->assertGuest();
    }

    public function test_uc09_logout_dari_sesi_aktif_user_dan_pengurus(): void
    {
        // Logout sebagai User
        $user = $this->makeUser('logout-user@example.test', 'pengguna', 'User Logout');
        $this->post(route('login.submit'), [
            'email' => $user->email,
            'password' => 'password123',
        ])->assertRedirect(route('user.home'));

        $sessionIdUser = session()->getId();
        $csrfTokenUser = session()->token();

        $this->post(route('logout'))
            ->assertRedirect(route('login'))
            ->assertSessionHas('success', 'Anda telah keluar dari akun EcoBank.');

        $this->assertGuest();
        $this->assertNotSame($sessionIdUser, session()->getId());
        $this->assertNotSame($csrfTokenUser, session()->token());

        // Logout sebagai Pengurus aktif
        $admin = $this->makeUser('logout-admin@example.test', 'admin', 'Admin Logout');
        $this->post(route('login.submit'), [
            'email' => $admin->email,
            'password' => 'password123',
        ])->assertRedirect(route('admin.dashboard'));

        $sessionIdAdmin = session()->getId();
        $csrfTokenAdmin = session()->token();

        $this->post(route('logout'))
            ->assertRedirect(route('login'))
            ->assertSessionHas('success', 'Anda telah keluar dari akun EcoBank.');

        $this->assertGuest();
        $this->assertNotSame($sessionIdAdmin, session()->getId());
        $this->assertNotSame($csrfTokenAdmin, session()->token());

        // GET /keluar tidak diizinkan (hanya POST)
        $this->get('/keluar')->assertStatus(405);
    }

    public function test_uc09_akses_kembali_dashboard_setelah_logout_ditolak(): void
    {
        // Siklus User
        $user = $this->makeUser('reaccess-user@example.test', 'pengguna', 'User Reaccess');
        $this->post(route('login.submit'), [
            'email' => $user->email,
            'password' => 'password123',
        ])->assertRedirect(route('user.home'));

        $this->get(route('user.home'))->assertOk();
        $this->post(route('logout'))->assertRedirect(route('login'));
        $this->assertGuest();

        foreach (['user.home', 'user.deposit', 'user.history', 'profile'] as $routeName) {
            $this->get(route($routeName))->assertRedirect(route('login'));
        }

        // Siklus Pengurus
        $admin = $this->makeUser('reaccess-admin@example.test', 'admin', 'Admin Reaccess');
        $this->post(route('login.submit'), [
            'email' => $admin->email,
            'password' => 'password123',
        ])->assertRedirect(route('admin.dashboard'));

        $this->get(route('admin.dashboard'))->assertOk();
        $this->post(route('logout'))->assertRedirect(route('login'));
        $this->assertGuest();

        foreach (['admin.dashboard', 'admin.transactions', 'admin.members', 'profile'] as $routeName) {
            $this->get(route($routeName))->assertRedirect(route('login'));
        }
    }

    public function test_uc01_login_tanpa_remember_tidak_membuat_remember_token_dan_cookie(): void
    {
        $user = $this->makeUser('no-remember@example.test', 'pengguna', 'Tanpa Remember');
        $this->assertNull($user->remember_token);

        $response = $this->post(route('login.submit'), [
            'email' => $user->email,
            'password' => 'password123',
        ]);

        $response->assertRedirect(route('user.home'));
        $this->assertAuthenticatedAs($user);
        $response->assertCookieMissing(Auth::getRecallerName());
        $this->assertNull($user->fresh()->remember_token);
    }

    public function test_uc01_uc09_login_dengan_remember_token_auto_login_dan_rotasi_saat_logout(): void
    {
        $user = $this->makeUser('with-remember@example.test', 'pengguna', 'Dengan Remember');

        // Tahap 1: Login dengan remember => '1'
        $loginResponse = $this->post(route('login.submit'), [
            'email' => $user->email,
            'password' => 'password123',
            'remember' => '1',
        ]);

        $loginResponse->assertRedirect(route('user.home'));
        $this->assertAuthenticatedAs($user);

        $user->refresh();
        $tokenAwal = $user->remember_token;
        $this->assertNotNull($tokenAwal);
        $this->assertNotSame('', $tokenAwal);

        $recallerName = Auth::getRecallerName();
        $expectedRecaller = vsprintf('%s|%s|%s', [
            $user->id_pengguna,
            $tokenAwal,
            Auth::guard()->hashPasswordForCookie($user->password),
        ]);
        $loginResponse->assertCookie($recallerName, $expectedRecaller);

        // Tahap 2: Simulasi sesi habis, lalu auto-login kembali via cookie remember
        $this->flushSession();
        Auth::forgetGuards();

        $this->withCookie($recallerName, $expectedRecaller)
            ->get(route('user.home'))
            ->assertOk()
            ->assertSee('Dengan Remember');

        $this->assertAuthenticatedAs($user);
        $this->assertTrue(Auth::viaRemember());

        // Tahap 3: Logout merotasi remember_token, menghapus cookie, dan cookie lama ditolak
        $logoutResponse = $this->post(route('logout'));
        $logoutResponse->assertRedirect(route('login'));
        $this->assertGuest();
        $logoutResponse->assertCookieExpired($recallerName);

        $user->refresh();
        $this->assertNotNull($user->remember_token);
        $this->assertNotSame($tokenAwal, $user->remember_token);

        $this->flushSession();
        Auth::forgetGuards();

        $this->withCookie($recallerName, $expectedRecaller)
            ->get(route('user.home'))
            ->assertRedirect(route('login'));
        $this->assertGuest();
    }

    public function test_halaman_lupa_password_dapat_diakses_tamu_dan_redirect_jika_sudah_login(): void
    {
        // Tamu dapat mengakses halaman lupa password
        $this->get(route('password.forgot'))
            ->assertOk()
            ->assertSee('Lupa Password');

        // User yang sudah login diarahkan ke user.home
        $user = $this->makeUser('forgot-logged-user@example.test', 'pengguna', 'User Login');
        $this->actingAs($user)
            ->get(route('password.forgot'))
            ->assertRedirect(route('user.home'));

        // Admin yang sudah login diarahkan ke admin.dashboard
        $admin = $this->makeUser('forgot-logged-admin@example.test', 'admin', 'Admin Login');
        $this->actingAs($admin)
            ->get(route('password.forgot'))
            ->assertRedirect(route('admin.dashboard'));
    }

    public function test_lupa_password_berhasil_mengubah_password_dengan_email_dan_telepon_valid(): void
    {
        $user = $this->makeUser('forgot-user@example.test', 'pengguna', 'User Lupa');
        $user->remember_token = 'token-lama-123';
        $user->save();

        $response = $this->post(route('password.forgot.submit'), [
            'email' => 'Forgot-User@Example.Test',
            'phone' => '081234567890',
            'password' => 'passwordbaru123',
            'password_confirmation' => 'passwordbaru123',
        ]);

        $response->assertRedirect(route('login'))
            ->assertSessionHas('success', 'Password berhasil diubah. Silakan masuk dengan password baru.');

        $user->refresh();
        $this->assertTrue(Hash::check('passwordbaru123', $user->password));
        $this->assertFalse(Hash::check('password123', $user->password));
        $this->assertNull($user->remember_token);

        $this->post(route('login.submit'), [
            'email' => $user->email,
            'password' => 'passwordbaru123',
        ])->assertRedirect(route('user.home'));
        $this->assertAuthenticatedAs($user);
    }

    public function test_lupa_password_gagal_jika_email_atau_telepon_tidak_cocok_atau_validasi_gagal(): void
    {
        $user = $this->makeUser('forgot-fail@example.test', 'pengguna', 'User Gagal');

        // Nomor telepon salah
        $this->from(route('password.forgot'))
            ->post(route('password.forgot.submit'), [
                'email' => $user->email,
                'phone' => '089999999999',
                'password' => 'passwordbaru123',
                'password_confirmation' => 'passwordbaru123',
            ])
            ->assertRedirect(route('password.forgot'))
            ->assertSessionHasErrors('email');
        $this->assertTrue(Hash::check('password123', $user->fresh()->password));

        // Email tidak terdaftar
        $this->from(route('password.forgot'))
            ->post(route('password.forgot.submit'), [
                'email' => 'tidak-ada@example.test',
                'phone' => '081234567890',
                'password' => 'passwordbaru123',
                'password_confirmation' => 'passwordbaru123',
            ])
            ->assertRedirect(route('password.forgot'))
            ->assertSessionHasErrors('email');

        // Konfirmasi password tidak cocok
        $this->from(route('password.forgot'))
            ->post(route('password.forgot.submit'), [
                'email' => $user->email,
                'phone' => '081234567890',
                'password' => 'passwordbaru123',
                'password_confirmation' => 'berbeda12345',
            ])
            ->assertRedirect(route('password.forgot'))
            ->assertSessionHasErrors('password');
        $this->assertTrue(Hash::check('password123', $user->fresh()->password));

        // Semua field wajib kosong
        $this->from(route('password.forgot'))
            ->post(route('password.forgot.submit'), [])
            ->assertRedirect(route('password.forgot'))
            ->assertSessionHasErrors(['email', 'phone', 'password']);
    }

    private function makeUser(
        string $email,
        string $role = 'pengguna',
        ?string $name = null,
        bool $pengurusAktif = true,
    ): User {
        $user = User::create([
            'nama' => $name ?? 'EcoBank Member',
            'email' => $email,
            'telepon' => '081234567890',
            'kecamatan' => 'Batam Kota',
            'password' => Hash::make('password123'),
            'peran' => $role,
        ]);

        if ($role === 'admin') {
            Pengurus::create([
                'id_pengguna' => $user->id_pengguna,
                'jabatan' => 'Admin Bank Sampah',
                'aktif' => $pengurusAktif,
            ]);
        }

        return $user;
    }
}
