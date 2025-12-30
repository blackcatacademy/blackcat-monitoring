<?php
declare(strict_types=1);

/**
 * Tiny Prometheus exporter for BlackCat TrustKernel status.
 *
 * Run (example):
 *   php -S 0.0.0.0:9466 blackcat-monitoring/stack/dev/trust-exporter.php
 *
 * Scrape:
 *   GET /metrics
 *
 * Config (preferred):
 *   /etc/blackcat/config.runtime.json
 *   - trust.web3.* (required to be "configured")
 *   - trust.web3.tx_outbox_dir (optional metrics)
 *   - trust.audit.dir (optional metrics)
 *
 * Source:
 *   /opt/blackcat-core (vendor autoload)
 *   /opt/blackcat-config/src (runtime config)
 */

$path = (string) parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH);

if ($path !== '/metrics') {
    header('Content-Type: text/plain; charset=utf-8');
    echo "# BlackCat TrustKernel exporter\n";
    echo "# Endpoint: /metrics\n";
    echo "# Config: /etc/blackcat/config.runtime.json\n";
    exit(0);
}

$coreRoot = '/opt/blackcat-core';
$coreAutoload = $coreRoot . '/vendor/autoload.php';
if (!is_file($coreAutoload)) {
    http_response_code(500);
    header('Content-Type: text/plain; charset=utf-8');
    echo "Missing blackcat-core autoload: {$coreAutoload}\n";
    exit(1);
}

// Load blackcat-config runtime config (if present).
$configSrc = '/opt/blackcat-config/src';
$configAutoload = $configSrc . '/autoload.php';
if (is_file($configAutoload)) {
    require_once $configAutoload;
}

require_once $coreAutoload;

$now = time();

$metrics = [];
$metrics['blackcat_trust_exporter_ok'] = [
    'help' => 'Exporter process is alive.',
    'type' => 'gauge',
    'samples' => [
        ['labels' => [], 'value' => 1.0],
    ],
];

$configured = false;
$status = null;
$controller = null;
$errors = null;

try {
    if (class_exists(\BlackCat\Core\TrustKernel\TrustKernelBootstrap::class)) {
        $kernel = \BlackCat\Core\TrustKernel\TrustKernelBootstrap::bootIfConfiguredFromBlackCatConfig();
        if ($kernel !== null) {
            $configured = true;
            $controller = $kernel->instanceControllerAddress();
            $status = $kernel->check();
        }
    }
} catch (\Throwable $e) {
    $configured = true; // configured enough to attempt bootstrap
    $errors = $e->getMessage();
}

$metrics['blackcat_trust_configured'] = [
    'help' => 'TrustKernel is configured (trust.web3 present in runtime config).',
    'type' => 'gauge',
    'samples' => [
        ['labels' => [], 'value' => $configured ? 1.0 : 0.0],
    ],
];

if ($controller !== null && preg_match('/^0x[a-fA-F0-9]{40}$/', $controller) === 1) {
    $metrics['blackcat_trust_instance_controller'] = [
        'help' => 'Info label for the per-install InstanceController address.',
        'type' => 'gauge',
        'samples' => [
            ['labels' => ['controller' => $controller], 'value' => 1.0],
        ],
    ];
}

if ($errors !== null) {
    $metrics['blackcat_trust_exporter_error'] = [
        'help' => 'Exporter error flag (1 when last check threw).',
        'type' => 'gauge',
        'samples' => [
            ['labels' => [], 'value' => 1.0],
        ],
    ];
    $metrics['blackcat_trust_exporter_error_info'] = [
        'help' => 'Exporter error info label (truncated).',
        'type' => 'gauge',
        'samples' => [
            ['labels' => ['message' => truncateLabel($errors, 180)], 'value' => 1.0],
        ],
    ];
} else {
    $metrics['blackcat_trust_exporter_error'] = [
        'help' => 'Exporter error flag (1 when last check threw).',
        'type' => 'gauge',
        'samples' => [
            ['labels' => [], 'value' => 0.0],
        ],
    ];
}

