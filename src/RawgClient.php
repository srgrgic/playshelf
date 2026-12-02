<?php
require_once __DIR__ . '/config.php';

const RAWG_CACHE_TTL = 600; 
const RAWG_TIMEOUT   = 8;  

function rawgCachePath(string $path, array $query): string {
    $dir = __DIR__ . '/../storage/cache';
    if (!is_dir($dir)) {
        mkdir($dir, 0775, true);
    }
    ksort($query);
    return $dir . '/' . md5($path . '?' . http_build_query($query)) . '.json';
}

function rawgRequest(string $path, array $query): array {
   
    if (env('RAWG_SIMULATE_FAILURE') === '1') {
        throw new RuntimeException('Simulated RAWG failure (test mode)');
    }

    $query['key'] = env('RAWG_API_KEY');
    $ch = curl_init('https://api.rawg.io/api/' . $path . '?' . http_build_query($query));
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT        => RAWG_TIMEOUT,
        CURLOPT_CONNECTTIMEOUT => 4,
    ]);
    $body = curl_exec($ch);
    $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    if ($body === false || $code !== 200) {
        throw new RuntimeException("RAWG request failed, HTTP $code");
    }
    $data = json_decode($body, true);
    if (!is_array($data)) {
        throw new RuntimeException('RAWG returned invalid JSON');
    }
    return $data;
}


function rawgGet(string $path, array $query, callable $isValid): array {
    $file = rawgCachePath($path, $query);

    $cached = null;
    if (is_file($file)) {
        $decoded = json_decode((string) file_get_contents($file), true);
        if (is_array($decoded) && isset($decoded['fetched_at'], $decoded['payload'])) {
            $cached = $decoded;
        }
    }

    if ($cached && time() - $cached['fetched_at'] < RAWG_CACHE_TTL) {
        return ['payload' => $cached['payload'], 'fetched_at' => $cached['fetched_at'], 'stale' => false];
    }

    try {
        $payload = rawgRequest($path, $query);
        if (!$isValid($payload)) {
            throw new RuntimeException('RAWG response has an unexpected structure');
        }
        $now = time();
        file_put_contents($file, json_encode(['fetched_at' => $now, 'payload' => $payload]), LOCK_EX);
        return ['payload' => $payload, 'fetched_at' => $now, 'stale' => false];
    } catch (RuntimeException $e) {
        error_log('[RAWG] ' . $e->getMessage()); 
        if ($cached) {
            return ['payload' => $cached['payload'], 'fetched_at' => $cached['fetched_at'], 'stale' => true];
        }
        throw $e;
    }
}

function rawgSearchGames(string $query, int $page = 1): array {
    return rawgGet(
        'games',
        ['search' => $query, 'page' => $page, 'page_size' => 12],
        fn($d) => isset($d['count'], $d['results']) && is_array($d['results'])
    );
}

function rawgGame(int $id): array {
    return rawgGet("games/$id", [], fn($d) => isset($d['id'], $d['name']));
}