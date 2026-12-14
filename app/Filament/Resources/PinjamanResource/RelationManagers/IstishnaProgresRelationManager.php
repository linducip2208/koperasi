<?php

namespace App\Filament\Resources\PinjamanResource\RelationManagers;

use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables;
use Filament\Tables\Table;

class IstishnaProgresRelationManager extends RelationManager
{
    protected static string $relationship = 'istishnaProgres';

    protected static ?string $title = 'Progres Produksi Istishna';

    public function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('tanggal')->date('d M Y'),
                Tables\Columns\TextColumn::make('persentase')->suffix('%')->sortable(),
                Tables\Columns\TextColumn::make('status')->badge()
                    ->color(fn (string $state) => $state === 'ditagihkan' ? 'success' : 'gray'),
                Tables\Columns\TextColumn::make('keterangan')->limit(40)->placeholder('—'),
                Tables\Columns\TextColumn::make('user.name')->label('Petugas')->toggleable(),
            ])
            ->defaultSort('tanggal', 'desc');
    }
}
