<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Services\ArticleImport\ArticleImportException;
use App\Services\ArticleImport\GoogleDriveImageFetcher;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class GoogleDriveImageFetcherTest extends TestCase
{
    private const FILE = 'https://drive.google.com/file/d/example/view';
    private const DOWNLOAD = 'https://drive.google.com/uc?export=download&id=example';

    public function test_normal_download_does_not_query_dns(): void
    {
        Http::fake([self::DOWNLOAD => Http::response('image')]);

        $this->assertSame('image', (new GoogleDriveImageFetcher())->fetch(self::FILE)->body());
        Http::assertSentCount(1);
    }

    public function test_connection_failure_retries_same_url_with_public_google_address(): void
    {
        $calls = 0;
        Http::fake(function ($request, $options) use (&$calls) {
            if (++$calls === 2) {
                $this->assertSame('https://dns.google/resolve', strtok($request->url(), '?'));
                parse_str(parse_url($request->url(), PHP_URL_QUERY), $query);
                $this->assertSame([
                    'name' => 'drive.usercontent.google.com',
                    'type' => 'A',
                    'edns_client_subnet' => '0.0.0.0/0',
                ], $query);

                return Http::response(['Status' => 0, 'Answer' => [
                    ['type' => 1, 'data' => '127.0.0.1'],
                    ['type' => 1, 'data' => '142.251.20.132'],
                ]]);
            }

            $this->assertSame(self::DOWNLOAD, $request->url());
            if ($calls === 1) {
                throw new ConnectionException('Timed out');
            }
            $this->assertSame(['drive.usercontent.google.com:443:142.251.20.132'], $options['curl'][CURLOPT_RESOLVE]);

            return Http::response('image');
        });

        $this->assertSame('image', (new GoogleDriveImageFetcher())->fetch(self::FILE)->body());
        $this->assertSame(3, $calls);
    }

    public function test_access_denied_does_not_retry(): void
    {
        Http::fake([self::DOWNLOAD => Http::response('', 403)]);
        try {
            (new GoogleDriveImageFetcher())->fetch(self::FILE);
            $this->fail('Expected a download error');
        } catch (ArticleImportException $error) {
            $this->assertSame('загрузка изображений', $error->stage());
        }
        Http::assertSentCount(1);
    }

    public function test_unusable_dns_answer_preserves_original_failure(): void
    {
        Http::fake([
            self::DOWNLOAD => fn () => throw new ConnectionException('Drive timeout'),
            'dns.google/*' => Http::response(['Status' => 0, 'Answer' => [['type' => 1, 'data' => '10.0.0.1']]]),
        ]);

        $this->expectException(ConnectionException::class);
        $this->expectExceptionMessage('Drive timeout');
        (new GoogleDriveImageFetcher())->fetch(self::FILE);
    }
}
