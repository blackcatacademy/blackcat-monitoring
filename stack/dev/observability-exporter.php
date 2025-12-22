<?php
declare(strict_types=1);

/**
 * Tiny Prometheus exporter for BlackCat Observability local store (NDJSON).
 *
 * Run (example):
 *   php -S 0.0.0.0:9465 blackcat-monitoring/stack/dev/observability-exporter.php
 *
 * Scrape:
 *   GET /metrics
 *
 * Env:
 *   OBS_STORAGE_DIR=/path/to/store (contains events.ndjson + metrics.ndjson)
 *   BLACKCAT_OBSERVABILITY_SRC=/path/to/blackcat-observability/src
 *   OBS_NO_SERVICE_LABEL=1 (optional)
 */

$path = (string)parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH);

if ($path !== '/metrics') {
    header('Content-Type: text/plain; charset=utf-8');
    echo "# BlackCat Observability exporter\n";
    echo "# Endpoint: /metrics\n";
    echo "# Env: OBS_STORAGE_DIR, BLACKCAT_OBSERVABILITY_SRC\n";
    exit(0);
}

$storageDir = getenv('OBS_STORAGE_DIR') ?: '/var/log/blackcat/observability';
$src = getenv('BLACKCAT_OBSERVABILITY_SRC') ?: '/opt/blackcat-observability/src';
$noServiceLabel = getenv('OBS_NO_SERVICE_LABEL') === '1';

if (!is_dir($src)) {
    http_response_code(500);
    header('Content-Type: text/plain; charset=utf-8');
    echo "Missing BlackCat Observability source dir: {$src}\n";
    exit(1);
}

spl_autoload_register(static function (string $class) use ($src): void {
    $prefix = 'BlackCat\\Observability\\';
    if (strncmp($class, $prefix, strlen($prefix)) !== 0) {
        return;
    }
    $relative = substr($class, strlen($prefix));
    $file = rtrim($src, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR
        . str_replace('\\', DIRECTORY_SEPARATOR, $relative) . '.php';
    if (is_file($file)) {
        require $file;
    }
});

try {
    $store = new BlackCat\Observability\Storage\LocalStore($storageDir);
    $metrics = $store->metrics();
    $payload = BlackCat\Observability\Export\PrometheusTextExporter::export($metrics, !$noServiceLabel);
} catch (Throwable $e) {
    http_response_code(500);
    header('Content-Type: text/plain; charset=utf-8');
    echo "Exporter error: " . $e->getMessage() . "\n";
    exit(1);
}

header('Content-Type: text/plain; version=0.0.4; charset=utf-8');
echo $payload;

