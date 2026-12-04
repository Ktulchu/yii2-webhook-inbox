<?php
declare(strict_types=1);

namespace Ktulchu\Yii2WebhookInbox;

use InvalidArgumentException;
use yii\db\Connection;
use yii\db\Exception;

final class Inbox
{
    private readonly Database $db;

    public function __construct(Connection $connection, private readonly int $maxBodyBytes = 262144)
    {
        if ($maxBodyBytes < 1 || $maxBodyBytes > 16777216) {
            throw new InvalidArgumentException('Invalid maximum body size');
        }
        $this->db = new Database($connection);
    }

    /** Call only after provider authentication. Returns accepted, duplicate or conflict. */
    public function receive(string $source, string $eventId, string $rawBody): string
    {
        if ($source === '' || strlen($source) > 64 || $eventId === '' || strlen($eventId) > 200) {
            throw new InvalidArgumentException('Invalid source or event identifier byte length');
        }
        if (strlen($rawBody) > $this->maxBodyBytes) {
            throw new InvalidArgumentException('Body is too large');
        }
        $this->db->assertIdle();
        $hash = hash('sha256', $rawBody);
        try {
            $this->db->insert($source, $eventId, $rawBody, $hash);
            return 'accepted';
        } catch (Exception $error) {
            // Do not suppress truncation, connectivity errors, deadlocks or other integrity violations.
            if ((int) ($error->errorInfo[1] ?? 0) !== 1062) {
                throw $error;
            }
        }
        $row = $this->db->one(
            'SELECT payload_sha256 FROM {{%webhook_inbox}} WHERE source = :source AND event_id = :event_id',
            [':source' => $source, ':event_id' => $eventId]
        );
        if ($row === null) {
            throw new \RuntimeException('Duplicate key reported without a matching event');
        }
        return hash_equals($row['payload_sha256'], $hash) ? 'duplicate' : 'conflict';
    }
}
