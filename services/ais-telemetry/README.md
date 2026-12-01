# AIS Telemetry & Geofencing Engine (Phase 6)

Go (Golang) service for:
- High-throughput AIS / NMEA 0183 ingestion + Local AIS Simulator
- Batch insert into TimescaleDB hypertables
- PostGIS `ST_Contains` geofencing for ECA, HRA, and Port Anchorage zones
- Publishing domain events to LocalStack EventBridge
