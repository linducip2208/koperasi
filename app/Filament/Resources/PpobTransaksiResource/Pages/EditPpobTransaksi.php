<?php

namespace App\Filament\Resources\PpobTransaksiResource\Pages;

use App\Filament\Resources\PpobTransaksiResource;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;

class EditPpobTransaksi extends EditRecord
{
    protected static string $resource = PpobTransaksiResource::class;

    protected function getHeaderActions(): array
    {
        return [Actions\DeleteAction::make()];
    }
}
