<?php

namespace Tests\Feature;

use App\Enums\OrderStatus;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ClientDeleteTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_bisa_hapus_akun_klien_dan_riwayat_terjaga(): void
    {
        $admin = User::factory()->admin()->create();
        $klien = User::factory()->create(['nama' => 'Budi Klien']);
        $produk = Product::create([
            'nama' => 'Pompa D',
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

        $dikirim = Order::create([
            'user_id' => $klien->id,
            'product_id' => $produk->id,
            'produk_nama' => $produk->nama,
            'jumlah' => 1,
            'stok_dialokasikan' => 1,
            'alamat' => 'Jl. B',
            'total' => 1000,
            'status' => OrderStatus::Dikirim,
        ]);

        $this->actingAs($admin)
            ->delete(route('admin.clients.destroy', $klien))
            ->assertRedirect(route('admin.clients'));

        $this->assertDatabaseMissing('users', ['id' => $klien->id]);
        $this->assertDatabaseMissing('orders', ['id' => $menunggu->id]);
        $this->assertDatabaseHas('orders', ['id' => $dikirim->id, 'user_id' => null]);
        $this->assertSame(7, $produk->fresh()->stok);
    }

    public function test_admin_tidak_bisa_hapus_akun_admin_lain_lewat_rute_klien(): void
    {
        $admin1 = User::factory()->admin()->create();
        $admin2 = User::factory()->admin()->create();

        $this->actingAs($admin1)
            ->delete(route('admin.clients.destroy', $admin2))
            ->assertNotFound();

        $this->assertDatabaseHas('users', ['id' => $admin2->id]);
    }
}
