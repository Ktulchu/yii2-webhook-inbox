<?php
declare(strict_types=1);

namespace Ktulchu\Yii2WebhookInbox;

use InvalidArgumentException;
use LogicException;
use Throwable;
use yii\db\Connection;
use yii\db\Exception;

final class Worker
{
    private readonly Database $db;
    private ?ClaimStrategy $strategy;

    public function __construct(
        Connection $connection,
        private readonly EventHandler $handler,
        private readonly int $maxAttempts = 3,
        ?ClaimStrategy $strategy = null
    ) {
        if ($maxAttempts < 1 || $maxAttempts > 20) {
            throw new InvalidArgumentException('maxAttempts must be between 1 and 20');
        }
        $this->db = new Database($connection);
        $this->strategy = $strategy;
    }

    private function strategy(): ClaimStrategy
    {
        if ($this->strategy !== null) {
            return $this->strategy;
        }
        $version = (string) $this->db->one('SELECT VERSION() AS version')['version'];
        if (stripos($version, 'MariaDB') !== false || !preg_match('/^(5\.[67]|8\.\d+)\.\d+/', $version)) {
            throw new LogicException('Unsupported server version: use MySQL 5.6, 5.7 or 8.x');
        }
        return $this->strategy = version_compare($version, '8.0.1', '>=')
            ? new SkipLockedClaimStrategy() : new LegacyClaimStrategy();
    }

    /** True if one event was handled or a handler failure was durably recorded. */
    public function runOnce(): bool
    {
        return $this->db->connection->useMaster(function (Connection $connection): bool {
            $this->db->assertIdle();
            $strategy = $this->strategy();
            $tx = $connection->beginTransaction();
            try {
                $row = $strategy->claim($this->db);
                if ($row === null) {
                    $tx->commit();
                    return false;
                }
                $event = [
                    'id' => (string) $row['id'], 'source' => $row['source'],
                    'event_id' => $row['event_id'], 'payload' => $row['payload'],
                    'attempts' => (int) $row['attempts'],
                ];
                $this->db->execute('SAVEPOINT webhook_before_handler');
                try {
                    $this->handler->handle($connection, $event);
                } catch (Throwable $error) {
                    // MySQL may have rolled back the entire transaction (e.g. deadlock).
                    // Never write a retry in autocommit after losing the event lock.
                    if (!$this->db->active() || $connection->getTransaction() !== $tx || $tx->getLevel() !== 1 ||
                        ($error instanceof Exception && (int) ($error->errorInfo[1] ?? 0) === 1213)) {
                        throw $error;
                    }
                    $this->db->execute('ROLLBACK TO SAVEPOINT webhook_before_handler');
                    $attempt = $event['attempts'] + 1;
                    $failed = $attempt >= $this->maxAttempts;
                    $this->db->execute(
                        'UPDATE {{%webhook_inbox}} SET status = :status, attempts = :attempt,
                         available_at = TIMESTAMPADD(SECOND, :delay, UTC_TIMESTAMP(6)),
                         last_error = :error WHERE id = :id',
                        [':status' => $failed ? 'failed' : 'pending', ':attempt' => $attempt,
                         ':delay' => $failed ? 0 : min(3600, 2 ** $attempt),
                         ':error' => substr(get_class($error), 0, 255), ':id' => $event['id']]
                    );
                    $tx->commit();
                    return true;
                }
                if (!$this->db->active() || $connection->getTransaction() !== $tx || $tx->getLevel() !== 1) {
                    throw new LogicException('Handler must preserve the worker transaction');
                }
                $this->db->execute(
                    "UPDATE {{%webhook_inbox}} SET status = 'done', attempts = attempts + 1,
                     processed_at = UTC_TIMESTAMP(6), last_error = NULL WHERE id = :id",
                    [':id' => $event['id']]
                );
                $tx->commit();
                return true;
            } catch (Throwable $error) {
                // Yii transaction bookkeeping must also be reset after a server rollback.
                // Discard the connection if cleanup is unsuccessful.
                try {
                    while ($tx->getIsActive()) {
                        $tx->rollBack();
                    }
                } catch (Throwable $cleanup) {
                    $connection->close();
                }
                throw $error;
            }
        });
    }
}
