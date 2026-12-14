<?php

namespace App\Filament\Resources;

use App\Domain\Syariah\InvestasiTerikatService;
use App\Filament\Concerns\HasRoleAccess;
use App\Filament\Resources\InvestasiTerikatResource\Pages;
use App\Models\InvestasiTerikat;
use App\Models\Kas;
use Carbon\Carbon;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;

class InvestasiTerikatResource extends Resource
{
    use HasRoleAccess;

    protected static ?string $permissionModule = 'investasi';

    protected static ?string $model = InvestasiTerikat::class;

    protected static ?string $navigationIcon = 'heroicon-o-banknotes';

    protected static ?string $navigationGroup = 'OPERASIONAL';

    protected static ?string $navigationLabel = 'Investasi Terikat';

    protected static ?string $modelLabel = 'Investasi Terikat';

    protected static ?string $pluralModelLabel = 'Investasi Terikat';

    protected static ?int $navigationSort = 28;

    public static function form(Form $form): Form
    {
        return $form->schema([
            Forms\Components\Section::make('Data Investor')->schema([
                Forms\Components\Grid::make(2)->schema([
                    Forms\Components\TextInput::make('nama_investor')->label('Nama Investor')->required(),
                    Forms\Components\Select::make('jenis')->label('Jenis')
                        ->options([
                            'mudharabah_muqayyadah' => 'Mudharabah Muqayyadah',
                            'musyarakah' => 'Musyarakah',
                        ])->default('mudharabah_muqayyadah')->required()->live(),
                    Forms\Components\TextInput::make('nilai_penyertaan')->label('Nilai Penyertaan')->numeric()->prefix('Rp')->required(),
                    Forms\Components\Select::make('kas_id')->label('Kas Penerimaan')
                        ->options(Kas::where('aktif', true)->pluck('nama', 'id'))->required(),
                    Forms\Components\TextInput::make('nisbah_investor')->label('Nisbah Investor (%)')->numeric()->default(60)->required()->live(),
                    Forms\Components\TextInput::make('nisbah_koperasi')->label('Nisbah Koperasi (%)')->numeric()->default(40)->required(),
                    Forms\Components\DatePicker::make('tanggal_mulai')->label('Tanggal Mulai')->default(now())->required(),
                    Forms\Components\DatePicker::make('tanggal_jatuh_tempo')->label('Jatuh Tempo'),
                    Forms\Components\Textarea::make('keterangan')->label('Keterangan')->columnSpanFull(),
                ]),
            ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('nomor')->searchable()->copyable(),
                Tables\Columns\TextColumn::make('nama_investor')->label('Investor')->searchable(),
                Tables\Columns\TextColumn::make('jenis')->badge(),
                Tables\Columns\TextColumn::make('nilai_penyertaan')->money('IDR'),
                Tables\Columns\TextColumn::make('nisbah_investor')->label('Nisbah')->suffix('%'),
                Tables\Columns\TextColumn::make('total_bagi_hasil')->label('Bagi Hasil')
                    ->state(fn (InvestasiTerikat $r) => $r->totalBagiHasil())->money('IDR'),
                Tables\Columns\TextColumn::make('status')->badge()->color(fn (string $state) => $state === 'aktif' ? 'success' : 'gray'),
                Tables\Columns\TextColumn::make('tanggal_mulai')->date('d M Y'),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('status')->options(['aktif' => 'Aktif', 'selesai' => 'Selesai']),
                Tables\Filters\SelectFilter::make('jenis')->options([
                    'mudharabah_muqayyadah' => 'Mudharabah Muqayyadah',
                    'musyarakah' => 'Musyarakah',
                ]),
            ])
            ->actions([
                Tables\Actions\Action::make('distribusi')->label('Distribusi Bagi Hasil')
                    ->icon('heroicon-o-scale')->color('success')
                    ->visible(fn (InvestasiTerikat $r) => $r->status === 'aktif')
                    ->form([
                        Forms\Components\TextInput::make('pool')->label('Pool Pendapatan (Rp)')->numeric()->prefix('Rp')->required()->minValue(1),
                        Forms\Components\TextInput::make('periode')->label('Periode (YYYY-MM)')
                            ->default(now()->subMonthNoOverflow()->format('Y-m'))->required()->regex('/^\d{4}-\d{2}$/'),
                        Forms\Components\DatePicker::make('tanggal')->label('Tanggal')->default(now())->required(),
                    ])
                    ->action(function (InvestasiTerikat $r, array $data) {
                        $hasil = InvestasiTerikatService::distribusikan($r, (int) $data['pool'], $data['periode'], Carbon::parse($data['tanggal']));
                        Notification::make()
                            ->title('Bagi hasil didistribusikan')
                            ->body('Porsi investor Rp '.number_format((int) $hasil->porsi_investor, 0, ',', '.'))
                            ->success()->send();
                    }),
                Tables\Actions\Action::make('kembalikan')->label('Kembalikan Dana')
                    ->icon('heroicon-o-arrow-uturn-left')->color('warning')
                    ->visible(fn (InvestasiTerikat $r) => $r->status === 'aktif')
                    ->requiresConfirmation()
                    ->form([
                        Forms\Components\Select::make('kas_id')->label('Kas Pengeluaran')
                            ->options(Kas::where('aktif', true)->pluck('nama', 'id'))->required(),
                        Forms\Components\DatePicker::make('tanggal')->label('Tanggal')->default(now())->required(),
                    ])
                    ->action(function (InvestasiTerikat $r, array $data) {
                        InvestasiTerikatService::kembalikan($r, (int) $data['kas_id'], Carbon::parse($data['tanggal']));
                        Notification::make()->title('Dana investasi dikembalikan')->success()->send();
                    }),
            ])
            ->defaultSort('tanggal_mulai', 'desc');
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListInvestasiTerikats::route('/'),
            'create' => Pages\CreateInvestasiTerikat::route('/create'),
        ];
    }

    public static function createWithService(array $data): InvestasiTerikat
    {
        return InvestasiTerikatService::catat($data);
    }
}
