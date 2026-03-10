<?php

namespace iguazoft\push\controllers;

use iguazoft\push\models\PushSubscription;
use yii\filters\Cors;
use yii\filters\VerbFilter;
use yii\web\BadRequestHttpException;
use yii\web\Controller;
use yii\web\Response;

/**
 * PushController — Endpoints para gestionar suscripciones Web Push.
 *
 * Rutas disponibles (automáticas vía módulo `push`):
 *   GET  /push/push/sw           — Sirve el Service Worker JS
 *   POST /push/push/subscribe    — Guarda una nueva suscripción
 *   POST /push/push/unsubscribe  — Elimina una suscripción
 *   GET  /push/push/vapid-key    — Devuelve la clave pública VAPID
 */
class PushController extends Controller
{
    public $enableCsrfValidation = false;

    public function behaviors(): array
    {
        return [
            'verbFilter' => [
                'class'   => VerbFilter::class,
                'actions' => [
                    'subscribe'   => ['POST'],
                    'unsubscribe' => ['POST'],
                    'sw'          => ['GET'],
                    'vapid-key'   => ['GET'],
                ],
            ],
            'cors' => [
                'class' => Cors::class,
            ],
        ];
    }

    /**
     * Sirve el Service Worker con las cabeceras correctas para scope global.
     */
    public function actionSw(): Response
    {
        $swPath = dirname(__DIR__) . '/assets/js/sw.js';

        $response = \Yii::$app->response;
        $response->format = Response::FORMAT_RAW;
        $response->headers->set('Content-Type', 'application/javascript; charset=utf-8');
        $response->headers->set('Service-Worker-Allowed', '/');
        $response->headers->set('Cache-Control', 'no-store, no-cache, must-revalidate');
        $response->headers->set('Pragma', 'no-cache');
        $response->content = file_get_contents($swPath);

        return $response;
    }

    /**
     * Guarda una nueva suscripción push en la base de datos.
     *
     * Body JSON esperado:
     * {
     *   "endpoint": "https://fcm.googleapis.com/...",
     *   "keys": {
     *     "p256dh": "...",
     *     "auth": "..."
     *   }
     * }
     */
    public function actionSubscribe(): array
    {
        \Yii::$app->response->format = Response::FORMAT_JSON;

        $body = \Yii::$app->request->getRawBody();
        $data = json_decode($body, true);

        if (empty($data['endpoint']) || empty($data['keys']['p256dh']) || empty($data['keys']['auth'])) {
            throw new BadRequestHttpException('Datos de suscripción incompletos.');
        }

        $userId = \Yii::$app->user->isGuest ? null : (int) \Yii::$app->user->id;

        // Evitar duplicados: actualizar si ya existe el mismo endpoint para este usuario
        $sub = PushSubscription::findOne([
            'endpoint' => $data['endpoint'],
            'user_id'  => $userId,
        ]);

        if ($sub === null) {
            $sub = new PushSubscription();
        }

        $sub->endpoint = $data['endpoint'];
        $sub->p256dh   = $data['keys']['p256dh'];
        $sub->auth     = $data['keys']['auth'];
        $sub->user_id  = $userId;

        if (!$sub->save()) {
            \Yii::$app->response->statusCode = 422;
            return ['success' => false, 'errors' => $sub->errors];
        }

        return ['success' => true, 'id' => $sub->id];
    }

    /**
     * Elimina una suscripción push.
     *
     * Body JSON esperado:
     * { "endpoint": "https://fcm.googleapis.com/..." }
     */
    public function actionUnsubscribe(): array
    {
        \Yii::$app->response->format = Response::FORMAT_JSON;

        $body = \Yii::$app->request->getRawBody();
        $data = json_decode($body, true);

        if (empty($data['endpoint'])) {
            throw new BadRequestHttpException('Se requiere el campo endpoint.');
        }

        $userId    = \Yii::$app->user->isGuest ? null : (int) \Yii::$app->user->id;
        $condition = ['endpoint' => $data['endpoint']];

        if ($userId !== null) {
            $condition['user_id'] = $userId;
        }

        $deleted = PushSubscription::deleteAll($condition);

        return ['success' => true, 'deleted' => $deleted];
    }

    /**
     * Devuelve la clave pública VAPID para que el cliente pueda suscribirse.
     */
    public function actionVapidKey(): array
    {
        \Yii::$app->response->format = Response::FORMAT_JSON;

        /** @var \iguazoft\push\components\PushManager $push */
        $push = \Yii::$app->get('push');

        return ['publicKey' => $push->vapidPublicKey];
    }
}
