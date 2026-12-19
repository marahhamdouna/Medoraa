<?php

namespace App\Filament\Resources;

use App\Filament\Resources\DoctorApplicationResource\Pages\ListDoctorApplications;
use App\Models\DoctorApplication;
use Filament\Actions\Action;
use Filament\Forms\Components\Radio;
use Filament\Forms\Components\Textarea;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Support\Enums\Width;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\ValidationException;

class DoctorApplicationResource extends Resource
{
    protected static ?string $model = DoctorApplication::class;

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-clipboard-document-check';

    protected static ?int $navigationSort = 3;

    public static function getModelLabel(): string
    {
        return __('admin.application');
    }

    public static function getPluralModelLabel(): string
    {
        return __('admin.applications');
    }

    public static function getNavigationBadge(): ?string
    {
        return DoctorApplication::where('status', 'pending')->count() ?: null;
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function canEdit(Model $record): bool
    {
        return false;
    }

    public static function canDelete(Model $record): bool
    {
        return false;
    }

    public static function table(Table $table): Table
    {
        return $table->stackedOnMobile()->defaultSort('id', 'desc')
            ->columns([
                TextColumn::make('name')->label(__('admin.doctor'))->searchable(),
                TextColumn::make('speciality')->label(__('admin.speciality'))
                    ->formatStateUsing(fn ($state) => static::specialityLabel($state)),
                TextColumn::make('status')->label(__('admin.status'))->badge()
                    ->formatStateUsing(fn ($state, DoctorApplication $record) => __('admin.'.($record->legacy ? 'legacy' : $state)))
                    ->color(fn ($state) => match ($state) {
                        'approved' => 'success', 'rejected' => 'danger', default => 'warning',
                    }),
                TextColumn::make('created_at')->label(__('admin.created_at'))->dateTime('d/m/Y H:i')->sortable(),
                TextColumn::make('reviewer.name')->label(__('admin.reviewer'))->placeholder('—'),
            ])
            ->filters([
                SelectFilter::make('status')->label(__('admin.status'))->options([
                    'pending' => __('admin.pending'), 'approved' => __('admin.approved'), 'rejected' => __('admin.rejected'),
                ]),
            ])
            ->recordActions([
                Action::make('review')
                    ->label(fn (DoctorApplication $record) => __('admin.'.($record->status === 'pending' ? 'review' : 'details')))
                    ->icon('heroicon-o-clipboard-document-check')
                    ->modalWidth(Width::TwoExtraLarge)
                    ->modalHeading(fn (DoctorApplication $record) => $record->name)
                    ->modalContent(fn (DoctorApplication $record) => view('admin.application', ['application' => $record, 'speciality' => static::specialityLabel($record->speciality)]))
                    ->modalSubmitAction(fn (Action $action, DoctorApplication $record) => $record->status === 'pending' ? $action : false)
                    ->modalSubmitActionLabel(__('admin.save_decision'))
                    ->schema(fn (DoctorApplication $record) => $record->status !== 'pending' ? [] : [
                        Radio::make('decision')->label(__('admin.decision'))->options([
                            'approved' => __('admin.approve'),
                            'rejected' => __('admin.reject'),
                        ])->inline()->live()->required(),
                        Textarea::make('reason')->label(__('admin.reason'))->required()->maxLength(1500)
                            ->visible(fn (Get $get) => $get('decision') === 'rejected'),
                    ])
                    ->action(function (DoctorApplication $record, array $data) {
                        try {
                            $record->decide(auth()->user(), $data['decision'] ?? '', $data['reason'] ?? null);
                        } catch (ValidationException $e) {
                            Notification::make()->danger()->title($e->getMessage())->send();

                            return;
                        }
                        Notification::make()->success()->title(__('admin.saved'))->send();
                    }),
            ]);
    }

    public static function getPages(): array
    {
        return ['index' => ListDoctorApplications::route('/')];
    }

    private static function specialityLabel(?string $value): string
    {
        $key = $value === 'orthopedic Surgeon' ? 'orthopedic' : $value;

        return UserResource::getDoctorSpecialityOptions()[$key] ?? $value ?? '—';
    }
}
