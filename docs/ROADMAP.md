# BlackCat Monitoring – Roadmap

## Stage 1 – Dev Stack ✅
- CLI discovery via `blackcat-cli.json` + builtin `blackcat monitoring ...`.
- Ship docker-compose dev stack skeleton (under `stack/`).
- Add operator readiness checks (via `blackcat doctor` / `blackcat monitoring doctor`):
  - Grafana/Loki endpoints respond, health checks pass.
  - promtail is scraping expected targets.
  - exporters `/metrics` endpoints are reachable and non-empty.

## Stage 2 – Helm/Terraform (planned)
- Publish Helm chart + Terraform modules.

## Stage 3 – Runbooks & Alerts
- Runbook templates, alert routing tied to governance/security.
- Trust-kernel dashboards/alerts:
  - `stack/dev/trust-exporter.php` + Prometheus scrape job,
  - `provisioning/grafana/dashboards/trust-kernel.json`,
  - `monitoring/trust_alerts.yml` (configured/untrusted/stale, RPC quorum, tx-outbox backlog).

## Stage 4 – Cross-Ecosystem Automation
- Wire blackcat-monitoring services into installer/orchestrator pipelines for push-button deployments.
- Expand contract tests covering dependencies listed in ECOSYSTEM.md.
- Publish metrics/controls so observability, security, and governance repos can reason about blackcat-monitoring automatically.

## Stage 5 – Continuous AI Augmentation
- Ship AI-ready manifests/tutorials enabling GPT installers to compose blackcat-monitoring stacks autonomously.
- Add self-healing + policy feedback loops leveraging blackcat-agent, blackcat-governance, and marketplace signals.
- Feed anonymized adoption data to blackcat-usage and reward contributors via blackcat-payout.
