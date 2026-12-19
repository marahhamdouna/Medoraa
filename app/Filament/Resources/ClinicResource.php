<?php

namespace App\Filament\Resources;

use App\Filament\Resources\ClinicResource\Pages;
use App\Filament\Resources\ClinicResource\PracticesRelationManager;
use App\Models\Clinic;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class ClinicResource extends Resource
{
    protected static ?string $model = Clinic::class;

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-building-office-2';

    protected static ?int $navigationSort = 2;

    protected static ?string $recordTitleAttribute = 'name';

    protected static bool $isGloballySearchable = false;

    public static function getModelLabel(): string
    {
        return __('admin.branch');
    }

    public static function getPluralModelLabel(): string
    {
        return __('admin.clinics');
    }

    public static function form(Schema $form): Schema
    {
        return $form->components([
            Select::make('organization_id')->label(__('admin.organization'))
                ->relationship('organization', 'name')->searchable()->preload()->required()
                ->disabledOn('edit')
                ->createOptionForm([
                    TextInput::make('name')->label(__('admin.organization'))->required()->maxLength(255),
                ]),
            TextInput::make('name')->label(__('admin.clinic'))->required()->maxLength(255),
            TextInput::make('city')->label(__('admin.city'))->maxLength(255),
            TextInput::make('address')->label(__('admin.address'))->maxLength(255),
            TextInput::make('phone')->label(__('admin.phone'))->tel()->maxLength(32),
            Toggle::make('is_active')->label(__('admin.active'))->default(true),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table->stackedOnMobile()->columns([
            TextColumn::make('name')->label(__('admin.clinic'))->searchable()->sortable(),
            TextColumn::make('organization.name')->label(__('admin.organization'))->searchable(),
            TextColumn::make('city')->label(__('admin.city'))->searchable(),
            TextColumn::make('doctors_count')->counts('doctors')->label(__('admin.doctors')),
            IconColumn::make('is_active')->boolean()->label(__('admin.active')),
        ])->recordActions([EditAction::make()]);
    }

    public static function getRelations(): array
    {
        return [PracticesRelationManager::class, ClinicResource\StaffRelationManager::class];
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListClinics::route('/'),
            'create' => Pages\CreateClinic::route('/create'),
            'edit' => Pages\EditClinic::route('/{record}/edit'),
        ];
    }
}
