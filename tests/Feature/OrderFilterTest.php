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

    public function test_admin_bisa_hapus_pesanan_dan_stok_dikembalikan_jika_belum_ditolak_atau_dikirim(): void
    {
        $admin = User::factory()->admin()->create();
        $klien = User::factory()->create();
        $produk = Product::create([
            'nama' => 'Pompa C',
            'kategori' => 'Pompa',
            'spesifikasi' => 'x',
            'harga' => 1000,
            'stok' => 5,
        ]);

        $menunggu = Order::create([
            'user_id' => $klien->id,
            'product_id' => $produk->id,
            'produk_nama' => $produk->nama,
            'jumlah' => 2,
            'stok_dialokasikan' => 2,
            'alamat' => 'Jl. A',
            'total' => 2000,
            'status' => OrderStatus::Menunggu,
        ]);

        $ditolak = Order::create([
            'user_id' => $klien->id,
            'product_id' => $produk->id,
            'produk_nama' => $produk->nama,
            'jumlah' => 3,
            'stok_dialokasikan' => 3,
            'alamat' => 'Jl. B',
            'total' => 3000,
            'status' => OrderStatus::Ditolak,
        ]);

        $this->actingAs($admin)
            ->delete(route('admin.orders.destroy', $menunggu))
            ->assertRedirect(route('admin.orders'));

        $this->assertDatabaseMissing('orders', ['id' => $menunggu->id]);
        $this->assertSame(7, $produk->fresh()->stok);

        $this->actingAs($admin)
            ->delete(route('admin.orders.destroy', $ditolak))
            ->assertRedirect(route('admin.orders'));

        $this->assertDatabaseMissing('orders', ['id' => $ditolak->id]);
        $this->assertSame(7, $produk->fresh()->stok);
    }

    public function test_admin_bisa_export_pdf_pesanan(): void
    {
        $admin = User::factory()->admin()->create();
        $klien = User::factory()->create(['nama' => 'Andi']);
        $produk = Product::create([
            'nama' => 'Pompa PDF',
            'kategori' => 'Pompa',
            'spesifikasi' => 'x',
            'harga' => 1000,
            'stok' => 5,
        ]);
        $this->buatPesanan($klien, $produk, 'Pompa PDF', '2026-12-07 10:00:00');

        $stream = $this->actingAs($admin)->get(route('admin.laporan.pesanan.pdf', ['tanggal' => '2026-12-07']));
        $stream->assertOk();
        $stream->assertHeader('content-type', 'application/pdf');

        $download = $this->actingAs($admin)->get(route('admin.laporan.pesanan.pdf', ['unduh' => 1]));
        $download->assertOk();
        $download->assertHeader('content-type', 'application/pdf');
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
