<?php

namespace App\Filament\Actions\Tables;

use App\Models\Page;
use Filament\Forms\Components\TextInput;
use Filament\Tables\Actions\ReplicateAction;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class ReplicatePageAction extends ReplicateAction
{
    protected function setUp(): void
    {
        parent::setUp();

        $this
            ->label('Копировать')
            ->icon('heroicon-o-document-duplicate')
            ->excludeAttributes(['handle'])
            ->mutateRecordDataUsing(function (array $data): array {
                $data['handle'] = self::buildDuplicatedHandle($data['handle'] ?? '');

                return $data;
            })
            ->form([
                TextInput::make('handle')
                    ->label('URL псевдоним')
                    ->prefix(config('app.url') . '/')
                    ->required()
                    ->unique('pages', 'handle')
                    ->validationMessages([
                        'required' => 'Укажите URL псевдоним страницы.',
                        'unique' => 'Страница с таким URL уже существует.',
                    ]),
            ])
            ->beforeReplicaSaved(function (Page $record, Page $replica, array $data): void {
                $replica->title = self::buildDuplicatedTitle($record->title);
                $replica->handle = $data['handle'];
                $replica->active = false;
            })
            ->after(function (Page $replica, Page $record): void {
                self::syncPageRelations($replica, $record);
                self::replicateBlocks($replica, $record);
            });
    }

    public static function syncPageRelations(Page $replica, Page $record): void
    {
        $replica->cities()->sync($record->cities()->pluck('cities.id')->all());
        $replica->tags()->sync($record->tags()->pluck('tags.id')->all());
        $replica->reviews()->sync($record->reviews()->pluck('reviews.id')->all());

        foreach ($record->media as $media) {
            $media->copy($replica, $media->collection_name, $media->disk);
        }
    }

    public static function replicateBlocks(Page $replica, Page $record): void
    {
        $record->blocks()->with(['cities', 'media'])->get()->each(function (Model $block) use ($replica): void {
            $blockReplica = $block->replicate();
            $blockReplica->page_id = $replica->getKey();
            $blockReplica->save();

            $blockReplica->cities()->sync($block->cities->pluck('id')->all());

            foreach ($block->media as $media) {
                $media->copy($blockReplica, $media->collection_name, $media->disk);
            }
        });
    }

    public static function buildDuplicatedTitle(string $title): string
    {
        return Str::finish($title, ' ') . '(копия)';
    }

    public static function buildDuplicatedHandle(string $handle): string
    {
        $baseHandle = Str::limit($handle, 200, '');
        $candidate = $baseHandle . '-copy';
        $suffix = 2;

        while (Page::query()->where('handle', $candidate)->exists()) {
            $candidate = Str::limit($baseHandle, 196, '') . '-' . $suffix;
            $suffix++;
        }

        return $candidate;
    }
}