if ($status instanceof \BlackCat\Core\TrustKernel\TrustKernelStatus) {
    $m = $status->toMonitorArray();

    $baseLabels = [
        'enforcement' => $m['enforcement'],
        'mode' => $m['mode'],
    ];
    if (is_string($controller) && $controller !== '') {
        $baseLabels['controller'] = $controller;
    }

    $metrics['blackcat_trust_trusted_now'] = metricGauge('blackcat_trust_trusted_now', 'TrustKernel trusted_now (1=trusted).', [
        ['labels' => $baseLabels, 'value' => $m['trusted_now'] ? 1.0 : 0.0],
    ]);
    $metrics['blackcat_trust_read_allowed'] = metricGauge('blackcat_trust_read_allowed', 'TrustKernel read_allowed (1=allowed).', [
        ['labels' => $baseLabels, 'value' => $m['read_allowed'] ? 1.0 : 0.0],
    ]);
    $metrics['blackcat_trust_write_allowed'] = metricGauge('blackcat_trust_write_allowed', 'TrustKernel write_allowed (1=allowed).', [
        ['labels' => $baseLabels, 'value' => $m['write_allowed'] ? 1.0 : 0.0],
    ]);
    $metrics['blackcat_trust_rpc_ok_now'] = metricGauge('blackcat_trust_rpc_ok_now', 'TrustKernel rpc_ok_now (1=quorum ok).', [
        ['labels' => $baseLabels, 'value' => $m['rpc_ok_now'] ? 1.0 : 0.0],
    ]);
    $metrics['blackcat_trust_paused'] = metricGauge('blackcat_trust_paused', 'InstanceController paused flag (1=paused).', [
        ['labels' => $baseLabels, 'value' => $m['paused'] ? 1.0 : 0.0],
    ]);
    $metrics['blackcat_trust_checked_at'] = metricGauge('blackcat_trust_checked_at', 'Unix timestamp of the last TrustKernel check (this scrape).', [
        ['labels' => $baseLabels, 'value' => (float) $m['checked_at']],
    ]);
    $metrics['blackcat_trust_last_ok_at'] = metricGauge('blackcat_trust_last_ok_at', 'Unix timestamp of last known OK state (persisted).', [
        ['labels' => $baseLabels, 'value' => (float) ($m['last_ok_at'] ?? 0)],
    ]);
    $lastOk = (int) ($m['last_ok_at'] ?? 0);
    $age = $lastOk > 0 ? max(0, $now - $lastOk) : 0;
    $metrics['blackcat_trust_last_ok_age_sec'] = metricGauge('blackcat_trust_last_ok_age_sec', 'Seconds since last known OK state (0 when unknown).', [
        ['labels' => $baseLabels, 'value' => (float) $age],
    ]);
    $metrics['blackcat_trust_max_stale_sec'] = metricGauge('blackcat_trust_max_stale_sec', 'TrustKernel max_stale_sec (strict fail-closed threshold).', [
        ['labels' => $baseLabels, 'value' => (float) $m['max_stale_sec']],
    ]);
    $metrics['blackcat_trust_error_codes_total'] = metricGauge('blackcat_trust_error_codes_total', 'Count of current TrustKernel error codes.', [
        ['labels' => $baseLabels, 'value' => (float) count($m['error_codes'] ?? [])],
    ]);

    foreach (($m['error_codes'] ?? []) as $code) {
        if (!is_string($code) || $code === '') {
            continue;
        }
        $metrics['blackcat_trust_error_code_present'] = $metrics['blackcat_trust_error_code_present'] ?? metricGauge(
            'blackcat_trust_error_code_present',
            'Per-code marker (1 when present in current error_codes).',
            []
        );
        $metrics['blackcat_trust_error_code_present']['samples'][] = [
            'labels' => $baseLabels + ['code' => $code],
            'value' => 1.0,
        ];
    }
}

// Tx outbox metrics (optional).
try {
    $outbox = \BlackCat\Core\TrustKernel\TxOutbox::fromRuntimeConfigBestEffort();
    if ($outbox !== null) {
        $dir = $outbox->dir;
        [$txCount, $sigCount, $tmpCount, $bytes] = scanOutbox($dir);
        $metrics['blackcat_trust_tx_outbox_pending'] = metricGauge(
            'blackcat_trust_tx_outbox_pending',
            'Pending tx/sig intents in tx_outbox_dir.',
            [
                ['labels' => ['prefix' => 'tx'], 'value' => (float) $txCount],
                ['labels' => ['prefix' => 'sig'], 'value' => (float) $sigCount],
                ['labels' => ['prefix' => 'tmp'], 'value' => (float) $tmpCount],
                ['labels' => ['prefix' => 'all'], 'value' => (float) ($txCount + $sigCount)],
            ]
        );
        $metrics['blackcat_trust_tx_outbox_bytes'] = metricGauge(
            'blackcat_trust_tx_outbox_bytes',
            'Total bytes of queued tx/sig intent files (best-effort).',
            [
                ['labels' => [], 'value' => (float) $bytes],
            ]
        );
    }
} catch (\Throwable) {
    // Best-effort only (do not break the exporter).
}

