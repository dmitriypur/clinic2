<?php

declare(strict_types=1);

namespace App\Blocks\Definitions;

use App\Blocks\AbstractBlockDefinition;
use App\Enums\BlockType;
use App\Models\Block;
use App\Models\Doctor;
use App\Models\Page;

final class ChildLandingDefinition extends AbstractBlockDefinition
{
    public function type(): BlockType
    {
        return BlockType::CHILD_LANDING;
    }

    public function label(): string
    {
        return $this->type()->legacyLabel();
    }

    public function view(): string
    {
        return 'components.block.child-landing';
    }

    public function formSchema(): array
    {
        return [];
    }

    public function bookingSteps(): Block
    {
        $steps = new Block();
        $steps->type = BlockType::HOW_TO_ORDER;
        $steps->title = 'Как записаться и что взять с собой';
        $steps->payload = ['order' => [
            ['title' => 'Выберите способ записи', 'text' => 'Форма на сайте 24/7, Telegram-бот «Зрение» 24/7 или телефон с 9:00 до 20:00.'],
            ['title' => 'Выберите врача и время', 'text' => 'Смотрите, с какого возраста принимает врач.'],
            ['title' => 'Возьмите документы', 'text' => 'Свидетельство о рождении (с 14 лет паспорт), паспорт родителя, очки и прошлые заключения, солнцезащитные очки.'],
            ['title' => 'Подтвердите визит', 'text' => 'Накануне вам перезвонят или напишут в Telegram.'],
        ]];

        return $steps;
    }

    public function landingServices(Block $catalog): ?Block
    {
        $handles = [
            'myopia', 'podbor-nochnyh-linz-rebenku', 'ochki-s-linzami-stellest',
            'podbor-linz-dlja-detej', 'lecenie-kosoglaziia', 'lechenie-ambliopii-u-detei',
            'vizualnaja-terapija-dlja-glaz', 'apparatnoe-lechenie-zrenija-u-detej',
        ];
        $cards = collect($catalog->payload['services'] ?? [])->keyBy('services');
        $selected = collect($handles)->map(fn ($handle) => $cards->get($handle))->filter()->values();
        if ($selected->isEmpty()) {
            return null;
        }

        $block = clone $catalog;
        $block->payload = ['services' => $selected->all()];
        $block->settings = ['title_hidden' => true];

        return $block;
    }

    public function viewData(Block $block): array
    {
        $types = [BlockType::BANNER_APPOINTMENT, BlockType::REVIEWS_ALT, BlockType::FAQ];
        $source = Page::query()->where('active', true)
            ->where('handle', 'priem-vraca-oftalmologa')
            ->first();
        $sections = collect();
        if ($source) {
            foreach ($source->blocks()->whereIn('type', array_column($types, 'value'))->with('media')->get() as $part) {
                $part->setRelation('page', $source);
                $sections->put($part->type->name, $part->withResolvedCitySeoVariables());
            }
        }

        if ($reviews = $sections->get('REVIEWS_ALT')) {
            $reviews->title = 'Что говорят родители';
        }

        $doctorNames = collect([
            'Вершинина Н.С.', 'Левочкина Е.В.', 'Растопчина А.А.', 'Комиссарова О.Ю.',
            'Рубанова Д.Р.', 'Видлацкая А.Д.', 'Казакова А.С.', 'Жердева Е.А.',
        ]);
        $surnames = $doctorNames->map(fn (string $name) => explode(' ', $name)[0]);
        $doctorsByName = Doctor::query()->publiclyVisible()->whereIn('surname', $surnames)
            ->with('media')->get()
            ->mapWithKeys(function (Doctor $doctor) {
                $names = preg_split('/\s+/u', trim($doctor->name));
                $initials = implode('', array_map(fn ($name) => mb_substr($name, 0, 1).'.', $names));

                return [trim($doctor->surname).' '.$initials => $doctor];
            });

        $catalog = Block::query()->where('type', BlockType::SERVICES_BLOCK)
            ->whereHas('page', fn ($query) => $query->where('handle', 'services')->where('active', true))
            ->with('media')->first();

        $quiz = new Block();
        $quiz->type = BlockType::VISION_QUIZ;
        $quiz->payload = ['quiz_doctor' => $doctorsByName->get('Видлацкая А.Д.')?->id];
        $quiz->title = 'Ответьте на вопросы — подберём дальнейший план лечения и диагностики';

        return [
            'sections' => $sections,
            'landingServices' => $catalog ? $this->landingServices($catalog) : null,
            'bookingSteps' => $this->bookingSteps(),
            'faq' => $sections->get('FAQ'),
            'doctors' => $doctorNames->map(fn (string $name) => $doctorsByName->get($name))->filter()->values(),
            'hero' => $sections->get('BANNER_APPOINTMENT'),
            'quizBlock' => $quiz,
            'quizData' => app(VisionQuizDefinition::class)->viewData($quiz),
        ];
    }
}
