# Security

This package is published, but has not undergone an independent security audit. Report vulnerabilities privately to the repository maintainer (GitHub private vulnerability reporting if enabled). Do not publish credentials or customer payloads.

Authenticate each provider using its documented protocol before admission; impose HTTP size/rate limits. Provider-specific acknowledgment and event identity rules belong to the application. Payloads are stored unencrypted and may contain personal data. Restrict database access, configure retention, backups and monitoring. Do not send external requests, execute DDL, or change transaction state from a handler. Use InnoDB for all business effects and the same physical master connection.
