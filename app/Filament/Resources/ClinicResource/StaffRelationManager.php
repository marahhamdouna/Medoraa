<?php

namespace App\Filament\Resources\ClinicResource;

use App\Enums\Role;
use App\Models\User;
use Filament\Actions\CreateAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Toggle;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\Rules\Unique;

class StaffRelationManager extends RelationManager
{
    protected static string $relationship = 'memberships';

    public static function getTitle(Model $ownerRecord, string $pageClass): string
    {
        return __('admin.team');
    }

    public function form(Schema $form): Schema
    {
        return $form->components([
            Select::make('user_id')->label(__('admin.staff'))->searchable()->required()->disabledOn('edit')
                ->options(fn () => User::where('role', Role::STAFF)->orderBy('name')->get()->mapWithKeys(fn ($u) => [$u->id => $u->name.' · '.$u->email]))
                ->unique(ignoreRecord: true, modifyRuleUsing: fn (Unique $rule) => $rule->where('clinic_id', $this->getOwnerRecord()->getKey())),
            Select::make('role')->label(__('admin.role'))->required()->default('reception')
                ->options(['manager' => __('admin.manager'), 'reception' => __('admin.reception')]),
            Toggle::make('is_active')->label(__('admin.staff_active'))->default(true),
        ]);
    }

    public function table(Table $table): Table
    {
        return $table->stackedOnMobile()->modelLabel(__('admin.staff'))->columns([
            TextColumn::make('user.name')->label(__('admin.name'))->searchable(),
            TextColumn::make('user.email')->label(__('admin.email')),
            TextColumn::make('role')->label(__('admin.role'))->formatStateUsing(fn ($state) => __('admin.'.$state)),
            IconColumn::make('is_active')->label(__('admin.staff_active'))->boolean(),
        ])->headerActions([CreateAction::make()->label(__('admin.link_staff'))])->recordActions([EditAction::make()]);
    }
}
