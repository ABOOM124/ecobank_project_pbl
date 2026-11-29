<?php

namespace Tests\Feature;

use App\Models\Transaction;
use App\Models\TransactionDetail;
use App\Models\User;
use App\Models\WasteType;
use App\Models\Withdrawal;
use App\Services\AvailableBalanceService;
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
            ->postJson('/api/transactions', [
                'wasteTypeIds' => [$botol->id_sampah, $kardus->id_sampah],
                'deliveryMethod' => 'self_delivery',
            ])
            ->assertCreated()
            ->assertJsonPath('data.weight', 0)
            ->assertJsonPath('data.value', 0)
            ->assertJsonPath('data.status', 'pending')
            ->assertJsonPath('data.deliveryMethod', 'self_delivery')
            ->assertJsonPath('data.month', now()->format('Y-m'))
            ->assertJsonCount(2, 'data.items');

        $this->makeTransaction($otherUser, $botol, 10, 65000, 'approved', 'EB-OTHER-APPROVED');

        $this->getJson('/api/transactions')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonCount(2, 'data.0.items')
            ->assertJsonPath('data.0.name', $user->nama)
            ->assertJsonPath('summary.balance', 0)
            ->assertJsonPath('summary.pendingCount', 1);
    }

    public function test_pickup_deposit_requires_confirmation_and_actual_weight_before_credit(): void
    {
        $member = $this->makeUser('pickup-member@example.test');
        $admin = $this->makeUser('pickup-admin@example.test', 'admin');
        $wasteType = $this->makeWasteType('Botol plastik', 'Plastik', 6500);

        $this->actingAs($member)
            ->postJson('/api/transactions', [
                'wasteTypeId' => $wasteType->id_sampah,
                'deliveryMethod' => 'pickup',
                'pickupAddress' => 'Jl. Melati No. 10, Batam Kota',
            ])
            ->assertCreated()
            ->assertJsonPath('data.status', 'pending')
            ->assertJsonPath('data.stage', 'requested')
            ->assertJsonPath('data.deliveryMethod', 'pickup');

        $transaction = Transaction::firstOrFail();
        $this->actingAs($admin)
            ->putJson('/api/transactions/'.$transaction->id_transaksi, [
                'action' => 'finalize_weighing',
                'actualWeight' => '2.50',
            ])
            ->assertConflict();

        $this->putJson('/api/transactions/'.$transaction->id_transaksi, ['action' => 'confirm_pickup'])
            ->assertOk()
            ->assertJsonPath('data.status', 'pending')
            ->assertJsonPath('data.stage', 'pickup_confirmed');

        $this->putJson('/api/transactions/'.$transaction->id_transaksi, ['action' => 'start_weighing'])
            ->assertOk()
            ->assertJsonPath('data.status', 'pending')
            ->assertJsonPath('data.stage', 'weighing');

        $this->assertDatabaseHas('transaksi', [
            'id_transaksi' => $transaction->id_transaksi,
            'status' => 'pending',
            'tahap_proses' => 'weighing',
        ]);
        $this->assertDatabaseHas('detail_transaksi', [
            'id_transaksi' => $transaction->id_transaksi,
            'subtotal' => 0,
        ]);

        $this->putJson('/api/transactions/'.$transaction->id_transaksi, [
            'action' => 'finalize_weighing',
            'actualWeight' => '3.25',
        ])
            ->assertOk()
            ->assertJsonPath('data.status', 'approved')
            ->assertJsonPath('data.stage', 'completed')
            ->assertJsonPath('data.weight', 3.25)
            ->assertJsonPath('data.value', 21125);

        $this->assertDatabaseHas('transaksi', [
            'id_transaksi' => $transaction->id_transaksi,
            'metode_pengiriman' => 'pickup',
            'status' => 'approved',
            'id_pengurus' => $admin->ensurePengurusId(),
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
            ->postJson('/api/transactions', [
                'wasteTypeId' => $wasteType->id_sampah,
                'deliveryMethod' => 'self_delivery',
            ])
            ->assertCreated()
            ->assertJsonPath('data.stage', 'requested')
            ->assertJsonPath('data.deliveryMethod', 'self_delivery');

        $transaction = Transaction::firstOrFail();
        $this->actingAs($admin)
            ->putJson('/api/transactions/'.$transaction->id_transaksi, ['action' => 'start_weighing'])
            ->assertOk()
            ->assertJsonPath('data.status', 'pending')
            ->assertJsonPath('data.stage', 'weighing');

        $this->putJson('/api/transactions/'.$transaction->id_transaksi, [
            'action' => 'finalize_weighing',
            'actualWeight' => '3.50',
        ])
            ->assertOk()
            ->assertJsonPath('data.status', 'approved')
            ->assertJsonPath('data.value', 13300);

        $this->actingAs($member)
            ->getJson('/api/transactions')
            ->assertOk()
            ->assertJsonPath('summary.balance', 13300)
            ->assertJsonPath('summary.approvedWeight', 3.5)
            ->assertJsonPath('summary.pendingCount', 0)
            ->assertJsonPath('data.0.status', 'approved')
            ->assertJsonPath('data.0.value', 13300);
    }

    public function test_admin_can_weigh_each_type_in_a_multi_type_request_together(): void
    {
        $member = $this->makeUser('multi-weigh-member@example.test');
        $admin = $this->makeUser('multi-weigh-admin@example.test', 'admin');
        $plastic = $this->makeWasteType('Botol plastik', 'Plastik', 6500);
        $cardboard = $this->makeWasteType('Kardus', 'Kertas', 3800);

        $response = $this->actingAs($member)
            ->postJson('/api/transactions', [
                'wasteTypeIds' => [$plastic->id_sampah, $cardboard->id_sampah],
                'deliveryMethod' => 'self_delivery',
            ])
            ->assertCreated()
            ->assertJsonCount(2, 'data.items');

        $dbId = $response->json('data.dbId');
        $items = $response->json('data.items');
        $weightsByDetailId = [
            $items[0]['detailId'] => '2.50',
            $items[1]['detailId'] => '3.25',
        ];

        $this->actingAs($admin)
            ->putJson('/api/transactions/'.$dbId, ['action' => 'start_weighing'])
            ->assertOk()
            ->assertJsonPath('data.stage', 'weighing');

        $this->putJson('/api/transactions/'.$dbId, [
            'action' => 'finalize_weighing',
            'actualWeights' => $weightsByDetailId,
        ])
            ->assertOk()
            ->assertJsonPath('data.status', 'approved')
            ->assertJsonPath('data.weight', 5.75)
            ->assertJsonPath('data.value', 28600);

        $this->assertDatabaseHas('detail_transaksi', [
            'id_detail' => $items[0]['detailId'],
            'berat_kg' => 2.5,
            'subtotal' => 16250,
        ]);
        $this->assertDatabaseHas('detail_transaksi', [
            'id_detail' => $items[1]['detailId'],
            'berat_kg' => 3.25,
            'subtotal' => 12350,
        ]);

        $this->actingAs($member)
            ->getJson('/api/transactions')
            ->assertOk()
            ->assertJsonPath('summary.balance', 28600)
            ->assertJsonPath('summary.approvedWeight', 5.75)
            ->assertJsonPath('summary.pendingCount', 0);
    }

    public function test_user_can_edit_and_cancel_only_their_unprocessed_deposits(): void
    {
        $member = $this->makeUser('deposit-actions-member@example.test');
        $otherMember = $this->makeUser('deposit-actions-other@example.test');
        $admin = $this->makeUser('deposit-actions-admin@example.test', 'admin');
        $wasteType = $this->makeWasteType('Botol plastik', 'Plastik', 6500);
        $otherWasteType = $this->makeWasteType('Kardus', 'Kertas', 3800);

        $this->actingAs($member)
            ->postJson('/api/transactions', [
                'wasteTypeId' => $wasteType->id_sampah,
                'deliveryMethod' => 'self_delivery',
            ])
            ->assertCreated();
        $transaction = Transaction::firstOrFail();

        $this->actingAs($otherMember)
            ->putJson('/api/transactions/'.$transaction->id_transaksi, ['action' => 'cancel'])
            ->assertNotFound();

        $this->actingAs($member)
            ->putJson('/api/transactions/'.$transaction->id_transaksi, [
                'action' => 'edit',
                'wasteTypeId' => $otherWasteType->id_sampah,
                'deliveryMethod' => 'pickup',
                'pickupAddress' => 'Jl. Melati No. 10',
            ])
            ->assertOk()
            ->assertJsonPath('data.weight', 0)
            ->assertJsonPath('data.value', 0);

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
            ->putJson('/api/transactions/'.$transaction->id_transaksi, ['action' => 'confirm_pickup'])
            ->assertOk();
        $this->actingAs($member)
            ->putJson('/api/transactions/'.$transaction->id_transaksi, ['action' => 'cancel'])
            ->assertConflict();
        $this->actingAs($admin)
            ->putJson('/api/transactions/'.$transaction->id_transaksi, ['action' => 'start_weighing'])
            ->assertOk();
        $this->actingAs($member)
            ->putJson('/api/transactions/'.$transaction->id_transaksi, [
                'action' => 'edit',
                'wasteTypeId' => $wasteType->id_sampah,
                'deliveryMethod' => 'self_delivery',
            ])
            ->assertConflict();

        $this->actingAs($admin)
            ->putJson('/api/transactions/'.$transaction->id_transaksi, ['action' => 'cancel'])
            ->assertOk()
            ->assertJsonPath('data.status', 'cancelled');
    }

    public function test_user_can_cancel_self_delivery_while_admin_is_weighing_before_approval(): void
    {
        $member = $this->makeUser('self-cancel-member@example.test');
        $wasteType = $this->makeWasteType('Botol plastik', 'Plastik', 6500);
        $transaction = $this->makeTransaction($member, $wasteType, 2, 13000, 'pending', 'EB-SELF-CANCEL', 'weighing');

        $this->actingAs($member)
            ->putJson('/api/transactions/'.$transaction->id_transaksi, ['action' => 'cancel'])
            ->assertOk()
            ->assertJsonPath('data.status', 'cancelled');
    }

    public function test_admin_cannot_edit_weight_and_completed_deposits_are_final(): void
    {
        $member = $this->makeUser('deposit-correction-member@example.test');
        $admin = $this->makeUser('deposit-correction-admin@example.test', 'admin');
        $wasteType = $this->makeWasteType('Botol plastik', 'Plastik', 6500);
        $transaction = $this->makeTransaction($member, $wasteType, 2, 13000, 'pending', 'EB-EDIT-COMPLETED', 'weighing');

        $this->actingAs($admin)
            ->putJson('/api/transactions/'.$transaction->id_transaksi, [
                'action' => 'edit_weight',
                'actualWeight' => '3.25',
            ])
            ->assertUnprocessable();

        $this->putJson('/api/transactions/'.$transaction->id_transaksi, [
            'action' => 'finalize_weighing',
            'actualWeight' => '3.25',
        ])
            ->assertOk()
            ->assertJsonPath('data.status', 'approved')
            ->assertJsonPath('data.stage', 'completed');

        $this->actingAs($member)
            ->getJson('/api/transactions')
            ->assertOk()
            ->assertJsonPath('summary.balance', 21125)
            ->assertJsonPath('summary.approvedWeight', 3.25);

        $this->putJson('/api/transactions/'.$transaction->id_transaksi, ['action' => 'cancel'])
            ->assertConflict();
    }

    public function test_pickup_address_is_required_only_for_pickup_deposits(): void
    {
        $user = $this->makeUser('pickup-address@example.test');
        $wasteType = $this->makeWasteType('Kardus', 'Kertas', 3800);

        $this->actingAs($user)
            ->postJson('/api/transactions', [
                'wasteTypeId' => $wasteType->id_sampah,
                'deliveryMethod' => 'pickup',
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('pickupAddress');
    }

    public function test_only_admin_can_change_waste_prices(): void
    {
        $member = $this->makeUser('member@example.test');
        $this->actingAs($member)
            ->postJson('/api/prices', [
                'name' => 'Kardus',
                'category' => 'Kertas',
                'price' => 3800,
            ])
            ->assertForbidden();

        $admin = $this->makeUser('admin@example.test', 'admin');
        $this->actingAs($admin)
            ->postJson('/api/prices', [
                'name' => 'Kardus',
                'category' => 'Kertas',
                'price' => 3800,
            ])
            ->assertCreated()
            ->assertJsonPath('data.price', 3800);
    }

    public function test_admin_dashboard_summary_uses_approved_transactions_and_current_periods(): void
    {
        $admin = $this->makeUser('dashboard-admin@example.test', 'admin');
        $member = $this->makeUser('dashboard-member@example.test');
        $wasteType = $this->makeWasteType('Botol plastik', 'Plastik', 6500);

        $this->makeTransaction($member, $wasteType, 2.5, 16250, 'approved', 'EB-DASH-APPROVED');
        $this->makeTransaction($member, $wasteType, 3, 19500, 'pending', 'EB-DASH-PENDING');
        $this->makeTransaction($member, $wasteType, 1.5, 9750, 'weighing', 'EB-DASH-WEIGHING', 'weighing', 'pickup');

        $this->actingAs($admin)
            ->getJson('/api/dashboard')
            ->assertOk()
            ->assertJsonPath('data.totalTransactions', 3)
            ->assertJsonPath('data.totalMembers', 1)
            ->assertJsonPath('data.pendingTransactions', 2)
            ->assertJsonPath('data.totalWeight', 2.5)
            ->assertJsonPath('data.totalValue', 16250)
            ->assertJsonPath('data.monthlyWeight', 2.5)
            ->assertJsonPath('data.monthlyTransactions', 1)
            ->assertJsonCount(7, 'data.chartWeights')
            ->assertJsonPath('data.chartPeriod', '7d');
    }

    public function test_admin_navigation_shows_the_server_rendered_pending_request_count(): void
    {
        $admin = $this->makeUser('pending-count-admin@example.test', 'admin');
        $member = $this->makeUser('pending-count-member@example.test');
        $wasteType = $this->makeWasteType('Botol plastik', 'Plastik', 6500);

        $this->makeTransaction($member, $wasteType, 1, 6500, 'pending', 'EB-PENDING-1');
        $this->makeTransaction($member, $wasteType, 1, 6500, 'pickup_confirmed', 'EB-PENDING-2');
        $this->makeTransaction($member, $wasteType, 1, 6500, 'weighing', 'EB-PENDING-3');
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
            ->getJson('/api/dashboard?period=7d')
            ->assertOk()
            ->assertJsonCount(7, 'data.chartWeights')
            ->assertJsonPath('data.chartPeriod', '7d')
            ->assertJsonPath('data.chartWeights.6.weight', 1.5);

        $this->getJson('/api/dashboard?period=30d')
            ->assertOk()
            ->assertJsonCount(30, 'data.chartWeights')
            ->assertJsonPath('data.chartPeriod', '30d')
            ->assertJsonPath('data.chartWeights.21.weight', 2);

        $this->getJson('/api/dashboard?period=12m')
            ->assertOk()
            ->assertJsonCount(12, 'data.chartWeights')
            ->assertJsonPath('data.chartPeriod', '12m')
            ->assertJsonPath('data.chartWeights.9.weight', 4)
            ->assertJsonPath('data.chartWeights.10.weight', 3);

        $this->getJson('/api/dashboard?period=invalid')
            ->assertUnprocessable()
            ->assertJsonValidationErrors('period');
    }

    public function test_login_supports_remember_me_and_existing_password_hash(): void
    {
        $user = $this->makeUser('login@example.test');

        $this->postJson('/api/auth', [
            'action' => 'login',
            'email' => $user->email,
            'password' => 'password123',
            'remember' => true,
        ])
            ->assertOk()
            ->assertJsonPath('data.id', $user->id_pengguna)
            ->assertJsonPath('data.role', 'pengguna');

        $this->assertNotNull($user->fresh()->remember_token);
    }

    public function test_newly_registered_user_is_signed_in_and_can_open_their_dashboard(): void
    {
        $this->postJson('/api/auth', [
            'action' => 'register',
            'name' => 'Pengguna Baru',
            'email' => 'new-user@example.test',
            'phone' => '081234567890',
            'district' => 'Batam Kota',
            'password' => 'password123',
        ])
            ->assertCreated()
            ->assertJsonPath('data.email', 'new-user@example.test')
            ->assertJsonPath('data.role', 'pengguna');

        $user = User::where('email', 'new-user@example.test')->firstOrFail();
        $this->assertAuthenticatedAs($user);
        $this->get(route('user.home'))->assertOk();
    }

    public function test_user_and_admin_can_update_their_own_profile(): void
    {
        foreach (['pengguna', 'admin'] as $role) {
            $user = $this->makeUser($role.'-profile@example.test', $role);

            $this->actingAs($user)
                ->putJson('/api/profile', [
                    'name' => 'Updated '.$role,
                    'email' => $user->email,
                    'phone' => '081234567891',
                    'district' => 'Nongsa',
                ])
                ->assertOk()
                ->assertJsonPath('data.name', 'Updated '.$role)
                ->assertJsonPath('data.phone', '081234567891')
                ->assertJsonPath('data.district', 'Nongsa');

            $this->assertDatabaseHas('pengguna', [
                'id_pengguna' => $user->id_pengguna,
                'nama' => 'Updated '.$role,
                'telepon' => '081234567891',
                'kecamatan' => 'Nongsa',
            ]);

            $this->putJson('/api/profile', [
                'name' => 'Updated '.$role,
                'email' => $user->email,
                'phone' => '081234567891',
                'district' => 'Nongsa',
                'password' => str_repeat('é', 40),
                'currentPassword' => 'password123',
            ])
                ->assertUnprocessable()
                ->assertJsonValidationErrors('password');

            $this->putJson('/api/profile', [
                'name' => 'Updated '.$role,
                'email' => $user->email,
                'phone' => '081234567891',
                'district' => 'Nongsa',
                'password' => 'new-password-123',
                'currentPassword' => 'password123',
            ])->assertOk();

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
            ->assertSee('Informasi pribadi')
            ->assertSee('data-user-profile-rank')
            ->assertDontSee('data-admin-total-transactions');

        $admin = $this->makeUser('pages-admin@example.test', 'admin');
        $this->actingAs($admin)
            ->get(route('profile'))
            ->assertOk()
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
            ->assertSee('Tarik saldo')
            ->assertSee('Saldo tersedia')
            ->assertSee('Riwayat penarikan')
            ->assertDontSee('Rp 2.500');

        $this->postJson(route('api.withdrawals.store'), [
            'amount' => 4000,
            'payoutBank' => 'BCA',
            'accountNumber' => '1234567890',
            'accountName' => $user->nama,
        ])->assertUnprocessable();

        $this->postJson(route('api.withdrawals.store'), [
            'amount' => 50000,
            'payoutBank' => 'BCA',
            'accountNumber' => '1234567890',
            'accountName' => $user->nama,
            'saveAccount' => true,
        ])
            ->assertCreated()
            ->assertJsonPath('data.status', 'pending')
            ->assertJsonPath('data.accountNumber', '••••••7890')
            ->assertJsonPath('summary.availableBalance', 80000);

        $withdrawal = Withdrawal::firstOrFail();
        $this->assertSame('1234567890', $withdrawal->nomor_rekening);
        $this->assertNotSame('1234567890', $withdrawal->getRawOriginal('nomor_rekening'));
        $this->assertSame('1234567890', $user->fresh()->nomor_rekening);
        $this->assertSame(80000.0, (float) $user->fresh()->saldo);

        $otherUser = $this->makeUser('withdraw-other@example.test');
        $this->actingAs($otherUser)
            ->getJson(route('api.withdrawals'))
            ->assertOk()
            ->assertJsonCount(0, 'data')
            ->assertJsonPath('summary.availableBalance', 0);
        $this->postJson(route('api.withdrawals.cancel', $withdrawal->id_penarikan))
            ->assertNotFound();

        $this->actingAs($user)
            ->postJson(route('api.withdrawals.store'), [
                'amount' => 80001,
                'payoutBank' => 'BCA',
                'accountNumber' => '1234567890',
                'accountName' => $user->nama,
            ])->assertUnprocessable();

        $this->actingAs($user)
            ->putJson(route('api.withdrawals.update', $withdrawal->id_penarikan), ['action' => 'approve'])
            ->assertForbidden();

        $this->actingAs($admin)
            ->get(route('admin.withdrawals'))
            ->assertOk()
            ->assertSee('Semua permintaan');
        $this->getJson(route('api.withdrawals'))
            ->assertOk()
            ->assertJsonPath('data.0.accountNumber', '1234567890');
        $this->putJson(route('api.withdrawals.update', $withdrawal->id_penarikan), ['action' => 'mark_paid'])
            ->assertConflict();

        $this->putJson(route('api.withdrawals.update', $withdrawal->id_penarikan), ['action' => 'approve'])
            ->assertOk()
            ->assertJsonPath('data.status', 'approved');

        $this->putJson(route('api.withdrawals.update', $withdrawal->id_penarikan), [
            'action' => 'mark_paid',
            'reference' => 'TRF-001',
        ])
            ->assertOk()
            ->assertJsonPath('data.status', 'paid')
            ->assertJsonPath('data.transferReference', 'TRF-001');
    }

    public function test_rejected_or_cancelled_withdrawal_releases_reserved_balance(): void
    {
        $user = $this->makeUser('withdraw-release@example.test');
        $admin = $this->makeUser('withdraw-reviewer@example.test', 'admin');
        $wasteType = $this->makeWasteType('Kardus', 'Kertas', 3800);
        $this->makeTransaction($user, $wasteType, 5, 19000, 'approved', 'EB-WITHDRAW-RELEASE');

        $this->actingAs($user)->postJson(route('api.withdrawals.store'), [
            'amount' => 10000,
            'payoutBank' => 'DANA',
            'accountNumber' => '081234567890',
            'accountName' => $user->nama,
        ])->assertCreated();
        $withdrawal = Withdrawal::firstOrFail();

        $this->postJson(route('api.withdrawals.cancel', $withdrawal->id_penarikan))
            ->assertOk()
            ->assertJsonPath('data.status', 'cancelled');
        $this->getJson(route('api.withdrawals'))
            ->assertJsonPath('summary.availableBalance', 19000);

        $this->postJson(route('api.withdrawals.store'), [
            'amount' => 10000,
            'payoutBank' => 'DANA',
            'accountNumber' => '081234567890',
            'accountName' => $user->nama,
        ])->assertCreated();
        $secondWithdrawal = Withdrawal::latest('id_penarikan')->firstOrFail();

        $this->actingAs($admin)
            ->putJson(route('api.withdrawals.update', $secondWithdrawal->id_penarikan), [
                'action' => 'reject',
                'reason' => 'Nama rekening tidak sesuai.',
            ])
            ->assertOk()
            ->assertJsonPath('data.status', 'rejected')
            ->assertJsonPath('data.rejectionReason', 'Nama rekening tidak sesuai.');

        $this->actingAs($user)
            ->getJson(route('api.withdrawals'))
            ->assertJsonPath('summary.availableBalance', 19000);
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
            ->assertViewHas('reportMonth', now()->format('Y-m'))
            ->assertViewHas('monthSummary.transactionCount', 2)
            ->assertViewHas('monthSummary.pendingCount', 1)
            ->assertViewHas('monthSummary.approvedWeight', 2.5)
            ->assertViewHas('monthSummary.approvedValue', 16250);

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
            ->assertViewHas('transactions', fn ($transactions): bool => $transactions->count() === 1
                && count($transactions->first()->items) === 4
                && $transactions->first()->weight_kg === 5.0
                && $transactions->first()->total_value === 23400);
    }

    public function test_admin_ranking_lists_up_to_one_hundred_submitted_contributors_for_this_month(): void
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

        $pendingUser = $this->makeUser('pending-rank@example.test', 'pengguna', 'Pending Member');
        $this->makeTransaction($pendingUser, $wasteType, 90, 90 * 6500, 'pending', 'EB-RANK-PENDING');

        $lastMonthUser = $this->makeUser('old-rank@example.test', 'pengguna', 'Last Month Member');
        $oldTx = $this->makeTransaction($lastMonthUser, $wasteType, 1000, 1000 * 6500, 'approved', 'EB-RANK-OLD');
        $oldTx->update(['tanggal' => now()->subMonth()]);

        $this->actingAs($admin)
            ->get(route('admin.ranking'))
            ->assertOk()
            ->assertViewHas('rankings', fn ($rankings): bool => $rankings->count() === 100)
            ->assertViewHas('totalContributors', 102)
            ->assertSee('Member 001')
            ->assertSee('Member 099')
            ->assertDontSee('Member 101')
            ->assertSee('Pending Member')
            ->assertDontSee('Last Month Member');

        $member = User::where('email', 'rank050@example.test')->firstOrFail();
        $this->actingAs($member)
            ->getJson(route('api.rankings'))
            ->assertOk()
            ->assertJsonCount(100, 'data.rankings')
            ->assertJsonPath('data.currentUser.rank', 51);
    }

    public function test_admin_promoted_in_db_automatically_gets_pengurus_row_for_transactions(): void
    {
        $member = $this->makeUser('fk-member@example.test');
        $promotedAdmin = $this->makeUser('fk-admin@example.test');
        DB::table('pengguna')->where('id_pengguna', $promotedAdmin->id_pengguna)->update(['peran' => 'admin']);
        $promotedAdmin->refresh();

        $this->assertDatabaseMissing('pengurus', ['id_pengguna' => $promotedAdmin->id_pengguna]);

        $wasteType = $this->makeWasteType('Botol plastik', 'Plastik', 6500);
        $transaction = $this->makeTransaction($member, $wasteType, 0, 0, 'pending', 'EB-FK-TEST', 'requested');

        $this->actingAs($promotedAdmin)
            ->putJson('/api/transactions/'.$transaction->id_transaksi, ['action' => 'start_weighing'])
            ->assertOk()
            ->assertJsonPath('data.stage', 'weighing');

        $pengurus = DB::table('pengurus')->where('id_pengguna', $promotedAdmin->id_pengguna)->first();
        $this->assertNotNull($pengurus);
        $this->assertDatabaseHas('transaksi', [
            'id_transaksi' => $transaction->id_transaksi,
            'id_pengurus' => $pengurus->id_pengurus,
        ]);
    }

    public function test_auth_endpoint_rate_limits_repeated_login_attempts(): void
    {
        $payload = [
            'action' => 'login',
            'email' => 'rate-limit@example.test',
            'password' => 'incorrect-password',
        ];

        for ($attempt = 0; $attempt < 5; $attempt++) {
            $this->postJson('/api/auth', $payload)->assertUnauthorized();
        }

        $this->postJson('/api/auth', $payload)->assertTooManyRequests();
    }

    public function test_auth_endpoint_rate_limits_registration_spam_per_ip(): void
    {
        for ($attempt = 0; $attempt < 10; $attempt++) {
            $this->postJson('/api/auth', [
                'action' => 'register',
                'email' => "rate-limit-{$attempt}@example.test",
            ])->assertUnprocessable();
        }

        $this->postJson('/api/auth', [
            'action' => 'register',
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
            ->assertViewHas('monthSummary.transactionCount', 1);
    }

    public function test_public_and_remaining_authenticated_views_and_price_crud_work(): void
    {
        $this->get(route('home'))->assertOk()->assertSee('EcoBank');
        $this->get(route('login'))->assertOk()->assertSee('Selamat Datang');

        $admin = $this->makeUser('smoke-admin@example.test', 'admin');
        $member = $this->makeUser('smoke-member@example.test');
        $wasteType = $this->makeWasteType('Kardus', 'Kertas', 3800);
        $unusedWasteType = $this->makeWasteType('Botol kaca', 'Kaca', 1800);
        $this->makeTransaction($member, $wasteType, 1, 3800, 'approved', 'EB-SMOKE-1');

        $this->actingAs($admin)->get(route('admin.prices'))->assertOk()->assertSee('Layanan');
        $this->get(route('admin.ranking'))->assertOk()->assertSee('Peringkat bulan ini');

        $this->putJson('/api/prices/'.$unusedWasteType->id_sampah, [
            'name' => 'Botol kaca bening',
            'category' => 'Kaca',
            'price' => 2000,
        ])->assertOk()->assertJsonPath('data.price', 2000);

        $this->deleteJson('/api/prices/'.$wasteType->id_sampah)->assertConflict();
        $this->deleteJson('/api/prices/'.$unusedWasteType->id_sampah)->assertOk();

        $this->actingAs($member)->get(route('user.home'))->assertOk()->assertSee($member->nama);
        $this->postJson('/api/auth', ['action' => 'logout'])
            ->assertOk()
            ->assertJsonPath('data.loggedOut', true);
        $this->assertGuest();
    }

    private function makeUser(string $email, string $role = 'pengguna', ?string $name = null): User
    {
        return User::create([
            'nama' => $name ?? 'EcoBank Member',
            'email' => $email,
            'telepon' => '081234567890',
            'kecamatan' => 'Batam Kota',
            'password' => Hash::make('password123'),
            'peran' => $role,
        ]);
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
