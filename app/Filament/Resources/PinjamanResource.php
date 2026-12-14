<?php

namespace App\Filament\Resources;

use App\Domain\Calculation\CalculatorFactory;
use App\Domain\Pinjaman\PinjamanService;
use App\Domain\Syariah\IstishnaProgressService;
use App\Filament\Concerns\HasRoleAccess;
use App\Filament\Resources\PinjamanResource\Pages;
use App\Filament\Resources\PinjamanResource\RelationManagers\AkadDokumenRelationManager;
use App\Filament\Resources\PinjamanResource\RelationManagers\IstishnaProgresRelationManager;
use App\Filament\Resources\PinjamanResource\RelationManagers\JadwalRelationManager;
use App\Filament\Resources\PinjamanResource\RelationManagers\JaminanRelationManager;
use App\Filament\Resources\PinjamanResource\RelationManagers\PembayaranRelationManager;
use App\Models\Anggota;
use App\Models\Kas;
use App\Models\Pinjaman;
use App\Models\ProdukPinjaman;
use App\Support\CooperativeContext;
use Carbon\Carbon;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Support\HtmlString;

class PinjamanResource extends Resource
{
    use HasRoleAccess;

    protected static ?string $permissionModule = 'pinjaman';

    protected static ?string $model = Pinjaman::class;

    protected static ?string $navigationIcon = 'heroicon-o-banknotes';

    protected static ?string $navigationGroup = 'OPERASIONAL';

    protected static ?string $navigationLabel = 'Pinjaman / Pembiayaan';

    protected static ?string $modelLabel = 'Pinjaman';

    protected static ?string $pluralModelLabel = 'Pinjaman';

    protected static ?int $navigationSort = 14;

