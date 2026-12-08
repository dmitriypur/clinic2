<?php

declare(strict_types=1);

namespace App\Blocks\Definitions;

use App\Blocks\AbstractBlockDefinition;
use App\Enums\BlockType;
use App\Filament\Forms\Components\ReplaceableCuratorPicker;
use App\Models\Doctor;
use Filament\Forms;

final class ExpertOpinionDefinition extends AbstractBlockDefinition
{
    public function type(): BlockType
    {
        return BlockType::EXPERT_OPINION;
    }

    public function label(): string
    {
        return 'Мнение эксперта';
    }

    public function view(): string
    {
        return 'components.block.expert-opinion';
    }

    public function formSchema(): array
    {
        return [
            Forms\Components\Select::make('payload.author')
                ->columnSpanFull()
                ->label('Специалист')
                ->options(fn () => Doctor::query()->pluck('surname', 'id')),
            Forms\Components\RichEditor::make('body_html')
                ->label('Текст')
                ->columnSpanFull(),
            Forms\Components\Section::make([
                Forms\Components\TextInput::make('payload.fio_expert')
                    ->label('Фио эксперта'),
                Forms\Components\TextInput::make('payload.position_expert')
                    ->label('Должность эксперта'),
            ])->columns(2),
            ReplaceableCuratorPicker::make('payload.curator_image_id')
                ->label('Изображение')
                ->buttonLabel('Выбрать или заменить фото')
                ->listDisplay()
                ->directory('expert-opinions')
                ->acceptedFileTypes(['image/jpeg', 'image/png', 'image/webp'])
                ->required(),
        ];
    }
}
