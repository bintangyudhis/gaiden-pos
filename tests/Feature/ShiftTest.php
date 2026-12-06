<?php

namespace Tests\Feature;

use App\Models\Outlet;
use App\Models\Product;
use App\Models\User;
use App\Services\ShiftService;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ShiftTest extends TestCase
{
    use RefreshDatabase;

    private User $owner;

    private User $kasir;

    private Outlet $outlet;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolePermissionSeeder::class);
        $this->owner = User::factory()->create();
        $this->owner->assignRole('owner');
        $this->kasir = User::factory()->create();
        $this->kasir->assignRole('kasir');
        $this->outlet = Outlet::factory()->create();
    }

    public function test_halaman_shift_bisa_dibuka_kasir(): void
    {
        $this->actingAs($this->kasir)->get('/shift')->assertOk();
    }

    public function test_user_tanpa_izin_shift_ditolak(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->get('/shift')->assertForbidden();
    }

    public function test_buka_shift_lewat_form(): void
    {
        $response = $this->actingAs($this->kasir)->post('/shift', [
            'outlet_id' => $this->outlet->id,
            'opening_cash' => 100000,
        ]);

        $response->assertRedirect(route('shift.index'));
        $this->assertDatabaseHas('shifts', [
            'user_id' => $this->kasir->id,
            'outlet_id' => $this->outlet->id,
            'opening_cash' => 100000,
            'status' => 'open',
        ]);
    }

    public function test_buka_shift_kedua_ditolak(): void
    {
        app(ShiftService::class)->openShift($this->kasir->id, $this->outlet->id, 100000);

        $this->actingAs($this->kasir)->post('/shift', [
            'outlet_id' => $this->outlet->id,
            'opening_cash' => 50000,
        ])->assertSessionHasErrors('shift');
    }

    public function test_tutup_shift_lewat_form_menyimpan_selisih(): void
    {
        $shift = app(ShiftService::class)->openShift($this->kasir->id, $this->outlet->id, 100000);

        $kopi = Product::factory()->create(['selling_price' => 12000, 'stock' => 10]);

        $this->actingAs($this->kasir)->post('/kasir', [
            'outlet_id' => $this->outlet->id,
            'items' => [['product_id' => $kopi->id, 'qty' => 1, 'discount' => 0]],
            'tax_enabled' => false,
            'payments' => [['method' => 'tunai', 'amount' => 12000]],
        ])->assertRedirect();

        $response = $this->actingAs($this->kasir)->post('/shift/'.$shift->id.'/tutup', [
            'closing_cash' => 112000,
        ]);

        $response->assertRedirect(route('shift.index'));
        $this->assertDatabaseHas('shifts', [
            'id' => $shift->id,
            'status' => 'closed',
            'expected_cash' => 112000,
            'closing_cash' => 112000,
            'difference' => 0,
        ]);
    }

    public function test_kasir_tanpa_shift_tidak_bisa_checkout(): void
    {
        $kopi = Product::factory()->create(['selling_price' => 12000, 'stock' => 10]);

        $this->actingAs($this->kasir)->post('/kasir', [
            'outlet_id' => $this->outlet->id,
            'items' => [['product_id' => $kopi->id, 'qty' => 1, 'discount' => 0]],
            'tax_enabled' => false,
            'payments' => [['method' => 'tunai', 'amount' => 12000]],
        ])->assertSessionHasErrors('shift');

        $this->assertDatabaseCount('sales', 0);
    }

    public function test_kasir_tanpa_shift_tidak_bisa_menahan_transaksi(): void
    {
        $kopi = Product::factory()->create(['selling_price' => 12000, 'stock' => 10]);

        $this->actingAs($this->kasir)->post('/kasir/tahan', [
            'outlet_id' => $this->outlet->id,
            'items' => [['product_id' => $kopi->id, 'qty' => 1, 'discount' => 0]],
            'tax_enabled' => false,
        ])->assertSessionHasErrors('shift');

        $this->assertDatabaseCount('sales', 0);
    }

    public function test_kasir_tidak_bisa_menutup_shift_orang_lain(): void
    {
        $shift = app(ShiftService::class)->openShift($this->owner->id, $this->outlet->id, 100000);

        $this->actingAs($this->kasir)
            ->post('/shift/'.$shift->id.'/tutup', ['closing_cash' => 100000])
            ->assertForbidden();
    }

    public function test_pemilik_bisa_menutup_shift_kasir(): void
    {
        $shift = app(ShiftService::class)->openShift($this->kasir->id, $this->outlet->id, 100000);

        $this->actingAs($this->owner)
            ->post('/shift/'.$shift->id.'/tutup', ['closing_cash' => 100000])
            ->assertRedirect(route('shift.index'));

        $this->assertDatabaseHas('shifts', ['id' => $shift->id, 'status' => 'closed']);
    }
}
