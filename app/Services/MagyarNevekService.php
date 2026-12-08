<?php

namespace App\Services;

use App\Exceptions\MagyarNevekException;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

class MagyarNevekService
{
    
    private const LIST_FIELDS = 'sex,description,certificate';

    /**
     * Nevek listázása és keresése (GET /names).
     *
     * @param  array  $filters  search, searchIn, firstLetter, sex, limit, pageToken
     * @return array{data: array, nextPageToken: ?string}
     */
    public function names(array $filters = []): array
    {
        $query = $this->withoutEmpty([
            'search' => $filters['search'] ?? null,
            'searchIn' => $filters['searchIn'] ?? null,
            'firstLetter' => $filters['firstLetter'] ?? null,
            'sex' => $filters['sex'] ?? null,
            'limit' => $filters['limit'] ?? 20,
            'pageToken' => $filters['pageToken'] ?? null,
            'fields' => self::LIST_FIELDS,
        ]);

        $json = $this->get('names', $query);

        return [
            'data' => $json['data'] ?? [],
            'nextPageToken' => $json['nextPageToken'] ?? null,
        ];
    }

    public function name(string $name): ?array
    {
        $json = $this->get('names/'.rawurlencode($name), ['fields' => '*'], allowNotFound: true);

        // Ha a válaszban nincs "name" mező, azt is "nincs találat"-nak vesszük.
        return ! empty($json['name']) ? $json : null;
    }

    public function namedays(string $name): array
    {
        $json = $this->get('namedays/'.rawurlencode($name), allowNotFound: true);

        return collect($json['dates'] ?? [])
            ->sortBy('iso')
            ->values()
            ->all();
    }

    public function nameForms(string $name): array
    {
        $json = $this->get('name-forms/'.rawurlencode($name), allowNotFound: true);

        return array_filter($json['forms'] ?? []);
    }

    public function stats(string $name): array
    {
        $json = $this->get('stats', ['name' => $name, 'limit' => 20], allowNotFound: true);

        return collect($json['data'] ?? [])
            ->sortBy('year')
            ->values()
            ->all();
    }


    private function get(string $path, array $query = [], bool $allowNotFound = false): ?array
    {
        $cacheKey = 'magyarnevek:'.md5($path.'?'.http_build_query($query));
        $ttl = config('services.magyarnevek.cache_ttl');

        if ($ttl > 0 && Cache::has($cacheKey)) {
            return Cache::get($cacheKey);
        }

        try {
            $response = Http::magyarnevek()->get($path, $query);
        } catch (ConnectionException $e) {
            throw MagyarNevekException::connectionFailed($e);
        }

        if ($allowNotFound && $response->notFound()) {
            return null;
        }

        if ($response->failed()) {
            throw MagyarNevekException::fromResponse($response);
        }

        $json = $response->json();

        if (! is_array($json)) {
            throw new MagyarNevekException('Az API nem JSON választ adott.');
        }

        if ($ttl > 0) {
            Cache::put($cacheKey, $json, $ttl);
        }

        return $json;
    }
    private function withoutEmpty(array $values): array
    {
        return array_filter($values, fn ($value) => $value !== null && $value !== '');
    }
}
