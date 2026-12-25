<?php

namespace App\Blocks\Definitions;

use App\Blocks\AbstractBlockDefinition;
use App\Enums\BlockType;
use App\Models\Block;
use Filament\Forms\Components\Placeholder;

final class NewYear2027Definition extends AbstractBlockDefinition
{
    public function type(): BlockType
    {
        return BlockType::NEW_YEAR_2027;
    }

    public function label(): string
    {
        return $this->type()->legacyLabel();
    }

    public function view(): string
    {
        return 'landings.2027.index';
    }

    public function formSchema(): array
    {
        return [
            Placeholder::make('landing_hint')->hiddenLabel()
                ->content('Используйте как единственный блок страницы 2027 для Кирова. Чтобы остановить выдачу кодов, снимите галочку «Опубликована» у страницы.'),
        ];
    }

    public function viewData(Block $block): array
    {
        return [
            'privacyUrl' => '/documents',
            'consentUrl' => '/personal-data-consent',
            'termsUrl' => '/promo-2027-terms',
        ];
    }
}
