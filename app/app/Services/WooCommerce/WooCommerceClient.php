<?php

namespace App\Services\WooCommerce;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\RequestException;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use Throwable;

/**
 * Satu-satunya pintu ke REST WooCommerce. GET diulang (maks 3x) untuk galat koneksi/5xx;
 * POST/PUT/DELETE TIDAK diulang supaya pesanan tidak terbuat dua kali.
 */
class WooCommerceClient
{
    /**
     * @param  array<string, mixed>  $query
     * @return array<mixed>
     */
    public function get(string $path, array $query = []): array
    {
        return $this->send(fn () => $this->reader()->get($path, $query))->json();
    }

    /**
     * Semua halaman hasil (per_page 100).
     *
     * @param  array<string, mixed>  $query
     * @return list<array<string, mixed>>
     */
    public function all(string $path, array $query = []): array
    {
        $items = [];
        $page = 1;
        do {
            $response = $this->send(fn () => $this->reader()->get($path, [...$query, 'per_page' => 100, 'page' => $page]));
            array_push($items, ...$response->json());
            $pages = (int) $response->header('X-WP-TotalPages');
        } while ($page++ < $pages);

        return $items;
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<mixed>
     */
    public function post(string $path, array $data): array
    {
        return $this->send(fn () => $this->request()->post($path, $data))->json();
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<mixed>
     */
    public function put(string $path, array $data): array
    {
        return $this->send(fn () => $this->request()->put($path, $data))->json();
    }

    /** @return array<mixed> */
    public function delete(string $path, bool $force = false): array
    {
        return $this->send(fn () => $this->request()->delete($path.($force ? '?force=true' : '')))->json();
    }

    private function request(): PendingRequest
    {
        return Http::baseUrl(rtrim((string) config('shop.woocommerce.url'), '/').'/wp-json/wc/v3/')
            ->withBasicAuth((string) config('shop.woocommerce.key'), (string) config('shop.woocommerce.secret'))
            ->acceptJson()
            ->connectTimeout(5)
            ->timeout((int) config('shop.woocommerce.timeout'));
    }

    private function reader(): PendingRequest
    {
        return $this->request()->retry(3, 200, fn (Throwable $e) => $e instanceof ConnectionException
            || ($e instanceof RequestException && $e->response->serverError()), throw: false);
    }

    /** @param  callable(): Response  $call */
    private function send(callable $call): Response
    {
        try {
            $response = $call();
        } catch (ConnectionException $e) {
            throw new WooCommerceException('WooCommerce tidak dapat dihubungi: '.$e->getMessage());
        }

        if ($response->failed()) {
            throw new WooCommerceException(
                'WooCommerce HTTP '.$response->status().': '.$response->json('message', 'tanpa pesan'),
                $response->status(),
                (string) $response->json('code'),
            );
        }

        return $response;
    }
}
