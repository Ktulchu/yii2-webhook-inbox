# Changelog

## 0.1.0 — 2026-12-04

- Initial release of the transactional webhook inbox for Yii2 and MySQL.
- Durable delivery intake with binary provider and event IDs, exact-body deduplication, and conflict detection.
- Yii2 migration and console worker with bounded retries, failed-event state, transactional handler effects and recovery after an interrupted worker.
- MySQL 8 uses `SKIP LOCKED`. MySQL 5.6 and 5.7 use a blocking claim.
- Documented migration routing with replicas and session-level READ COMMITTED for dedicated worker connections.
- PHP 8.2 and 8.4 CI matrix and independent Yii2 Basic acceptance on MySQL 5.6.51, 5.7.44, 8.0.46 and 8.4.13. See the [compatibility notes](README.md#compatibility).
