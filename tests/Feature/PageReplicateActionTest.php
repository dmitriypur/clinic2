<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\BlockType;
use App\Enums\PageType;
use App\Filament\Resources\PageResource\Pages\ListPages;
use App\Models\City;
use App\Models\Page;
use App\Models\Staff;
use App\Models\Tag;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Livewire\Livewire;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

class PageReplicateActionTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Queue::fake();

        Filament::setCurrentPanel(Filament::getPanel('admin'));

        $staff = Staff::query()->create([
            'name' => 'Page replicator',
            'email' => 'page-replicator@example.test',
            'password' => 'password',
        ]);

        foreach (['view_any_page', 'replicate_page'] as $permission) {
            Permission::findOrCreate($permission, 'staff');
        }

        $staff->givePermissionTo('view_any_page', 'replicate_page');

        $this->actingAs($staff, 'staff');
    }

    public function test_page_is_replicated_as_draft_with_blocks_and_relations(): void
    {
        $city = City::query()->create([
            'name' => 'Киров',
            'slug' => 'kirov',
            'active' => true,
        ]);

        $tag = Tag::query()->create([
            'title' => 'Раздел',
            'handle' => 'test-section',
        ]);

        $page = Page::query()->create([
            'title' => 'О клинике',
            'handle' => 'about',
            'active' => true,
            'body_html' => '<p>Текст страницы</p>',
            'seo' => ['title' => 'SEO заголовок', 'description' => 'Описание', 'noindex' => false],
            'type' => PageType::Default,
        ]);

        $page->cities()->attach($city);
        $page->tags()->attach($tag);

        $block = $page->blocks()->create([
            'type' => BlockType::HTML,
            'title' => 'Текстовый блок',
            'body_html' => '<p>Содержимое блока</p>',
            'settings' => ['title_hidden' => true],
            'payload' => ['items' => ['a', 'b']],
        ]);

        $block->cities()->attach($city);

        Livewire::test(ListPages::class)
            ->callTableAction('replicate', $page, data: ['handle' => 'about-copy']);

        $copy = Page::query()->where('handle', 'about-copy')->first();

        $this->assertNotNull($copy);
        $this->assertNotSame($page->getKey(), $copy->getKey());
        $this->assertSame('О клинике (копия)', $copy->title);
        $this->assertFalse($copy->active);
        $this->assertSame($page->body_html, $copy->body_html);
        $this->assertEquals($page->seo, $copy->seo);
        $this->assertSame($page->type, $copy->type);

        $this->assertTrue($copy->cities()->whereKey($city->getKey())->exists());
        $this->assertTrue($copy->tags()->whereKey($tag->getKey())->exists());

        $this->assertSame(1, $copy->blocks()->count());
        $copiedBlock = $copy->blocks()->first();
        $this->assertNotSame($block->getKey(), $copiedBlock->getKey());
        $this->assertSame('Текстовый блок', $copiedBlock->title);
        $this->assertSame('<p>Содержимое блока</p>', $copiedBlock->body_html);
        $this->assertSame(['title_hidden' => true], $copiedBlock->settings);
        $this->assertSame(['items' => ['a', 'b']], $copiedBlock->payload);
        $this->assertTrue($copiedBlock->cities()->whereKey($city->getKey())->exists());
    }

    public function test_replicate_rejects_an_already_taken_handle(): void
    {
        Page::query()->create([
            'title' => 'Занятая страница',
            'handle' => 'taken',
            'active' => true,
        ]);

        $page = Page::query()->create([
            'title' => 'Исходная страница',
            'handle' => 'source',
            'active' => true,
        ]);

        Livewire::test(ListPages::class)
            ->callTableAction('replicate', $page, data: ['handle' => 'taken'])
            ->assertHasTableActionErrors(['handle']);

        $this->assertSame(2, Page::query()->count());
        $this->assertFalse(Page::query()->where('handle', 'source-copy')->exists());
    }
}
