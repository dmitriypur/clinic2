<?php

declare(strict_types=1);

namespace App\Blocks\Definitions;

use App\Blocks\AbstractBlockDefinition;
use App\Enums\BlockType;
use App\Models\Block;
use App\Models\Doctor;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Section;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Tabs;
use Filament\Forms\Components\Tabs\Tab;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Forms\Get;

final class VisionQuizDefinition extends AbstractBlockDefinition
{
    public function type(): BlockType
    {
        return BlockType::VISION_QUIZ;
    }

    public function label(): string
    {
        return $this->type()->legacyLabel();
    }

    public function view(): string
    {
        return 'components.block.vision-quiz';
    }

    private function defaults(): array
    {
        return json_decode(file_get_contents(resource_path('data/vision-quiz.json')), true, flags: JSON_THROW_ON_ERROR);
    }

    public function formSchema(): array
    {
        $defaults = $this->defaults();
        $questions = [];

        foreach ($defaults['questions'] as $i => $question) {
            $path = "payload.quiz.questions.$i";
            $questions[] = Section::make(fn (Get $get) => ($i + 1).'. '.($get("$path.title") ?: $question['title']))
                ->collapsed($i !== 0)
                ->schema([
                    TextInput::make("$path.title")->label('Вопрос')->live(onBlur: true)->default($question['title'])->required()->maxLength(255),
                    Repeater::make("$path.answers")
                        ->label($question['multiple'] ? 'Можно выбрать несколько ответов' : 'Выбор одного ответа')
                        ->default($question['answers'])->minItems(2)->required()
                        ->maxItems($question['multiple'] ? 10 : null)
                        ->addActionLabel('Добавить ответ')
                        ->schema([
                            TextInput::make('text')->label('Ответ')->required()->maxLength(255),
                            ...($question['multiple'] ? [
                                Toggle::make('exclusive')->label('Исключает другие ответы')->columnSpanFull(),
                            ] : []),
                        ]),
                ]);
        }

        return [
            Tabs::make('Квиз')->key('vision-quiz')->columnSpanFull()->tabs([
                Tab::make('Врач')->schema([
                    Select::make('payload.quiz_doctor')->label('Врач рядом с вопросами')
                        ->placeholder('Иллюстрация клиники')
                        ->options(fn () => Doctor::query()->publiclyVisible()->orderBy('surname')
                            ->get(['id', 'surname', 'name'])->pluck('full_name', 'id'))
                        ->searchable(),
                ]),
                Tab::make('Вопросы')->schema($questions),
            ]),
        ];
    }

    public function viewData(Block $block): array
    {
        $defaults = $this->defaults();
        $stored = $block->payload['quiz'] ?? [];
        $quiz = ['questions' => []];
        foreach ($defaults['questions'] as $i => $question) {
            $saved = $stored['questions'][$i] ?? $question;
            $quiz['questions'][] = [
                'title' => $saved['title'],
                'multiple' => $question['multiple'],
                'answers' => array_values(array_map(
                    fn (array $answer) => array_intersect_key($answer, ['text' => true, 'exclusive' => true]),
                    $saved['answers']
                )),
            ];
        }
        $doctorId = $block->payload['quiz_doctor'] ?? null;

        return [
            'quiz' => $quiz,
            'doctor' => $doctorId ? Doctor::query()->publiclyVisible()->with('media')->find($doctorId) : null,
        ];
    }
}