    public static function form(Form $form): Form
    {
        return $form->schema([
            Forms\Components\Section::make('Data Pengajuan')->schema([
                Forms\Components\Grid::make(2)->schema([
                    Forms\Components\Select::make('anggota_id')->label('Anggota')
                        ->relationship('anggota', 'nama')
                        ->options(Anggota::where('status', 'aktif')->pluck('nama', 'id'))
                        ->searchable()->preload()->required(),
                    Forms\Components\Select::make('produk_id')->label('Produk Pinjaman')
                        ->options(function () {
                            $q = ProdukPinjaman::where('aktif', true);

                            return match (CooperativeContext::operationMode()) {
                                'syariah' => $q->whereIn('akad_type', CalculatorFactory::SYARIAH)->pluck('nama', 'id'),
                                'konvensional' => $q->where('akad_type', 'konvensional')->pluck('nama', 'id'),
                                default => $q->pluck('nama', 'id'),
                            };
                        })
                        ->required()->live()
                        ->afterStateUpdated(function ($state, callable $set) {
                            $produk = ProdukPinjaman::find($state);
                            if ($produk) {
                                $set('bunga_persen', $produk->bunga_persen);
                                $set('margin_persen', $produk->margin_persen);
                            }
                        }),
                    Forms\Components\TextInput::make('plafon')->label('Plafon (Rp)')->numeric()->prefix('Rp')->required()->live(debounce: 500),
                    Forms\Components\TextInput::make('tenor')->label('Tenor (bulan)')->numeric()->required()->minValue(1)->maxValue(120),
                    Forms\Components\DatePicker::make('tanggal_pengajuan')->label('Tanggal Pengajuan')->default(now())->required(),
                    Forms\Components\Textarea::make('tujuan')->label('Tujuan Penggunaan')->columnSpanFull(),
                ]),
            ]),
            Forms\Components\Section::make('Parameter Akad Syariah')->schema([
                Forms\Components\Grid::make(3)->schema([
                    Forms\Components\TextInput::make('ekspektasi_pendapatan_bulanan')
                        ->label('Ekspektasi Pendapatan Usaha / Bulan')
                        ->numeric()->prefix('Rp')->default(0)
                        ->helperText('Wajib untuk mudharabah/musyarakah — omzet usaha anggota per bulan.'),
                    Forms\Components\TextInput::make('ujrah_per_bulan')
                        ->label('Ujrah / Bulan')
                        ->numeric()->prefix('Rp')->default(0)
                        ->helperText('Wajib untuk ijarah/ijarah MB/rahn.'),
                    Forms\Components\Toggle::make('cicil_pokok')
                        ->label('Cicil Pokok')
                        ->default(true)
                        ->helperText('Mudharabah/musyarakah: aktif = pokok dicicil; nonaktif = bullet di akhir.'),
                    Forms\Components\TextInput::make('uang_muka_persen')
                        ->label('Uang Muka Istishna (%)')
                        ->numeric()->default(20)->minValue(0)->maxValue(100)
                        ->helperText('Khusus akad istishna: DP pada angsuran pertama.'),
                    Forms\Components\TextInput::make('termin_persen')
                        ->label('Termin Istishna (%)')
                        ->helperText('Opsional, contoh: 30,40,30 (total 100). Jika diisi, DP diabaikan.'),
                    Forms\Components\TextInput::make('termin_bulan')
                        ->label('Bulan Termin')
                        ->helperText('Contoh: 1,3,6 (sejajar dengan persentase termin).'),
                ]),
            ])->collapsed(),
            Forms\Components\Section::make('Analisa Kredit (5C)')->schema([
                Forms\Components\Textarea::make('analisa_kredit')->label('Analisa Kredit')->rows(4)->columnSpanFull(),
            ])->collapsed(),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('nomor_akad')->label('No. Akad')->searchable()->copyable(),
                Tables\Columns\TextColumn::make('anggota.nama')->label('Anggota')->searchable()->sortable(),
                Tables\Columns\TextColumn::make('produk.nama')->label('Produk')->toggleable(),
                Tables\Columns\TextColumn::make('plafon')->label('Plafon')->money('IDR')->sortable(),
                Tables\Columns\TextColumn::make('tenor')->label('Tenor')->suffix(' bln')->alignCenter(),
                Tables\Columns\TextColumn::make('saldo_pokok')->label('Sisa Pokok')->money('IDR'),
                Tables\Columns\TextColumn::make('status')->badge()->color(fn (string $state) => match ($state) {
                    'aktif' => 'success',
                    'lunas' => 'gray',
                    'macet' => 'danger',
                    'pengajuan', 'survey', 'analisa', 'approval', 'akad' => 'warning',
                    'ditolak', 'dibatalkan', 'hapus_buku', 'hapus_tagih' => 'danger',
                    default => 'info',
                }),
                Tables\Columns\TextColumn::make('kolektabilitas')->label('Kol.')->badge()->color(fn (string $state) => match ($state) {
                    'lancar' => 'success',
                    'dpk' => 'warning',
                    'kurang_lancar' => 'warning',
                    'diragukan' => 'danger',
                    'macet' => 'danger',
                    default => 'gray',
                }),
                Tables\Columns\TextColumn::make('dps_status')->label('DPS')->badge()
                    ->formatStateUsing(fn (?string $state) => match ($state) {
                        'pending' => 'Menunggu',
                        'approved' => 'Disetujui',
                        'rejected' => 'Ditolak',
                        default => '—',
                    })
                    ->color(fn (?string $state) => match ($state) {
                        'pending' => 'warning',
                        'approved' => 'success',
                        'rejected' => 'danger',
                        default => 'gray',
                    })
                    ->visible(fn (Pinjaman $r) => (bool) $r->produk?->isSyariah()),
                Tables\Columns\TextColumn::make('approval_progress')->label('Approval')
                    ->state(function (Pinjaman $r) {
                        $total = $r->approval()->count();
                        $setuju = $r->approval()->where('keputusan', 'setuju')->count();
                        $tolak = $r->approval()->where('keputusan', 'tolak')->count();
                        if ($tolak > 0) {
                            return '❌ Ditolak';
                        }
                        if ($total === 0) {
                            return '—';
                        }

                        return "{$setuju}/{$total} ✅";
                    })
                    ->badge()->color(fn ($state) => str_contains($state, '❌') ? 'danger' : (str_contains($state, '✅') ? 'success' : 'warning'))
                    ->visible(fn (Pinjaman $r) => in_array($r->status, ['pengajuan', 'approval', 'aktif', 'ditolak'])),
                Tables\Columns\TextColumn::make('tanggal_pengajuan')->label('Tgl Pengajuan')->date('d M Y'),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('status')->options([
                    'pengajuan' => 'Pengajuan', 'survey' => 'Survey', 'analisa' => 'Analisa',
                    'approval' => 'Approval', 'akad' => 'Akad',
                    'aktif' => 'Aktif', 'lunas' => 'Lunas', 'macet' => 'Macet',
                    'ditolak' => 'Ditolak', 'dibatalkan' => 'Dibatalkan',
                ]),
                Tables\Filters\SelectFilter::make('kolektabilitas')->options([
                    'lancar' => 'Lancar', 'dpk' => 'DPK',
                    'kurang_lancar' => 'Kurang Lancar', 'diragukan' => 'Diragukan',
                    'macet' => 'Macet',
                ]),
                Tables\Filters\SelectFilter::make('dps_status')->label('Status DPS')->options([
                    'pending' => 'Menunggu DPS', 'approved' => 'Disetujui DPS', 'rejected' => 'Ditolak DPS',
                    'not_required' => 'Tidak Perlu',
                ]),
            ])
            ->actions([
                Tables\Actions\ViewAction::make(),
                Tables\Actions\Action::make('approve')->label('Setujui')
                    ->icon('heroicon-o-check-circle')->color('success')
                    ->visible(fn (Pinjaman $r) => in_array($r->status, ['pengajuan', 'survey', 'analisa', 'approval']))
                    ->requiresConfirmation()
                    ->action(function (Pinjaman $r) {
                        PinjamanService::approve($r, auth()->id());
                        Notification::make()->title('Pinjaman disetujui')->success()->send();
                    }),
                Tables\Actions\Action::make('dps_review')->label('Review DPS')
                    ->icon('heroicon-o-shield-check')->color('info')
                    ->visible(fn (Pinjaman $r) => (bool) $r->produk?->isSyariah() && $r->dps_status === 'pending')
                    ->form([
                        Forms\Components\Toggle::make('setuju')->label('Setujui Akad')->default(true),
                        Forms\Components\Textarea::make('catatan')->label('Catatan DPS')->rows(2),
                    ])
                    ->action(function (Pinjaman $r, array $data) {
                        PinjamanService::reviewDps($r, (bool) ($data['setuju'] ?? false), $data['catatan'] ?? null, auth()->id());
                        Notification::make()
                            ->title(($data['setuju'] ?? false) ? 'Akad disetujui DPS' : 'Akad ditolak DPS')
                            ->success()->send();
                    }),
                Tables\Actions\Action::make('cair')->label('Cairkan')
                    ->icon('heroicon-o-arrow-up-tray')->color('primary')
                    ->visible(fn (Pinjaman $r) => $r->status === 'aktif' && ! $r->tanggal_pencairan
                        && (! $r->produk?->isSyariah() || in_array($r->dps_status, ['approved', 'not_required'], true)))
                    ->form([
                        Forms\Components\Select::make('kas_id')->label('Cairkan dari Kas')
                            ->options(Kas::where('aktif', true)->pluck('nama', 'id'))->required(),
                        Forms\Components\DatePicker::make('tanggal')->label('Tanggal Pencairan')->default(now())->required(),
                        Forms\Components\FileUpload::make('bukti_pencairan')->label('Bukti Pencairan')
                            ->directory('pinjaman/pencairan')
                            ->acceptedFileTypes(['application/pdf', 'image/*'])
                            ->maxSize(2048)
                            ->required()
                            ->helperText('Upload bukti transfer / kuitansi tanda terima (PDF/JPG).'),
                    ])
                    ->action(function (Pinjaman $r, array $data) {
                        PinjamanService::cairkan($r, $data['kas_id'], Carbon::parse($data['tanggal']), $data['bukti_pencairan'] ?? null);
                        Notification::make()->title('Pencairan berhasil')->success()->send();
                    }),
                Tables\Actions\Action::make('bayar')->label('Bayar Angsuran')
                    ->icon('heroicon-o-banknotes')->color('warning')
                    ->visible(fn (Pinjaman $r) => $r->status === 'aktif' && $r->saldo_pokok > 0)
                    ->form([
                        Forms\Components\TextInput::make('jumlah')->label('Jumlah Bayar')->numeric()->prefix('Rp')->required(),
                        Forms\Components\Select::make('kas_id')->label('Kas Penerimaan')
                            ->options(Kas::where('aktif', true)->pluck('nama', 'id'))->required(),
                        Forms\Components\DatePicker::make('tanggal')->label('Tanggal')->default(now())->required(),
                        Forms\Components\Select::make('metode')->label('Metode')
                            ->options(['cash' => 'Tunai', 'transfer' => 'Transfer', 'auto_debet' => 'Auto-debet Simpanan'])
                            ->default('cash')->required(),
                        Forms\Components\FileUpload::make('bukti_bayar')->label('Bukti Pembayaran')
                            ->image()->directory('bukti-bayar')->maxSize(2048)
                            ->helperText('Upload bukti transfer/slip. Wajib jika metode bukan tunai.')
                            ->required(fn (Forms\Get $get) => $get('metode') !== 'cash'),
                    ])
                    ->action(function (Pinjaman $r, array $data) {
                        $pembayaran = PinjamanService::bayar($r, (int) $data['jumlah'], (int) $data['kas_id'], Carbon::parse($data['tanggal']), $data['metode'], $data['bukti_bayar'] ?? null);
                        Notification::make()->title('Pembayaran tercatat, menunggu verifikasi.')->success()->send();
                    }),
                Tables\Actions\Action::make('tolak')->label('Tolak')
                    ->icon('heroicon-o-x-circle')->color('danger')
                    ->visible(fn (Pinjaman $r) => in_array($r->status, ['pengajuan', 'survey', 'analisa', 'approval']))
                    ->form([
                        Forms\Components\Textarea::make('alasan')->label('Alasan Penolakan')->required(),
                    ])
                    ->action(function (Pinjaman $r, array $data) {
                        PinjamanService::tolak($r, auth()->id(), $data['alasan']);
                        Notification::make()->title('Pinjaman ditolak')->warning()->send();
                    }),
                Tables\Actions\Action::make('cek_dti')->label('Cek Kemampuan Bayar')
                    ->icon('heroicon-o-calculator')->color('info')
                    ->visible(fn (Pinjaman $r) => in_array($r->status, ['pengajuan', 'survey', 'analisa', 'approval']))
                    ->modalHeading('Kalkulator Kemampuan Bayar (DTI)')
                    ->modalDescription(fn (Pinjaman $r) => $r->anggota?->nama ?? '-')
                    ->form(function (Pinjaman $r) {
                        $cicilanBaru = 0;
                        if ($r->total_bayar > 0 && $r->tenor > 0) {
                            $cicilanBaru = (int) round($r->total_bayar / $r->tenor);
                        }

                        return [
                            Forms\Components\Placeholder::make('info_anggota')
                                ->content(new HtmlString("
                                    <div class='text-sm space-y-1'>
                                        <div><b>Penghasilan:</b> Rp ".number_format($r->anggota?->penghasilan_bulanan ?? 0, 0, ',', '.').'</div>
                                        <div><b>Total hutang aktif:</b> Rp '.number_format($r->anggota?->totalHutang() ?? 0, 0, ',', '.').'</div>
                                        <div><b>Cicilan per bulan saat ini:</b> Rp '.number_format($r->anggota?->totalCicilanPerBulan() ?? 0, 0, ',', '.').'</div>
                                        <div><b>Rasio saat ini:</b> '.($r->anggota?->rasioHutang() ?? 0).'%</div>
                                        <div><b>Maks cicilan (40%):</b> Rp '.number_format($r->anggota?->maxCicilanBulanan() ?? 0, 0, ',', '.').'</div>
                                        <hr>
                                        <div><b>Cicilan pinjaman ini (estimasi):</b> Rp '.number_format($cicilanBaru, 0, ',', '.').'</div>
                                        <div><b>Sisa kemampuan:</b> Rp '.number_format($r->anggota?->sisaKemampuanCicilan() ?? 0, 0, ',', '.').'</div>
                                    </div>
                                ')),
                        ];
                    })
                    ->modalSubmitAction(false),
                Tables\Actions\Action::make('kontrak')->label('Kontrak PDF')
                    ->icon('heroicon-o-document-text')->color('info')
                    ->url(fn (Pinjaman $r) => route('dokumen.kontrak', $r->id), shouldOpenInNewTab: true),
                Tables\Actions\Action::make('restrukturisasi')->label('Restrukturisasi')
                    ->icon('heroicon-o-arrow-path-rounded-square')->color('purple')
                    ->visible(fn (Pinjaman $r) => in_array($r->status, ['aktif', 'macet']))
                    ->form([
                        Forms\Components\Select::make('jenis')->label('Jenis Restrukturisasi')
                            ->options([
                                'perpanjangan' => 'Perpanjangan Tenor',
                                'reschedule' => 'Reschedule (Atur Ulang Jadwal)',
                                'reconditioning' => 'Reconditioning (Ubah Syarat)',
                            ])->required()->live(),
                        Forms\Components\TextInput::make('tambahan_tenor')->label('Tambahan Tenor (bulan)')
                            ->numeric()->minValue(1)->visible(fn (Forms\Get $get) => $get('jenis') === 'perpanjangan'),
                        Forms\Components\DatePicker::make('tanggal_mulai_baru')->label('Tanggal Mulai Baru')
                            ->visible(fn (Forms\Get $get) => $get('jenis') === 'reschedule'),
                        Forms\Components\TextInput::make('bunga_persen')->label('Bunga Baru (%)')
                            ->numeric()->visible(fn (Forms\Get $get) => $get('jenis') === 'reconditioning'),
                        Forms\Components\TextInput::make('margin_persen')->label('Margin Baru (%)')
                            ->numeric()->visible(fn (Forms\Get $get) => $get('jenis') === 'reconditioning'),
                        Forms\Components\TextInput::make('diskon_pokok')->label('Diskon Pokok (Rp)')
                            ->numeric()->prefix('Rp')->visible(fn (Forms\Get $get) => $get('jenis') === 'reconditioning'),
                        Forms\Components\Toggle::make('hapus_denda')->label('Hapus Semua Denda')
                            ->visible(fn (Forms\Get $get) => $get('jenis') === 'reconditioning'),
                        Forms\Components\Textarea::make('alasan')->label('Alasan')->required()->rows(2),
                    ])
                    ->action(function (Pinjaman $r, array $data) {
                        PinjamanService::restrukturisasi($r, $data['jenis'], $data, $data['alasan']);
                        Notification::make()->title('Restrukturisasi berhasil')->success()->send();
                    }),
                Tables\Actions\Action::make('pelunasan')
                    ->label('Pelunasan Dipercepat')
                    ->icon('heroicon-o-check-badge')->color('success')
                    ->visible(fn (Pinjaman $r) => in_array($r->status, ['aktif', 'macet']) && ($r->saldo_pokok > 0 || $r->saldo_margin > 0))
                    ->form([
                        Forms\Components\Select::make('kas_id')->label('Kas Penerimaan')
                            ->options(Kas::where('aktif', true)->pluck('nama', 'id'))->required(),
                        Forms\Components\DatePicker::make('tanggal')->label('Tanggal Pelunasan')->default(now())->required(),
                        Forms\Components\TextInput::make('diskon_margin')
                            ->label('Diskon Margin / Ibra (Rp)')
                            ->numeric()->prefix('Rp')->default(0)
                            ->helperText('Syariah: potongan margin (ibra), tidak mengurangi pokok.'),
                        Forms\Components\Select::make('metode')->label('Metode')
                            ->options(['cash' => 'Tunai', 'transfer' => 'Transfer'])->default('cash')->required(),
                        Forms\Components\FileUpload::make('bukti_bayar')->label('Bukti Pembayaran')
                            ->image()->directory('bukti-bayar')->maxSize(2048),
                    ])
                    ->action(function (Pinjaman $r, array $data) {
                        $bayar = PinjamanService::pelunasanDipercepat(
                            $r,
                            (int) $data['kas_id'],
                            Carbon::parse($data['tanggal']),
                            (int) ($data['diskon_margin'] ?? 0),
                            $data['metode'] ?? 'cash',
                            $data['bukti_bayar'] ?? null,
                        );
                        Notification::make()
                            ->title('Pelunasan dipercepat berhasil')
                            ->body('Total bayar Rp '.number_format((int) $bayar->total_bayar, 0, ',', '.'))
                            ->success()->send();
                    }),
                Tables\Actions\Action::make('hapus_buku')
                    ->label('Hapus Buku')
                    ->icon('heroicon-o-trash')->color('danger')
                    ->visible(fn (Pinjaman $r) => in_array($r->status, ['aktif', 'macet']) && $r->saldo_pokok > 0)
                    ->requiresConfirmation()
                    ->modalDescription('Piutang akan dihapusbukukan (jurnal PPAP) dan pinjaman keluar dari laporan aging.')
                    ->form([
                        Forms\Components\Textarea::make('alasan')->label('Alasan Hapus Buku')->required()->rows(2),
                    ])
                    ->action(function (Pinjaman $r, array $data) {
                        PinjamanService::hapusBuku($r, $data['alasan'], auth()->id());
                        Notification::make()->title('Pinjaman dihapusbukukan')->success()->send();
                    }),
                Tables\Actions\Action::make('hapus_tagih')
                    ->label('Hapus Tagih')
                    ->icon('heroicon-o-document-minus')->color('gray')
                    ->visible(fn (Pinjaman $r) => in_array($r->status, ['aktif', 'macet', 'hapus_buku']))
                    ->requiresConfirmation()
                    ->form([
                        Forms\Components\Textarea::make('alasan')->label('Alasan Hapus Tagih')->required()->rows(2),
                    ])
                    ->action(function (Pinjaman $r, array $data) {
                        PinjamanService::hapusTagih($r, $data['alasan'], auth()->id());
                        Notification::make()->title('Tagihan dihapus (off-book)')->success()->send();
                    }),
                Tables\Actions\Action::make('beli_aset')
                    ->label('Beli Aset (Murabahah)')
                    ->icon('heroicon-o-shopping-cart')->color('info')
                    ->visible(fn (Pinjaman $r) => $r->produk?->akad_type === 'murabahah'
                        && ! $r->tanggal_pencairan
                        && empty($r->meta['murabahah_aset']))
                    ->form([
                        Forms\Components\TextInput::make('nama_aset')->label('Nama Aset')->required(),
                        Forms\Components\TextInput::make('supplier')->label('Supplier'),
                        Forms\Components\TextInput::make('harga_beli')->label('Harga Beli (Rp)')
                            ->numeric()->prefix('Rp')->required()->minValue(1)
                            ->default(fn (Pinjaman $r) => (int) $r->pokok)
                            ->helperText('Harus sama dengan pokok pembiayaan.'),
                        Forms\Components\Select::make('kas_id')->label('Bayar dari Kas')
                            ->options(Kas::where('aktif', true)->pluck('nama', 'id'))->required(),
                        Forms\Components\DatePicker::make('tanggal')->label('Tanggal Pembelian')->default(now())->required(),
                        Forms\Components\Textarea::make('catatan')->label('Catatan')->rows(2),
                    ])
                    ->action(function (Pinjaman $r, array $data) {
                        PinjamanService::beliAsetMurabahah(
                            $r,
                            (int) $data['harga_beli'],
                            (int) $data['kas_id'],
                            $data['nama_aset'],
                            $data['supplier'] ?? null,
                            Carbon::parse($data['tanggal']),
                            $data['catatan'] ?? null,
                        );
                        Notification::make()->title('Aset murabahah dibeli & dicatat')->success()->send();
                    }),
                Tables\Actions\Action::make('serah_salam')
                    ->label('Serah Terima Salam')
                    ->icon('heroicon-o-truck')->color('success')
                    ->visible(fn (Pinjaman $r) => $r->produk?->akad_type === 'salam' && $r->status === 'aktif' && $r->saldo_pokok > 0)
                    ->form([
                        Forms\Components\TextInput::make('nilai_barang')->label('Nilai Barang Diterima (Rp)')
                            ->numeric()->prefix('Rp')->required()->minValue(1)
                            ->default(fn (Pinjaman $r) => (int) $r->saldo_pokok),
                        Forms\Components\DatePicker::make('tanggal')->label('Tanggal Serah Terima')->default(now())->required(),
                        Forms\Components\Textarea::make('catatan')->label('Catatan')->rows(2),
                    ])
                    ->action(function (Pinjaman $r, array $data) {
                        PinjamanService::serahTerimaSalam(
                            $r,
                            (int) $data['nilai_barang'],
                            Carbon::parse($data['tanggal']),
                            $data['catatan'] ?? null,
                        );
                        Notification::make()->title('Barang salam diterima & piutang diselesaikan')->success()->send();
                    }),
                Tables\Actions\Action::make('progres_istishna')
                    ->label('Catat Progres Produksi')
                    ->icon('heroicon-o-chart-bar')->color('info')
                    ->visible(fn (Pinjaman $r) => $r->produk?->akad_type === 'istishna' && $r->status === 'aktif')
                    ->form([
                        Forms\Components\TextInput::make('persentase')->label('Progres (%)')
                            ->numeric()->minValue(0.01)->maxValue(100)->required(),
                        Forms\Components\DatePicker::make('tanggal')->label('Tanggal Progres')->default(now())->required(),
                        Forms\Components\Textarea::make('keterangan')->label('Keterangan')->rows(2),
                    ])
                    ->action(function (Pinjaman $r, array $data) {
                        IstishnaProgressService::catat(
                            $r,
                            (float) $data['persentase'],
                            Carbon::parse($data['tanggal']),
                            $data['keterangan'] ?? null,
                        );
                        Notification::make()->title('Progres produksi dicatat & termin diaktifkan')->success()->send();
                    }),
                Tables\Actions\EditAction::make(),
            ])
            ->defaultSort('created_at', 'desc');
    }

    public static function getRelations(): array
    {
        return [
            JadwalRelationManager::class,
            PembayaranRelationManager::class,
            JaminanRelationManager::class,
            AkadDokumenRelationManager::class,
            IstishnaProgresRelationManager::class,
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListPinjamen::route('/'),
            'create' => Pages\CreatePinjaman::route('/create'),
            'edit' => Pages\EditPinjaman::route('/{record}/edit'),
            'view' => Pages\ViewPinjaman::route('/{record}'),
        ];
    }
}
