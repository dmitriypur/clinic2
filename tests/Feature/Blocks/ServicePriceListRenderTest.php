<?php

namespace Tests\Feature\Blocks;

use App\Blocks\BlockRegistry;
use App\Enums\BlockType;
use App\Models\Block;
use App\Models\City;
use App\Models\Service;
use App\Models\ServicePrice;
use App\Services\CityService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\TestCase;

class ServicePriceListRenderTest extends TestCase
{
    use RefreshDatabase;

    public function test_price_list_loads_prices_once_per_render_and_preserves_city_prices(): void
    {
        $moscow = City::query()->create(['name' => 'Москва', 'slug' => 'moskva', 'is_default' => true, 'active' => true]);
        $kirov = City::query()->create(['name' => 'Киров', 'slug' => 'kirov', 'active' => true]);
        $service = $this->createService('Консультации');
        $item = $this->createService('Первичный приём (дополнение)', $service);
        $this->createService('Услуга без цены', $service);

        ServicePrice::query()->create([
            'service_id' => $item->id, 'city_id' => null, 'price' => 900, 'price_from' => false,
        ]);
        ServicePrice::query()->create([
            'service_id' => $item->id, 'city_id' => $moscow->id, 'price' => 1200, 'old_price' => 1500, 'price_from' => true,
        ]);
        $block = new Block([
            'type' => BlockType::PRICE_LIST,
            'title' => 'Прайс-лист',
            'payload' => ['service' => $service->uuid],
        ]);

        foreach ([[$moscow, '1 200', true], [$kirov, '900', false]] as [$city, $amount, $hasOldPrice]) {
            app(CityService::class)->setCurrentCity($city);
            DB::enableQueryLog();
            DB::flushQueryLog();
            try {
                $html = $this->renderPriceList($block);
                $queries = DB::getQueryLog();
            } finally {
                DB::disableQueryLog();
                DB::flushQueryLog();
            }

            $this->assertStringContainsString('Первичный приём', $html);
            $this->assertStringContainsString('(дополнение)', $html);
            $this->assertStringContainsString($amount.' ₽', $html);
            $this->assertStringContainsString('"name":"Service page title"', $html);
            $this->assertStringContainsString('"description":"Service page description"', $html);
            $this->assertStringContainsString('"price":"'.$amount.'"', $html);
            $this->assertStringNotContainsString('Услуга без цены', $html);
            $this->assertSame($hasOldPrice, str_contains($html, '1 500 ₽'));
            $this->assertSame($hasOldPrice, str_contains($html, 'от&nbsp;'));
            $priceQueries = array_filter($queries, fn (array $query): bool => str_contains($query['query'], '"service_prices"'));
            $this->assertCount(1, $priceQueries);
        }
    }

    public function test_empty_price_list_renders_without_price_rows_or_offers(): void
    {
        $service = $this->createService('Услуга без цены');
        foreach ([['service' => $service->uuid], []] as $payload) {
            $html = $this->renderPriceList(new Block([
                'type' => BlockType::PRICE_LIST,
                'title' => 'Прайс-лист',
                'payload' => $payload,
            ]));
            $this->assertStringContainsString('Прайс-лист', $html);
            $this->assertStringContainsString('"offers":[]', $html);
            $this->assertStringNotContainsString('₽', $html);
        }
    }

    public function test_full_price_list_renders_the_catalog_for_the_current_city(): void
    {
        $this->assertTrue(app(BlockRegistry::class)->has(BlockType::FULL_PRICE_LIST));

        $moscow = City::query()->create(['name' => 'Москва', 'slug' => 'moskva', 'is_default' => true, 'active' => true]);
        $kirov = City::query()->create(['name' => 'Киров', 'slug' => 'kirov', 'active' => true]);
        $service = $this->createService('Консультации');
        $item = $this->createService('Первичный приём', $service);
        ServicePrice::query()->create(['service_id' => $item->id, 'city_id' => $moscow->id, 'price' => 1200]);
        ServicePrice::query()->create(['service_id' => $item->id, 'city_id' => null, 'price' => 900]);
        $block = new Block(['type' => BlockType::FULL_PRICE_LIST, 'title' => 'Прайс-лист на все услуги']);

        foreach ([[$moscow, '1 200', '900'], [$kirov, '900', '1 200']] as [$city, $amount, $otherAmount]) {
            app(CityService::class)->setCurrentCity($city);
            $html = Str::squish($this->renderPriceList($block));

            $this->assertStringContainsString('Консультации', $html);
            $this->assertStringContainsString('Первичный приём', $html);
            $this->assertStringContainsString($amount.' руб.', $html);
            $this->assertStringNotContainsString($otherAmount.' руб.', $html);
        }
    }

    private function renderPriceList(Block $block): string
    {
        return Blade::render(
            '<x-block :block="$block" breadcrumbs-title="" page-title="Service page title" page-description="Service page description" /> @stack("scripts")',
            ['block' => $block],
        );
    }

    private function createService(string $title, ?Service $parent = null): Service
    {
        return Service::query()->create([
            'title' => $title,
            'uuid' => Str::uuid()->toString(),
            'parent_id' => $parent?->id,
            'is_active' => true,
        ]);
    }
}
