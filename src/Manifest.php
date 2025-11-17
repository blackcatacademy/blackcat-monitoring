<?php

declare(strict_types=1);

namespace BlackCat\Monitoring;

/**
 * Auto-generated descriptor stub to anchor blackcat-monitoring source tree.
 * Populate orchestrators/services per docs/ROADMAP.md.
 */
final class Manifest
{
    public const REPOSITORY = 'blackcat-monitoring';

    public static function describe(): array
    {
        return [
            'repository' => self::REPOSITORY,
            'role' => 'Ops monitoring stack.',
            'integrations' => 'CLI (`bin/ops`) describes dev stack; future Docker/Helm configs, runbooks, alerting tied to observability/governance.',
            'status' => 'bootstrap',
        ];
    }
}
