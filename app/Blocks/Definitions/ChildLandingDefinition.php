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

        $doctors = [
            ['Вершинина Н.С.', '24 года', 0], ['Левочкина Е.В.', '22 года', 0],
            ['Растопчина А.А.', '16 лет', 0], ['Комиссарова О.Ю.', '14 лет', 0],
            ['Рубанова Д.Р.', '12 лет', 0], ['Видлацкая А.Д.', '6 лет', 3],
            ['Казакова А.С.', '7 лет', 3], ['Жердева Е.А.', '2 года', 7],
        ];
        $surnames = array_map(fn ($doctor) => explode(' ', $doctor[0])[0], $doctors);
        $doctorsByName = Doctor::query()->publiclyVisible()->whereIn('surname', $surnames)
            ->get(['id', 'uuid', 'surname', 'name'])
            ->mapWithKeys(function (Doctor $doctor) {
                $names = preg_split('/\s+/u', trim($doctor->name));
                $initials = implode('', array_map(fn ($name) => mb_substr($name, 0, 1).'.', $names));

                return [trim($doctor->surname).' '.$initials => $doctor];
            });

        $quiz = new Block();
        $quiz->type = BlockType::VISION_QUIZ;
        $quiz->payload = ['quiz_doctor' => $doctorsByName->get('Видлацкая А.Д.')?->id];
        $quiz->title = 'Ответьте на вопросы — подберём дальнейший план лечения и диагностики';

        return [
            'sections' => $sections,
            'bookingSteps' => $this->bookingSteps(),
            'faq' => $sections->get('FAQ'),
            'doctors' => $doctors,
            'doctorIds' => $doctorsByName->map(fn (Doctor $doctor) => $doctor->uuid),
            'hero' => $sections->get('BANNER_APPOINTMENT'),
            'quizBlock' => $quiz,
            'quizData' => app(VisionQuizDefinition::class)->viewData($quiz),
        ];
    }
}
