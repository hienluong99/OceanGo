# OceanGo — System Architecture & Engineering Patterns

## 1. High-Level Local-First Architecture

```mermaid
flowchart TB
    subgraph CLIENTS["1. Client Layer"]
        WEB["Next.js Web Portal (TypeScript + MapLibre GL)"]
        MOBILE["React Native Expo App (SQLite + Encrypted Vault)"]
    end

    subgraph EDGE["2. Edge & Sync Gateway"]
        NGINX["Nginx Reverse Proxy"]
        SYNC["Node.js Sync & Realtime Gateway (Fastify + WS + Gzip Delta)"]
    end

    subgraph SERVICES["3. Application & Domain Services"]
        LARAVEL["Laravel Core ERP (Modular Monolith)"]
        GO["Go AIS Telemetry Engine (NMEA + Geofencing)"]
        PY["Python Maritime AI (FastAPI + PaddleOCR/Textract + CII)"]
    end

    subgraph CLOUD["4. LocalStack (AWS Local at localhost:4566)"]
        S3["S3 (Presigned URLs)"]
        EB["EventBridge (Domain Event Bus)"]
        SQS["SQS (ocr-jobs, cert-expiry, ais-events)"]
        SES["SES + Mailpit"]
    end

    subgraph DATA["5. Data Layer"]
        PG["PostgreSQL 16 + PostGIS + TimescaleDB"]
        REDIS["Redis 7"]
    end

    WEB --> NGINX --> LARAVEL
    WEB <--> SYNC
    MOBILE <--> SYNC
    WEB -.-> S3
    MOBILE -.-> S3
    SYNC <--> REDIS
    SYNC --> LARAVEL
    GO --> PG
    GO --> EB --> SQS --> LARAVEL
    SQS --> PY --> LARAVEL
    LARAVEL <--> PG
    LARAVEL <--> REDIS
    LARAVEL --> S3
    LARAVEL --> SQS
    LARAVEL --> SES
```

## 2. Core Engineering Patterns
- **Modular Monolith (DDD-lite):** Code trong `apps/core-api/app/Domains/{MasterData,Crewing,Fleet,Rotation,Payroll,Voyage}`.
- **Event-Driven Architecture:** Go / Python / Laravel giao tiếp bất đồng bộ qua `LocalStack EventBridge -> SQS`.
- **Direct-to-S3 Presigned URLs:** Bảo mật tài liệu cá nhân và giảm tải cho PHP server.
- **Adapter Pattern (OCR):** Local dùng `PaddleOCR` miễn phí, lên AWS đổi sang `AWS Textract` qua env flag.
- **Offline-First Mobile (Outbox + Delta Sync):** SQLite + Idempotency Key (UUID) + Gzip + Low-Data Satellite Mode.
- **Shared Contracts:** Thuật toán kiểm tra giờ nghỉ MLC 2006 viết 1 lần ở `packages/shared-contracts` dùng chung cho Web, Node và Mobile.
