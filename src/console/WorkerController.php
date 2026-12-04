<?php
declare(strict_types=1);

namespace Ktulchu\Yii2WebhookInbox\console;

use Ktulchu\Yii2WebhookInbox\Worker;
use yii\console\Controller;
use yii\console\ExitCode;

final class WorkerController extends Controller
{
    public ?Worker $worker = null;

    /** Run continuously or pass 1 to process at most one event. Supervise the process externally. */
    public function actionRun(int $once = 0): int
    {
        if ($this->worker === null) {
            throw new \LogicException('Configure the worker in controllerMap');
        }
        do {
            $worked = $this->worker->runOnce();
            if (!$worked && !$once) {
                usleep(250000);
            }
        } while (!$once);
        return ExitCode::OK;
    }
}
