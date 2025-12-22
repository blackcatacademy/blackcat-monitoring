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
 * Config (preferred):
 *   /etc/blackcat/config.runtime.json (observability.storage_dir)
 *
 * Source:
 *   /opt/blackcat-observability/src
 */

$path = (string)parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH);

if ($path !== '/metrics') {
    header('Content-Type: text/plain; charset=utf-8');
    echo "# BlackCat Observability exporter\n";
    echo "# Endpoint: /metrics\n";
    echo "# Config: /etc/blackcat/config.runtime.json (observability.storage_dir)\n";
    exit(0);
}

$storageDir = '/var/log/blackcat/observability';
$src = '/opt/blackcat-observability/src';

if (!is_dir($src)) {
    http_response_code(500);
    header('Content-Type: text/plain; charset=utf-8');
    echo "Missing BlackCat Observability source dir: {$src}\n";
    exit(1);
}

tryLoadRuntimeConfigIntoStorageDir($storageDir);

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
    $payload = BlackCat\Observability\Export\PrometheusTextExporter::export($metrics, true);
} catch (Throwable $e) {
    http_response_code(500);
    header('Content-Type: text/plain; charset=utf-8');
    echo "Exporter error: " . $e->getMessage() . "\n";
    exit(1);
}

header('Content-Type: text/plain; version=0.0.4; charset=utf-8');
echo $payload;

function tryLoadRuntimeConfigIntoStorageDir(string &$storageDir): void
{
    $configSrc = '/opt/blackcat-config/src';
    $autoload = $configSrc . '/autoload.php';
    if (!is_file($autoload)) {
        return;
    }

    require_once $autoload;

    if (!class_exists(\BlackCat\Config\Runtime\Config::class)) {
        return;
    }

    try {
        \BlackCat\Config\Runtime\Config::tryInitFromFirstAvailableJsonFile();
    } catch (Throwable $e) {
        http_response_code(500);
        header('Content-Type: text/plain; charset=utf-8');
        echo "Invalid runtime config: " . $e->getMessage() . "\n";
        exit(1);
    }

    if (!\BlackCat\Config\Runtime\Config::isInitialized()) {
        return;
    }

    $raw = \BlackCat\Config\Runtime\Config::get('observability.storage_dir', '');
    if (!is_string($raw) || trim($raw) === '') {
        http_response_code(500);
        header('Content-Type: text/plain; charset=utf-8');
        echo "Missing required runtime config key: observability.storage_dir\n";
        exit(1);
    }

    $storageDir = trim($raw);
}
