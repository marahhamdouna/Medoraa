<?php

namespace App\Filament\Resources\ClinicResource;

use App\Models\Doctor;
use Filament\Actions\CreateAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\Rules\Unique;

class PracticesRelationManager extends RelationManager
{
    protected static string $relationship = 'practices';

    public static function getTitle(Model $ownerRecord, string $pageClass): string
    {
        return __('admin.doctors');
    }

    public function form(Schema $form): Schema
    {
        return $form->components([
            Select::make('doctor_id')->label(__('admin.doctor'))->required()->searchable()
                ->options(fn () => Doctor::with('user:id,name')->get()->pluck('user.name', 'id'))
                ->unique(ignoreRecord: true, modifyRuleUsing: fn (Unique $rule) => $rule->where('clinic_id', $this->getOwnerRecord()->getKey()))
                ->disabledOn('edit'),
            TextInput::make('duration_minutes')->label(__('admin.duration'))->integer()->minValue(1)->maxValue(1440),
            TextInput::make('consultation_fee')->label(__('admin.fee'))->numeric()->minValue(0)->maxValue(999999999.999)
                ->step('0.001')->requiredWith('currency'),
            TextInput::make('currency')->label(__('admin.currency'))->placeholder('USD')
                ->regex('/^[A-Z]{3}$/')->requiredWith('consultation_fee'),
            Toggle::make('is_active')->label(__('admin.active'))->default(true),
        ]);
    }

    public function table(Table $table): Table
    {
        return $table->stackedOnMobile()->modelLabel(__('admin.doctor'))->columns([
            TextColumn::make('doctor.user.name')->label(__('admin.doctor')),
            TextColumn::make('duration_minutes')->label(__('admin.duration'))->placeholder('—'),
            TextColumn::make('consultation_fee')->label(__('admin.fee'))->placeholder('—')
                ->suffix(fn ($record) => ' '.$record->currency),
            IconColumn::make('is_active')->label(__('admin.active'))->boolean(),
        ])->headerActions([CreateAction::make()->label(__('admin.link_doctor'))])
            ->recordActions([EditAction::make()]);
    }
}
