<?php

namespace Tests\Feature\Blocks;

use App\Enums\BlockType;
use App\Models\Block;
use Illuminate\Support\HtmlString;
use Mockery;
use Tests\TestCase;

class ApparatusImagePreparationTest extends TestCase
{
    public function test_apparatus_blocks_preserve_image_preparation(): void
    {
        foreach ([
            [BlockType::APPARATUS_TREATMENT, 'sections', 'apparatus_treatment_sections'],
            [BlockType::APPARATUS_METHODS, 'items', 'apparatus_methods_items'],
        ] as [$type, $payloadKey, $attribute]) {
            $image = new HtmlString('<img src="/example.jpg">');
            $block = Mockery::mock(Block::class)->makePartial();
            $block->fill([
                'type' => $type,
                'title' => 'Заголовок блока',
                'payload' => [$payloadKey => [
                    ['title' => 'Карточка', 'media_collection' => 'first'],
                    ['media_collection' => 'second'],
                    ['title' => 'Без изображения'],
                ]],
            ]);
            $block->shouldReceive('getResponsiveImage')->once()->with('first', 'Карточка', 'apparatus')->andReturn($image);
            $block->shouldReceive('getResponsiveImage')->once()->with('second', 'Заголовок блока', 'apparatus')->andReturn(null);

            $items = $block->$attribute;
            $this->assertSame($image, $items[0]['responsive_image']);
            $this->assertSame('<img src="/example.jpg">', $items[0]['image_html']);
            $this->assertNull($items[1]['responsive_image']);
            $this->assertNull($items[1]['image_html']);
            $this->assertNull($items[2]['responsive_image']);
            $this->assertNull($items[2]['image_html']);
            $this->assertSame('Без изображения', $items[2]['title']);
        }
    }
}
