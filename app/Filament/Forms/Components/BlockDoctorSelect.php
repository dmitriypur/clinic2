<?php

declare(strict_types=1);

namespace App\Filament\Forms\Components;

use App\Models\Doctor;
use Filament\Forms\Components\Select;
use Filament\Forms\Get;
use Illuminate\Database\Eloquent\Builder;

final class BlockDoctorSelect
{
    public static function make(string $name, string $cityField): Select
    {
        return Select::make($name)
            ->multiple()
            ->searchable()
            ->options(fn (Get $get): array => self::labels(self::optionsQuery($get($cityField))->limit(200)))
            ->getSearchResultsUsing(fn (string $search, Get $get): array => self::labels(
                self::optionsQuery($get($cityField), $search)->limit(50)
            ))
            ->getOptionLabelsUsing(fn (array $values): array => self::labels(Doctor::query()->whereIn('id', $values)));
    }

    private static function optionsQuery(?array $cityIds, ?string $search = null): Builder
    {
        $cityIds = collect($cityIds ?? [])->filter()->values();

        return Doctor::query()
            ->publiclyVisible()
            ->when($cityIds->isNotEmpty(), function (Builder $query) use ($cityIds) {
                $query->where(function (Builder $doctorQuery) use ($cityIds) {
                    $doctorQuery
                        ->whereHas('cities', fn (Builder $cityQuery) => $cityQuery->whereIn('cities.id', $cityIds))
                        ->orDoesntHave('cities');
                });
            })
            ->when(filled($search), fn (Builder $query) => $query->where(function (Builder $doctorQuery) use ($search) {
                $doctorQuery
                    ->where('surname', 'like', "%{$search}%")
                    ->orWhere('name', 'like', "%{$search}%")
                    ->orWhereRaw("CONCAT(surname, ' ', name) LIKE ?", ["%{$search}%"]);
            }));
    }

    private static function labels(Builder $query): array
    {
        return $query->orderBy('surname')
            ->orderBy('name')
            ->get()
            ->mapWithKeys(fn (Doctor $doctor) => [$doctor->id => trim($doctor->surname.' '.$doctor->name)])
            ->all();
    }
}
