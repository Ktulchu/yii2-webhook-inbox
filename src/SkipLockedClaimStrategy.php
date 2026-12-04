<?php
declare(strict_types=1);

namespace Ktulchu\Yii2WebhookInbox;

final class SkipLockedClaimStrategy implements ClaimStrategy
{
    public function claim(Database $db): ?array
    {
        return $db->one(
            "SELECT id, source, event_id, payload, attempts FROM {{%webhook_inbox}}
             WHERE status = 'pending' AND available_at <= UTC_TIMESTAMP(6)
             ORDER BY available_at, id LIMIT 1 FOR UPDATE SKIP LOCKED"
        );
    }
}
