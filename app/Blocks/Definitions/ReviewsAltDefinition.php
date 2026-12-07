<?php

declare(strict_types=1);

namespace App\Blocks\Definitions;

use App\Blocks\AbstractBlockDefinition;
use App\Enums\BlockType;
use App\Models\Review;
use Filament\Forms;

final class ReviewsAltDefinition extends AbstractBlockDefinition
{
    public function type(): BlockType
    {
        return BlockType::REVIEWS_ALT;
    }

    public function label(): string
    {
        return 'Отзывы (альтернативный)';
    }

    public function view(): string
    {
        return 'components.block.reviews-alt';
    }

    public function formSchema(): array
    {
        return [
            Forms\Components\Select::make('payload.reviews')
                ->multiple()
                ->columnSpanFull()
                ->options(fn () => Review::query()->pluck('name', 'id'))
                ->label('Отзывы'),
        ];
    }
}
