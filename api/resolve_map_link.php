<?php
// api/resolve_map_link.php
// Resolves raw coordinates, full Google Maps URLs, or shortened maps.app.goo.gl / goo.gl links into lat/lng

declare(strict_types=1);

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

function rml_json(bool $success, $data = null, ?string $error = null, int $status = 200): void
{
    http_response_code($status);
    echo json_encode([
        'success' => $success,
        'data'    => $data,
        'error'   => $error,
    ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

if (empty($_SESSION['acc_no'])) {
    rml_json(false, null, 'Unauthorized', 401);
}

$role = strtolower(trim((string)($_SESSION['role'] ?? 'employee')));
if (!in_array($role, ['admin', 'superadmin'], true)) {
    rml_json(false, null, 'Forbidden', 403);
}

function rml_valid_coords(float $lat, float $lng): bool
{
    return is_finite($lat) && is_finite($lng)
        && $lat >= -90.0 && $lat <= 90.0
        && $lng >= -180.0 && $lng <= 180.0
        && !(abs($lat) < 0.000001 && abs($lng) < 0.000001);
}

function rml_extract_place_label(string $url): ?string
{
    if (preg_match('#/maps/place/([^/@?]+)#i', $url, $m)) {
        $label = urldecode(str_replace('+', ' ', $m[1]));
        $label = trim($label);
        if ($label !== '' && !preg_match('/^-?\d+\.\d+\s*,\s*-?\d+\.\d+$/', $label)) {
            return $label;
        }
    }
    return null;
}

function rml_extract_coords_from_text(string $text): ?array
{
    $t = trim($text);
    if ($t === '') {
        return null;
    }

    // 1. Raw "lat, lng" or "lat lng"
    if (preg_match('/^\s*(-?\d{1,2}(?:\.\d+)?)\s*[,\s]+\s*(-?\d{1,3}(?:\.\d+)?)\s*$/', $t, $m)) {
        $lat = (float)$m[1];
        $lng = (float)$m[2];
        if (rml_valid_coords($lat, $lng)) {
            return ['lat' => $lat, 'lng' => $lng];
        }
    }

    $decoded = urldecode($t);

    // 2. Exact pin data parameters: !3dLAT!4dLNG (highest precision in Google Maps URLs)
    if (preg_match('/!3d(-?\d{1,2}\.\d+)!4d(-?\d{1,3}\.\d+)/', $decoded, $m)) {
        $lat = (float)$m[1];
        $lng = (float)$m[2];
        if (rml_valid_coords($lat, $lng)) {
            return ['lat' => $lat, 'lng' => $lng];
        }
    }

    // 3. Query params: q=, query=, ll=, center=, destination=, sll=
    if (preg_match('/[?&](?:q|query|ll|center|destination|sll)=(-?\d{1,2}\.\d+)[,\s+]+(-?\d{1,3}\.\d+)/i', $decoded, $m)) {
        $lat = (float)$m[1];
        $lng = (float)$m[2];
        if (rml_valid_coords($lat, $lng)) {
            return ['lat' => $lat, 'lng' => $lng];
        }
    }

    // 4. /search/LAT,LNG or /place/LAT,LNG
    if (preg_match('#/(?:search|place)/(-?\d{1,2}\.\d+)[,+\s]+(-?\d{1,3}\.\d+)#i', $decoded, $m)) {
        $lat = (float)$m[1];
        $lng = (float)$m[2];
        if (rml_valid_coords($lat, $lng)) {
            return ['lat' => $lat, 'lng' => $lng];
        }
    }

    // 5. Viewport @LAT,LNG
    if (preg_match('/@(-?\d{1,2}\.\d+),(-?\d{1,3}\.\d+)/', $decoded, $m)) {
        $lat = (float)$m[1];
        $lng = (float)$m[2];
        if (rml_valid_coords($lat, $lng)) {
            return ['lat' => $lat, 'lng' => $lng];
        }
    }

    // 6. Static map center=LAT,LNG or HTML meta content
    if (preg_match('/center=(-?\d{1,2}\.\d+)(?:,|%2C)(-?\d{1,3}\.\d+)/i', $t, $m)) {
        $lat = (float)$m[1];
        $lng = (float)$m[2];
        if (rml_valid_coords($lat, $lng)) {
            return ['lat' => $lat, 'lng' => $lng];
        }
    }

    return null;
}

function rml_is_allowed_google_host(string $url): bool
{
    $parts = @parse_url($url);
    if (!is_array($parts)) {
        return false;
    }
    $scheme = strtolower((string)($parts['scheme'] ?? ''));
    if (!in_array($scheme, ['http', 'https'], true)) {
        return false;
    }
    $host = strtolower((string)($parts['host'] ?? ''));
    if ($host === '') {
        return false;
    }

    $allowedExact = [
        'maps.app.goo.gl',
        'goo.gl',
        'g.co',
        'maps.google.com',
        'google.com',
        'www.google.com',
    ];
    if (in_array($host, $allowedExact, true)) {
        return true;
    }
    // Regional google domains like www.google.com.ph, maps.google.co.uk
    if (preg_match('/^(?:www\.|maps\.)?google\.[a-z]{2,3}(?:\.[a-z]{2})?$/', $host)) {
        return true;
    }
    return false;
}

function rml_fetch_redirect(string $url): array
{
    $finalUrl = $url;
    $body     = '';

    if (function_exists('curl_init')) {
        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_MAXREDIRS      => 8,
            CURLOPT_TIMEOUT        => 8,
            CURLOPT_CONNECTTIMEOUT => 5,
            CURLOPT_SSL_VERIFYPEER => true,
            CURLOPT_USERAGENT      => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/126.0.0.0 Safari/537.36',
            CURLOPT_HTTPHEADER     => ['Accept-Language: en-US,en;q=0.9'],
        ]);
        $resp = curl_exec($ch);
        $eff  = curl_getinfo($ch, CURLINFO_EFFECTIVE_URL);
        curl_close($ch);

        if (is_string($eff) && $eff !== '') {
            $finalUrl = $eff;
        }
        if (is_string($resp)) {
            $body = $resp;
        }
        return ['url' => $finalUrl, 'body' => $body];
    }

    // Fallback without cURL
    $ctx = stream_context_create([
        'http' => [
            'method'          => 'GET',
            'follow_location' => 1,
            'max_redirects'   => 8,
            'timeout'         => 8,
            'header'          => "User-Agent: Mozilla/5.0\r\nAccept-Language: en-US,en;q=0.9\r\n",
        ],
    ]);
    $resp = @file_get_contents($url, false, $ctx);
    if (isset($http_response_header) && is_array($http_response_header)) {
        foreach ($http_response_header as $hdr) {
            if (stripos($hdr, 'Location:') === 0) {
                $loc = trim(substr($hdr, 9));
                if ($loc !== '') {
                    $finalUrl = $loc;
                }
            }
        }
    }
    if (is_string($resp)) {
        $body = $resp;
    }

    return ['url' => $finalUrl, 'body' => $body];
}

$rawInput = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $rawBody = file_get_contents('php://input');
    $decoded = is_string($rawBody) ? json_decode($rawBody, true) : null;
    if (is_array($decoded) && isset($decoded['input'])) {
        $rawInput = trim((string)$decoded['input']);
    } elseif (isset($_POST['input'])) {
        $rawInput = trim((string)$_POST['input']);
    }
}
if ($rawInput === '' && isset($_GET['input'])) {
    $rawInput = trim((string)$_GET['input']);
}

