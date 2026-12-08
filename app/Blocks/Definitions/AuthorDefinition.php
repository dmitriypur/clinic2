<?php

declare(strict_types=1);

namespace App\Blocks\Definitions;

use App\Blocks\AbstractBlockDefinition;
use App\Enums\BlockType;
use App\Models\Doctor;
use Filament\Forms;

final class AuthorDefinition extends AbstractBlockDefinition
{
    public function type(): BlockType
    {
        return BlockType::AUTHOR;
    }

    public function label(): string
    {
        return 'Автор статьи';
    }

    public function view(): string
    {
        return 'components.block.author';
    }

    public function formSchema(): array
    {
        return [
            Forms\Components\Select::make('payload.author')
                ->columnSpanFull()
                ->label('Специалист')
                ->options(fn () => Doctor::query()->pluck('surname', 'id')),
            Forms\Components\TextInput::make('payload.url')
                ->columnSpanFull()
                ->label('Ссылка'),
            Forms\Components\TextInput::make('payload.theme')
                ->columnSpanFull()
                ->label('Тема статьи'),
        ];
    }
}
