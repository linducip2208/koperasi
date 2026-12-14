<?php

namespace App\Filament\Pages;

use App\Domain\Syariah\BagiHasilService;
use App\Filament\Concerns\HasRoleAccess;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Concerns\InteractsWithForms;
use Filament\Forms\Contracts\HasForms;
use Filament\Forms\Form;
use Filament\Notifications\Notification;
use Filament\Pages\Page;

class DistribusiBagiHasilPage extends Page implements HasForms
{
    use HasRoleAccess;
    use InteractsWithForms;

    protected static ?string $permissionModule = 'simpanan';

    protected static ?string $navigationIcon = 'heroicon-o-scale';

    protected static ?string $navigationGroup = 'OPERASIONAL';

    protected static ?string $navigationLabel = 'Distribusi Bagi Hasil';

    protected static ?string $title = 'Distribusi Bagi Hasil Mudharabah';

    protected static ?int $navigationSort = 25;

    protected static string $view = 'filament.pages.distribusi-bagi-hasil';

    public ?array $data = [];

    public ?array $hasil = null;

    public function mount(): void
    {
        $this->form->fill([
            'periode' => now()->subMonthNoOverflow()->format('Y-m'),
            'pool' => 0,
        ]);
    }

    public function form(Form $form): Form
    {
        return $form->schema([
            TextInput::make('periode')->label('Periode (YYYY-MM)')
                ->required()->regex('/^\d{4}-\d{2}$/'),
            TextInput::make('pool')->label('Pool Bagi Hasil (Rp)')
                ->numeric()->default(0)
                ->helperText('Isi 0 untuk otomatis dari margin/ujrah syariah yang diterima pada periode.'),
        ])->columns(2)->statePath('data');
    }

    public function distribusikan(): void
    {
        $d = $this->form->getState();

        try {
            $pool = (int) ($d['pool'] ?? 0);
            if ($pool <= 0) {
                $pool = BagiHasilService::poolDariPendapatan($d['periode']);
            }

            if ($pool <= 0) {
                Notification::make()->title('Pool 0 — tidak ada yang dibagikan')->warning()->send();

                return;
            }

            $this->hasil = BagiHasilService::distribusikan($pool, $d['periode']);

            Notification::make()
                ->title('Bagi hasil terdistribusi')
                ->body('Anggota Rp '.number_format($this->hasil['total_anggota'], 0, ',', '.').' • Koperasi Rp '.number_format($this->hasil['total_koperasi'], 0, ',', '.'))
                ->success()->send();
        } catch (\Throwable $e) {
            Notification::make()->title('Gagal distribusi')->body($e->getMessage())->danger()->send();
        }
    }
}
