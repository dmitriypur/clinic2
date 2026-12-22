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

    public function test_landing_headings_use_independent_text_query_parameters(): void
    {
        $default = 'Приём детского офтальмолога в Москве';
        foreach ([
            ['', $default, null],
            ['h1=&h2=%20', $default, null],
            ['h1=Курсы%20сварщика&h2=в%20Москве', 'Курсы сварщика', 'в Москве'],
            ['h2=Подзаголовок', $default, 'Подзаголовок'],
            ['h1=0', '0', null],
            ['h1[]=x&h2[]=y', $default, null],
            ['h1=<b>Текст</b>&h2={{7*7}}', '<b>Текст</b>', '{{7*7}}'],
        ] as [$query, $title, $subtitle]) {
            parse_str($query, $params);
            request()->query->replace($params);
            $html = (string) $this->view('components.block.child-landing-headings');
            $this->assertStringContainsString('>'.e($title).'</h1>', $html);
            if ($subtitle === null) {
                $this->assertStringNotContainsString('<h2', $html);
            } else {
                $this->assertStringContainsString('>'.e($subtitle).'</h2>', $html);
            }
        }
    }
}
