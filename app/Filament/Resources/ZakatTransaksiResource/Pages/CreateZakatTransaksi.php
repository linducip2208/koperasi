<?php

namespace App\Filament\Resources\ZakatTransaksiResource\Pages;

use App\Filament\Resources\ZakatTransaksiResource;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;

class CreateZakatTransaksi extends CreateRecord
{
    protected static string $resource = ZakatTransaksiResource::class;

    protected function handleRecordCreation(array $data): Model
    {
        return ZakatTransaksiResource::createWithService($data);
    }
}
