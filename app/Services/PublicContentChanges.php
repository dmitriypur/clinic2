<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\ServicePrice;
use Illuminate\Database\Events\QueryExecuted;
use Illuminate\Support\Facades\Cache;
use Throwable;

final class PublicContentChanges
{
    // Include bulk updates and relationship syncs that bypass Eloquent observers.
    private const TABLES = [
        'pages', 'blocks', 'block_page', 'categories', 'tags', 'page_tag', 'elements',
        'doctors', 'services', 'reviews', 'page_review', 'promotions', 'cities',
        'navigations', 'settings', 'media', 'curator_media', 'redirections',
        'booking_widget_branch_orders', 'frames', 'frame_brands', 'frame_colors',
        'frame_age_groups', 'frame_color', 'frame_age_group',
    ];

    public static function onQuery(QueryExecuted $event): void
    {
        if (!preg_match('/^\s*(?:insert(?: ignore)? into|update|delete from|replace into|truncate(?: table)?)\s+[`"]?(\w+)/i', $event->sql, $match)) {
            return;
        }

        $table = strtolower($match[1]);
        if (!str_starts_with($table, 'city_') && !in_array($table, self::TABLES, true)) {
            return;
        }

        $event->connection->afterCommit(static fn () => self::mark());
    }

    public static function priceChanged(ServicePrice $price): void
    {
        $city = $price->city_id;
        $previous = $price->wasChanged('city_id') ? $price->getRawOriginal('city_id') : $city;
        $city = $city === null ? null : (int) $city;
        $previous = $previous === null ? null : (int) $previous;
        $price->getConnection()->afterCommit(static function () use ($previous, $city) {
            self::mark($city);
            if ($previous !== $city) {
                self::mark($previous);
            }
        });
    }

    public static function mark(?int $city = null): void
    {
        if (!config('zrenie-clinic.public_last_modified')) {
            return;
        }

        try {
            // Keep subsecond precision internally to distinguish two saves in one second.
            Cache::store('file')->forever('public-change:'.($city ?? 'site'), microtime(true));
        } catch (Throwable $e) {
            report($e);
        }
    }

    public static function latest(int $city): float
    {
        $cache = Cache::store('file');

        return max((float) $cache->get('public-change:site'), (float) $cache->get('public-change:'.$city));
    }
}
