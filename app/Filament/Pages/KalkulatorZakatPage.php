<?php

namespace App\Filament\Pages;

use App\Domain\Syariah\ZakatService;
use App\Filament\Concerns\HasRoleAccess;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Concerns\InteractsWithForms;
use Filament\Forms\Contracts\HasForms;
use Filament\Forms\Form;
use Filament\Pages\Page;

class KalkulatorZakatPage extends Page implements HasForms
{
    use HasRoleAccess;
    use InteractsWithForms;

    protected static ?string $permissionModule = 'zakat';

    protected static ?string $navigationIcon = 'heroicon-o-calculator';

    protected static ?string $navigationGroup = 'OPERASIONAL';

    protected static ?string $navigationLabel = 'Kalkulator Zakat';

    protected static ?string $title = 'Kalkulator Zakat';

    protected static ?int $navigationSort = 27;

    protected static string $view = 'filament.pages.kalkulator-zakat';

    public ?array $data = [];

    public ?array $maal = null;

    public ?int $fitrah = null;

    public function mount(): void
    {
        $this->form->fill([
            'harta' => 0,
            'hutang' => 0,
            'nisab' => 85_000_000,
            'jiwa' => 1,
            'harga_beras' => 15_000,
        ]);
    }

    public function form(Form $form): Form
    {
        return $form->schema([
            TextInput::make('harta')->label('Total Harta (Rp)')->numeric()->prefix('Rp')->default(0),
            TextInput::make('hutang')->label('Hutang/Kewajiban (Rp)')->numeric()->prefix('Rp')->default(0),
            TextInput::make('nisab')->label('Nisab (Rp)')->numeric()->prefix('Rp')->default(85_000_000)
                ->helperText('Default 85 juta (setara 85 gram emas). Bisa diubah sesuai harga emas.'),
            TextInput::make('jiwa')->label('Jumlah Jiwa (Fitrah)')->numeric()->default(1),
            TextInput::make('harga_beras')->label('Harga Beras / kg (Rp)')->numeric()->prefix('Rp')->default(15_000),
        ])->columns(2)->statePath('data');
    }

    public function hitung(): void
    {
        $d = $this->form->getState();

        $this->maal = ZakatService::hitungZakatMaal(
            (int) ($d['harta'] ?? 0),
            (int) ($d['hutang'] ?? 0),
            (int) ($d['nisab'] ?? 85_000_000),
        );

        $this->fitrah = ZakatService::hitungZakatFitrah(
            (int) ($d['jiwa'] ?? 0),
            (int) ($d['harga_beras'] ?? 0),
        );
    }
}
