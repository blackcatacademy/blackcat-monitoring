# BlackCat Monitoring (Ops)

Repo pro provozní skripty, docker-compose stacky, Terraform/Helm templaty a runbooky pro Production monitoring. Staví na `blackcat-observability`, `blackcat-analytics`, `blackcat-security`, `blackcat-governance`.

Obsahovat bude:
- docker compose stack (Prometheus, Grafana, Loki, Tempo, ClickHouse)
- Helm chart pro Kubernetes
- Runbooky (`docs/runbooks/*.md`) + CLI (`bc ops ...`)
- alert templates a incident response playbooky (navázané na governance)

## CLI

```bash
php bin/ops help
php bin/ops stack:info
```

CLI je zatím jednoduchý skeleton, který popisuje plánovaný stack. V budoucnu spustí docker-compose/Helm deployment.