if ($rawInput === '') {
    rml_json(false, null, 'Please provide a Google Maps link or coordinates.', 422);
}

// Step 1: Try extracting directly without network call
$direct = rml_extract_coords_from_text($rawInput);
if ($direct !== null) {
    rml_json(true, [
        'lat'          => $direct['lat'],
        'lng'          => $direct['lng'],
        'label'        => rml_extract_place_label($rawInput),
        'resolved_url' => $rawInput,
    ]);
}

// Extract first URL if the user pasted text containing a link
$url = $rawInput;
if (preg_match('#https?://[^\s"\'<>]+#i', $rawInput, $um)) {
    $url = $um[0];
}

if (!rml_is_allowed_google_host($url)) {
    rml_json(false, null, 'Only Google Maps links (e.g. maps.app.goo.gl, google.com/maps) or latitude, longitude coordinates are supported.', 422);
}

// Step 2: Follow Google Maps shortlink redirect
$fetched  = rml_fetch_redirect($url);
$finalUrl = (string)($fetched['url'] ?? $url);
$body     = (string)($fetched['body'] ?? '');

$coords = rml_extract_coords_from_text($finalUrl);
if ($coords === null && $body !== '') {
    // Check og:image / staticmap / embedded !3d...!4d... in HTML body
    $coords = rml_extract_coords_from_text($body);
}

if ($coords === null) {
    $label = rml_extract_place_label($finalUrl);
    rml_json(false, ['label' => $label, 'resolved_url' => $finalUrl], 'Could not extract coordinates from that Google Maps link.', 422);
}

rml_json(true, [
    'lat'          => $coords['lat'],
    'lng'          => $coords['lng'],
    'label'        => rml_extract_place_label($finalUrl),
    'resolved_url' => $finalUrl,
]);
