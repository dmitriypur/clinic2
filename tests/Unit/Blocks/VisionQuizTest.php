<?php

namespace Tests\Unit\Blocks;

use App\Blocks\BlockRegistry;
use App\Enums\BlockType;
use App\Models\Block;
use Tests\TestCase;

class VisionQuizTest extends TestCase
{
    public function test_quiz_is_registered_and_renders_with_defaults_and_custom_copy(): void
    {
        $definition = app(BlockRegistry::class)->find(BlockType::VISION_QUIZ);
        $block = new Block(['type' => BlockType::VISION_QUIZ]);
        $data = $definition->viewData($block);
        $this->assertCount(5, $data['quiz']['questions']);
        $this->assertNotEmpty($definition->formSchema());
        $this->assertStringContainsString('<vision-quiz', view($definition->view(), $data + compact('block'))->render());
        $quiz = $data['quiz'];
        $quiz['questions'][0]['title'] = 'Возраст?';
        $block->payload = ['quiz' => $quiz];
        $this->assertSame('Возраст?', $definition->viewData($block)['quiz']['questions'][0]['title']);
    }
}
