<?php

namespace Tests\Feature\Blocks;

use App\Enums\BlockType;
use App\Models\Block;
use Illuminate\Support\Facades\Blade;
use Tests\TestCase;

class ImageWithNumberedListBlockTest extends TestCase
{
    public function test_it_renders_the_generated_block(): void
    {
        $block = new Block([
            'type' => BlockType::IMAGE_WITH_NUMBERED_LIST,
            'title' => 'Изображение с нумерованным списком',
            'payload' => [],
            'settings' => [],
        ]);

        $html = Blade::render(
            '<x-block :block="$block" breadcrumbs-title="" page-title="" page-description="" />',
            ['block' => $block],
        );

        $this->assertStringContainsString('image-with-numbered-list-block', $html);
        $this->assertStringContainsString($block->title, $html);
    }
}
