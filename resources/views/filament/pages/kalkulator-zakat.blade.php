<x-filament-panels::page>
    <form wire:submit="hitung" class="space-y-4">
        {{ $this->form }}

        <x-filament::button type="submit" icon="heroicon-o-calculator">
            Hitung Zakat
        </x-filament::button>
    </form>

    @if ($maal)
        <x-filament::section heading="Hasil Perhitungan">
            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                <div class="rounded-xl bg-gray-50 p-4 dark:bg-gray-800">
                    <div class="text-xs text-gray-500">Zakat Maal (2,5%)</div>
                    <div class="text-xl font-bold text-emerald-600">Rp {{ number_format($maal['zakat'], 0, ',', '.') }}</div>
                    <div class="mt-1 text-xs text-gray-500">
                        Harta bersih Rp {{ number_format($maal['dasar'], 0, ',', '.') }} ·
                        Nisab Rp {{ number_format($maal['nisab'], 0, ',', '.') }} ·
                        {{ $maal['wajib'] ? 'Mencapai nisab' : 'Belum mencapai nisab' }}
                    </div>
                </div>
                <div class="rounded-xl bg-gray-50 p-4 dark:bg-gray-800">
                    <div class="text-xs text-gray-500">Zakat Fitrah</div>
                    <div class="text-xl font-bold text-teal-600">Rp {{ number_format((int) $fitrah, 0, ',', '.') }}</div>
                    <div class="mt-1 text-xs text-gray-500">
                        {{ (int) ($this->data['jiwa'] ?? 0) }} jiwa × 2,5 kg × Rp {{ number_format((int) ($this->data['harga_beras'] ?? 0), 0, ',', '.') }}
                    </div>
                </div>
            </div>

            <p class="mt-4 text-xs text-gray-500">
                Perhitungan ini alat bantu. Untuk kasus harta campuran (emas, saham, piutang), konsultasikan dengan DPS/amil zakat.
            </p>
        </x-filament::section>
    @endif
</x-filament-panels::page>
