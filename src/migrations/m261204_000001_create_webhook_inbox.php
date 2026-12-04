<?php
declare(strict_types=1);

namespace Ktulchu\Yii2WebhookInbox\migrations;

use yii\db\Migration;

final class m261204_000001_create_webhook_inbox extends Migration
{
    // MySQL DDL is not transactional.
    public function up()
    {
        $this->execute("CREATE TABLE {{%webhook_inbox}} (
            id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
            source VARBINARY(64) NOT NULL,
            event_id VARBINARY(200) NOT NULL,
            payload LONGBLOB NOT NULL,
            payload_sha256 CHAR(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
            status VARCHAR(16) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
            attempts INT UNSIGNED NOT NULL DEFAULT 0,
            available_at DATETIME(6) NOT NULL,
            created_at DATETIME(6) NOT NULL,
            processed_at DATETIME(6) NULL,
            last_error VARCHAR(255) NULL,
            PRIMARY KEY (id),
            UNIQUE KEY uq_webhook_source_event (source, event_id),
            KEY ix_webhook_ready (status, available_at, id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    }

    public function down()
    {
        $this->dropTable('{{%webhook_inbox}}');
    }
}
