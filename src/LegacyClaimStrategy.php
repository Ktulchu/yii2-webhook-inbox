<?php
declare(strict_types=1);

namespace Ktulchu\Yii2WebhookInbox;

final class LegacyClaimStrategy implements ClaimStrategy
{
    public function claim(Database $db): ?array
    {
        // A locking read works on MySQL 5.6/5.7. It may wait behind another worker.
        // Eligibility is evaluated by the current locking read, not a stale snapshot.
        // READ COMMITTED is recommended to minimize next-key/gap locks.
        return $db->one(
            "SELECT id, source, event_id, payload, attempts FROM {{%webhook_inbox}}
             WHERE status = 'pending' AND available_at <= UTC_TIMESTAMP(6)
             ORDER BY available_at, id LIMIT 1 FOR UPDATE"
        );
    }
}
