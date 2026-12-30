<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Filament\Resources\ArticleImportResource;
use App\Filament\Resources\ArticleImportResource\Pages\ListArticleImports;
use App\Models\ArticleImport;
use Filament\Tables\Table;
use Tests\TestCase;

class ArticleImportHistoryTest extends TestCase
{
    public function test_history_displays_all_image_warnings_and_imports_without_warnings(): void
    {
        $table = ArticleImportResource::table(Table::make(new ListArticleImports()));
        $column = $table->getColumn('warnings');
        $warnings = [
            'Не удалось загрузить изображение для блока #1.',
            'Не удалось загрузить изображение для блока #2.',
            'Не удалось загрузить изображение для блока #3.',
        ];

        foreach ([$warnings, [], null] as $messages) {
            $column->record(new ArticleImport(['warnings' => $messages]));
            $html = $column->toHtml();

            foreach ($messages ?? [] as $message) {
                $this->assertStringContainsString($message, $html);
            }
            if (empty($messages)) {
                $this->assertStringNotContainsString('Не удалось', $html);
            }
        }
    }
}
