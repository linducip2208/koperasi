<div class="p-6 space-y-6">
    <div>
        <h1 class="text-2xl font-bold text-stone-900">Laporan Keuangan Syariah</h1>
        <p class="text-stone-500 text-sm">Posisi keuangan, laba rugi, perubahan ekuitas, arus kas, dana syirkah temporer, dan zakat/infaq.</p>
    </div>

    <form wire:submit="loadData">
        {{ $this->form }}
        <button type="submit" class="mt-4 px-6 py-2.5 bg-emerald-600 hover:bg-emerald-700 text-white rounded-xl font-semibold transition">
            Tampilkan Laporan
        </button>
    </form>

    @if ($loaded)
        <button wire:click="downloadPdf" class="px-6 py-3 bg-slate-800 hover:bg-slate-900 text-white rounded-xl font-semibold transition">
            Download PDF
        </button>

        {{-- Ringkasan --}}
        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
            <div class="rounded-xl bg-white p-4 border border-stone-200">
                <div class="text-xs text-stone-500">Total Aset</div>
                <div class="text-lg font-bold">Rp {{ number_format($hasil['posisi']['total_aset'], 0, ',', '.') }}</div>
            </div>
            <div class="rounded-xl bg-white p-4 border border-stone-200">
                <div class="text-xs text-stone-500">Kewajiban</div>
                <div class="text-lg font-bold">Rp {{ number_format($hasil['posisi']['kewajiban_lain'], 0, ',', '.') }}</div>
            </div>
            <div class="rounded-xl bg-white p-4 border border-stone-200">
                <div class="text-xs text-stone-500">Dana Syirkah Temporer</div>
                <div class="text-lg font-bold text-teal-700">Rp {{ number_format($hasil['posisi']['dana_syirkah'], 0, ',', '.') }}</div>
            </div>
            <div class="rounded-xl bg-white p-4 border border-stone-200">
                <div class="text-xs text-stone-500">Ekuitas</div>
                <div class="text-lg font-bold">Rp {{ number_format($hasil['posisi']['total_ekuitas'], 0, ',', '.') }}</div>
            </div>
        </div>

        {{-- Posisi Keuangan --}}
        <div class="bg-white rounded-2xl border border-stone-200 overflow-hidden">
            <div class="p-5 border-b bg-stone-50 font-bold">Posisi Keuangan per {{ \Carbon\Carbon::parse($hasil['sampai'])->translatedFormat('d F Y') }}</div>
            <div class="grid grid-cols-1 gap-0 md:grid-cols-2">
                <div class="p-5">
                    <h3 class="font-bold text-emerald-700 mb-2">ASET</h3>
                    @foreach ($hasil['posisi']['aset'] as $row)
                        <div class="flex justify-between border-b py-1 text-sm">
                            <span>{{ $row['nama'] }}</span>
                            <span>Rp {{ number_format($row['saldo'], 0, ',', '.') }}</span>
                        </div>
                    @endforeach
                    <div class="flex justify-between py-2 font-bold">
                        <span>Total Aset</span>
                        <span>Rp {{ number_format($hasil['posisi']['total_aset'], 0, ',', '.') }}</span>
                    </div>
                </div>
                <div class="p-5">
                    <h3 class="font-bold text-rose-700 mb-2">KEWAJIBAN</h3>
                    <div class="flex justify-between border-b py-1 text-sm">
                        <span>Kewajiban</span>
                        <span>Rp {{ number_format($hasil['posisi']['kewajiban_lain'], 0, ',', '.') }}</span>
                    </div>
                    <h3 class="font-bold text-teal-700 mt-4 mb-2">DANA SYIRKAH TEMPORER</h3>
                    <div class="flex justify-between border-b py-1 text-sm">
                        <span>Simpanan Mudharabah</span>
                        <span>Rp {{ number_format($hasil['posisi']['dana_syirkah'], 0, ',', '.') }}</span>
                    </div>
                    <h3 class="font-bold text-slate-700 mt-4 mb-2">EKUITAS</h3>
                    @foreach ($hasil['posisi']['ekuitas'] as $row)
                        <div class="flex justify-between border-b py-1 text-sm">
                            <span>{{ $row['nama'] }}</span>
                            <span>Rp {{ number_format($row['saldo'], 0, ',', '.') }}</span>
                        </div>
                    @endforeach
                    <div class="flex justify-between py-2 font-bold">
                        <span>Total Ekuitas</span>
                        <span>Rp {{ number_format($hasil['posisi']['total_ekuitas'], 0, ',', '.') }}</span>
                    </div>
                    <div class="flex justify-between py-1 text-sm text-stone-600">
                        <span>SHU belum ditutup</span>
                        <span>Rp {{ number_format($hasil['posisi']['shu_belum_ditutup'], 0, ',', '.') }}</span>
                    </div>
                </div>
            </div>
            @if ($hasil['posisi']['selisih'] !== 0)
                <div class="p-4 bg-amber-50 text-amber-800 text-sm">
                    Selisih neraca: Rp {{ number_format($hasil['posisi']['selisih'], 0, ',', '.') }} (periksa jurnal penutup/SHU berjalan).
                </div>
            @endif
        </div>

        {{-- Laba Rugi --}}
        <div class="bg-white rounded-2xl border border-stone-200 overflow-hidden">
            <div class="p-5 border-b bg-stone-50 font-bold">Laba Rugi {{ $hasil['dari'] }} s/d {{ $hasil['sampai'] }}</div>
            <div class="grid grid-cols-1 gap-0 md:grid-cols-2">
                <div class="p-5">
                    <h3 class="font-bold text-emerald-700 mb-2">PENDAPATAN</h3>
                    @foreach ($hasil['laba_rugi']['pendapatan'] as $row)
                        <div class="flex justify-between border-b py-1 text-sm">
                            <span>{{ $row['nama'] }}</span>
                            <span>Rp {{ number_format($row['saldo'], 0, ',', '.') }}</span>
                        </div>
                    @endforeach
                    <div class="flex justify-between py-2 font-bold">
                        <span>Total Pendapatan</span>
                        <span>Rp {{ number_format($hasil['laba_rugi']['total_pendapatan'], 0, ',', '.') }}</span>
                    </div>
                </div>
                <div class="p-5">
                    <h3 class="font-bold text-rose-700 mb-2">BEBAN</h3>
                    @foreach ($hasil['laba_rugi']['beban'] as $row)
                        <div class="flex justify-between border-b py-1 text-sm">
                            <span>{{ $row['nama'] }}</span>
                            <span>Rp {{ number_format($row['saldo'], 0, ',', '.') }}</span>
                        </div>
                    @endforeach
                    <div class="flex justify-between py-2 font-bold">
                        <span>Total Beban</span>
                        <span>Rp {{ number_format($hasil['laba_rugi']['total_beban'], 0, ',', '.') }}</span>
                    </div>
                    <div class="flex justify-between py-2 font-bold text-emerald-700">
                        <span>SHU</span>
                        <span>Rp {{ number_format($hasil['laba_rugi']['shu'], 0, ',', '.') }}</span>
                    </div>
                </div>
            </div>
        </div>

        {{-- Informasi Syariah --}}
        <div class="bg-white rounded-2xl border border-stone-200 overflow-hidden">
            <div class="p-5 border-b bg-stone-50 font-bold">Informasi Syariah</div>
            <div class="grid grid-cols-1 gap-4 p-5 sm:grid-cols-3">
                <div class="rounded-lg bg-stone-50 p-3">
                    <div class="text-xs text-stone-500">Margin/Ujrah Diterima</div>
                    <div class="font-bold">Rp {{ number_format($hasil['syariah']['margin_diterima'], 0, ',', '.') }}</div>
                </div>
                <div class="rounded-lg bg-stone-50 p-3">
                    <div class="text-xs text-stone-500">Bagi Hasil Dibagikan</div>
                    <div class="font-bold">Rp {{ number_format($hasil['syariah']['bagi_hasil'], 0, ',', '.') }}</div>
                </div>
                <div class="rounded-lg bg-stone-50 p-3">
                    <div class="text-xs text-stone-500">Ta'zir ke Dana Sosial</div>
                    <div class="font-bold">Rp {{ number_format($hasil['syariah']['ta_zir'], 0, ',', '.') }}</div>
                </div>
            </div>

            <div class="px-5 pb-5">
                <h3 class="font-bold text-teal-700 mb-2">Zakat / Infaq / Sedekah</h3>
                <table class="w-full text-sm">
                    <thead>
                        <tr class="border-b text-left text-stone-500">
                            <th class="py-1">Jenis</th>
                            <th class="py-1">Arah</th>
                            <th class="py-1 text-right">Total</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($hasil['syariah']['zakat'] as $row)
                            <tr class="border-b">
                                <td class="py-1">{{ ucwords(str_replace('_', ' ', $row['jenis'])) }}</td>
                                <td class="py-1">{{ $row['arah'] === 'masuk' ? 'Penerimaan' : 'Penyaluran' }}</td>
                                <td class="py-1 text-right">Rp {{ number_format($row['total'], 0, ',', '.') }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="3" class="py-3 text-center text-stone-400">Belum ada transaksi</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        {{-- Ekuitas & Arus Kas --}}
        <div class="grid grid-cols-1 gap-6 lg:grid-cols-2">
            <div class="bg-white rounded-2xl border border-stone-200 overflow-hidden">
                <div class="p-5 border-b bg-stone-50 font-bold">Perubahan Ekuitas</div>
                <table class="w-full text-sm">
                    <thead><tr class="border-b text-left text-stone-500"><th class="p-3">Komponen</th><th class="p-3 text-right">Awal</th><th class="p-3 text-right">Akhir</th></tr></thead>
                    <tbody>
                        @foreach ($hasil['ekuitas']['rincian'] as $row)
                            <tr class="border-b">
                                <td class="p-3">{{ $row['nama'] }}</td>
                                <td class="p-3 text-right">Rp {{ number_format($row['saldo_awal'], 0, ',', '.') }}</td>
                                <td class="p-3 text-right">Rp {{ number_format($row['saldo_akhir'], 0, ',', '.') }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <div class="bg-white rounded-2xl border border-stone-200 overflow-hidden">
                <div class="p-5 border-b bg-stone-50 font-bold">Arus Kas</div>
                <div class="p-5 space-y-2 text-sm">
                    <div class="flex justify-between"><span>Kas Masuk</span><span>Rp {{ number_format($hasil['arus_kas']['masuk'], 0, ',', '.') }}</span></div>
                    <div class="flex justify-between"><span>Kas Keluar</span><span>Rp {{ number_format($hasil['arus_kas']['keluar'], 0, ',', '.') }}</span></div>
                    <div class="flex justify-between border-t pt-2 font-bold"><span>Kas Bersih</span><span>Rp {{ number_format($hasil['arus_kas']['net'], 0, ',', '.') }}</span></div>
                </div>
                <div class="p-5 border-t text-xs text-stone-500 space-y-1">
                    @foreach ($hasil['catatan'] as $note)
                        <p>• {{ $note }}</p>
                    @endforeach
                </div>
            </div>
        </div>

        {{-- CALK Syariah --}}
        <div class="bg-white rounded-2xl border border-stone-200 overflow-hidden">
            <div class="p-5 border-b bg-stone-50 font-bold">CALK Syariah (Ringkas)</div>
            <div class="grid grid-cols-1 gap-6 p-5 lg:grid-cols-2">
                <div>
                    <h3 class="font-bold text-teal-700 mb-2">Dasar Penyusunan & Kebijakan</h3>
                    <ul class="list-disc pl-5 text-xs text-stone-600 space-y-1">
                        @foreach ($hasil['calk']['dasar'] as $d)
                            <li>{{ $d }}</li>
                        @endforeach
                        @foreach ($hasil['calk']['kebijakan'] as $k)
                            <li>{{ $k }}</li>
                        @endforeach
                    </ul>
                </div>
                <div class="space-y-4">
                    <div>
                        <h3 class="font-bold text-teal-700 mb-2">Dana Syirkah Temporer per Produk</h3>
                        <table class="w-full text-sm">
                            <thead><tr class="border-b text-left text-stone-500"><th class="py-1">Produk</th><th class="py-1 text-right">Rekening</th><th class="py-1 text-right">Saldo</th></tr></thead>
                            <tbody>
                                @forelse ($hasil['calk']['dana_syirkah_rincian'] as $row)
                                    <tr class="border-b">
                                        <td class="py-1">{{ $row['produk'] }}</td>
                                        <td class="py-1 text-right">{{ $row['rekening'] }}</td>
                                        <td class="py-1 text-right">Rp {{ number_format($row['saldo'], 0, ',', '.') }}</td>
                                    </tr>
                                @empty
                                    <tr><td colspan="3" class="py-2 text-stone-400">Belum ada simpanan mudharabah</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                    <div>
                        <h3 class="font-bold text-teal-700 mb-2">Pembiayaan per Akad</h3>
                        <table class="w-full text-sm">
                            <thead><tr class="border-b text-left text-stone-500"><th class="py-1">Akad</th><th class="py-1 text-right">Jumlah</th><th class="py-1 text-right">Outstanding</th><th class="py-1 text-right">Margin</th></tr></thead>
                            <tbody>
                                @forelse ($hasil['calk']['pembiayaan_per_akad'] as $row)
                                    <tr class="border-b">
                                        <td class="py-1 capitalize">{{ $row['akad'] }}</td>
                                        <td class="py-1 text-right">{{ $row['jumlah'] }}</td>
                                        <td class="py-1 text-right">Rp {{ number_format($row['outstanding'], 0, ',', '.') }}</td>
                                        <td class="py-1 text-right">Rp {{ number_format($row['margin'], 0, ',', '.') }}</td>
                                    </tr>
                                @empty
                                    <tr><td colspan="4" class="py-2 text-stone-400">Belum ada pembiayaan</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    @endif
</div>
