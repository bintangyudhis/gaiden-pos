<?php

namespace Tests\Feature;

use App\Models\Outlet;
use App\Models\Product;
use App\Models\Sale;
use App\Models\SaleItem;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;
use ZipArchive;

class ReportTest extends TestCase
{
    use RefreshDatabase;

    private User $owner;

    private User $admin;

    private User $kasir;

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

        $outlet = Outlet::factory()->create();
        $product = Product::factory()->create(['selling_price' => 10000, 'purchase_price' => 6000, 'stock' => 50]);
        $sale = Sale::factory()->create([
            'outlet_id' => $outlet->id,
            'user_id' => $this->kasir->id,
            'status' => 'completed',
            'subtotal' => 20000,
            'discount_total' => 0,
            'tax_total' => 2200,
            'grand_total' => 22200,
            'paid_total' => 22200,
            'completed_at' => now(),
        ]);
        SaleItem::factory()->create([
            'sale_id' => $sale->id,
            'product_id' => $product->id,
            'product_name' => $product->name,
            'price' => 10000,
            'cost' => 6000,
            'qty' => 2,
            'subtotal' => 20000,
        ]);
    }

    public function test_owner_bisa_buka_halaman_laporan(): void
    {
        $response = $this->actingAs($this->owner)->get('/laporan');

        $response->assertOk();
        $response->assertInertia(fn ($page) => $page
            ->component('Laporan/Index')
            ->has('summary')
            ->where('summary.transaksi', 1)
            ->where('summary.omzet', 22200)
            ->where('summary.laba_kotor', 8000)
        );
    }

    public function test_kasir_tidak_bisa_buka_laporan(): void
    {
        $this->actingAs($this->kasir)->get('/laporan')->assertForbidden();
        $this->actingAs($this->kasir)->get('/laporan/export')->assertForbidden();
    }

    public function test_filter_tanggal_salah_ditolak(): void
    {
        $this->actingAs($this->owner)
            ->get('/laporan?sampai=2020-01-01&dari=2020-02-01')
            ->assertSessionHasErrors('sampai');
    }

    public function test_ekspor_csv_memuat_baris_penjualan(): void
    {
        $today = now()->toDateString();
        $response = $this->actingAs($this->owner)
            ->get("/laporan/export?format=csv&jenis=penjualan&dari={$today}&sampai={$today}");

        $response->assertOk();
        $response->assertHeader('content-type', 'text/csv; charset=UTF-8');
        $this->assertStringContainsString('Invoice', $response->streamedContent());
        $this->assertStringContainsString('22200', $response->streamedContent());
    }

    public function test_ekspor_xlsx_adalah_zip_valid_dan_memuat_data(): void
    {
        $today = now()->toDateString();
        $response = $this->actingAs($this->owner)
            ->get("/laporan/export?format=xlsx&jenis=produk&dari={$today}&sampai={$today}");

        $response->assertOk();
        $response->assertHeader('content-type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        $this->assertSame('PK', substr($response->getContent(), 0, 2));

        $tmp = tempnam(sys_get_temp_dir(), 'laporan');
        file_put_contents($tmp, $response->getContent());
        $zip = new ZipArchive();
        $this->assertSame(true, $zip->open($tmp));
        $sheet = $zip->getFromName('xl/worksheets/sheet1.xml');
        $this->assertStringContainsString('Produk', $sheet);
        $zip->close();
        unlink($tmp);
    }

    public function test_ekspor_jenis_salah_ditolak(): void
    {
        $this->actingAs($this->owner)
            ->get('/laporan/export?jenis=tidak-ada')
            ->assertSessionHasErrors('jenis');
    }
}
