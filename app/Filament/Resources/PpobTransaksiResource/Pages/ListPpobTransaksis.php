<?php

namespace App\Filament\Resources\PpobTransaksiResource\Pages;

use App\Filament\Resources\PpobTransaksiResource;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;

class ListPpobTransaksis extends ListRecords
{
    protected static string $resource = PpobTransaksiResource::class;

    protected function getHeaderActions(): array
    {
        return [Actions\CreateAction::make()];
    }
}
