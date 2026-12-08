<?php

declare(strict_types=1);

namespace App\Blocks\Definitions;

use App\Blocks\AbstractBlockDefinition;
use App\Enums\BlockType;

final class ArticleNavigationDefinition extends AbstractBlockDefinition
{
    public function type(): BlockType
    {
        return BlockType::ARTICLE_NAVIGATION;
    }

    public function label(): string
    {
        return 'Навигация по статьям';
    }

    public function view(): string
    {
        return 'components.block.article-navigation-content';
    }

    public function formSchema(): array
    {
        return [];
    }
}
