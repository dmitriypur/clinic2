<?php

declare(strict_types=1);

namespace App\Support;

use App\Models\ArticleViewCounter;
use App\Models\Service;
use Illuminate\Contracts\Pagination\Paginator;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;
use WeakMap;

final class PublicPageDate
{
    private WeakMap $seen;
    public int $latest = 0;

    public function __construct()
    {
        $this->seen = new WeakMap();
    }

    public static function record(mixed $data): void
    {
        if (app()->bound('request')) {
            request()->attributes->get(self::class)?->collect($data);
        }
    }

    // Only inspect loaded data, including cache hits. Never lazy-load relations.
    public function collect(mixed $data): void
    {
        if ($data instanceof Paginator) {
            $data = $data->items();
        }
        if ($data instanceof Collection || is_array($data)) {
            foreach ($data as $item) {
                $this->collect($item);
            }
            return;
        }

        if (!$data instanceof Model || $data instanceof ArticleViewCounter || isset($this->seen[$data])) {
            return;
        }
        $this->seen[$data] = true;
        $date = $data->getRawOriginal('updated_at') ?? $data->getRawOriginal('created_at');
        if (is_string($date) && ($time = strtotime($date)) && $time <= time()) {
            $this->latest = max($time, $this->latest);
        }

        $relations = $data->getRelations();
        if ($data instanceof Service) {
            // current_price already contains the selected city price or its fallback.
            unset($relations['prices']);
        }
        $this->collect($relations);
    }
}
