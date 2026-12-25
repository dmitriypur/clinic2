<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Clinic;
use App\Services\CityService;
use App\Services\PublicContentChanges;
use App\Support\PublicPageDate;
use Closure;
use DateTimeImmutable;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

final class PublicLastModified
{
    // Bound the fast path for external data, scheduled changes and manual cache resets.
    private const RECHECK_SECONDS = 300;

    public function __construct(private readonly CityService $cities) {}

    public function handle(Request $request, Closure $next): Response
    {
        if (!config('zrenie-clinic.public_last_modified')
            || !in_array($request->method(), ['GET', 'HEAD'], true)
            || $request->ajax() || $request->expectsJson() || $request->user()
            || $request->session()->has('detected_city') || $request->session()->has('errors')) {
            return $next($request);
        }

        $city = $this->cities->getCurrentCity();
        $cityId = (int) $city?->id;
        [$key, $variant] = $this->key($request, $cityId);
        $since = $request->headers->has('If-None-Match') ? [] : $request->headers->all('If-Modified-Since');

        try {
            $cache = Cache::store('file');
            $entry = $cache->get($key);
            $old = ($entry['variant'] ?? null) === $variant ? $entry : null;
            $change = PublicContentChanges::latest($cityId);
            $build = $this->buildTimes();
        } catch (Throwable $e) {
            report($e);
            return $next($request);
        }

        if ($old && $since && !$old['ambiguous'] && $old['time'] <= time() && $old['change'] === $change
            && $old['build'] === $build && $old['checked'] > time() - self::RECHECK_SECONDS
            && date('Y-m-d', $old['checked']) === date('Y-m-d')
            && $since === [gmdate(DATE_RFC7231, $old['time'])]) {
            return $this->respond(new Response(), $old['time'], true);
        }

        $dates = new PublicPageDate();
        $dates->collect($city);
        $request->attributes->set(PublicPageDate::class, $dates);
        // Laravel discards HEAD content before returning from the controller pipeline.
        $head = $request->isMethod('HEAD');
        if ($head) {
            $request->setMethod('GET');
        }
        try {
            $response = $next($request);
        } finally {
            $request->attributes->remove(PublicPageDate::class);
            if ($head) {
                $request->setMethod('HEAD');
            }
        }

        if ($response->isOk() && str_starts_with((string) $response->headers->get('Content-Type'), 'text/html')
            && !$response->headers->hasCacheControlDirective('no-store') && is_string($response->getContent())) {
            try {
                $hash = $this->fingerprint($response->getContent(), $request);
                $checked = time();
                $same = $old && $old['hash'] === $hash && !$old['ambiguous'];
                $time = $same ? $old['time'] : $this->modified($dates, $old, $change, $build, $checked);
                $ambiguous = !$same && $old && $time <= $old['time'];
                $version = compact('variant', 'hash', 'checked', 'change', 'build', 'time', 'ambiguous');

                // Never overwrite a newer response or validate a render spanning an edit.
                $saved = $cache->lock($key.':lock', 5)->get(function () use ($cache, $key, $entry, $cityId, $version) {
                    return $cache->get($key) === $entry
                        && PublicContentChanges::latest($cityId) === $version['change']
                        && $cache->put($key, $version, 30 * 86400);
                });
                if ($saved) {
                    $this->respond($response, $time, $same && $since === [gmdate(DATE_RFC7231, $time)]);
                }
            } catch (Throwable $e) {
                report($e);
            }
        } elseif ($old) {
            // A redirect, error or a no-store response must supersede the old public version.
            try {
                $cache->forget($key);
            } catch (Throwable $e) {
                report($e);
            }
        }

        return $head ? $response->prepare($request) : $response;
    }

    private function key(Request $request, int $city): array
    {
        $url = $request->getSchemeAndHttpHost().$request->getBaseUrl().$request->getPathInfo();
        $confirmed = (bool) ($request->cookie('city_confirmed') || $request->cookie('selected_city'));
        $utm = Clinic::frontendUtmParameters();
        $variant = hash('sha256', serialize([$request->getQueryString(), $utm]));
        // Bound disk use from arbitrary tracking parameters. Check the full hash on read.
        $slot = !$request->query->count() && $utm === ['default_site' => 'organic']
            ? 'default' : substr($variant, 0, 2);

        return ['public-page:v3:'.hash('sha256', serialize([$city, $url, $confirmed, $slot])), $variant];
    }

    private function buildTimes(): array
    {
        $files = [
            public_path('build/manifest.json'), resource_path('views/layouts/app.blade.php'),
            resource_path('views/parts/header-new.blade.php'), resource_path('views/parts/footer.blade.php'),
            config_path('zrenie-clinic.php'), base_path('.env'), base_path('bootstrap/cache/config.php'),
        ];

        return array_map(static fn ($file) => is_file($file) ? (int) filemtime($file) : 0, $files);
    }

    private function modified(PublicPageDate $dates, ?array $old, float $change, array $build, int $now): int
    {
        if (!$old) {
            return $dates->latest ?: $now;
        }

        $candidate = max($dates->latest, $change !== $old['change'] ? (int) $change : 0,
            max([0, ...array_diff_assoc($build, $old['build'])]));

        return $candidate > $old['time'] && $candidate <= $now ? $candidate : $now;
    }

    private function fingerprint(string $html, Request $request): string
    {
        // Session tokens and article view counts are not editorial changes.
        $token = $request->session()->token();
        if ($token) {
            $html = str_replace('"csrfToken":"'.$token.'"', '"csrfToken":""', $html);
        }
        $normalized = preg_replace(
            '~(<span\s+data-article-views\s+[^>]*aria-label="[^"]*?: )[0-9 ]+("[^>]*>\s*<span>)[0-9 ]+(</span>)~',
            '$1$2$3',
            $html
        );

        return hash('sha256', $normalized ?? $html);
    }

    private function respond(Response $response, int $time, bool $unchanged): Response
    {
        $response->setPrivate()->setVary('Cookie', false);
        if ($unchanged) {
            $response->setNotModified();
        }

        return $response->setLastModified(new DateTimeImmutable('@'.$time));
    }
}
