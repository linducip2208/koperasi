<?php

namespace App\Filament\Pages;

use App\Domain\Akuntansi\LaporanSyariahService;
use App\Filament\Concerns\HasRoleAccess;
use App\Models\Cabang;
use Barryvdh\DomPDF\Facade\Pdf;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Concerns\InteractsWithForms;
use Filament\Forms\Contracts\HasForms;
use Filament\Forms\Form;
use Filament\Pages\Page;

class LaporanSyariahPage extends Page implements HasForms
{
    use HasRoleAccess;
    use InteractsWithForms;

    protected static ?string $permissionModule = 'laporan';

    protected static ?string $navigationIcon = 'heroicon-o-scale';

    protected static ?string $navigationGroup = 'REPORTS';

    protected static ?string $navigationLabel = 'Laporan Keuangan Syariah';

    protected static ?string $title = 'Laporan Keuangan Syariah';

    protected static ?int $navigationSort = 102;

    protected static string $view = 'filament.pages.laporan-syariah';

    public ?array $data = [];

    public array $hasil = [];

    public bool $loaded = false;

    public function mount(): void
    {
        $this->form->fill([
            'dari' => now()->startOfYear()->toDateString(),
            'sampai' => now()->toDateString(),
            'cabang_id' => null,
        ]);
    }

    public function form(Form $form): Form
    {
        return $form->schema([
            DatePicker::make('dari')->label('Dari')->required(),
            DatePicker::make('sampai')->label('Sampai')->required(),
            Select::make('cabang_id')->label('Cabang')
                ->options(Cabang::where('aktif', true)->pluck('nama', 'id'))
                ->searchable()->placeholder('Semua Cabang'),
        ])->columns(3)->statePath('data');
    }

    public function loadData(): void
    {
        $this->validate();

        $this->hasil = LaporanSyariahService::laporan(
            $this->data['dari'],
            $this->data['sampai'],
            ! empty($this->data['cabang_id']) ? (int) $this->data['cabang_id'] : null,
        );
        $this->loaded = true;
    }

    public function downloadPdf(): void
    {
        if (! $this->loaded) {
            $this->loadData();
        }

        $pdf = Pdf::loadView('filament.pages.laporan-syariah-pdf', ['data' => $this->hasil])->setPaper('a4');

        response()->streamDownload(
            fn () => print ($pdf->output()),
            "laporan-syariah-{$this->data['dari']}-{$this->data['sampai']}.pdf"
        )->send();
        exit;
    }
}
