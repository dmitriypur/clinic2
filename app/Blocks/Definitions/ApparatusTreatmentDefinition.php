<?php

declare(strict_types=1);

namespace App\Blocks\Definitions;

use App\Blocks\AbstractBlockDefinition;
use App\Enums\BlockType;
use App\Filament\Forms\Components\ApparatusCardFields;
use Filament\Forms;

final class ApparatusTreatmentDefinition extends AbstractBlockDefinition
{
    public function type(): BlockType
    {
        return BlockType::APPARATUS_TREATMENT;
    }

    public function label(): string
    {
        return 'Блок "Аппаратное лечение зрения"';
    }

    public function view(): string
    {
        return 'components.block.apparatus-treatment';
    }

    public function formSchema(): array
    {
        return [
            Forms\Components\Section::make([
                Forms\Components\Repeater::make('payload.sections')
                    ->key('apparatus-treatment-sections')
                    ->label('Секции')
                    ->reorderable(false)
                    ->addable(false)
                    ->deletable(false)
                    ->defaultItems(2)
                    ->minItems(2)
                    ->maxItems(2)
                    ->helperText('Первая секция показывается сверху, вторая — ниже.')
                    ->schema(ApparatusCardFields::schema('Текст', [
                        Forms\Components\TextInput::make('link')
                            ->label('Ссылка')
                            ->columnSpanFull()
                            ->url(),
                    ])),
            ]),
        ];
    }
}
