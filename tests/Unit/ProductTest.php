<?php

namespace Tests\Unit;

use App\Models\Product;
use PHPUnit\Framework\TestCase;

class ProductTest extends TestCase
{
    public function test_margin_adalah_harga_jual_dikurangi_harga_beli(): void
    {
        $product = new Product(['purchase_price' => 8000, 'selling_price' => 12000]);

        $this->assertSame(4000.0, $product->margin);
    }

    public function test_stok_menipis_bila_stok_sama_dengan_minimum(): void
    {
        $product = new Product(['stock' => 5, 'min_stock' => 5]);

        $this->assertTrue($product->is_low_stock);
    }

    public function test_stok_aman_bila_stok_di_atas_minimum(): void
    {
        $product = new Product(['stock' => 6, 'min_stock' => 5]);

        $this->assertFalse($product->is_low_stock);
    }
}
