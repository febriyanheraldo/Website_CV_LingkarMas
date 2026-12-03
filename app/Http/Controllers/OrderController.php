<?php

namespace App\Http\Controllers;

use App\Enums\OrderStatus;
use App\Models\Order;
use App\Services\OrderService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class OrderController extends Controller
{
    public function index(Request $request)
    {
        $status = OrderStatus::tryFrom((string) $request->status)?->value;
        $search = trim((string) $request->q);
        $tanggal = self::parseTanggal($request->tanggal);

        $items = Order::with('user')
            ->filterPesanan($status, $search, $tanggal)
            ->latest()
            ->paginate(10)
            ->withQueryString();

        return view('admin.orders.index', [
            'items' => $items,
            'status' => $status,
            'q' => $search,
            'tanggal' => $tanggal,
        ]);
    }

    public static function parseTanggal(mixed $value): ?string
    {
        if (! is_string($value) || ! preg_match('/^\d{4}-\d{2}-\d{2}$/', $value)) {
            return null;
        }

        try {
            $date = Carbon::createFromFormat('Y-m-d', $value);

            return $date && $date->format('Y-m-d') === $value ? $value : null;
        } catch (\Throwable) {
            return null;
        }
    }

    public function show(Order $order)
    {
        $order->load(['user', 'product']);

        return view('admin.orders.show', ['order' => $order]);
    }

    public function updateStatus(Request $request, Order $order, OrderService $service)
    {
        $data = $request->validate([
            'status' => ['required', Rule::enum(OrderStatus::class)],
        ], [
            'status.required' => 'Status wajib dipilih.',
            'status.enum' => 'Status tidak valid.',
        ]);

        $service->changeStatus($order, OrderStatus::from($data['status']));

        return back()->with('ok', "Pesanan {$order->kode} berhasil diubah menjadi {$data['status']}.");
    }

    public function destroy(Order $order, OrderService $service)
    {
        $kode = $order->kode;
        $service->deleteOrder($order);

        return redirect()->route('admin.orders')->with('ok', "Pesanan {$kode} berhasil dihapus.");
    }
}