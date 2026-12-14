<?php

namespace App\Filament\Resources\PinjamanResource\RelationManagers;

use App\Models\PinjamanAkadDokumen;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables;
use Filament\Tables\Table;

class AkadDokumenRelationManager extends RelationManager
{
    protected static string $relationship = 'akadDokumen';

    protected static ?string $title = 'Dokumen Akad (Signed)';

    public function form(Form $form): Form
    {
        return $form->schema([
            Forms\Components\Grid::make(2)->schema([
                Forms\Components\TextInput::make('versi')->label('Versi')->numeric()->default(1)->required(),
                Forms\Components\FileUpload::make('file_path')->label('File Akad (PDF)')
                    ->disk('local')->directory('pinjaman/akad')
                    ->acceptedFileTypes(['application/pdf'])
                    ->maxSize(10240)->required(),
                Forms\Components\DatePicker::make('signed_at')->label('Tanggal Tanda Tangan'),
                Forms\Components\TextInput::make('signed_by_name')->label('Ditandatangani Oleh'),
            ]),
            Forms\Components\Textarea::make('catatan')->label('Catatan')->rows(2),
        ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('versi')->label('Versi')->badge(),
                Tables\Columns\TextColumn::make('file_path')->label('File')->limit(30),
                Tables\Columns\TextColumn::make('file_hash')->label('SHA-256')->formatStateUsing(fn (?string $state) => $state ? substr($state, 0, 16).'…' : '—'),
                Tables\Columns\TextColumn::make('signature_hash')->label('Tanda Tangan')
                    ->badge()
                    ->formatStateUsing(fn (?string $state, PinjamanAkadDokumen $record) => $state
                        ? ($record->signatureValid() ? 'Valid' : 'Tidak valid')
                        : 'Belum')
                    ->color(fn (?string $state, PinjamanAkadDokumen $record) => $state
                        ? ($record->signatureValid() ? 'success' : 'danger')
                        : 'gray'),
                Tables\Columns\TextColumn::make('signature_provider')->label('Provider')
                    ->badge()->placeholder('—'),
                Tables\Columns\TextColumn::make('signed_at')->label('Tgl TTD')->date('d M Y'),
                Tables\Columns\TextColumn::make('signed_by_name')->label('Penanda Tangan')->placeholder('—'),
                Tables\Columns\TextColumn::make('created_at')->label('Diunggah')->dateTime('d M Y H:i')->toggleable(),
            ])
            ->headerActions([Tables\Actions\CreateAction::make()->label('Unggah Akad')])
            ->actions([
                Tables\Actions\Action::make('tandatangani')->label('Tanda Tangani')
                    ->icon('heroicon-o-pencil-square')->color('success')
                    ->visible(fn (PinjamanAkadDokumen $r) => ! $r->signature_hash)
                    ->requiresConfirmation()
                    ->modalDescription('Membuat tanda tangan digital lokal (HMAC-SHA256) atas hash dokumen.')
                    ->action(function (PinjamanAkadDokumen $r) {
                        $r->tandaTangani(auth()->user());
                    }),
                Tables\Actions\Action::make('unduh')->label('Unduh')
                    ->icon('heroicon-o-arrow-down-tray')->color('info')
                    ->url(fn (PinjamanAkadDokumen $r) => route('dokumen.akad', $r->id), shouldOpenInNewTab: true),
            ])
            ->defaultSort('versi', 'desc');
    }
}
