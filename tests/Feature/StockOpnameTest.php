<?php

namespace Tests\Feature;

use App\Models\Outlet;
use App\Models\Product;
use App\Models\StockMovement;
use App\Models\StockOpname;
use App\Models\User;
use App\Models\Warehouse;
use App\Services\ShiftService;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StockOpnameTest extends TestCase
{
    use RefreshDatabase;

    private User $owner;

    private User $kasir;

    private Warehouse $utama;

    private Product $kopi;

    private Product $teh;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolePermissionSeeder::class);
        $this->owner = User::factory()->create();
        $this->owner->assignRole('owner');
        $this->kasir = User::factory()->create();
        $this->kasir->assignRole('kasir');
        $this->utama = Warehouse::factory()->create(['name' => 'Gudang Utama']);
        $this->kopi = Product::factory()->create(['name' => 'Kopi', 'stock' => 50, 'selling_price' => 12000]);
        $this->teh = Product::factory()->create(['name' => 'Teh', 'stock' => 30, 'selling_price' => 7000]);
        $this->kopi->warehouses()->attach($this->utama->id, ['stock' => 50, 'min_stock' => 5]);
        $this->teh->warehouses()->attach($this->utama->id, ['stock' => 30, 'min_stock' => 5]);
    }

    private function opnamePayload(array $overrides = []): array
    {
        return array_merge([
            'warehouse_id' => $this->utama->id,
            'product_ids' => [$this->kopi->id, $this->teh->id],
            'notes' => 'Opname mingguan',
        ], $overrides);
    }

    public function test_owner_bisa_buat_opname_dan_stok_tercatat_disalin(): void
    {
        $response = $this->actingAs($this->owner)->post('/opname', $this->opnamePayload());

        $response->assertRedirect();
        $opname = StockOpname::first();
        $this->assertSame('draft', $opname->status);
        $this->assertSame(50, $opname->items->where('product_id', $this->kopi->id)->first()->recorded_stock);
        $this->assertSame(30, $opname->items->where('product_id', $this->teh->id)->first()->recorded_stock);
    }

    public function test_kasir_tidak_bisa_buat_opname(): void
    {
        $this->actingAs($this->kasir)
            ->post('/opname', $this->opnamePayload())
            ->assertForbidden();
    }

    public function test_selesaikan_opname_menyesuaikan_stok_dan_mencatat_mutasi(): void
    {
        $this->actingAs($this->owner)->post('/opname', $this->opnamePayload());
        $opname = StockOpname::first();

        $response = $this->actingAs($this->owner)->post("/opname/{$opname->id}/selesaikan", [
            'counts' => [
                ['product_id' => $this->kopi->id, 'counted_stock' => 48],
                ['product_id' => $this->teh->id, 'counted_stock' => 30],
            ],
        ]);

        $response->assertRedirect();
        $this->assertSame('selesai', $opname->fresh()->status);
        $this->assertSame(48, $this->kopi->fresh()->stock);
        $this->assertSame(30, $this->teh->fresh()->stock);
        $this->assertDatabaseHas('stock_movements', [
            'type' => StockMovement::TYPE_OPNAME,
            'product_id' => $this->kopi->id,
            'qty_change' => -2,
        ]);
        $this->assertDatabaseMissing('stock_movements', [
            'type' => StockMovement::TYPE_OPNAME,
            'product_id' => $this->teh->id,
        ]);
    }

    public function test_batal_opname_draf(): void
    {
        $this->actingAs($this->owner)->post('/opname', $this->opnamePayload());
        $opname = StockOpname::first();

        $this->actingAs($this->owner)->post("/opname/{$opname->id}/batal")->assertRedirect();
        $this->assertSame('dibatalkan', $opname->fresh()->status);
        $this->assertSame(50, $this->kopi->fresh()->stock);
    }

    public function test_halaman_stok_menampilkan_stok_gudang_dan_riwayat(): void
    {
        $this->actingAs($this->owner)->post('/opname', $this->opnamePayload());
        $opname = StockOpname::first();
        $this->actingAs($this->owner)->post("/opname/{$opname->id}/selesaikan", [
            'counts' => [
                ['product_id' => $this->kopi->id, 'counted_stock' => 48],
                ['product_id' => $this->teh->id, 'counted_stock' => 30],
            ],
        ]);

        $this->actingAs($this->owner)->get('/stok')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Stok/Index')
                ->has('stocks.data', 2)
                ->has('movements.data', 1));
    }

    public function test_penjualan_mencatat_mutasi_di_riwayat_stok(): void
    {
        $outlet = Outlet::factory()->create();
        $this->utama->update(['outlet_id' => $outlet->id]);
        app(ShiftService::class)->openShift($this->kasir->id, $outlet->id, 100000);

        $this->actingAs($this->kasir)->post('/kasir', [
            'outlet_id' => $outlet->id,
            'items' => [['product_id' => $this->kopi->id, 'qty' => 2, 'discount' => 0]],
            'global_discount_percent' => 0,
            'tax_mode' => 'exclusive',
            'tax_enabled' => true,
            'payments' => [['method' => 'tunai', 'amount' => 50000]],
        ])->assertRedirect();

        $this->assertDatabaseHas('stock_movements', [
            'type' => StockMovement::TYPE_SALE,
            'product_id' => $this->kopi->id,
            'qty_change' => -2,
            'stock_before' => 50,
            'stock_after' => 48,
        ]);
    }
}
