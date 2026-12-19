<?php

namespace App\Filament\Resources;

use App\Enums\AppointmentStatus;
use App\Filament\Resources\AppointmentResource\Pages;
use App\Models\Appointment;
use App\Models\Doctor;
use App\Models\Patient;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;

class AppointmentResource extends Resource
{
    protected static ?string $model = Appointment::class;

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-calendar';

    public static function getModelLabel(): string
    {
        return __('admin.appointment');
    }

    public static function getPluralModelLabel(): string
    {
        return __('admin.appointments');
    }

    public static function canEdit(Model $record): bool
    {
        return parent::canEdit($record) && ! $record->clinicalRecord()->exists();
    }

    public static function canDelete(Model $record): bool
    {
        return parent::canDelete($record) && ! $record->clinicalRecord()->exists();
    }

    public static function form(Schema $form): Schema
    {
        return $form
            ->schema([
                Forms\Components\Select::make('doctor_id')->label(__('admin.doctor'))
                    ->required()
                    ->live()->afterStateUpdated(fn (Set $set) => $set('clinic_id', null))
                    ->searchable()->options(fn () => Doctor::approved()->with('user')->get()->pluck('user.name', 'id')),

                Forms\Components\Select::make('clinic_id')
                    ->label(__('admin.clinic'))
                    ->required(fn (Get $get, ?Appointment $record) => (! $record || $record->doctor_id !== (int) $get('doctor_id')) && Doctor::whereKey($get('doctor_id'))->has('practices')->exists())
                    ->options(function (Get $get, ?Appointment $record): array {
                        $doctor = Doctor::find($get('doctor_id'));
                        if (! $doctor) {
                            return [];
                        }
                        $options = $doctor->bookableClinics()->pluck('clinics.name', 'clinics.id')->all();
                        if ($record?->clinic_id && $record->doctor_id === $doctor->id) {
                            $options[$record->clinic_id] = $record->clinic->name;
                        }

                        return $options;
                    }),

                Forms\Components\Select::make('patient_id')->label(__('admin.patient'))
                    ->required()
                    ->searchable()->options(Patient::with('user')->get()->pluck('user.name', 'id')),

                Forms\Components\DateTimePicker::make('starts_at')->label(__('admin.starts_at'))->seconds(false)
                    ->required(),

                Forms\Components\Select::make('status')->label(__('admin.status'))
                    ->required()
                    ->options(AppointmentStatus::options()),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->stackedOnMobile()
            ->columns([
                Tables\Columns\TextColumn::make('doctor.user.name')->label(__('admin.doctor'))
                    ->sortable()
                    ->searchable(),

                Tables\Columns\TextColumn::make('clinic.name')->label(__('admin.clinic'))->placeholder('—')->searchable(),

                Tables\Columns\TextColumn::make('patient.user.name')->label(__('admin.patient'))
                    ->sortable()
                    ->searchable(),

                Tables\Columns\TextColumn::make('starts_at')->label(__('admin.starts_at'))
                    ->dateTime('d/m/Y H:i')
                    ->sortable(),

                Tables\Columns\TextColumn::make('status')->label(__('admin.status'))->badge()
                    ->formatStateUsing(fn (AppointmentStatus $state) => __('admin.'.$state->value))
                    ->color(fn (AppointmentStatus $state) => $state->toFilamentBadgeColor()),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('status')->label(__('admin.status'))
                    ->options(AppointmentStatus::options()),
            ])
            ->recordActions([
                EditAction::make(),
            ])
            ->toolbarActions([
                DeleteBulkAction::make()->authorizeIndividualRecords(),
            ]);
    }

    public static function getRelations(): array
    {
        return [
            //
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListAppointments::route('/'),
            'create' => Pages\CreateAppointment::route('/create'),
            'edit' => Pages\EditAppointment::route('/{record}/edit'),
        ];
    }
}
