<?php

namespace App\Filament\Resources\AppointmentResource\Pages;

use App\Filament\Resources\AppointmentResource;
use Filament\Resources\Pages\CreateRecord;

class CreateAppointment extends CreateRecord
{
    use \App\Filament\Support\Traits\NotifiesAboutValidationErrors;

    protected static string $resource = AppointmentResource::class;
}