// Audit chain metrics (optional).
try {
    $audit = \BlackCat\Core\TrustKernel\AuditChain::fromRuntimeConfigBestEffort();
    if ($audit !== null) {
        $head = $audit->head();
        $seq = (int) ($head['seq'] ?? 0);
        $updatedAt = (string) ($head['updated_at'] ?? '');
        $updatedTs = $updatedAt !== '' ? (int) (strtotime($updatedAt) ?: 0) : 0;
        $age = $updatedTs > 0 ? max(0, $now - $updatedTs) : 0;

        $metrics['blackcat_trust_audit_chain_seq'] = metricGauge(
            'blackcat_trust_audit_chain_seq',
            'AuditChain head seq (monotonic).',
            [
                ['labels' => [], 'value' => (float) $seq],
            ]
        );
        $metrics['blackcat_trust_audit_chain_head_age_sec'] = metricGauge(
            'blackcat_trust_audit_chain_head_age_sec',
            'Seconds since AuditChain head was updated (0 when unknown).',
            [
                ['labels' => [], 'value' => (float) $age],
            ]
        );
    }
} catch (\Throwable) {
    // Best-effort only.
}

header('Content-Type: text/plain; version=0.0.4; charset=utf-8');
echo renderPrometheus($metrics);

/**
 * @param array<string,array{help:string,type:string,samples:list<array{labels:array<string,string>,value:float}>}> $metrics
 */
function renderPrometheus(array $metrics): string
{
    ksort($metrics);

    $out = [];
    foreach ($metrics as $name => $def) {
        $help = $def['help'] ?? '';
        $type = $def['type'] ?? 'gauge';
        $samples = $def['samples'] ?? [];

        if (!is_string($help)) {
            $help = '';
        }
        if (!is_string($type) || $type === '') {
            $type = 'gauge';
        }

        $out[] = '# HELP ' . $name . ' ' . str_replace("\n", ' ', trim($help));
        $out[] = '# TYPE ' . $name . ' ' . $type;

        foreach ($samples as $sample) {
            $labels = $sample['labels'] ?? [];
            $value = (float) ($sample['value'] ?? 0.0);

            $labelStr = formatLabels($labels);
            $out[] = $labelStr !== '' ? ($name . '{' . $labelStr . '} ' . formatNumber($value)) : ($name . ' ' . formatNumber($value));
        }
    }

    return implode("\n", $out) . "\n";
}

/**
 * @param array<string,string> $labels
 */
function formatLabels(array $labels): string
{
    if ($labels === []) {
        return '';
    }

    ksort($labels);
    $pairs = [];
    foreach ($labels as $k => $v) {
        $k = preg_replace('~[^a-zA-Z0-9_]+~', '_', (string) $k) ?? '';
        if ($k === '') {
            continue;
        }
        if (!preg_match('~^[a-zA-Z_]~', $k)) {
            $k = 'label_' . $k;
        }
        $pairs[] = $k . '="' . escapeLabelValue((string) $v) . '"';
    }
    return implode(',', $pairs);
}

function escapeLabelValue(string $value): string
{
    $value = str_replace('\\', '\\\\', $value);
    $value = str_replace("\n", '\\n', $value);
    $value = str_replace('"', '\\"', $value);
    return $value;
}

function formatNumber(float $value): string
{
    $out = sprintf('%.10F', $value);
    $out = rtrim($out, '0');
    $out = rtrim($out, '.');
    return $out === '' ? '0' : $out;
}

/**
 * @param list<array{labels:array<string,string>,value:float}> $samples
 * @return array{help:string,type:string,samples:list<array{labels:array<string,string>,value:float}>}
 */
function metricGauge(string $name, string $help, array $samples): array
{
    return [
        'help' => $help,
        'type' => 'gauge',
        'samples' => $samples,
    ];
}

/**
 * @return array{0:int,1:int,2:int,3:int} txCount,sigCount,tmpCount,bytes
 */
function scanOutbox(string $dir): array
{
    $tx = 0;
    $sig = 0;
    $tmp = 0;
    $bytes = 0;

    $files = @scandir($dir);
    if (!is_array($files)) {
        return [0, 0, 0, 0];
    }

    foreach ($files as $name) {
        if (!is_string($name) || $name === '' || $name === '.' || $name === '..') {
            continue;
        }

        $path = $dir . DIRECTORY_SEPARATOR . $name;
        if (!is_file($path) || is_link($path)) {
            continue;
        }

        if (str_starts_with($name, 'tx.') && str_ends_with($name, '.json')) {
            $tx++;
        } elseif (str_starts_with($name, 'sig.') && str_ends_with($name, '.json')) {
            $sig++;
        } elseif (str_ends_with($name, '.tmp')) {
            $tmp++;
        }

        $size = @filesize($path);
        if (is_int($size) && $size > 0) {
            $bytes += $size;
        }
    }

    return [$tx, $sig, $tmp, $bytes];
}

function truncateLabel(string $value, int $maxBytes): string
{
    $value = preg_replace('/[\\x00-\\x1F\\x7F]/', ' ', $value) ?? '';
    $value = trim($value);
    if ($value === '') {
        return '';
    }
    if (strlen($value) <= $maxBytes) {
        return $value;
    }
    return substr($value, 0, $maxBytes - 3) . '...';
}

