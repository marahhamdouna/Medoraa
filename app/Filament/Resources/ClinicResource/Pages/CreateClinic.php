<?php

namespace App\Filament\Resources\ClinicResource\Pages;

use App\Filament\Resources\ClinicResource;
use App\Models\Organization;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;

class CreateClinic extends CreateRecord
{
    protected static string $resource = ClinicResource::class;

    protected function handleRecordCreation(array $data): Model
    {
        return Organization::findOrFail($data['organization_id'])->clinics()->create($data);
    }

    protected function getRedirectUrl(): string
    {
        return ClinicResource::getUrl('edit', ['record' => $this->getRecord()]);
    }
}
