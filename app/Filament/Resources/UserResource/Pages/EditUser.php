<?php

namespace App\Filament\Resources\UserResource\Pages;

use App\Enums\Role;
use App\Filament\Resources\UserResource;
use App\Models\Doctor;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Database\Eloquent\Model;

class EditUser extends EditRecord
{
    protected static string $resource = UserResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\DeleteAction::make(),
        ];
    }

    protected function handleRecordUpdate(Model $record, array $data): Model
    {
        $role = $record->role;

        // Update user data
        $userData = array_diff_key($data, [
            'password' => '', 'role' => '', 'medical_history' => '',
            'allergies' => '',
            'current_medications' => '',
            'speciality' => '',
            'qualification' => '',
        ]);
        $record->update($userData);

        // Update doctor data
        if ($role === Role::DOCTOR) {
            $doctor = Doctor::firstOrCreate(['user_id' => $record->id]);
            $doctor->update([
                'speciality' => $data['speciality'] ?? null,
                'qualification' => $data['qualification'] ?? null,
            ]);
        }

        return $record;
    }
}
