<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class OrderResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id'             => $this->id,
            'kode'           => $this->kode,
            'tanggal'        => $this->tanggal,
            'status'         => $this->status->value,
            'is_preorder'    => (bool) $this->is_preorder,
            'product_id'     => $this->product_id,
            'produk_nama'    => $this->produk_nama,
            'jumlah'         => $this->jumlah,
            'alamat'         => $this->alamat,
            'total'          => $this->total,
            'preorder_order' => $this->when(
                $this->splitPreorder !== null,
                fn () => new self($this->splitPreorder)
            ),
        ];
    }
}
