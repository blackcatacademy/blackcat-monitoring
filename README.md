# BlackCat Monitoring

Ops/monitoring assets for the BlackCat ecosystem: Terraform/Kubernetes manifests, Prometheus rules, Grafana dashboards, and dev stacks.

This repo is intentionally **optional**. Runtime repos should not ship ops tooling directly; `blackcat-cli` is the single source of truth for CLI behavior.

## Layout

- `infra/` – Terraform modules for provisioning monitoring stack components.
- `k8s/` – Raw Kubernetes manifests (Grafana provisioning, PrometheusRule alerts).
- `monitoring/` – Prometheus/Alertmanager configs (bench SLO rules, routing templates).
- `provisioning/` – Grafana dashboards and other bootstrap assets.
- `stack/` – Local dev stack definitions (Docker Compose).
- `bench/` – Benchmark helpers (workers/plots) + Prometheus exporter for CSV results.

## TrustKernel visibility

When a runtime config includes `trust.web3`, the dev stack can also expose TrustKernel health via `trust-exporter`:
- strict/warn enforcement (derived from on-chain policy hash),
- `trusted_now` / `read_allowed` / `write_allowed`,
- RPC quorum health,
- tx-outbox backlog (relayer queue),
- audit-chain head freshness (when configured).

## CLI

`blackcat-monitoring` exposes a `blackcat-cli` manifest (`blackcat-cli.json`) and relies on the builtin command:

```bash
blackcat monitoring stack info
blackcat monitoring stack up --pull
blackcat monitoring stack status
blackcat monitoring stack down

# doctor checks (runtime config + stack endpoints when reachable)
blackcat verify

# Kubernetes manifests
blackcat monitoring k8s list
blackcat monitoring k8s validate
blackcat monitoring k8s diff --namespace=observability
blackcat monitoring k8s apply --namespace=observability

# Terraform helper (runs inside infra/terraform)
blackcat monitoring infra info
blackcat monitoring infra init
blackcat monitoring infra plan
blackcat monitoring infra apply --auto-approve

# Grafana dashboards
blackcat monitoring provisioning list
blackcat monitoring provisioning print bench.json > bench.json
```
