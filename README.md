# OceanGo

**Maritime Fleet, Voyage & Crew Management Platform** — Built Local-First with Docker & LocalStack (AWS emulation), transitioning from Shore Web ERP to Offline-First Seafarer Mobile App.

## Documentation
- [Master Plan & Roadmap](docs/00-master-plan.md)
- [System Architecture](docs/architecture/system-architecture.md)

## Monorepo Layout
```text
OceanGo/
├── apps/
│   ├── core-api/             # Laravel Core ERP (Modular Monolith)
│   ├── web/                  # Next.js Web Portal (TypeScript)
│   └── crew-mobile/          # React Native Expo Offline-First App (Phase 7+)
├── services/
│   ├── sync-gateway/         # Node.js Fastify WebSocket & Delta Sync Gateway
│   ├── ais-telemetry/        # Go AIS & PostGIS Geofencing Engine (Phase 6)
│   └── maritime-ai/          # Python FastAPI OCR & CII Analytics (Phase 6)
├── packages/
│   └── shared-contracts/     # Shared TypeScript types & MLC 2006 validator
├── infra/
│   ├── docker/               # Dockerfiles & Nginx/Postgres init scripts
│   └── localstack/           # Auto-provisioning for S3, SQS, EventBridge, SES
└── docs/                     # Blueprints, architecture & domain glossary
```

## Quick Start (Local Stack)
1. Copy `.env.example` to `.env`:
   ```bash
   cp .env.example .env
   ```
2. Start infrastructure (PostgreSQL+PostGIS+TimescaleDB, Redis, LocalStack, Mailpit):
   ```bash
   docker compose up -d
   ```
3. Verify LocalStack resources:
   - LocalStack Edge: `http://localhost:4566`
   - Mailpit Web UI: `http://localhost:8025`
   - PostgreSQL: `localhost:5432` (`oceango` / `oceango_secret`)
   - Redis: `localhost:6379`
