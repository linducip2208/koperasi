@extends('portal.layout')

@section('title', 'Syariah')
@section('page-title', 'Portofolio Syariah')
@section('page-subtitle', 'Akad, nisbah, dan bagi hasil Anda')

@section('content')
@php
    $totalSimpanan = $simpanan->sum('saldo');
    $totalBagiHasil = $bagiHasil->sum('jumlah');
    $outstanding = $pinjaman->sum('saldo_pokok');
@endphp

<div class="space-y-6 max-w-7xl">
    <div class="grid md:grid-cols-3 gap-4">
        <div class="card p-5">
            <div class="text-xs font-bold uppercase tracking-wider text-slate-500">Simpanan Syariah</div>
            <div class="font-extrabold text-2xl text-slate-900 mt-2">Rp {{ number_format($totalSimpanan, 0, ',', '.') }}</div>
            <div class="text-xs text-slate-500 mt-1">{{ $simpanan->count() }} rekening wadiah/mudharabah</div>
        </div>
        <div class="card p-5">
            <div class="text-xs font-bold uppercase tracking-wider text-slate-500">Bagi Hasil Diterima</div>
            <div class="font-extrabold text-2xl text-emerald-700 mt-2">Rp {{ number_format($totalBagiHasil, 0, ',', '.') }}</div>
            <div class="text-xs text-slate-500 mt-1">Akumulasi transaksi bagi hasil</div>
        </div>
        <div class="card p-5">
            <div class="text-xs font-bold uppercase tracking-wider text-slate-500">Outstanding Pembiayaan</div>
            <div class="font-extrabold text-2xl text-teal-700 mt-2">Rp {{ number_format($outstanding, 0, ',', '.') }}</div>
            <div class="text-xs text-slate-500 mt-1">{{ $pinjaman->count() }} akad</div>
        </div>
    </div>

    <div class="card p-6">
        <h2 class="font-extrabold text-lg text-slate-900 mb-4">Akad Pembiayaan</h2>
        <div class="space-y-4">
            @forelse($pinjaman as $p)
                <div class="border border-slate-100 rounded-xl p-4">
                    <div class="flex items-start justify-between flex-wrap gap-2">
                        <div>
                            <div class="font-mono text-xs text-slate-500">{{ $p->nomor_akad }}</div>
                            <div class="font-bold text-slate-900">{{ $p->produk?->nama }}</div>
                            <div class="text-xs text-slate-500 capitalize">Akad: {{ str_replace('_', ' ', $p->produk?->akad_type ?? '-') }}</div>
                        </div>
                        <div class="flex gap-2">
                            @if($p->produk?->isSyariah())
                                <span class="text-[10px] font-bold px-2 py-1 rounded-lg
                                    {{ $p->dps_status === 'approved' ? 'bg-emerald-100 text-emerald-700' : ($p->dps_status === 'rejected' ? 'bg-rose-100 text-rose-700' : 'bg-amber-100 text-amber-700') }}">
                                    DPS: {{ str_replace('_', ' ', $p->dps_status ?? '-') }}
                                </span>
                            @endif
                            <span class="text-[10px] font-bold px-2 py-1 rounded-lg bg-slate-100 text-slate-700">{{ $p->status }}</span>
                        </div>
                    </div>

                    <div class="grid grid-cols-2 md:grid-cols-4 gap-3 mt-3 text-sm">
                        <div><div class="text-xs text-slate-500">Plafon</div><div class="font-bold">Rp {{ number_format($p->plafon, 0, ',', '.') }}</div></div>
                        <div><div class="text-xs text-slate-500">Outstanding</div><div class="font-bold text-teal-700">Rp {{ number_format($p->saldo_pokok, 0, ',', '.') }}</div></div>
                        <div><div class="text-xs text-slate-500">Tenor</div><div class="font-bold">{{ $p->tenor }} bln</div></div>
                        <div>
                            <div class="text-xs text-slate-500">{{ in_array($p->produk?->akad_type, ['mudharabah','musyarakah']) ? 'Nisbah' : 'Margin' }}</div>
                            <div class="font-bold">
                                @if(in_array($p->produk?->akad_type, ['mudharabah','musyarakah']))
                                    {{ (float) $p->nisbah_anggota }}% : {{ (float) $p->nisbah_koperasi }}%
                                @else
                                    {{ (float) ($p->margin_persen ?: $p->bunga_persen) }}%
                                @endif
                            </div>
                        </div>
                    </div>
                </div>
            @empty
                <div class="text-center py-8 text-slate-500 text-sm">Belum ada akad syariah.</div>
            @endforelse
        </div>
    </div>

    <div class="card p-6">
        <h2 class="font-extrabold text-lg text-slate-900 mb-4">Riwayat Bagi Hasil</h2>
        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead class="bg-slate-50">
                    <tr>
                        <th class="text-left py-2 px-3 font-bold text-slate-600">Tanggal</th>
                        <th class="text-left py-2 px-3 font-bold text-slate-600">Rekening</th>
                        <th class="text-left py-2 px-3 font-bold text-slate-600">Produk</th>
                        <th class="text-right py-2 px-3 font-bold text-slate-600">Jumlah</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($bagiHasil as $t)
                        <tr>
                            <td class="py-2 px-3">{{ $t->tanggal?->translatedFormat('d M Y') }}</td>
                            <td class="py-2 px-3 font-mono text-xs">{{ $t->simpanan?->nomor_rekening }}</td>
                            <td class="py-2 px-3">{{ $t->simpanan?->produk?->nama }}</td>
                            <td class="py-2 px-3 text-right font-bold text-emerald-700">Rp {{ number_format($t->jumlah, 0, ',', '.') }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="4" class="py-6 text-center text-slate-500">Belum ada bagi hasil.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div class="card p-6">
        <h2 class="font-extrabold text-lg text-slate-900 mb-4">Simpanan Syariah</h2>
        <div class="grid md:grid-cols-2 gap-4">
            @forelse($simpanan as $s)
                <div class="border border-slate-100 rounded-xl p-4 flex items-center justify-between">
                    <div>
                        <div class="font-mono text-xs text-slate-500">{{ $s->nomor_rekening }}</div>
                        <div class="font-bold text-slate-900">{{ $s->produk?->nama }}</div>
                        <div class="text-xs text-slate-500 capitalize">{{ $s->produk?->akad_type }}</div>
                    </div>
                    <div class="text-right">
                        <div class="font-extrabold text-slate-900">Rp {{ number_format($s->saldo, 0, ',', '.') }}</div>
                        <div class="text-xs text-slate-500">{{ $s->status }}</div>
                    </div>
                </div>
            @empty
                <div class="text-center py-6 text-slate-500 text-sm md:col-span-2">Belum ada simpanan syariah.</div>
            @endforelse
        </div>
    </div>
</div>
@endsection
