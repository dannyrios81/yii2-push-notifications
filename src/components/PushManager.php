<?php

namespace iguazoft\push\components;

use iguazoft\push\models\PushSubscription;
use Minishlink\WebPush\Subscription;
use Minishlink\WebPush\VAPID;
use Minishlink\WebPush\WebPush;
use yii\base\Component;
use yii\base\InvalidConfigException;

/**
 * PushManager — Componente Yii2 para enviar Web Push Notifications.
 *
 * Uso:
 * ```php
 * // Generar claves VAPID (ejecutar una sola vez y guardar en config):
 * $keys = Yii::$app->push->generateVapidKeys();
 *
 * // Enviar a un usuario específico:
 * Yii::$app->push->send('Título', 'Mensaje', $userId);
 *
 * // Enviar a todos los suscriptores:
 * Yii::$app->push->sendToAll('Anuncio', 'Texto del anuncio');
 *
 * // Con opciones adicionales:
 * Yii::$app->push->send('Título', 'Mensaje', $userId, [
 *     'icon' => '/img/icon.png',
 *     'url'  => '/notificaciones',
 * ]);
 * ```
 */
class PushManager extends Component
{
    /** @var string Clave pública VAPID en Base64 URL-safe */
    public string $vapidPublicKey = '';

    /** @var string Clave privada VAPID en Base64 URL-safe */
    public string $vapidPrivateKey = '';

    /** @var string Contacto VAPID (mailto: o URL) */
    public string $vapidSubject = 'mailto:admin@example.com';

    /** @var int Tiempo de vida del mensaje en segundos (0 = máximo del servidor) */
    public int $ttl = 0;

    /**
     * Genera un par de claves VAPID.
     * Ejecutar una sola vez y guardar los valores en config/web.php.
     *
     * @return array{publicKey: string, privateKey: string}
     */
    public function generateVapidKeys(): array
    {
        $keys = VAPID::createVapidKeys(); // Returns ['publicKey' => ..., 'privateKey' => ...]
        return [
            'publicKey'  => $keys['publicKey'],
            'privateKey' => $keys['privateKey'],
        ];
    }

    /**
     * Envía una notificación push a todos los suscriptores de un usuario.
     *
     * @param string   $title   Título de la notificación
     * @param string   $body    Cuerpo del mensaje
     * @param int|null $userId  ID del usuario (null = todos)
     * @param array    $options Opciones extra: icon, badge, url, image, tag
     * @return array{sent: int, failed: int, errors: string[]}
     * @throws InvalidConfigException
     */
    public function send(string $title, string $body, ?int $userId = null, array $options = []): array
    {
        $this->validateConfig();

        $query = PushSubscription::find();
        if ($userId !== null) {
            $query->andWhere(['user_id' => $userId]);
        }
        $subscriptions = $query->all();

        return $this->dispatch($subscriptions, $title, $body, $options);
    }

    /**
     * Envía una notificación push a TODOS los suscriptores.
     *
     * @param string $title   Título de la notificación
     * @param string $body    Cuerpo del mensaje
     * @param array  $options Opciones extra: icon, badge, url, image, tag
     * @return array{sent: int, failed: int, errors: string[]}
     * @throws InvalidConfigException
     */
    public function sendToAll(string $title, string $body, array $options = []): array
    {
        $this->validateConfig();
        $subscriptions = PushSubscription::find()->all();
        return $this->dispatch($subscriptions, $title, $body, $options);
    }

    /**
     * Envía notificaciones a un array de modelos PushSubscription.
     *
     * @param PushSubscription[] $subscriptions
     * @param string             $title
     * @param string             $body
     * @param array              $options
     * @return array{sent: int, failed: int, errors: string[]}
     */
    private function dispatch(array $subscriptions, string $title, string $body, array $options): array
    {
        if (empty($subscriptions)) {
            return ['sent' => 0, 'failed' => 0, 'errors' => []];
        }

        $webPush = new WebPush([
            'VAPID' => [
                'subject'    => $this->vapidSubject,
                'publicKey'  => $this->vapidPublicKey,
                'privateKey' => $this->vapidPrivateKey,
            ],
        ]);

        $payload = json_encode(array_merge([
            'title' => $title,
            'body'  => $body,
            'icon'  => $options['icon']  ?? null,
            'badge' => $options['badge'] ?? null,
            'url'   => $options['url']   ?? '/',
            'tag'   => $options['tag']   ?? null,
            'image' => $options['image'] ?? null,
        ], $options));

        // Mapa endpoint → id para poder eliminar suscripciones expiradas por su endpoint
        $endpointMap = [];
        foreach ($subscriptions as $sub) {
            $subscription = Subscription::create([
                'endpoint'        => $sub->endpoint,
                'contentEncoding' => 'aesgcm',
                'keys'            => [
                    'p256dh' => $sub->p256dh,
                    'auth'   => $sub->auth,
                ],
            ]);

            $webPush->queueNotification($subscription, $payload);
            $endpointMap[$sub->endpoint] = true;
        }

        $sent   = 0;
        $failed = 0;
        $errors = [];

        foreach ($webPush->flush() as $report) {
            if ($report->isSuccess()) {
                $sent++;
            } else {
                $failed++;
                $errors[] = $report->getReason();

                // Eliminar suscripciones expiradas/inválidas automáticamente
                if ($report->isSubscriptionExpired()) {
                    $endpoint = (string) $report->getRequest()->getUri();
                    PushSubscription::deleteAll(['endpoint' => $endpoint]);
                }
            }
        }

        return ['sent' => $sent, 'failed' => $failed, 'errors' => $errors];
    }

    /**
     * Valida que las claves VAPID estén configuradas.
     *
     * @throws InvalidConfigException
     */
    private function validateConfig(): void
    {
        if (empty($this->vapidPublicKey) || empty($this->vapidPrivateKey)) {
            throw new InvalidConfigException(
                'PushManager requiere vapidPublicKey y vapidPrivateKey. ' .
                'Generarlas con: Yii::$app->push->generateVapidKeys()'
            );
        }
    }
}
