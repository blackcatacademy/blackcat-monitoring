# BlackCat Monitoring

Ops/monitoring assets for the BlackCat ecosystem: Terraform/Kubernetes manifests, Prometheus rules, Grafana dashboards, and dev stacks.

This repo is intentionally **optional**. Runtime repos should not ship ops tooling directly; `blackcat-cli` is the single source of truth for CLI behavior.

## Layout

- `infra/` – Terraform modules for provisioning monitoring stack components.
- `k8s/` – Raw Kubernetes manifests (Grafana provisioning, PrometheusRule alerts).
- `monitoring/` – Prometheus/Alertmanager configs (bench SLO rules, routing templates).
- `provisioning/` – Grafana dashboards and other bootstrap assets.
- `stack/` – Local dev stack definitions (Docker Compose).

## CLI

`blackcat-monitoring` exposes a `blackcat-cli` manifest (`blackcat-cli.json`) and relies on the builtin command:

```bash
blackcat monitoring stack info
blackcat monitoring stack up --pull
blackcat monitoring stack status
blackcat monitoring stack down
```
