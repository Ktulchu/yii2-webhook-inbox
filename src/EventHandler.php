<?php
declare(strict_types=1);

namespace Ktulchu\Yii2WebhookInbox;

use yii\db\Connection;

interface EventHandler
{
    /**
     * Database-local effects only, on the supplied connection.
     * Do not commit, roll back, run DDL, change connection or make external calls.
     * @param array{id:string,source:string,event_id:string,payload:string,attempts:int} $event
     */
    public function handle(Connection $db, array $event): void;
}
