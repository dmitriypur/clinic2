<?php

namespace App\Filament\Resources;

use App\Filament\Resources\PromoRegistrationResource\Pages\ListPromoRegistrations;
use App\Models\PromoRegistration;
use App\Services\PromoRegistrationService;
use BezhanSalleh\FilamentShield\Contracts\HasShieldPermissions;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Form;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Support\Exceptions\Halt;
use Filament\Tables\Actions\Action;
use Filament\Tables\Actions\CreateAction;
use Filament\Tables\Actions\DeleteAction;
use Filament\Tables\Actions\EditAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\Gate;

class PromoRegistrationResource extends Resource implements HasShieldPermissions
{
    protected static ?string $model = PromoRegistration::class;

    protected static ?string $navigationIcon = 'heroicon-o-ticket';

    protected static ?string $modelLabel = 'промокод';

    protected static ?string $pluralModelLabel = 'Промокоды';

    public static function getPermissionPrefixes(): array
    {
        return ['view_any', 'create', 'update', 'redeem'];
    }

    private static function campaigns(): array
    {
        return [PromoRegistration::NEW_YEAR_2027 => 'Новый год 2027']
            + PromoRegistration::distinct()->orderBy('campaign')->pluck('campaign', 'campaign')->all();
    }

    public static function form(Form $form): Form
    {
        return $form->columns(1)->schema([
            Select::make('campaign')->label('Акция')->required()
                ->options(fn () => self::campaigns())->default(PromoRegistration::NEW_YEAR_2027),
            TextInput::make('phone')->label('Телефон')->tel()->required()
                ->placeholder('+7 (999) 123-45-67')
                ->mutateStateForValidationUsing(fn ($state) => PromoRegistrationService::normalizePhone($state))
                ->validationMessages(['required' => 'Введите корректный номер телефона.'])
                ->dehydrateStateUsing(fn ($state) => PromoRegistrationService::normalizePhone($state)),
        ]);
    }

    private static function stopWithWarning(string $message): never
    {
        Notification::make()->title($message)->warning()->send();
        throw new Halt();
    }

    public static function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('promo_code')
            ->headerActions([
                CreateAction::make()->label('Создать промокод')->createAnother(false)
                    ->using(function (array $data, PromoRegistrationService $service): PromoRegistration {
                        Gate::authorize('create', PromoRegistration::class);
                        $record = $service->register($data['campaign'], $data['phone'], auth('staff')->user());

                        if (! $record->wasRecentlyCreated) {
                            self::stopWithWarning($record->used_at
                                ? 'Промокод для этого телефона уже использован.'
                                : "Для этого телефона уже выдан промокод {$record->promo_code}.");
                        }

                        return $record;
                    })
                    ->successNotificationTitle(fn (PromoRegistration $record) => "Создан промокод {$record->promo_code}"),
            ])
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('campaign')->label('Акция')->sortable(),
                TextColumn::make('phone')->label('Телефон')->sortable()
                    ->searchable(query: function (Builder $query, string $search): Builder {
                        $digits = preg_replace('/\D/', '', $search);
                        $digits = preg_replace('/^8(?=\d{10}$)/', '7', $digits);

                        return $digits === '' ? $query->whereRaw('1 = 0') : $query->where('phone', 'like', "%{$digits}%");
                    }),
                TextColumn::make('promo_code')->label('Промокод')->searchable()->sortable(),
                TextColumn::make('creator.name')->label('Выдал')->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('created_at')->label('Выдан')->dateTime('d.m.Y H:i')->sortable(),
                TextColumn::make('used_at')->label('Использован')->dateTime('d.m.Y H:i')
                    ->placeholder('Не использован')->sortable(),
                TextColumn::make('consent_at')->label('Согласие')->dateTime('d.m.Y H:i')
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                SelectFilter::make('campaign')->label('Акция')
                    ->options(fn () => self::campaigns()),
                TernaryFilter::make('used_at')->label('Статус')->nullable()
                    ->placeholder('Все')->trueLabel('Использован')->falseLabel('Не использован'),
            ])
            ->actions([
                EditAction::make()->label('Изменить')
                    ->modalHeading(fn (PromoRegistration $record) => "Изменить данные промокода {$record->promo_code}")
                    ->modalDescription('При смене телефона или акции прежнее согласие не переносится.')
                    ->using(function (PromoRegistration $record, array $data, PromoRegistrationService $service) {
                        Gate::authorize('update', $record);

                        try {
                            if (! $service->updateDetails($record, $data['campaign'], $data['phone'])) {
                                self::stopWithWarning('Промокод уже погашен или удалён.');
                            }
                        } catch (UniqueConstraintViolationException) {
                            self::stopWithWarning('Для этого телефона уже есть промокод в выбранной акции.');
                        }
                    }),
                DeleteAction::make()
                    ->label('Удалить')
                    ->modalHeading(fn (PromoRegistration $record) => "Удалить промокод {$record->promo_code}?")
                    ->modalDescription('Запись и сохранённое согласие будут удалены без возможности восстановления.')
                    ->authorize(fn () => auth('staff')->user()?->hasRole('super_admin') === true),
                Action::make('redeem')->label('Погасить')->requiresConfirmation()
                    ->modalHeading(fn (PromoRegistration $record) => "Погасить промокод {$record->promo_code}?")
                    ->modalDescription('Отменить погашение будет нельзя.')
                    ->modalSubmitActionLabel('Погасить')
                    ->visible(fn (PromoRegistration $record) => ! $record->used_at && Gate::allows('redeem', $record))
                    ->action(function (PromoRegistration $record) {
                        Gate::authorize('redeem', $record);

                        if ($record->redeem()) {
                            Notification::make()->title('Промокод погашен')->success()->send();
                        } else {
                            Notification::make()->title('Промокод уже использован')->warning()->send();
                        }
                    }),
            ]);
    }

    public static function getPages(): array
    {
        return ['index' => ListPromoRegistrations::route('/')];
    }
}
