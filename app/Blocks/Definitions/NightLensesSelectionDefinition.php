<?php

declare(strict_types=1);

namespace App\Blocks\Definitions;

use App\Blocks\AbstractBlockDefinition;
use App\Enums\BlockType;
use Filament\Forms;

final class NightLensesSelectionDefinition extends AbstractBlockDefinition
{
    public function type(): BlockType
    {
        return BlockType::NIGHT_LENSES_SELECTION;
    }

    public function label(): string
    {
        return 'Блок "Подбор ночных линз"';
    }

    public function view(): string
    {
        return 'components.night-lenses.selection';
    }

    public function formSchema(): array
    {
        return [
            Forms\Components\Toggle::make('payload.add_fox')
                ->key('night-lenses-fox')
                ->label('Добавить лисенка')
                ->default(true),
            Forms\Components\Repeater::make('payload.order')
                ->key('night-lenses-order')
                ->schema([
                    Forms\Components\TextInput::make('title')
                        ->label('Заголовок')
                        ->required(),
                    Forms\Components\RichEditor::make('text')
                        ->label('Текст')
                        ->required(),
                ])
                ->label('Карточка')
                ->columnSpanFull(),
            Forms\Components\TextInput::make('payload.count_column')
                ->label('Кол-во колонок'),
            Forms\Components\Toggle::make('payload.is_slider')
                ->key('night-lenses-slider')
                ->label('Слайдер')
                ->default(0),
        ];
    }
}
