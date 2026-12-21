<?php

namespace Tests\Feature;

use App\Models\Pengurus;
use App\Models\Transaction;
use App\Models\TransactionDetail;
use App\Models\User;
use App\Models\WasteType;
use App\Models\Withdrawal;
use App\Services\AvailableBalanceService;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class EcoBankFlowTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_can_submit_and_only_see_their_own_deposits(): void
    {
        $user = $this->makeUser('member@example.test');
        $otherUser = $this->makeUser('other@example.test');
        $botol = $this->makeWasteType('Botol plastik', 'Plastik', 6500);
        $kardus = $this->makeWasteType('Kardus', 'Kertas', 3800);

        $this->actingAs($user)
            ->post(route('user.deposit.store'), [
                'wasteTypeIds' => [$botol->id_sampah, $kardus->id_sampah],
                'deliveryMethod' => 'self_delivery',
            ])
            ->assertRedirect(route('user.deposit'))
            ->assertSessionHas('success');

        $transaction = Transaction::firstOrFail();
        $this->assertSame('pending', $transaction->status);
        $this->assertSame('self_delivery', $transaction->metode_pengiriman);
        $this->assertCount(2, $transaction->details);
        $this->assertSame(0.0, (float) $transaction->details->sum('berat_kg'));
        $this->assertSame(0, (int) $transaction->details->sum('subtotal'));

        $this->makeTransaction($otherUser, $botol, 10, 65000, 'approved', 'EB-OTHER-APPROVED');

        $this->get(route('user.history'))
            ->assertOk()
            ->assertViewHas('daftarTransaksi', fn ($txs): bool => $txs->count() === 1 && count($txs->first()['daftarItem']) === 2)
            ->assertViewHas('ringkasan.saldo', 0)
            ->assertViewHas('ringkasan.jumlahMenunggu', 1)
            ->assertSee($transaction->kode_transaksi)
            ->assertDontSee('EB-OTHER-APPROVED');
    }

    public function test_pickup_deposit_requires_confirmation_and_actual_weight_before_credit(): void
    {
        $member = $this->makeUser('pickup-member@example.test');
        $admin = $this->makeUser('pickup-admin@example.test', 'admin');
        $wasteType = $this->makeWasteType('Botol plastik', 'Plastik', 6500);

        $this->actingAs($member)
            ->post(route('user.deposit.store'), [
                'wasteTypeId' => $wasteType->id_sampah,
                'deliveryMethod' => 'pickup',
                'pickupAddress' => 'Jl. Melati No. 10, Batam Kota',
            ])
            ->assertRedirect(route('user.deposit'))
            ->assertSessionHas('success');

        $transaction = Transaction::firstOrFail();
        $this->assertSame('pending', $transaction->status);
        $this->assertSame('requested', $transaction->tahap_proses);
        $this->assertSame('pickup', $transaction->metode_pengiriman);

        $this->actingAs($admin)
            ->from(route('admin.transactions'))
            ->put(route('admin.transactions.update', $transaction->id_transaksi), [
                'action' => 'finalize_weighing',
                'actualWeight' => '2.50',
            ])
            ->assertRedirect(route('admin.transactions'))
            ->assertSessionHasErrors('transaction');

        $this->from(route('admin.transactions'))
            ->put(route('admin.transactions.update', $transaction->id_transaksi), [
                'action' => 'confirm_pickup',
            ])
            ->assertRedirect(route('admin.transactions'))
            ->assertSessionHas('success');

        $this->assertDatabaseHas('transaksi', [
            'id_transaksi' => $transaction->id_transaksi,
            'status' => 'pending',
            'tahap_proses' => 'pickup_confirmed',
        ]);

        $this->from(route('admin.transactions'))
            ->put(route('admin.transactions.update', $transaction->id_transaksi), [
                'action' => 'start_weighing',
            ])
            ->assertRedirect(route('admin.transactions'))
            ->assertSessionHas('success');

        $this->assertDatabaseHas('transaksi', [
            'id_transaksi' => $transaction->id_transaksi,
            'status' => 'pending',
            'tahap_proses' => 'weighing',
        ]);
        $this->assertDatabaseHas('detail_transaksi', [
            'id_transaksi' => $transaction->id_transaksi,
            'subtotal' => 0,
        ]);

        $this->from(route('admin.transactions'))
            ->put(route('admin.transactions.update', $transaction->id_transaksi), [
                'action' => 'finalize_weighing',
                'actualWeight' => '3.25',
            ])
            ->assertRedirect(route('admin.transactions'))
            ->assertSessionHas('success');

        $this->assertDatabaseHas('transaksi', [
            'id_transaksi' => $transaction->id_transaksi,
            'metode_pengiriman' => 'pickup',
            'status' => 'approved',
            'tahap_proses' => 'completed',
            'id_pengurus' => $admin->idPengurus(),
        ]);
        $this->assertDatabaseHas('detail_transaksi', [
            'id_transaksi' => $transaction->id_transaksi,
            'berat_kg' => 3.25,
            'subtotal' => 21125,
        ]);
    }

    public function test_self_delivery_can_enter_weighing_and_credit_only_after_finalization(): void
    {
        $member = $this->makeUser('self-delivery-member@example.test');
        $admin = $this->makeUser('self-delivery-admin@example.test', 'admin');
        $wasteType = $this->makeWasteType('Kardus', 'Kertas', 3800);

        $this->actingAs($member)
            ->post(route('user.deposit.store'), [
                'wasteTypeId' => $wasteType->id_sampah,
                'deliveryMethod' => 'self_delivery',
            ])
            ->assertRedirect(route('user.deposit'))
            ->assertSessionHas('success');

        $transaction = Transaction::firstOrFail();

        $this->actingAs($admin)
            ->put(route('admin.transactions.update', $transaction->id_transaksi), [
                'action' => 'start_weighing',
            ])
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->assertDatabaseHas('transaksi', [
            'id_transaksi' => $transaction->id_transaksi,
            'status' => 'pending',
            'tahap_proses' => 'weighing',
        ]);

        $this->put(route('admin.transactions.update', $transaction->id_transaksi), [
            'action' => 'finalize_weighing',
            'actualWeight' => '3.50',
        ])
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->actingAs($member)
            ->get(route('user.history'))
            ->assertOk()
            ->assertViewHas('ringkasan.saldo', 13300)
            ->assertViewHas('ringkasan.beratDisetujui', 3.5)
            ->assertViewHas('ringkasan.jumlahMenunggu', 0)
            ->assertSee('Rp 13.300')
            ->assertSee('Selesai');

        $this->get(route('user.home'))
            ->assertOk()
            ->assertViewHas('saldoTersedia', 13300)
            ->assertSee('Rp 13.300');
    }

    public function test_admin_can_weigh_each_type_in_a_multi_type_request_together(): void
    {
        $member = $this->makeUser('multi-weigh-member@example.test');
        $admin = $this->makeUser('multi-weigh-admin@example.test', 'admin');
        $plastic = $this->makeWasteType('Botol plastik', 'Plastik', 6500);
        $cardboard = $this->makeWasteType('Kardus', 'Kertas', 3800);

        $this->actingAs($member)
            ->post(route('user.deposit.store'), [
                'wasteTypeIds' => [$plastic->id_sampah, $cardboard->id_sampah],
                'deliveryMethod' => 'self_delivery',
            ])
            ->assertRedirect(route('user.deposit'))
            ->assertSessionHas('success');

        $transaction = Transaction::with('details')->firstOrFail();
        $details = $transaction->details->values();
        $this->assertCount(2, $details);

        $weightsByDetailId = [
            $details[0]->id_detail => '2.50',
            $details[1]->id_detail => '3.25',
        ];

        $this->actingAs($admin)
            ->put(route('admin.transactions.update', $transaction->id_transaksi), [
                'action' => 'start_weighing',
            ])
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->put(route('admin.transactions.update', $transaction->id_transaksi), [
            'action' => 'finalize_weighing',
            'actualWeights' => $weightsByDetailId,
        ])
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->assertDatabaseHas('detail_transaksi', [
            'id_detail' => $details[0]->id_detail,
            'berat_kg' => 2.5,
            'subtotal' => 16250,
        ]);
        $this->assertDatabaseHas('detail_transaksi', [
            'id_detail' => $details[1]->id_detail,
            'berat_kg' => 3.25,
            'subtotal' => 12350,
        ]);

        $this->actingAs($member)
            ->get(route('user.history'))
            ->assertOk()
            ->assertViewHas('ringkasan.saldo', 28600)
            ->assertViewHas('ringkasan.beratDisetujui', 5.75)
            ->assertViewHas('ringkasan.jumlahMenunggu', 0);
    }

    public function test_user_can_edit_and_cancel_only_their_unprocessed_deposits(): void
    {
        $member = $this->makeUser('deposit-actions-member@example.test');
        $otherMember = $this->makeUser('deposit-actions-other@example.test');
        $admin = $this->makeUser('deposit-actions-admin@example.test', 'admin');
        $wasteType = $this->makeWasteType('Botol plastik', 'Plastik', 6500);
        $otherWasteType = $this->makeWasteType('Kardus', 'Kertas', 3800);

        $this->actingAs($member)
            ->post(route('user.deposit.store'), [
                'wasteTypeId' => $wasteType->id_sampah,
                'deliveryMethod' => 'self_delivery',
            ])
            ->assertRedirect(route('user.deposit'));
        $transaction = Transaction::firstOrFail();

        $this->actingAs($otherMember)
            ->put(route('user.transactions.cancel', $transaction->id_transaksi))
            ->assertNotFound();

        $this->actingAs($member)
            ->from(route('user.deposit'))
            ->put(route('user.transactions.update', $transaction->id_transaksi), [
                'action' => 'edit',
                'wasteTypeId' => $otherWasteType->id_sampah,
                'deliveryMethod' => 'pickup',
                'pickupAddress' => 'Jl. Melati No. 10',
            ])
            ->assertRedirect(route('user.deposit'))
            ->assertSessionHas('success');

        $this->assertDatabaseHas('transaksi', [
            'id_transaksi' => $transaction->id_transaksi,
            'metode_pengiriman' => 'pickup',
            'alamat_jemput' => 'Jl. Melati No. 10',
        ]);
        $this->assertDatabaseHas('detail_transaksi', [
            'id_transaksi' => $transaction->id_transaksi,
            'id_sampah' => $otherWasteType->id_sampah,
            'harga_saat_transaksi' => 3800,
            'berat_kg' => 0,
            'subtotal' => 0,
        ]);

        $this->actingAs($admin)
            ->put(route('admin.transactions.update', $transaction->id_transaksi), [
                'action' => 'confirm_pickup',
            ])
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->actingAs($member)
            ->from(route('user.history'))
            ->put(route('user.transactions.cancel', $transaction->id_transaksi))
            ->assertRedirect(route('user.history'))
            ->assertSessionHasErrors('transaction');

        $this->actingAs($admin)
            ->put(route('admin.transactions.update', $transaction->id_transaksi), [
                'action' => 'start_weighing',
            ])
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->actingAs($member)
            ->from(route('user.history'))
            ->put(route('user.transactions.update', $transaction->id_transaksi), [
                'action' => 'edit',
                'wasteTypeId' => $wasteType->id_sampah,
                'deliveryMethod' => 'self_delivery',
            ])
            ->assertRedirect(route('user.history'))
            ->assertSessionHasErrors('transaction');

        $this->actingAs($admin)
            ->put(route('admin.transactions.update', $transaction->id_transaksi), [
                'action' => 'cancel',
            ])
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->assertDatabaseHas('transaksi', [
            'id_transaksi' => $transaction->id_transaksi,
            'status' => 'cancelled',
        ]);
    }

    public function test_user_can_cancel_self_delivery_while_admin_is_weighing_before_approval(): void
    {
        $member = $this->makeUser('self-cancel-member@example.test');
        $wasteType = $this->makeWasteType('Botol plastik', 'Plastik', 6500);
        $transaction = $this->makeTransaction($member, $wasteType, 2, 13000, 'pending', 'EB-SELF-CANCEL', 'weighing');

        $this->actingAs($member)
            ->from(route('user.deposit'))
            ->put(route('user.transactions.cancel', $transaction->id_transaksi))
            ->assertRedirect(route('user.deposit'))
            ->assertSessionHas('success');

        $this->assertDatabaseHas('transaksi', [
            'id_transaksi' => $transaction->id_transaksi,
            'status' => 'cancelled',
        ]);
    }

    public function test_admin_cannot_edit_weight_and_completed_deposits_are_final(): void
    {
        $member = $this->makeUser('deposit-correction-member@example.test');
        $admin = $this->makeUser('deposit-correction-admin@example.test', 'admin');
        $wasteType = $this->makeWasteType('Botol plastik', 'Plastik', 6500);
        $transaction = $this->makeTransaction($member, $wasteType, 2, 13000, 'pending', 'EB-EDIT-COMPLETED', 'weighing');

        $this->actingAs($admin)
            ->from(route('admin.transactions'))
            ->put(route('admin.transactions.update', $transaction->id_transaksi), [
                'action' => 'edit_weight',
                'actualWeight' => '3.25',
            ])
            ->assertRedirect(route('admin.transactions'))
            ->assertSessionHasErrors('action');

        $this->put(route('admin.transactions.update', $transaction->id_transaksi), [
            'action' => 'finalize_weighing',
            'actualWeight' => '3.25',
        ])
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->actingAs($member)
            ->get(route('user.history'))
            ->assertOk()
            ->assertViewHas('ringkasan.saldo', 21125)
            ->assertViewHas('ringkasan.beratDisetujui', 3.25);

        $this->from(route('user.history'))
            ->put(route('user.transactions.cancel', $transaction->id_transaksi))
            ->assertRedirect(route('user.history'))
            ->assertSessionHasErrors('transaction');
    }

    public function test_pickup_address_is_required_only_for_pickup_deposits(): void
    {
        $user = $this->makeUser('pickup-address@example.test');
        $wasteType = $this->makeWasteType('Kardus', 'Kertas', 3800);

        $response = $this->actingAs($user)
            ->from(route('user.deposit'))
            ->post(route('user.deposit.store'), [
                'wasteTypeId' => $wasteType->id_sampah,
                'deliveryMethod' => 'pickup',
            ]);

        $response->assertRedirect(route('user.deposit'))
            ->assertSessionHasErrors('pickupAddress');

        $pesanError = session('errors')->first('pickupAddress');
        $this->assertStringContainsString('wajib diisi', $pesanError);
    }

    public function test_only_admin_can_change_waste_prices(): void
    {
        $member = $this->makeUser('member@example.test');
        $this->actingAs($member)
            ->post(route('admin.prices.store'), [
                'name' => 'Kardus',
                'category' => 'Kertas',
                'price' => 3800,
            ])
            ->assertRedirect(route('user.home'));

        $admin = $this->makeUser('admin@example.test', 'admin');
        $this->actingAs($admin)
            ->post(route('admin.prices.store'), [
                'name' => 'Kardus',
                'category' => 'Kertas',
                'price' => 3800,
            ])
            ->assertRedirect(route('admin.prices'))
            ->assertSessionHas('success');

        $this->assertDatabaseHas('jenis_sampah', [
            'nama_sampah' => 'Kardus',
            'kategori' => 'Kertas',
            'harga_per_kg' => 3800,
        ]);

        $this->get(route('admin.prices', ['q' => 'Kardus']))
            ->assertOk()
            ->assertSee('Kardus')
            ->assertSee('Rp 3.800');
    }

    public function test_admin_dashboard_summary_uses_approved_transactions_and_current_periods(): void
    {
        $admin = $this->makeUser('dashboard-admin@example.test', 'admin');
        $member = $this->makeUser('dashboard-member@example.test');
        $wasteType = $this->makeWasteType('Botol plastik', 'Plastik', 6500);

        $this->makeTransaction($member, $wasteType, 2.5, 16250, 'approved', 'EB-DASH-APPROVED');
        $this->makeTransaction($member, $wasteType, 3, 19500, 'pending', 'EB-DASH-PENDING');
        $this->makeTransaction($member, $wasteType, 1.5, 9750, 'pending', 'EB-DASH-WEIGHING', 'weighing', 'pickup');

        $this->actingAs($admin)
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertViewHas('totalTransaksi', 3)
            ->assertViewHas('totalAnggota', 1)
            ->assertViewHas('transaksiMenunggu', 2)
            ->assertViewHas('totalBerat', 2.5)
            ->assertViewHas('totalNilai', 16250)
            ->assertViewHas('beratBulanIni', 2.5)
            ->assertViewHas('transaksiBulanIni', 1)
            ->assertViewHas('periodeGrafik', '7d')
            ->assertViewHas('dataGrafik', fn (array $titik): bool => count($titik) === 7)
            ->assertSee('Rp 16.250');
    }

    public function test_admin_navigation_shows_the_server_rendered_pending_request_count(): void
    {
        $admin = $this->makeUser('pending-count-admin@example.test', 'admin');
        $member = $this->makeUser('pending-count-member@example.test');
        $wasteType = $this->makeWasteType('Botol plastik', 'Plastik', 6500);

        $this->makeTransaction($member, $wasteType, 1, 6500, 'pending', 'EB-PENDING-1');
        $this->makeTransaction($member, $wasteType, 1, 6500, 'pending', 'EB-PENDING-2', 'pickup_confirmed', 'pickup');
        $this->makeTransaction($member, $wasteType, 1, 6500, 'pending', 'EB-PENDING-3', 'weighing');
        $this->makeTransaction($member, $wasteType, 1, 6500, 'approved', 'EB-APPROVED-4');

        $this->actingAs($admin)
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee('data-pending-count>3</span>', false);

        $this->get(route('admin.transactions'))
            ->assertOk()
            ->assertSee('data-pending-count>3</span>', false);

        $this->get(route('admin.withdrawals'))
            ->assertOk()
            ->assertSee('data-pending-count>3</span>', false);
    }

    public function test_admin_dashboard_chart_changes_to_the_selected_period(): void
    {
        $this->travelTo(Carbon::parse('2026-10-21 12:00:00'));
        $admin = $this->makeUser('dashboard-period-admin@example.test', 'admin');
        $member = $this->makeUser('dashboard-period-member@example.test');
        $wasteType = $this->makeWasteType('Botol plastik', 'Plastik', 6500);

        foreach ([
            ['code' => 'TODAY', 'daysAgo' => 0, 'weight' => 1.5],
            ['code' => 'EIGHT-DAYS', 'daysAgo' => 8, 'weight' => 2],
            ['code' => 'THIRTY-ONE-DAYS', 'daysAgo' => 31, 'weight' => 3],
            ['code' => 'TWO-MONTHS', 'daysAgo' => 61, 'weight' => 4],
        ] as $fixture) {
            $transaction = $this->makeTransaction(
                $member,
                $wasteType,
                $fixture['weight'],
                (int) ($fixture['weight'] * 6500),
                'approved',
                'EB-CHART-'.$fixture['code'],
            );
            $transaction->update(['tanggal' => now()->subDays($fixture['daysAgo'])]);
        }

        $this->actingAs($admin)
            ->get(route('admin.dashboard', ['period' => '7d']))
            ->assertOk()
            ->assertViewHas('periodeGrafik', '7d')
            ->assertViewHas('dataGrafik', fn (array $titik): bool => count($titik) === 7 && $titik[6]['berat'] === 1.5);

        $this->get(route('admin.dashboard', ['period' => '30d']))
            ->assertOk()
            ->assertViewHas('periodeGrafik', '30d')
            ->assertViewHas('dataGrafik', fn (array $titik): bool => count($titik) === 30 && $titik[21]['berat'] === 2.0);

        $this->get(route('admin.dashboard', ['period' => '12m']))
            ->assertOk()
            ->assertViewHas('periodeGrafik', '12m')
            ->assertViewHas('dataGrafik', fn (array $titik): bool => count($titik) === 12
                && $titik[9]['berat'] === 4.0
                && $titik[10]['berat'] === 3.0);

        $this->from(route('admin.dashboard'))
            ->get(route('admin.dashboard', ['period' => 'invalid']))
            ->assertRedirect(route('admin.dashboard'))
            ->assertSessionHasErrors('period');
    }

    public function test_login_supports_remember_me_and_existing_password_hash(): void
    {
        $user = $this->makeUser('login@example.test');

        $this->post(route('login.submit'), [
            'email' => $user->email,
            'password' => 'password123',
            'remember' => '1',
        ])
            ->assertRedirect(route('user.home'));

        $this->assertAuthenticatedAs($user);
        $this->assertNotNull($user->fresh()->remember_token);
    }

    public function test_newly_registered_user_is_signed_in_and_can_open_their_dashboard(): void
    {
        $this->post(route('register.submit'), [
            'name' => 'Pengguna Baru',
            'email' => 'new-user@example.test',
            'phone' => '081234567890',
            'district' => 'Batam Kota',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ])
            ->assertRedirect(route('user.home'));

        $user = User::where('email', 'new-user@example.test')->firstOrFail();
        $this->assertAuthenticatedAs($user);
        $this->get(route('user.home'))
            ->assertOk()
            ->assertSee('Pengguna Baru');
    }

    public function test_user_and_admin_can_update_their_own_profile(): void
    {
        foreach (['pengguna', 'admin'] as $role) {
            $user = $this->makeUser($role.'-profile@example.test', $role);

            $this->actingAs($user)
                ->from(route('profile'))
                ->put(route('profile.update'), [
                    'name' => 'Updated '.$role,
                    'email' => $user->email,
                    'phone' => '081234567891',
                    'district' => 'Nongsa',
                ])
                ->assertRedirect(route('profile'))
                ->assertSessionHas('success');

            $this->assertDatabaseHas('pengguna', [
                'id_pengguna' => $user->id_pengguna,
                'nama' => 'Updated '.$role,
                'telepon' => '081234567891',
                'kecamatan' => 'Nongsa',
            ]);

            $this->from(route('profile'))
                ->put(route('profile.update'), [
                    'name' => 'Updated '.$role,
                    'email' => $user->email,
                    'phone' => '081234567891',
                    'district' => 'Nongsa',
                    'password' => str_repeat('é', 40),
                    'currentPassword' => 'password123',
                ])
                ->assertRedirect(route('profile'))
                ->assertSessionHasErrors('password');

            $this->from(route('profile'))
                ->put(route('profile.update'), [
                    'name' => 'Updated '.$role,
                    'email' => $user->email,
                    'phone' => '081234567891',
                    'district' => 'Nongsa',
                    'password' => 'new-password-123',
                    'currentPassword' => 'password123',
                ])
                ->assertRedirect(route('profile'))
                ->assertSessionHas('success');

            $this->assertTrue(Hash::check('new-password-123', $user->fresh()->password));
        }
    }

    public function test_user_pages_are_separate_and_profile_is_shared_with_admins(): void
    {
        $user = $this->makeUser('pages-user@example.test');
        $this->actingAs($user)
            ->get(route('user.deposit'))
            ->assertOk()
            ->assertSee('Ajukan setoran')
            ->assertSee('data-deposit-types', false)
            ->assertDontSee('Semua setoran');

        $this->get(route('user.history'))
            ->assertOk()
            ->assertSee('Semua setoran')
            ->assertSee('Saldo tersedia')
            ->assertSee('data-deposit-history-scroll', false)
            ->assertDontSee('Ajukan setoran');

        $this->get(route('profile'))
            ->assertOk()
            ->assertViewHas('statistikAnggota')
            ->assertSee('Informasi pribadi')
            ->assertSee('data-user-profile-rank')
            ->assertDontSee('data-admin-total-transactions');

        $admin = $this->makeUser('pages-admin@example.test', 'admin');
        $this->actingAs($admin)
            ->get(route('profile'))
            ->assertOk()
            ->assertViewHas('statistikAdmin')
            ->assertSee('Informasi akun pengurus')
            ->assertSee('data-admin-total-transactions')
            ->assertDontSee('data-user-profile-rank');

        $this->get(route('user.deposit'))->assertRedirect(route('admin.dashboard'));
    }

    public function test_user_ranking_page_has_user_navigation_without_admin_controls(): void
    {
        $user = $this->makeUser('ranking-page-user@example.test');

        $this->actingAs($user)
            ->get(route('user.ranking'))
            ->assertOk()
            ->assertSee('Peringkat bulan ini')
            ->assertSee('Peringkat Anda')
            ->assertDontSee(route('admin.transactions'))
            ->assertDontSee(route('admin.members'));

        $admin = $this->makeUser('ranking-page-admin@example.test', 'admin');
        $this->actingAs($admin)
            ->get(route('user.ranking'))
            ->assertRedirect(route('admin.dashboard'));
    }

    public function test_user_can_withdraw_approved_balance_through_admin_review_and_transfer(): void
    {
        $user = $this->makeUser('withdraw-member@example.test', 'pengguna', 'Alza Pratama');
        $admin = $this->makeUser('withdraw-admin@example.test', 'admin');
        $wasteType = $this->makeWasteType('Botol plastik', 'Plastik', 6500);
        $this->makeTransaction($user, $wasteType, 20, 130000, 'approved', 'EB-WITHDRAW-BALANCE');

        $this->actingAs($user)
            ->get(route('user.withdrawals'))
            ->assertOk()
            ->assertViewHas('saldoTersedia', 130000)
            ->assertSee('step="1"', false)
            ->assertSee('Tarik saldo')
            ->assertSee('Saldo tersedia')
            ->assertSee('Rp 130.000')
            ->assertSee('Riwayat penarikan')
            ->assertDontSee('Rp 2.500');

        $this->from(route('user.withdrawals'))
            ->post(route('user.withdrawals.store'), [
                'amount' => 4000,
                'payoutBank' => 'BCA',
                'accountNumber' => '1234567890',
                'accountName' => $user->nama,
            ])
            ->assertRedirect(route('user.withdrawals'))
            ->assertSessionHasErrors('amount');

        // Pastikan nominal bukan kelipatan Rp 1.000 (misalnya Rp 16.250) diterima.
        $this->post(route('user.withdrawals.store'), [
            'amount' => 16250,
            'payoutBank' => 'BCA',
            'accountNumber' => '1234567890',
            'accountName' => $user->nama,
            'saveAccount' => '1',
        ])
            ->assertRedirect(route('user.withdrawals'))
            ->assertSessionHas('success');

        $withdrawal = Withdrawal::firstOrFail();
        $this->assertSame('pending', $withdrawal->status);
        $this->assertSame(16250, $withdrawal->jumlah);
        $this->assertSame('1234567890', $withdrawal->nomor_rekening);
        $this->assertNotSame('1234567890', $withdrawal->getRawOriginal('nomor_rekening'));
        $this->assertSame('1234567890', $user->fresh()->nomor_rekening);
        $this->assertSame(113750.0, (float) $user->fresh()->saldo);

        $this->get(route('user.withdrawals'))
            ->assertOk()
            ->assertViewHas('saldoTersedia', 113750)
            ->assertSee('••••••7890');

        $otherUser = $this->makeUser('withdraw-other@example.test');
        $this->actingAs($otherUser)
            ->get(route('user.withdrawals'))
            ->assertOk()
            ->assertViewHas('daftarPenarikan', fn ($list): bool => $list->count() === 0)
            ->assertViewHas('saldoTersedia', 0);

        $this->post(route('user.withdrawals.cancel', $withdrawal->id_penarikan))
            ->assertNotFound();

        $this->actingAs($user)
            ->post(route('user.withdrawals.store'), [
                'amount' => 113751,
                'payoutBank' => 'BCA',
                'accountNumber' => '1234567890',
                'accountName' => $user->nama,
            ])
            ->assertRedirect(route('user.withdrawals'))
            ->assertSessionHasErrors('amount');

        $this->actingAs($user)
            ->put(route('admin.withdrawals.update', $withdrawal->id_penarikan), ['action' => 'approve'])
            ->assertRedirect(route('user.home'));

        $this->actingAs($admin)
            ->get(route('admin.withdrawals', ['status' => 'pending']))
            ->assertOk()
            ->assertSee('Semua permintaan')
            ->assertSee('1234567890');

        $this->from(route('admin.withdrawals'))
            ->put(route('admin.withdrawals.update', $withdrawal->id_penarikan), ['action' => 'mark_paid'])
            ->assertRedirect(route('admin.withdrawals'))
            ->assertSessionHasErrors('withdrawal');

        $this->from(route('admin.withdrawals'))
            ->put(route('admin.withdrawals.update', $withdrawal->id_penarikan), ['action' => 'approve'])
            ->assertRedirect(route('admin.withdrawals'))
            ->assertSessionHas('success');

        $this->assertSame('approved', $withdrawal->fresh()->status);

        $this->from(route('admin.withdrawals'))
            ->put(route('admin.withdrawals.update', $withdrawal->id_penarikan), [
                'action' => 'mark_paid',
                'reference' => 'TRF-001',
            ])
            ->assertRedirect(route('admin.withdrawals'))
            ->assertSessionHas('success');

        $withdrawal->refresh();
        $this->assertSame('paid', $withdrawal->status);
        $this->assertSame('TRF-001', $withdrawal->referensi_transfer);
    }

    public function test_rejected_or_cancelled_withdrawal_releases_reserved_balance(): void
    {
        $user = $this->makeUser('withdraw-release@example.test');
        $admin = $this->makeUser('withdraw-reviewer@example.test', 'admin');
        $wasteType = $this->makeWasteType('Kardus', 'Kertas', 3800);
        $this->makeTransaction($user, $wasteType, 5, 19000, 'approved', 'EB-WITHDRAW-RELEASE');

        $this->actingAs($user)
            ->post(route('user.withdrawals.store'), [
                'amount' => 10000,
                'payoutBank' => 'DANA',
                'accountNumber' => '081234567890',
                'accountName' => $user->nama,
            ])
            ->assertRedirect(route('user.withdrawals'))
            ->assertSessionHas('success');
        $withdrawal = Withdrawal::firstOrFail();

        $this->post(route('user.withdrawals.cancel', $withdrawal->id_penarikan))
            ->assertRedirect(route('user.withdrawals'))
            ->assertSessionHas('success');

        $this->assertSame('cancelled', $withdrawal->fresh()->status);
        $this->get(route('user.withdrawals'))
            ->assertViewHas('saldoTersedia', 19000);

        $this->post(route('user.withdrawals.store'), [
            'amount' => 10000,
            'payoutBank' => 'DANA',
            'accountNumber' => '081234567890',
            'accountName' => $user->nama,
        ])
            ->assertRedirect(route('user.withdrawals'))
            ->assertSessionHas('success');
        $secondWithdrawal = Withdrawal::latest('id_penarikan')->firstOrFail();

        $this->actingAs($admin)
            ->put(route('admin.withdrawals.update', $secondWithdrawal->id_penarikan), [
                'action' => 'reject',
                'reason' => 'Nama rekening tidak sesuai.',
            ])
            ->assertRedirect()
            ->assertSessionHas('success');

        $secondWithdrawal->refresh();
        $this->assertSame('rejected', $secondWithdrawal->status);
        $this->assertSame('Nama rekening tidak sesuai.', $secondWithdrawal->alasan_penolakan);

        $this->actingAs($user)
            ->get(route('user.withdrawals'))
            ->assertViewHas('saldoTersedia', 19000);
    }

    public function test_admin_member_directory_searches_and_summarizes_member_activity(): void
    {
        $admin = $this->makeUser('members-admin@example.test', 'admin');
        $member = $this->makeUser('directory-member@example.test', 'pengguna', 'Nadia Putri');
        $this->makeUser('directory-other@example.test', 'pengguna', 'Rizky Aditya');
        $wasteType = $this->makeWasteType('Kardus', 'Kertas', 3800);

        $this->makeTransaction($member, $wasteType, 4, 15200, 'approved', 'EB-MEMBER-APPROVED');
        $this->makeTransaction($member, $wasteType, 2, 7600, 'pending', 'EB-MEMBER-PENDING');

        $this->actingAs($admin)
            ->get(route('admin.members', ['q' => 'Nadia']))
            ->assertOk()
            ->assertSee('Nadia Putri')
            ->assertSee('directory-member@example.test')
            ->assertSee('15.200')
            ->assertDontSee('Rizky Aditya');
    }

    public function test_admin_monthly_report_summarizes_period_and_exports_csv(): void
    {
        $admin = $this->makeUser('reports-admin@example.test', 'admin');
        $member = $this->makeUser('reports-member@example.test', 'pengguna', 'Lina Sari');
        $wasteType = $this->makeWasteType('Botol plastik', 'Plastik', 6500);

        $this->makeTransaction($member, $wasteType, 2.5, 16250, 'approved', 'EB-REPORT-APPROVED');
        $this->makeTransaction($member, $wasteType, 3, 19500, 'pending', 'EB-REPORT-PENDING');

        $this->actingAs($admin)
            ->get(route('admin.transactions', ['month' => now()->format('Y-m')]))
            ->assertOk()
            ->assertViewHas('bulanLaporan', now()->format('Y-m'))
            ->assertViewHas('ringkasanBulan.jumlahTransaksi', 2)
            ->assertViewHas('ringkasanBulan.jumlahMenunggu', 1)
            ->assertViewHas('ringkasanBulan.beratDisetujui', 2.5)
            ->assertViewHas('ringkasanBulan.nilaiDisetujui', 16250)
            ->assertSee('EB-REPORT-PENDING');

        $this->get(route('admin.transactions', [
            'month' => now()->format('Y-m'),
            'q' => 'Lina',
            'stage' => 'requested',
            'type' => 'Plastik',
        ]))
            ->assertOk()
            ->assertViewHas('daftarAntrian', fn ($list): bool => $list->count() === 1)
            ->assertSee('EB-REPORT-PENDING');

        $this->get(route('admin.reports', ['month' => now()->format('Y-m')]))
            ->assertRedirect(route('admin.transactions', ['month' => now()->format('Y-m')]));

        $csvResponse = $this->get(route('admin.reports.export', ['month' => now()->format('Y-m')]));
        $csvResponse->assertOk()->assertHeader('content-type', 'text/csv; charset=UTF-8');
        $this->assertStringContainsString('EB-REPORT-APPROVED', $csvResponse->streamedContent());
        $this->assertStringContainsString('EB-REPORT-PENDING', $csvResponse->streamedContent());
    }

    public function test_admin_history_shows_multi_item_transaction_details(): void
    {
        $admin = $this->makeUser('grouped-history-admin@example.test', 'admin');
        $member = $this->makeUser('grouped-history-member@example.test', 'pengguna', 'Dina Putri');

        $transaksi = Transaction::create([
            'kode_transaksi' => 'EB-HISTORY-MULTI',
            'id_pengguna' => $member->id_pengguna,
            'nama_pelanggan' => $member->nama,
            'tanggal' => now(),
            'status' => 'pending',
            'tahap_proses' => 'pickup_confirmed',
            'metode_pengiriman' => 'pickup',
        ]);

        foreach ([
            ['name' => 'Botol plastik', 'category' => 'Plastik', 'weight' => 1.5, 'price' => 6500, 'value' => 9750],
            ['name' => 'Kardus', 'category' => 'Kertas', 'weight' => 2, 'price' => 3800, 'value' => 7600],
            ['name' => 'Kaleng aluminium', 'category' => 'Logam', 'weight' => 0.5, 'price' => 8500, 'value' => 4250],
            ['name' => 'Botol kaca bening', 'category' => 'Kaca', 'weight' => 1, 'price' => 1800, 'value' => 1800],
        ] as $item) {
            $sampah = $this->makeWasteType($item['name'], $item['category'], $item['price']);
            TransactionDetail::create([
                'id_transaksi' => $transaksi->id_transaksi,
                'id_sampah' => $sampah->id_sampah,
                'berat_kg' => $item['weight'],
                'harga_saat_transaksi' => $item['price'],
                'subtotal' => $item['value'],
            ]);
        }

        $this->actingAs($admin)
            ->get(route('admin.history', ['month' => now()->format('Y-m')]))
            ->assertOk()
            ->assertSee('1 transaksi pada', false)
            ->assertSee('EB-HISTORY-MULTI')
            ->assertSee('Penjemputan dikonfirmasi')
            ->assertViewHas('daftarTransaksi', fn ($daftar): bool => $daftar->count() === 1
                && count($daftar->first()->daftarItem) === 4
                && $daftar->first()->beratKg === 5.0
                && $daftar->first()->totalNilai === 23400);
    }

    public function test_admin_ranking_lists_only_approved_contributors_up_to_one_hundred_for_this_month(): void
    {
        $admin = $this->makeUser('ranking-admin@example.test', 'admin');
        $wasteType = $this->makeWasteType('Botol plastik', 'Plastik', 6500);

        for ($number = 1; $number <= 101; $number++) {
            $user = $this->makeUser(
                sprintf('rank%03d@example.test', $number),
                'pengguna',
                sprintf('Member %03d', $number),
            );
            $this->makeTransaction(
                $user,
                $wasteType,
                102 - $number,
                (102 - $number) * 6500,
                'approved',
                sprintf('EB-RANK-%03d', $number),
            );
        }

        // Transaksi pending (baik 0 kg maupun > 0 kg) tidak boleh muncul di papan peringkat.
        $pendingUser = $this->makeUser('pending-rank@example.test', 'pengguna', 'Pending Member');
        $this->makeTransaction($pendingUser, $wasteType, 90, 90 * 6500, 'pending', 'EB-RANK-PENDING');

        $zeroPendingUser = $this->makeUser('zero-pending-rank@example.test', 'pengguna', 'Zero Pending Member');
        $this->makeTransaction($zeroPendingUser, $wasteType, 0, 0, 'pending', 'EB-RANK-ZERO-PENDING');

        $lastMonthUser = $this->makeUser('old-rank@example.test', 'pengguna', 'Last Month Member');
        $oldTx = $this->makeTransaction($lastMonthUser, $wasteType, 1000, 1000 * 6500, 'approved', 'EB-RANK-OLD');
        $oldTx->update(['tanggal' => now()->subMonth()]);

        $this->actingAs($admin)
            ->get(route('admin.ranking'))
            ->assertOk()
            ->assertViewHas('daftarPeringkat', fn ($daftar): bool => $daftar->count() === 100)
            ->assertViewHas('totalKontributor', 101)
            ->assertSee('Member 001')
            ->assertSee('Member 100')
            ->assertDontSee('Member 101')
            ->assertDontSee('Pending Member')
            ->assertDontSee('Zero Pending Member')
            ->assertDontSee('Last Month Member');

        $member = User::where('email', 'rank050@example.test')->firstOrFail();
        $this->actingAs($member)
            ->get(route('user.ranking'))
            ->assertOk()
            ->assertViewHas('daftarPeringkat', fn ($daftar): bool => $daftar->count() === 100)
            ->assertViewHas('penggunaSaatIni.peringkat', 50)
            ->assertSee('#50');

        $this->get(route('user.home'))
            ->assertOk()
            ->assertViewMissing('penggunaSaatIni')
            ->assertSee(route('user.ranking'), false);
    }

    public function test_only_active_pengurus_can_access_admin_dashboard_and_process_transactions(): void
    {
        $member = $this->makeUser('fk-member@example.test');
        $fakeAdmin = $this->makeUser('fake-admin@example.test');
        DB::table('pengguna')->where('id_pengguna', $fakeAdmin->id_pengguna)->update(['peran' => 'admin']);
        $fakeAdmin->refresh();

        // Kolom pengguna.peran = 'admin' tanpa baris aktif di tabel pengurus tidak boleh masuk admin dashboard.
        $this->actingAs($fakeAdmin)
            ->get(route('admin.dashboard'))
            ->assertRedirect(route('user.home'));

        $pengurusUser = $this->makeUser('fk-admin@example.test');
        $pengurusRow = Pengurus::create([
            'id_pengguna' => $pengurusUser->id_pengguna,
            'jabatan' => 'Admin Bank Sampah',
            'aktif' => true,
        ]);

        // Akun dengan baris aktif di tabel pengurus dapat login langsung ke admin dashboard
        // dan tidak tampil di daftar anggota.
        $this->post(route('login.submit'), [
            'email' => $pengurusUser->email,
            'password' => 'password123',
        ])->assertRedirect(route('admin.dashboard'));

        $this->actingAs($pengurusUser)
            ->get(route('admin.members'))
            ->assertOk()
            ->assertSee($member->email)
            ->assertDontSee($pengurusUser->email);

        $wasteType = $this->makeWasteType('Botol plastik', 'Plastik', 6500);
        $transaction = $this->makeTransaction($member, $wasteType, 0, 0, 'pending', 'EB-FK-TEST', 'requested');

        $this->actingAs($pengurusUser)
            ->put(route('admin.transactions.update', $transaction->id_transaksi), [
                'action' => 'start_weighing',
            ])
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->assertDatabaseHas('transaksi', [
            'id_transaksi' => $transaction->id_transaksi,
            'tahap_proses' => 'weighing',
            'id_pengurus' => $pengurusRow->id_pengurus,
        ]);

        // Jika pengurus dinonaktifkan (aktif = false), akses admin ditolak namun riwayat transaksi tetap utuh.
        $pengurusRow->update(['aktif' => false]);

        $this->actingAs($pengurusUser->fresh())
            ->get(route('admin.dashboard'))
            ->assertRedirect(route('user.home'));

        $this->assertDatabaseHas('transaksi', [
            'id_transaksi' => $transaction->id_transaksi,
            'id_pengurus' => $pengurusRow->id_pengurus,
        ]);
    }

    public function test_auth_endpoint_rate_limits_repeated_login_attempts(): void
    {
        $payload = [
            'email' => 'rate-limit@example.test',
            'password' => 'incorrect-password',
        ];

        for ($attempt = 0; $attempt < 5; $attempt++) {
            $this->from(route('login'))
                ->post(route('login.submit'), $payload)
                ->assertRedirect(route('login'))
                ->assertSessionHasErrors('email');
        }

        $this->post(route('login.submit'), $payload)->assertTooManyRequests();
    }

    public function test_auth_endpoint_rate_limits_registration_spam_per_ip(): void
    {
        for ($attempt = 0; $attempt < 10; $attempt++) {
            $this->from(route('login'))
                ->post(route('register.submit'), [
                    'email' => "rate-limit-{$attempt}@example.test",
                ])
                ->assertRedirect(route('login'))
                ->assertSessionHasErrors(['name', 'phone', 'district', 'password']);
        }

        $this->post(route('register.submit'), [
            'email' => 'rate-limit-final@example.test',
        ])->assertTooManyRequests();
    }

    public function test_report_csv_neutralizes_spreadsheet_formulas_in_text_fields(): void
    {
        $admin = $this->makeUser('csv-admin@example.test', 'admin');
        $member = $this->makeUser('csv-member@example.test', 'pengguna', '=1+1');
        $wasteType = $this->makeWasteType('+SUM(1,1)', 'Kertas', 6500);
        $this->makeTransaction($member, $wasteType, 1, 6500, 'approved', 'EB-CSV-SAFE');

        $csv = $this->actingAs($admin)
            ->get(route('admin.reports.export', ['month' => now()->format('Y-m')]))
            ->assertOk()
            ->streamedContent();

        $this->assertStringContainsString("'=1+1", $csv);
        $this->assertStringContainsString("'+SUM(1,1)", $csv);
    }

    public function test_monthly_reports_use_jakarta_calendar_boundaries(): void
    {
        $this->assertSame('Asia/Jakarta', config('app.timezone'));
        $this->assertSame('+07:00', config('database.connections.mysql.timezone'));

        $admin = $this->makeUser('jakarta-report-admin@example.test', 'admin');
        $member = $this->makeUser('jakarta-report-member@example.test');
        $wasteType = $this->makeWasteType('Botol plastik', 'Plastik', 6500);

        foreach ([
            ['code' => 'EB-FEB-LAST-SECOND', 'utc' => '2026-02-28 16:59:59'],
            ['code' => 'EB-MAR-FIRST-SECOND', 'utc' => '2026-02-28 17:00:00'],
        ] as $fixture) {
            $tx = $this->makeTransaction($member, $wasteType, 1, 6500, 'approved', $fixture['code']);
            $tx->update([
                'tanggal' => Carbon::parse($fixture['utc'], 'UTC')->setTimezone('Asia/Jakarta'),
            ]);
        }

        $this->actingAs($admin)
            ->get(route('admin.transactions', ['month' => '2026-03']))
            ->assertOk()
            ->assertViewHas('ringkasanBulan.jumlahTransaksi', 1);
    }

    public function test_public_and_remaining_authenticated_views_and_price_crud_work(): void
    {
        $admin = $this->makeUser('smoke-admin@example.test', 'admin');
        $member = $this->makeUser('smoke-member@example.test');
        $wasteType = $this->makeWasteType('Kardus', 'Kertas', 3800);
        $unusedWasteType = $this->makeWasteType('Botol kaca', 'Kaca', 1800);
        $this->makeTransaction($member, $wasteType, 4.5, 17100, 'approved', 'EB-SMOKE-1');

        // Landing page & halaman login menampilkan statistik nyata dari database (bukan angka hardcoded).
        $this->get(route('home'))
            ->assertOk()
            ->assertViewHas('statistikPublik.jumlahPengguna', 1)
            ->assertViewHas('statistikPublik.beratBulanIni', 4.5)
            ->assertViewHas('statistikPublik.transaksiMingguIni', 1)
            ->assertSee('4,5 kg')
            ->assertDontSee('1.200+');

        $this->get(route('login'))
            ->assertOk()
            ->assertViewHas('statistikMasuk.jumlahPengguna', 1)
            ->assertViewHas('statistikMasuk.jumlahSetoran', 1)
            ->assertSee('Selamat Datang')
            ->assertDontSee('8.5K+');

        // Halaman 404 kustom berbahasa Indonesia.
        $this->get('/halaman-yang-tidak-tersedia')
            ->assertNotFound()
            ->assertSee('Halaman tidak ditemukan');

        $this->actingAs($admin)->get(route('admin.prices'))->assertOk()->assertSee('Layanan');
        $this->get(route('admin.ranking'))->assertOk()->assertSee('Peringkat bulan ini');

        $this->put(route('admin.prices.update', $unusedWasteType->id_sampah), [
            'name' => 'Botol kaca bening',
            'category' => 'Kaca',
            'price' => 2000,
        ])
            ->assertRedirect(route('admin.prices'))
            ->assertSessionHas('success');

        $this->assertDatabaseHas('jenis_sampah', [
            'id_sampah' => $unusedWasteType->id_sampah,
            'nama_sampah' => 'Botol kaca bening',
            'harga_per_kg' => 2000,
        ]);

        $this->delete(route('admin.prices.destroy', $wasteType->id_sampah))
            ->assertRedirect(route('admin.prices'))
            ->assertSessionHasErrors('price');

        $this->delete(route('admin.prices.destroy', $unusedWasteType->id_sampah))
            ->assertRedirect(route('admin.prices'))
            ->assertSessionHas('success');

        $this->assertDatabaseMissing('jenis_sampah', [
            'id_sampah' => $unusedWasteType->id_sampah,
        ]);

        $this->actingAs($member)->get(route('user.home'))->assertOk()->assertSee($member->nama);
        $this->post(route('logout'))
            ->assertRedirect(route('login'))
            ->assertSessionHas('success');
        $this->assertGuest();
    }

    public function test_legacy_api_routes_are_removed(): void
    {
        $admin = $this->makeUser('no-api-admin@example.test', 'admin');

        $this->actingAs($admin);
        $this->get('/api/dashboard')->assertNotFound();
        $this->get('/api/transactions')->assertNotFound();
        $this->get('/api/prices')->assertNotFound();
        $this->get('/api/withdrawals')->assertNotFound();
        $this->get('/api/rankings')->assertNotFound();
        $this->get('/api/auth/me')->assertNotFound();
    }

    public function test_admin_weighing_requires_minimum_one_kg_per_item_and_shows_decimal_dot_guide(): void
    {
        $member = $this->makeUser('min-weight-member@example.test');
        $admin = $this->makeUser('min-weight-admin@example.test', 'admin');
        $plastic = $this->makeWasteType('Botol plastik', 'Plastik', 6500);
        $paper = $this->makeWasteType('Kardus', 'Kertas', 3800);

        $this->actingAs($member)
            ->get(route('user.deposit'))
            ->assertOk()
            ->assertSee('1 kg per jenis sampah')
            ->assertDontSee('name="actualWeight"', false);

        $this->post(route('user.deposit.store'), [
            'wasteTypeIds' => [$plastic->id_sampah, $paper->id_sampah],
            'deliveryMethod' => 'self_delivery',
        ])->assertRedirect(route('user.deposit'));

        $transaction = Transaction::with('details')->firstOrFail();
        $details = $transaction->details->values();

        $this->actingAs($admin)
            ->get(route('admin.transactions'))
            ->assertOk()
            ->assertSee('titik (.)')
            ->assertSee('5.2')
            ->assertSee('3.9')
            ->assertSee('1 kg');

        $this->put(route('admin.transactions.update', $transaction->id_transaksi), [
            'action' => 'start_weighing',
        ])->assertRedirect();

        // Berat di bawah 1 kg pada salah satu jenis sampah harus ditolak.
        $this->from(route('admin.transactions'))
            ->put(route('admin.transactions.update', $transaction->id_transaksi), [
                'action' => 'finalize_weighing',
                'actualWeights' => [
                    $details[0]->id_detail => '2.5',
                    $details[1]->id_detail => '0.99',
                ],
            ])
            ->assertRedirect(route('admin.transactions'))
            ->assertSessionHasErrors('actualWeights.'.$details[1]->id_detail);

        // Pemisah koma harus ditolak.
        $this->from(route('admin.transactions'))
            ->put(route('admin.transactions.update', $transaction->id_transaksi), [
                'action' => 'finalize_weighing',
                'actualWeights' => [
                    $details[0]->id_detail => '5,2',
                    $details[1]->id_detail => '3.9',
                ],
            ])
            ->assertRedirect(route('admin.transactions'))
            ->assertSessionHasErrors('actualWeights.'.$details[0]->id_detail);

        $this->assertDatabaseHas('transaksi', [
            'id_transaksi' => $transaction->id_transaksi,
            'status' => 'pending',
            'tahap_proses' => 'weighing',
        ]);

        // Berat >= 1 kg dengan pemisah titik berhasil disimpan.
        $this->from(route('admin.transactions'))
            ->put(route('admin.transactions.update', $transaction->id_transaksi), [
                'action' => 'finalize_weighing',
                'actualWeights' => [
                    $details[0]->id_detail => '5.2',
                    $details[1]->id_detail => '3.9',
                ],
            ])
            ->assertRedirect(route('admin.transactions'))
            ->assertSessionHas('success');

        $this->assertDatabaseHas('transaksi', [
            'id_transaksi' => $transaction->id_transaksi,
            'status' => 'approved',
            'tahap_proses' => 'completed',
        ]);
        $this->assertDatabaseHas('detail_transaksi', [
            'id_detail' => $details[0]->id_detail,
            'berat_kg' => 5.2,
            'subtotal' => 33800,
        ]);
        $this->assertDatabaseHas('detail_transaksi', [
            'id_detail' => $details[1]->id_detail,
            'berat_kg' => 3.9,
            'subtotal' => 14820,
        ]);
    }

    public function test_user_can_withdraw_via_cash_without_overwriting_saved_bank_account(): void
    {
        $user = $this->makeUser('cash-member@example.test', 'pengguna', 'Budi Santoso');
        $user->update([
            'bank_tujuan' => 'BCA',
            'nomor_rekening' => '1234567890',
            'nama_rekening' => 'Budi Santoso BCA',
        ]);

        $admin = $this->makeUser('cash-admin@example.test', 'admin');
        $wasteType = $this->makeWasteType('Botol plastik', 'Plastik', 6500);
        $this->makeTransaction($user, $wasteType, 10, 65000, 'approved', 'EB-CASH-BAL');

        $this->actingAs($user)
            ->post(route('user.withdrawals.store'), [
                'amount' => 25000,
                'payoutBank' => 'Cash',
                'accountName' => 'Budi Santoso',
                'saveAccount' => '1',
            ])
            ->assertRedirect(route('user.withdrawals'))
            ->assertSessionHas('success');

        $withdrawal = Withdrawal::firstOrFail();
        $this->assertSame('Cash', $withdrawal->bank_tujuan);
        $this->assertSame('Budi Santoso', $withdrawal->nama_rekening);
        $this->assertSame('pending', $withdrawal->status);

        // Pastikan rekening bank tersimpan milik user tidak tertimpa.
        $user->refresh();
        $this->assertSame('BCA', $user->bank_tujuan);
        $this->assertSame('1234567890', $user->nomor_rekening);
        $this->assertSame('Budi Santoso BCA', $user->nama_rekening);
        $this->assertSame(40000.0, (float) $user->saldo);

        $this->get(route('user.withdrawals'))
            ->assertOk()
            ->assertSee('Cash · Ambil tunai di Bank Sampah · Penerima: Budi Santoso')
            ->assertSee('Menunggu pemeriksaan');

        $this->actingAs($admin)
            ->get(route('admin.withdrawals'))
            ->assertOk()
            ->assertSee('Cash · Ambil tunai di Bank Sampah')
            ->assertSee('Penerima: Budi Santoso');

        $this->from(route('admin.withdrawals'))
            ->put(route('admin.withdrawals.update', $withdrawal->id_penarikan), ['action' => 'approve'])
            ->assertRedirect(route('admin.withdrawals'))
            ->assertSessionHas('success');

        $this->get(route('admin.withdrawals'))
            ->assertOk()
            ->assertSee('Disetujui · siap diambil tunai')
            ->assertSee('Tandai diserahkan tunai');

        $this->actingAs($user)
            ->get(route('user.withdrawals'))
            ->assertOk()
            ->assertSee('Disetujui · siap diambil tunai');

        $this->actingAs($admin)
            ->from(route('admin.withdrawals'))
            ->put(route('admin.withdrawals.update', $withdrawal->id_penarikan), [
                'action' => 'mark_paid',
                'reference' => 'Kwitansi Loket #12',
            ])
            ->assertRedirect(route('admin.withdrawals'))
            ->assertSessionHas('success');

        $this->get(route('admin.withdrawals'))
            ->assertOk()
            ->assertSee('Sudah diserahkan tunai')
            ->assertSee('Catatan: Kwitansi Loket #12');

        $this->actingAs($user)
            ->get(route('user.withdrawals'))
            ->assertOk()
            ->assertSee('Sudah diserahkan tunai')
            ->assertSee('Catatan serah terima: Kwitansi Loket #12');
    }

    public function test_user_home_displays_three_deposit_guide_cards_instead_of_ranking_summary(): void
    {
        $user = $this->makeUser('home-guides@example.test', 'pengguna', 'Siti Aminah');

        $this->actingAs($user)
            ->get(route('user.home'))
            ->assertOk()
            ->assertViewHas('saldoTersedia', 0)
            ->assertViewHas('daftarPanduan', fn (array $panduan): bool => count($panduan) === 3)
            ->assertViewMissing('daftarPeringkat')
            ->assertViewMissing('penggunaSaatIni')
            ->assertSee(route('user.ranking'), false)
            ->assertSee('Botol Plastik')
            ->assertSee('Botol Kaca')
            ->assertSee('Kertas &amp; Koran', false)
            ->assertSee('images/panduan-botol-plastik.jpg')
            ->assertSee('images/panduan-botol-kaca.jpg')
            ->assertSee('images/panduan-kertas-koran.jpg')
            ->assertDontSee('Kontributor teratas')
            ->assertDontSee('Peringkat bulan ini');
    }

    public function test_database_seeder_creates_demo_admin_and_waste_types_idempotently(): void
    {
        app(DatabaseSeeder::class)->run();
        app(DatabaseSeeder::class)->run();

        $admin = User::where('email', 'admin@ecobank.id')->firstOrFail();
        $this->assertSame('admin', $admin->peran);
        $this->assertDatabaseHas('pengurus', [
            'id_pengguna' => $admin->id_pengguna,
            'aktif' => true,
        ]);
        $this->assertGreaterThan(0, WasteType::count());
    }

    public function test_centralized_bank_sampah_location_is_shown_on_deposit_withdrawal_and_home_pages(): void
    {
        $lokasi = config('ecobank.lokasi_bank_sampah');

        $this->get(route('home'))
            ->assertOk()
            ->assertSee($lokasi['nama'])
            ->assertSee($lokasi['alamat'])
            ->assertSee($lokasi['jam_operasional']);

        $user = $this->makeUser('location-member@example.test');
        $this->actingAs($user)
            ->get(route('user.deposit'))
            ->assertOk()
            ->assertSee($lokasi['nama'])
            ->assertSee($lokasi['alamat'])
            ->assertSee($lokasi['jam_operasional'])
            ->assertSee($lokasi['telepon'])
            ->assertSee($lokasi['maps_url'], false);

        $this->get(route('user.withdrawals'))
            ->assertOk()
            ->assertSee($lokasi['nama'])
            ->assertSee($lokasi['alamat'])
            ->assertSee($lokasi['jam_operasional'])
            ->assertSee($lokasi['maps_url'], false);
    }

    public function test_pickup_address_is_saved_to_user_and_prefilled_on_deposit_page(): void
    {
        $wasteType = $this->makeWasteType('Botol PET', 'Plastik', 5000);

        $this->post(route('register.submit'), [
            'name' => 'Warga Baru',
            'email' => 'warga-alamat@example.test',
            'phone' => '081234567890',
            'district' => 'Batam Kota',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ])->assertRedirect(route('user.home'));

        $user = User::where('email', 'warga-alamat@example.test')->firstOrFail();
        $this->assertNull($user->alamat);

        $this->actingAs($user)
            ->post(route('user.deposit.store'), [
                'wasteTypeId' => $wasteType->id_sampah,
                'deliveryMethod' => 'pickup',
                'pickupAddress' => 'Jl. Anggrek No. 5, Batam Kota',
            ])
            ->assertRedirect(route('user.deposit'))
            ->assertSessionHas('success');

        $transaction = Transaction::where('id_pengguna', $user->id_pengguna)->firstOrFail();
        $this->assertSame('Jl. Anggrek No. 5, Batam Kota', $transaction->alamat_jemput);
        $this->assertSame('Jl. Anggrek No. 5, Batam Kota', $user->fresh()->alamat);

        $this->actingAs($user->fresh())
            ->get(route('user.deposit'))
            ->assertOk()
            ->assertSee('Jl. Anggrek No. 5, Batam Kota');

        $this->actingAs($user->fresh())
            ->from(route('user.deposit'))
            ->put(route('user.transactions.update', $transaction->id_transaksi), [
                'action' => 'edit',
                'wasteTypeId' => $wasteType->id_sampah,
                'deliveryMethod' => 'pickup',
                'pickupAddress' => 'Jl. Kenanga No. 12, Batam Kota',
            ])
            ->assertRedirect(route('user.deposit'))
            ->assertSessionHas('success');

        $this->assertSame('Jl. Kenanga No. 12, Batam Kota', $transaction->fresh()->alamat_jemput);
        $this->assertSame('Jl. Kenanga No. 12, Batam Kota', $user->fresh()->alamat);

        $this->actingAs($user->fresh())
            ->post(route('user.deposit.store'), [
                'wasteTypeId' => $wasteType->id_sampah,
                'deliveryMethod' => 'self_delivery',
            ])
            ->assertRedirect(route('user.deposit'))
            ->assertSessionHas('success');

        $this->assertSame('Jl. Kenanga No. 12, Batam Kota', $user->fresh()->alamat);
    }

    private function makeUser(string $email, string $role = 'pengguna', ?string $name = null): User
    {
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
                'aktif' => true,
            ]);
        }

        return $user;
    }

    private function makeWasteType(string $name, string $category, int $price): WasteType
    {
        return WasteType::create([
            'nama_sampah' => $name,
            'kategori' => $category,
            'harga_per_kg' => $price,
            'aktif' => true,
        ]);
    }

    private function makeTransaction(
        User $user,
        WasteType $wasteType,
        float $weight,
        int $value,
        string $status,
        string $code,
        string $stage = 'requested',
        string $method = 'self_delivery',
    ): Transaction {
        $tx = Transaction::create([
            'kode_transaksi' => $code,
            'id_pengguna' => $user->id_pengguna,
            'nama_pelanggan' => $user->nama,
            'tanggal' => now(),
            'status' => $status,
            'tahap_proses' => $status === 'approved' ? 'completed' : $stage,
            'metode_pengiriman' => $method,
        ]);

        TransactionDetail::create([
            'id_transaksi' => $tx->id_transaksi,
            'id_sampah' => $wasteType->id_sampah,
            'berat_kg' => $weight,
            'harga_saat_transaksi' => $wasteType->harga_per_kg,
            'subtotal' => $value,
        ]);

        if ($status === 'approved') {
            app(AvailableBalanceService::class)->syncStoredBalance((int) $user->id_pengguna);
        }

        return $tx;
    }
}
