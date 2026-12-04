# Yii2 Webhook Inbox

Transactional webhook inbox for Yii2 and MySQL. It stores authenticated webhook deliveries, deduplicates them and runs application handlers in a database transaction.

Derived from [php-webhook-inbox](https://github.com/Ktulchu/php-webhook-inbox) (MIT). The PostgreSQL package remains independent. This package contains no business or payment-provider logic.

## Requirements

The Composer requirements are PHP `^8.2`, `ext-pdo`, `ext-pdo_mysql` and Yii2 `^2.0.53`. Use Oracle MySQL with InnoDB for the inbox and the tables modified by the handler. See [Compatibility](#compatibility) for the versions verified for this release. MySQL 5.6 and 5.7 are end-of-life. MariaDB is outside the compatibility matrix.

Use a Yii2 application with its asset repositories and Composer plugins configured, as in Yii2 Basic. Composer reads repository settings from the root application.

## Installation

When the package is indexed by Packagist, run this from your Yii2 application:

~~~sh
composer require ktulchu/yii2-webhook-inbox:^0.1
~~~

Until then, add the GitHub VCS repository to the application:

~~~sh
composer config repositories.webhook-inbox vcs https://github.com/Ktulchu/yii2-webhook-inbox.git
composer require ktulchu/yii2-webhook-inbox:^0.1
~~~

## Migrations

Add to the existing console application configuration (preserve other migration namespaces):

~~~php
'aliases' => [
    '@Ktulchu/Yii2WebhookInbox' => '@vendor/ktulchu/yii2-webhook-inbox/src',
],
'controllerMap' => [
    'migrate' => [
        'class' => yii\console\controllers\MigrateController::class,
        'migrationNamespaces' => ['Ktulchu\Yii2WebhookInbox\migrations'],
    ],
],
~~~

Run `php yii migrate/up`. If the application configures read replicas, point the migrate controller's `db` setting at a master-only connection with the same `tablePrefix` (for example, `'db' => 'dbMigration'`, with `dbMigration` configured against the primary without replicas). Yii reads the migration history while applying DDL to the primary. The migration honors Yii's table prefix and creates one InnoDB table. Its down operation deletes inbox history. MySQL DDL is not transactional.

## Receive

~~~php
use Ktulchu\Yii2WebhookInbox\Inbox;

$inbox = new Inbox(Yii::$app->db);
// Verify provider-specific authentication first, using exact request bytes.
// Extract the provider's stable event ID; source is trusted server configuration.
$result = $inbox->receive($source, $eventId, $rawBody);
~~~

accepted = durably inserted; duplicate = same source, event ID and exact raw body hash; conflict = same ID but different bytes. Map these outcomes to the provider's required HTTP response. Database errors must not be acknowledged as success. Do not call inside a transaction. Autocommit is required. IDs are binary and limited to 64/200 bytes. Default payload limit 256 KiB; the raw body is retained as a BLOB, including non-JSON data. Do not delete inbox rows while their deduplication window is active.

## Process

~~~php
use Ktulchu\Yii2WebhookInbox\EventHandler;
use Ktulchu\Yii2WebhookInbox\Worker;
use yii\db\Connection;

$handler = new class implements EventHandler {
    public function handle(Connection $db, array $event): void
    {
        $data = json_decode($event['payload'], true, 512, JSON_THROW_ON_ERROR);
        // Validate business fields. Update your own InnoDB tables via $db.
        // Do not call a remote service, change connection or manage transactions.
    }
};
$worker = new Worker(Yii::$app->db, $handler, 5);
$worker->runOnce();
~~~

For dedicated worker connections, configure session isolation before starting any transaction, for example on each connection open using Yii's `afterOpen` event:

~~~php
'on afterOpen' => static function ($event): void {
    $event->sender->createCommand('SET SESSION TRANSACTION ISOLATION LEVEL READ COMMITTED')->execute();
},
~~~

Use a dedicated master-only worker connection; ensure the handler uses that same connection for all database effects. This setting does not change the global server isolation level.

Configure a `Worker` instance under the `worker` property of `Ktulchu\Yii2WebhookInbox\console\WorkerController` in the host console `controllerMap` (for example, as `webhook-worker`). Run `php yii webhook-worker/run` continuously or `php yii webhook-worker/run 1` for one attempt. A supervisor should restart processes on infrastructure failures. For external side effects, use a transactional outbox with its own deduplication.

## Guarantees and limits

- Unique binary (source, event_id); only MySQL duplicate-key error 1062 is translated into a duplicate/conflict, after reading the master. No INSERT IGNORE.
- MySQL 8 uses SKIP LOCKED. MySQL 5.6/5.7 uses a single ordered blocking FOR UPDATE current read and can wait behind a worker holding the first eligible row. With REPEATABLE READ, either strategy can encounter deadlocks on the inbox readiness index during concurrent processing. Configure READ COMMITTED on dedicated worker connections and supervise worker restarts after deadlocks. The package uses the application's connection isolation setting.
- Claim, handler effects and acknowledgement share one transaction and physical master connection. The host must use transactional InnoDB tables. A crash before commit releases locks and rolls back effects; no durable processing lease is needed.
- Handler exceptions roll back to a savepoint and record a bounded retry (2^attempt seconds capped at one hour); after maxAttempts the row is failed. Only the exception class is retained, not potentially sensitive exception messages.
- Deadlocks and loss of the transaction are infrastructure failures; propagate them rather than writing a retry without the lock. A supervisor must retry. A lock timeout or transaction failure can prevent a retry counter update. There is no exactly-once promise for external effects, arbitrary handler code or an event admitted under different IDs.
- The worker owns its transaction, rejects nested/native transactions and routes queries to master without query cache. Do not invoke a handler that commits, uses DDL/nontransactional tables, or bypasses the connection contract.
- Authentication, provider-specific deduplication semantics, rate limiting, retention, dead-letter redrive and monitoring belong to the application. No HTTP controller with a generic signature protocol is exposed.

## Compatibility

| Verification | Environment |
|---|---|
| [GitHub Actions CI](https://github.com/Ktulchu/yii2-webhook-inbox/actions/workflows/ci.yml) | PHP 8.2 and 8.4 across the MySQL 5.6, 5.7, 8.0 and 8.4 matrix |
| [Independent integration and concurrency acceptance](https://github.com/Ktulchu/yii2-webhook-inbox/pull/1#issuecomment-7405716660) | Yii2 Basic 2.0.55 and PHP 8.2.36 on MySQL 5.6.51, 5.7.44, 8.0.46 and 8.4.13 |
| [Targeted installation and replication recheck](https://github.com/Ktulchu/yii2-webhook-inbox/pull/1#issuecomment-7405909540) | All four exact MySQL versions with real asynchronous replication, migration rollback and reapplication, and session isolation across worker reconnects |

The independent concurrency run submitted 100 identical requests and processed 1,000 unique events with three workers at both isolation levels on each MySQL version. It found no lost events or repeated business operations. REPEATABLE READ required retries after deadlocks. Results describe that test environment and workload.

## Development

Run `composer install`, `composer lint` and `composer test`. Integration tests require a dedicated disposable MySQL database because the suite drops its own tables. Set `INBOX_DSN`, `INBOX_USER` and `INBOX_PASSWORD`. The built-in concurrent tests use READ COMMITTED. The built-in deadlock test injects a driver exception. The independent acceptance exercised actual server deadlocks and lock wait timeouts.

## License

[MIT](LICENSE), with attribution to the original `php-webhook-inbox` project. See [third-party licenses](THIRD_PARTY_LICENSES.md) for the audited Yii2 Basic dependency set. Composer resolves dependencies separately for each application.
