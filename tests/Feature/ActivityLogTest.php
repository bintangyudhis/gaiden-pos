<?php

namespace Tests\Feature;

use App\Models\ActivityLog;
use App\Models\Outlet;
use App\Models\Product;
use App\Models\User;
use App\Services\ShiftService;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ActivityLogTest extends TestCase
{
    use RefreshDatabase;

    private User $owner;

    private User $admin;

    private User $kasir;

    private Outlet $outlet;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolePermissionSeeder::class);
        $this->owner = User::factory()->create();
        $this->owner->assignRole('owner');
        $this->admin = User::factory()->create();
        $this->admin->assignRole('admin');
        $this->kasir = User::factory()->create();
        $this->kasir->assignRole('kasir');
        $this->outlet = Outlet::factory()->create();
    }

    public function test_checkout_mencatat_log_penjualan(): void
    {
        app(ShiftService::class)->openShift($this->kasir->id, $this->outlet->id, 100000);

        $kopi = Product::factory()->create(['selling_price' => 12000, 'stock' => 10]);

        $this->actingAs($this->kasir)->post('/kasir', [
            'outlet_id' => $this->outlet->id,
            'items' => [['product_id' => $kopi->id, 'qty' => 1, 'discount' => 0]],
            'tax_enabled' => false,
            'payments' => [['method' => 'tunai', 'amount' => 12000]],
        ])->assertRedirect();

        $this->assertDatabaseHas('activity_logs', [
            'user_id' => $this->kasir->id,
            'outlet_id' => $this->outlet->id,
            'action' => ActivityLog::ACTION_PENJUALAN_DIBUAT,
        ]);
    }

    public function test_batalkan_transaksi_mencatat_log_void(): void
    {
        app(ShiftService::class)->openShift($this->kasir->id, $this->outlet->id, 100000);

        $kopi = Product::factory()->create(['selling_price' => 12000, 'stock' => 10]);

        $this->actingAs($this->kasir)->post('/kasir', [
            'outlet_id' => $this->outlet->id,
            'items' => [['product_id' => $kopi->id, 'qty' => 1, 'discount' => 0]],
            'tax_enabled' => false,
            'payments' => [['method' => 'tunai', 'amount' => 12000]],
        ]);

        $sale = \App\Models\Sale::first();

        $this->actingAs($this->owner)->post('/penjualan/'.$sale->id.'/batal', [
            'void_reason' => 'Pelanggan batal',
        ])->assertRedirect();

        $this->assertDatabaseHas('activity_logs', [
            'user_id' => $this->owner->id,
            'action' => ActivityLog::ACTION_PENJUALAN_DIBATALKAN,
        ]);
    }

    public function test_buka_dan_tutup_shift_mencatat_log(): void
    {
        $shift = app(ShiftService::class)->openShift($this->kasir->id, $this->outlet->id, 100000);

        $this->assertDatabaseHas('activity_logs', [
            'user_id' => $this->kasir->id,
            'action' => ActivityLog::ACTION_SHIFT_DIBUKA,
        ]);

        app(ShiftService::class)->closeShift($shift, 100000);

        $this->assertDatabaseHas('activity_logs', [
            'user_id' => $this->kasir->id,
            'action' => ActivityLog::ACTION_SHIFT_DITUTUP,
        ]);
    }

    public function test_login_mencatat_log(): void
    {
        $this->post('/login', [
            'email' => $this->kasir->email,
            'password' => 'password',
        ])->assertRedirect(route('dashboard'));

        $this->assertDatabaseHas('activity_logs', [
            'user_id' => $this->kasir->id,
            'action' => ActivityLog::ACTION_LOGIN,
        ]);
    }

    public function test_halaman_log_bisa_dibuka_owner_dan_admin(): void
    {
        $this->actingAs($this->owner)->get('/log')->assertOk();
        $this->actingAs($this->admin)->get('/log')->assertOk();
    }

    public function test_halaman_log_ditolak_untuk_kasir(): void
    {
        $this->actingAs($this->kasir)->get('/log')->assertForbidden();
    }

    public function test_filter_log_berdasarkan_aksi(): void
    {
        ActivityLog::create([
            'user_id' => $this->kasir->id,
            'action' => ActivityLog::ACTION_LOGIN,
            'description' => 'Kasir masuk ke aplikasi.',
        ]);

        $response = $this->actingAs($this->owner)->get('/log?action=login');

        $response->assertOk();
        $response->assertInertia(fn ($page) => $page
            ->where('logs.data.0.action', ActivityLog::ACTION_LOGIN));
    }
}
