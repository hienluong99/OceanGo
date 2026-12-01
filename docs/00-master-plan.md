# OceanGo — Maritime Fleet, Voyage & Crew Management Blueprint

> **Vision:** Hệ thống quản trị Vận tải biển & Thuyền viên (Maritime ERP) từ cơ bản đến chuyên sâu, phát triển **100% Local-First với LocalStack** (giả lập AWS), hoàn thiện **Web ERP trước** rồi mở rộng sang **Mobile App Offline-First** cho thuyền viên trên biển.

---

## 1. Chiến lược Công nghệ & Kiến trúc

| Thành phần | Công nghệ | Vai trò |
| :--- | :--- | :--- |
| **Core Business API** | Laravel 11/12 (PHP 8.3+) | Modular Monolith: Master Data, Crewing, Fleet, Payroll, Voyage, Laytime |
| **Web Portal** | Next.js (TypeScript) + MapLibre GL | Shore Office ERP & Vessel Master Portal |
| **Realtime & Sync Gateway** | Node.js (Fastify/NestJS) + WebSocket | WebSocket Push + Delta Sync (Gzip, Outbox, Idempotency) cho Mobile App |
| **AIS & Geofencing** | Go (Golang) | AIS/NMEA Stream, Batch Insert, PostGIS Geofencing (ECA, HRA, Port) |
| **AI & Analytics** | Python (FastAPI) | OCR Chứng chỉ (PaddleOCR local / AWS Textract cloud), IMO CII & Smart Matching |
| **Seafarer Mobile App** | React Native (Expo) + SQLite | Ví hồ sơ Offline, chấm giờ nghỉ MLC 2006, Near-Miss, đồng bộ vệ tinh yếu |
| **Local Cloud AWS** | LocalStack | Giả lập S3, SQS, EventBridge, SES chuẩn AWS SDK tại `localhost:4566` |
| **Database & Cache** | PostgreSQL 16 (PostGIS + TimescaleDB) + Redis | ACID Relational, Spatial Polygons, Time-Series AIS/Noon Reports |

---

## 2. Lộ trình 9 Phase

### Chặng A: Hệ thống Web & Backend Nền tảng (100% LocalStack)
- **Phase 0:** Hạ tầng Docker, LocalStack (S3, SQS, EventBridge, SES), PostgreSQL (PostGIS + TimescaleDB), Auth & Master Data (UN/LOCODE, Ranks, Flags, Vessel Types, STCW Cert Types).
- **Phase 1:** Hồ sơ Thuyền viên & Chứng chỉ STCW (S3 Presigned URL, Versioning, Cảnh báo hết hạn 90/60/30 ngày qua SQS/SES).
- **Phase 2:** Quản lý Đội tàu & Định biên An toàn (Vessel Particulars, MSMC, Compliance Matrix Rule Engine).
- **Phase 3:** Lập kế hoạch Thay thuyền viên & Hợp đồng (Rotation Gantt, Pre-joining Checklist, SEA MLC 2006, IMO FAL Form 5).
- **Phase 4:** Lương Thuyền viên & Tuân thủ MLC 2006 (Wage Scale, Pro-rata, War Risk Bonus, Allotment, CTM, Rest Hours 10h/24h & 77h/7d Sliding Window).
- **Phase 5:** Khai thác Tàu & Vận chuyển biển (Voyage, Port Call, SOF, B/L, PDA/FDA, Laytime & Demurrage/Despatch, TCE, Noon Report & Bunker ROB).
- **Phase 6:** AIS Tracking (Go + Simulator + PostGIS Geofencing ECA/HRA) & AI/CII (Python OCR + CII Grade A–E).

### Chặng B: Seafarer Mobile App (Online + Offline-First)
- **Phase 7:** Offline Core & Ví Hồ sơ Số trên Biển (`expo-sqlite`, Encrypted File Vault, nén ảnh <300KB, QR Verification).
- **Phase 8:** Tác nghiệp Trên Biển & Sync Engine (Chấm giờ nghỉ offline + Local MLC Validator, Payslip/CTM, Near-Miss, Outbox + Cursor Delta Sync + Low-Data Satellite Mode).

### Chặng C: Production Cloud (Tùy chọn)
- **Phase 9:** Chuyển đổi Terraform/CDK từ LocalStack sang AWS thật (ECS Fargate, RDS Postgres, S3, SQS, EventBridge, SES, Textract).
