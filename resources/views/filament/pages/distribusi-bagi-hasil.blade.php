<x-filament-panels::page>
    <form wire:submit="distribusikan" class="space-y-4">
        {{ $this->form }}

        <x-filament::button type="submit" icon="heroicon-o-scale">
            Distribusikan Bagi Hasil
        </x-filament::button>
    </form>

    @if ($hasil)
        <x-filament::section heading="Hasil Distribusi {{ $hasil['periode'] }}">
            <div class="grid grid-cols-1 gap-4 sm:grid-cols-4">
                <div class="rounded-lg bg-gray-50 p-3 dark:bg-gray-800">
                    <div class="text-xs text-gray-500">Pool</div>
                    <div class="text-lg font-semibold">Rp {{ number_format($hasil['pool'], 0, ',', '.') }}</div>
                </div>
                <div class="rounded-lg bg-gray-50 p-3 dark:bg-gray-800">
                    <div class="text-xs text-gray-500">Untuk Anggota</div>
                    <div class="text-lg font-semibold text-emerald-600">Rp {{ number_format($hasil['total_anggota'], 0, ',', '.') }}</div>
                </div>
                <div class="rounded-lg bg-gray-50 p-3 dark:bg-gray-800">
                    <div class="text-xs text-gray-500">Untuk Koperasi</div>
                    <div class="text-lg font-semibold">Rp {{ number_format($hasil['total_koperasi'], 0, ',', '.') }}</div>
                </div>
                <div class="rounded-lg bg-gray-50 p-3 dark:bg-gray-800">
                    <div class="text-xs text-gray-500">Rekening Dibayar</div>
                    <div class="text-lg font-semibold">{{ $hasil['dibayar'] }}</div>
                </div>
            </div>

            <div class="mt-4 overflow-x-auto">
                <table class="w-full text-sm">
                    <thead>
                        <tr class="border-b text-left text-gray-500">
                            <th class="py-2">Simpanan</th>
                            <th class="py-2">Saldo</th>
                            <th class="py-2">Nisbah</th>
                            <th class="py-2 text-right">Bagi Hasil</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($hasil['baris'] as $row)
                            <tr class="border-b">
                                <td class="py-1">#{{ $row['id'] }}</td>
                                <td class="py-1">Rp {{ number_format($row['saldo'], 0, ',', '.') }}</td>
                                <td class="py-1">{{ $row['nisbah_bp'] / 100 }}%</td>
                                <td class="py-1 text-right font-medium">Rp {{ number_format($row['bagi_hasil'], 0, ',', '.') }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </x-filament::section>
    @endif
</x-filament-panels::page>
