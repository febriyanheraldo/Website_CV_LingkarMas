<?php

namespace App\Http\Controllers;

use App\Enums\OrderStatus;
use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\Product;
use App\Models\Setting;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class LaporanController extends Controller
    {
        public function exportPdfProduk(Request $request)
        {
            $q = trim((string) $request->q);
            $kat = $request->kategori;

            // ambil data produk sesuai filter, urutkan kategori > nama
            $products = Product::query()
                ->when($q !== '', fn ($x) => $x->where('nama', 'like', "%{$q}%"))
                ->when($kat, fn ($x) => $x->where('kategori', $kat))
                ->orderBy('kategori')
                ->orderBy('nama')
                ->get();

            $pdf = Pdf::loadView('laporan.pdf.produk', [
                'products' => $products,
                'q'        => $q,
                'kat'      => $kat,
            ] + $this->pdfMeta($request))->setPaper('a4', 'portrait');

            $nama = 'laporan-produk-' . date('Y-m-d') . '.pdf';

            return $request->boolean('unduh') ? $pdf->download($nama) : $pdf->stream($nama);
        }

        public function exportPdfPesanan(Request $request)
        {
            $status = OrderStatus::tryFrom((string) $request->status)?->value;
            $q = trim((string) $request->q);
            $tanggal = OrderController::parseTanggal($request->tanggal);

            $orders = Order::with('user')
                ->filterPesanan($status, $q, $tanggal)
                ->latest()
                ->get();

            $pdf = Pdf::loadView('laporan.pdf.pesanan', [
                'orders'  => $orders,
                'status'  => $status,
                'q'       => $q,
                'tanggal' => $tanggal,
            ] + $this->pdfMeta($request))->setPaper('a4', 'portrait');

            $nama = 'laporan-pesanan-' . date('Y-m-d') . '.pdf';

            return $request->boolean('unduh') ? $pdf->download($nama) : $pdf->stream($nama);
        }

        private function pdfMeta(Request $request): array
        {
            $ttd = Setting::get('ttd');

            return [
                'logo'       => $this->logoDataUri(),
                'telepon'    => Setting::get('telepon', '-'),
                'email'      => Setting::get('email', '-'),
                'pencetak'   => $request->user()->nama,
                'ttdNama'    => Setting::get('ttd_nama'),
                'ttdJabatan' => Setting::get('ttd_jabatan'),
                'ttdGambar'  => $ttd && Storage::disk('local')->exists($ttd)
                    ? $this->dataUri(Storage::disk('local')->path($ttd))
                    : null,
            ];
        }

        private function logoDataUri(): ?string
        {
            $uploaded = Setting::get('logo');

            foreach (array_filter([
                $uploaded ? storage_path('app/public/' . $uploaded) : null,
                public_path('images/logo.png'),
            ]) as $path) {
                if ($uri = $this->dataUri($path)) {
                    return $uri;
                }
            }

            return null;
        }

        /** Gambar -> data URI agar pasti terbaca DomPDF (hanya PNG/JPG). */
        private function dataUri(string $path): ?string
        {
            $ext = strtolower(pathinfo($path, PATHINFO_EXTENSION));

            if (! is_file($path) || ! in_array($ext, ['png', 'jpg', 'jpeg'], true)) {
                return null;
            }

            $mime = $ext === 'png' ? 'image/png' : 'image/jpeg';

            return 'data:' . $mime . ';base64,' . base64_encode(file_get_contents($path));
        }
    }
