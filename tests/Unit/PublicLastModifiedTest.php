<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Http\Middleware\PublicLastModified;
use App\Models\Block;
use App\Models\City;
use App\Models\Page;
use App\Models\Service;
use App\Models\ServicePrice;
use App\Services\CityService;
use App\Services\PublicContentChanges;
use App\Support\PublicPageDate;
use Illuminate\Cache\ArrayStore;
use Illuminate\Config\Repository;
use Illuminate\Container\Container;
use Illuminate\Database\Events\QueryExecuted;
use Illuminate\Foundation\Application;
use Illuminate\Http\Request;
use Illuminate\Routing\Router;
use Illuminate\Session\ArraySessionHandler;
use Illuminate\Session\Store;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Facade;
use PHPUnit\Framework\TestCase;
use ReflectionClass;
use Symfony\Component\HttpFoundation\Response;

final class PublicLastModifiedTest extends TestCase
{
    private Container $previous;
    private $previousFacadeApp;
    private CityService $cities;
    private int $renders = 0;
    private array $data = [];

    protected function setUp(): void
    {
        // No Laravel bootstrap, credentials, database connection or persistent cache.
        $this->previous = Container::getInstance();
        $app = new Application(dirname(__DIR__, 2));
        $app->instance('config', new Repository(['zrenie-clinic' => ['public_last_modified' => true]]));
        $this->previousFacadeApp = Facade::getFacadeApplication();
        Facade::setFacadeApplication($app);
        Cache::swap(new class extends ArrayStore {
            public function store(string $name): self
            {
                return $this;
            }

            public function firstKey(): string
            {
                return array_key_first($this->storage);
            }
        });
        $this->cities = new CityService();
        $this->city(1);
    }

    protected function tearDown(): void
    {
        Cache::clearResolvedInstance('cache');
        Facade::setFacadeApplication($this->previousFacadeApp);
        Container::setInstance($this->previous);
    }

    private function city(int $id): void
    {
        $city = (new ReflectionClass(City::class))->newInstanceWithoutConstructor();
        $this->cities->setCurrentCity($city->setRawAttributes(['id' => $id], true));
    }

    private function page(string $body, ?string $date = null, string $method = 'GET', array $headers = []): Response
    {
        $request = Request::create('https://example.test/stati/test', $method);
        app()->instance('request', $request);
        $session = new Store('test', new ArraySessionHandler(10));
        $session->start();
        $request->setLaravelSession($session);
        $request->setUserResolver(static fn () => null);
        if ($date !== null) {
            $request->headers->set('If-Modified-Since', $date);
        }
        $request->headers->add($headers);
        $response = (new PublicLastModified($this->cities))->handle($request, function ($request) use ($body) {
            $this->renders++;
            PublicPageDate::record($this->data);

            return Router::toResponse($request, new Response($body));
        });

        return Router::toResponse($request, $response);
    }

    public function test_block_date_and_early_get_and_head(): void
    {
        $page = (new ReflectionClass(Page::class))->newInstanceWithoutConstructor();
        $block = (new ReflectionClass(Block::class))->newInstanceWithoutConstructor();
        $page->setRawAttributes(['updated_at' => '2024-10-29 12:00:00+03:00'], true);
        $block->setRawAttributes(['updated_at' => '2024-10-30 12:48:00+03:00'], true);
        $this->data = [$page->setRelation('blocks', collect([$block]))];
        $date = $this->page('article')->headers->get('Last-Modified');
        self::assertSame('Wed, 30 Oct 2024 09:48:00 GMT', $date);
        foreach (['GET', 'HEAD'] as $method) {
            $response = $this->page('article', $date, $method);
            self::assertSame(304, $response->getStatusCode());
            self::assertSame('', $response->getContent());
        }
        self::assertSame(1, $this->renders);
        self::assertSame(200, $this->page('article', 'invalid')->getStatusCode());
        self::assertSame(200, $this->page('article', $date, 'GET', ['If-None-Match' => '"other"'])->getStatusCode());
        self::assertNull($this->page('form', $date, 'POST')->headers->get('Last-Modified'));
    }

