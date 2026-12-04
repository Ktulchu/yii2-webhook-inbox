<?php
declare(strict_types=1);

require dirname(__DIR__) . '/vendor/autoload.php';
require dirname(__DIR__) . '/vendor/yiisoft/yii2/Yii.php';

use Ktulchu\Yii2WebhookInbox\EventHandler;
use Ktulchu\Yii2WebhookInbox\Inbox;
use Ktulchu\Yii2WebhookInbox\Worker;
use Ktulchu\Yii2WebhookInbox\migrations\m261204_000001_create_webhook_inbox;
use yii\db\Connection;

function db(): Connection {
    $dsn = getenv('INBOX_DSN');
    if (!$dsn) {
        throw new RuntimeException('INBOX_DSN must point to a disposable database');
    }
    $connection = new Connection([
        'dsn' => $dsn, 'username' => getenv('INBOX_USER') ?: 'inbox',
        'password' => getenv('INBOX_PASSWORD') ?: 'inbox-test',
        'charset' => 'utf8mb4', 'tablePrefix' => 'test_',
        'enableQueryCache' => false,
    ]);
    $connection->createCommand('SET SESSION TRANSACTION ISOLATION LEVEL READ COMMITTED')->execute();
    return $connection;
}
function check(bool $condition, string $message): void {
    if (!$condition) {
        throw new RuntimeException($message);
    }
}
function handler(string $mode = 'ok'): EventHandler {
    return new class($mode) implements EventHandler {
        public function __construct(private string $mode) {}
        public function handle(Connection $db, array $event): void {
            $db->createCommand()->insert('test_effects', ['inbox_id' => $event['id']])->execute();
            if ($this->mode === 'nested') {
                $db->beginTransaction();
                throw new RuntimeException('nested transaction');
            }
            if ($this->mode === 'deadlock') {
                throw new yii\db\Exception('simulated deadlock error', ['40001', 1213, 'test']);
            }
            if ($this->mode === 'fail') {
                throw new RuntimeException('example secret must not be stored');
            }
            if ($this->mode === 'crash') {
                exit(73);
            }
            if ($this->mode === 'slow') {
                usleep(150000);
            }
        }
    };
}
function spawn(string $mode): array {
    $p = proc_open([PHP_BINARY, __FILE__, $mode], [0 => ['pipe','r'],1 => ['pipe','w'],2 => ['pipe','w']], $pipes);
    if (!is_resource($p)) {
        throw new RuntimeException('proc_open failed');
    }
    fclose($pipes[0]);
    return [$p, $pipes];
}
function collect(array $process, int $expected = 0): string {
    [$p, $pipes] = $process;
    $out = stream_get_contents($pipes[1]);
    $err = stream_get_contents($pipes[2]);
    fclose($pipes[1]);
    fclose($pipes[2]);
    $code = proc_close($p);
    check($code === $expected, 'Child exit ' . $code . ': ' . $err . $out);
    return trim($out);
}
$db = db();
new yii\console\Application(['id' => 'inbox-integration', 'basePath' => __DIR__, 'components' => ['db' => $db]]);
$mode = $argv[1] ?? '';
if ($mode === 'receive') {
    echo (new Inbox($db))->receive('parallel', 'same', 'data');
    exit(0);
}
if ($mode === 'work' || $mode === 'crash') {
    $worker = new Worker($db, handler($mode === 'crash' ? 'crash' : 'slow'));
    while ($worker->runOnce()) {}
    exit(0);
}
$db->createCommand('DROP TABLE IF EXISTS test_effects')->execute();
$db->createCommand('DROP TABLE IF EXISTS test_webhook_inbox')->execute();
$migration = new m261204_000001_create_webhook_inbox(['db' => $db]);
$migration->up();
$db->createCommand('CREATE TABLE test_effects (inbox_id BIGINT UNSIGNED PRIMARY KEY) ENGINE=InnoDB')->execute();
$inbox = new Inbox($db);
$worker = new Worker($db, handler());
check(!$worker->runOnce(), 'empty worker');
$raw = "a\0\xff";
check($inbox->receive('Provider', 'Evt', $raw) === 'accepted', 'first admission');
check($inbox->receive('Provider', 'Evt', $raw) === 'duplicate', 'same bytes');
check($inbox->receive('Provider', 'Evt', 'different') === 'conflict', 'conflicting bytes');
check($inbox->receive('Provider', 'evt', $raw) === 'accepted', 'case-sensitive identifier');
check($inbox->receive('provider', 'Evt', $raw) === 'accepted', 'case-sensitive source');
check($db->createCommand("SELECT payload FROM test_webhook_inbox WHERE source='Provider' AND event_id='Evt'")->queryScalar() === $raw, 'binary payload');
$tx = $db->beginTransaction();
try {
    try { $inbox->receive('x','y','z'); throw new RuntimeException('nested admission allowed'); }
    catch (LogicException $expected) {}
    try { $worker->runOnce(); throw new RuntimeException('nested worker allowed'); }
    catch (LogicException $expected) {}
} finally { $tx->rollBack(); }
$db->getMasterPdo()->beginTransaction();
try {
    try { $inbox->receive('x','y','z'); throw new RuntimeException('native transaction allowed'); }
    catch (LogicException $expected) {}
} finally { $db->getMasterPdo()->rollBack(); }
while ($worker->runOnce()) {}
check((int) $db->createCommand('SELECT COUNT(*) FROM test_effects')->queryScalar() === 3, 'three effects');
check($inbox->receive('retry','1','body') === 'accepted', 'retry event');
$bad = new Worker($db, handler('fail'), 2);
check($bad->runOnce(), 'failure recorded');
check(!$bad->runOnce(), 'retry not due');
check((int) $db->createCommand('SELECT COUNT(*) FROM test_effects')->queryScalar() === 3, 'savepoint rollback');
$db->createCommand("UPDATE test_webhook_inbox SET available_at=UTC_TIMESTAMP(6) WHERE source='retry'")->execute();
check($bad->runOnce(), 'second failure');
$row = $db->createCommand("SELECT status,attempts,last_error FROM test_webhook_inbox WHERE source='retry'")->queryOne();
check($row['status'] === 'failed' && (int)$row['attempts'] === 2 && $row['last_error'] === RuntimeException::class, 'terminal failure');
$processes = [spawn('receive'),spawn('receive'),spawn('receive')];
$results = array_map(fn($p) => collect($p), $processes);
sort($results);
check($results === ['accepted','duplicate','duplicate'], 'parallel admission');
for ($i=0; $i<12; $i++) {
    check($inbox->receive('work', (string)$i, 'body') === 'accepted', 'seed work');
}
$processes = [spawn('work'),spawn('work'),spawn('work')];
foreach ($processes as $p) { collect($p); }
check((int)$db->createCommand("SELECT COUNT(*) FROM test_webhook_inbox WHERE status='done'")->queryScalar() === 16, 'all concurrent jobs done');
check((int)$db->createCommand('SELECT COUNT(*) FROM test_effects')->queryScalar() === 16, 'no duplicate effects');
check($inbox->receive('crash','1','body') === 'accepted', 'crash event');
collect(spawn('crash'), 73);
check((int)$db->createCommand('SELECT COUNT(*) FROM test_effects')->queryScalar() === 16, 'crash rollback');
check($worker->runOnce(), 'crash recovery');
check((int)$db->createCommand('SELECT COUNT(*) FROM test_effects')->queryScalar() === 17, 'recovered once');
check(!$worker->runOnce(), 'drained');
foreach (['nested','deadlock'] as $fault) {
    check($inbox->receive('fault', $fault, 'body') === 'accepted', 'fault event');
    $thrown = false;
    try {
        (new Worker($db, handler($fault)))->runOnce();
    } catch (Throwable $expected) {
        $thrown = true;
    }
    check($thrown, 'transaction fault propagated');
    check($db->getTransaction() === null && !$db->getMasterPdo()->inTransaction(), 'transaction cleaned up');
    $row = $db->createCommand("SELECT status,attempts FROM test_webhook_inbox WHERE source='fault' AND event_id=:id", [':id'=>$fault])->queryOne();
    check($row['status'] === 'pending' && (int)$row['attempts'] === 0, 'fault not acknowledged');
    check($worker->runOnce(), 'fault recovered');
}
check((int)$db->createCommand('SELECT COUNT(*) FROM test_effects')->queryScalar() === 19, 'all effects recovered');
check(!$worker->runOnce(), 'drained after faults');
echo "Integration PASS on " . $db->createCommand('SELECT VERSION()')->queryScalar() . PHP_EOL;
