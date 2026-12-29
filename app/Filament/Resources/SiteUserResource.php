<?php

namespace App\Filament\Resources;

use App\Filament\Resources\SiteUserResource\Pages\ListSiteUsers;
use App\Models\User;
use Filament\Resources\Resource;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class SiteUserResource extends Resource
{
    protected static ?string $model = User::class;

    protected static ?string $navigationIcon = 'heroicon-o-identification';

    protected static ?string $navigationGroup = 'Роли и пользователи';

    protected static ?string $modelLabel = 'Пользователь сайта';

    protected static ?string $pluralModelLabel = 'Пользователи сайта';

    public static function canViewAny(): bool
    {
        return auth('staff')->user()?->hasRole('super_admin') === true;
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function table(Table $table): Table
    {
        return $table->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('id')->label('ID')->sortable(),
                TextColumn::make('name')->label('ФИО')
                    ->getStateUsing(fn (User $record) => implode(' ', array_filter([
                        $record->last_name, $record->name, $record->middle_name,
                    ])))
                    ->placeholder('—')
                    ->searchable(['last_name', 'name', 'middle_name']),
                TextColumn::make('phone')->label('Телефон')
                    ->searchable(query: function (Builder $query, string $search): Builder {
                        $digits = preg_replace('/\D/', '', $search);
                        if (strlen($digits) === 11 && str_starts_with($digits, '8')) {
                            $digits = '7'.substr($digits, 1);
                        }

                        return $digits === '' ? $query->whereRaw('1 = 0') : $query->where('phone', 'like', "%{$digits}%");
                    }),
                TextColumn::make('created_at')->label('Дата создания')->dateTime('d.m.Y H:i')->sortable(),
            ]);
    }

    public static function getPages(): array
    {
        return ['index' => ListSiteUsers::route('/')];
    }
}
