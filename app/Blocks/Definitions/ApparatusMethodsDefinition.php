<?php

declare(strict_types=1);

namespace App\Blocks\Definitions;

use App\Blocks\AbstractBlockDefinition;
use App\Enums\BlockType;
use App\Filament\Forms\Components\ApparatusCardFields;
use Filament\Forms;

final class ApparatusMethodsDefinition extends AbstractBlockDefinition
{
    public function type(): BlockType
    {
        return BlockType::APPARATUS_METHODS;
    }

    public function label(): string
    {
        return 'Блок "Методики аппаратного лечения"';
    }

    public function view(): string
    {
        return 'components.block.apparatus-methods';
    }

    public function formSchema(): array
    {
        return [
            Forms\Components\RichEditor::make('body_html')
                ->label('Текст')
                ->columnSpanFull(),
            Forms\Components\TextInput::make('payload.btn_text')
                ->columnSpanFull()
                ->label('Текст кнопки'),
            Forms\Components\Section::make([
                Forms\Components\Repeater::make('payload.items')
                    ->key('apparatus-methods-items')
                    ->label('Методики')
                    ->schema(ApparatusCardFields::schema('Контент'))
                    ->minItems(1)
                    ->required(),
            ]),
        ];
    }
}
