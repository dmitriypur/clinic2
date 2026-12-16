<?php

namespace Tests\Feature\Blocks;

use App\Blocks\BlockRegistry;
use App\Enums\BlockType;
use App\Models\Block;
use App\Models\City;
use App\Services\CityService;
use App\View\Components\Block as BlockComponent;
use Tests\TestCase;

class ChildLandingTest extends TestCase
{
    public function test_landing_is_available_as_one_block(): void
    {
        $definition = app(BlockRegistry::class)->find(BlockType::CHILD_LANDING);
        $this->assertSame('components.block.child-landing', $definition->view());
        $this->assertTrue(view()->exists($definition->view()));
        $this->assertSame([], $definition->formSchema());
    }

    public function test_landing_only_renders_in_moscow(): void
    {
        $block = new Block();
        $block->type = BlockType::CHILD_LANDING;
        $component = new BlockComponent($block, '', '', '');
        $city = new City();
        $city->slug = 'kirov';
        app(CityService::class)->setCurrentCity($city);
        $this->assertFalse($component->shouldRender());

        $city->slug = 'moskva';
        $this->assertTrue($component->shouldRender());
    }

    public function test_landing_renders_its_own_four_booking_steps(): void
    {
        $registry = app(BlockRegistry::class);
        $block = $registry->find(BlockType::CHILD_LANDING)->bookingSteps();
        $this->assertSame(BlockType::HOW_TO_ORDER, $block->type);
        $view = $this->view($registry->find($block->type)->view(), compact('block'));
        $view->assertSeeInOrder(['Как записаться и что взять с собой', 'Выберите способ записи',
            'Telegram-бот «Зрение» 24/7', 'Выберите врача и время', 'Возьмите документы',
            'Подтвердите визит', 'Записаться на приём']);
        $this->assertSame(4, substr_count((string) $view, 'class="order-list"'));
    }

    public function test_landing_section_has_no_vertical_padding(): void
    {
        $block = new Block();
        $block->type = BlockType::CHILD_LANDING;
        $component = new BlockComponent($block, '', '', '');
        $this->assertDoesNotMatchRegularExpression('/p[tyb]-/', $component->className());
    }

    public function test_landing_selects_services_in_order_without_changing_the_catalog(): void
    {
        $catalog = new Block();
        $catalog->payload = ['services' => [
            ['services' => 'podbor-linz-dlja-detej', 'media_collection' => 'lenses'],
            ['services' => 'other'],
            ['services' => 'myopia', 'media_collection' => 'eyes'],
        ]];
        $definition = app(BlockRegistry::class)->find(BlockType::CHILD_LANDING);
        $selected = $definition->landingServices($catalog);
        $this->assertSame(['eyes', 'lenses'], array_column($selected->payload['services'], 'media_collection'));
        $this->assertCount(3, $catalog->payload['services']);
    }
}
