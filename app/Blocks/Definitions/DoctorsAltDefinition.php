<?php

declare(strict_types=1);

namespace App\Blocks\Definitions;

use App\Blocks\AbstractBlockDefinition;
use App\Enums\BlockType;
use App\Filament\Forms\Components\BlockDoctorSelect;

final class DoctorsAltDefinition extends AbstractBlockDefinition
{
    public function type(): BlockType
    {
        return BlockType::DOCTORS_ALT;
    }

    public function label(): string
    {
        return 'Специалисты (альтернативный)';
    }

    public function view(): string
    {
        return 'components.block.doctors-alt-content';
    }

    public function formSchema(): array
    {
        return [
            BlockDoctorSelect::make('payload.excluded_doctors', 'cities')
                ->columnSpanFull()
                ->label('Исключить специалистов')
                ->helperText('Если поле пустое, блок покажет всех активных врачей выбранного города. В списке доступны врачи выбранных городов и врачи без привязки к городу.'),
        ];
    }
}
