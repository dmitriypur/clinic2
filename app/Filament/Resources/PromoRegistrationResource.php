<?php

namespace App\Filament\Resources;

use App\Filament\Resources\PromoRegistrationResource\Pages\ListPromoRegistrations;
use App\Models\PromoRegistration;
use BezhanSalleh\FilamentShield\Contracts\HasShieldPermissions;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Tables\Actions\Action;
use Filament\Tables\Actions\DeleteAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Gate;

class PromoRegistrationResource extends Resource implements HasShieldPermissions
{
    protected static ?string $model = PromoRegistration::class;

    protected static ?string $navigationIcon = 'heroicon-o-ticket';

    protected static ?string $modelLabel = 'промокод';

    protected static ?string $pluralModelLabel = 'Промокоды';

    public static function getPermissionPrefixes(): array
    {
        return ['view_any', 'update'];
    }

    public static function table(Table $table): Table
    {
        return $table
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
                TextColumn::make('created_at')->label('Выдан')->dateTime('d.m.Y H:i')->sortable(),
                TextColumn::make('used_at')->label('Использован')->dateTime('d.m.Y H:i')
                    ->placeholder('Не использован')->sortable(),
                TextColumn::make('consent_at')->label('Согласие')->dateTime('d.m.Y H:i')
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                SelectFilter::make('campaign')->label('Акция')
                    ->options(fn () => PromoRegistration::distinct()->orderBy('campaign')->pluck('campaign', 'campaign')),
                TernaryFilter::make('used_at')->label('Статус')->nullable()
                    ->placeholder('Все')->trueLabel('Использован')->falseLabel('Не использован'),
            ])
            ->actions([
                DeleteAction::make()
                    ->label('Удалить')
                    ->modalHeading(fn (PromoRegistration $record) => "Удалить промокод {$record->promo_code}?")
                    ->modalDescription('Запись и сохранённое согласие будут удалены без возможности восстановления.')
                    ->authorize(fn () => auth('staff')->user()?->hasRole('super_admin') === true),
                Action::make('redeem')->label('Погасить')->requiresConfirmation()
                    ->modalHeading(fn (PromoRegistration $record) => "Погасить промокод {$record->promo_code}?")
                    ->modalDescription('Отменить погашение будет нельзя.')
                    ->modalSubmitActionLabel('Погасить')
                    ->visible(fn (PromoRegistration $record) => ! $record->used_at && static::canEdit($record))
                    ->action(function (PromoRegistration $record) {
                        Gate::authorize('update', $record);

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
