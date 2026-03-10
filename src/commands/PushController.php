<?php

namespace iguazoft\push\commands;

use yii\console\Controller;
use yii\console\ExitCode;

/**
 * Comando de consola para gestionar notificaciones push.
 *
 * Uso:
 *   php yii push/send-all "Título" "Mensaje"
 *   php yii push/send 42 "Título" "Mensaje"
 *   php yii push/generate-keys
 *   php yii push/stats
 */
class PushController extends Controller
{
    public $defaultAction = 'stats';

    /**
     * Genera un nuevo par de claves VAPID e imprime los valores para config/web.php.
     */
    public function actionGenerateKeys(): int
    {
        /** @var \iguazoft\push\components\PushManager $push */
        $push = \Yii::$app->get('push');
        $keys = $push->generateVapidKeys();

        $this->stdout("\n✅ Claves VAPID generadas correctamente.\n\n");
        $this->stdout("Copia estos valores en config/web.php:\n\n");
        $this->stdout("'vapidPublicKey'  => '" . $keys['publicKey']  . "',\n");
        $this->stdout("'vapidPrivateKey' => '" . $keys['privateKey'] . "',\n\n");

        return ExitCode::OK;
    }

    /**
     * Envía una notificación push a todos los suscriptores.
     *
     * @param string $title Título de la notificación
     * @param string $body  Cuerpo del mensaje
     * @param string $url   URL al que navegar al hacer click (opcional)
     */
    public function actionSendAll(string $title, string $body, string $url = '/'): int
    {
        /** @var \iguazoft\push\components\PushManager $push */
        $push   = \Yii::$app->get('push');
        $result = $push->sendToAll($title, $body, ['url' => $url]);

        $this->stdout(sprintf(
            "✅ Enviadas: %d | ❌ Fallidas: %d\n",
            $result['sent'],
            $result['failed']
        ));

        if (!empty($result['errors'])) {
            foreach ($result['errors'] as $error) {
                $this->stderr("  Error: {$error}\n");
            }
        }

        return $result['failed'] === 0 ? ExitCode::OK : ExitCode::UNSPECIFIED_ERROR;
    }

    /**
     * Envía una notificación push a un usuario específico.
     *
     * @param int    $userId ID del usuario
     * @param string $title  Título de la notificación
     * @param string $body   Cuerpo del mensaje
     * @param string $url    URL al que navegar al hacer click (opcional)
     */
    public function actionSend(int $userId, string $title, string $body, string $url = '/'): int
    {
        /** @var \iguazoft\push\components\PushManager $push */
        $push   = \Yii::$app->get('push');
        $result = $push->send($title, $body, $userId, ['url' => $url]);

        $this->stdout(sprintf(
            "Usuario #%d → ✅ Enviadas: %d | ❌ Fallidas: %d\n",
            $userId,
            $result['sent'],
            $result['failed']
        ));

        return $result['failed'] === 0 ? ExitCode::OK : ExitCode::UNSPECIFIED_ERROR;
    }

    /**
     * Muestra estadísticas de suscripciones activas.
     */
    public function actionStats(): int
    {
        $total = \iguazoft\push\models\PushSubscription::find()->count();
        $users = \iguazoft\push\models\PushSubscription::find()
            ->select('user_id')
            ->distinct()
            ->where(['not', ['user_id' => null]])
            ->count();
        $anon  = \iguazoft\push\models\PushSubscription::find()
            ->where(['user_id' => null])
            ->count();

        $this->stdout("\n📊 Suscripciones push activas\n");
        $this->stdout("─────────────────────────────\n");
        $this->stdout("Total:        {$total}\n");
        $this->stdout("Usuarios:     {$users}\n");
        $this->stdout("Anónimas:     {$anon}\n\n");

        return ExitCode::OK;
    }
}
