<?php

namespace App\Filament\Resources\InvestasiTerikatResource\Pages;

use App\Filament\Resources\InvestasiTerikatResource;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;

class CreateInvestasiTerikat extends CreateRecord
{
    protected static string $resource = InvestasiTerikatResource::class;

    protected function handleRecordCreation(array $data): Model
    {
        return InvestasiTerikatResource::createWithService($data);
    }
}
