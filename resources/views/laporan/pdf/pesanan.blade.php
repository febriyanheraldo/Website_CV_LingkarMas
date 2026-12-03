<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Laporan Pesanan</title>
    <style>
        @page { margin: 28px 32px; }
        body { font-family: 'DejaVu Sans', sans-serif; font-size: 10.5px; color: #111; }

        table { width: 100%; border-collapse: collapse; }
        .kop td { border: 0; padding: 0; vertical-align: middle; }
        .kop { border-bottom: 2px solid #0b2239; margin-bottom: 14px; }
        .kop img { height: 46px; }
        .kop .nama { font-size: 16px; font-weight: bold; color: #0b2239; }
        .kop .info { font-size: 10px; color: #444; }

        h2 { text-align: center; margin: 4px 0 2px; font-size: 15px; }
        .sub { text-align: center; color: #444; margin-bottom: 12px; }

        .data th, .data td { border: 1px solid #333; padding: 5px 7px; }
        .data th { background: #0b2239; color: #fff; text-align: left; }
        .data tr:nth-child(even) td { background: #f4f6f9; }
        .r { text-align: right; }
        .c { text-align: center; }

        .ringkas { width: 50%; margin-top: 14px; }
        .ringkas td { border: 0; padding: 3px 0; }

        .ttd { width: 100%; margin-top: 28px; page-break-inside: avoid; }
        .ttd td { border: 0; padding: 0; text-align: center; }
    </style>
</head>
<body>

    <table class="kop">
        <tr>
            @if ($logo)
                <td style="width:60px"><img src="{{ $logo }}" alt="Logo"></td>
            @endif
            <td>
                <div class="nama">CV. Lingkar Mas</div>
                <div class="info">
                    Jl. Raya Waru No. 123, Waru, Sidoarjo, Jawa Timur 61256<br>
                    Telp: {{ $telepon }} &nbsp;|&nbsp; Email: {{ $email }}
                </div>
            </td>
        </tr>
    </table>

    <h2>Laporan Pesanan</h2>
    <div class="sub">
        Tanggal cetak: {{ now()->format('d/m/Y H:i') }}<br>
        @if ($status || $q !== '' || $tanggal)
            Filter:
            @if ($status) status "{{ $status }}" @endif
            @if ($tanggal) tanggal "{{ \Carbon\Carbon::parse($tanggal)->locale('id')->translatedFormat('l, d M Y') }}" @endif
            @if ($q !== '') pencarian "{{ $q }}" @endif
        @else
            Semua pesanan
        @endif
    </div>

    <table class="data">
        <thead>
            <tr>
                <th class="c" style="width:24px">No</th>
                <th style="width:56px">Kode</th>
                <th style="width:74px">Tanggal</th>
                <th>Klien</th>
                <th>Produk</th>
                <th class="c" style="width:28px">Jml</th>
                <th class="r" style="width:78px">Total</th>
                <th class="c" style="width:54px">Status</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($orders as $o)
                <tr>
                    <td class="c">{{ $loop->iteration }}</td>
                    <td>{{ $o->kode }}</td>
                    <td>{{ $o->tanggal }}</td>
                    <td>{{ $o->user?->nama ?? 'Akun dihapus' }}</td>
                    <td>{{ $o->produk_nama }}</td>
                    <td class="c">{{ $o->jumlah }}</td>
                    <td class="r">{{ $o->total_rp }}</td>
                    <td class="c">{{ $o->status->value }}</td>
                </tr>
            @empty
                <tr><td colspan="8" class="c">Tidak ada data pesanan.</td></tr>
            @endforelse
        </tbody>
    </table>

    <table class="ringkas">
        <tr><td>Jumlah pesanan</td><td>: {{ $orders->count() }}</td></tr>
        <tr><td>Total unit dipesan</td><td>: {{ number_format($orders->sum('jumlah'), 0, ',', '.') }}</td></tr>
        <tr><td>Total nilai pesanan</td><td>: Rp {{ number_format($orders->sum('total'), 0, ',', '.') }}</td></tr>
    </table>

    <table class="ttd" cellspacing="0" cellpadding="0">
        <tr>
            <td style="width:58%"></td>
            <td align="center" style="width:42%; padding-bottom:4px;">
                Sidoarjo, {{ now()->format('d/m/Y') }}<br>
                {{ $ttdJabatan ?: 'Dicetak oleh,' }}
            </td>
        </tr>
        <tr>
            <td></td>
            <td align="center" valign="middle" style="height:74px;">
                @if ($ttdGambar)
                    <img src="{{ $ttdGambar }}" alt="Tanda tangan" height="64">
                @endif
            </td>
        </tr>
        <tr>
            <td></td>
            <td align="center"><b><u>{{ $ttdNama ?: $pencetak }}</u></b></td>
        </tr>
    </table>

</body>
</html>
