<?php

namespace Tests\Feature;

use App\Enums\OrderStatus;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class OrderFilterTest extends TestCase
{
    use RefreshDatabase;

    public function test_filter_tanggal_hanya_menampilkan_pesanan_pada_hari_dan_tanggal_terpilih(): void
    {
        $admin = User::factory()->admin()->create();
        $klien = User::factory()->create(['nama' => 'Budi']);
        $produk = Product::create([
            'nama' => 'Pompa A',
            'kategori' => 'Pompa',
            'spesifikasi' => 'x',
            'harga' => 1000,
            'stok' => 10,
        ]);

        $seninTerpilih = $this->buatPesanan($klien, $produk, 'Pompa Senin Ini', '2026-12-07 10:00:00');
        $selasa = $this->buatPesanan($klien, $produk, 'Pompa Selasa', '2026-12-08 10:00:00');
        $seninLalu = $this->buatPesanan($klien, $produk, 'Pompa Senin Lalu', '2026-11-30 10:00:00');

        $response = $this->actingAs($admin)->get(route('admin.orders', ['tanggal' => '2026-12-07']));

        $response->assertOk();
        $response->assertSee($seninTerpilih->kode);
        $response->assertSee('Pompa Senin Ini');
        $response->assertDontSee($selasa->kode);
        $response->assertDontSee($seninLalu->kode);
    }

    public function test_filter_tanggal_tidak_valid_diabaikan(): void
    {
        $admin = User::factory()->admin()->create();
        $klien = User::factory()->create(['nama' => 'Siti']);
        $produk = Product::create([
            'nama' => 'Pompa B',
            'kategori' => 'Pompa',
            'spesifikasi' => 'x',
            'harga' => 1000,
            'stok' => 10,
        ]);

        $pesanan = $this->buatPesanan($klien, $produk, 'Pompa B', '2026-12-07 10:00:00');

        $response = $this->actingAs($admin)->get(route('admin.orders', ['tanggal' => 'bukan-tanggal']));

        $response->assertOk();
        $response->assertSee($pesanan->kode);
    }

    private function buatPesanan(User $user, Product $product, string $namaProduk, string $createdAt): Order
    {
        $order = new Order([
            'user_id' => $user->id,
            'product_id' => $product->id,
            'produk_nama' => $namaProduk,
            'jumlah' => 1,
            'alamat' => 'Jl. Contoh',
            'total' => $product->harga,
            'status' => OrderStatus::Menunggu,
        ]);
        $order->created_at = $createdAt;
        $order->updated_at = $createdAt;
        $order->save();

        return $order;
    }
}
