<?php

namespace App\Services\Research;

use DOMDocument;
use DOMXPath;

class PublicPageFetcher
{
    private const MAX_BYTES = 2097152; // 2 MB

    public function fetch(string $url): array
    {
        $parts = parse_url($url);
        if (! is_array($parts) || ! isset($parts['scheme'], $parts['host'])) {
            return $this->failed('Invalid URL.', null, true);
        }

        $scheme = strtolower($parts['scheme']);
        $host = strtolower(rtrim($parts['host'], '.'));
        $port = $parts['port'] ?? ($scheme === 'https' ? 443 : 80);

        if (! in_array($scheme, ['http', 'https'], true)
            || isset($parts['user']) || isset($parts['pass'])
            || ! in_array($port, [80, 443], true)
            || $host === 'localhost'
            || str_ends_with($host, '.localhost')
            || str_ends_with($host, '.local')
            || ! preg_match('/^[a-z0-9.-]+$/i', $host)) {
            return $this->failed('URL blocked by public-web safety checks.', null, true);
        }

        // Resolve first and pin the selected public IPv4 address to reduce DNS-rebinding risk.
        if (filter_var($host, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4)) {
            $ips = [$host];
        } else {
            $records = @dns_get_record($host, DNS_A);
            $ips = array_values(array_filter(array_map(
                static fn ($record) => $record['ip'] ?? null,
                is_array($records) ? $records : []
            )));
        }

        $publicIp = null;
        foreach ($ips as $ip) {
            if (filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4 | FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE)) {
                $publicIp = $ip;
                break;
            }
        }

        if ($publicIp === null) {
            return $this->failed('Host did not resolve to a public IPv4 address; source was not fetched.', null, true);
        }

        $body = '';
        $tooLarge = false;
        $curl = curl_init($url);
        curl_setopt_array($curl, [
            CURLOPT_RETURNTRANSFER => false,
            CURLOPT_FOLLOWLOCATION => false,
            CURLOPT_CONNECTTIMEOUT => 5,
            CURLOPT_TIMEOUT => 15,
            CURLOPT_PROTOCOLS => CURLPROTO_HTTP | CURLPROTO_HTTPS,
            CURLOPT_RESOLVE => ["{$host}:{$port}:{$publicIp}"],
            CURLOPT_USERAGENT => 'AIBuildsMyWebsiteResearch/1.0 (+public-page-reader)',
            CURLOPT_SSL_VERIFYPEER => true,
            CURLOPT_SSL_VERIFYHOST => 2,
            CURLOPT_WRITEFUNCTION => static function ($handle, string $chunk) use (&$body, &$tooLarge): int {
                if (strlen($body) + strlen($chunk) > self::MAX_BYTES) {
                    $tooLarge = true;
                    return 0;
                }
                $body .= $chunk;
                return strlen($chunk);
            },
        ]);

        $ok = curl_exec($curl);
        $status = (int) curl_getinfo($curl, CURLINFO_RESPONSE_CODE);
        $contentType = strtolower((string) curl_getinfo($curl, CURLINFO_CONTENT_TYPE));
        $curlError = curl_error($curl);
        curl_close($curl);

        if ($tooLarge) {
            return $this->failed('Page exceeded the 2 MB read limit.', $status, true);
        }
        if ($ok === false) {
            return $this->failed($curlError ?: 'Page could not be fetched.', $status, false);
        }
        if ($status >= 300 && $status < 400) {
            return $this->failed('Redirect was not followed for safety. Submit the final public URL instead.', $status, true);
        }
        if ($status === 401 || $status === 403 || $status === 429) {
            return $this->failed('Source blocked access (HTTP '.$status.').', $status, true);
        }
        if ($status < 200 || $status >= 300) {
            return $this->failed('Source returned HTTP '.$status.'.', $status, false);
        }
        if (! str_contains($contentType, 'text/html') && ! str_contains($contentType, 'text/plain') && ! str_contains($contentType, 'application/xhtml+xml')) {
            return $this->failed('Source response was not an HTML or plain-text page.', $status, true);
        }

        if (str_contains($contentType, 'text/plain')) {
            $text = trim(preg_replace('/\s+/u', ' ', strip_tags($body)) ?? '');
            return [
                'success' => $text !== '', 'status' => $status,
                'title' => $host, 'description' => null,
                'text' => mb_substr($text, 0, 15000),
                'error' => $text === '' ? 'Page contained no readable text.' : null,
                'blocked' => false,
            ];
        }

        $previous = libxml_use_internal_errors(true);
        $dom = new DOMDocument();
        $loaded = $dom->loadHTML('<?xml encoding="utf-8" ?>'.$body, LIBXML_NONET | LIBXML_NOERROR | LIBXML_NOWARNING);
        libxml_clear_errors();
        libxml_use_internal_errors($previous);

        if (! $loaded) {
            return $this->failed('HTML could not be parsed.', $status, false);
        }

        $xpath = new DOMXPath($dom);
        foreach ($xpath->query('//script|//style|//noscript|//svg|//iframe|//template') ?: [] as $node) {
            $node->parentNode?->removeChild($node);
        }

        $titleNode = $dom->getElementsByTagName('title')->item(0);
        $title = $titleNode ? trim($titleNode->textContent) : $host;
        $descriptionNode = $xpath->query('//meta[translate(@name,"DESCRIPTION","description")="description"]/@content')->item(0);
        $description = $descriptionNode ? trim($descriptionNode->nodeValue) : null;
        $text = trim(preg_replace('/\s+/u', ' ', html_entity_decode($dom->textContent, ENT_QUOTES | ENT_HTML5, 'UTF-8')) ?? '');
        $text = mb_substr($text, 0, 15000);

        return [
            'success' => $text !== '', 'status' => $status,
            'title' => mb_substr($title, 0, 255),
            'description' => $description ? mb_substr($description, 0, 1000) : null,
            'text' => $text,
            'error' => $text === '' ? 'Page contained no readable text.' : null,
            'blocked' => false,
        ];
    }

    private function failed(string $message, ?int $status, bool $blocked): array
    {
        return [
            'success' => false, 'status' => $status,
            'title' => null, 'description' => null, 'text' => null,
            'error' => $message, 'blocked' => $blocked,
        ];
    }
}
