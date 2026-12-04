<?php
declare(strict_types=1);

namespace Ktulchu\Yii2WebhookInbox;

interface ClaimStrategy
{
    /** Return a locked eligible row, or null; must be called inside the worker transaction. */
    public function claim(Database $db): ?array;
}
