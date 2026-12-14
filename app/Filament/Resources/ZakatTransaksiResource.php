<?php

namespace App\Filament\Resources;

use App\Domain\Syariah\ZakatService;
use App\Filament\Concerns\HasRoleAccess;
use App\Filament\Resources\ZakatTransaksiResource\Pages;
use App\Models\Anggota;
use App\Models\Kas;
use App\Models\ZakatTransaksi;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;

class ZakatTransaksiResource extends Resource
{
    use HasRoleAccess;

    protected static ?string $permissionModule = 'zakat';

    protected static ?string $model = ZakatTransaksi::class;

    protected static ?string $navigationIcon = 'heroicon-o-heart';

    protected static ?string $navigationGroup = 'OPERASIONAL';

    protected static ?string $navigationLabel = 'Zakat & Infaq';

    protected static ?string $modelLabel = 'Transaksi Zakat';

    protected static ?string $pluralModelLabel = 'Zakat & Infaq';

    protected static ?int $navigationSort = 26;

    public static function form(Form $form): Form
    {
        return $form->schema([
            Forms\Components\Section::make('Transaksi')->schema([
                Forms\Components\Grid::make(2)->schema([
                    Forms\Components\DatePicker::make('tanggal')->label('Tanggal')->default(now())->required(),
                    Forms\Components\Select::make('arah')->label('Arah')
                        ->options(['masuk' => 'Penerimaan', 'keluar' => 'Penyaluran'])
                        ->default('masuk')->required(),
                    Forms\Components\Select::make('jenis')->label('Jenis')
                        ->options([
                            'zakat_fitrah' => 'Zakat Fitrah',
                            'zakat_maal' => 'Zakat Maal',
                            'infaq' => 'Infaq',
                            'sedekah' => 'Sedekah',
                            'fidyah' => 'Fidyah',
                            'wakaf' => 'Wakaf',
                        ])->required(),
                    Forms\Components\TextInput::make('jumlah')->label('Jumlah')->numeric()->prefix('Rp')->required(),
                    Forms\Components\TextInput::make('muzakki_nama')->label('Nama Muzakki / Donatur'),
                    Forms\Components\Select::make('anggota_id')->label('Anggota (opsional)')
                        ->options(Anggota::where('status', 'aktif')->pluck('nama', 'id'))->searchable(),
                    Forms\Components\Select::make('kas_id')->label('Kas')
                        ->options(Kas::where('aktif', true)->pluck('nama', 'id'))->required(),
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
                Tables\Columns\TextColumn::make('tanggal')->date('d M Y')->sortable(),
                Tables\Columns\TextColumn::make('arah')->badge()->color(fn (string $state) => $state === 'masuk' ? 'success' : 'warning'),
                Tables\Columns\TextColumn::make('jenis')->badge(),
                Tables\Columns\TextColumn::make('muzakki_nama')->label('Muzakki')->placeholder('—'),
                Tables\Columns\TextColumn::make('jumlah')->money('IDR')->sortable(),
                Tables\Columns\TextColumn::make('kas.nama')->label('Kas'),
                Tables\Columns\TextColumn::make('user.name')->label('Petugas')->toggleable(),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('jenis')->options([
                    'zakat_fitrah' => 'Zakat Fitrah',
                    'zakat_maal' => 'Zakat Maal',
                    'infaq' => 'Infaq',
                    'sedekah' => 'Sedekah',
                    'fidyah' => 'Fidyah',
                    'wakaf' => 'Wakaf',
                ]),
                Tables\Filters\SelectFilter::make('arah')->options(['masuk' => 'Masuk', 'keluar' => 'Keluar']),
            ])
            ->defaultSort('tanggal', 'desc');
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListZakatTransaksis::route('/'),
            'create' => Pages\CreateZakatTransaksi::route('/create'),
        ];
    }

    public static function createWithService(array $data): ZakatTransaksi
    {
        return ZakatService::catat($data);
    }
}
