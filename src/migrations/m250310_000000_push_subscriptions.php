<?php

use yii\db\Migration;

/**
 * Crea la tabla push_subscriptions para almacenar suscripciones Web Push.
 */
class m250310_000000_push_subscriptions extends Migration
{
    public function safeUp(): void
    {
        $this->createTable('push_subscriptions', [
            'id'         => $this->primaryKey(),
            'user_id'    => $this->integer()->null()->comment('ID del usuario (null = anónimo)'),
            'endpoint'   => $this->text()->notNull()->comment('URL del endpoint push del navegador'),
            'auth'       => $this->string(512)->notNull()->comment('Clave de autenticación del cliente'),
            'p256dh'     => $this->string(512)->notNull()->comment('Clave pública del cliente para cifrado'),
            'created_at' => $this->integer()->notNull()->comment('Timestamp Unix de creación'),
        ]);

        $this->createIndex('idx_push_user', 'push_subscriptions', 'user_id');
        $this->createIndex('idx_push_endpoint', 'push_subscriptions', 'endpoint', false);
    }

    public function safeDown(): void
    {
        $this->dropTable('push_subscriptions');
    }
}
