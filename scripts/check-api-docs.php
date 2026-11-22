<?php

/*
 * Compares YARM Core's /api routes with docs/API.md.
 *
 * Run it from the root of a Laravel application that has yarm/yarm installed:
 *
 *   php vendor/yarm/yarm/scripts/check-api-docs.php [path/to/API.md]
 *
 * Every Core route below /api must appear in the "Endpoint overview" or the
 * "Internal routes" table of API.md, and every documented /api endpoint must
 * exist. Routes of optional packages are ignored. Exit status: 0 if both
 * match, 1 if there are differences, 2 if the check could not run.
 */

$docPath = $argv[1] ?? __DIR__ . '/../docs/API.md';

if (!is_file('artisan')) {
    fwrite(STDERR, "Run this from the root of the Laravel application (no artisan file here).\n");
    exit(2);
}
if (!is_file($docPath)) {
    fwrite(STDERR, "API documentation not found: $docPath\n");
    exit(2);
}

$json = shell_exec('php artisan route:list --json 2>/dev/null');
$routes = json_decode((string) $json, true);
if (!is_array($routes)) {
    fwrite(STDERR, "Could not read the routes with 'php artisan route:list --json'.\n");
    exit(2);
}

// Core routes below /api, as "METHOD /api/path"
$actual = [];
foreach ($routes as $route) {
    $uri = '/' . ltrim($route['uri'] ?? '', '/');
    $action = $route['action'] ?? '';
    if (!str_starts_with($uri, '/api/') || !str_starts_with($action, 'Yarm\\Yarm\\')) {
        continue;
    }
    foreach (explode('|', $route['method'] ?? '') as $method) {
        if ($method !== 'HEAD' && $method !== '') {
            $actual["$method $uri"] = true;
        }
    }
}

// Documented routes, read only from the "Endpoint overview" section (which
// contains the "Internal routes" table): cells like `GET` | `/api/...` or
// `GET /api/...`
$doc = file_get_contents($docPath);
if (!preg_match('/^## Endpoint overview\n(.*?)(?=^## )/ms', $doc, $section)) {
    fwrite(STDERR, "No '## Endpoint overview' section found in $docPath\n");
    exit(2);
}
$doc = $section[1];
preg_match_all('/`(GET|POST|PUT|PATCH|DELETE)`\s*\|\s*`(\/api\/[^`]+)`/', $doc, $public, PREG_SET_ORDER);
preg_match_all('/`(GET|POST|PUT|PATCH|DELETE) (\/api\/[^`]+)`/', $doc, $internal, PREG_SET_ORDER);
$documented = [];
foreach (array_merge($public, $internal) as $match) {
    $documented["{$match[1]} {$match[2]}"] = true;
}

$undocumented = array_diff_key($actual, $documented);
$missing = array_diff_key($documented, $actual);
ksort($undocumented);
ksort($missing);

printf("Core /api routes: %d, documented: %d\n", count($actual), count($documented));
foreach (array_keys($undocumented) as $route) {
    echo "NOT DOCUMENTED: $route\n";
}
foreach (array_keys($missing) as $route) {
    echo "DOCUMENTED BUT MISSING: $route\n";
}

if ($undocumented || $missing) {
    exit(1);
}
echo "OK: every Core /api route is documented, and every documented route exists.\n";
exit(0);
