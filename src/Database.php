<?php
declare(strict_types=1);

namespace Ktulchu\Yii2WebhookInbox;

use LogicException;
use PDO;
use yii\db\Connection;

/** The host owns the Yii connection; all critical reads use its master. */
final class Database
{
    public function __construct(public readonly Connection $connection)
    {
        if ($connection->getDriverName() !== 'mysql') {
            throw new \InvalidArgumentException('A MySQL Yii2 connection is required');
        }
    }

    public function assertIdle(): void
    {
        if ($this->connection->getTransaction() !== null || $this->active()) {
            throw new LogicException('An idle connection is required');
        }
        if ((int) $this->one('SELECT @@autocommit AS enabled')['enabled'] !== 1) {
            throw new LogicException('The connection must use autocommit outside transactions');
        }
    }

    public function active(): bool
    {
        return $this->connection->getMasterPdo()->inTransaction();
    }

    public function one(string $sql, array $params = []): ?array
    {
        return $this->connection->useMaster(static function (Connection $db) use ($sql, $params): ?array {
            $row = $db->createCommand($sql, $params)->noCache()->queryOne();
            return $row === false ? null : $row;
        });
    }

    public function execute(string $sql, array $params = []): int
    {
        return $this->connection->useMaster(static fn (Connection $db): int =>
            $db->createCommand($sql, $params)->execute());
    }

    public function insert(string $source, string $eventId, string $body, string $hash): void
    {
        $this->connection->useMaster(static function (Connection $db) use ($source, $eventId, $body, $hash): void {
            $db->createCommand(
                'INSERT INTO {{%webhook_inbox}} (source, event_id, payload, payload_sha256, status, attempts, available_at, created_at)
                 VALUES (:source, :event_id, :payload, :hash, \'pending\', 0, UTC_TIMESTAMP(6), UTC_TIMESTAMP(6))',
                [':source' => $source, ':event_id' => $eventId, ':hash' => $hash]
            )->bindValue(':payload', $body, PDO::PARAM_LOB)->execute();
        });
    }
}
