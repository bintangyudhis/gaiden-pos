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

class PenggunaTest extends TestCase
{
    use RefreshDatabase;

    private User $owner;

    private User $admin;

    private User $kasir;

    private Outlet $outlet;

    private Outlet $outletLain;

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
        $this->outletLain = Outlet::factory()->create();
    }

    public function test_halaman_pengguna_hanya_untuk_owner(): void
    {
        $this->actingAs($this->owner)->get('/pengguna')->assertOk();
        $this->actingAs($this->admin)->get('/pengguna')->assertForbidden();
        $this->actingAs($this->kasir)->get('/pengguna')->assertForbidden();
    }

    public function test_owner_bisa_membuat_pengguna_kasir_dengan_outlet(): void
    {
        $response = $this->actingAs($this->owner)->post('/pengguna', [
            'name' => 'Kasir Baru',
            'email' => 'kasirbaru@example.com',
            'password' => 'rahasia123',
            'password_confirmation' => 'rahasia123',
            'role' => 'kasir',
            'outlet_id' => $this->outlet->id,
        ]);

        $response->assertRedirect(route('pengguna.index'));

        $user = User::where('email', 'kasirbaru@example.com')->firstOrFail();
        $this->assertTrue($user->hasRole('kasir'));
        $this->assertSame($this->outlet->id, $user->outlet_id);
        $this->assertNotNull($user->email_verified_at);

        $this->assertDatabaseHas('activity_logs', [
            'user_id' => $this->owner->id,
            'action' => ActivityLog::ACTION_PENGGUNA_DIBUAT,
        ]);
    }

    public function test_admin_tidak_bisa_membuat_pengguna(): void
    {
        $this->actingAs($this->admin)->post('/pengguna', [
            'name' => 'Kasir Baru',
            'email' => 'kasirbaru@example.com',
            'password' => 'rahasia123',
            'password_confirmation' => 'rahasia123',
            'role' => 'kasir',
        ])->assertForbidden();

        $this->assertDatabaseMissing('users', ['email' => 'kasirbaru@example.com']);
    }

    public function test_owner_bisa_mengubah_peran_dan_outlet_pengguna(): void
    {
        $response = $this->actingAs($this->owner)->put('/pengguna/'.$this->kasir->id, [
            'role' => 'admin',
            'outlet_id' => $this->outletLain->id,
        ]);

        $response->assertRedirect(route('pengguna.index'));

        $this->kasir->refresh();
        $this->assertTrue($this->kasir->hasRole('admin'));
        $this->assertSame($this->outletLain->id, $this->kasir->outlet_id);

        $this->assertDatabaseHas('activity_logs', [
            'user_id' => $this->owner->id,
            'action' => ActivityLog::ACTION_PENGGUNA_DIUBAH,
        ]);
    }

    public function test_owner_tidak_bisa_mengubah_peran_sendiri(): void
    {
        $this->actingAs($this->owner)->put('/pengguna/'.$this->owner->id, [
            'role' => 'kasir',
            'outlet_id' => null,
        ])->assertSessionHasErrors('role');

        $this->assertTrue($this->owner->refresh()->hasRole('owner'));
    }

    public function test_owner_bisa_menghapus_pengguna_tapi_tidak_dirinya_sendiri(): void
    {
        $this->actingAs($this->owner)
            ->delete('/pengguna/'.$this->kasir->id)
            ->assertRedirect(route('pengguna.index'));

        $this->assertDatabaseMissing('users', ['id' => $this->kasir->id]);

        $this->actingAs($this->owner)
            ->delete('/pengguna/'.$this->owner->id)
            ->assertSessionHasErrors('pengguna');

        $this->assertDatabaseHas('users', ['id' => $this->owner->id]);
    }

    public function test_kasir_dengan_outlet_asal_tidak_bisa_checkout_di_outlet_lain(): void
    {
        $this->kasir->update(['outlet_id' => $this->outlet->id]);
        app(ShiftService::class)->openShift($this->kasir->id, $this->outlet->id, 100000);

        $kopi = Product::factory()->create(['selling_price' => 12000, 'stock' => 10]);

        $this->actingAs($this->kasir)->post('/kasir', [
            'outlet_id' => $this->outletLain->id,
            'items' => [['product_id' => $kopi->id, 'qty' => 1, 'discount' => 0]],
            'tax_enabled' => false,
            'payments' => [['method' => 'tunai', 'amount' => 12000]],
        ])->assertSessionHasErrors('outlet_id');

        $this->assertDatabaseCount('sales', 0);
    }

    public function test_kasir_dengan_outlet_asal_bisa_checkout_di_outletnya(): void
    {
        $this->kasir->update(['outlet_id' => $this->outlet->id]);
        app(ShiftService::class)->openShift($this->kasir->id, $this->outlet->id, 100000);

        $kopi = Product::factory()->create(['selling_price' => 12000, 'stock' => 10]);

        $this->actingAs($this->kasir)->post('/kasir', [
            'outlet_id' => $this->outlet->id,
            'items' => [['product_id' => $kopi->id, 'qty' => 1, 'discount' => 0]],
            'tax_enabled' => false,
            'payments' => [['method' => 'tunai', 'amount' => 12000]],
        ])->assertRedirect();

        $this->assertDatabaseCount('sales', 1);
    }
}
