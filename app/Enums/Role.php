<?php

namespace App\Enums;

enum Role: string
{
    case STAFF = 'staff';
    case ADMIN = 'admin';
    case DOCTOR = 'doctor';
    case PATIENT = 'patient';

    public static function options(): array
    {
        return [
            self::STAFF->value => __('admin.staff'),
            self::ADMIN->value => __('admin.admin'),
            self::DOCTOR->value => __('admin.doctor'),
            self::PATIENT->value => __('admin.patient'),
        ];
    }

    public function toHumanReadableString(): string
    {
        return match ($this) {
            self::STAFF => 'Clinic staff',
            self::ADMIN => 'Admin',
            self::DOCTOR => 'Doctor',
            self::PATIENT => 'Patient',
        };
    }

    public static function fromString(string $value): self
    {
        return match ($value) {
            'staff' => self::STAFF,
            'admin' => self::ADMIN,
            'doctor' => self::DOCTOR,
            'patient' => self::PATIENT,
            default => throw new \ValueError("Invalid role: {$value}")
        };
    }

    public function toFilamentBadgeColor(): string|array|null
    {
        return match ($this) {
            self::ADMIN => 'danger',
            self::DOCTOR => 'warning',
            self::PATIENT => 'success',
            default => 'gray'
        };
    }

    public function toLabel(): string
    {
        return match ($this) {
            self::STAFF => 'Clinic staff',
            self::ADMIN => 'Admin',
            self::DOCTOR => 'Doctor',
            self::PATIENT => 'Patient',
            default => 'Unknown'
        };
    }
}
