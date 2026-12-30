<?php

declare(strict_types=1);

namespace App\Services\ArticleImport;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;

class GoogleDriveImageFetcher
{
    private const DOWNLOAD_HOST = 'drive.usercontent.google.com';

    public function fetch(string $url): Response
    {
        $downloadUrl = $this->makeDownloadUrl($url);
        $request = Http::timeout(60)->connectTimeout(5)->withUserAgent('ZrenieClinic Article Importer');

        try {
            $response = $request->get($downloadUrl);
        } catch (ConnectionException $exception) {
            if (! defined('CURLOPT_RESOLVE') || ! ($address = $this->resolveAlternativeAddress())) {
                throw $exception;
            }

            // Drive redirects to this host. Keep the original URL and TLS verification.
            $response = $request->withOptions([
                'curl' => [CURLOPT_RESOLVE => [self::DOWNLOAD_HOST.':443:'.$address]],
            ])->get($downloadUrl);
        }

        if ($response->failed()) {
            throw new ArticleImportException(
                'загрузка изображений',
                'Не удалось загрузить изображение из Google Drive.',
                'Проверьте, что ссылка на файл рабочая и файл доступен по ссылке.'
            );
        }

        return $response;
    }

    private function makeDownloadUrl(string $url): string
    {
        if (preg_match('~/file/d/([a-zA-Z0-9_-]+)~', $url, $matches) !== 1) {
            return $url;
        }

        return "https://drive.google.com/uc?export=download&id={$matches[1]}";
    }

    private function resolveAlternativeAddress(): ?string
    {
        try {
            $response = Http::timeout(4)->withoutRedirecting()->get('https://dns.google/resolve', [
                'name' => self::DOWNLOAD_HOST,
                'type' => 'A',
                // Ask for an answer independent of the server's network.
                'edns_client_subnet' => '0.0.0.0/0',
            ]);
        } catch (ConnectionException) {
            return null;
        }

        if (! $response->ok() || $response->json('Status') !== 0) {
            return null;
        }

        foreach ($response->json('Answer', []) as $answer) {
            $ip = $answer['data'] ?? null;
            if (($answer['type'] ?? null) === 1 && filter_var(
                $ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4 | FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE
            )) {
                return $ip;
            }
        }

        return null;
    }
}
