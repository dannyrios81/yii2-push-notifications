<?php

namespace iguazoft\push;

use yii\base\BootstrapInterface;

/**
 * PushNotifications Bootstrap class.
 *
 * Registra la extensión con Yii2. Configurado vía composer.json "extra.bootstrap".
 *
 * Configuración en config/web.php:
 * ```php
 * 'components' => [
 *     'push' => [
 *         'class'           => \iguazoft\push\components\PushManager::class,
 *         'vapidPublicKey'  => 'TU_CLAVE_PUBLICA_BASE64',
 *         'vapidPrivateKey' => 'TU_CLAVE_PRIVADA_BASE64',
 *         'vapidSubject'    => 'mailto:admin@example.com',
 *     ],
 * ],
 * ```
 */
class PushNotifications implements BootstrapInterface
{
    public function bootstrap($app): void
    {
        \Yii::setAlias('@iguazoft/push', dirname(__DIR__) . '/src');

        // Aplicación de consola: registrar comandos
        if ($app instanceof \yii\console\Application) {
            $app->controllerMap['push'] = \iguazoft\push\commands\PushController::class;
            return;
        }

        if (!($app instanceof \yii\web\Application)) {
            return;
        }

        // Registrar reglas URL para el controlador push
        if ($app->hasComponent('urlManager')) {
            $app->urlManager->addRules([
                'push/sw'          => 'push/push/sw',
                'push/subscribe'   => 'push/push/subscribe',
                'push/unsubscribe' => 'push/push/unsubscribe',
                'push/vapid-key'   => 'push/push/vapid-key',
            ], false);
        }

        // Registrar el módulo push
        if (!$app->hasModule('push')) {
            $app->setModule('push', [
                'class' => Module::class,
            ]);
        }
    }
}
