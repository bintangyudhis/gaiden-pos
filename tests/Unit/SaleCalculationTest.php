<?php

namespace Tests\Unit;

use App\Services\SaleService;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class SaleCalculationTest extends TestCase
{
    private SaleService $service;

    protected function setUp(): void
    {
        parent::setUp();
        $this->service = app(SaleService::class);
    }

    public function test_ppn_exclusive_ditambah_di_luar_harga(): void
    {
        $result = $this->service->calculate([
            ['price' => 12000, 'qty' => 2, 'discount' => 0],
            ['price' => 7000, 'qty' => 1, 'discount' => 0],
        ]);

        $this->assertSame(31000.0, $result['subtotal']);
        $this->assertSame(3410.0, $result['tax_total']);
        $this->assertSame(34410.0, $result['grand_total']);
    }

    public function test_ppn_inclusive_sudah_termasuk_harga(): void
    {
        $result = $this->service->calculate([
            ['price' => 11100, 'qty' => 1, 'discount' => 0],
        ], 0, 'inclusive');

        $this->assertSame(11100.0, $result['subtotal']);
        $this->assertSame(1100.0, $result['tax_total']);
        $this->assertSame(11100.0, $result['grand_total']);
    }

    public function test_diskon_global_dipotong_sebelum_ppn(): void
    {
        $result = $this->service->calculate([
            ['price' => 100000, 'qty' => 1, 'discount' => 0],
        ], 10);

        $this->assertSame(100000.0, $result['subtotal']);
        $this->assertSame(10000.0, $result['discount_total']);
        $this->assertSame(9900.0, $result['tax_total']);
        $this->assertSame(99900.0, $result['grand_total']);
    }

    public function test_diskon_per_barang_mengurangi_subtotal(): void
    {
        $result = $this->service->calculate([
            ['price' => 10000, 'qty' => 2, 'discount' => 1000],
        ]);

        $this->assertSame(18000.0, $result['subtotal']);
        $this->assertSame(1980.0, $result['tax_total']);
        $this->assertSame(19980.0, $result['grand_total']);
    }

    public function test_tanpa_ppn_grand_total_sama_dengan_subtotal_setelah_diskon(): void
    {
        $result = $this->service->calculate([
            ['price' => 50000, 'qty' => 1, 'discount' => 0],
        ], 20, 'exclusive', false);

        $this->assertSame(0.0, $result['tax_total']);
        $this->assertSame(40000.0, $result['grand_total']);
    }

    public function test_diskon_per_barang_tidak_boleh_sama_dengan_harga(): void
    {
        $this->expectException(ValidationException::class);

        $this->service->calculate([
            ['price' => 10000, 'qty' => 1, 'discount' => 10000],
        ]);
    }

    public function test_jumlah_barang_minimal_satu(): void
    {
        $this->expectException(ValidationException::class);

        $this->service->calculate([
            ['price' => 10000, 'qty' => 0, 'discount' => 0],
        ]);
    }

    public function test_diskon_global_maksimal_seratus_persen(): void
    {
        $this->expectException(ValidationException::class);

        $this->service->calculate([
            ['price' => 10000, 'qty' => 1, 'discount' => 0],
        ], 101);
    }
}