    public function test_city_prices_and_shared_urls(): void
    {
        $service = (new ReflectionClass(Service::class))->newInstanceWithoutConstructor();
        $price = (new ReflectionClass(ServicePrice::class))->newInstanceWithoutConstructor();
        $other = clone $price;
        $price->setRawAttributes(['updated_at' => '2024-10-01 10:00:00 UTC'], true);
        $other->setRawAttributes(['updated_at' => '2024-12-01 10:00:00 UTC'], true);
        $this->data = [$service->setRelation('prices', collect([$price, $other]))->setRelation('current_price', $price)];
        $date = $this->page('100')->headers->get('Last-Modified');
        self::assertSame('Tue, 01 Oct 2024 10:00:00 GMT', $date);
        PublicContentChanges::mark(2);
        self::assertSame(304, $this->page('100', $date)->getStatusCode());
        self::assertSame(1, $this->renders);
        $this->city(2);
        self::assertSame(200, $this->page('200', $date)->getStatusCode());
        $this->city(1);
        PublicContentChanges::mark(1);
        $response = $this->page('110', $date);
        self::assertSame(200, $response->getStatusCode());
        self::assertNotSame($date, $response->headers->get('Last-Modified'));
    }

    public function test_menu_widget_and_pivot_changes_recheck_content_but_views_do_not(): void
    {
        $connection = new class {
            public function getName(): string { return 'fake'; }
            public function afterCommit(callable $fn): void { $fn(); }
        };
        $date = $this->page('menu')->headers->get('Last-Modified');
        foreach (['article_view_counters', 'navigations', 'city_doctor', 'booking_widget_branch_orders', 'settings'] as $table) {
            $before = $this->renders;
            PublicContentChanges::onQuery(new QueryExecuted("update `$table` set x = ?", [], 0, $connection));
            self::assertSame(304, $this->page('menu', $date)->getStatusCode());
            self::assertSame($before + (int) ($table !== 'article_view_counters'), $this->renders);
        }
        PublicContentChanges::mark();
        self::assertSame(200, $this->page('new menu', $date)->getStatusCode());
    }

    public function test_moving_a_price_marks_both_cities_without_a_database(): void
    {
        $price = new class extends ServicePrice {
            public function __construct() {}

            public function getConnection()
            {
                return new class {
                    public function afterCommit(callable $fn): void { $fn(); }
                };
            }
        };
        $price->setRawAttributes(['city_id' => '1'], true);
        $price->setRawAttributes(['city_id' => '2'])->syncChanges();
        PublicContentChanges::priceChanged($price);
        self::assertGreaterThan(0, PublicContentChanges::latest(1));
        self::assertGreaterThan(0, PublicContentChanges::latest(2));
        self::assertSame(0.0, PublicContentChanges::latest(3));
    }

    public function test_new_build_deletion_and_kill_switch(): void
    {
        $page = (new ReflectionClass(Page::class))->newInstanceWithoutConstructor();
        $this->data = [$page->setRawAttributes(['updated_at' => '2024-01-01 10:00:00 UTC'], true)];
        $date = $this->page('old widget')->headers->get('Last-Modified');
        $store = Cache::store('file');
        $key = $store->firstKey();
        $version = $store->get($key);
        $version['build'][0] = -1;
        $store->put($key, $version, 600);
        $updated = $this->page('new widget', $date);
        self::assertSame(200, $updated->getStatusCode());
        $next = $updated->headers->get('Last-Modified');
        self::assertNotSame($date, $next);
        PublicContentChanges::mark();
        $deleted = $this->page('without block', $next);
        self::assertSame(200, $deleted->getStatusCode());
        self::assertSame('without block', $deleted->getContent());
        config(['zrenie-clinic.public_last_modified' => false]);
        self::assertNull($this->page('without block', $next)->headers->get('Last-Modified'));
    }
}
